<?php
/**
 * ویو فرم ورود کاربران
 * 
 * @package UserManagement
 * @version 1.0.0
 */

// دریافت پارامترها
$redirect_url = $redirect_url ?? '/dashboard';
$theme = $theme ?? 'light';
$show_register_link = $show_register_link ?? true;
$show_forgot_password = $show_forgot_password ?? true;
$show_social_login = $show_social_login ?? false;
$form_title = $form_title ?? 'ورود به سیستم';
$submit_text = $submit_text ?? 'ورود';
$show_remember_me = $show_remember_me ?? true;

// دریافت فیلدهای فرم از دیتابیس
global $db;
try {
    $stmt = $db->prepare("
        SELECT * FROM um_form_fields 
        WHERE form_type = 'login' AND is_active = 1 
        ORDER BY field_order ASC
    ");
    $stmt->execute();
    $formFields = $stmt->fetchAll();
} catch (Exception $e) {
    $formFields = [];
}

// تنظیمات افزونه
$allowRegistration = getSetting('um_allow_registration', true);
$maxLoginAttempts = getSetting('um_max_login_attempts', 5);
?>

<div class="central-widget user-login-widget" data-theme="<?php echo htmlspecialchars($theme); ?>">
    <div class="login-container">
        <div class="login-header">
            <div class="login-logo">
                <i class="fas fa-sign-in-alt"></i>
            </div>
            <h2 class="login-title"><?php echo htmlspecialchars($form_title); ?></h2>
            <p class="login-subtitle">به حساب کاربری خود وارد شوید</p>
        </div>

        <div class="login-form-container">
            <!-- نمایش پیام‌های خطا -->
            <div id="loginErrorAlert" class="alert alert-danger" style="display: none;">
                <i class="fas fa-exclamation-triangle"></i>
                <span class="error-message"></span>
            </div>

            <!-- نمایش پیام موفقیت -->
            <div id="loginSuccessAlert" class="alert alert-success" style="display: none;">
                <i class="fas fa-check-circle"></i>
                <span class="success-message"></span>
            </div>

            <form id="centralLoginForm" data-central-widget="login" data-redirect-url="<?php echo htmlspecialchars($redirect_url); ?>">
                
                <?php foreach ($formFields as $field): ?>
                    <?php
                    $fieldName = $field['field_name'];
                    $fieldType = $field['field_type'];
                    $fieldLabel = $field['field_label'];
                    $fieldPlaceholder = $field['field_placeholder'] ?? '';
                    $isRequired = $field['is_required'];
                    $validationRules = json_decode($field['validation_rules'] ?? '{}', true);
                    ?>
                    
                    <div class="form-group field-<?php echo $fieldName; ?>">
                        
                        <?php if ($fieldType !== 'checkbox'): ?>
                        <label for="<?php echo $fieldName; ?>" class="form-label">
                            <?php echo htmlspecialchars($fieldLabel); ?>
                            <?php if ($isRequired): ?>
                                <span class="required-asterisk">*</span>
                            <?php endif; ?>
                        </label>
                        <?php endif; ?>
                        
                        <?php switch ($fieldType): 
                            case 'email': ?>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-envelope"></i>
                                </span>
                                <input 
                                    type="email" 
                                    class="form-control" 
                                    id="<?php echo $fieldName; ?>"
                                    name="<?php echo $fieldName; ?>"
                                    placeholder="<?php echo htmlspecialchars($fieldPlaceholder); ?>"
                                    <?php echo $isRequired ? 'required' : ''; ?>
                                    autocomplete="email"
                                    data-validation='<?php echo json_encode($validationRules, JSON_UNESCAPED_UNICODE); ?>'
                                >
                            </div>
                            <?php break; 
                            
                            case 'password': ?>
                            <div class="input-group password-field">
                                <span class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input 
                                    type="password" 
                                    class="form-control" 
                                    id="<?php echo $fieldName; ?>"
                                    name="<?php echo $fieldName; ?>"
                                    placeholder="<?php echo htmlspecialchars($fieldPlaceholder); ?>"
                                    <?php echo $isRequired ? 'required' : ''; ?>
                                    autocomplete="current-password"
                                    data-validation='<?php echo json_encode($validationRules, JSON_UNESCAPED_UNICODE); ?>'
                                >
                                <button type="button" class="btn-toggle-password" tabindex="-1">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <?php break; 
                            
                            case 'checkbox': ?>
                            <div class="form-check">
                                <input 
                                    type="checkbox" 
                                    class="form-check-input" 
                                    id="<?php echo $fieldName; ?>"
                                    name="<?php echo $fieldName; ?>"
                                    value="1"
                                    <?php echo $fieldName === 'remember_me' && $show_remember_me ? '' : 'style="display:none;"'; ?>
                                >
                                <label for="<?php echo $fieldName; ?>" class="form-check-label">
                                    <?php echo htmlspecialchars($fieldLabel); ?>
                                </label>
                            </div>
                            <?php break; 
                        endswitch; ?>
                        
                        <div class="invalid-feedback"></div>
                    </div>
                <?php endforeach; ?>

                <!-- دکمه ورود -->
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-login w-100">
                        <span class="btn-text">
                            <i class="fas fa-sign-in-alt"></i>
                            <?php echo htmlspecialchars($submit_text); ?>
                        </span>
                        <span class="btn-spinner" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i>
                            در حال ورود...
                        </span>
                    </button>
                </div>

                <?php if ($show_forgot_password): ?>
                <!-- لینک فراموشی رمز -->
                <div class="form-group text-center">
                    <a href="#" class="forgot-password-link" onclick="showForgotPasswordForm()">
                        رمز عبور خود را فراموش کرده‌اید؟
                    </a>
                </div>
                <?php endif; ?>

                <?php if ($show_social_login): ?>
                <!-- ورود با شبکه‌های اجتماعی -->
                <div class="social-divider">
                    <span>یا ورود با</span>
                </div>
                
                <div class="social-login-buttons">
                    <button type="button" class="btn btn-social btn-google" onclick="socialLogin('google')">
                        <i class="fab fa-google"></i>
                        Google
                    </button>
                    <button type="button" class="btn btn-social btn-github" onclick="socialLogin('github')">
                        <i class="fab fa-github"></i>
                        GitHub
                    </button>
                    <button type="button" class="btn btn-social btn-twitter" onclick="socialLogin('twitter')">
                        <i class="fab fa-twitter"></i>
                        Twitter
                    </button>
                </div>
                <?php endif; ?>

                <?php if ($show_register_link && $allowRegistration): ?>
                <!-- لینک ثبت‌نام -->
                <div class="login-footer">
                    <p class="text-center">
                        حساب کاربری ندارید؟ 
                        <a href="#" class="register-link" onclick="getViewFromCentral('user-management', 'register').then(html => this.closest('.central-widget').outerHTML = html)">
                            ثبت‌نام کنید
                        </a>
                    </p>
                </div>
                <?php endif; ?>
            </form>
        </div>

        <!-- نمایش محدودیت ورود -->
        <div id="loginAttemptWarning" class="alert alert-warning" style="display: none;">
            <i class="fas fa-exclamation-triangle"></i>
            <span class="attempt-message"></span>
        </div>
    </div>
</div>

<!-- مودال فراموشی رمز -->
<div class="modal fade" id="forgotPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">بازیابی رمز عبور</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="forgotPasswordForm">
                <div class="modal-body">
                    <p class="text-muted">آدرس ایمیل خود را وارد کنید تا لینک بازیابی رمز برای شما ارسال شود.</p>
                    
                    <div class="form-group">
                        <label for="forgot_email" class="form-label">آدرس ایمیل</label>
                        <input type="email" class="form-control" id="forgot_email" name="email" 
                               placeholder="email@example.com" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="btn-text">ارسال لینک بازیابی</span>
                        <span class="btn-spinner" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('centralLoginForm');
    const forgotForm = document.getElementById('forgotPasswordForm');
    let loginAttempts = parseInt(localStorage.getItem('login_attempts') || '0');
    let lastAttemptTime = parseInt(localStorage.getItem('last_attempt_time') || '0');
    const maxAttempts = <?php echo $maxLoginAttempts; ?>;
    
    // بررسی محدودیت ورود در ابتدا
    checkLoginRestriction();
    
    if (!form) return;

    // رویداد ثبت فرم ورود
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // بررسی محدودیت ورود
        if (!checkLoginRestriction()) {
            return;
        }
        
        // نمایش loading
        const submitBtn = form.querySelector('.btn-login');
        const btnText = submitBtn.querySelector('.btn-text');
        const btnSpinner = submitBtn.querySelector('.btn-spinner');
        
        btnText.style.display = 'none';
        btnSpinner.style.display = 'inline-block';
        submitBtn.disabled = true;

        // پنهان کردن پیام‌های قبلی
        hideAlerts();

        // جمع‌آوری داده‌ها
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());

        // ارسال درخواست ورود
        callCentralAPI('user-management', 'login', data)
            .then(response => {
                if (response.success) {
                    // پاک کردن تلاش‌های ناموفق
                    localStorage.removeItem('login_attempts');
                    localStorage.removeItem('last_attempt_time');
                    
                    // ذخیره token
                    if (response.data.token) {
                        localStorage.setItem('central_auth_token', response.data.token);
                        localStorage.setItem('central_user_data', JSON.stringify(response.data.user));
                    }
                    
                    showAlert('success', response.message);
                    
                    // انتقال به صفحه مقصد
                    const redirectUrl = form.dataset.redirectUrl || '/dashboard';
                    setTimeout(() => {
                        window.location.href = redirectUrl;
                    }, 1500);
                } else {
                    handleLoginError(response);
                }
            })
            .catch(error => {
                console.error('Login error:', error);
                handleLoginError({
                    message: 'خطای داخلی سرور. لطفاً دوباره تلاش کنید',
                    code: 'INTERNAL_ERROR'
                });
            })
            .finally(() => {
                // بازگرداندن دکمه به حالت عادی
                btnText.style.display = 'inline-block';
                btnSpinner.style.display = 'none';
                submitBtn.disabled = false;
            });
    });

    // رویداد فرم فراموشی رمز
    if (forgotForm) {
        forgotForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const btnText = submitBtn.querySelector('.btn-text');
            const btnSpinner = submitBtn.querySelector('.btn-spinner');
            
            btnText.style.display = 'none';
            btnSpinner.style.display = 'inline-block';
            submitBtn.disabled = true;

            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());

            callCentralAPI('user-management', 'forgot-password', data)
                .then(response => {
                    if (response.success) {
                        showAlert('success', response.message);
                        bootstrap.Modal.getInstance(document.getElementById('forgotPasswordModal')).hide();
                        forgotForm.reset();
                    } else {
                        showAlert('error', response.message);
                    }
                })
                .catch(error => {
                    showAlert('error', 'خطا در ارسال درخواست');
                })
                .finally(() => {
                    btnText.style.display = 'inline-block';
                    btnSpinner.style.display = 'none';
                    submitBtn.disabled = false;
                });
        });
    }

    // مدیریت خطای ورود
    function handleLoginError(response) {
        if (response.code === 'INVALID_CREDENTIALS') {
            // افزایش شمارنده تلاش‌های ناموفق
            loginAttempts++;
            lastAttemptTime = Date.now();
            localStorage.setItem('login_attempts', loginAttempts.toString());
            localStorage.setItem('last_attempt_time', lastAttemptTime.toString());
            
            if (loginAttempts >= maxAttempts) {
                showLoginRestriction();
            } else {
                const remainingAttempts = maxAttempts - loginAttempts;
                showAlert('error', `${response.message} (${remainingAttempts} تلاش باقی‌مانده)`);
            }
        } else if (response.code === 'ACCOUNT_LOCKED') {
            showLoginRestriction(response.data?.lockout_time);
        } else {
            showAlert('error', response.message);
        }
    }

    // بررسی محدودیت ورود
    function checkLoginRestriction() {
        const now = Date.now();
        const timeDiff = now - lastAttemptTime;
        const lockoutDuration = 15 * 60 * 1000; // 15 دقیقه
        
        if (loginAttempts >= maxAttempts && timeDiff < lockoutDuration) {
            showLoginRestriction();
            return false;
        } else if (timeDiff >= lockoutDuration) {
            // پاک کردن محدودیت پس از گذشت زمان
            localStorage.removeItem('login_attempts');
            localStorage.removeItem('last_attempt_time');
            loginAttempts = 0;
            hideLoginRestriction();
        }
        
        return true;
    }

    // نمایش محدودیت ورود
    function showLoginRestriction(serverLockoutTime) {
        const warningDiv = document.getElementById('loginAttemptWarning');
        const messageSpan = warningDiv.querySelector('.attempt-message');
        
        let lockoutTime = serverLockoutTime;
        if (!lockoutTime) {
            const now = Date.now();
            const timeDiff = now - lastAttemptTime;
            const lockoutDuration = 15 * 60 * 1000;
            lockoutTime = Math.ceil((lockoutDuration - timeDiff) / 60000);
        }
        
        messageSpan.textContent = `تلاش‌های ورود شما بیش از حد مجاز بوده است. لطفاً ${lockoutTime} دقیقه دیگر تلاش کنید.`;
        warningDiv.style.display = 'block';
        
        // غیرفعال کردن فرم
        form.querySelector('.btn-login').disabled = true;
        form.querySelectorAll('input').forEach(input => input.disabled = true);
    }

    // پنهان کردن محدودیت ورود
    function hideLoginRestriction() {
        const warningDiv = document.getElementById('loginAttemptWarning');
        warningDiv.style.display = 'none';
        
        // فعال کردن فرم
        form.querySelector('.btn-login').disabled = false;
        form.querySelectorAll('input').forEach(input => input.disabled = false);
    }

    // نمایش پیام
    function showAlert(type, message) {
        const alertDiv = document.getElementById(type === 'success' ? 'loginSuccessAlert' : 'loginErrorAlert');
        const messageSpan = alertDiv.querySelector(type === 'success' ? '.success-message' : '.error-message');
        
        messageSpan.textContent = message;
        alertDiv.style.display = 'block';
        
        // پنهان کردن خودکار پس از 5 ثانیه
        setTimeout(() => {
            alertDiv.style.display = 'none';
        }, 5000);
    }

    // پنهان کردن همه پیام‌ها
    function hideAlerts() {
        document.getElementById('loginErrorAlert').style.display = 'none';
        document.getElementById('loginSuccessAlert').style.display = 'none';
    }

    // نمایش/مخفی کردن رمز عبور
    document.querySelectorAll('.btn-toggle-password').forEach(btn => {
        btn.addEventListener('click', function() {
            const passwordField = this.parentElement.querySelector('input[type="password"], input[type="text"]');
            const icon = this.querySelector('i');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    });

    // اعتبارسنجی real-time
    form.querySelectorAll('input').forEach(field => {
        field.addEventListener('blur', function() {
            validateField(this);
        });
        
        field.addEventListener('input', function() {
            clearFieldError(this);
        });
    });

    // اعتبارسنجی فیلد
    function validateField(field) {
        const value = field.value.trim();
        let error = null;
        
        if (field.required && !value) {
            error = 'این فیلد الزامی است';
        } else if (field.type === 'email' && value && !isValidEmail(value)) {
            error = 'فرمت ایمیل نامعتبر است';
        }
        
        if (error) {
            showFieldError(field, error);
            return false;
        } else {
            clearFieldError(field);
            return true;
        }
    }

    // نمایش خطای فیلد
    function showFieldError(field, message) {
        field.classList.add('is-invalid');
        const feedback = field.closest('.form-group').querySelector('.invalid-feedback');
        if (feedback) {
            feedback.textContent = message;
        }
    }

    // پاک کردن خطای فیلد
    function clearFieldError(field) {
        field.classList.remove('is-invalid');
        const feedback = field.closest('.form-group').querySelector('.invalid-feedback');
        if (feedback) {
            feedback.textContent = '';
        }
    }

    // بررسی فرمت ایمیل
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
});

