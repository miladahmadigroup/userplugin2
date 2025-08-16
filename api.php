<?php
/**
 * API افزونه مدیریت کاربران
 * 
 * @package UserManagement
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// دریافت action و data از global
$action = $GLOBALS['plugin_action'] ?? '';
$data = $GLOBALS['plugin_data'] ?? [];
$auth = new Auth();

// بارگذاری کلاس‌های مورد نیاز
require_once __DIR__ . '/includes/UserManager.php';
require_once __DIR__ . '/includes/SecurityManager.php';
require_once __DIR__ . '/includes/EmailService.php';
require_once __DIR__ . '/includes/StatisticsManager.php';

$userManager = new UserManager();
$securityManager = new SecurityManager();
$emailService = new UserManagementEmailService();
$statsManager = new StatisticsManager();

// مسیریابی درخواست‌ها
switch ($action) {
    
    // === API های عمومی ===
    case 'register':
        handleRegister($data, $userManager, $securityManager, $emailService);
        break;
        
    case 'login':
        handleLogin($data, $userManager, $securityManager);
        break;
        
    case 'logout':
        handleLogout($auth);
        break;
        
    case 'forgot-password':
        handleForgotPassword($data, $userManager, $emailService);
        break;
        
    case 'reset-password':
        handleResetPassword($data, $userManager);
        break;
        
    case 'verify-email':
        handleVerifyEmail($data, $userManager);
        break;
        
    case 'resend-verification':
        handleResendVerification($data, $userManager, $emailService);
        break;
    
    // === API های کاربری (نیاز به احراز هویت) ===
    case 'profile':
        $auth->requireLogin();
        handleGetProfile($auth, $userManager);
        break;
        
    case 'update-profile':
        $auth->requireLogin();
        handleUpdateProfile($data, $auth, $userManager);
        break;
    
    // === API های مدیریتی ===
    case 'get-users':
        $auth->requireAdminLogin();
        handleGetUsers($data, $userManager);
        break;
        
    case 'get-user':
        $auth->requireAdminLogin();
        handleGetUser($data, $userManager);
        break;
        
    case 'update-user':
        $auth->requireAdminLogin();
        handleUpdateUser($data, $userManager);
        break;
        
    case 'delete-user':
        $auth->requireAdminLogin();
        handleDeleteUser($data, $userManager);
        break;
        
    case 'toggle-user-status':
        $auth->requireAdminLogin();
        handleToggleUserStatus($data, $userManager);
        break;
    
    // === API های آماری ===
    case 'get-user-stats':
        $auth->requireAdminLogin();
        handleGetUserStats($statsManager);
        break;
        
    case 'get-registration-stats':
        $auth->requireAdminLogin();
        handleGetRegistrationStats($data, $statsManager);
        break;
        
    case 'get-user-activity':
        $auth->requireAdminLogin();
        handleGetUserActivity($data, $statsManager);
        break;
        
    case 'get-login-attempts':
        $auth->requireAdminLogin();
        handleGetLoginAttempts($data, $securityManager);
        break;
        
    case 'clear-login-attempts':
        $auth->requireAdminLogin();
        handleClearLoginAttempts($data, $securityManager);
        break;
    
    // === API های نقش‌ها ===
    case 'get-roles':
        $auth->requireAdminLogin();
        handleGetRoles();
        break;
        
    case 'create-role':
        $auth->requireAdminLogin();
        handleCreateRole($data);
        break;
        
    case 'update-role':
        $auth->requireAdminLogin();
        handleUpdateRole($data);
        break;
        
    case 'delete-role':
        $auth->requireAdminLogin();
        handleDeleteRole($data);
        break;
        
    case 'assign-role':
        $auth->requireAdminLogin();
        handleAssignRole($data);
        break;
    
    default:
        jsonResponse([
            'success' => false,
            'message' => 'عملیات نامعتبر',
            'code' => 'INVALID_ACTION'
        ], 400);
}

// === توابع مدیریت API ===

/**
 * ثبت‌نام کاربر جدید
 */
