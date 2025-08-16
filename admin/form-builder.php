                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#fieldModal">
                                <i class="fas fa-plus"></i>
                                افزودن اولین فیلد
                            </button>
                        </div>
                    <?php else: ?>
                        <div id="fieldsList" class="fields-container">
                            <?php foreach ($formFields as $field): ?>
                                <div class="field-item" data-field-id="<?php echo $field['id']; ?>">
                                    <div class="field-handle">
                                        <i class="fas fa-grip-vertical"></i>
                                    </div>
                                    
                                    <div class="field-info">
                                        <div class="field-header">
                                            <div class="field-name">
                                                <span class="field-label"><?php echo htmlspecialchars($field['field_label']); ?></span>
                                                <span class="field-type-badge"><?php echo $this->getFieldTypeLabel($field['field_type']); ?></span>
                                                <?php if ($field['is_required']): ?>
                                                    <span class="badge bg-danger">الزامی</span>
                                                <?php endif; ?>
                                                <?php if (!$field['is_active']): ?>
                                                    <span class="badge bg-secondary">غیرفعال</span>
                                                <?php endif; ?>
                                                <?php if ($field['is_system']): ?>
                                                    <span class="badge bg-info">سیستمی</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="field-actions">
                                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="editField(<?php echo $field['id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-success" onclick="toggleField(<?php echo $field['id']; ?>, <?php echo $field['is_active'] ? 'false' : 'true'; ?>)">
                                                    <i class="fas fa-<?php echo $field['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                                </button>
                                                <?php if (!$field['is_system']): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteField(<?php echo $field['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="field-details">
                                            <div class="detail-item">
                                                <strong>نام فیلد:</strong> <?php echo htmlspecialchars($field['field_name']); ?>
                                            </div>
                                            <?php if ($field['field_placeholder']): ?>
                                                <div class="detail-item">
                                                    <strong>Placeholder:</strong> <?php echo htmlspecialchars($field['field_placeholder']); ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($field['field_description']): ?>
                                                <div class="detail-item">
                                                    <strong>توضیحات:</strong> <?php echo htmlspecialchars($field['field_description']); ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="detail-item">
                                                <strong>ترتیب:</strong> <?php echo $field['field_order']; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- پیش‌نمایش فرم -->
        <div class="col-lg-4">
            <div class="preview-card">
                <div class="card-header">
                    <h5>
                        <i class="fas fa-eye"></i>
                        پیش‌نمایش فرم
                    </h5>
                </div>
                <div class="card-body">
                    <div id="formPreview" class="form-preview">
                        <!-- پیش‌نمایش فرم -->
                    </div>
                </div>
                <div class="card-footer">
                    <small class="text-muted">
                        <i class="fas fa-info-circle"></i>
                        این پیش‌نمایش نحوه نمایش فرم در اپ‌های کلاینت را نشان می‌دهد
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- مودال افزودن/ویرایش فیلد -->
<div class="modal fade" id="fieldModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="fieldModalTitle">افزودن فیلد جدید</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="fieldForm" method="POST">
                <input type="hidden" name="action" value="save_field">
                <input type="hidden" name="field_id" id="fieldId">
                <input type="hidden" name="form_type" id="fieldFormType" value="<?php echo $formType; ?>">
                
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fieldName" class="form-label">نام فیلد <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="fieldName" name="field_name" required>
                                <small class="form-text text-muted">نام یکتا برای فیلد (فقط حروف انگلیسی و underscore)</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fieldType" class="form-label">نوع فیلد <span class="text-danger">*</span></label>
                                <select class="form-select" id="fieldType" name="field_type" required>
                                    <option value="">انتخاب کنید...</option>
                                    <option value="text">متن</option>
                                    <option value="email">ایمیل</option>
                                    <option value="password">رمز عبور</option>
                                    <option value="tel">شماره تلفن</option>
                                    <option value="url">آدرس وب</option>
                                    <option value="date">تاریخ</option>
                                    <option value="number">عدد</option>
                                    <option value="textarea">متن چندخطی</option>
                                    <option value="select">لیست کشویی</option>
                                    <option value="radio">دکمه رادیویی</option>
                                    <option value="checkbox">چک‌باکس</option>
                                    <option value="file">فایل</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fieldLabel" class="form-label">برچسب فیلد <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="fieldLabel" name="field_label" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fieldPlaceholder" class="form-label">Placeholder</label>
                                <input type="text" class="form-control" id="fieldPlaceholder" name="field_placeholder">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="fieldDescription" class="form-label">توضیحات</label>
                        <textarea class="form-control" id="fieldDescription" name="field_description" rows="2"></textarea>
                    </div>
                    
                    <div id="fieldOptionsContainer" class="form-group" style="display: none;">
                        <label for="fieldOptions" class="form-label">گزینه‌ها</label>
                        <textarea class="form-control" id="fieldOptions" name="field_options" rows="3" placeholder='{"value1": "برچسب 1", "value2": "برچسب 2"}'></textarea>
                        <small class="form-text text-muted">گزینه‌ها را به فرمت JSON وارد کنید</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="defaultValue" class="form-label">مقدار پیش‌فرض</label>
                                <input type="text" class="form-control" id="defaultValue" name="default_value">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fieldOrder" class="form-label">ترتیب</label>
                                <input type="number" class="form-control" id="fieldOrder" name="field_order" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="cssClass" class="form-label">کلاس CSS</label>
                        <input type="text" class="form-control" id="cssClass" name="css_class" placeholder="custom-class another-class">
                    </div>
                    
                    <div class="form-group">
                        <label for="validationRules" class="form-label">قوانین اعتبارسنجی</label>
                        <textarea class="form-control" id="validationRules" name="validation_rules" rows="3" placeholder='{"min_length": 2, "max_length": 100}'></textarea>
                        <small class="form-text text-muted">قوانین را به فرمت JSON وارد کنید</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="isRequired" name="is_required">
                                <label class="form-check-label" for="isRequired">
                                    فیلد الزامی
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="isActive" name="is_active" checked>
                                <label class="form-check-label" for="isActive">
                                    فعال
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        ذخیره فیلد
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- مودال پیش‌نمایش فرم -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">پیش‌نمایش فرم</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="fullFormPreview"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    initializeSortable();
    updateFormPreview();
    setupEventListeners();
    
    function initializeSortable() {
        const fieldsList = document.getElementById('fieldsList');
        if (fieldsList) {
            new Sortable(fieldsList, {
                handle: '.field-handle',
                animation: 150,
                ghostClass: 'sortable-ghost',
                chosenClass: 'sortable-chosen',
                dragClass: 'sortable-drag',
                onEnd: function(evt) {
                    updateFieldOrder();
                }
            });
        }
    }
    
    function setupEventListeners() {
        // تغییر نوع فرم
        document.querySelectorAll('input[name="formType"]').forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.checked) {
                    window.location.href = '?form=' + this.value;
                }
            });
        });
        
        // تغییر نوع فیلد
        document.getElementById('fieldType').addEventListener('change', function() {
            toggleFieldOptions(this.value);
        });
        
        // اعتبارسنجی نام فیلد
        document.getElementById('fieldName').addEventListener('input', function() {
            this.value = this.value.toLowerCase().replace(/[^a-z0-9_]/g, '');
        });
    }
    
    function toggleFieldOptions(fieldType) {
        const optionsContainer = document.getElementById('fieldOptionsContainer');
        const showOptions = ['select', 'radio', 'checkbox'].includes(fieldType);
        optionsContainer.style.display = showOptions ? 'block' : 'none';
    }
    
    function updateFieldOrder() {
        const fieldItems = document.querySelectorAll('.field-item');
        const orders = {};
        
        fieldItems.forEach((item, index) => {
            const fieldId = item.dataset.fieldId;
            orders[fieldId] = index + 1;
        });
        
        // نمایش دکمه ذخیره
        const saveButton = document.querySelector('.btn-success');
        saveButton.classList.add('btn-warning');
        saveButton.innerHTML = '<i class="fas fa-exclamation-triangle"></i> ذخیره ترتیب';
    }
    
    function updateFormPreview() {
        const formType = '<?php echo $formType; ?>';
        const fields = <?php echo json_encode($formFields); ?>;
        
        let html = '<form class="preview-form">';
        
        fields.forEach(field => {
            if (!field.is_active) return;
            
            html += '<div class="mb-3">';
            
            if (field.field_type !== 'checkbox') {
                html += `<label class="form-label">${field.field_label}`;
                if (field.is_required) {
                    html += ' <span class="text-danger">*</span>';
                }
                html += '</label>';
            }
            
            switch (field.field_type) {
                case 'text':
                case 'email':
                case 'tel':
                case 'url':
                case 'date':
                case 'number':
                    html += `<input type="${field.field_type}" class="form-control" placeholder="${field.field_placeholder || ''}" ${field.is_required ? 'required' : ''}>`;
                    break;
                    
                case 'password':
                    html += `<input type="password" class="form-control" placeholder="${field.field_placeholder || ''}" ${field.is_required ? 'required' : ''}>`;
                    break;
                    
                case 'textarea':
                    html += `<textarea class="form-control" rows="3" placeholder="${field.field_placeholder || ''}" ${field.is_required ? 'required' : ''}></textarea>`;
                    break;
                    
                case 'select':
                    html += '<select class="form-select">';
                    html += '<option value="">انتخاب کنید...</option>';
                    if (field.field_options) {
                        try {
                            const options = JSON.parse(field.field_options);
                            Object.entries(options).forEach(([value, label]) => {
                                html += `<option value="${value}">${label}</option>`;
                            });
                        } catch (e) {}
                    }
                    html += '</select>';
                    break;
                    
                case 'checkbox':
                    html += '<div class="form-check">';
                    html += `<input type="checkbox" class="form-check-input" ${field.is_required ? 'required' : ''}>`;
                    html += `<label class="form-check-label">${field.field_label}`;
                    if (field.is_required) {
                        html += ' <span class="text-danger">*</span>';
                    }
                    html += '</label></div>';
                    break;
                    
                case 'radio':
                    if (field.field_options) {
                        try {
                            const options = JSON.parse(field.field_options);
                            Object.entries(options).forEach(([value, label]) => {
                                html += '<div class="form-check">';
                                html += `<input type="radio" class="form-check-input" name="${field.field_name}" value="${value}" ${field.is_required ? 'required' : ''}>`;
                                html += `<label class="form-check-label">${label}</label>`;
                                html += '</div>';
                            });
                        } catch (e) {}
                    }
                    break;
                    
                case 'file':
                    html += `<input type="file" class="form-control" ${field.is_required ? 'required' : ''}>`;
                    break;
            }
            
            if (field.field_description) {
                html += `<small class="form-text text-muted">${field.field_description}</small>`;
            }
            
            html += '</div>';
        });
        
        html += '<button type="button" class="btn btn-primary">ارسال</button>';
        html += '</form>';
        
        document.getElementById('formPreview').innerHTML = html;
    }
    
    // توابع عمومی
    window.editField = function(fieldId) {
        const field = <?php echo json_encode($formFields); ?>.find(f => f.id == fieldId);
        if (!field) return;
        
        // پر کردن فرم
        document.getElementById('fieldId').value = field.id;
        document.getElementById('fieldName').value = field.field_name;
        document.getElementById('fieldType').value = field.field_type;
        document.getElementById('fieldLabel').value = field.field_label;
        document.getElementById('fieldPlaceholder').value = field.field_placeholder || '';
        document.getElementById('fieldDescription').value = field.field_description || '';
        document.getElementById('fieldOptions').value = field.field_options || '';
        document.getElementById('defaultValue').value = field.default_value || '';
        document.getElementById('fieldOrder').value = field.field_order;
        document.getElementById('cssClass').value = field.css_class || '';
        document.getElementById('validationRules').value = field.validation_rules || '{}';
        document.getElementById('isRequired').checked = field.is_required == 1;
        document.getElementById('isActive').checked = field.is_active == 1;
        
        // تغییر عنوان مودال
        document.getElementById('fieldModalTitle').textContent = 'ویرایش فیلد';
        
        // نمایش گزینه‌ها در صورت نیاز
        toggleFieldOptions(field.field_type);
        
        // نمایش مودال
        const modal = new bootstrap.Modal(document.getElementById('fieldModal'));
        modal.show();
    };
    
    window.deleteField = function(fieldId) {
        if (confirm('آیا مطمئن هستید که می‌خواهید این فیلد را حذف کنید؟')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_field">
                <input type="hidden" name="field_id" value="${fieldId}">
                <input type="hidden" name="form_type" value="<?php echo $formType; ?>">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    };
    
    window.toggleField = function(fieldId, isActive) {
        // پیاده‌سازی تغییر وضعیت فیلد
        console.log('Toggle field', fieldId, 'to', isActive);
    };
    
    window.saveFieldOrder = function() {
        const fieldItems = document.querySelectorAll('.field-item');
        const orders = {};
        
        fieldItems.forEach((item, index) => {
            const fieldId = item.dataset.fieldId;
            orders[fieldId] = index + 1;
        });
        
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="update_order">
            <input type="hidden" name="field_orders" value='${JSON.stringify(orders)}'>
            <input type="hidden" name="form_type" value="<?php echo $formType; ?>">
        `;
        document.body.appendChild(form);
        form.submit();
    };
    
    window.previewForm = function() {
        document.getElementById('fullFormPreview').innerHTML = document.getElementById('formPreview').innerHTML;
        const modal = new bootstrap.Modal(document.getElementById('previewModal'));
        modal.show();
    };
    
    // ریست کردن فرم هنگام بستن مودال
    document.getElementById('fieldModal').addEventListener('hidden.bs.modal', function() {
        document.getElementById('fieldForm').reset();
        document.getElementById('fieldId').value = '';
        document.getElementById('fieldModalTitle').textContent = 'افزودن فیلد جدید';
        document.getElementById('fieldOptionsContainer').style.display = 'none';
    });
});

// تابع کمکی برای دریافت نام نوع فیلد
function getFieldTypeLabel(type) {
    const labels = {
        'text': 'متن',
        'email': 'ایمیل',
        'password': 'رمز عبور',
        'tel': 'تلفن',
        'url': 'آدرس وب',
        'date': 'تاریخ',
        'number': 'عدد',
        'textarea': 'متن چندخطی',
        'select': 'لیست کشویی',
        'radio': 'رادیویی',
        'checkbox': 'چک‌باکس',
        'file': 'فایل'
    };
    return labels[type] || type;
}
</script>

<style>
.form-builder-page {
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

/* انتخاب فرم */
.form-selector {
    margin-bottom: 2rem;
}

.form-selector .card {
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.btn-check:checked + .btn-outline-primary {
    background: #667eea;
    border-color: #667eea;
    color: white;
}

/* کارت لیست فیلدها */
.fields-list-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #e5e7eb;
    margin-bottom: 2rem;
}

.fields-list-card .card-header {
    padding: 1.5rem 2rem;
    border-bottom: 1px solid #e5e7eb;
    background: #f8fafc;
    border-radius: 16px 16px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.fields-list-card .card-header h5 {
    margin: 0;
    font-weight: 600;
    color: #1f2937;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.header-actions {
    display: flex;
    gap: 0.5rem;
}

/* فیلدهای فرم */
.field-item {
    display: flex;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    margin-bottom: 1rem;
    transition: all 0.3s ease;
    cursor: move;
}

.field-item:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    border-color: #d1d5db;
}

.field-handle {
    width: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8fafc;
    border-radius: 12px 0 0 12px;
    color: #9ca3af;
    cursor: grab;
}

.field-handle:active {
    cursor: grabbing;
}

.field-info {
    flex: 1;
    padding: 1.5rem;
}

.field-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 1rem;
}

.field-name {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.field-label {
    font-weight: 600;
    color: #1f2937;
    font-size: 1.1rem;
}

.field-type-badge {
    background: #667eea;
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 500;
}

.field-actions {
    display: flex;
    gap: 0.5rem;
}

.field-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 0.75rem;
    color: #6b7280;
    font-size: 0.9rem;
}

.detail-item strong {
    color: #374151;
}

/* کارت پیش‌نمایش */
.preview-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #e5e7eb;
    position: sticky;
    top: 2rem;
}

.preview-card .card-header {
    padding: 1.5rem;
    border-bottom: 1px solid #e5e7eb;
    background: #f8fafc;
    border-radius: 16px 16px 0 0;
}

.preview-card .card-header h5 {
    margin: 0;
    font-weight: 600;
    color: #1f2937;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-preview {
    max-height: 500px;
    overflow-y: auto;
}

.preview-form .form-label {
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

.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
}

/* Badge ها */
.badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
}

/* Sortable */
.sortable-ghost {
    opacity: 0.5;
}

.sortable-chosen {
    background: #f3f4f6;
}

.sortable-drag {
    transform: rotate(5deg);
}

/* ریسپانسیو */
@media (max-width: 768px) {
    .fields-list-card .card-header {
        padding: 1rem;
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }
    
    .field-item {
        flex-direction: column;
    }
    
    .field-handle {
        width: 100%;
        height: 30px;
        border-radius: 12px 12px 0 0;
    }
    
    .field-header {
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }
    
    .field-actions {
        justify-content: center;
    }
    
    .field-details {
        grid-template-columns: 1fr;
    }
    
    .preview-card {
        position: static;
        margin-top: 2rem;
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
    
    .field-name {
        justify-content: center;
    }
    
    .header-actions {
        flex-direction: column;
    }
    
    .btn-group {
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

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.field-item {
    animation: slideInUp 0.3s ease-out;
    animation-fill-mode: both;
}

.field-item:nth-child(1) { animation-delay: 0.1s; }
.field-item:nth-child(2) { animation-delay: 0.2s; }
.field-item:nth-child(3) { animation-delay: 0.3s; }
.field-item:nth-child(4) { animation-delay: 0.4s; }
.field-item:nth-child(5) { animation-delay: 0.5s; }

.preview-card,
.fields-list-card {
    animation: fadeIn 0.6s ease-out;
}

/* Accessibility */
.form-control:focus,
.form-select:focus,
.btn:focus {
    outline: 2px solid #667eea;
    outline-offset: 2px;
}

.field-handle:focus {
    outline: 2px solid #667eea;
    outline-offset: 2px;
}

/* تم تاریک */
@media (prefers-color-scheme: dark) {
    .form-builder-page {
        background-color: #111827;
        color: #e5e7eb;
    }
    
    .fields-list-card,
    .preview-card,
    .form-selector .card {
        background: #1f2937;
        border-color: #374151;
    }
    
    .page-title {
        color: #e5e7eb;
    }
    
    .fields-list-card .card-header,
    .preview-card .card-header {
        background: #374151;
        border-color: #4b5563;
    }
    
    .field-item {
        background: #374151;
        border-color: #4b5563;
    }
    
    .field-handle {
        background: #4b5563;
    }
    
    .field-label {
        color: #e5e7eb;
    }
    
    .form-label {
        color: #d1d5db;
    }
    
    .form-control,
    .form-select {
        background: #374151;
        border-color: #4b5563;
        color: #e5e7eb;
    }
    
    .form-control:focus,
    .form-select:focus {
        background: #374151;
        border-color: #667eea;
    }
}

/* Print styles */
@media print {
    .page-header .btn,
    .header-actions,
    .field-actions,
    .modal {
        display: none !important;
    }
    
    .fields-list-card,
    .preview-card {
        box-shadow: none;
        border: 1px solid #ccc;
    }
    
    .field-item {
        break-inside: avoid;
        margin-bottom: 0.5rem;
    }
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

/* Drag and drop visual feedback */
.field-item.is-dragging {
    opacity: 0.8;
    transform: rotate(3deg);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
}

.fields-container.drag-over {
    background: linear-gradient(135deg, #667eea10, #764ba210);
    border: 2px dashed #667eea;
    border-radius: 12px;
}

/* Validation styles */
.form-control.is-invalid,
.form-select.is-invalid {
    border-color: #dc3545;
}

.invalid-feedback {
    color: #dc3545;
    font-size: 0.875rem;
    margin-top: 0.25rem;
}

/* Success states */
.form-control.is-valid,
.form-select.is-valid {
    border-color: #28a745;
}

.valid-feedback {
    color: #28a745;
    font-size: 0.875rem;
    margin-top: 0.25rem;
}

/* Custom scrollbar */
.form-preview::-webkit-scrollbar {
    width: 6px;
}

.form-preview::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.form-preview::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 3px;
}

.form-preview::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

/* Tooltip styles */
.tooltip {
    font-size: 0.875rem;
}

.tooltip-inner {
    background: #1f2937;
    color: #e5e7eb;
    border-radius: 6px;
    padding: 0.5rem 0.75rem;
}

/* Field type specific styles */
.field-type-badge.text { background: #3b82f6; }
.field-type-badge.email { background: #059669; }
.field-type-badge.password { background: #dc2626; }
.field-type-badge.select { background: #7c3aed; }
.field-type-badge.textarea { background: #0891b2; }
.field-type-badge.checkbox { background: #ea580c; }
.field-type-badge.radio { background: #be185d; }
.field-type-badge.file { background: #374151; }

/* Notification styles */
.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
    border: 1px solid #e5e7eb;
    padding: 1rem 1.5rem;
    z-index: 1050;
    animation: slideInRight 0.3s ease-out;
}

.notification.success {
    border-left: 4px solid #10b981;
}

.notification.error {
    border-left: 4px solid #ef4444;
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(100%);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../admin/layout.php';

// تابع کمکی برای دریافت نام نوع فیلد
function getFieldTypeLabel($type) {
    $labels = [
        'text' => 'متن',
        'email' => 'ایمیل', 
        'password' => 'رمز',
        'tel' => 'تلفن',
        'url' => 'آدرس وب',
        'date' => 'تاریخ',
        'number' => 'عدد',
        'textarea' => 'متن چندخطی',
        'select' => 'لیست',
        'radio' => 'رادیویی',
        'checkbox' => 'چک‌باکس',
        'file' => 'فایل'
    ];
    
    return $labels[$type] ?? $type;
}
?>

<?php
// اضافه کردن متا تگ‌های مورد نیاز
echo '<meta name="description" content="فرم ساز - ایجاد و مدیریت فیلدهای فرم‌های کاربری">';
echo '<meta name="keywords" content="فرم ساز, مدیریت فیلد, ثبت نام, ورود">';
?>
    margin-bottom: 0.5rem;
}

.preview-form .form-control,
.preview-form .form-select {
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    padding: 0.75rem;
    margin-bottom: 1rem;
}

.preview-form .form-check {
    margin-bottom: 1rem;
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
    color: #374151;<?php
/**
 * صفحه فرم ساز - پنل ادمین
 * 
 * @package UserManagement
 * @version 1.0.0
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../core/functions.php';

// بررسی دسترسی ادمین
$auth = new Auth();
$auth->requireAdminLogin();

$pageTitle = 'فرم ساز';

// پردازش درخواست‌ها
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'save_field':
                handleSaveField();
                break;
            case 'delete_field':
                handleDeleteField();
                break;
            case 'update_order':
                handleUpdateOrder();
                break;
        }
    }
}

// دریافت فیلدهای فرم
$formType = $_GET['form'] ?? 'register';
try {
    global $db;
    $stmt = $db->prepare("
        SELECT * FROM um_form_fields 
        WHERE form_type = ? 
        ORDER BY field_order ASC, id ASC
    ");
    $stmt->execute([$formType]);
    $formFields = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $formFields = [];
    $error = 'خطا در دریافت فیلدها: ' . $e->getMessage();
}

// تابع ذخیره فیلد
function handleSaveField() {
    global $db;
    
    try {
        $data = [
            'form_type' => $_POST['form_type'],
            'field_name' => $_POST['field_name'],
            'field_type' => $_POST['field_type'],
            'field_label' => $_POST['field_label'],
            'field_placeholder' => $_POST['field_placeholder'] ?? '',
            'field_description' => $_POST['field_description'] ?? '',
            'field_options' => $_POST['field_options'] ?? '',
            'default_value' => $_POST['default_value'] ?? '',
            'is_required' => isset($_POST['is_required']) ? 1 : 0,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'field_order' => intval($_POST['field_order']),
            'css_class' => $_POST['css_class'] ?? '',
            'validation_rules' => $_POST['validation_rules'] ?? '{}'
        ];
        
        if (!empty($_POST['field_id'])) {
            // بروزرسانی
            $stmt = $db->prepare("
                UPDATE um_form_fields SET
                field_name = ?, field_type = ?, field_label = ?, 
                field_placeholder = ?, field_description = ?, field_options = ?,
                default_value = ?, is_required = ?, is_active = ?, 
                field_order = ?, css_class = ?, validation_rules = ?
                WHERE id = ?
            ");
            $result = $stmt->execute([
                $data['field_name'], $data['field_type'], $data['field_label'],
                $data['field_placeholder'], $data['field_description'], $data['field_options'],
                $data['default_value'], $data['is_required'], $data['is_active'],
                $data['field_order'], $data['css_class'], $data['validation_rules'],
                $_POST['field_id']
            ]);
            $message = 'فیلد با موفقیت بروزرسانی شد';
        } else {
            // ایجاد جدید
            $stmt = $db->prepare("
                INSERT INTO um_form_fields 
                (form_type, field_name, field_type, field_label, field_placeholder, 
                 field_description, field_options, default_value, is_required, is_active, 
                 field_order, css_class, validation_rules)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $result = $stmt->execute([
                $data['form_type'], $data['field_name'], $data['field_type'],
                $data['field_label'], $data['field_placeholder'], $data['field_description'],
                $data['field_options'], $data['default_value'], $data['is_required'],
                $data['is_active'], $data['field_order'], $data['css_class'],
                $data['validation_rules']
            ]);
            $message = 'فیلد جدید با موفقیت اضافه شد';
        }
        
        if ($result) {
            $_SESSION['success_message'] = $message;
        } else {
            $_SESSION['error_message'] = 'خطا در ذخیره فیلد';
        }
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'خطا: ' . $e->getMessage();
    }
    
    header('Location: ?form=' . $data['form_type']);
    exit;
}

// تابع حذف فیلد
function handleDeleteField() {
    global $db;
    
    try {
        $fieldId = intval($_POST['field_id']);
        
        // بررسی اینکه فیلد سیستمی نباشد
        $stmt = $db->prepare("SELECT is_system FROM um_form_fields WHERE id = ?");
        $stmt->execute([$fieldId]);
        $isSystem = $stmt->fetchColumn();
        
        if ($isSystem) {
            $_SESSION['error_message'] = 'فیلدهای سیستمی قابل حذف نیستند';
        } else {
            $stmt = $db->prepare("DELETE FROM um_form_fields WHERE id = ?");
            $result = $stmt->execute([$fieldId]);
            
            if ($result) {
                $_SESSION['success_message'] = 'فیلد با موفقیت حذف شد';
            } else {
                $_SESSION['error_message'] = 'خطا در حذف فیلد';
            }
        }
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'خطا: ' . $e->getMessage();
    }
    
    header('Location: ?form=' . $_POST['form_type']);
    exit;
}

// تابع بروزرسانی ترتیب
function handleUpdateOrder() {
    global $db;
    
    try {
        $orders = json_decode($_POST['field_orders'], true);
        
        $db->beginTransaction();
        
        foreach ($orders as $fieldId => $order) {
            $stmt = $db->prepare("UPDATE um_form_fields SET field_order = ? WHERE id = ?");
            $stmt->execute([$order, $fieldId]);
        }
        
        $db->commit();
        $_SESSION['success_message'] = 'ترتیب فیلدها بروزرسانی شد';
        
    } catch (Exception $e) {
        $db->rollback();
        $_SESSION['error_message'] = 'خطا در بروزرسانی ترتیب: ' . $e->getMessage();
    }
    
    header('Location: ?form=' . $_POST['form_type']);
    exit;
}

ob_start();
?>

<div class="form-builder-page">
    
    <!-- هدر صفحه -->
    <div class="page-header">
        <div class="row align-items-center mb-4">
            <div class="col-md-6">
                <h1 class="page-title">
                    <i class="fas fa-wpforms text-primary"></i>
                    فرم ساز
                </h1>
                <p class="page-description">مدیریت فیلدهای فرم‌های ثبت‌نام، ورود و پروفایل</p>
            </div>
            <div class="col-md-6 text-end">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#fieldModal">
                    <i class="fas fa-plus"></i>
                    افزودن فیلد جدید
                </button>
                <a href="view-customizer.php" class="btn btn-outline-secondary">
                    <i class="fas fa-paint-brush"></i>
                    شخصی‌سازی ویو
                </a>
            </div>
        </div>

        <!-- نمایش پیام‌ها -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
    </div>

    <!-- انتخاب نوع فرم -->
    <div class="form-selector">
        <div class="card">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="mb-0">انتخاب فرم برای ویرایش:</h5>
                    </div>
                    <div class="col-md-6">
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="formType" id="register" value="register" <?php echo $formType === 'register' ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-primary" for="register">
                                <i class="fas fa-user-plus"></i>
                                ثبت‌نام
                            </label>
                            
                            <input type="radio" class="btn-check" name="formType" id="login" value="login" <?php echo $formType === 'login' ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-primary" for="login">
                                <i class="fas fa-sign-in-alt"></i>
                                ورود
                            </label>
                            
                            <input type="radio" class="btn-check" name="formType" id="profile" value="profile" <?php echo $formType === 'profile' ? 'checked' : ''; ?>>
                            <label class="btn btn-outline-primary" for="profile">
                                <i class="fas fa-user-edit"></i>
                                پروفایل
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- فیلدهای فرم -->
    <div class="row">
        <!-- لیست فیلدها -->
        <div class="col-lg-8">
            <div class="fields-list-card">
                <div class="card-header">
                    <h5>
                        <i class="fas fa-list"></i>
                        فیلدهای فرم <?php echo $formType === 'register' ? 'ثبت‌نام' : ($formType === 'login' ? 'ورود' : 'پروفایل'); ?>
                    </h5>
                    <div class="header-actions">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="previewForm()">
                            <i class="fas fa-eye"></i>
                            پیش‌نمایش
                        </button>
                        <button type="button" class="btn btn-sm btn-success" onclick="saveFieldOrder()">
                            <i class="fas fa-save"></i>
                            ذخیره ترتیب
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($formFields)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-wpforms"></i>
                            </div>
                            <h5>هیچ فیلدی وجود ندارد</h5>
                            <p class="text-muted">برای شروع، فیلد جدیدی اضافه کنید</p>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#fieldModal">
                                <i class="fas fa-plus"></i>
                                افزودن اولین فیلد
                            </button