// نمایش فرم فراموشی رمز
function showForgotPasswordForm() {
    const modal = new bootstrap.Modal(document.getElementById('forgotPasswordModal'));
    modal.show();
}

// ورود با شبکه‌های اجتماعی
function socialLogin(provider) {
    showAlert('info', `ورود با ${provider} در حال توسعه است`);
    // پیاده‌سازی OAuth
}
</script>

<style>
.user-login-widget {
    max-width: 400px;
    margin: 2rem auto;
    font-family: 'IRANSans', -apple-system, BlinkMacSystemFont, sans-serif;
    direction: rtl;
}

.login-container {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.18);
}

.login-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 2.5rem 2rem;
    text-align: center;
    position: relative;
}

.login-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="%23ffffff" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="%23ffffff" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
    opacity: 0.3;
}

.login-logo {
    width: 70px;
    height: 70px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    font-size: 1.75rem;
    position: relative;
    z-index: 1;
    backdrop-filter: blur(10px);
}

.login-title {
    margin: 0 0 0.5rem;
    font-size: 1.75rem;
    font-weight: 700;
    position: relative;
    z-index: 1;
}

.login-subtitle {
    margin: 0;
    opacity: 0.9;
    font-size: 1rem;
    position: relative;
    z-index: 1;
}

.login-form-container {
    padding: 2rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    font-weight: 600;
    margin-bottom: 0.5rem;
    display: block;
    color: #374151;
    font-size: 0.95rem;
}

