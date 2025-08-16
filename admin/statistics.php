$pageTitle = 'آمار و گزارشات کاربران';

// دریافت آمار
try {
    $userStats = $statsManager->getUserStats();
    $registrationStats = $statsManager->getRegistrationStats('month', 12);
    $loginStats = $statsManager->getLoginStats('day', 30);
    $roleStats = $statsManager->getRoleStats();
    $deviceStats = $statsManager->getDeviceStats(30);
    $securityStats = $statsManager->getSecurityStats(30);
    $performanceStats = $statsManager->getPerformanceStats();
} catch (Exception $e) {
    $error = 'خطا در دریافت آمار: ' . $e->getMessage();
}

ob_start();
?>

<div class="statistics-page">
    
    <!-- هدر صفحه -->
    <div class="page-header">
        <div class="row align-items-center mb-4">
            <div class="col-md-6">
                <h1 class="page-title">
                    <i class="fas fa-chart-bar text-primary"></i>
                    آمار و گزارشات
                </h1>
                <p class="page-description">تحلیل جامع فعالیت‌های کاربران و عملکرد سیستم</p>
            </div>
            <div class="col-md-6 text-end">
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-primary" onclick="refreshStats()">
                        <i class="fas fa-refresh"></i>
                        بروزرسانی
                    </button>
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-success dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fas fa-download"></i>
                            دریافت گزارش
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" onclick="downloadReport('daily')">
                                <i class="fas fa-calendar-day"></i> گزارش روزانه
                            </a></li>
                            <li><a class="dropdown-item" href="#" onclick="downloadReport('weekly')">
                                <i class="fas fa-calendar-week"></i> گزارش هفتگی
                            </a></li>
                            <li><a class="dropdown-item" href="#" onclick="downloadReport('monthly')">
                                <i class="fas fa-calendar-month"></i> گزارش ماهانه
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="#" onclick="downloadReport('custom')">
                                <i class="fas fa-calendar-alt"></i> گزارش سفارشی
                            </a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php else: ?>

    <!-- کارت‌های آمار کلی -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($userStats['total_users']); ?></div>
                    <div class="stat-label">کل کاربران</div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        <?php echo $userStats['growth_rate']; ?>% نسبت به ماه قبل
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($userStats['active_users']); ?></div>
                    <div class="stat-label">کاربران فعال</div>
                    <div class="stat-change">
                        <i class="fas fa-percentage"></i>
                        <?php echo round(($userStats['active_users'] / max($userStats['total_users'], 1)) * 100, 1); ?>% از کل
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="stat-card info">
                <div class="stat-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($userStats['new_registrations_today']); ?></div>
                    <div class="stat-label">ثبت‌نام امروز</div>
                    <div class="stat-change">
                        <i class="fas fa-calendar-month"></i>
                        <?php echo number_format($userStats['new_registrations_this_month']); ?> این ماه
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($userStats['active_users_today']); ?></div>
                    <div class="stat-label">ورود امروز</div>
                    <div class="stat-change">
                        <i class="fas fa-chart-line"></i>
                        میانگین: <?php echo $userStats['avg_daily_logins']; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- نمودارهای اصلی -->
    <div class="row mb-4">
        <!-- نمودار ثبت‌نام‌ها -->
        <div class="col-lg-8">
            <div class="chart-card">
                <div class="chart-header">
                    <h5>آمار ثبت‌نام و ورود</h5>
                    <div class="chart-controls">
                        <div class="btn-group btn-group-sm" role="group">
                            <input type="radio" class="btn-check" name="chartPeriod" id="chart7days" value="7">
                            <label class="btn btn-outline-primary" for="chart7days">7 روز</label>
                            
                            <input type="radio" class="btn-check" name="chartPeriod" id="chart30days" value="30" checked>
                            <label class="btn btn-outline-primary" for="chart30days">30 روز</label>
                            
                            <input type="radio" class="btn-check" name="chartPeriod" id="chart90days" value="90">
                            <label class="btn btn-outline-primary" for="chart90days">90 روز</label>
                        </div>
                    </div>
                </div>
                <div class="chart-body">
                    <canvas id="registrationChart" height="300"></canvas>
                </div>
            </div>
        </div>
        
        <!-- آمار نقش‌ها -->
        <div class="col-lg-4">
            <div class="chart-card">
                <div class="chart-header">
                    <h5>توزیع نقش‌های کاربری</h5>
                </div>
                <div class="chart-body">
                    <canvas id="rolesChart" height="300"></canvas>
                </div>
                <div class="chart-footer">
                    <div class="roles-legend">
                        <?php foreach ($roleStats as $role): ?>
                        <div class="legend-item">
                            <span class="legend-color" style="background-color: <?php echo $this->getRoleColor($role['name']); ?>"></span>
                            <span class="legend-label"><?php echo htmlspecialchars($role['display_name']); ?></span>
                            <span class="legend-value"><?php echo $role['actual_count']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- جداول تفصیلی -->
    <div class="row mb-4">
        <!-- آمار دستگاه‌ها -->
        <div class="col-lg-4">
            <div class="stats-table-card">
                <div class="card-header">
                    <h6><i class="fas fa-desktop"></i> مرورگرهای محبوب</h6>
                </div>
                <div class="card-body">
                    <div class="stats-list">
                        <?php 
                        $browserColors = ['#4285f4', '#ff6b35', '#00d084', '#ff9500', '#6a1b9a'];
                        $i = 0;
                        foreach ($deviceStats['browsers'] as $browser => $count): 
                        ?>
                        <div class="stats-item">
                            <div class="stats-info">
                                <span class="stats-dot" style="background-color: <?php echo $browserColors[$i % 5]; ?>"></span>
                                <span class="stats-name"><?php echo htmlspecialchars($browser); ?></span>
                            </div>
                            <div class="stats-value">
                                <span class="stats-count"><?php echo number_format($count); ?></span>
                                <span class="stats-percent"><?php echo round(($count / array_sum($deviceStats['browsers'])) * 100, 1); ?>%</span>
                            </div>
                        </div>
                        <?php 
                        $i++;
                        endforeach; 
                        ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- آمار سیستم عامل -->
        <div class="col-lg-4">
            <div class="stats-table-card">
                <div class="card-header">
                    <h6><i class="fas fa-laptop"></i> سیستم‌های عامل</h6>
                </div>
                <div class="card-body">
                    <div class="stats-list">
                        <?php 
                        $osColors = ['#00a1f1', '#f25022', '#7fba00', '#ffb900', '#737373'];
                        $i = 0;
                        foreach ($deviceStats['operating_systems'] as $os => $count): 
                        ?>
                        <div class="stats-item">
                            <div class="stats-info">
                                <span class="stats-dot" style="background-color: <?php echo $osColors[$i % 5]; ?>"></span>
                                <span class="stats-name"><?php echo htmlspecialchars($os); ?></span>
                            </div>
                            <div class="stats-value">
                                <span class="stats-count"><?php echo number_format($count); ?></span>
                                <span class="stats-percent"><?php echo round(($count / array_sum($deviceStats['operating_systems'])) * 100, 1); ?>%</span>
                            </div>
                        </div>
                        <?php 
                        $i++;
                        endforeach; 
                        ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- آمار امنیتی -->
        <div class="col-lg-4">
            <div class="stats-table-card">
                <div class="card-header">
                    <h6><i class="fas fa-shield-alt"></i> وضعیت امنیت</h6>
                </div>
                <div class="card-body">
                    <div class="security-stats">
                        <div class="security-item">
                            <div class="security-icon danger">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="security-info">
                                <div class="security-value"><?php echo $securityStats['currently_blocked_ips']; ?></div>
                                <div class="security-label">IP مسدود</div>
                            </div>
                        </div>
                        
                        <div class="security-item">
                            <div class="security-icon warning">
                                <i class="fas fa-user-slash"></i>
                            </div>
                            <div class="security-info">
                                <div class="security-value"><?php echo $securityStats['suspended_users']; ?></div>
                                <div class="security-label">کاربر مسدود</div>
                            </div>
                        </div>
                        
                        <div class="security-item">
                            <div class="security-icon info">
                                <i class="fas fa-key"></i>
                            </div>
                            <div class="security-info">
                                <div class="security-value"><?php echo $securityStats['recent_password_changes']; ?></div>
                                <div class="security-label">تغییر رمز (30 روز)</div>
                            </div>
                        </div>
                        
                        <div class="security-item">
                            <div class="security-icon success">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="security-info">
                                <div class="security-value"><?php echo round(($userStats['active_users'] / max($userStats['total_users'], 1)) * 100, 1); ?>%</div>
                                <div class="security-label">کاربران سالم</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- آخرین فعالیت‌ها -->
    <div class="row">
        <div class="col-12">
            <div class="activity-card">
                <div class="card-header">
                    <h6><i class="fas fa-history"></i> آخرین فعالیت‌های کاربران</h6>
                    <a href="activity-log.php" class="btn btn-sm btn-outline-primary">
                        مشاهده همه
                        <i class="fas fa-arrow-left"></i>
                    </a>
                </div>
                <div class="card-body">
                    <div class="activity-timeline" id="recentActivity">
                        <!-- محتوا از طریق JavaScript لود می‌شود -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>

