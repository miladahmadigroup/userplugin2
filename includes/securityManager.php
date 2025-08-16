<?php
/**
 * کلاس مدیریت امنیت
 * 
 * @package UserManagement
 * @version 1.0.0
 */

class SecurityManager {
    private $db;
    private $maxAttempts;
    private $lockoutDuration;
    
    public function __construct() {
        global $db;
        $this->db = $db;
        $this->maxAttempts = getSetting('um_max_login_attempts', 5);
        $this->lockoutDuration = getSetting('um_lockout_duration', 900); // 15 دقیقه
    }
    
    /**
     * ثبت تلاش ناموفق ورود
     */
    public function recordFailedLogin($email, $ipAddress = null) {
        try {
            $ipAddress = $ipAddress ?: ($_SERVER['REMOTE_ADDR'] ?? '');
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            // بررسی وجود رکورد قبلی
            $stmt = $this->db->prepare("
                SELECT id, attempts FROM um_login_attempts 
                WHERE email = ? AND ip_address = ?
            ");
            $stmt->execute([$email, $ipAddress]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                // بروزرسانی تلاش موجود
                $newAttempts = $existing['attempts'] + 1;
                $lockedUntil = null;
                
                if ($newAttempts >= $this->maxAttempts) {
                    $lockedUntil = date('Y-m-d H:i:s', time() + $this->lockoutDuration);
                }
                
                $stmt = $this->db->prepare("
                    UPDATE um_login_attempts 
                    SET attempts = ?, locked_until = ?, last_attempt = NOW(), updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$newAttempts, $lockedUntil, $existing['id']]);
                
            } else {
                // ایجاد رکورد جدید
                $stmt = $this->db->prepare("
                    INSERT INTO um_login_attempts 
                    (email, ip_address, user_agent, attempts, last_attempt) 
                    VALUES (?, ?, ?, 1, NOW())
                ");
                $stmt->execute([$email, $ipAddress, $userAgent]);
            }
            
            // لاگ امنیتی
            $this->logSecurityEvent('failed_login_attempt', [
                'email' => $email,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'attempts' => $newAttempts ?? 1
            ]);
            
            return true;
            
        } catch (Exception $e) {
            logError('SecurityManager::recordFailedLogin - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * بررسی مسدود بودن ورود
     */
    public function isLoginBlocked($email, $ipAddress = null) {
        try {
            $ipAddress = $ipAddress ?: ($_SERVER['REMOTE_ADDR'] ?? '');
            
            $stmt = $this->db->prepare("
                SELECT attempts, locked_until FROM um_login_attempts 
                WHERE email = ? AND ip_address = ?
            ");
            $stmt->execute([$email, $ipAddress]);
            $attempt = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$attempt) {
                return false;
            }
            
            // بررسی تعداد تلاش‌ها
            if ($attempt['attempts'] < $this->maxAttempts) {
                return false;
            }
            
            // بررسی زمان قفل
            if ($attempt['locked_until'] && strtotime($attempt['locked_until']) > time()) {
                return true;
            }
            
            // در صورت انقضای زمان قفل، پاک کردن رکورد
            if ($attempt['locked_until'] && strtotime($attempt['locked_until']) <= time()) {
                $this->clearFailedLogins($email, $ipAddress);
                return false;
            }
            
            return false;
            
        } catch (Exception $e) {
            logError('SecurityManager::isLoginBlocked - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * دریافت زمان باقی‌مانده قفل
     */
    public function getLockoutTime($email, $ipAddress = null) {
        try {
            $ipAddress = $ipAddress ?: ($_SERVER['REMOTE_ADDR'] ?? '');
            
            $stmt = $this->db->prepare("
                SELECT locked_until FROM um_login_attempts 
                WHERE email = ? AND ip_address = ? AND locked_until > NOW()
            ");
            $stmt->execute([$email, $ipAddress]);
            $lockedUntil = $stmt->fetchColumn();
            
            if ($lockedUntil) {
                $remainingTime = strtotime($lockedUntil) - time();
                return ceil($remainingTime / 60); // برگرداندن دقیقه
            }
            
            return 0;
            
        } catch (Exception $e) {
            logError('SecurityManager::getLockoutTime - ' . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * پاک کردن تلاش‌های ناموفق
     */
    public function clearFailedLogins($email, $ipAddress = null) {
        try {
            if ($ipAddress) {
                $stmt = $this->db->prepare("
                    DELETE FROM um_login_attempts 
                    WHERE email = ? AND ip_address = ?
                ");
                $stmt->execute([$email, $ipAddress]);
            } else {
                $stmt = $this->db->prepare("
                    DELETE FROM um_login_attempts 
                    WHERE email = ?
                ");
                $stmt->execute([$email]);
            }
            
            return true;
            
        } catch (Exception $e) {
            logError('SecurityManager::clearFailedLogins - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * پاک کردن همه تلاش‌های ناموفق
     */
    public function clearAllFailedLogins() {
        try {
            $stmt = $this->db->prepare("DELETE FROM um_login_attempts");
            $stmt->execute();
            
            return true;
            
        } catch (Exception $e) {
            logError('SecurityManager::clearAllFailedLogins - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * دریافت لیست تلاش‌های ورود
     */
    public function getLoginAttempts($page = 1, $limit = 50, $filters = []) {
        try {
            $offset = ($page - 1) * $limit;
            
            // ساخت کوئری با فیلترها
            $whereConditions = ['1=1'];
            $params = [];
            
            if (!empty($filters['email'])) {
                $whereConditions[] = "email LIKE ?";
                $params[] = '%' . $filters['email'] . '%';
            }
            
            if (!empty($filters['ip_address'])) {
                $whereConditions[] = "ip_address = ?";
                $params[] = $filters['ip_address'];
            }
            
            if (!empty($filters['blocked_only'])) {
                $whereConditions[] = "locked_until > NOW()";
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            // شمارش کل
            $countSql = "SELECT COUNT(*) FROM um_login_attempts WHERE {$whereClause}";
            $stmt = $this->db->prepare($countSql);
            $stmt->execute($params);
            $total = $stmt->fetchColumn();
            
            // دریافت داده‌ها
            $sql = "
                SELECT *, 
                       CASE 
                           WHEN locked_until > NOW() THEN 'blocked'
                           WHEN attempts >= ? THEN 'max_attempts'
                           ELSE 'active'
                       END as status
                FROM um_login_attempts 
                WHERE {$whereClause}
                ORDER BY last_attempt DESC 
                LIMIT ? OFFSET ?
            ";
            
            $params = array_merge([$this->maxAttempts], $params, [$limit, $offset]);
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $attempts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'attempts' => $attempts,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ];
            
        } catch (Exception $e) {
            logError('SecurityManager::getLoginAttempts - ' . $e->getMessage());
            return [
                'attempts' => [],
                'total' => 0,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => 0
            ];
        }
    }
    
    /**
     * تشخیص IP مشکوک
     */
    public function detectSuspiciousIP($ipAddress = null) {
        try {
            $ipAddress = $ipAddress ?: ($_SERVER['REMOTE_ADDR'] ?? '');
            
            // بررسی تعداد تلاش‌های ناموفق در ساعت گذشته
            $stmt = $this->db->prepare("
                SELECT COUNT(DISTINCT email) as unique_emails,
                       SUM(attempts) as total_attempts
                FROM um_login_attempts 
                WHERE ip_address = ? AND last_attempt > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ");
            $stmt->execute([$ipAddress]);
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $isSuspicious = false;
            $reasons = [];
            
            // بیش از 5 ایمیل مختلف در یک ساعت
            if ($stats['unique_emails'] > 5) {
                $isSuspicious = true;
                $reasons[] = 'multiple_emails';
            }
            
            // بیش از 20 تلاش در یک ساعت
            if ($stats['total_attempts'] > 20) {
                $isSuspicious = true;
                $reasons[] = 'high_attempts';
            }
            
            // بررسی الگوهای رفتاری
            if ($this->checkBehaviorPattern($ipAddress)) {
                $isSuspicious = true;
                $reasons[] = 'suspicious_pattern';
            }
            
            if ($isSuspicious) {
                $this->logSecurityEvent('suspicious_ip_detected', [
                    'ip_address' => $ipAddress,
                    'reasons' => $reasons,
                    'stats' => $stats
                ]);
            }
            
            return [
                'is_suspicious' => $isSuspicious,
                'reasons' => $reasons,
                'stats' => $stats
            ];
            
        } catch (Exception $e) {
            logError('SecurityManager::detectSuspiciousIP - ' . $e->getMessage());
            return [
                'is_suspicious' => false,
                'reasons' => [],
                'stats' => []
            ];
        }
    }
    
    /**
     * بررسی الگوی رفتاری مشکوک
     */
    private function checkBehaviorPattern($ipAddress) {
        try {
            // بررسی درخواست‌های متوالی در زمان کوتاه
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM um_login_attempts 
                WHERE ip_address = ? 
                AND last_attempt > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                AND attempts = 1
            ");
            $stmt->execute([$ipAddress]);
            $recentAttempts = $stmt->fetchColumn();
            
            // بیش از 10 تلاش جدید در 5 دقیقه
            if ($recentAttempts > 10) {
                return true;
            }
            
            // بررسی تنوع User-Agent (احتمال bot)
            $stmt = $this->db->prepare("
                SELECT COUNT(DISTINCT user_agent) as unique_agents,
                       COUNT(*) as total_attempts
                FROM um_login_attempts 
                WHERE ip_address = ? 
                AND last_attempt > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ");
            $stmt->execute([$ipAddress]);
            $agents = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // تعداد User-Agent کم نسبت به تلاش‌ها (نشانه bot)
            if ($agents['total_attempts'] > 0 && $agents['unique_agents'] / $agents['total_attempts'] < 0.1) {
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            logError('SecurityManager::checkBehaviorPattern - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * مسدود کردن IP
     */
    public function blockIP($ipAddress, $duration = 3600, $reason = 'manual_block') {
        try {
            $blockedUntil = date('Y-m-d H:i:s', time() + $duration);
            
            $stmt = $this->db->prepare("
                INSERT INTO um_login_attempts (email, ip_address, attempts, locked_until, user_agent)
                VALUES ('BLOCKED', ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                attempts = ?, locked_until = ?, updated_at = NOW()
            ");
            
            $stmt->execute([
                $ipAddress,
                $this->maxAttempts,
                $blockedUntil,
                $reason,
                $this->maxAttempts,
                $blockedUntil
            ]);
            
            $this->logSecurityEvent('ip_blocked', [
                'ip_address' => $ipAddress,
                'duration' => $duration,
                'reason' => $reason,
                'blocked_until' => $blockedUntil
            ]);
            
            return true;
            
        } catch (Exception $e) {
            logError('SecurityManager::blockIP - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * رفع مسدودیت IP
     */
    public function unblockIP($ipAddress) {
        try {
            $stmt = $this->db->prepare("
                DELETE FROM um_login_attempts 
                WHERE ip_address = ?
            ");
            $stmt->execute([$ipAddress]);
            
            $this->logSecurityEvent('ip_unblocked', [
                'ip_address' => $ipAddress
            ]);
            
            return true;
            
        } catch (Exception $e) {
            logError('SecurityManager::unblockIP - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * اعتبارسنجی قدرت رمز عبور
     */
    public function validatePasswordStrength($password, $minLength = null) {
        $minLength = $minLength ?: getSetting('um_password_min_length', 8);
        
        $errors = [];
        $score = 0;
        
        // طول رمز
        if (strlen($password) < $minLength) {
            $errors[] = "رمز عبور باید حداقل {$minLength} کاراکتر باشد";
        } else {
            $score += 1;
        }
        
        // حروف کوچک
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "رمز عبور باید شامل حروف کوچک انگلیسی باشد";
        } else {
            $score += 1;
        }
        
        // حروف بزرگ
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "رمز عبور باید شامل حروف بزرگ انگلیسی باشد";
        } else {
            $score += 1;
        }
        
        // اعداد
        if (!preg_match('/\d/', $password)) {
            $errors[] = "رمز عبور باید شامل اعداد باشد";
        } else {
            $score += 1;
        }
        
        // کاراکترهای ویژه
        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $errors[] = "رمز عبور باید شامل کاراکترهای ویژه باشد";
        } else {
            $score += 1;
        }
        
        // بررسی رمزهای رایج
        $commonPasswords = [
            '123456', 'password', '123456789', '12345678', '12345',
            '1234567', '1234567890', 'qwerty', 'abc123', '111111',
            'password123', '123123', 'admin', 'letmein', 'welcome'
        ];
        
        if (in_array(strtolower($password), $commonPasswords)) {
            $errors[] = "رمز عبور انتخابی بسیار رایج است";
            $score = 0;
        }
        
        // تعیین سطح قدرت
        $strength = 'weak';
        if ($score >= 4) {
            $strength = 'strong';
        } elseif ($score >= 2) {
            $strength = 'medium';
        }
        
        return [
            'is_valid' => empty($errors),
            'errors' => $errors,
            'score' => $score,
            'strength' => $strength
        ];
    }
    
    /**
     * رمزنگاری داده‌های حساس
     */
    public function encryptSensitiveData($data, $key = null) {
        try {
            $key = $key ?: getSetting('um_encryption_key', 'default_key_change_this');
            $method = 'AES-256-CBC';
            $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($method));
            
            $encrypted = openssl_encrypt($data, $method, $key, 0, $iv);
            return base64_encode($encrypted . '::' . $iv);
            
        } catch (Exception $e) {
            logError('SecurityManager::encryptSensitiveData - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * رمزگشایی داده‌های حساس
     */
    public function decryptSensitiveData($encryptedData, $key = null) {
        try {
            $key = $key ?: getSetting('um_encryption_key', 'default_key_change_this');
            $method = 'AES-256-CBC';
            
            list($encrypted, $iv) = explode('::', base64_decode($encryptedData), 2);
            return openssl_decrypt($encrypted, $method, $key, 0, $iv);
            
        } catch (Exception $e) {
            logError('SecurityManager::decryptSensitiveData - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * تولید token امن
     */
    public function generateSecureToken($length = 32) {
        try {
            return bin2hex(random_bytes($length));
        } catch (Exception $e) {
            // fallback برای سیستم‌های قدیمی
            return bin2hex(openssl_random_pseudo_bytes($length));
        }
    }
    
    /**
     * اعتبارسنجی CSRF Token
     */
    public function validateCSRFToken($token, $action = 'default') {
        if (!isset($_SESSION['csrf_tokens'][$action])) {
            return false;
        }
        
        $isValid = hash_equals($_SESSION['csrf_tokens'][$action], $token);
        
        // حذف token پس از استفاده (one-time use)
        unset($_SESSION['csrf_tokens'][$action]);
        
        return $isValid;
    }
    
    /**
     * تولید CSRF Token
     */
    public function generateCSRFToken($action = 'default') {
        if (!isset($_SESSION['csrf_tokens'])) {
            $_SESSION['csrf_tokens'] = [];
        }
        
        $token = $this->generateSecureToken(16);
        $_SESSION['csrf_tokens'][$action] = $token;
        
        return $token;
    }
    
    /**
     * پاکسازی session های منقضی
     */
    public function cleanupExpiredSessions() {
        try {
            // پاک کردن token های منقضی تایید ایمیل
            $stmt = $this->db->prepare("
                DELETE FROM um_email_verifications 
                WHERE expires_at < NOW()
            ");
            $stmt->execute();
            
            // پاک کردن token های منقضی بازیابی رمز
            $stmt = $this->db->prepare("
                DELETE FROM um_password_resets 
                WHERE expires_at < NOW()
            ");
            $stmt->execute();
            
            // پاک کردن قفل‌های منقضی ورود
            $stmt = $this->db->prepare("
                DELETE FROM um_login_attempts 
                WHERE locked_until < NOW() AND locked_until IS NOT NULL
            ");
            $stmt->execute();
            
            // پاک کردن فعالیت‌های قدیمی (بیش از 6 ماه)
            $stmt = $this->db->prepare("
                DELETE FROM um_user_activity 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH)
            ");
            $stmt->execute();
            
            return true;
            
        } catch (Exception $e) {
            logError('SecurityManager::cleanupExpiredSessions - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * بررسی امنیت IP
     */
    public function checkIPSecurity($ipAddress = null) {
        try {
            $ipAddress = $ipAddress ?: ($_SERVER['REMOTE_ADDR'] ?? '');
            
            $checks = [
                'is_blocked' => $this->isIPBlocked($ipAddress),
                'is_suspicious' => $this->detectSuspiciousIP($ipAddress)['is_suspicious'],
                'is_private' => $this->isPrivateIP($ipAddress),
                'is_tor' => $this->isTorIP($ipAddress),
                'country' => $this->getIPCountry($ipAddress)
            ];
            
            return $checks;
            
        } catch (Exception $e) {
            logError('SecurityManager::checkIPSecurity - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * بررسی IP خصوصی
     */
    private function isPrivateIP($ip) {
        return !filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }
    
    /**
     * بررسی IP مسدود
     */
    private function isIPBlocked($ipAddress) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM um_login_attempts 
                WHERE ip_address = ? AND locked_until > NOW()
            ");
            $stmt->execute([$ipAddress]);
            return $stmt->fetchColumn() > 0;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * تشخیص IP تور (ساده)
     */
    private function isTorIP($ipAddress) {
        // لیست ساده IP های معروف Tor
        $torIPs = [
            // می‌توان از API های تشخیص Tor استفاده کرد
        ];
        
        return in_array($ipAddress, $torIPs);
    }
    
    /**
     * تشخیص کشور IP
     */
    private function getIPCountry($ipAddress) {
        // می‌توان از سرویس‌های GeoIP استفاده کرد
        return 'Unknown';
    }
    
    /**
     * لاگ رویداد امنیتی
     */
    public function logSecurityEvent($event, $data = []) {
        try {
            $logData = [
                'timestamp' => date('Y-m-d H:i:s'),
                'event' => $event,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'data' => $data
            ];
            
            $logEntry = json_encode($logData, JSON_UNESCAPED_UNICODE) . PHP_EOL;
            file_put_contents(__DIR__ . '/../logs/security.log', $logEntry, FILE_APPEND | LOCK_EX);
            
            // در صورت بحرانی بودن، ارسال اطلاعیه
            $criticalEvents = [
                'multiple_failed_logins',
                'suspicious_ip_detected',
                'brute_force_attack',
                'sql_injection_attempt'
            ];
            
            if (in_array($event, $criticalEvents)) {
                $this->notifyAdmins($event, $logData);
            }
            
        } catch (Exception $e) {
            logError('SecurityManager::logSecurityEvent - ' . $e->getMessage());
        }
    }
    
    /**
     * اطلاع‌رسانی به ادمین‌ها
     */
    private function notifyAdmins($event, $data) {
        try {
            // ارسال ایمیل یا پیامک به ادمین‌ها
            $adminEmails = getSetting('um_admin_emails', []);
            
            if (!empty($adminEmails)) {
                $subject = "هشدار امنیتی: {$event}";
                $message = "رویداد امنیتی مشکوک شناسایی شد:\n\n";
                $message .= "نوع رویداد: {$event}\n";
                $message .= "IP: " . ($data['ip_address'] ?? 'نامشخص') . "\n";
                $message .= "زمان: " . ($data['timestamp'] ?? 'نامشخص') . "\n";
                $message .= "جزئیات: " . json_encode($data['data'] ?? [], JSON_UNESCAPED_UNICODE);
                
                foreach ($adminEmails as $email) {
                    mail($email, $subject, $message);
                }
            }
            
        } catch (Exception $e) {
            logError('SecurityManager::notifyAdmins - ' . $e->getMessage());
        }
    }
    
    /**
     * دریافت آمار امنیتی
     */
    public function getSecurityStats() {
        try {
            $stats = [];
            
            // تلاش‌های ناموفق امروز
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM um_login_attempts 
                WHERE DATE(last_attempt) = CURDATE()
            ");
            $stmt->execute();
            $stats['failed_attempts_today'] = $stmt->fetchColumn();
            
            // IP های مسدود
            $stmt = $this->db->prepare("
                SELECT COUNT(DISTINCT ip_address) FROM um_login_attempts 
                WHERE locked_until > NOW()
            ");
            $stmt->execute();
            $stats['blocked_ips'] = $stmt->fetchColumn();
            
            // کاربران مسدود
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM um_users 
                WHERE status = 'suspended'
            ");
            $stmt->execute();
            $stats['suspended_users'] = $stmt->fetchColumn();
            
            // فعالیت مشکوک در ساعت گذشته
            $stmt = $this->db->prepare("
                SELECT COUNT(DISTINCT ip_address) FROM um_login_attempts 
                WHERE last_attempt > DATE_SUB(NOW(), INTERVAL 1 HOUR)
                AND attempts >= ?
            ");
            $stmt->execute([$this->maxAttempts]);
            $stats['suspicious_activity'] = $stmt->fetchColumn();
            
            return $stats;
            
        } catch (Exception $e) {
            logError('SecurityManager::getSecurityStats - ' . $e->getMessage());
            return [];
        }
    }
}