.required-asterisk {
    color: #dc3545;
    margin-right: 3px;
}

.input-group {
    position: relative;
}

.input-group-text {
    background: #f8fafc;
    border: 2px solid #e5e7eb;
    border-left: none;
    color: #6b7280;
    border-radius: 8px 0 0 8px;
    padding: 0.75rem;
}

.form-control {
    border: 2px solid #e5e7eb;
    border-radius: 0 8px 8px 0;
    padding: 0.75rem 1rem;
    font-size: 1rem;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.btn-social:hover {
    border-color: #d1d5db;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.btn-social.btn-google:hover {
    border-color: #ea4335;
    color: #ea4335;
}

.btn-social.btn-github:hover {
    border-color: #333;
    color: #333;
}

.btn-social.btn-twitter:hover {
    border-color: #1da1f2;
    color: #1da1f2;
}

.login-footer {
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid #e5e7eb;
    text-align: center;
}

.register-link {
    color: #667eea;
    text-decoration: none;
    font-weight: 600;
    transition: color 0.2s;
}

.register-link:hover {
    color: #5a6fd8;
    text-decoration: underline;
}

/* Alert استایل‌ها */
.alert {
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1.5rem;
    border: none;
    font-size: 0.95rem;
}

.alert-danger {
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    color: #dc2626;
}

.alert-success {
    background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
    color: #16a34a;
}

.alert-warning {
    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
    color: #d97706;
}

.alert i {
    margin-left: 0.5rem;
}

/* تم تاریک */
.user-login-widget[data-theme="dark"] {
    color: #e5e7eb;
}

.user-login-widget[data-theme="dark"] .login-container {
    background: #1f2937;
    border-color: #374151;
}

.user-login-widget[data-theme="dark"] .form-label {
    color: #d1d5db;
}

.user-login-widget[data-theme="dark"] .input-group-text {
    background: #374151;
    border-color: #4b5563;
    color: #d1d5db;
}

.user-login-widget[data-theme="dark"] .form-control {
    background: #374151;
    border-color: #4b5563;
    color: #e5e7eb;
}

.user-login-widget[data-theme="dark"] .form-control:focus {
    border-color: #667eea;
    background: #374151;
}

.user-login-widget[data-theme="dark"] .form-control::placeholder {
    color: #9ca3af;
}

.user-login-widget[data-theme="dark"] .btn-toggle-password {
    color: #9ca3af;
}

.user-login-widget[data-theme="dark"] .form-check-label {
    color: #d1d5db;
}

.user-login-widget[data-theme="dark"] .forgot-password-link,
.user-login-widget[data-theme="dark"] .register-link {
    color: #818cf8;
}

.user-login-widget[data-theme="dark"] .social-divider span {
    background: #1f2937;
    color: #9ca3af;
}

.user-login-widget[data-theme="dark"] .btn-social {
    background: #374151;
    border-color: #4b5563;
    color: #d1d5db;
}

.user-login-widget[data-theme="dark"] .login-footer {
    border-color: #374151;
}

/* ریسپانسیو */
@media (max-width: 576px) {
    .user-login-widget {
        margin: 1rem;
        max-width: none;
    }
    
    .login-header {
        padding: 2rem 1.5rem;
    }
    
    .login-title {
        font-size: 1.5rem;
    }
    
    .login-form-container {
        padding: 1.5rem;
    }
    
    .social-login-buttons {
        flex-direction: column;
    }
    
    .btn-social {
        width: 100%;
    }
}

@media (max-width: 400px) {
    .login-header {
        padding: 1.5rem 1rem;
    }
    
    .login-form-container {
        padding: 1rem;
    }
    
    .login-logo {
        width: 60px;
        height: 60px;
        font-size: 1.5rem;
    }
    
    .login-title {
        font-size: 1.25rem;
    }
}

/* انیمیشن‌ها */
@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.login-container {
    animation: slideInDown 0.6s ease-out;
}

.form-group {
    animation: fadeInUp 0.5s ease-out;
    animation-fill-mode: both;
}

.form-group:nth-child(1) { animation-delay: 0.1s; }
.form-group:nth-child(2) { animation-delay: 0.2s; }
.form-group:nth-child(3) { animation-delay: 0.3s; }
.form-group:nth-child(4) { animation-delay: 0.4s; }

/* Focus trap برای accessibility */
.form-control:focus {
    outline: 2px solid #667eea;
    outline-offset: 2px;
}

.btn:focus {
    outline: 2px solid #667eea;
    outline-offset: 2px;
}

/* Pulse effect برای دکمه ورود */
@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(102, 126, 234, 0.7);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(102, 126, 234, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(102, 126, 234, 0);
    }
}

