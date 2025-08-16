<?php
/**
 * کلاس مدیریت آمار
 * 
 * @package UserManagement
 * @version 1.0.0
 */

class StatisticsManager {
    private $db;
    private $cache;
    
    public function __construct() {
        global $db;
        $this->db = $db;
        $this->cache = [];
    }
    
    /**
     * دریافت آمار کلی کاربران
     */
    public function getUserStats() {
        try {
            $cacheKey = 'user_stats_' . date('Y-m-d-H');
            
            if (isset($this->cache[$cacheKey])) {
                return $this->cache[$cacheKey];
            }
            
            $stats = [];
            
            // کل کاربران
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM um_users");
            $stmt->execute();
            $stats['total_users'] = $stmt->fetchColumn();
            
            // کاربران فعال
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM um_users WHERE status = 'active'");
            $stmt->execute();
            $stats['active_users'] = $stmt->fetchColumn();
            
            // کاربران غیرفعال
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM um_users WHERE status = 'inactive'");
            $stmt->execute();
            $stats['inactive_users'] = $stmt->fetchColumn();
            
            // کاربران مسدود
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM um_users WHERE status = 'suspended'");
            $stmt->execute();
            $stats['suspended_users'] = $stmt->fetchColumn();
            
            // کاربران تایید نشده
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM um_users WHERE email_verified = 0");
            $stmt->execute();
            $stats['unverified_users'] = $stmt->fetchColumn();
            
            // ثبت‌نام‌های امروز
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM um_users WHERE DATE(created_at) = CURDATE()");
            $stmt->execute();
            $stats['new_registrations_today'] = $stmt->fetchColumn();
            
            // ثبت‌نام‌های این هفته
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM um_users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
            $stmt->execute();
            $stats['new_registrations_this_week'] = $stmt->fetchColumn();
            
            // ثبت‌نام‌های این ماه
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM um_users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())");
            $stmt->execute();
            $stats['new_registrations_this_month'] = $stmt->fetchColumn();
            
            // ورودهای امروز
            $stmt = $this->db->prepare("SELECT COUNT(DISTINCT user_id) FROM um_user_activity WHERE action = 'user_login' AND DATE(created_at) = CURDATE()");
            $stmt->execute();
            $stats['active_users_today'] = $stmt->fetchColumn();
            
            // ورودهای این هفته
            $stmt = $this->db->prepare("SELECT COUNT(DISTINCT user_id) FROM um_user_activity WHERE action = 'user_login' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
            $stmt->execute();
            $stats['active_users_this_week'] = $stmt->fetchColumn();
            
            // تلاش‌های ورود امروز
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM um_user_activity WHERE action = 'user_login' AND DATE(created_at) = CURDATE()");
            $stmt->execute();
            $stats['login_attempts_today'] = $stmt->fetchColumn();
            
            // میانگین ورود روزانه (30 روز گذشته)
            $stmt = $this->db->prepare("
                SELECT AVG(daily_logins) as avg_daily_logins
                FROM (
                    SELECT DATE(created_at) as date, COUNT(*) as daily_logins
                    FROM um_user_activity 
                    WHERE action = 'user_login' 
                    AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY DATE(created_at)
                ) as daily_stats
            ");
            $stmt->execute();
            $stats['avg_daily_logins'] = round($stmt->fetchColumn(), 1);
            
            // آخرین کاربران عضو شده
            $stmt = $this->db->prepare("
                SELECT name, email, created_at 
                FROM um_users 
                ORDER BY created_at DESC 
                LIMIT 5
            ");
            $stmt->execute();
            $stats['latest_users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // درصد رشد نسبت به ماه قبل
            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM um_users 
                WHERE created_at >= DATE_SUB(DATE_SUB(NOW(), INTERVAL 1 MONTH), INTERVAL 1 MONTH)
                AND created_at < DATE_SUB(NOW(), INTERVAL 1 MONTH)
            ");
            $stmt->execute();
            $lastMonthRegistrations = $stmt->fetchColumn();
            
            if ($lastMonthRegistrations > 0) {
                $stats['growth_rate'] = round((($stats['new_registrations_this_month'] - $lastMonthRegistrations) / $lastMonthRegistrations) * 100, 1);
            } else {
                $stats['growth_rate'] = $stats['new_registrations_this_month'] > 0 ? 100 : 0;
            }
            
            $this->cache[$cacheKey] = $stats;
            return $stats;
            
        } catch (Exception $e) {
            logError('StatisticsManager::getUserStats - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * دریافت آمار ثبت‌نام‌ها
     */
    public function getRegistrationStats($period = 'month', $limit = 30) {
        try {
            $dateFormat = '';
            $groupBy = '';
            $orderBy = '';
            
            switch ($period) {
                case 'hour':
                    $dateFormat = '%Y-%m-%d %H:00';
                    $groupBy = 'HOUR(created_at), DATE(created_at)';
                    $orderBy = 'DATE(created_at) DESC, HOUR(created_at) DESC';
                    $limit = min($limit, 48); // حداکثر 48 ساعت
                    break;
                    
                case 'day':
                    $dateFormat = '%Y-%m-%d';
                    $groupBy = 'DATE(created_at)';
                    $orderBy = 'DATE(created_at) DESC';
                    $limit = min($limit, 365); // حداکثر 365 روز
                    break;
                    
                case 'week':
                    $dateFormat = '%Y-W%u';
                    $groupBy = 'YEARWEEK(created_at)';
                    $orderBy = 'YEARWEEK(created_at) DESC';
                    $limit = min($limit, 52); // حداکثر 52 هفته
                    break;
                    
                case 'month':
                default:
                    $dateFormat = '%Y-%m';
                    $groupBy = 'YEAR(created_at), MONTH(created_at)';
                    $orderBy = 'YEAR(created_at) DESC, MONTH(created_at) DESC';
                    $limit = min($limit, 24); // حداکثر 24 ماه
                    break;
            }
            
            $stmt = $this->db->prepare("
                SELECT 
                    DATE_FORMAT(created_at, '{$dateFormat}') as period,
                    COUNT(*) as registrations,
                    COUNT(CASE WHEN email_verified = 1 THEN 1 END) as verified_registrations,
                    COUNT(CASE WHEN status = 'active' THEN 1 END) as active_registrations
                FROM um_users 
                GROUP BY {$groupBy}
                ORDER BY {$orderBy}
                LIMIT {$limit}
            ");
            $stmt->execute();
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // معکوس کردن نتایج برای نمایش از قدیمی به جدید
            return array_reverse($results);
            
        } catch (Exception $e) {
            logError('StatisticsManager::getRegistrationStats - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * دریافت آمار ورودها
     */
    public function getLoginStats($period = 'day', $limit = 30) {
        try {
            $dateFormat = '';
            $groupBy = '';
            $orderBy = '';
            
            switch ($period) {
                case 'hour':
                    $dateFormat = '%Y-%m-%d %H:00';
                    $groupBy = 'HOUR(created_at), DATE(created_at)';
                    $orderBy = 'DATE(created_at) DESC, HOUR(created_at) DESC';
                    break;
                    
                case 'day':
                default:
                    $dateFormat = '%Y-%m-%d';
                    $groupBy = 'DATE(created_at)';
                    $orderBy = 'DATE(created_at) DESC';
                    break;
                    
                case 'week':
                    $dateFormat = '%Y-W%u';
                    $groupBy = 'YEARWEEK(created_at)';
                    $orderBy = 'YEARWEEK(created_at) DESC';
                    break;
                    
                case 'month':
                    $dateFormat = '%Y-%m';
                    $groupBy = 'YEAR(created_at), MONTH(created_at)';
                    $orderBy = 'YEAR(created_at) DESC, MONTH(created_at) DESC';
                    break;
            }
            
            $stmt = $this->db->prepare("
                SELECT 
                    DATE_FORMAT(created_at, '{$dateFormat}') as period,
                    COUNT(*) as total_logins,
                    COUNT(DISTINCT user_id) as unique_users
                FROM um_user_activity 
                WHERE action = 'user_login'
                GROUP BY {$groupBy}
                ORDER BY {$orderBy}
                LIMIT {$limit}
            ");
            $stmt->execute();
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return array_reverse($results);
            
        } catch (Exception $e) {
            logError('StatisticsManager::getLoginStats - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * دریافت فعالیت‌های کاربران
     */
    public function getUserActivity($page = 1, $limit = 50, $filters = []) {
        try {
            $offset = ($page - 1) * $limit;
            
            $whereConditions = ['1=1'];
            $params = [];
            
            if (!empty($filters['user_id'])) {
                $whereConditions[] = "ua.user_id = ?";
                $params[] = $filters['user_id'];
            }
            
            if (!empty($filters['action'])) {
                $whereConditions[] = "ua.action = ?";
                $params[] = $filters['action'];
            }
            
            if (!empty($filters['date_from'])) {
                $whereConditions[] = "ua.created_at >= ?";
                $params[] = $filters['date_from'];
            }
            
            if (!empty($filters['date_to'])) {
                $whereConditions[] = "ua.created_at <= ?";
                $params[] = $filters['date_to'];
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            // شمارش کل
            $countSql = "
                SELECT COUNT(*) 
                FROM um_user_activity ua
                LEFT JOIN um_users u ON ua.user_id = u.id
                WHERE {$whereClause}
            ";
            $stmt = $this->db->prepare($countSql);
            $stmt->execute($params);
            $total = $stmt->fetchColumn();
            
            // دریافت داده‌ها
            $sql = "
                SELECT ua.*, u.name as user_name, u.email as user_email
                FROM um_user_activity ua
                LEFT JOIN um_users u ON ua.user_id = u.id
                WHERE {$whereClause}
                ORDER BY ua.created_at DESC
                LIMIT {$limit} OFFSET {$offset}
            ";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'activities' => $activities,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ];
            
        } catch (Exception $e) {
            logError('StatisticsManager::getUserActivity - ' . $e->getMessage());
            return [
                'activities' => [],
                'total' => 0,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => 0
            ];
        }
    }
    
    /**
     * دریافت آمار نقش‌ها
     */
    public function getRoleStats() {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    r.name,
                    r.display_name,
                    r.user_count,
                    COUNT(ur.user_id) as actual_count,
                    ROUND((COUNT(ur.user_id) / (SELECT COUNT(*) FROM um_users WHERE status = 'active')) * 100, 1) as percentage
                FROM um_roles r
                LEFT JOIN um_user_roles ur ON r.id = ur.role_id
                LEFT JOIN um_users u ON ur.user_id = u.id AND u.status = 'active'
                GROUP BY r.id, r.name, r.display_name, r.user_count
                ORDER BY actual_count DESC
            ");
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            logError('StatisticsManager::getRoleStats - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * دریافت آمار جغرافیایی (بر اساس IP)
     */
    public function getGeographicStats($limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    ip_address,
                    COUNT(*) as login_count,
                    COUNT(DISTINCT user_id) as unique_users,
                    MAX(created_at) as last_login
                FROM um_user_activity 
                WHERE action = 'user_login' 
                AND ip_address IS NOT NULL 
                AND ip_address != ''
                AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY ip_address
                ORDER BY login_count DESC
                LIMIT {$limit}
            ");
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            logError('StatisticsManager::getGeographicStats - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * دریافت آمار دستگاه‌ها و مرورگرها
     */
    public function getDeviceStats($days = 30) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    user_agent,
                    COUNT(*) as usage_count,
                    COUNT(DISTINCT user_id) as unique_users
                FROM um_user_activity 
                WHERE action = 'user_login' 
                AND user_agent IS NOT NULL 
                AND user_agent != ''
                AND created_at >= DATE_SUB(NOW(), INTERVAL {$days} DAY)
                GROUP BY user_agent
                ORDER BY usage_count DESC
                LIMIT 20
            ");
            $stmt->execute();
            $rawData = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $browsers = [];
            $os = [];
            $devices = [];
            
            foreach ($rawData as $row) {
                $userAgent = $row['user_agent'];
                
                // تشخیص مرورگر
                $browser = $this->detectBrowser($userAgent);
                if (!isset($browsers[$browser])) {
                    $browsers[$browser] = 0;
                }
                $browsers[$browser] += $row['usage_count'];
                
                // تشخیص سیستم عامل
                $operatingSystem = $this->detectOS($userAgent);
                if (!isset($os[$operatingSystem])) {
                    $os[$operatingSystem] = 0;
                }
                $os[$operatingSystem] += $row['usage_count'];
                
                // تشخیص نوع دستگاه
                $device = $this->detectDevice($userAgent);
                if (!isset($devices[$device])) {
                    $devices[$device] = 0;
                }
                $devices[$device] += $row['usage_count'];
            }
            
            // مرتب‌سازی
            arsort($browsers);
            arsort($os);
            arsort($devices);
            
            return [
                'browsers' => $browsers,
                'operating_systems' => $os,
                'devices' => $devices
            ];
            
        } catch (Exception $e) {
            logError('StatisticsManager::getDeviceStats - ' . $e->getMessage());
            return [
                'browsers' => [],
                'operating_systems' => [],
                'devices' => []
            ];
        }
    }
    
    /**
     * تشخیص مرورگر از User Agent
     */
    private function detectBrowser($userAgent) {
        if (strpos($userAgent, 'Chrome') !== false) return 'Chrome';
        if (strpos($userAgent, 'Firefox') !== false) return 'Firefox';
        if (strpos($userAgent, 'Safari') !== false) return 'Safari';
        if (strpos($userAgent, 'Edge') !== false) return 'Edge';
        if (strpos($userAgent, 'Opera') !== false) return 'Opera';
        if (strpos($userAgent, 'Internet Explorer') !== false) return 'Internet Explorer';
        return 'Other';
    }
    
    /**
     * تشخیص سیستم عامل از User Agent
     */
    private function detectOS($userAgent) {
        if (strpos($userAgent, 'Windows') !== false) return 'Windows';
        if (strpos($userAgent, 'Mac') !== false) return 'macOS';
        if (strpos($userAgent, 'Linux') !== false) return 'Linux';
        if (strpos($userAgent, 'Android') !== false) return 'Android';
        if (strpos($userAgent, 'iOS') !== false) return 'iOS';
        if (strpos($userAgent, 'iPhone') !== false) return 'iOS';
        if (strpos($userAgent, 'iPad') !== false) return 'iOS';
        return 'Other';
    }
    
    /**
     * تشخیص نوع دستگاه از User Agent
     */
    private function detectDevice($userAgent) {
        if (strpos($userAgent, 'Mobile') !== false || strpos($userAgent, 'Android') !== false) return 'Mobile';
        if (strpos($userAgent, 'Tablet') !== false || strpos($userAgent, 'iPad') !== false) return 'Tablet';
        return 'Desktop';
    }
    
    /**
     * دریافت آمار امنیتی
     */
    public function getSecurityStats($days = 30) {
        try {
            $stats = [];
            
            // تلاش‌های ناموفق ورود
            $stmt = $this->db->prepare("
                SELECT 
                    DATE(last_attempt) as date,
                    COUNT(*) as failed_attempts,
                    COUNT(DISTINCT ip_address) as unique_ips
                FROM um_login_attempts 
                WHERE last_attempt >= DATE_SUB(NOW(), INTERVAL {$days} DAY)
                GROUP BY DATE(last_attempt)
                ORDER BY date DESC
            ");
            $stmt->execute();
            $stats['failed_login_attempts'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // IP های مسدود
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as blocked_ips
                FROM um_login_attempts 
                WHERE locked_until > NOW()
            ");
            $stmt->execute();
            $stats['currently_blocked_ips'] = $stmt->fetchColumn();
            
            // کاربران مسدود
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as suspended_users
                FROM um_users 
                WHERE status = 'suspended'
            ");
            $stmt->execute();
            $stats['suspended_users'] = $stmt->fetchColumn();
            
            // تغییرات رمز اخیر
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as password_changes
                FROM um_user_activity 
                WHERE action = 'password_changed' 
                AND created_at >= DATE_SUB(NOW(), INTERVAL {$days} DAY)
            ");
            $stmt->execute();
            $stats['recent_password_changes'] = $stmt->fetchColumn();
            
            return $stats;
            
        } catch (Exception $e) {
            logError('StatisticsManager::getSecurityStats - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * تولید گزارش کامل
     */
    public function generateReport($type = 'monthly', $format = 'array') {
        try {
            $report = [
                'generated_at' => date('Y-m-d H:i:s'),
                'type' => $type,
                'period' => $this->getReportPeriod($type),
                'summary' => $this->getUserStats(),
                'registrations' => $this->getRegistrationStats($type === 'daily' ? 'day' : 'month'),
                'logins' => $this->getLoginStats($type === 'daily' ? 'day' : 'month'),
                'roles' => $this->getRoleStats(),
                'devices' => $this->getDeviceStats($type === 'daily' ? 1 : 30),
                'security' => $this->getSecurityStats($type === 'daily' ? 1 : 30)
            ];
            
            if ($format === 'json') {
                return json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            } elseif ($format === 'csv') {
                return $this->convertToCSV($report);
            }
            
            return $report;
            
        } catch (Exception $e) {
            logError('StatisticsManager::generateReport - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * تعیین دوره گزارش
     */
    private function getReportPeriod($type) {
        switch ($type) {
            case 'daily':
                return [
                    'from' => date('Y-m-d'),
                    'to' => date('Y-m-d')
                ];
            case 'weekly':
                return [
                    'from' => date('Y-m-d', strtotime('-7 days')),
                    'to' => date('Y-m-d')
                ];
            case 'monthly':
            default:
                return [
                    'from' => date('Y-m-01'),
                    'to' => date('Y-m-d')
                ];
        }
    }
    
    /**
     * تبدیل به فرمت CSV
     */
    private function convertToCSV($report) {
        $csv = "نوع گزارش,{$report['type']}\n";
        $csv .= "تاریخ تولید,{$report['generated_at']}\n\n";
        
        // خلاصه آمار
        $csv .= "خلاصه آمار\n";
        $csv .= "کل کاربران,{$report['summary']['total_users']}\n";
        $csv .= "کاربران فعال,{$report['summary']['active_users']}\n";
        $csv .= "ثبت‌نام امروز,{$report['summary']['new_registrations_today']}\n";
        $csv .= "ورود امروز,{$report['summary']['active_users_today']}\n\n";
        
        // ثبت‌نام‌ها
        $csv .= "آمار ثبت‌نام\n";
        $csv .= "دوره,تعداد ثبت‌نام,تایید شده,فعال\n";
        foreach ($report['registrations'] as $reg) {
            $csv .= "{$reg['period']},{$reg['registrations']},{$reg['verified_registrations']},{$reg['active_registrations']}\n";
        }
        
        return $csv;
    }
    
    /**
     * ذخیره گزارش
     */
    public function saveReport($report, $filename = null) {
        try {
            if (!$filename) {
                $filename = 'user_report_' . date('Y-m-d_H-i-s') . '.json';
            }
            
            $reportsDir = __DIR__ . '/../reports/';
            if (!is_dir($reportsDir)) {
                mkdir($reportsDir, 0755, true);
            }
            
            $filePath = $reportsDir . $filename;
            $content = is_array($report) ? json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : $report;
            
            file_put_contents($filePath, $content);
            
            return [
                'success' => true,
                'filename' => $filename,
                'path' => $filePath,
                'size' => filesize($filePath)
            ];
            
        } catch (Exception $e) {
            logError('StatisticsManager::saveReport - ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * پاکسازی کش آمار
     */
    public function clearCache() {
        $this->cache = [];
        
        // حذف فایل‌های کش موقت
        $cacheDir = __DIR__ . '/../cache/';
        if (is_dir($cacheDir)) {
            $files = glob($cacheDir . 'stats_*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
        
        return true;
    }
    
    /**
     * آمار عملکرد سیستم
     */
    public function getPerformanceStats() {
        try {
            $stats = [];
            
            // متوسط زمان پاسخ API
            $logFile = __DIR__ . '/../logs/api.log';
            if (file_exists($logFile)) {
                $lines = array_slice(file($logFile), -1000); // آخرین 1000 خط
                $totalTime = 0;
                $count = 0;
                
                foreach ($lines as $line) {
                    if (preg_match('/execution_time":(\d+\.?\d*)/', $line, $matches)) {
                        $totalTime += floatval($matches[1]);
                        $count++;
                    }
                }
                
                $stats['avg_api_response_time'] = $count > 0 ? round($totalTime / $count, 3) : 0;
            } else {
                $stats['avg_api_response_time'] = 0;
            }
            
            // تعداد فایل‌های لاگ
            $logDir = __DIR__ . '/../logs/';
            $stats['log_files_count'] = count(glob($logDir . '*.log'));
            
            // اندازه فایل‌های لاگ
            $totalLogSize = 0;
            foreach (glob($logDir . '*.log') as $file) {
                $totalLogSize += filesize($file);
            }
            $stats['total_log_size'] = $this->formatBytes($totalLogSize);
            
            // اندازه دیتابیس (تخمینی)
            $stmt = $this->db->prepare("
                SELECT 
                    SUM(data_length + index_length) as size
                FROM information_schema.TABLES 
                WHERE table_schema = DATABASE()
                AND table_name LIKE 'um_%'
            ");
            $stmt->execute();
            $dbSize = $stmt->fetchColumn();
            $stats['database_size'] = $this->formatBytes($dbSize);
            
            return $stats;
            
        } catch (Exception $e) {
            logError('StatisticsManager::getPerformanceStats - ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * تبدیل بایت به فرمت قابل خواندن
     */
    private function formatBytes($size, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
            $size /= 1024;
        }
        
        return round($size, $precision) . ' ' . $units[$i];
    }
}