<!-- مودال گزارش سفارشی -->
<div class="modal fade" id="customReportModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">گزارش سفارشی</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="customReportForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="dateFrom" class="form-label">از تاریخ</label>
                                <input type="date" class="form-control" id="dateFrom" name="date_from" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="dateTo" class="form-label">تا تاریخ</label>
                                <input type="date" class="form-control" id="dateTo" name="date_to" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">بخش‌های گزارش</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeSummary" name="include[]" value="summary" checked>
                            <label class="form-check-label" for="includeSummary">خلاصه آمار</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeRegistrations" name="include[]" value="registrations" checked>
                            <label class="form-check-label" for="includeRegistrations">آمار ثبت‌نام</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeLogins" name="include[]" value="logins" checked>
                            <label class="form-check-label" for="includeLogins">آمار ورود</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeActivity" name="include[]" value="activity">
                            <label class="form-check-label" for="includeActivity">فعالیت‌های کاربران</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="includeSecurity" name="include[]" value="security">
                            <label class="form-check-label" for="includeSecurity">گزارش امنیتی</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="reportFormat" class="form-label">فرمت گزارش</label>
                        <select class="form-select" id="reportFormat" name="format">
                            <option value="pdf">PDF</option>
                            <option value="excel">Excel</option>
                            <option value="csv">CSV</option>
                            <option value="json">JSON</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-download"></i>
                        دریافت گزارش
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // داده‌های نمودارها
    const registrationData = <?php echo json_encode($registrationStats); ?>;
    const loginData = <?php echo json_encode($loginStats); ?>;
    const roleData = <?php echo json_encode($roleStats); ?>;
    
    // رنگ‌های نمودار
    const colors = {
        primary: '#667eea',
        success: '#28a745',
        info: '#17a2b8',
        warning: '#ffc107',
        danger: '#dc3545'
    };
    
    initCharts();
    loadRecentActivity();
    setupEventListeners();
    
    function initCharts() {
        // نمودار ثبت‌نام و ورود
        const registrationCtx = document.getElementById('registrationChart').getContext('2d');
        new Chart(registrationCtx, {
            type: 'line',
            data: {
                labels: registrationData.map(item => item.period),
                datasets: [
                    {
                        label: 'ثبت‌نام‌ها',
                        data: registrationData.map(item => item.registrations),
                        borderColor: colors.primary,
                        backgroundColor: colors.primary + '20',
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'تایید شده',
                        data: registrationData.map(item => item.verified_registrations),
                        borderColor: colors.success,
                        backgroundColor: colors.success + '20',
                        fill: false,
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            afterLabel: function(context) {
                                const dataIndex = context.dataIndex;
                                const item = registrationData[dataIndex];
                                return `فعال: ${item.active_registrations}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                }
            }
        });
        
        // نمودار نقش‌ها
        const rolesCtx = document.getElementById('rolesChart').getContext('2d');
        new Chart(rolesCtx, {
            type: 'doughnut',
            data: {
                labels: roleData.map(role => role.display_name),
                datasets: [{
                    data: roleData.map(role => role.actual_count),
                    backgroundColor: [
                        colors.primary,
                        colors.success,
                        colors.info,
                        colors.warning,
                        colors.danger,
                        '#6c757d',
                        '#e83e8c',
                        '#fd7e14'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.parsed / total) * 100).toFixed(1);
                                return `${context.label}: ${context.parsed} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    }
    
    function loadRecentActivity() {
        const container = document.getElementById('recentActivity');
        container.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> در حال بارگذاری...</div>';
        
        callCentralAPI('user-management', 'get-user-activity', { 
            limit: 10 
        })
            .then(response => {
                if (response.success && response.data.activities) {
                    displayActivity(response.data.activities);
                } else {
                    container.innerHTML = '<div class="text-muted text-center">فعالیتی یافت نشد</div>';
                }
            })
            .catch(error => {
                container.innerHTML = '<div class="text-danger text-center">خطا در بارگذاری فعالیت‌ها</div>';
            });
    }
    
    function displayActivity(activities) {
        const container = document.getElementById('recentActivity');
        let html = '';
        
        activities.forEach(activity => {
            const icon = getActivityIcon(activity.action);
            const time = formatTime(activity.created_at);
            
            html += `
                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="${icon}"></i>
                    </div>
                    <div class="activity-content">
                        <div class="activity-text">${activity.description}</div>
                        <div class="activity-meta">
                            ${activity.user_name ? activity.user_name + ' • ' : ''}${time}
                            ${activity.ip_address ? ' • ' + activity.ip_address : ''}
                        </div>
                    </div>
                </div>
            `;
        });
        
        container.innerHTML = html;
    }
    
    function setupEventListeners() {
        // تغییر دوره نمودار
        document.querySelectorAll('input[name="chartPeriod"]').forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.checked) {
                    updateChartPeriod(this.value);
                }
            });
        });
        
        // فرم گزارش سفارشی
        document.getElementById('customReportForm').addEventListener('submit', function(e) {
            e.preventDefault();
            generateCustomReport();
        });
    }
    
    function updateChartPeriod(days) {
        // بروزرسانی نمودار بر اساس دوره انتخابی
        // در اینجا می‌توان درخواست Ajax ارسال کرد
        console.log('Updating chart for', days, 'days');
    }
    
    function refreshStats() {
        location.reload();
    }
    
    function downloadReport(type) {
        if (type === 'custom') {
            const modal = new bootstrap.Modal(document.getElementById('customReportModal'));
            modal.show();
        } else {
            window.open(`export-report.php?type=${type}`, '_blank');
        }
    }
    
    function generateCustomReport() {
        const form = document.getElementById('customReportForm');
        const formData = new FormData(form);
        
        // تبدیل به query string
        const params = new URLSearchParams();
        for (let [key, value] of formData.entries()) {
            params.append(key, value);
        }
        
        window.open(`export-report.php?${params.toString()}`, '_blank');
        
        const modal = bootstrap.Modal.getInstance(document.getElementById('customReportModal'));
        modal.hide();
    }
    
    // توابع کمکی
    function getActivityIcon(action) {
        const iconMap = {
            'user_login': 'fas fa-sign-in-alt text-success',
            'user_logout': 'fas fa-sign-out-alt text-secondary',
            'user_registered': 'fas fa-user-plus text-primary',
            'profile_updated': 'fas fa-edit text-info',
            'password_changed': 'fas fa-key text-warning',
            'email_verified': 'fas fa-envelope-check text-success',
            'role_assigned': 'fas fa-user-tag text-info'
        };
        return iconMap[action] || 'fas fa-info-circle text-muted';
    }
    
    function formatTime(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diff = now - date;
        
        if (diff < 60000) return 'همین الان';
        if (diff < 3600000) return Math.floor(diff / 60000) + ' دقیقه پیش';
        if (diff < 86400000) return Math.floor(diff / 3600000) + ' ساعت پیش';
        return Math.floor(diff / 86400000) + ' روز پیش';
    }
});
</script>