.btn-login:focus {
    animation: pulse 2s infinite;
}

/* Modal استایل‌ها */
.modal-content {
    border-radius: 12px;
    border: none;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
}

.modal-header {
    border-bottom: 1px solid #e5e7eb;
    padding: 1.5rem;
}

.modal-title {
    font-weight: 600;
    color: #1f2937;
}

.modal-body {
    padding: 1.5rem;
}

.modal-footer {
    border-top: 1px solid #e5e7eb;
    padding: 1rem 1.5rem;
}

/* Loading state */
.btn-spinner {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 6px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 3px;
}

::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

/* Print styles */
@media print {
    .user-login-widget {
        box-shadow: none;
        border: 1px solid #ccc;
    }
    
    .login-header {
        background: #f5f5f5 !important;
        color: #333 !important;
    }
    
    .btn-social,
    .social-divider {
        display: none !important;
    }
}

/* High contrast mode */
@media (prefers-contrast: high) {
    .form-control {
        border-width: 3px;
    }
    
    .btn-login {
        border: 3px solid #000;
    }
    
    .login-header {
        background: #000 !important;
        color: #fff !important;
    }
}

/* Reduced motion */
@media (prefers-reduced-motion: reduce) {
    .login-container,
    .form-group,
    .btn-login,
    .btn-social {
        animation: none;
        transition: none;
    }
    
    .btn-login:hover {
        transform: none;
    }
}

