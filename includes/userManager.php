<?php
/**
 * کلاس مدیریت کاربران
 * 
 * @package UserManagement
 * @version 1.0.0
 */

class UserManager {
    private $db;
    
    public function __construct() {
        global $db;
        $this->db = $db;
    }
    
    /**
     * ایجاد کاربر جدید
     */
    public function createUser($userData) {
        try {
            $this->db->beginTransaction();
            
            // هش کردن رمز عبور
            $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
            
            // درج کاربر در جدول اصلی
            $stmt = $this->db->prepare("
                INSERT INTO um_users (name, email, password, status, email_verified) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $status = getSetting('um_registration_approval') ? 'pending' : 'active';
            $emailVerified = getSetting('um_require_email_verification') ? 0 : 1;
            
            $result = $stmt->execute([
                $userData['name'],
                $userData['email'],
                $hashedPassword,
                $status,
                $emailVerified
            ]);
            
            if (!$result) {
                throw new Exception('خطا در ایجاد کاربر');
            }
            
            $userId = $this->db->lastInsertId();
            
            // ذخیره فیلدهای اضافی
            if (isset($userData['custom_fields']) && is_array($userData['custom_fields'])) {
                foreach ($userData['custom_fields'] as $key => $value) {
                    $this->setUserMeta($userId, $key, $value);
                }
            }
            
            // اختصاص نقش پیش‌فرض
            $defaultRole = getSetting('um_default_role', 'user');
            $this->assignRole($userId, $defaultRole);
            
            // ایجاد token تایید ایمیل
            if (getSetting('um_require_email_verification')) {
                $this->createEmailVerificationToken($userId);
            }
            
            $this->db->commit();
            
            // لاگ فعالیت
            $this->logActivity($userId, 'user_registered', 'کاربر جدید ثبت‌نام کرد');
            
            return $userId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            logError('UserManager::createUser - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * دریافت کاربر با ID
     */
    public function getUserById($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT u.*, 
                       GROUP_CONCAT(r.display_name) as roles,
                       GROUP_CONCAT(r.name) as role_names
                FROM um_users u
                LEFT JOIN um_user_roles ur ON u.id = ur.user_id
                LEFT JOIN um_roles r ON ur.role_id = r.id
                WHERE u.id = ?
                GROUP BY u.id
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // دریافت meta fields
                $user['meta'] = $this->getUserMeta($userId);
                
                // تبدیل نقش‌ها به آرایه
                $user['roles_array'] = $user['roles'] ? explode(',', $user['roles']) : [];
                $user['role_names_array'] = $user['role_names'] ? explode(',', $user['role_names']) : [];
            }
            
            return $user;
            
        } catch (Exception $e) {
            logError('UserManager::getUserById - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * دریافت کاربر با ایمیل
     */
    public function getUserByEmail($email) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM um_users WHERE email = ?");
            $stmt->execute([$email]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            logError('UserManager::getUserByEmail - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * بررسی وجود ایمیل
     */
    public function emailExists($email, $excludeUserId = null) {
        try {
            $sql = "SELECT COUNT(*) FROM um_users WHERE email = ?";
            $params = [$email];
            
            if ($excludeUserId) {
                $sql .= " AND id != ?";
                $params[] = $excludeUserId;
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn() > 0;
            
        } catch (Exception $e) {
            logError('UserManager::emailExists - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * بروزرسانی کاربر
     */
    public function updateUser($userId, $data) {
        try {
            $this->db->beginTransaction();
            
            // فیلدهای قابل بروزرسانی در جدول اصلی
            $allowedFields = ['name', 'email', 'status', 'avatar', 'email_verified'];
            $updateFields = [];
            $values = [];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateFields[] = "{$field} = ?";
                    $values[] = $data[$field];
                }
            }
            
            if (!empty($updateFields)) {
                $values[] = $userId;
                $stmt = $this->db->prepare("
                    UPDATE um_users 
                    SET " . implode(', ', $updateFields) . " 
                    WHERE id = ?
                ");
                $stmt->execute($values);
            }
            
            // بروزرسانی meta fields
            $metaFields = ['phone', 'bio', 'website', 'location', 'birth_date', 'gender'];
            foreach ($metaFields as $field) {
                if (isset($data[$field])) {
                    $this->setUserMeta($userId, $field, $data[$field]);
                }
            }
            
            $this->db->commit();
            
            // لاگ فعالیت
            $this->logActivity($userId, 'profile_updated', 'پروفایل بروزرسانی شد');
            
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            logError('UserManager::updateUser - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * حذف کاربر
     */
    public function deleteUser($userId) {
        try {
            $this->db->beginTransaction();
            
            // حذف کاربر (cascade delete خودکار سایر جداول را حذف می‌کند)
            $stmt = $this->db->prepare("DELETE FROM um_users WHERE id = ?");
            $result = $stmt->execute([$userId]);
            
            if (!$result) {
                throw new Exception('خطا در حذف کاربر');
            }
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            logError('UserManager::deleteUser - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * دریافت لیست کاربران با فیلتر و صفحه‌بندی
     */
    public function getUsers($page = 1, $limit = 20, $filters = []) {
        try {
            $offset = ($page - 1) * $limit;
            
            // ساخت کوئری با فیلترها
            $whereConditions = [];
            $params = [];
            
            if (!empty($filters['search'])) {
                $whereConditions[] = "(u.name LIKE ? OR u.email LIKE ? OR um.meta_value LIKE ?)";
                $searchTerm = '%' . $filters['search'] . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            if (!empty($filters['status'])) {
                $whereConditions[] = "u.status = ?";
                $params[] = $filters['status'];
            }
            
            if (!empty($filters['role'])) {
                $whereConditions[] = "r.name = ?";
                $params[] = $filters['role'];
            }
            
            $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
            
            // کوئری شمارش کل
            $countSql = "
                SELECT COUNT(DISTINCT u.id) 
                FROM um_users u
                LEFT JOIN um_user_meta um ON u.id = um.user_id AND um.meta_key = 'phone'
                LEFT JOIN um_user_roles ur ON u.id = ur.user_id
                LEFT JOIN um_roles r ON ur.role_id = r.id
                {$whereClause}
            ";
            
            $stmt = $this->db->prepare($countSql);
            $stmt->execute($params);
            $totalUsers = $stmt->fetchColumn();
            
            // کوئری اصلی
            $sql = "
                SELECT u.*, 
                       GROUP_CONCAT(DISTINCT r.display_name) as roles,
                       GROUP_CONCAT(DISTINCT r.name) as role_names,
                       um_phone.meta_value as phone
                FROM um_users u
                LEFT JOIN um_user_meta um_phone ON u.id = um_phone.user_id AND um_phone.meta_key = 'phone'
                LEFT JOIN um_user_roles ur ON u.id = ur.user_id
                LEFT JOIN um_roles r ON ur.role_id = r.id
                {$whereClause}
                GROUP BY u.id
                ORDER BY u.created_at DESC
                LIMIT {$limit} OFFSET {$offset}
            ";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'users' => $users,
                'total' => $totalUsers,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($totalUsers / $limit)
            ];
            
        } catch (Exception $e) {
            logError('UserManager::getUsers - ' . $e->getMessage());
            return [
                'users' => [],
                'total' => 0,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => 0
            ];
        }
    }
    
    /**
     * تایید رمز عبور
     */
    public function verifyPassword($password, $hashedPassword) {
        return password_verify($password, $hashedPassword);
    }
    
    /**
     * بروزرسانی آخرین ورود
     */
    public function updateLastLogin($userId) {
        try {
            $stmt = $this->db->prepare("
                UPDATE um_users 
                SET last_login = NOW(), 
                    last_login_ip = ?,
                    login_count = login_count + 1 
                WHERE id = ?
            ");
            $stmt->execute([
                $_SERVER['REMOTE_ADDR'] ?? '',
                $userId
            ]);
            
            return true;
            
        } catch (Exception $e) {
            logError('UserManager::updateLastLogin - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ایجاد token تایید ایمیل
     */
    public function createEmailVerificationToken($userId) {
        try {
            $user = $this->getUserById($userId);
            if (!$user) {
                throw new Exception('کاربر یافت نشد');
            }
            
            // حذف token های قدیمی
            $stmt = $this->db->prepare("DELETE FROM um_email_verifications WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // ایجاد token جدید
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            $stmt = $this->db->prepare("
                INSERT INTO um_email_verifications (user_id, email, token, expires_at, ip_address) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $userId,
                $user['email'],
                $token,
                $expiresAt,
                $_SERVER['REMOTE_ADDR'] ?? ''
            ]);
            
            return $token;
            
        } catch (Exception $e) {
            logError('UserManager::createEmailVerificationToken - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * تایید ایمیل
     */
    public function verifyEmail($token) {
        try {
            $this->db->beginTransaction();
            
            // بررسی token
            $stmt = $this->db->prepare("
                SELECT * FROM um_email_verifications 
                WHERE token = ? AND expires_at > NOW() AND verified_at IS NULL
            ");
            $stmt->execute([$token]);
            $verification = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$verification) {
                return [
                    'success' => false,
                    'message' => 'لینک تایید نامعتبر یا منقضی شده است',
                    'code' => 'INVALID_TOKEN'
                ];
            }
            
            // تایید ایمیل
            $stmt = $this->db->prepare("
                UPDATE um_users 
                SET email_verified = 1, email_verified_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$verification['user_id']]);
            
            // به‌روزرسانی رکورد تایید
            $stmt = $this->db->prepare("
                UPDATE um_email_verifications 
                SET verified_at = NOW(), ip_address = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_SERVER['REMOTE_ADDR'] ?? '',
                $verification['id']
            ]);
            
            $this->db->commit();
            
            $user = $this->getUserById($verification['user_id']);
            $this->logActivity($verification['user_id'], 'email_verified', 'ایمیل تایید شد');
            
            return [
                'success' => true,
                'message' => 'ایمیل با موفقیت تایید شد',
                'user' => $user
            ];
            
        } catch (Exception $e) {
            $this->db->rollback();
            logError('UserManager::verifyEmail - ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'خطای داخلی سرور',
                'code' => 'INTERNAL_ERROR'
            ];
        }
    }
    
    /**
     * ایجاد token بازیابی رمز عبور
     */
    public function createPasswordResetToken($userId) {
        try {
            $user = $this->getUserById($userId);
            if (!$user) {
                return false;
            }
            
            // حذف token های قدیمی
            $stmt = $this->db->prepare("DELETE FROM um_password_resets WHERE email = ?");
            $stmt->execute([$user['email']]);
            
            // ایجاد token جدید
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $stmt = $this->db->prepare("
                INSERT INTO um_password_resets (email, token, expires_at, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $user['email'],
                $token,
                $expiresAt,
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
            
            return $token;
            
        } catch (Exception $e) {
            logError('UserManager::createPasswordResetToken - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * بازیابی رمز عبور
     */
    public function resetPassword($token, $newPassword) {
        try {
            $this->db->beginTransaction();
            
            // بررسی token
            $stmt = $this->db->prepare("
                SELECT * FROM um_password_resets 
                WHERE token = ? AND expires_at > NOW() AND used_at IS NULL
            ");
            $stmt->execute([$token]);
            $reset = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$reset) {
                return [
                    'success' => false,
                    'message' => 'لینک بازیابی نامعتبر یا منقضی شده است',
                    'code' => 'INVALID_TOKEN'
                ];
            }
            
            // بروزرسانی رمز عبور
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("
                UPDATE um_users 
                SET password = ? 
                WHERE email = ?
            ");
            $stmt->execute([$hashedPassword, $reset['email']]);
            
            // علامت‌گذاری token به عنوان استفاده شده
            $stmt = $this->db->prepare("
                UPDATE um_password_resets 
                SET used_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$reset['id']]);
            
            $this->db->commit();
            
            $user = $this->getUserByEmail($reset['email']);
            $this->logActivity($user['id'], 'password_reset', 'رمز عبور بازیابی شد');
            
            return [
                'success' => true,
                'message' => 'رمز عبور با موفقیت تغییر کرد',
                'user' => $user
            ];
            
        } catch (Exception $e) {
            $this->db->rollback();
            logError('UserManager::resetPassword - ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'خطای داخلی سرور',
                'code' => 'INTERNAL_ERROR'
            ];
        }
    }
    
    /**
     * تغییر رمز عبور
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        try {
            $user = $this->getUserById($userId);
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'کاربر یافت نشد'
                ];
            }
            
            // بررسی رمز فعلی
            if (!$this->verifyPassword($currentPassword, $user['password'])) {
                return [
                    'success' => false,
                    'message' => 'رمز عبور فعلی اشتباه است'
                ];
            }
            
            // بروزرسانی رمز
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("UPDATE um_users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $userId]);
            
            $this->logActivity($userId, 'password_changed', 'رمز عبور تغییر کرد');
            
            return [
                'success' => true,
                'message' => 'رمز عبور با موفقیت تغییر کرد'
            ];
            
        } catch (Exception $e) {
            logError('UserManager::changePassword - ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'خطای داخلی سرور'
            ];
        }
    }
    
    /**
     * دریافت نقش‌های کاربر
     */
    public function getUserRoles($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT r.*, ur.assigned_at 
                FROM um_roles r
                JOIN um_user_roles ur ON r.id = ur.role_id
                WHERE ur.user_id = ?
                ORDER BY r.name
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            logError('UserManager::getUserRoles - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * اختصاص نقش به کاربر
     */
    public function assignRole($userId, $roleName, $assignedBy = null) {
        try {
            // دریافت role ID
            $stmt = $this->db->prepare("SELECT id FROM um_roles WHERE name = ?");
            $stmt->execute([$roleName]);
            $roleId = $stmt->fetchColumn();
            
            if (!$roleId) {
                return false;
            }
            
            // اختصاص نقش
            $stmt = $this->db->prepare("
                INSERT IGNORE INTO um_user_roles (user_id, role_id, assigned_by) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$userId, $roleId, $assignedBy]);
            
            return true;
            
        } catch (Exception $e) {
            logError('UserManager::assignRole - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * حذف نقش از کاربر
     */
    public function removeRole($userId, $roleName) {
        try {
            $stmt = $this->db->prepare("
                DELETE ur FROM um_user_roles ur
                JOIN um_roles r ON ur.role_id = r.id
                WHERE ur.user_id = ? AND r.name = ?
            ");
            $stmt->execute([$userId, $roleName]);
            
            return true;
            
        } catch (Exception $e) {
            logError('UserManager::removeRole - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * بررسی دسترسی کاربر
     */
    public function userCan($userId, $capability) {
        try {
            $stmt = $this->db->prepare("
                SELECT r.capabilities 
                FROM um_roles r
                JOIN um_user_roles ur ON r.id = ur.role_id
                WHERE ur.user_id = ?
            ");
            $stmt->execute([$userId]);
            $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($roles as $role) {
                $capabilities = json_decode($role['capabilities'], true);
                if (is_array($capabilities)) {
                    if (in_array('*', $capabilities) || in_array($capability, $capabilities)) {
                        return true;
                    }
                }
            }
            
            return false;
            
        } catch (Exception $e) {
            logError('UserManager::userCan - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * دریافت Meta Field کاربر
     */
    public function getUserMeta($userId, $metaKey = null) {
        try {
            if ($metaKey) {
                $stmt = $this->db->prepare("
                    SELECT meta_value FROM um_user_meta 
                    WHERE user_id = ? AND meta_key = ?
                ");
                $stmt->execute([$userId, $metaKey]);
                return $stmt->fetchColumn();
            } else {
                $stmt = $this->db->prepare("
                    SELECT meta_key, meta_value FROM um_user_meta 
                    WHERE user_id = ?
                ");
                $stmt->execute([$userId]);
                $meta = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $result = [];
                foreach ($meta as $item) {
                    $result[$item['meta_key']] = $item['meta_value'];
                }
                
                return $result;
            }
            
        } catch (Exception $e) {
            logError('UserManager::getUserMeta - ' . $e->getMessage());
            return $metaKey ? null : [];
        }
    }
    
    /**
     * تنظیم Meta Field کاربر
     */
    public function setUserMeta($userId, $metaKey, $metaValue) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO um_user_meta (user_id, meta_key, meta_value) 
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                meta_value = VALUES(meta_value),
                updated_at = CURRENT_TIMESTAMP
            ");
            
            $stmt->execute([$userId, $metaKey, $metaValue]);
            return true;
            
        } catch (Exception $e) {
            logError('UserManager::setUserMeta - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * حذف Meta Field کاربر
     */
    public function deleteUserMeta($userId, $metaKey) {
        try {
            $stmt = $this->db->prepare("
                DELETE FROM um_user_meta 
                WHERE user_id = ? AND meta_key = ?
            ");
            $stmt->execute([$userId, $metaKey]);
            return true;
            
        } catch (Exception $e) {
            logError('UserManager::deleteUserMeta - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * لاگ فعالیت کاربر
     */
    public function logActivity($userId, $action, $description, $metadata = null) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO um_user_activity 
                (user_id, action, description, metadata, ip_address, user_agent, session_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $userId,
                $action,
                $description,
                $metadata ? json_encode($metadata) : null,
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? '',
                session_id()
            ]);
            
            return true;
            
        } catch (Exception $e) {
            logError('UserManager::logActivity - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * دریافت فعالیت‌های کاربر
     */
    public function getUserActivity($userId, $page = 1, $limit = 20) {
        try {
            $offset = ($page - 1) * $limit;
            
            $stmt = $this->db->prepare("
                SELECT * FROM um_user_activity 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$userId, $limit, $offset]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            logError('UserManager::getUserActivity - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * آپلود آواتار
     */
    public function uploadAvatar($userId, $file) {
        try {
            // بررسی نوع فایل
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($file['type'], $allowedTypes)) {
                throw new Exception('نوع فایل مجاز نیست');
            }
            
            // بررسی اندازه فایل (5MB)
            if ($file['size'] > 5 * 1024 * 1024) {
                throw new Exception('حداکثر اندازه فایل 5 مگابایت است');
            }
            
            // ایجاد پوشه آپلود
            $uploadDir = __DIR__ . '/../uploads/avatars/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // تولید نام فایل یکتا
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = $userId . '_' . time() . '.' . $extension;
            $filePath = $uploadDir . $filename;
            
            // انتقال فایل
            if (!move_uploaded_file($file['tmp_name'], $filePath)) {
                throw new Exception('خطا در آپلود فایل');
            }
            
            // تغییر اندازه تصویر
            $this->resizeImage($filePath, 200, 200);
            
            // بروزرسانی آواتار کاربر
            $avatarUrl = BASE_URL . '/plugins/user-management/uploads/avatars/' . $filename;
            $this->updateUser($userId, ['avatar' => $avatarUrl]);
            
            return $avatarUrl;
            
        } catch (Exception $e) {
            logError('UserManager::uploadAvatar - ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * تغییر اندازه تصویر
     */
    private function resizeImage($filePath, $width, $height) {
        try {
            $imageInfo = getimagesize($filePath);
            $imageType = $imageInfo[2];
            
            // ایجاد resource تصویر
            switch ($imageType) {
                case IMAGETYPE_JPEG:
                    $source = imagecreatefromjpeg($filePath);
                    break;
                case IMAGETYPE_PNG:
                    $source = imagecreatefrompng($filePath);
                    break;
                case IMAGETYPE_GIF:
                    $source = imagecreatefromgif($filePath);
                    break;
                default:
                    throw new Exception('نوع تصویر پشتیبانی نمی‌شود');
            }
            
            $originalWidth = imagesx($source);
            $originalHeight = imagesy($source);
            
            // محاسبه ابعاد جدید
            $ratio = min($width / $originalWidth, $height / $originalHeight);
            $newWidth = round($originalWidth * $ratio);
            $newHeight = round($originalHeight * $ratio);
            
            // ایجاد تصویر جدید
            $destination = imagecreatetruecolor($newWidth, $newHeight);
            
            // حفظ شفافیت برای PNG
            if ($imageType == IMAGETYPE_PNG) {
                imagealphablending($destination, false);
                imagesavealpha($destination, true);
            }
            
            // کپی و تغییر اندازه
            imagecopyresampled(
                $destination, $source,
                0, 0, 0, 0,
                $newWidth, $newHeight,
                $originalWidth, $originalHeight
            );
            
            // ذخیره تصویر
            switch ($imageType) {
                case IMAGETYPE_JPEG:
                    imagejpeg($destination, $filePath, 90);
                    break;
                case IMAGETYPE_PNG:
                    imagepng($destination, $filePath);
                    break;
                case IMAGETYPE_GIF:
                    imagegif($destination, $filePath);
                    break;
            }
            
            // آزادسازی حافظه
            imagedestroy($source);
            imagedestroy($destination);
            
        } catch (Exception $e) {
            logError('UserManager::resizeImage - ' . $e->getMessage());
        }
    }
    
    /**
     * بروزرسانی تعداد ورود
     */
    public function updateLoginStats() {
        try {
            // آمار امروز
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM um_user_activity 
                WHERE action = 'user_login' AND DATE(created_at) = CURDATE()
            ");
            $stmt->execute();
            $todayLogins = $stmt->fetchColumn();
            
            // آمار این ماه
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM um_user_activity 
                WHERE action = 'user_login' AND MONTH(created_at) = MONTH(CURDATE()) 
                AND YEAR(created_at) = YEAR(CURDATE())
            ");
            $stmt->execute();
            $monthLogins = $stmt->fetchColumn();
            
            return [
                'today' => $todayLogins,
                'month' => $monthLogins
            ];
            
        } catch (Exception $e) {
            logError('UserManager::updateLoginStats - ' . $e->getMessage());
            return ['today' => 0, 'month' => 0];
        }
    }
}