<style>
.statistics-page {
    font-family: 'IRANSans', sans-serif;
}

.page-title {
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 0.5rem;
}

.page-description {
    color: #6b7280;
    margin-bottom: 0;
}

/* کارت‌های آمار */
.stat-card {
    background: white;
    border-radius: 16px;
    padding: 2rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #e5e7eb;
    margin-bottom: 1.5rem;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #667eea, #764ba2);
}

.stat-card.primary::before { background: #667eea; }
.stat-card.success::before { background: #28a745; }
.stat-card.info::before { background: #17a2b8; }
.stat-card.warning::before { background: #ffc107; }

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
}

.stat-icon {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: white;
    margin-bottom: 1.5rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.stat-card.success .stat-icon { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
.stat-card.info .stat-icon { background: linear-gradient(135deg, #17a2b8 0%, #007bff 100%); }
.stat-card.warning .stat-icon { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); }

.stat-number {
    font-size: 3rem;
    font-weight: 700;
    color: #1f2937;
    line-height: 1;
    margin-bottom: 0.5rem;
}

.stat-label {
    font-size: 1.1rem;
    font-weight: 500;
    color: #6b7280;
    margin-bottom: 0.75rem;
}

.stat-change {
    font-size: 0.875rem;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

.stat-change.positive {
    color: #10b981;
}

.stat-change.negative {
    color: #ef4444;
}

/* کارت‌های نمودار */
.chart-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #e5e7eb;
    margin-bottom: 1.5rem;
}

.chart-header {
    padding: 1.5rem 2rem 1rem;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chart-header h5 {
    margin: 0;
    font-weight: 600;
    color: #1f2937;
}

.chart-body {
    padding: 2rem;
    height: 400px;
    position: relative;
}

.chart-footer {
    padding: 1rem 2rem;
    border-top: 1px solid #e5e7eb;
    background: #f8fafc;
}

/* لژند نقش‌ها */
.roles-legend {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.legend-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.legend-color {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    margin-left: 0.5rem;
}

.legend-label {
    flex: 1;
    font-size: 0.875rem;
    color: #374151;
}

.legend-value {
    font-weight: 600;
    color: #1f2937;
}

/* جداول آمار */
.stats-table-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #e5e7eb;
    margin-bottom: 1.5rem;
    height: 100%;
}

.stats-table-card .card-header {
    padding: 1.5rem 1.5rem 1rem;
    border-bottom: 1px solid #e5e7eb;
    background: #f8fafc;
    border-radius: 16px 16px 0 0;
}

.stats-table-card .card-header h6 {
    margin: 0;
    font-weight: 600;
    color: #1f2937;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.stats-table-card .card-body {
    padding: 1.5rem;
}

.stats-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.stats-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid #f3f4f6;
}

.stats-item:last-child {
    border-bottom: none;
}

.stats-info {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex: 1;
}

.stats-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
}

.stats-name {
    font-weight: 500;
    color: #374151;
}

.stats-value {
    display: flex;
    flex-direction: column;
    align-items: end;
    gap: 0.25rem;
}

.stats-count {
    font-weight: 600;
    color: #1f2937;
}

.stats-percent {
    font-size: 0.8rem;
    color: #6b7280;
}

/* آمار امنیتی */
.security-stats {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.security-item {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.security-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    color: white;
}

.security-icon.danger { background: #ef4444; }
.security-icon.warning { background: #f59e0b; }
.security-icon.info { background: #3b82f6; }
.security-icon.success { background: #10b981; }

.security-info {
    flex: 1;
}

.security-value {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1f2937;
    line-height: 1;
}

.security-label {
    font-size: 0.875rem;
    color: #6b7280;
    margin-top: 0.25rem;
}

/* فعالیت‌ها */
.activity-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #e5e7eb;
}

.activity-card .card-header {
    padding: 1.5rem 2rem;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8fafc;
    border-radius: 16px 16px 0 0;
}

.activity-card .card-header h6 {
    margin: 0;
    font-weight: 600;
    color: #1f2937;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.activity-timeline {
    padding: 1.5rem 2rem;
}

.activity-item {
    display: flex;
    gap: 1rem;
    padding: 1rem 0;
    border-bottom: 1px solid #f3f4f6;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #f3f4f6;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.875rem;
    flex-shrink: 0;
}

.activity-content {
    flex: 1;
}

.activity-text {
    font-weight: 500;
    color: #374151;
    margin-bottom: 0.25rem;
}

.activity-meta {
    font-size: 0.8rem;
    color: #9ca3af;
}

/* مودال */
.modal-content {
    border-radius: 16px;
    border: none;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.modal-header {
    border-bottom: 1px solid #e5e7eb;
    padding: 1.5rem 2rem;
}

.modal-title {
    font-weight: 600;
    color: #1f2937;
}

.modal-body {
    padding: 2rem;
}

.modal-footer {
    border-top: 1px solid #e5e7eb;
    padding: 1rem 2rem;
}

/* فرم‌ها */
.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    font-weight: 500;
    color: #374151;
    margin-bottom: 0.5rem;
}

.form-control,
.form-select {
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    padding: 0.75rem 1rem;
    transition: all 0.3s ease;
}

.form-control:focus,
.form-select:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-check {
    margin-bottom: 0.75rem;
}

.form-check-input {
    margin-left: 0.5rem;
}

.form-check-label {
    font-weight: 500;
    color: #374151;
}

/* دکمه‌ها */
.btn {
    border-radius: 8px;
    padding: 0.75rem 1.5rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
}

.btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
}

.btn-outline-primary {
    border: 2px solid #667eea;
    color: #667eea;
}

.btn-outline-primary:hover {
    background: #667eea;
    border-color: #667eea;
    transform: translateY(-1px);
}

.btn-group .btn-check:checked + .btn-outline-primary {
    background: #667eea;
    border-color: #667eea;
    color: white;
}

/* ریسپانسیو */
@media (max-width: 768px) {
    .stat-card {
        padding: 1.5rem;
        text-align: center;
    }
    
    .stat-number {
        font-size: 2.5rem;
    }
    
    .chart-body {
        padding: 1rem;
        height: 300px;
    }
    
    .chart-header {
        padding: 1rem;
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }
    
    .stats-table-card .card-header,
    .stats-table-card .card-body {
        padding: 1rem;
    }
    
    .security-stats {
        gap: 1rem;
    }
    
    .security-item {
        padding: 1rem;
        background: #f8fafc;
        border-radius: 8px;
    }
    
    .activity-timeline {
        padding: 1rem;
    }
    
    .modal-body,
    .modal-header,
    .modal-footer {
        padding: 1rem;
    }
}

@media (max-width: 576px) {
    .page-header .row > div {
        text-align: center;
        margin-bottom: 1rem;
    }
    
    .stat-icon {
        width: 60px;
        height: 60px;
        font-size: 1.5rem;
        margin-bottom: 1rem;
    }
    
    .stat-number {
        font-size: 2rem;
    }
    
    .chart-controls .btn-group {
        flex-direction: column;
        width: 100%;
    }
    
    .stats-item {
        flex-direction: column;
        align-items: start;
        gap: 0.5rem;
    }
    
    .stats-value {
        align-items: start;
    }
}

/* انیمیشن‌ها */
@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.stat-card {
    animation: slideInUp 0.5s ease-out;
    animation-fill-mode: both;
}

.stat-card:nth-child(1) { animation-delay: 0.1s; }
.stat-card:nth-child(2) { animation-delay: 0.2s; }
.stat-card:nth-child(3) { animation-delay: 0.3s; }
.stat-card:nth-child(4) { animation-delay: 0.4s; }

.chart-card,
.stats-table-card {
    animation: fadeIn 0.6s ease-out;
    animation-fill-mode: both;
}

.activity-item {
    animation: slideInUp 0.3s ease-out;
    animation-fill-mode: both;
}

.activity-item:nth-child(1) { animation-delay: 0.1s; }
.activity-item:nth-child(2) { animation-delay: 0.2s; }
.activity-item:nth-child(3) { animation-delay: 0.3s; }
.activity-item:nth-child(4) { animation-delay: 0.4s; }
.activity-item:nth-child(5) { animation-delay: 0.5s; }

/* Print styles */
@media print {
    .page-header .btn-group,
    .chart-controls,
    .btn {
        display: none !important;
    }
    
    .stat-card,
    .chart-card,
    .stats-table-card {
        break-inside: avoid;
        box-shadow: none;
        border: 1px solid #ccc;
    }
    
    .stat-card {
        margin-bottom: 1rem;
    }
}

/* تم تاریک */
@media (prefers-color-scheme: dark) {
    .statistics-page {
        background-color: #111827;
        color: #e5e7eb;
    }
    
    .stat-card,
    .chart-card,
    .stats-table-card,
    .activity-card {
        background: #1f2937;
        border-color: #374151;
    }
    
    .page-title {
        color: #e5e7eb;
    }
    
    .stat-number,
    .chart-header h5,
    .stats-table-card .card-header h6,
    .activity-card .card-header h6 {
        color: #e5e7eb;
    }
    
    .chart-header,
    .stats-table-card .card-header,
    .activity-card .card-header {
        background: #374151;
        border-color: #4b5563;
    }
    
    .stats-item {
        border-color: #374151;
    }
    
    .activity-item {
        border-color: #374151;
    }
    
    .activity-icon {
        background: #374151;
    }
}

/* Accessibility */
.form-control:focus,
.form-select:focus,
.btn:focus {
    outline: 2px solid #667eea;
    outline-offset: 2px;
}

/* Loading states */
.loading-spinner {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 3px solid #f3f3f3;
    border-top: 3px solid #667eea;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../admin/layout.php';

// تابع کمکی برای رنگ نقش‌ها
function getRoleColor($roleName) {
    $colors = [
        'admin' => '#dc3545',
        'editor' => '#28a745',
        'moderator' => '#17a2b8',
        'user' => '#667eea',
        'subscriber' => '#ffc107'
    ];
    
    return $colors[$roleName] ?? '#6c757d';
}
?><?php
/**
 * صفحه آمار و گزارشات - پنل ادمین
 * 
 * @package UserManagement
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../core/functions.php';

// بررسی دسترسی ادمین
$auth = new Auth();
$auth->requireAdminLogin();

// بارگذاری کلاس‌های مورد نیاز
require_once __DIR__ . '/../includes/StatisticsManager.php';
require_once __DIR__ . '/../includes/UserManager.php';

$statsManager = new StatisticsManager();
$userManager = new UserManager();

$pageTitle = 'آ