/* RTL support improvements */
[dir="rtl"] .input-group-text {
    border-radius: 0 8px 8px 0;
    border-right: none;
    border-left: 2px solid #e5e7eb;
}

[dir="rtl"] .form-control {
    border-radius: 8px 0 0 8px;
}

[dir="rtl"] .btn-toggle-password {
    left: auto;
    right: 12px;
}

[dir="rtl"] .password-field .form-control {
    padding-right: 3rem;
    padding-left: 1rem;
}

/* Accessibility improvements */
.sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
}

/* Focus indicators */
.form-check-input:focus {
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.3);
}

/* Error state improvements */
.form-control.is-invalid {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath d='m5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: left calc(0.375em + 0.1875rem) center;
    background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
    padding-left: calc(1.5em + 0.75rem);
}

[dir="rtl"] .form-control.is-invalid {
    background-position: right calc(0.375em + 0.1875rem) center;
    padding-right: calc(1.5em + 0.75rem);
    padding-left: 1rem;
}
</style>

<?php
// اضافه کردن متا تگ‌های SEO و accessibility
echo '<meta name="description" content="ورود به حساب کاربری - سیستم مدیریت کاربران">';
echo '<meta name="keywords" content="ورود, لاگین, حساب کاربری">';
echo '<meta name="robots" content="noindex, nofollow">';
?>
    background: #ffffff;
}

