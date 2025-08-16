<?php
/**
 * افزونه مدیریت کاربران
 * 
 * @package UserManagement
 * @version 1.0.0
 * @author Central App System
 */

if (!defined('ABSPATH')) {
    exit;
}

class UserManagementPlugin {
    
    private $plugin_path;
    private $plugin_url;
    private $version = '1.0.0';
    
    public function __construct() {
        $this->plugin_path = __DIR__;
        $this->plugin_url = BASE_URL . '/plugins/user-management';
        
        // Hook های اولیه
        add_action('plugin_loaded', [$this, 'init']);
        add_action('admin_menu', [$this, 'addAdminMenu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminScripts']);
        
        // Hook های کاربری
        add_action('user_login', [$this, 'logUserActivity']);
        add_action('user_logout', [$this, 'logUserActivity']);
        add_action('user_registered', [$this, 'sendVerificationEmail']);
        
        // فیلترها
        add_filter('user_display_name', [$this, 'formatDisplayName'], 10, 2);
    }
    
    /**
     * مقداردهی اولیه افزونه
     */
    public function init() {
        $this->createDatabaseTables();
        $this->loadIncludes();
        $this->registerSettings();
    }
    
    /**
     * ایجاد جداول دیتابیس
     */
    private function createDatabaseTables() {
        global $db;
        
        try {
            // جدول کاربران
            $db->exec("
                CREATE TABLE IF NOT EXISTS `um_users` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `email` varchar(255) NOT NULL UNIQUE,
                    `password` varchar(255) NOT NULL,
                    `name` varchar(255) NOT NULL,
                    `avatar` varchar(255) DEFAULT NULL,
                    `status` enum('active','inactive','suspended') DEFAULT 'active',
                    `email_verified` tinyint(1) DEFAULT 0,
                    `last_login` timestamp NULL DEFAULT NULL,
                    `last_login_ip` varchar(45) DEFAULT NULL,
                    `login_count` int(11) DEFAULT 0,
                    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `email` (`email`),
                    KEY `status` (`status`),
                    KEY `email_verified` (`email_verified`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // جدول meta کاربران
            $db->exec("
                CREATE TABLE IF NOT EXISTS `um_user_meta` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `user_id` int(11) NOT NULL,
                    `meta_key` varchar(255) NOT NULL,
                    `meta_value` longtext,
                    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `user_id` (`user_id`),
                    KEY `meta_key` (`meta_key`),
                    CONSTRAINT `um_user_meta_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `um_users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // جدول نقش‌ها
            $db->exec("
                CREATE TABLE IF NOT EXISTS `um_roles` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `name` varchar(100) NOT NULL UNIQUE,
                    `display_name` varchar(255) NOT NULL,
                    `description` text,
                    `capabilities` longtext,
                    `is_system` tinyint(1) DEFAULT 0,
                    `user_count` int(11) DEFAULT 0,
                    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `name` (`name`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // جدول نقش‌های کاربران
            $db->exec("
                CREATE TABLE IF NOT EXISTS `um_user_roles` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `user_id` int(11) NOT NULL,
                    `role_id` int(11) NOT NULL,
                    `assigned_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                    `assigned_by` int(11) DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `user_role` (`user_id`, `role_id`),
                    KEY `role_id` (`role_id`),
                    KEY `assigned_by` (`assigned_by`),
                    CONSTRAINT `um_user_roles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `um_users`(`id`) ON DELETE CASCADE,
                    CONSTRAINT `um_user_roles_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `um_roles`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // جدول تلاش‌های ورود
            $db->exec("
                CREATE TABLE IF NOT EXISTS `um_login_attempts` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `email` varchar(255) NOT NULL,
                    `ip_address` varchar(45) NOT NULL,
                    `user_agent` text,
                    `attempts` int(11) DEFAULT 1,
                    `locked_until` timestamp NULL DEFAULT NULL,
                    `last_attempt` timestamp DEFAULT CURRENT_TIMESTAMP,
                    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `email_ip` (`email`, `ip_address`),
                    KEY `ip_address` (`ip_address`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // جدول فعالیت کاربران
            $db->exec("
                CREATE TABLE IF NOT EXISTS `um_user_activity` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `user_id` int(11) DEFAULT NULL,
                    `action` varchar(100) NOT NULL,
                    `description` text,
                    `metadata` longtext,
                    `ip_address` varchar(45),
                    `user_agent` text,
                    `session_id` varchar(255),
                    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `user_id` (`user_id`),
                    KEY `action` (`action`),
                    KEY `created_at` (`created_at`),
                    CONSTRAINT `um_user_activity_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `um_users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // جدول فیلدهای فرم
            $db->exec("
                CREATE TABLE IF NOT EXISTS `um_form_fields` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `form_type` enum('register','login','profile') NOT NULL,
                    `field_name` varchar(100) NOT NULL,
                    `field_type` varchar(50) NOT NULL,
                    `field_label` varchar(255) NOT NULL,
                    `field_placeholder` varchar(255),
                    `field_description` text,
                    `field_options` longtext,
                    `default_value` varchar(255),
                    `is_required` tinyint(1) DEFAULT 0,
                    `is_active` tinyint(1) DEFAULT 1,
                    `is_system` tinyint(1) DEFAULT 0,
                    `field_order` int(11) DEFAULT 0,
                    `css_class` varchar(255),
                    `validation_rules` longtext,
                    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `form_field_name` (`form_type`, `field_name`),
                    KEY `form_type` (`form_type`),
                    KEY `is_active` (`is_active`),
                    KEY `field_order` (`field_order`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // جدول تایید ایمیل
            $db->exec("
                CREATE TABLE IF NOT EXISTS `um_email_verifications` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `user_id` int(11) NOT NULL,
                    `email` varchar(255) NOT NULL,
                    `token` varchar(255) NOT NULL,
                    `expires_at` timestamp NOT NULL,
                    `verified_at` timestamp NULL DEFAULT NULL,
                    `ip_address` varchar(45),
                    `attempts` int(11) DEFAULT 0,
                    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `token` (`token`),
                    KEY `user_id` (`user_id`),
                    KEY `expires_at` (`expires_at`),
                    CONSTRAINT `um_email_verifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `um_users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // جدول بازیابی رمز
            $db->exec("
                CREATE TABLE IF NOT EXISTS `um_password_resets` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `email` varchar(255) NOT NULL,
                    `token` varchar(255) NOT NULL,
                    `expires_at` timestamp NOT NULL,
                    `used_at` timestamp NULL DEFAULT NULL,
                    `ip_address` varchar(45),
                    `user_agent` text,
                    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `token` (`token`),
                    KEY `email` (`email`),
                    KEY `expires_at` (`expires_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // ایجاد نقش‌های پیش‌فرض
            $this->createDefaultRoles();
            
            // ایجاد فیلدهای فرم پیش‌فرض
            $this->createDefaultFormFields();
            
        } catch (Exception $e) {
            logError('UserManagement: خطا در ایجاد جداول دیتابیس: ' . $e->getMessage());
        }
    }
    
    /**
     * ایجاد نقش‌های پیش‌فرض
     */
    private function createDefaultRoles() {
        global $db;
        
        $defaultRoles = [
            [
                'name' => 'admin',
                'display_name' => 'مدیر کل',
                'description' => 'دسترسی کامل به سیستم',
                'capabilities' => json_encode(['*'])
            ],
            [
                'name' => 'editor',
                'display_name' => 'ویرایشگر',
                'description' => 'ویرایش محتوا و کاربران',
                'capabilities' => json_encode(['edit_users', 'manage_content'])
            ],
            [
                'name' => 'user',
                'display_name' => 'کاربر عادی',
                'description' => 'کاربر معمولی سیستم',
                'capabilities' => json_encode(['read'])
            ]
        ];
        
        foreach ($defaultRoles as $role) {
            try {
                $stmt = $db->prepare("
                    INSERT IGNORE INTO um_roles (name, display_name, description, capabilities) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $role['name'],
                    $role['display_name'],
                    $role['description'],
                    $role['capabilities']
                ]);
            } catch (Exception $e) {
                // نقش از قبل وجود دارد
            }
        }
    }
    
    /**
     * ایجاد فیلدهای فرم پیش‌فرض
     */
    private function createDefaultFormFields() {
        global $db;
        
        $defaultFields = [
            // فیلدهای فرم ثبت‌نام
            [
                'form_type' => 'register',
                'field_name' => 'name',
                'field_type' => 'text',
                'field_label' => 'نام و نام خانوادگی',
                'field_placeholder' => 'نام خود را وارد کنید',
                'is_required' => 1,
                'field_order' => 1,
                'validation_rules' => json_encode(['min_length' => 2, 'max_length' => 100])
            ],
            [
                'form_type' => 'register',
                'field_name' => 'email',
                'field_type' => 'email',
                'field_label' => 'آدرس ایمیل',
                'field_placeholder' => 'example@domain.com',
                'is_required' => 1,
                'field_order' => 2,
                'validation_rules' => json_encode(['email' => true])
            ],
            [
                'form_type' => 'register',
                'field_name' => 'password',
                'field_type' => 'password',
                'field_label' => 'رمز عبور',
                'field_placeholder' => 'حداقل 8 کاراکتر',
                'is_required' => 1,
                'field_order' => 3,
                'validation_rules' => json_encode(['min_length' => 8])
            ],
            [
                'form_type' => 'register',
                'field_name' => 'phone',
                'field_type' => 'tel',
                'field_label' => 'شماره تلفن',
                'field_placeholder' => '09123456789',
                'is_required' => 0,
                'field_order' => 4,
                'validation_rules' => json_encode(['pattern' => '^09[0-9]{9}$'])
            ],
            
            // فیلدهای فرم ورود
            [
                'form_type' => 'login',
                'field_name' => 'email',
                'field_type' => 'email',
                'field_label' => 'آدرس ایمیل',
                'field_placeholder' => 'ایمیل خود را وارد کنید',
                'is_required' => 1,
                'field_order' => 1,
                'validation_rules' => json_encode(['email' => true])
            ],
            [
                'form_type' => 'login',
                'field_name' => 'password',
                'field_type' => 'password',
                'field_label' => 'رمز عبور',
                'field_placeholder' => 'رمز عبور خود را وارد کنید',
                'is_required' => 1,
                'field_order' => 2,
                'validation_rules' => json_encode([])
            ],
            [
                'form_type' => 'login',
                'field_name' => 'remember_me',
                'field_type' => 'checkbox',
                'field_label' => 'مرا به خاطر بسپار',
                'is_required' => 0,
                'field_order' => 3,
                'validation_rules' => json_encode([])
            ],
            
            // فیلدهای فرم پروفایل
            [
                'form_type' => 'profile',
                'field_name' => 'name',
                'field_type' => 'text',
                'field_label' => 'نام و نام خانوادگی',
                'is_required' => 1,
                'field_order' => 1,
                'validation_rules' => json_encode(['min_length' => 2])
            ],
            [
                'form_type' => 'profile',
                'field_name' => 'phone',
                'field_type' => 'tel',
                'field_label' => 'شماره تلفن',
                'is_required' => 0,
                'field_order' => 2,
                'validation_rules' => json_encode([])
            ],
            [
                'form_type' => 'profile',
                'field_name' => 'bio',
                'field_type' => 'textarea',
                'field_label' => 'درباره من',
                'field_placeholder' => 'چند کلمه درباره خودتان بنویسید',
                'is_required' => 0,
                'field_order' => 3,
                'validation_rules' => json_encode(['max_length' => 500])
            ]
        ];
        
        foreach ($defaultFields as $field) {
            try {
                $stmt = $db->prepare("
                    INSERT IGNORE INTO um_form_fields 
                    (form_type, field_name, field_type, field_label, field_placeholder, 
                     is_required, field_order, validation_rules) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $field['form_type'],
                    $field['field_name'],
                    $field['field_type'],
                    $field['field_label'],
                    $field['field_placeholder'] ?? '',
                    $field['is_required'],
                    $field['field_order'],
                    $field['validation_rules']
                ]);
            } catch (Exception $e) {
                // فیلد از قبل وجود دارد
            }
        }
    }
    
    /**
     * بارگذاری فایل‌های include
     */
    private function loadIncludes() {
        $includeFiles = [
            'UserManager.php',
            'SecurityManager.php',
            'EmailService.php',
            'StatisticsManager.php'
        ];
        
        foreach ($includeFiles as $file) {
            $filePath = $this->plugin_path . '/includes/' . $file;
            if (file_exists($filePath)) {
                require_once $filePath;
            }
        }
    }
    
    /**
     * ثبت تنظیمات افزونه
     */
    private function registerSettings() {
        $defaultSettings = [
            'um_require_email_verification' => 1,
            'um_max_login_attempts' => 5,
            'um_lockout_duration' => 900, // 15 دقیقه
            'um_password_min_length' => 8,
            'um_allow_registration' => 1,
            'um_default_role' => 'user',
            'um_registration_approval' => 0,
            'um_email_from_name' => 'سیستم مدیریت کاربران',
            'um_email_from_address' => 'noreply@yoursite.com'
        ];
        
        foreach ($defaultSettings as $key => $value) {
            if (function_exists('getSetting') && getSetting($key) === null) {
                if (function_exists('setSetting')) {
                    setSetting($key, $value);
                }
            }
        }
    }
    
    /**
     * اضافه کردن منو به پنل مدیریت
     */
    public function addAdminMenu($menuItems) {
        $menuItems[] = [
            'title' => 'مدیریت کاربران',
            'url' => BASE_URL . '/plugins/user-management/admin/users.php',
            'icon' => 'fas fa-users',
            'badge' => $this->getNewUsersCount(),
            'capability' => 'manage_users',
            'submenu' => [
                [
                    'title' => 'همه کاربران',
                    'url' => BASE_URL . '/plugins/user-management/admin/users.php',
                    'icon' => 'fas fa-list'
                ],
                [
                    'title' => 'افزودن کاربر',
                    'url' => BASE_URL . '/plugins/user-management/admin/user-form.php',
                    'icon' => 'fas fa-plus'
                ],
                [
                    'title' => 'نقش‌ها',
                    'url' => BASE_URL . '/plugins/user-management/admin/roles.php',
                    'icon' => 'fas fa-user-tag'
                ],
                [
                    'title' => 'فرم ساز',
                    'url' => BASE_URL . '/plugins/user-management/admin/form-builder.php',
                    'icon' => 'fas fa-wpforms'
                ],
                [
                    'title' => 'آمار و گزارشات',
                    'url' => BASE_URL . '/plugins/user-management/admin/statistics.php',
                    'icon' => 'fas fa-chart-bar'
                ],
                [
                    'title' => 'تنظیمات',
                    'url' => BASE_URL . '/plugins/user-management/admin/settings.php',
                    'icon' => 'fas fa-cog'
                ]
            ]
        ];
        
        return $menuItems;
    }
    
    /**
     * بارگذاری اسکریپت‌های مدیریت
     */
    public function enqueueAdminScripts() {
        echo '<script src="' . $this->plugin_url . '/assets/js/admin.js?v=' . $this->version . '"></script>';
        echo '<link rel="stylesheet" href="' . $this->plugin_url . '/assets/css/admin.css?v=' . $this->version . '">';
    }
    
    /**
     * لاگ فعالیت کاربر
     */
    public function logUserActivity($userData, $action = null) {
        global $db;
        
        try {
            if (!$action) {
                $action = current_filter(); // گرفتن نام hook فعلی
            }
            
            $userId = is_array($userData) ? $userData['id'] : $userData;
            $description = $this->getActivityDescription($action, $userData);
            
            $stmt = $db->prepare("
                INSERT INTO um_user_activity 
                (user_id, action, description, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $userId,
                $action,
                $description,
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
            
        } catch (Exception $e) {
            if (function_exists('logError')) {
                logError('UserManagement: خطا در لاگ فعالیت: ' . $e->getMessage());
            }
        }
    }
    
    /**
     * تولید توضیح فعالیت
     */
    private function getActivityDescription($action, $userData) {
        $name = is_array($userData) ? $userData['name'] : 'کاربر';
        
        switch ($action) {
            case 'user_login':
                return "کاربر {$name} وارد سیستم شد";
            case 'user_logout':
                return "کاربر {$name} از سیستم خارج شد";
            case 'user_registered':
                return "کاربر جدید {$name} ثبت‌نام کرد";
            case 'profile_updated':
                return "کاربر {$name} پروفایل خود را بروزرسانی کرد";
            default:
                return "فعالیت {$action} توسط {$name}";
        }
    }
    
    /**
     * ارسال ایمیل تایید
     */
    public function sendVerificationEmail($userData) {
        if (function_exists('getSetting') && !getSetting('um_require_email_verification')) {
            return;
        }
        
        try {
            $emailServiceFile = $this->plugin_path . '/includes/EmailService.php';
            if (file_exists($emailServiceFile)) {
                require_once $emailServiceFile;
                $emailService = new UserManagementEmailService();
                $emailService->sendVerificationEmail($userData);
            }
        } catch (Exception $e) {
            if (function_exists('logError')) {
                logError('UserManagement: خطا در ارسال ایمیل تایید: ' . $e->getMessage());
            }
        }
    }
    
    /**
     * فرمت نام نمایشی کاربر
     */
    public function formatDisplayName($name, $user) {
        // می‌توانید فرمت سفارشی اعمال کنید
        return trim($name);
    }
    
    /**
     * دریافت تعداد کاربران جدید امروز
     */
    private function getNewUsersCount() {
        global $db;
        
        try {
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM um_users 
                WHERE DATE(created_at) = CURDATE()
            ");
            $stmt->execute();
            return $stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }
    
    /**
     * فعال‌سازی افزونه
     */
    public static function activate() {
        // کدهای فعال‌سازی
        if (function_exists('do_action')) {
            do_action('user_management_activated');
        }
    }
    
    /**
     * غیرفعال‌سازی افزونه
     */
    public static function deactivate() {
        // کدهای غیرفعال‌سازی
        if (function_exists('do_action')) {
            do_action('user_management_deactivated');
        }
    }
    
    /**
     * حذف افزونه
     */
    public static function uninstall() {
        // حذف تنظیمات و داده‌ها (اختیاری)
        if (function_exists('getSetting') && getSetting('um_delete_data_on_uninstall')) {
            global $db;
            
            $tables = [
                'um_password_resets',
                'um_email_verifications', 
                'um_user_activity',
                'um_login_attempts',
                'um_user_roles',
                'um_user_meta',
                'um_users',
                'um_roles',
                'um_form_fields'
            ];
            
            foreach ($tables as $table) {
                try {
                    $db->exec("DROP TABLE IF EXISTS `{$table}`");
                } catch (Exception $e) {
                    // ادامه در صورت خطا
                }
            }
        }
        
        if (function_exists('do_action')) {
            do_action('user_management_uninstalled');
        }
    }
}

// راه‌اندازی افزونه
new UserManagementPlugin();

// Hook های فعال‌سازی/غیرفعال‌سازی (اگر تابع موجود باشد)
if (function_exists('register_activation_hook')) {
    register_activation_hook(__FILE__, ['UserManagementPlugin', 'activate']);
}
if (function_exists('register_deactivation_hook')) {
    register_deactivation_hook(__FILE__, ['UserManagementPlugin', 'deactivate']);
}
if (function_exists('register_uninstall_hook')) {
    register_uninstall_hook(__FILE__, ['UserManagementPlugin', 'uninstall']);
}