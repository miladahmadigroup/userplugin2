} catch (Exception $e) {
    $users = [];
    $totalUsers = 0;
    $totalPages = 0;
    $stats = [];
    $roles = [];
    $error = 'خطا در دریافت اطلاعات: ' . $e->getMessage();
}

ob_start();
?>

<div class="user-management-page">
    
    <!-- هدر صفحه و آمار -->
    <div class="page-header">
        <div class="row align-items-center mb-4">
            <div class="col-md-6">
                <h1 class="page-title">
                    <i class="fas fa-users text-primary"></i>
                    مدیریت کاربران
                </h1>
                <p class="page-description">مشاهده، ویرایش و مدیریت کاربران سیستم</p>
            </div>
            <div class="col-md-6 text-end">
                <a href="user-form.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    افزودن کاربر جدید
                </a>
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fas fa-download"></i>
                        خروجی
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#" onclick="exportUsers('excel')">
                            <i class="fas fa-file-excel"></i> Excel
                        </a></li>
                        <li><a class="dropdown-item" href="#" onclick="exportUsers('csv')">
                            <i class="fas fa-file-csv"></i> CSV
                        </a></li>
                        <li><a class="dropdown-item" href="#" onclick="exportUsers('pdf')">
                            <i class="fas fa-file-pdf"></i> PDF
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- کارت‌های آمار -->
        <?php if (!empty($stats)): ?>
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon bg-primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo number_format($stats['total_users']); ?></div>
                        <div class="stat-label">کل کاربران</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon bg-success">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo number_format($stats['active_users']); ?></div>
                        <div class="stat-label">کاربران فعال</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon bg-info">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo number_format($stats['new_registrations_today']); ?></div>
                        <div class="stat-label">ثبت‌نام امروز</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon bg-warning">
                        <i class="fas fa-sign-in-alt"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo number_format($stats['active_users_today']); ?></div>
                        <div class="stat-label">ورود امروز</div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- فیلترها و جستجو -->
    <div class="filters-section">
        <div class="card">
            <div class="card-body">
                <form method="GET" class="filter-form">
                    <div class="row align-items-end">
                        <div class="col-md-4">
                            <label for="search" class="form-label">جستجو</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="<?php echo htmlspecialchars($search); ?>" 
                                       placeholder="نام، ایمیل یا شماره تلفن...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label for="role" class="form-label">نقش</label>
                            <select class="form-select" id="role" name="role">
                                <option value="">همه نقش‌ها</option>
                                <?php foreach ($roles as $roleItem): ?>
                                    <option value="<?php echo htmlspecialchars($roleItem['name']); ?>" 
                                            <?php echo $role === $roleItem['name'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($roleItem['display_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">وضعیت</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">همه وضعیت‌ها</option>
                                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>فعال</option>
                                <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>غیرفعال</option>
                                <option value="suspended" <?php echo $status === 'suspended' ? 'selected' : ''; ?>>مسدود</option>
                                <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>در انتظار تایید</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter"></i>
                                فیلتر
                            </button>
                        </div>
                    </div>
                    
                    <?php if ($search || $role || $status): ?>
                    <div class="row mt-2">
                        <div class="col-12">
                            <a href="users.php" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-times"></i>
                                پاک کردن فیلترها
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- جدول کاربران -->
    <div class="users-table-section">
        <div class="card">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="card-title mb-0">
                            لیست کاربران 
                            <span class="badge bg-secondary"><?php echo number_format($totalUsers); ?></span>
                        </h5>
                    </div>
                    <div class="col-md-6 text-end">
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="selectAllUsers()">
                                انتخاب همه
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearSelection()">
                                لغو انتخاب
                            </button>
                        </div>
                        
                        <div class="btn-group ms-2" role="group">
                            <button type="button" class="btn btn-outline-danger btn-sm dropdown-toggle" 
                                    data-bs-toggle="dropdown" id="bulkActions" disabled>
                                عملیات گروهی
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="bulkAction('activate')">
                                    <i class="fas fa-user-check text-success"></i> فعال‌سازی
                                </a></li>
                                <li><a class="dropdown-item" href="#" onclick="bulkAction('deactivate')">
                                    <i class="fas fa-user-times text-warning"></i> غیرفعال‌سازی
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="#" onclick="bulkAction('delete')">
                                    <i class="fas fa-trash text-danger"></i> حذف
                                </a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card-body p-0">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger m-3">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php elseif (empty($users)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h5>هیچ کاربری یافت نشد</h5>
                        <p class="text-muted">
                            <?php if ($search || $role || $status): ?>
                                نتیجه‌ای برای فیلترهای انتخابی پیدا نشد. فیلترها را تغییر دهید.
                            <?php else: ?>
                                هنوز هیچ کاربری در سیستم ثبت نشده است.
                            <?php endif; ?>
                        </p>
                        <a href="user-form.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i>
                            افزودن اولین کاربر
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover users-table">
                            <thead class="table-light">
                                <tr>
                                    <th width="40">
                                        <input type="checkbox" class="form-check-input" id="selectAll">
                                    </th>
                                    <th width="60">آواتار</th>
                                    <th>نام</th>
                                    <th>ایمیل</th>
                                    <th>نقش</th>
                                    <th>وضعیت</th>
                                    <th>آخرین ورود</th>
                                    <th>تاریخ عضویت</th>
                                    <th width="120">عملیات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr data-user-id="<?php echo $user['id']; ?>">
                                    <td>
                                        <input type="checkbox" class="form-check-input user-checkbox" 
                                               value="<?php echo $user['id']; ?>">
                                    </td>
                                    <td>
                                        <div class="user-avatar">
                                            <?php if ($user['avatar']): ?>
                                                <img src="<?php echo htmlspecialchars($user['avatar']); ?>" 
                                                     alt="آواتار" class="avatar-img">
                                            <?php else: ?>
                                                <div class="avatar-placeholder">
                                                    <?php echo mb_substr($user['name'], 0, 1, 'UTF-8'); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-name">
                                                <?php echo htmlspecialchars($user['name']); ?>
                                                <?php if (!$user['email_verified']): ?>
                                                    <i class="fas fa-exclamation-triangle text-warning" 
                                                       title="ایمیل تایید نشده"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="user-meta">
                                                ID: <?php echo $user['id']; ?>
                                                <?php if (isset($user['phone']) && $user['phone']): ?>
                                                    | <?php echo htmlspecialchars($user['phone']); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>" 
                                           class="email-link">
                                            <?php echo htmlspecialchars($user['email']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="user-roles">
                                            <?php 
                                            $userRoles = $userManager->getUserRoles($user['id']);
                                            if ($userRoles): 
                                                foreach ($userRoles as $role): ?>
                                                <span class="badge bg-info me-1">
                                                    <?php echo htmlspecialchars($role['display_name']); ?>
                                                </span>
                                            <?php endforeach; 
                                            else: ?>
                                                <span class="text-muted">بدون نقش</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = [
                                            'active' => 'success',
                                            'inactive' => 'secondary', 
                                            'suspended' => 'danger',
                                            'pending' => 'warning'
                                        ];
                                        $statusText = [
                                            'active' => 'فعال',
                                            'inactive' => 'غیرفعال',
                                            'suspended' => 'مسدود', 
                                            'pending' => 'در انتظار'
                                        ];
                                        ?>
                                        <span class="badge bg-<?php echo $statusClass[$user['status']] ?? 'secondary'; ?>">
                                            <?php echo $statusText[$user['status']] ?? $user['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($user['last_login']): ?>
                                            <span class="last-login" title="<?php echo jdate('Y/m/d H:i', strtotime($user['last_login'])); ?>">
                                                <?php echo timeAgo($user['last_login']); ?>
                                            </span>
                                            <?php if ($user['last_login_ip']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($user['last_login_ip']); ?></small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">هرگز</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span title="<?php echo jdate('Y/m/d H:i', strtotime($user['created_at'])); ?>">
                                            <?php echo jdate('Y/m/d', strtotime($user['created_at'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                        onclick="viewUser(<?php echo $user['id']; ?>)" 
                                                        title="مشاهده">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" 
                                                        onclick="editUser(<?php echo $user['id']; ?>)" 
                                                        title="ویرایش">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-danger dropdown-toggle" 
                                                            data-bs-toggle="dropdown" title="بیشتر">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li><a class="dropdown-item" 
                                                               href="#" onclick="toggleUserStatus(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-power-off"></i>
                                                            <?php echo $user['status'] === 'active' ? 'غیرفعال‌سازی' : 'فعال‌سازی'; ?>
                                                        </a></li>
                                                        <li><a class="dropdown-item" 
                                                               href="#" onclick="loginAsUser(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-sign-in-alt"></i>
                                                            ورود به‌عنوان کاربر
                                                        </a></li>
                                                        <li><a class="dropdown-item" 
                                                               href="#" onclick="sendVerificationEmail(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-envelope"></i>
                                                            ارسال ایمیل تایید
                                                        </a></li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li><a class="dropdown-item text-danger" 
                                                               href="#" onclick="deleteUser(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                            حذف کاربر
                                                        </a></li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- صفحه‌بندی -->
            <?php if ($totalPages > 1): ?>
            <div class="card-footer">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <div class="pagination-info">
                            نمایش <?php echo (($page - 1) * $limit) + 1; ?> تا 
                            <?php echo min($page * $limit, $totalUsers); ?> از 
                            <?php echo number_format($totalUsers); ?> کاربر
                        </div>
                    </div>
                    <div class="col-md-6">
                        <nav aria-label="صفحه‌بندی کاربران">
                            <ul class="pagination justify-content-end mb-0">
                                <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=1<?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role ? '&role=' . urlencode($role) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>">
                                        اول
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role ? '&role=' . urlencode($role) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>">
                                        قبلی
                                    </a>
                                </li>
                                <?php endif; ?>
                                
                                <?php
                                $startPage = max(1, $page - 2);
                                $endPage = min($totalPages, $page + 2);
                                for ($i = $startPage; $i <= $endPage; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role ? '&role=' . urlencode($role) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role ? '&role=' . urlencode($role) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>">
                                        بعدی
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $totalPages; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $role ? '&role=' . urlencode($role) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?>">
                                        آخر
                                    </a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- مودال مشاهده کاربر -->
<div class="modal fade" id="userViewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">اطلاعات کاربر</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="userViewContent">
                <!-- محتوا از طریق AJAX لود می‌شود -->
            </div>
        </div>
    </div>
</div>

<script>
// انتخاب همه کاربران
function selectAllUsers() {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    const selectAll = document.getElementById('selectAll');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
    selectAll.checked = true;
    updateBulkActionsButton();
}

// لغو انتخاب همه
function clearSelection() {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    const selectAll = document.getElementById('selectAll');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
    selectAll.checked = false;
    updateBulkActionsButton();
}

// بروزرسانی دکمه عملیات گروهی
function updateBulkActionsButton() {
    const checkedBoxes = document.querySelectorAll('.user-checkbox:checked');
    const bulkActionsBtn = document.getElementById('bulkActions');
    
    if (checkedBoxes.length > 0) {
        bulkActionsBtn.disabled = false;
        bulkActionsBtn.textContent = `عملیات گروهی (${checkedBoxes.length})`;
    } else {
        bulkActionsBtn.disabled = true;
        bulkActionsBtn.textContent = 'عملیات گروهی';
    }
}

// عملیات گروهی
function bulkAction(action) {
    const checkedBoxes = document.querySelectorAll('.user-checkbox:checked');
    const userIds = Array.from(checkedBoxes).map(cb => cb.value);
    
    if (userIds.length === 0) {
        showAlert('warning', 'لطفاً ابتدا کاربران مورد نظر را انتخاب کنید');
        return;
    }
    
    let confirmMessage = '';
    switch (action) {
        case 'activate':
            confirmMessage = `آیا مطمئن هستید که می‌خواهید ${userIds.length} کاربر انتخابی را فعال کنید؟`;
            break;
        case 'deactivate':
            confirmMessage = `آیا مطمئن هستید که می‌خواهید ${userIds.length} کاربر انتخابی را غیرفعال کنید؟`;
            break;
        case 'delete':
            confirmMessage = `آیا مطمئن هستید که می‌خواهید ${userIds.length} کاربر انتخابی را حذف کنید؟ این عمل قابل بازگشت نیست!`;
            break;
    }
    
    if (confirm(confirmMessage)) {
        // ارسال درخواست bulk action
        // این بخش باید با API مربوطه پیاده‌سازی شود
        console.log('Bulk action:', action, 'Users:', userIds);
        showAlert('info', 'در حال پردازش...');
    }
}

// مشاهده کاربر
function viewUser(userId) {
    const modal = new bootstrap.Modal(document.getElementById('userViewModal'));
    const content = document.getElementById('userViewContent');
    
    content.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> در حال بارگذاری...</div>';
    modal.show();
    
    // بارگذاری اطلاعات کاربر از طریق AJAX
    fetch(`user-details.php?id=${userId}`)
        .then(response => response.text())
        .then(html => {
            content.innerHTML = html;
        })
        .catch(error => {
            content.innerHTML = '<div class="alert alert-danger">خطا در بارگذاری اطلاعات</div>';
        });
}

// ویرایش کاربر
function editUser(userId) {
    window.location.href = `user-form.php?id=${userId}`;
}

// تغییر وضعیت کاربر
function toggleUserStatus(userId) {
    if (confirm('آیا مطمئن هستید که می‌خواهید وضعیت این کاربر را تغییر دهید؟')) {
        callCentralAPI('user-management', 'toggle-user-status', { user_id: userId })
            .then(response => {
                if (response.success) {
                    showAlert('success', response.message);
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showAlert('error', response.message);
                }
            })
            .catch(error => {
                showAlert('error', 'خطا در تغییر وضعیت کاربر');
            });
    }
}

// حذف کاربر
function deleteUser(userId) {
    if (confirm('آیا مطمئن هستید که می‌خواهید این کاربر را حذف کنید؟ این عمل قابل بازگشت نیست!')) {
        callCentralAPI('user-management', 'delete-user', { user_id: userId })
            .then(response => {
                if (response.success) {
                    showAlert('success', response.message);
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showAlert('error', response.message);
                }
            })
            .catch(error => {
                showAlert('error', 'خطا در حذف کاربر');
            });
    }
}

// ورود به‌عنوان کاربر
function loginAsUser(userId) {
    if (confirm('آیا می‌خواهید به‌عنوان این کاربر وارد شوید؟')) {
        // پیاده‌سازی login as user
        console.log('Login as user:', userId);
        showAlert('info', 'در حال ورود...');
    }
}

// ارسال ایمیل تایید
function sendVerificationEmail(userId) {
    callCentralAPI('user-management', 'resend-verification', { user_id: userId })
        .then(response => {
            if (response.success) {
                showAlert('success', 'ایمیل تایید ارسال شد');
            } else {
                showAlert('error', response.message);
            }
        })
        .catch(error => {
            showAlert('error', 'خطا در ارسال ایمیل');
        });
}

// خروجی گرفتن از کاربران
function exportUsers(format) {
    const params = new URLSearchParams(window.location.search);
    params.set('export', format);
    
    const exportUrl = `export-users.php?${params.toString()}`;
    window.open(exportUrl, '_blank');
}

// رویدادهای صفحه
document.addEventListener('DOMContentLoaded', function() {
    // رویداد انتخاب همه
    const selectAllCheckbox = document.getElementById('selectAll');
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.user-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateBulkActionsButton();
        });
    }
    
    // رویداد انتخاب تک‌تک کاربران
    const userCheckboxes = document.querySelectorAll('.user-checkbox');
    userCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const allCheckboxes = document.querySelectorAll('.user-checkbox');
            const checkedCheckboxes = document.querySelectorAll('.user-checkbox:checked');
            
            // بروزرسانی checkbox انتخاب همه
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = allCheckboxes.length === checkedCheckboxes.length;
                selectAllCheckbox.indeterminate = checkedCheckboxes.length > 0 && checkedCheckboxes.length < allCheckboxes.length;
            }
            
            updateBulkActionsButton();
        });
    });
    
    // جستجوی زنده
    const searchInput = document.getElementById('search');
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                // اجرای جستجو پس از 500ms تاخیر
                this.closest('form').submit();
            }, 500);
        });
    }
});
</script>

