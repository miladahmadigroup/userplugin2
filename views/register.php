<?php
/**
 * ویو فرم ثبت‌نام کاربران
 * 
 * @package UserManagement
 * @version 1.0.0
 */

// دریافت پارامترها
$redirect_url = $redirect_url ?? '/dashboard';
$theme = $theme ?? 'light';
$show_terms = $show_terms ?? true;
$show_social_login = $show_social_login ?? false;
$form_title = $form_title ?? 'ثبت‌نام در سیستم';
$submit_text = $submit_text ?? 'ثبت‌نام';
$show_login_link = $show_login_link ?? true;

// دریافت فیلدهای فرم از دیتابیس
global $db;
try {
    $stmt = $db->prepare("
        SELECT * FROM um_form_fields 
        WHERE form_type = 'register' AND is_active = 1 
        ORDER BY field_order ASC
    ");
    $stmt->execute();
    $formFields = $stmt->fetchAll();
} catch (Exception $e) {
    $formFields = [];
}

// تنظیمات افزونه
$requireEmailVerification = getSetting('um_require_email_verification', true);
$allowRegistration = getSetting('um_allow_registration', true);

if (!$allowRegistration) {
    echo '<div class="alert alert-warning">ثبت‌نام در حال حاضر غیرفعال است.</div>';
    return;
}
?>

<div class="central-widget user-register-widget" data-theme="<?php echo htmlspecialchars($theme); ?>">
    <div class="register-container">
        <div class="register-header">
            <div class="register-logo">
                <i class="fas fa-user-plus"></i>
            </div>
            <h2 class="register-title"><?php echo htmlspecialchars($form_title); ?></h2>
            <p class="register-subtitle">
                <?php if ($requireEmailVerification): ?>
                    پس از ثبت‌نام، ایمیل تایید برای شما ارسال خواهد شد
                <?php else: ?>
                    اطلاعات خود را وارد کرده و عضو شوید
                <?php endif; ?>
            </p>
        </div>

        <div class="register-form-container">
            <form id="centralRegisterForm" data-central-widget="register" data-redirect-url="<?php echo htmlspecialchars($redirect_url); ?>">
                
                <?php foreach ($formFields as $field): ?>
                    <?php
                    $fieldName = $field['field_name'];
                    $fieldType = $field['field_type'];
                    $fieldLabel = $field['field_label'];
                    $fieldPlaceholder = $field['field_placeholder'] ?? '';
                    $fieldDescription = $field['field_description'] ?? '';
                    $isRequired = $field['is_required'];
                    $fieldOptions = json_decode($field['field_options'] ?? '{}', true);
                    $validationRules = json_decode($field['validation_rules'] ?? '{}', true);
                    $cssClass = $field['css_class'] ?? '';
                    ?>
                    
                    <div class="form-group field-<?php echo $fieldName; ?> <?php echo $cssClass; ?>">
                        
                        <?php if ($fieldType !== 'checkbox'): ?>
                        <label for="<?php echo $fieldName; ?>" class="form-label">
                            <?php echo htmlspecialchars($fieldLabel); ?>
                            <?php if ($isRequired): ?>
                                <span class="required-asterisk">*</span>
                            <?php endif; ?>
                        </label>
                        <?php endif; ?>
                        
                        <?php if ($fieldDescription): ?>
                        <small class="form-text text-muted"><?php echo htmlspecialchars($fieldDescription); ?></small>
                        <?php endif; ?>
                        
                        <?php switch ($fieldType): 
                            case 'text':
                            case 'email':
                            case 'tel':
                            case 'url':
                            case 'date':
                        ?>
                            <input 
                                type="<?php echo $fieldType; ?>" 
                                class="form-control" 
                                id="<?php echo $fieldName; ?>"
                                name="<?php echo $fieldName; ?>"
                                placeholder="<?php echo htmlspecialchars($fieldPlaceholder); ?>"
                                <?php echo $isRequired ? 'required' : ''; ?>
                                <?php if (isset($validationRules['min_length'])): ?>
                                    minlength="<?php echo $validationRules['min_length']; ?>"
                                <?php endif; ?>
                                <?php if (isset($validationRules['max_length'])): ?>
                                    maxlength="<?php echo $validationRules['max_length']; ?>"
                                <?php endif; ?>
                                <?php if (isset($validationRules['pattern'])): ?>
                                    pattern="<?php echo htmlspecialchars($validationRules['pattern']); ?>"
                                <?php endif; ?>
                                data-validation='<?php echo json_encode($validationRules, JSON_UNESCAPED_UNICODE); ?>'
                            >
                            <?php break; 
                            
                            case 'password': ?>
                            <div class="password-field-wrapper">
                                <input 
                                    type="password" 
                                    class="form-control" 
                                    id="<?php echo $fieldName; ?>"
                                    name="<?php echo $fieldName; ?>"
                                    placeholder="<?php echo htmlspecialchars($fieldPlaceholder); ?>"
                                    <?php echo $isRequired ? 'required' : ''; ?>
                                    <?php if (isset($validationRules['min_length'])): ?>
                                        minlength="<?php echo $validationRules['min_length']; ?>"
                                    <?php endif; ?>
                                    data-validation='<?php echo json_encode($validationRules, JSON_UNESCAPED_UNICODE); ?>'
                                >
                                <button type="button" class="btn-toggle-password" tabindex="-1">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php if ($fieldName === 'password'): ?>
                                <div class="password-strength-meter">
                                    <div class="strength-bar"></div>
                                    <div class="strength-text"></div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php break; 
                            
                            case 'textarea': ?>
                            <textarea 
                                class="form-control" 
                                id="<?php echo $fieldName; ?>"
                                name="<?php echo $fieldName; ?>"
                                placeholder="<?php echo htmlspecialchars($fieldPlaceholder); ?>"
                                rows="3"
                                <?php echo $isRequired ? 'required' : ''; ?>
                                <?php if (isset($validationRules['max_length'])): ?>
                                    maxlength="<?php echo $validationRules['max_length']; ?>"
                                <?php endif; ?>
                                data-validation='<?php echo json_encode($validationRules, JSON_UNESCAPED_UNICODE); ?>'
                            ></textarea>
                            <?php break; 
                            
                            case 'select': ?>
                            <select 
                                class="form-select" 
                                id="<?php echo $fieldName; ?>"
                                name="<?php echo $fieldName; ?>"
                                <?php echo $isRequired ? 'required' : ''; ?>
                                data-validation='<?php echo json_encode($validationRules, JSON_UNESCAPED_UNICODE); ?>'
                            >
                                <option value="">انتخاب کنید...</option>
                                <?php if ($fieldOptions): ?>
                                    <?php foreach ($fieldOptions as $value => $label): ?>
                                        <option value="<?php echo htmlspecialchars($value); ?>">
                                            <?php echo htmlspecialchars($label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <?php break; 
                            
                            case 'checkbox': ?>
                            <div class="form-check">
                                <input 
                                    type="checkbox" 
                                    class="form-check-input" 
                                    id="<?php echo $fieldName; ?>"
                                    name="<?php echo $fieldName; ?>"
                                    value="1"
                                    <?php echo $isRequired ? 'required' : ''; ?>
                                    data-validation='<?php echo json_encode($validationRules, JSON_UNESCAPED_UNICODE); ?>'
                                >
                                <label for="<?php echo $fieldName; ?>" class="form-check-label">
                                    <?php echo htmlspecialchars($fieldLabel); ?>
                                    <?php if ($isRequired): ?>
                                        <span class="required-asterisk">*</span>
                                    <?php endif; ?>
                                    <?php if ($fieldName === 'terms' && $show_terms): ?>
                                        <a href="#" class="terms-link" data-bs-toggle="modal" data-bs-target="#termsModal">
                                            قوانین و مقررات
                                        </a>
                                        را می‌پذیرم
                                    <?php endif; ?>
                                </label>
                            </div>
                            <?php break; 
                            
                            case 'radio': ?>
                            <?php if ($fieldOptions): ?>
                                <?php foreach ($fieldOptions as $value => $label): ?>
                                <div class="form-check">
                                    <input 
                                        type="radio" 
                                        class="form-check-input" 
                                        id="<?php echo $fieldName . '_' . $value; ?>"
                                        name="<?php echo $fieldName; ?>"
                                        value="<?php echo htmlspecialchars($value); ?>"
                                        <?php echo $isRequired ? 'required' : ''; ?>
                                    >
                                    <label for="<?php echo $fieldName . '_' . $value; ?>" class="form-check-label">
                                        <?php echo htmlspecialchars($label); ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <?php break; 
                        endswitch; ?>
                        
                        <div class="invalid-feedback"></div>
                    </div>
                <?php endforeach; ?>

                <!-- دکمه ثبت‌نام -->
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-register w-100">
                        <span class="btn-text"><?php echo htmlspecialchars($submit_text); ?></span>
                        <span class="btn-spinner" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i>
                        </span>
                    </button>
                </div>

                <?php if ($show_social_login): ?>
                <!-- ورود با شبکه‌های اجتماعی -->
                <div class="social-divider">
                    <span>یا ثبت‌نام با</span>
                </div>
                
                <div class="social-login-buttons">
                    <button type="button" class="btn btn-social btn-google">
                        <i class="fab fa-google"></i>
                        Google
                    </button>
                    <button type="button" class="btn btn-social btn-github">
                        <i class="fab fa-github"></i>
                        GitHub
                    </button>
                </div>
                <?php endif; ?>

                <?php if ($show_login_link): ?>
                <!-- لینک ورود -->
                <div class="register-footer">
                    <p class="text-center">
                        قبلاً عضو شده‌اید؟ 
                        <a href="#" class="login-link" onclick="getViewFromCentral('user-management', 'login').then(html => this.closest('.central-widget').outerHTML = html)">
                            وارد شوید
                        </a>
                    </p>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<?php if ($show_terms): ?>
<!-- مودال قوانین و مقررات -->
<div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="termsModalLabel">قوانین و مقررات</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="terms-content">
                    <h6>شرایط استفاده</h6>
                    <p>با استفاده از این سایت، شما موافقت می‌کنید که...</p>
                    
                    <h6>حریم خصوصی</h6>
                    <p>اطلاعات شما محفوظ خواهد بود و تنها برای اهداف مشخص شده استفاده می‌شود...</p>
                    
                    <h6>مسئولیت‌ها</h6>
                    <p>کاربران موظف هستند...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">بستن</button>
                <button type="button" class="btn btn-primary" onclick="document.getElementById('terms').checked = true;" data-bs-dismiss="modal">
                    موافقم
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('centralRegisterForm');
    if (!form) return;

    // اعتبارسنجی فیلدها
    const validators = {
        email: (value) => {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(value) ? null : 'فرمت ایمیل نامعتبر است';
        },
        
        password: (value, rules) => {
            if (rules.min_length && value.length < rules.min_length) {
                return `رمز عبور باید حداقل ${rules.min_length} کاراکتر باشد`;
            }
            if (rules.strength === 'medium' && !isPasswordMedium(value)) {
                return 'رمز عبور باید شامل حروف و اعداد باشد';
            }
            return null;
        },
        
        password_confirm: (value) => {
            const password = form.querySelector('[name="password"]').value;
            return value === password ? null : 'تکرار رمز عبور مطابقت ندارد';
        },
        
        phone: (value, rules) => {
            if (rules.pattern && value) {
                const regex = new RegExp(rules.pattern);
                return regex.test(value) ? null : 'فرمت شماره تلفن نامعتبر است';
            }
            return null;
        }
    };

    // رویداد ثبت‌نام
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // نمایش loading
        const submitBtn = form.querySelector('.btn-register');
        const btnText = submitBtn.querySelector('.btn-text');
        const btnSpinner = submitBtn.querySelector('.btn-spinner');
        
        btnText.style.display = 'none';
        btnSpinner.style.display = 'inline-block';
        submitBtn.disabled = true;

        // جمع‌آوری داده‌ها
        const formData = new FormData(form);
        const data = {};
        const customFields = {};
        
        for (let [key, value] of formData.entries()) {
            if (['name', 'email', 'password', 'phone'].includes(key)) {
                data[key] = value;
            } else {
                customFields[key] = value;
            }
        }
        
        if (Object.keys(customFields).length > 0) {
            data.custom_fields = customFields;
        }

        // ارسال درخواست
        callCentralAPI('user-management', 'register', data)
            .then(response => {
                if (response.success) {
                    showAlert('success', response.message);
                    
                    if (response.data.verification_required) {
                        showAlert('info', 'لطفاً ایمیل خود را بررسی کرده و لینک تایید را کلیک کنید', 10000);
                    } else {
                        // انتقال به صفحه مقصد
                        const redirectUrl = form.dataset.redirectUrl || '/dashboard';
                        setTimeout(() => {
                            window.location.href = redirectUrl;
                        }, 2000);
                    }
                } else {
                    showAlert('error', response.message);
                }
            })
            .catch(error => {
                console.error('Registration error:', error);
                showAlert('error', 'خطای داخلی سرور. لطفاً دوباره تلاش کنید');
            })
            .finally(() => {
                // بازگرداندن دکمه به حالت عادی
                btnText.style.display = 'inline-block';
                btnSpinner.style.display = 'none';
                submitBtn.disabled = false;
            });
    });

    // اعتبارسنجی real-time
    form.querySelectorAll('input, select, textarea').forEach(field => {
        field.addEventListener('blur', function() {
            validateField(this);
        });
        
        field.addEventListener('input', function() {
            if (this.type === 'password' && this.name === 'password') {
                updatePasswordStrength(this.value);
            }
            clearFieldError(this);
        });
    });

    // تابع اعتبارسنجی فیلد
    function validateField(field) {
        const value = field.value.trim();
        const rules = JSON.parse(field.dataset.validation || '{}');
        const validator = validators[field.name];
        
        let error = null;
        
        if (field.required && !value) {
            error = 'این فیلد الزامی است';
        } else if (validator && value) {
            error = validator(value, rules);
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

    // بررسی قدرت رمز عبور
    function isPasswordMedium(password) {
        const hasLetter = /[a-zA-Z]/.test(password);
        const hasNumber = /\d/.test(password);
        return hasLetter && hasNumber;
    }

    // بروزرسانی نشانگر قدرت رمز
    function updatePasswordStrength(password) {
        const strengthMeter = form.querySelector('.password-strength-meter');
        if (!strengthMeter) return;
        
        const strengthBar = strengthMeter.querySelector('.strength-bar');
        const strengthText = strengthMeter.querySelector('.strength-text');
        
        let strength = 0;
        let text = '';
        
        if (password.length >= 8) strength++;
        if (/[a-z]/.test(password)) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/\d/.test(password)) strength++;
        if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) strength++;
        
        switch (strength) {
            case 0:
            case 1:
                strengthBar.style.width = '20%';
                strengthBar.style.backgroundColor = '#dc3545';
                text = 'ضعیف';
                break;
            case 2:
            case 3:
                strengthBar.style.width = '60%';
                strengthBar.style.backgroundColor = '#ffc107';
                text = 'متوسط';
                break;
            case 4:
            case 5:
                strengthBar.style.width = '100%';
                strengthBar.style.backgroundColor = '#28a745';
                text = 'قوی';
                break;
        }
        
        strengthText.textContent = text;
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
});
</script>