.password-field .form-control {
    padding-left: 3rem;
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    outline: none;
}

.form-control.is-invalid {
    border-color: #dc3545;
}

.invalid-feedback {
    color: #dc3545;
    font-size: 0.875rem;
    margin-top: 0.25rem;
    display: block;
}

.btn-toggle-password {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #6b7280;
    cursor: pointer;
    padding: 0.25rem;
    border-radius: 4px;
    transition: color 0.2s;
    z-index: 10;
}

.btn-toggle-password:hover {
    color: #374151;
}

.form-check {
    margin-bottom: 1rem;
}

.form-check-input {
    margin-left: 0.5rem;
}

.form-check-label {
    font-size: 0.95rem;
    color: #6b7280;
    cursor: pointer;
}

.btn-login {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    border-radius: 10px;
    padding: 0.875rem 2rem;
    font-size: 1rem;
    font-weight: 600;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.btn-login::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.btn-login:hover:not(:disabled)::before {
    left: 100%;
}

.btn-login:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
}

.btn-login:disabled {
    opacity: 0.7;
    cursor: not-allowed;
    transform: none;
}

.forgot-password-link {
    color: #667eea;
    text-decoration: none;
    font-size: 0.95rem;
    font-weight: 500;
    transition: color 0.2s;
}

.forgot-password-link:hover {
    color: #5a6fd8;
    text-decoration: underline;
}

.social-divider {
    text-align: center;
    margin: 2rem 0 1.5rem;
    position: relative;
    color: #6b7280;
    font-size: 0.95rem;
}

.social-divider::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(to right, transparent, #e5e7eb, transparent);
    z-index: 1;
}

.social-divider span {
    background: white;
    padding: 0 1.5rem;
    position: relative;
    z-index: 2;
}

.social-login-buttons {
    display: flex;
    gap: 0.75rem;
    margin-bottom: 1.5rem;
}

.btn-social {
    flex: 1;
    padding: 0.75rem;
    border-radius: 8px;
    border: 2px solid #e5e7eb;
    background: white;
    color: #374151;
    font-weight: 500;
    font-size: 0.875rem;
    transition: all 0.3s ease;