function handleRegister($data, $userManager, $securityManager, $emailService) {
    try {
        // بررسی فعال بودن ثبت‌نام
        if (!getSetting('um_allow_registration')) {
            jsonResponse([
                'success' => false,
                'message' => 'ثبت‌نام در حال حاضر غیرفعال است',
                'code' => 'REGISTRATION_DISABLED'
            ], 403);
        }
        
        // اعتبارسنجی ورودی‌ها
        $required = ['email', 'password', 'name'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                jsonResponse([
                    'success' => false,
                    'message' => "فیلد {$field} الزامی است",
                    'code' => 'MISSING_REQUIRED_FIELD'
                ], 400);
            }
        }
        
        // اعتبارسنجی ایمیل
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            jsonResponse([
                'success' => false,
                'message' => 'فرمت ایمیل نامعتبر است',
                'code' => 'INVALID_EMAIL'
            ], 400);
        }
        
        // بررسی طول رمز عبور
        $minLength = getSetting('um_password_min_length', 8);
        if (strlen($data['password']) < $minLength) {
            jsonResponse([
                'success' => false,
                'message' => "رمز عبور باید حداقل {$minLength} کاراکتر باشد",
                'code' => 'PASSWORD_TOO_SHORT'
            ], 400);
        }
        
        // بررسی تکراری نبودن ایمیل
        if ($userManager->emailExists($data['email'])) {
            jsonResponse([
                'success' => false,
                'message' => 'این ایمیل قبلاً ثبت شده است',
                'code' => 'EMAIL_EXISTS'
            ], 409);
        }
        
        // ثبت‌نام کاربر
        $userId = $userManager->createUser($data);
        
        if ($userId) {
            $user = $userManager->getUserById($userId);
            
            // ارسال ایمیل تایید در صورت فعال بودن
            $verificationRequired = getSetting('um_require_email_verification');
            if ($verificationRequired) {
                $emailService->sendVerificationEmail($user);
            }
            
            // اجرای hook
            do_action('user_registered', $user);
            
            jsonResponse([
                'success' => true,
                'message' => 'ثبت‌نام با موفقیت انجام شد',
                'data' => [
                    'user_id' => $userId,
                    'verification_required' => $verificationRequired,
                    'user' => [
                        'id' => $user['id'],
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'status' => $user['status']
                    ]
                ]
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => 'خطا در ثبت‌نام کاربر',
                'code' => 'REGISTRATION_FAILED'
            ], 500);
        }
        
    } catch (Exception $e) {
        logError('Register error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور',
            'code' => 'INTERNAL_ERROR'
        ], 500);
    }
}

/**
 * ورود کاربر
 */
function handleLogin($data, $userManager, $securityManager) {
    try {
        // اعتبارسنجی ورودی‌ها
        if (empty($data['email']) || empty($data['password'])) {
            jsonResponse([
                'success' => false,
                'message' => 'ایمیل و رمز عبور الزامی است',
                'code' => 'MISSING_CREDENTIALS'
            ], 400);
        }
        
        $email = $data['email'];
        $password = $data['password'];
        $rememberMe = !empty($data['remember_me']);
        
        // بررسی محدودیت تلاش‌های ورود
        if ($securityManager->isLoginBlocked($email)) {
            $lockoutTime = $securityManager->getLockoutTime($email);
            jsonResponse([
                'success' => false,
                'message' => "حساب شما تا {$lockoutTime} دقیقه دیگر مسدود است",
                'code' => 'ACCOUNT_LOCKED',
                'data' => ['lockout_time' => $lockoutTime]
            ], 429);
        }
        
        // بررسی کاربر
        $user = $userManager->getUserByEmail($email);
        
        if (!$user || !$userManager->verifyPassword($password, $user['password'])) {
            // ثبت تلاش ناموفق
            $securityManager->recordFailedLogin($email);
            
            // اجرای hook
            do_action('login_attempt_failed', $email, $_SERVER['REMOTE_ADDR']);
            
            jsonResponse([
                'success' => false,
                'message' => 'ایمیل یا رمز عبور اشتباه است',
                'code' => 'INVALID_CREDENTIALS'
            ], 401);
        }
        
        // بررسی وضعیت کاربر
        if ($user['status'] !== 'active') {
            jsonResponse([
                'success' => false,
                'message' => 'حساب کاربری شما غیرفعال است',
                'code' => 'ACCOUNT_INACTIVE'
            ], 403);
        }
        
        // بررسی تایید ایمیل
        if (getSetting('um_require_email_verification') && !$user['email_verified']) {
            jsonResponse([
                'success' => false,
                'message' => 'لطفاً ابتدا ایمیل خود را تایید کنید',
                'code' => 'EMAIL_NOT_VERIFIED',
                'data' => ['user_id' => $user['id']]
            ], 403);
        }
        
        // پاک کردن تلاش‌های ناموفق
        $securityManager->clearFailedLogins($email);
        
        // تولید JWT token
        $auth = new Auth();
        $tokenExpiry = $rememberMe ? (30 * 24 * 60 * 60) : (24 * 60 * 60); // 30 روز یا 1 روز
        
        $token = $auth->generateJWT([
            'user_id' => $user['id'],
            'email' => $user['email'],
            'name' => $user['name']
        ], $tokenExpiry);
        
        // بروزرسانی آخرین ورود
        $userManager->updateLastLogin($user['id']);
        
        // اجرای hook
        do_action('user_login', $user);
        
        jsonResponse([
            'success' => true,
            'message' => 'ورود موفق',
            'data' => [
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'status' => $user['status'],
                    'last_login' => $user['last_login']
                ],
                'token' => $token,
                'expires_at' => time() + $tokenExpiry
            ]
        ]);
        
    } catch (Exception $e) {
        logError('Login error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور',
            'code' => 'INTERNAL_ERROR'
        ], 500);
    }
}

