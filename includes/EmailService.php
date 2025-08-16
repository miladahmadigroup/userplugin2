<?php
/**
 * کلاس سرویس ایمیل
 * 
 * @package UserManagement
 * @version 1.0.0
 */

class UserManagementEmailService {
    private $fromName;
    private $fromEmail;
    private $templates;
    
    public function __construct() {
        $this->fromName = getSetting('um_email_from_name', 'سیستم مدیریت کاربران');
        $this->fromEmail = getSetting('um_email_from_address', 'noreply@yoursite.com');
        $this->loadTemplates();
    }
    
    /**
     * بارگذاری قالب‌های ایمیل
     */
    private function loadTemplates() {
        $this->templates = [
            'verification' => [
                'subject' => 'تایید آدرس ایمیل شما',
                'template' => 'email_verification'
            ],
            'password_reset' => [
                'subject' => 'بازیابی رمز عبور',
                'template' => 'password_reset'
            ],
            'welcome' => [
                'subject' => 'خوش آمدید!',
                'template' => 'welcome'
            ],
            'account_activated' => [
                'subject' => 'حساب کاربری شما فعال شد',
                'template' => 'account_activated'
            ],
            'account_suspended' => [
                'subject' => 'حساب کاربری شما مسدود شد',
                'template' => 'account_suspended'
            ],
            'password_changed' => [
                'subject' => 'رمز عبور شما تغییر کرد',
                'template' => 'password_changed'
            ],
            'email_changed' => [
                'subject' => 'آدرس ایمیل شما تغییر کرد',
                'template' => 'email_changed'
            ],
            'security_alert' => [
                'subject' => 'هشدار امنیتی',
                'template' => 'security_alert'
            ]
        ];
    }
    