<style>
.user-register-widget {
    max-width: 500px;
    margin: 0 auto;
    font-family: 'IRANSans', -apple-system, BlinkMacSystemFont, sans-serif;
    direction: rtl;
}

.register-container {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.register-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 2rem;
    text-align: center;
}

.register-logo {
    width: 60px;
    height: 60px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    font-size: 1.5rem;
}

.register-title {
    margin: 0 0 0.5rem;
    font-size: 1.5rem;
    font-weight: 600;
}

.register-subtitle {
    margin: 0;
    opacity: 0.9;
    font-size: 0.95rem;
}

.register-form-container {
    padding: 2rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    font-weight: 500;
    margin-bottom: 0.5rem;
    display: block;
    color: #374151;
}

.required-asterisk {
    color: #dc3545;
    margin-right: 3px;
}

.form-control, .form-select {
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    padding: 0.75rem 1rem;
    font-size: 1rem;
    transition: all 0.3s ease;
    width: 100%;
}

.form-control:focus, .form-select:focus {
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

.password-field-wrapper {
    position: relative;
}

.btn-toggle-password {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #6b7280;
    cursor: pointer;
    padding: 0.25rem;
    border-radius: 4px;
    transition: color 0.2s;
}

.btn-toggle-password:hover {
    color: #374151;
}

.password-strength-meter {
    margin-top: 0.5rem;
}

.strength-bar {
    height: 4px;
    background-color: #e5e7eb;
    border-radius: 2px;
    transition: all 0.3s ease;
    width: 0%;
}

.strength-text {
    font-size: 0.875rem;
    margin-top: 0.25rem;
    color: #6b7280;
}

.form-check {
    margin-bottom: 0.5rem;
}

.form-check-input {
    margin-left: 0.5rem;
}

.terms-link {
    color: #667eea;
    text-decoration: none;
}

.terms-link:hover {
    text-decoration: underline;
}

.btn-register {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    border-radius: 8px;
    padding: 0.875rem 2rem;
    font-size: 1rem;
    font-weight: 600;
    transition: all 0.3s ease;
    position: relative;
}

.btn-register:hover:not(:disabled) {
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.btn-register:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}

.social-divider {
    text-align: center;
    margin: 1.5rem 0;
    position: relative;
    color: #6b7280;
}

.social-divider::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 1px;
    background: #e5e7eb;
    z-index: 1;
}