<style>
.user-management-page {
    font-family: 'IRANSans', sans-serif;
}

.page-header {
    margin-bottom: 2rem;
}

.page-title {
    color: #1f2937;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.page-description {
    color: #6b7280;
    margin-bottom: 0;
}

/* کارت‌های آمار */
.stat-card {
    background: #ffffff;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
    display: flex;
    align-items: center;
    transition: all 0.3s ease;
    margin-bottom: 1rem;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: white;
    margin-left: 1rem;
}

.stat-content {
    flex: 1;
}

.stat-number {
    font-size: 2rem;
    font-weight: 700;
    color: #1f2937;
    line-height: 1;
}

.stat-label {
    color: #6b7280;
    font-size: 0.875rem;
    margin-top: 0.25rem;
}

/* بخش فیلترها */
.filters-section {
    margin-bottom: 1.5rem;
}

.filter-form .form-label {
    font-weight: 500;
    color: #374151;
    margin-bottom: 0.5rem;
}

/* جدول کاربران */
.users-table {
    border-collapse: separate;
    border-spacing: 0;
}

.users-table th {
    background-color: #f8fafc;
    border-bottom: 2px solid #e2e8f0;
    font-weight: 600;
    color: #475569;
    padding: 1rem 0.75rem;
    font-size: 0.875rem;
    position: sticky;
    top: 0;
    z-index: 10;
}