/**
 * خروج کاربر
 */
function handleLogout($auth) {
    try {
        $user = $auth->getCurrentUser();
        
        if ($user) {
            // اجرای hook
            do_action('user_logout', $user);
            
            // در اینجا می‌توانید token را invalidate کنید
            // برای JWT معمولاً از blacklist استفاده می‌شود
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'خروج موفق'
        ]);
        
    } catch (Exception $e) {
        logError('Logout error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * درخواست بازیابی رمز عبور
 */
function handleForgotPassword($data, $userManager, $emailService) {
    try {
        if (empty($data['email'])) {
            jsonResponse([
                'success' => false,
                'message' => 'آدرس ایمیل الزامی است',
                'code' => 'MISSING_EMAIL'
            ], 400);
        }
        
        $email = $data['email'];
        $user = $userManager->getUserByEmail($email);
        
        if (!$user) {
            // برای امنیت، همیشه پیام موفقیت برمی‌گردانیم
            jsonResponse([
                'success' => true,
                'message' => 'در صورت وجود حساب، ایمیل بازیابی ارسال شد'
            ]);
            return;
        }
        
        // تولید token بازیابی
        $resetToken = $userManager->createPasswordResetToken($user['id']);
        
        if ($resetToken) {
            // ارسال ایمیل بازیابی
            $emailService->sendPasswordResetEmail($user, $resetToken);
            
            // اجرای hook
            do_action('password_reset_requested', $user);
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'ایمیل بازیابی رمز عبور ارسال شد'
        ]);
        
    } catch (Exception $e) {
        logError('Forgot password error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * بازیابی رمز عبور
 */
function handleResetPassword($data, $userManager) {
    try {
        if (empty($data['token']) || empty($data['password'])) {
            jsonResponse([
                'success' => false,
                'message' => 'توکن و رمز عبور جدید الزامی است',
                'code' => 'MISSING_REQUIRED_FIELDS'
            ], 400);
        }
        
        $token = $data['token'];
        $newPassword = $data['password'];
        
        // بررسی طول رمز عبور
        $minLength = getSetting('um_password_min_length', 8);
        if (strlen($newPassword) < $minLength) {
            jsonResponse([
                'success' => false,
                'message' => "رمز عبور باید حداقل {$minLength} کاراکتر باشد",
                'code' => 'PASSWORD_TOO_SHORT'
            ], 400);
        }
        
        // بازیابی رمز عبور
        $result = $userManager->resetPassword($token, $newPassword);
        
        if ($result['success']) {
            // اجرای hook
            do_action('password_reset_completed', $result['user']);
            
            jsonResponse([
                'success' => true,
                'message' => 'رمز عبور با موفقیت تغییر کرد'
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => $result['message'],
                'code' => $result['code']
            ], 400);
        }
        
    } catch (Exception $e) {
        logError('Reset password error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * تایید ایمیل
 */
function handleVerifyEmail($data, $userManager) {
    try {
        if (empty($data['token'])) {
            jsonResponse([
                'success' => false,
                'message' => 'توکن تایید الزامی است',
                'code' => 'MISSING_TOKEN'
            ], 400);
        }
        
        $result = $userManager->verifyEmail($data['token']);
        
        if ($result['success']) {
            // اجرای hook
            do_action('user_verified', $result['user']);
            
            jsonResponse([
                'success' => true,
                'message' => 'ایمیل با موفقیت تایید شد',
                'data' => [
                    'user' => [
                        'id' => $result['user']['id'],
                        'email' => $result['user']['email'],
                        'email_verified' => true
                    ]
                ]
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => $result['message'],
                'code' => $result['code']
            ], 400);
        }
        
    } catch (Exception $e) {
        logError('Email verification error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * ارسال مجدد ایمیل تایید
 */
function handleResendVerification($data, $userManager, $emailService) {
    try {
        if (empty($data['email'])) {
            jsonResponse([
                'success' => false,
                'message' => 'آدرس ایمیل الزامی است'
            ], 400);
        }
        
        $user = $userManager->getUserByEmail($data['email']);
        
        if (!$user) {
            jsonResponse([
                'success' => false,
                'message' => 'کاربری با این ایمیل یافت نشد'
            ], 404);
        }
        
        if ($user['email_verified']) {
            jsonResponse([
                'success' => false,
                'message' => 'ایمیل قبلاً تایید شده است'
            ], 400);
        }
        
        // ارسال مجدد ایمیل تایید
        $emailService->sendVerificationEmail($user);
        
        jsonResponse([
            'success' => true,
            'message' => 'ایمیل تایید مجدداً ارسال شد'
        ]);
        
    } catch (Exception $e) {
        logError('Resend verification error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * دریافت پروفایل کاربر
 */
function handleGetProfile($auth, $userManager) {
    try {
        $currentUser = $auth->getCurrentUser();
        $user = $userManager->getUserById($currentUser['user_id']);
        
        if (!$user) {
            jsonResponse([
                'success' => false,
                'message' => 'کاربر یافت نشد'
            ], 404);
        }
        
        // حذف رمز عبور از پاسخ
        unset($user['password']);
        
        // اضافه کردن meta fields
        $user['meta'] = $userManager->getUserMeta($user['id']);
        
        jsonResponse([
            'success' => true,
            'data' => [
                'user' => $user
            ]
        ]);
        
    } catch (Exception $e) {
        logError('Get profile error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * بروزرسانی پروفایل
 */
function handleUpdateProfile($data, $auth, $userManager) {
    try {
        $currentUser = $auth->getCurrentUser();
        $userId = $currentUser['user_id'];
        
        // فیلدهای قابل ویرایش
        $allowedFields = ['name', 'phone', 'bio', 'avatar'];
        $updateData = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        if (empty($updateData)) {
            jsonResponse([
                'success' => false,
                'message' => 'هیچ فیلدی برای بروزرسانی ارسال نشده'
            ], 400);
        }
        
        // بروزرسانی پروفایل
        $result = $userManager->updateUser($userId, $updateData);
        
        if ($result) {
            $user = $userManager->getUserById($userId);
            unset($user['password']);
            
            // اجرای hook
            do_action('profile_updated', $user);
            
            jsonResponse([
                'success' => true,
                'message' => 'پروفایل با موفقیت بروزرسانی شد',
                'data' => [
                    'user' => $user
                ]
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => 'خطا در بروزرسانی پروفایل'
            ], 500);
        }
        
    } catch (Exception $e) {
        logError('Update profile error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * دریافت لیست کاربران (مدیریت)
 */
function handleGetUsers($data, $userManager) {
    try {
        $page = max(1, intval($data['page'] ?? 1));
        $limit = min(100, max(10, intval($data['limit'] ?? 20)));
        $search = $data['search'] ?? '';
        $role = $data['role'] ?? '';
        $status = $data['status'] ?? '';
        
        $filters = [
            'search' => $search,
            'role' => $role,
            'status' => $status
        ];
        
        $result = $userManager->getUsers($page, $limit, $filters);
        
        jsonResponse([
            'success' => true,
            'data' => $result
        ]);
        
    } catch (Exception $e) {
        logError('Get users error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * دریافت کاربر خاص (مدیریت)
 */
function handleGetUser($data, $userManager) {
    try {
        if (empty($data['user_id'])) {
            jsonResponse([
                'success' => false,
                'message' => 'شناسه کاربر الزامی است'
            ], 400);
        }
        
        $user = $userManager->getUserById($data['user_id']);
        
        if (!$user) {
            jsonResponse([
                'success' => false,
                'message' => 'کاربر یافت نشد'
            ], 404);
        }
        
        unset($user['password']);
        $user['meta'] = $userManager->getUserMeta($user['id']);
        $user['roles'] = $userManager->getUserRoles($user['id']);
        
        jsonResponse([
            'success' => true,
            'data' => [
                'user' => $user
            ]
        ]);
        
    } catch (Exception $e) {
        logError('Get user error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * بروزرسانی کاربر (مدیریت)
 */
function handleUpdateUser($data, $userManager) {
    try {
        if (empty($data['user_id'])) {
            jsonResponse([
                'success' => false,
                'message' => 'شناسه کاربر الزامی است'
            ], 400);
        }
        
        $userId = $data['user_id'];
        unset($data['user_id']);
        
        // بررسی وجود کاربر
        if (!$userManager->getUserById($userId)) {
            jsonResponse([
                'success' => false,
                'message' => 'کاربر یافت نشد'
            ], 404);
        }
        
        $result = $userManager->updateUser($userId, $data);
        
        if ($result) {
            $user = $userManager->getUserById($userId);
            unset($user['password']);
            
            // اجرای hook
            do_action('user_updated', $user);
            
            jsonResponse([
                'success' => true,
                'message' => 'کاربر با موفقیت بروزرسانی شد',
                'data' => [
                    'user' => $user
                ]
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => 'خطا در بروزرسانی کاربر'
            ], 500);
        }
        
    } catch (Exception $e) {
        logError('Update user error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * حذف کاربر (مدیریت)
 */
function handleDeleteUser($data, $userManager) {
    try {
        if (empty($data['user_id'])) {
            jsonResponse([
                'success' => false,
                'message' => 'شناسه کاربر الزامی است'
            ], 400);
        }
        
        $userId = $data['user_id'];
        $user = $userManager->getUserById($userId);
        
        if (!$user) {
            jsonResponse([
                'success' => false,
                'message' => 'کاربر یافت نشد'
            ], 404);
        }
        
        $result = $userManager->deleteUser($userId);
        
        if ($result) {
            // اجرای hook
            do_action('user_deleted', $user);
            
            jsonResponse([
                'success' => true,
                'message' => 'کاربر با موفقیت حذف شد'
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => 'خطا در حذف کاربر'
            ], 500);
        }
        
    } catch (Exception $e) {
        logError('Delete user error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * تغییر وضعیت کاربر (مدیریت)
 */
function handleToggleUserStatus($data, $userManager) {
    try {
        if (empty($data['user_id'])) {
            jsonResponse([
                'success' => false,
                'message' => 'شناسه کاربر الزامی است'
            ], 400);
        }
        
        $userId = $data['user_id'];
        $user = $userManager->getUserById($userId);
        
        if (!$user) {
            jsonResponse([
                'success' => false,
                'message' => 'کاربر یافت نشد'
            ], 404);
        }
        
        $newStatus = $user['status'] === 'active' ? 'inactive' : 'active';
        $result = $userManager->updateUser($userId, ['status' => $newStatus]);
        
        if ($result) {
            jsonResponse([
                'success' => true,
                'message' => 'وضعیت کاربر تغییر کرد',
                'data' => [
                    'user_id' => $userId,
                    'new_status' => $newStatus
                ]
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => 'خطا در تغییر وضعیت'
            ], 500);
        }
        
    } catch (Exception $e) {
        logError('Toggle user status error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * دریافت آمار کاربران
 */
function handleGetUserStats($statsManager) {
    try {
        $stats = $statsManager->getUserStats();
        
        jsonResponse([
            'success' => true,
            'data' => $stats
        ]);
        
    } catch (Exception $e) {
        logError('Get user stats error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * دریافت آمار ثبت‌نام
 */
function handleGetRegistrationStats($data, $statsManager) {
    try {
        $period = $data['period'] ?? 'month'; // day, week, month, year
        $stats = $statsManager->getRegistrationStats($period);
        
        jsonResponse([
            'success' => true,
            'data' => $stats
        ]);
        
    } catch (Exception $e) {
        logError('Get registration stats error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * دریافت فعالیت‌های کاربران
 */
function handleGetUserActivity($data, $statsManager) {
    try {
        $page = max(1, intval($data['page'] ?? 1));
        $limit = min(100, max(10, intval($data['limit'] ?? 50)));
        $userId = $data['user_id'] ?? null;
        $action = $data['action'] ?? '';
        
        $filters = [
            'user_id' => $userId,
            'action' => $action
        ];
        
        $result = $statsManager->getUserActivity($page, $limit, $filters);
        
        jsonResponse([
            'success' => true,
            'data' => $result
        ]);
        
    } catch (Exception $e) {
        logError('Get user activity error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * دریافت تلاش‌های ورود ناموفق
 */
function handleGetLoginAttempts($data, $securityManager) {
    try {
        $page = max(1, intval($data['page'] ?? 1));
        $limit = min(100, max(10, intval($data['limit'] ?? 50)));
        
        $result = $securityManager->getLoginAttempts($page, $limit);
        
        jsonResponse([
            'success' => true,
            'data' => $result
        ]);
        
    } catch (Exception $e) {
        logError('Get login attempts error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * پاک کردن تلاش‌های ورود ناموفق
 */
function handleClearLoginAttempts($data, $securityManager) {
    try {
        $email = $data['email'] ?? '';
        
        if ($email) {
            $result = $securityManager->clearFailedLogins($email);
        } else {
            $result = $securityManager->clearAllFailedLogins();
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'تلاش‌های ناموفق پاک شد'
        ]);
        
    } catch (Exception $e) {
        logError('Clear login attempts error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * دریافت نقش‌ها
 */
function handleGetRoles() {
    try {
        global $db;
        
        $stmt = $db->prepare("SELECT * FROM um_roles ORDER BY name");
        $stmt->execute();
        $roles = $stmt->fetchAll();
        
        jsonResponse([
            'success' => true,
            'data' => [
                'roles' => $roles
            ]
        ]);
        
    } catch (Exception $e) {
        logError('Get roles error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * ایجاد نقش جدید
 */
function handleCreateRole($data) {
    try {
        $required = ['name', 'display_name'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                jsonResponse([
                    'success' => false,
                    'message' => "فیلد {$field} الزامی است"
                ], 400);
            }
        }
        
        global $db;
        
        $stmt = $db->prepare("
            INSERT INTO um_roles (name, display_name, description, capabilities) 
            VALUES (?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([
            $data['name'],
            $data['display_name'],
            $data['description'] ?? '',
            json_encode($data['capabilities'] ?? [])
        ]);
        
        if ($result) {
            $roleId = $db->lastInsertId();
            
            jsonResponse([
                'success' => true,
                'message' => 'نقش با موفقیت ایجاد شد',
                'data' => [
                    'role_id' => $roleId
                ]
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => 'خطا در ایجاد نقش'
            ], 500);
        }
        
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            jsonResponse([
                'success' => false,
                'message' => 'نقش با این نام از قبل وجود دارد'
            ], 409);
        }
        
        logError('Create role error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * بروزرسانی نقش
 */
function handleUpdateRole($data) {
    try {
        if (empty($data['role_id'])) {
            jsonResponse([
                'success' => false,
                'message' => 'شناسه نقش الزامی است'
            ], 400);
        }
        
        global $db;
        
        $roleId = $data['role_id'];
        unset($data['role_id']);
        
        $updateFields = [];
        $values = [];
        
        $allowedFields = ['display_name', 'description', 'capabilities'];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateFields[] = "{$field} = ?";
                $values[] = $field === 'capabilities' ? json_encode($data[$field]) : $data[$field];
            }
        }
        
        if (empty($updateFields)) {
            jsonResponse([
                'success' => false,
                'message' => 'هیچ فیلدی برای بروزرسانی ارسال نشده'
            ], 400);
        }
        
        $values[] = $roleId;
        
        $stmt = $db->prepare("
            UPDATE um_roles 
            SET " . implode(', ', $updateFields) . " 
            WHERE id = ?
        ");
        
        $result = $stmt->execute($values);
        
        if ($result) {
            jsonResponse([
                'success' => true,
                'message' => 'نقش با موفقیت بروزرسانی شد'
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => 'خطا در بروزرسانی نقش'
            ], 500);
        }
        
    } catch (Exception $e) {
        logError('Update role error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * حذف نقش
 */
function handleDeleteRole($data) {
    try {
        if (empty($data['role_id'])) {
            jsonResponse([
                'success' => false,
                'message' => 'شناسه نقش الزامی است'
            ], 400);
        }
        
        global $db;
        
        $roleId = $data['role_id'];
        
        // بررسی استفاده شدن نقش
        $stmt = $db->prepare("SELECT COUNT(*) FROM um_user_roles WHERE role_id = ?");
        $stmt->execute([$roleId]);
        $usageCount = $stmt->fetchColumn();
        
        if ($usageCount > 0) {
            jsonResponse([
                'success' => false,
                'message' => 'این نقش در حال استفاده است و قابل حذف نیست'
            ], 400);
        }
        
        $stmt = $db->prepare("DELETE FROM um_roles WHERE id = ?");
        $result = $stmt->execute([$roleId]);
        
        if ($result) {
            jsonResponse([
                'success' => true,
                'message' => 'نقش با موفقیت حذف شد'
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => 'خطا در حذف نقش'
            ], 500);
        }
        
    } catch (Exception $e) {
        logError('Delete role error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}

/**
 * اختصاص نقش به کاربر
 */
function handleAssignRole($data) {
    try {
        if (empty($data['user_id']) || empty($data['role_id'])) {
            jsonResponse([
                'success' => false,
                'message' => 'شناسه کاربر و نقش الزامی است'
            ], 400);
        }
        
        global $db;
        
        $userId = $data['user_id'];
        $roleId = $data['role_id'];
        
        // بررسی وجود کاربر و نقش
        $stmt = $db->prepare("SELECT COUNT(*) FROM um_users WHERE id = ?");
        $stmt->execute([$userId]);
        if (!$stmt->fetchColumn()) {
            jsonResponse([
                'success' => false,
                'message' => 'کاربر یافت نشد'
            ], 404);
        }
        
        $stmt = $db->prepare("SELECT COUNT(*) FROM um_roles WHERE id = ?");
        $stmt->execute([$roleId]);
        if (!$stmt->fetchColumn()) {
            jsonResponse([
                'success' => false,
                'message' => 'نقش یافت نشد'
            ], 404);
        }
        
        // اختصاص نقش
        $stmt = $db->prepare("
            INSERT IGNORE INTO um_user_roles (user_id, role_id, assigned_by) 
            VALUES (?, ?, ?)
        ");
        
        $auth = new Auth();
        $currentUser = $auth->getCurrentUser();
        $assignedBy = $currentUser ? $currentUser['user_id'] : null;
        
        $result = $stmt->execute([$userId, $roleId, $assignedBy]);
        
        if ($result) {
            // اجرای hook
            do_action('role_assigned', ['user_id' => $userId, 'role_id' => $roleId]);
            
            jsonResponse([
                'success' => true,
                'message' => 'نقش با موفقیت اختصاص یافت'
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => 'خطا در اختصاص نقش'
            ], 500);
        }
        
    } catch (Exception $e) {
        logError('Assign role error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطای داخلی سرور'
        ], 500);
    }
}
        