.social-divider span {
    background: white;
    padding: 0 1rem;
    position: relative;
    z-index: 2;
}

.social-login-buttons {
    display: flex;
    gap: 1rem;
}

.btn-social {
    flex: 1;
    padding: 0.75rem;
    border-radius: 8px;
    border: 2px solid #e5e7eb;
    background: white;
    color: #374151;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-social:hover {
    border-color: #d1d5db;
    transform: translateY(-1px);
}

.btn-social i {
    margin-left: 0.5rem;
}

.register-footer {
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid #e5e7eb;
}

.login-link {
    color: #667eea;
    text-decoration: none;
    font-weight: 500;
}

.login-link:hover {
    text-decoration: underline;
}

/* تم تاریک */
.user-register-widget[data-theme="dark"] {
    color: #e5e7eb;
}

.user-register-widget[data-theme="dark"] .register-container {
    background: #1f2937;
}

.user-register-widget[data-theme="dark"] .form-control,
.user-register-widget[data-theme="dark"] .form-select {
    background: #374151;
    border-color: #4b5563;
    color: #e5e7eb;
}

.user-register-widget[data-theme="dark"] .form-control:focus,
.user-register-widget[data-theme="dark"] .form-select:focus {
    border-color: #667eea;
    background: #374151;
}

.user-register-widget[data-theme="dark"] .social-divider span {
    background: #1f2937;
}

.user-register-widget[data-theme="dark"] .btn-social {
    background: #374151;
    border-color: #4b5563;
    color: #e5e7eb;
}

/* ریسپانسیو */
@media (max-width: 576px) {
    .user-register-widget {
        margin: 1rem;
    }
    
    .register-header {
        padding: 1.5rem;
    }
    
    .register-form-container {
        padding: 1.5rem;
    }
    
    .social-login-buttons {
        flex-direction: column;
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

.register-container {
    animation: slideInUp 0.5s ease-out;
}

.form-group {
    animation: slideInUp 0.5s ease-out;
    animation-fill-mode: both;
}

.form-group:nth-child(1) { animation-delay: 0.1s; }
.form-group:nth-child(2) { animation-delay: 0.2s; }
.form-group:nth-child(3) { animation-delay: 0.3s; }
.form-group:nth-child(4) { animation-delay: 0.4s; }
.form-group:nth-child(5) { animation-delay: 0.5s; }
</style>