    /**
     * ارسال ایمیل تایید
     */
    public function sendVerificationEmail($user) {
        try {
            require_once __DIR__ . '/UserManager.php';
            $userManager = new UserManager();
            
            $token = $userManager->createEmailVerificationToken($user['id']);
            if (!$token) {
                throw new Exception('خطا در تولید token تایید');
            }
            
            $verificationLink = BASE_URL . '/verify-email?token=' . $token;
            
            $variables = [
                'user_name' => $user['name'],
                'user_email' => $user['email'],
                'verification_link' => $verificationLink,
                'site_name' => getSetting('site_name', 'سایت ما'),
                'expiry_hours' => 24
            ];
            
            return $this->sendEmail(
                $user['email'],
                $user['name'],
                'verification',
                $variables
            );
            
        } catch (Exception $e) {
            logError('EmailService::sendVerificationEmail - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ارسال ایمیل بازیابی رمز
     */
    public function sendPasswordResetEmail($user, $token) {
        try {
            $resetLink = BASE_URL . '/reset-password?token=' . $token;
            
            $variables = [
                'user_name' => $user['name'],
                'user_email' => $user['email'],
                'reset_link' => $resetLink,
                'site_name' => getSetting('site_name', 'سایت ما'),
                'expiry_hours' => 1,
                'support_email' => getSetting('support_email', 'support@yoursite.com')
            ];
            
            return $this->sendEmail(
                $user['email'],
                $user['name'],
                'password_reset',
                $variables
            );
            
        } catch (Exception $e) {
            logError('EmailService::sendPasswordResetEmail - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ارسال ایمیل خوش‌آمدگویی
     */
    public function sendWelcomeEmail($user) {
        try {
            $variables = [
                'user_name' => $user['name'],
                'user_email' => $user['email'],
                'site_name' => getSetting('site_name', 'سایت ما'),
                'login_url' => BASE_URL . '/login',
                'support_email' => getSetting('support_email', 'support@yoursite.com'),
                'dashboard_url' => BASE_URL . '/dashboard'
            ];
            
            return $this->sendEmail(
                $user['email'],
                $user['name'],
                'welcome',
                $variables
            );
            
        } catch (Exception $e) {
            logError('EmailService::sendWelcomeEmail - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ارسال اطلاعیه فعال‌سازی حساب
     */
    public function sendAccountActivatedEmail($user) {
        try {
            $variables = [
                'user_name' => $user['name'],
                'site_name' => getSetting('site_name', 'سایت ما'),
                'login_url' => BASE_URL . '/login',
                'dashboard_url' => BASE_URL . '/dashboard'
            ];
            
            return $this->sendEmail(
                $user['email'],
                $user['name'],
                'account_activated',
                $variables
            );
            
        } catch (Exception $e) {
            logError('EmailService::sendAccountActivatedEmail - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ارسال اطلاعیه مسدودسازی حساب
     */
    public function sendAccountSuspendedEmail($user, $reason = '') {
        try {
            $variables = [
                'user_name' => $user['name'],
                'site_name' => getSetting('site_name', 'سایت ما'),
                'reason' => $reason ?: 'نقض قوانین سایت',
                'support_email' => getSetting('support_email', 'support@yoursite.com'),
                'appeal_url' => BASE_URL . '/appeal'
            ];
            
            return $this->sendEmail(
                $user['email'],
                $user['name'],
                'account_suspended',
                $variables
            );
            
        } catch (Exception $e) {
            logError('EmailService::sendAccountSuspendedEmail - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ارسال اطلاعیه تغییر رمز
     */
    public function sendPasswordChangedEmail($user) {
        try {
            $variables = [
                'user_name' => $user['name'],
                'site_name' => getSetting('site_name', 'سایت ما'),
                'change_time' => date('Y/m/d H:i'),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'نامشخص',
                'support_email' => getSetting('support_email', 'support@yoursite.com')
            ];
            
            return $this->sendEmail(
                $user['email'],
                $user['name'],
                'password_changed',
                $variables
            );
            
        } catch (Exception $e) {
            logError('EmailService::sendPasswordChangedEmail - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ارسال اطلاعیه تغییر ایمیل
     */
    public function sendEmailChangedNotification($oldEmail, $newEmail, $user) {
        try {
            $variables = [
                'user_name' => $user['name'],
                'old_email' => $oldEmail,
                'new_email' => $newEmail,
                'site_name' => getSetting('site_name', 'سایت ما'),
                'change_time' => date('Y/m/d H:i'),
                'support_email' => getSetting('support_email', 'support@yoursite.com')
            ];
            
            // ارسال به ایمیل قدیمی
            $this->sendEmail(
                $oldEmail,
                $user['name'],
                'email_changed',
                $variables
            );
            
            // ارسال تایید به ایمیل جدید
            return $this->sendVerificationEmail($user);
            
        } catch (Exception $e) {
            logError('EmailService::sendEmailChangedNotification - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ارسال هشدار امنیتی
     */
    public function sendSecurityAlert($user, $alertType, $details = []) {
        try {
            $alertMessages = [
                'suspicious_login' => 'ورود مشکوک از مکان جدید',
                'multiple_failed_attempts' => 'تلاش‌های ناموفق متعدد برای ورود',
                'password_reset_request' => 'درخواست بازیابی رمز عبور',
                'account_access_attempt' => 'تلاش برای دسترسی به حساب'
            ];
            
            $variables = [
                'user_name' => $user['name'],
                'alert_type' => $alertMessages[$alertType] ?? $alertType,
                'alert_time' => date('Y/m/d H:i'),
                'ip_address' => $details['ip_address'] ?? ($_SERVER['REMOTE_ADDR'] ?? 'نامشخص'),
                'user_agent' => $details['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? 'نامشخص'),
                'location' => $details['location'] ?? 'نامشخص',
                'site_name' => getSetting('site_name', 'سایت ما'),
                'support_email' => getSetting('support_email', 'support@yoursite.com'),
                'security_url' => BASE_URL . '/profile#security'
            ];
            
            return $this->sendEmail(
                $user['email'],
                $user['name'],
                'security_alert',
                $variables
            );
            
        } catch (Exception $e) {
            logError('EmailService::sendSecurityAlert - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ارسال ایمیل با قالب
     */
    private function sendEmail($toEmail, $toName, $templateKey, $variables = []) {
        try {
            if (!isset($this->templates[$templateKey])) {
                throw new Exception("قالب ایمیل '{$templateKey}' یافت نشد");
            }
            
            $template = $this->templates[$templateKey];
            $subject = $this->replaceVariables($template['subject'], $variables);
            $body = $this->getEmailTemplate($template['template'], $variables);
            
            return $this->sendRawEmail($toEmail, $toName, $subject, $body);
            
        } catch (Exception $e) {
            logError('EmailService::sendEmail - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ارسال ایمیل خام
     */
    private function sendRawEmail($toEmail, $toName, $subject, $body) {
        try {
            // تنظیمات SMTP
            $smtpEnabled = getSetting('um_smtp_enabled', false);
            
            if ($smtpEnabled) {
                return $this->sendSMTPEmail($toEmail, $toName, $subject, $body);
            } else {
                return $this->sendPHPMailEmail($toEmail, $toName, $subject, $body);
            }
            
        } catch (Exception $e) {
            logError('EmailService::sendRawEmail - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ارسال ایمیل با SMTP
     */
    private function sendSMTPEmail($toEmail, $toName, $subject, $body) {
        try {
            // پیاده‌سازی SMTP (می‌توان از PHPMailer استفاده کرد)
            // برای سادگی از mail() استفاده می‌کنیم
            return $this->sendPHPMailEmail($toEmail, $toName, $subject, $body);
            
        } catch (Exception $e) {
            logError('EmailService::sendSMTPEmail - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ارسال ایمیل با تابع mail() PHP
     */
    private function sendPHPMailEmail($toEmail, $toName, $subject, $body) {
        try {
            $headers = [
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'From: ' . $this->fromName . ' <' . $this->fromEmail . '>',
                'Reply-To: ' . $this->fromEmail,
                'X-Mailer: UserManagement Plugin'
            ];
            
            $success = mail(
                $toEmail,
                '=?UTF-8?B?' . base64_encode($subject) . '?=',
                $body,
                implode("\r\n", $headers)
            );
            
            if ($success) {
                $this->logEmailSent($toEmail, $subject);
            }
            
            return $success;
            
        } catch (Exception $e) {
            logError('EmailService::sendPHPMailEmail - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * دریافت قالب ایمیل
     */
    private function getEmailTemplate($templateName, $variables = []) {
        try {
            $templatePath = __DIR__ . '/../templates/emails/' . $templateName . '.php';
            
            if (file_exists($templatePath)) {
                // استخراج متغیرها برای استفاده در قالب
                extract($variables);
                
                ob_start();
                include $templatePath;
                $content = ob_get_clean();
                
                return $this->wrapInLayout($content, $variables);
            } else {
                // قالب پیش‌فرض
                return $this->getDefaultTemplate($templateName, $variables);
            }
            
        } catch (Exception $e) {
            logError('EmailService::getEmailTemplate - ' . $e->getMessage());
            return $this->getDefaultTemplate($templateName, $variables);
        }
    }
    
    /**
     * قالب‌های پیش‌فرض
     */
    private function getDefaultTemplate($templateName, $variables) {
        $siteName = $variables['site_name'] ?? 'سایت ما';
        $userName = $variables['user_name'] ?? 'کاربر عزیز';
        
        switch ($templateName) {
            case 'email_verification':
                $content = "
                    <h2>تایید آدرس ایمیل</h2>
                    <p>سلام {$userName},</p>
                    <p>برای تکمیل ثبت‌نام در {$siteName}، لطفاً روی لینک زیر کلیک کنید:</p>
                    <p><a href=\"{$variables['verification_link']}\" style=\"background: #667eea; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block;\">تایید ایمیل</a></p>
                    <p>این لینک تا {$variables['expiry_hours']} ساعت معتبر است.</p>
                    <p>اگر شما درخواست ثبت‌نام نداده‌اید، این ایمیل را نادیده بگیرید.</p>
                ";
                break;
                
            case 'password_reset':
                $content = "
                    <h2>بازیابی رمز عبور</h2>
                    <p>سلام {$userName},</p>
                    <p>درخواست بازیابی رمز عبور برای حساب شما در {$siteName} دریافت شد.</p>
                    <p>برای تنظیم رمز جدید، روی لینک زیر کلیک کنید:</p>
                    <p><a href=\"{$variables['reset_link']}\" style=\"background: #dc3545; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block;\">تنظیم رمز جدید</a></p>
                    <p>این لینک تا {$variables['expiry_hours']} ساعت معتبر است.</p>
                    <p>اگر شما درخواست بازیابی نداده‌اید، این ایمیل را نادیده بگیرید.</p>
                ";
                break;
                
            case 'welcome':
                $content = "
                    <h2>خوش آمدید!</h2>
                    <p>سلام {$userName},</p>
                    <p>به {$siteName} خوش آمدید! حساب کاربری شما با موفقیت ایجاد شد.</p>
                    <p>هم‌اکنون می‌توانید با استفاده از ایمیل و رمز عبور خود وارد شوید:</p>
                    <p><a href=\"{$variables['login_url']}\" style=\"background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block;\">ورود به حساب</a></p>
                    <p>در صورت داشتن سوال، با ما تماس بگیرید: {$variables['support_email']}</p>
                ";
                break;
                
            case 'account_activated':
                $content = "
                    <h2>حساب شما فعال شد</h2>
                    <p>سلام {$userName},</p>
                    <p>حساب کاربری شما در {$siteName} توسط مدیریت تایید و فعال شد.</p>
                    <p>هم‌اکنون می‌توانید از تمام امکانات سایت استفاده کنید:</p>
                    <p><a href=\"{$variables['dashboard_url']}\" style=\"background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block;\">ورود به داشبورد</a></p>
                ";
                break;
                
            case 'account_suspended':
                $content = "
                    <h2>حساب شما مسدود شد</h2>
                    <p>سلام {$userName},</p>
                    <p>متأسفانه حساب کاربری شما در {$siteName} به دلیل زیر مسدود شده است:</p>
                    <p><strong>دلیل:</strong> {$variables['reason']}</p>
                    <p>برای اعتراض یا توضیح بیشتر، با پشتیبانی تماس بگیرید: {$variables['support_email']}</p>
                ";
                break;
                
            case 'password_changed':
                $content = "
                    <h2>رمز عبور تغییر کرد</h2>
                    <p>سلام {$userName},</p>
                    <p>رمز عبور حساب شما در {$siteName} تغییر کرد.</p>
                    <p><strong>زمان:</strong> {$variables['change_time']}</p>
                    <p><strong>IP:</strong> {$variables['ip_address']}</p>
                    <p>اگر شما این تغییر را انجام نداده‌اید، فوراً با پشتیبانی تماس بگیرید.</p>
                ";
                break;
                
            case 'email_changed':
                $content = "
                    <h2>آدرس ایمیل تغییر کرد</h2>
                    <p>سلام {$userName},</p>
                    <p>آدرس ایمیل حساب شما تغییر کرد:</p>
                    <p><strong>ایمیل قدیمی:</strong> {$variables['old_email']}</p>
                    <p><strong>ایمیل جدید:</strong> {$variables['new_email']}</p>
                    <p><strong>زمان:</strong> {$variables['change_time']}</p>
                    <p>اگر شما این تغییر را انجام نداده‌اید، فوراً با پشتیبانی تماس بگیرید.</p>
                ";
                break;
                
            case 'security_alert':
                $content = "
                    <h2>هشدار امنیتی</h2>
                    <p>سلام {$userName},</p>
                    <p>فعالیت مشکوکی در حساب شما شناسایی شد:</p>
                    <p><strong>نوع:</strong> {$variables['alert_type']}</p>
                    <p><strong>زمان:</strong> {$variables['alert_time']}</p>
                    <p><strong>IP:</strong> {$variables['ip_address']}</p>
                    <p>اگر این فعالیت توسط شما انجام نشده، فوراً رمز عبور خود را تغییر دهید:</p>
                    <p><a href=\"{$variables['security_url']}\" style=\"background: #dc3545; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block;\">تنظیمات امنیت</a></p>
                ";
                break;
                
            default:
                $content = "
                    <h2>پیام سیستم</h2>
                    <p>سلام {$userName},</p>
                    <p>پیامی از سیستم {$siteName} برای شما دریافت شده است.</p>
                ";
        }
        
        return $this->wrapInLayout($content, $variables);
    }
    
    /**
     * قرار دادن محتوا در layout
     */
    private function wrapInLayout($content, $variables) {
        $siteName = $variables['site_name'] ?? 'سایت ما';
        $currentYear = date('Y');
        
        return "
        <!DOCTYPE html>
        <html dir=\"rtl\" lang=\"fa\">
        <head>
            <meta charset=\"UTF-8\">
            <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
            <title>ایمیل از {$siteName}</title>
            <style>
                body {
                    font-family: 'IRANSans', Tahoma, Arial, sans-serif;
                    line-height: 1.6;
                    color: #333;
                    margin: 0;
                    padding: 0;
                    background-color: #f4f4f4;
                    direction: rtl;
                }
                .container {
                    max-width: 600px;
                    margin: 20px auto;
                    background: #ffffff;
                    border-radius: 8px;
                    overflow: hidden;
                    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
                }
                .header {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    color: white;
                    padding: 30px 20px;
                    text-align: center;
                }
                .header h1 {
                    margin: 0;
                    font-size: 28px;
                    font-weight: bold;
                }
                .content {
                    padding: 30px 20px;
                }
                .content h2 {
                    color: #333;
                    border-bottom: 2px solid #667eea;
                    padding-bottom: 10px;
                    margin-top: 0;
                }
                .content p {
                    margin: 15px 0;
                }
                .content a {
                    color: #667eea;
                    text-decoration: none;
                }
                .content a:hover {
                    text-decoration: underline;
                }
                .button {
                    display: inline-block;
                    background: #667eea;
                    color: white !important;
                    padding: 12px 24px;
                    text-decoration: none;
                    border-radius: 6px;
                    font-weight: bold;
                    margin: 10px 0;
                }
                .button:hover {
                    background: #5a6fd8;
                    text-decoration: none !important;
                }
                .footer {
                    background: #f8f9fa;
                    color: #6c757d;
                    padding: 20px;
                    text-align: center;
                    font-size: 14px;
                    border-top: 1px solid #e9ecef;
                }
                .footer p {
                    margin: 5px 0;
                }
                .social-links {
                    margin: 15px 0;
                }
                .social-links a {
                    display: inline-block;
                    margin: 0 10px;
                    color: #667eea;
                    text-decoration: none;
                }
                @media (max-width: 600px) {
                    .container {
                        margin: 10px;
                        border-radius: 0;
                    }
                    .header, .content, .footer {
                        padding: 20px 15px;
                    }
                }
            </style>
        </head>
        <body>
            <div class=\"container\">
                <div class=\"header\">
                    <h1>{$siteName}</h1>
                </div>
                <div class=\"content\">
                    {$content}
                </div>
                <div class=\"footer\">
                    <p>© {$currentYear} {$siteName}. تمامی حقوق محفوظ است.</p>
                    <p>این ایمیل به صورت خودکار ارسال شده است. لطفاً به آن پاسخ ندهید.</p>
                    <div class=\"social-links\">
                        <a href=\"#\">وب‌سایت</a> |
                        <a href=\"#\">پشتیبانی</a> |
                        <a href=\"#\">حریم خصوصی</a>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * جایگزینی متغیرها در متن
     */
    private function replaceVariables($text, $variables) {
        foreach ($variables as $key => $value) {
            $text = str_replace('{{' . $key . '}}', $value, $text);
        }
        return $text;
    }
    
    /**
     * لاگ ایمیل ارسال شده
     */
    private function logEmailSent($toEmail, $subject) {
        try {
            $logEntry = [
                'timestamp' => date('Y-m-d H:i:s'),
                'to' => $toEmail,
                'subject' => $subject,
                'from' => $this->fromEmail,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? ''
            ];
            
            $logLine = json_encode($logEntry, JSON_UNESCAPED_UNICODE) . PHP_EOL;
            file_put_contents(__DIR__ . '/../logs/email.log', $logLine, FILE_APPEND | LOCK_EX);
            
        } catch (Exception $e) {
            logError('EmailService::logEmailSent - ' . $e->getMessage());
        }
    }
    
    /**
     * دریافت آمار ایمیل‌ها
     */
    public function getEmailStats($days = 30) {
        try {
            $logFile = __DIR__ . '/../logs/email.log';
            if (!file_exists($logFile)) {
                return [
                    'total_sent' => 0,
                    'today_sent' => 0,
                    'this_week_sent' => 0,
                    'this_month_sent' => 0
                ];
            }
            
            $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $now = time();
            $today = strtotime('today');
            $weekAgo = strtotime('-1 week');
            $monthAgo = strtotime('-1 month');
            
            $stats = [
                'total_sent' => count($lines),
                'today_sent' => 0,
                'this_week_sent' => 0,
                'this_month_sent' => 0
            ];
            
            foreach ($lines as $line) {
                $data = json_decode($line, true);
                if ($data && isset($data['timestamp'])) {
                    $timestamp = strtotime($data['timestamp']);
                    
                    if ($timestamp >= $today) {
                        $stats['today_sent']++;
                    }
                    if ($timestamp >= $weekAgo) {
                        $stats['this_week_sent']++;
                    }
                    if ($timestamp >= $monthAgo) {
                        $stats['this_month_sent']++;
                    }
                }
            }
            
            return $stats;
            
        } catch (Exception $e) {
            logError('EmailService::getEmailStats - ' . $e->getMessage());
            return [
                'total_sent' => 0,
                'today_sent' => 0,
                'this_week_sent' => 0,
                'this_month_sent' => 0
            ];
        }
    }
    
    /**
     * تست ارسال ایمیل
     */
    public function testEmail($toEmail, $toName = 'کاربر تست') {
        try {
            $variables = [
                'user_name' => $toName,
                'site_name' => getSetting('site_name', 'سایت تست'),
                'test_time' => date('Y/m/d H:i:s')
            ];
            
            $subject = 'تست ارسال ایمیل';
            $content = "
                <h2>تست موفق!</h2>
                <p>سلام {$toName},</p>
                <p>این ایمیل برای تست سیستم ارسال شده است.</p>
                <p><strong>زمان ارسال:</strong> {$variables['test_time']}</p>
                <p>اگر این ایمیل را دریافت کردید، یعنی سیستم به درستی کار می‌کند.</p>
            ";
            
            $body = $this->wrapInLayout($content, $variables);
            
            return $this->sendRawEmail($toEmail, $toName, $subject, $body);
            
        } catch (Exception $e) {
            logError('EmailService::testEmail - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ارسال ایمیل گروهی
     */
    public function sendBulkEmail($recipients, $subject, $content, $variables = []) {
        try {
            $sent = 0;
            $failed = 0;
            
            foreach ($recipients as $recipient) {
                $email = is_array($recipient) ? $recipient['email'] : $recipient;
                $name = is_array($recipient) ? ($recipient['name'] ?? 'کاربر') : 'کاربر';
                
                // جایگزینی متغیرهای شخصی
                $personalVars = array_merge($variables, [
                    'user_name' => $name,
                    'user_email' => $email
                ]);
                
                $personalContent = $this->replaceVariables($content, $personalVars);
                $personalSubject = $this->replaceVariables($subject, $personalVars);
                $body = $this->wrapInLayout($personalContent, $personalVars);
                
                if ($this->sendRawEmail($email, $name, $personalSubject, $body)) {
                    $sent++;
                } else {
                    $failed++;
                }
                
                // توقف کوتاه برای جلوگیری از spam
                usleep(100000); // 0.1 ثانیه
            }
            
            return [
                'sent' => $sent,
                'failed' => $failed,
                'total' => count($recipients)
            ];
            
        } catch (Exception $e) {
            logError('EmailService::sendBulkEmail - ' . $e->getMessage());
            return [
                'sent' => 0,
                'failed' => count($recipients),
                'total' => count($recipients)
            ];
        }
    }
}
            