.users-table td {
    padding: 1rem 0.75rem;
    border-bottom: 1px solid #e2e8f0;
    vertical-align: middle;
}

.users-table tbody tr {
    transition: all 0.2s ease;
}

.users-table tbody tr:hover {
    background-color: #f8fafc;
}

/* آواتار کاربر */
.user-avatar {
    position: relative;
}

.avatar-img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #e5e7eb;
}

.avatar-placeholder {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 1rem;
}

/* اطلاعات کاربر */
.user-info {
    min-width: 200px;
}

.user-name {
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 0.25rem;
}

.user-meta {
    font-size: 0.75rem;
    color: #6b7280;
}

.email-link {
    color: #3b82f6;
    text-decoration: none;
}

.email-link:hover {
    text-decoration: underline;
}

/* نقش‌های کاربر */
.user-roles .badge {
    font-size: 0.75rem;
    font-weight: 500;
}

/* آخرین ورود */
.last-login {
    font-size: 0.875rem;
    color: #374151;
}

/* دکمه‌های عملیات */
.action-buttons .btn {
    margin: 0.125rem;
}

/* حالت خالی */
.empty-state {
    text-align: center;
    padding: 3rem 2rem;
    color: #6b7280;
}

.empty-icon {
    font-size: 4rem;
    color: #d1d5db;
    margin-bottom: 1rem;
}

