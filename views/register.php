<?php
/**
 * ویو فرم ثبت‌نام کاربران
 * 
 * @package UserManagement
 * @version 1.0.0
 */

$redirect_url = $redirect_url ?? '/dashboard';
$theme = $theme ?? 'light';
$show_terms = $show_terms ?? true;
$show_social_login = $show_social_login ?? false;
$form_title = $form_title ?? 'ثبت‌نام در سیستم';
$submit_text = $submit_text ?? 'ثبت‌نام';
$show_login_link = $show_login_link ?? true;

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

$requireEmailVerification = getSetting('um_require_email_verification', true);
$allowRegistration = getSetting('um_allow_registration', true);

if (!$allowRegistration) {
    echo '<div class="alert alert-warning">ثبت‌نام در حال حاضر غیرفعال است.</div>';
    return;
}
?>

<div class="user-register-widget" data-theme="<?php echo htmlspecialchars($theme); ?>">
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
            <form id="centralRegisterForm" data-redirect-url="<?php echo htmlspecialchars($redirect_url); ?>">
                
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
                            ></textarea>
                            <?php break; 
                            
                            case 'select': ?>
                            <select 
                                class="form-select" 
                                id="<?php echo $fieldName; ?>"
                                name="<?php echo $fieldName; ?>"
                                <?php echo $isRequired ? 'required' : ''; ?>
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

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-register w-100">
                        <span class="btn-text"><?php echo htmlspecialchars($submit_text); ?></span>
                        <span class="btn-spinner" style="display: none;">
                            <i class="fas fa-spinner fa-spin"></i>
                        </span>
                    </button>
                </div>

                <?php if ($show_social_login): ?>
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
                <div class="register-footer">
                    <p class="text-center">
                        قبلاً عضو شده‌اید؟ 
                        <a href="#" class="login-link" onclick="getViewFromCentral('user-management', 'user').then(html => this.closest('.user-register-widget').outerHTML = html)">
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
<div class="modal fade" id="termsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">قوانین و مقررات</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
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

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const submitBtn = form.querySelector('.btn-register');
        const btnText = submitBtn.querySelector('.btn-text');
        const btnSpinner = submitBtn.querySelector('.btn-spinner');
        
        btnText.style.display = 'none';
        btnSpinner.style.display = 'inline-block';
        submitBtn.disabled = true;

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

        callCentralAPI('user-management', 'register', data)
            .then(response => {
                if (response.success) {
                    showAlert('success', response.message);
                    
                    if (response.data.verification_required) {
                        showAlert('info', 'لطفاً ایمیل خود را بررسی کرده و لینک تایید را کلیک کنید');
                    } else {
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
                showAlert('error', 'خطای داخلی سرور. لطفاً دوباره تلاش کنید');
            })
            .finally(() => {
                btnText.style.display = 'inline-block';
                btnSpinner.style.display = 'none';
                submitBtn.disabled = false;
            });
    });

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

    function validateField(field) {
        const value = field.value.trim();
        let error = null;
        
        if (field.required && !value) {
            error = 'این فیلد الزامی است';
        } else if (field.type === 'email' && value && !isValidEmail(value)) {
            error = 'فرمت ایمیل نامعتبر است';
        } else if (field.name === 'password_confirm') {
            const password = form.querySelector('[name="password"]').value;
            if (value !== password) {
                error = 'تکرار رمز عبور مطابقت ندارد';
            }
        }
        
        if (error) {
            showFieldError(field, error);
            return false;
        } else {
            clearFieldError(field);
            return true;
        }
    }

    function showFieldError(field, message) {
        field.classList.add('is-invalid');
        const feedback = field.closest('.form-group').querySelector('.invalid-feedback');
        if (feedback) {
            feedback.textContent = message;
        }
    }

    function clearFieldError(field) {
        field.classList.remove('is-invalid');
        const feedback = field.closest('.form-group').querySelector('.invalid-feedback');
        if (feedback) {
            feedback.textContent = '';
        }
    }

    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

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

    function showAlert(type, message) {
        const alertClass = type === 'success' ? 'alert-success' : type === 'error' ? 'alert-danger' : 'alert-info';
        const alertHTML = `<div class="alert ${alertClass} alert-dismissible fade show">
            <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation-triangle' : 'info'}-circle"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`;
        
        const container = document.querySelector('.register-form-container');
        container.insertAdjacentHTML('afterbegin', alertHTML);
    }
});
</script>
