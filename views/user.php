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

<div class="user-login-widget" data-theme="<?php echo htmlspecialchars($theme); ?>">
    <div class="login-container">
        <div class="login-header">
            <div class="login-logo">
                <i class="fas fa-sign-in-alt"></i>
            </div>
            <h2 class="login-title"><?php echo htmlspecialchars($form_title); ?></h2>
            <p class="login-subtitle">به حساب کاربری خود وارد شوید</p>
        </div>

        <div class="login-form-container">
            <div id="loginErrorAlert" class="alert alert-danger" style="display: none;">
                <i class="fas fa-exclamation-triangle"></i>
                <span class="error-message"></span>
            </div>

            <div id="loginSuccessAlert" class="alert alert-success" style="display: none;">
                <i class="fas fa-check-circle"></i>
                <span class="success-message"></span>
            </div>

            <form id="centralLoginForm" data-redirect-url="<?php echo htmlspecialchars($redirect_url); ?>">
                
                <?php foreach ($formFields as $field): ?>
                    <?php
                    $fieldName = $field['field_name'];
                    $fieldType = $field['field_type'];
                    $fieldLabel = $field['field_label'];
                    $fieldPlaceholder = $field['field_placeholder'] ?? '';
                    $isRequired = $field['is_required'];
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
                <div class="form-group text-center">
                    <a href="#" class="forgot-password-link" onclick="showForgotPasswordForm()">
                        رمز عبور خود را فراموش کرده‌اید؟
                    </a>
                </div>
                <?php endif; ?>

                <?php if ($show_social_login): ?>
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
                </div>
                <?php endif; ?>

                <?php if ($show_register_link && $allowRegistration): ?>
                <div class="login-footer">
                    <p class="text-center">
                        حساب کاربری ندارید؟ 
                        <a href="#" class="register-link" onclick="getViewFromCentral('user-management', 'register').then(html => this.closest('.user-login-widget').outerHTML = html)">
                            ثبت‌نام کنید
                        </a>
                    </p>
                </div>
                <?php endif; ?>
            </form>
        </div>

        <div id="loginAttemptWarning" class="alert alert-warning" style="display: none;">
            <i class="fas fa-exclamation-triangle"></i>
            <span class="attempt-message"></span>
        </div>
    </div>
</div>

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
    
    checkLoginRestriction();
    
    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!checkLoginRestriction()) return;
        
        const submitBtn = form.querySelector('.btn-login');
        const btnText = submitBtn.querySelector('.btn-text');
        const btnSpinner = submitBtn.querySelector('.btn-spinner');
        
        btnText.style.display = 'none';
        btnSpinner.style.display = 'inline-block';
        submitBtn.disabled = true;

        hideAlerts();

        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());

        callCentralAPI('user-management', 'login', data)
            .then(response => {
                if (response.success) {
                    localStorage.removeItem('login_attempts');
                    localStorage.removeItem('last_attempt_time');
                    
                    if (response.data.token) {
                        localStorage.setItem('central_auth_token', response.data.token);
                        localStorage.setItem('central_user_data', JSON.stringify(response.data.user));
                    }
                    
                    showAlert('success', response.message);
                    
                    const redirectUrl = form.dataset.redirectUrl || '/dashboard';
                    setTimeout(() => {
                        window.location.href = redirectUrl;
                    }, 1500);
                } else {
                    handleLoginError(response);
                }
            })
            .catch(error => {
                handleLoginError({
                    message: 'خطای داخلی سرور. لطفاً دوباره تلاش کنید',
                    code: 'INTERNAL_ERROR'
                });
            })
            .finally(() => {
                btnText.style.display = 'inline-block';
                btnSpinner.style.display = 'none';
                submitBtn.disabled = false;
            });
    });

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

    function handleLoginError(response) {
        if (response.code === 'INVALID_CREDENTIALS') {
            loginAttempts++;
            lastAttemptTime = Date.now();
            localStorage.setItem('login_attempts', loginAttempts.toString());
            localStorage.setItem('last_attempt_time', lastAttemptTime.toString());
            
            if (loginAttempts >= maxAttempts) {
                showLoginRestriction();
            } else {
                const remainingAttempts = maxAttempts - loginAttempts;
                showAlert('error', response.message + ' (' + remainingAttempts + ' تلاش باقی‌مانده)');
            }
        } else {
            showAlert('error', response.message);
        }
    }

    function checkLoginRestriction() {
        const now = Date.now();
        const timeDiff = now - lastAttemptTime;
        const lockoutDuration = 15 * 60 * 1000;
        
        if (loginAttempts >= maxAttempts && timeDiff < lockoutDuration) {
            showLoginRestriction();
            return false;
        } else if (timeDiff >= lockoutDuration) {
            localStorage.removeItem('login_attempts');
            localStorage.removeItem('last_attempt_time');
            loginAttempts = 0;
            hideLoginRestriction();
        }
        
        return true;
    }

    function showLoginRestriction() {
        const warningDiv = document.getElementById('loginAttemptWarning');
        const messageSpan = warningDiv.querySelector('.attempt-message');
        
        const now = Date.now();
        const timeDiff = now - lastAttemptTime;
        const lockoutDuration = 15 * 60 * 1000;
        const lockoutTime = Math.ceil((lockoutDuration - timeDiff) / 60000);
        
        messageSpan.textContent = 'تلاش‌های ورود شما بیش از حد مجاز بوده است. لطفاً ' + lockoutTime + ' دقیقه دیگر تلاش کنید.';
        warningDiv.style.display = 'block';
        
        form.querySelector('.btn-login').disabled = true;
        form.querySelectorAll('input').forEach(input => input.disabled = true);
    }

    function hideLoginRestriction() {
        const warningDiv = document.getElementById('loginAttemptWarning');
        warningDiv.style.display = 'none';
        
        form.querySelector('.btn-login').disabled = false;
        form.querySelectorAll('input').forEach(input => input.disabled = false);
    }

    function showAlert(type, message) {
        const alertDiv = document.getElementById(type === 'success' ? 'loginSuccessAlert' : 'loginErrorAlert');
        const messageSpan = alertDiv.querySelector(type === 'success' ? '.success-message' : '.error-message');
        
        messageSpan.textContent = message;
        alertDiv.style.display = 'block';
        
        setTimeout(() => {
            alertDiv.style.display = 'none';
        }, 5000);
    }

    function hideAlerts() {
        document.getElementById('loginErrorAlert').style.display = 'none';
        document.getElementById('loginSuccessAlert').style.display = 'none';
    }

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
});

function showForgotPasswordForm() {
    const modal = new bootstrap.Modal(document.getElementById('forgotPasswordModal'));
    modal.show();
}

function socialLogin(provider) {
    console.log('ورود با ' + provider);
}
</script>