.empty-state h5 {
    color: #374151;
    margin-bottom: 0.5rem;
}

/* صفحه‌بندی */
.pagination-info {
    color: #6b7280;
    font-size: 0.875rem;
}

.pagination .page-link {
    color: #3b82f6;
    border: 1px solid #d1d5db;
    padding: 0.5rem 0.75rem;
}

.pagination .page-item.active .page-link {
    background-color: #3b82f6;
    border-color: #3b82f6;
}

/* ریسپانسیو */
@media (max-width: 768px) {
    .stat-card {
        margin-bottom: 1rem;
    }
    
    .page-header .row > div {
        text-align: center;
        margin-bottom: 1rem;
    }
    
    .filters-section .row > div {
        margin-bottom: 1rem;
    }
    
    .table-responsive {
        font-size: 0.875rem;
    }
    
    .users-table th,
    .users-table td {
        padding: 0.5rem 0.25rem;
    }
    
    .user-info {
        min-width: auto;
    }
    
    .action-buttons {
        white-space: nowrap;
    }
    
    .pagination {
        justify-content: center !important;
    }
}

@media (max-width: 576px) {
    .stat-number {
        font-size: 1.5rem;
    }
    
    .stat-icon {
        width: 50px;
        height: 50px;
        font-size: 1.25rem;
    }
    
    .empty-state {
        padding: 2rem 1rem;
    }
    
    .empty-icon {
        font-size: 3rem;
    }
}

/* انیمیشن‌ها */
@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.stat-card {
    animation: slideInUp 0.5s ease-out;
    animation-fill-mode: both;
}

.stat-card:nth-child(1) { animation-delay: 0.1s; }
.stat-card:nth-child(2) { animation-delay: 0.2s; }
.stat-card:nth-child(3) { animation-delay: 0.3s; }
.stat-card:nth-child(4) { animation-delay: 0.4s; }

.users-table tbody tr {
    animation: slideInUp 0.3s ease-out;
    animation-fill-mode: both;
}

/* تم تاریک */
@media (prefers-color-scheme: dark) {
    .user-management-page {
        background-color: #111827;
        color: #e5e7eb;
    }
    
    .stat-card {
        background: #1f2937;
        border-color: #374151;
    }
    
    .stat-number {
        color: #e5e7eb;
    }
    
    .page-title {
        color: #e5e7eb;
    }
    
    .users-table th {
        background-color: #1f2937;
        border-color: #374151;
        color: #d1d5db;
    }
    
    .users-table td {
        border-color: #374151;
    }
    
    .users-table tbody tr:hover {
        background-color: #1f2937;
    }
    
    .user-name {
        color: #e5e7eb;
    }
}

/* Print styles */
@media print {
    .page-header .btn,
    .filters-section,
    .action-buttons,
    .pagination {
        display: none !important;
    }
    
    .users-table {
        font-size: 0.75rem;
    }
    
    .stat-card {
        break-inside: avoid;
        margin-bottom: 0.5rem;
    }
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../admin/layout.php';

// توابع کمکی
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'همین الان';
    if ($time < 3600) return floor($time/60) . ' دقیقه پیش';
    if ($time < 86400) return floor($time/3600) . ' ساعت پیش';
    if ($time < 2592000) return floor($time/86400) . ' روز پیش';
    if ($time < 31536000) return floor($time/2592000) . ' ماه پیش';
    return floor($time/31536000) . ' سال پیش';
}

function jdate($format, $timestamp = null) {
    // تابع ساده تاریخ شمسی - باید کتابخانه مناسب استفاده شود
    if ($timestamp === null) $timestamp = time();
    return date($format, $timestamp); // موقتی از تاریخ میلادی استفاده می‌کنیم
}
?><?php
/**
 * صفحه مدیریت کاربران - پنل ادمین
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
require_once __DIR__ . '/../includes/UserManager.php';
require_once __DIR__ . '/../includes/StatisticsManager.php';

$userManager = new UserManager();
$statsManager = new StatisticsManager();

$pageTitle = 'مدیریت کاربران';

// دریافت پارامترهای جستجو و فیلتر
$search = $_GET['search'] ?? '';
$role = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;

// دریافت لیست کاربران
$filters = [
    'search' => $search,
    'role' => $role,
    'status' => $status
];

try {
    $result = $userManager->getUsers($page, $limit, $filters);
    $users = $result['users'];
    $totalUsers = $result['total'];
    $totalPages = $result['total_pages'];
    
    // دریافت آمار
    $stats = $statsManager->getUserStats();
    
    // دریافت نقش‌ها برای فیلتر
    global $db;
    $stmt = $db->prepare("SELECT * FROM um_roles ORDER BY display_name");
    $stmt->execute();
    $roles = $stmt->fetchAll();
    
} catch (Exception $e) {
    $users = [];