/**
 * Da.am World Admin JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Sidebar Toggle
    const sidebar = document.getElementById('adminSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarToggleMobile = document.getElementById('sidebarToggleMobile');
    
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        });
        
        // Restore sidebar state
        if (localStorage.getItem('sidebarCollapsed') === 'true') {
            sidebar.classList.add('collapsed');
        }
    }
    
    if (sidebarToggleMobile) {
        sidebarToggleMobile.addEventListener('click', function() {
            sidebar.classList.toggle('mobile-open');
        });
    }
    
    // Data Table Select All
    document.querySelectorAll('.data-table').forEach(table => {
        const selectAll = table.querySelector('thead input[type="checkbox"]');
        const checkboxes = table.querySelectorAll('tbody input[type="checkbox"]');
        
        if (selectAll) {
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => cb.checked = this.checked);
                updateBulkActions();
            });
            
            checkboxes.forEach(cb => {
                cb.addEventListener('change', function() {
                    selectAll.checked = [...checkboxes].every(cb => cb.checked);
                    selectAll.indeterminate = !selectAll.checked && [...checkboxes].some(cb => cb.checked);
                    updateBulkActions();
                });
            });
        }
    });
    
    function updateBulkActions() {
        const selected = document.querySelectorAll('.data-table tbody input[type="checkbox"]:checked').length;
        const bulkActions = document.querySelector('.bulk-actions');
        if (bulkActions) {
            bulkActions.style.display = selected > 0 ? 'flex' : 'none';
            const counter = bulkActions.querySelector('.selected-count');
            if (counter) counter.textContent = selected + ' сонгогдсон';
        }
    }
    
    // Delete Confirmation
    document.querySelectorAll('[data-delete]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const url = this.href || this.dataset.delete;
            const name = this.dataset.name || 'энэ элементийг';
            
            if (confirm(`"${name}" устгахдаа итгэлтэй байна уу? Энэ үйлдлийг буцаах боломжгүй.`)) {
                window.location.href = url;
            }
        });
    });
    
    // Image Upload Preview
    document.querySelectorAll('.image-upload').forEach(upload => {
        const input = upload.querySelector('input[type="file"]');
        if (!input) return;
        
        // Find or create preview container
        let preview = upload.parentElement.querySelector('.image-preview');
        if (!preview) {
            preview = document.createElement('div');
            preview.className = 'image-preview mt-3';
            upload.parentElement.appendChild(preview);
        }
        
        // Drag and drop events
        upload.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.stopPropagation();
            upload.classList.add('dragover');
        });
        
        upload.addEventListener('dragleave', (e) => {
            e.preventDefault();
            e.stopPropagation();
            upload.classList.remove('dragover');
        });
        
        upload.addEventListener('drop', (e) => {
            e.preventDefault();
            e.stopPropagation();
            upload.classList.remove('dragover');
            input.files = e.dataTransfer.files;
            handleFileUpload(input.files, preview, upload);
        });
        
        // File input change event
        input.addEventListener('change', () => {
            handleFileUpload(input.files, preview, upload);
        });
    });
    
    function handleFileUpload(files, previewContainer, uploadElement) {
        if (!files || files.length === 0) return;
        
        // Clear existing preview for single file upload
        if (previewContainer) {
            previewContainer.innerHTML = '';
        }
        
        [...files].forEach(file => {
            if (!file.type.startsWith('image/')) {
                alert('Зөвхөн зураг файл оруулна уу!');
                return;
            }
            
            // Check file size (max 10MB)
            if (file.size > 10 * 1024 * 1024) {
                alert('Файлын хэмжээ 10MB-ээс бага байх ёстой!');
                return;
            }
            
            const reader = new FileReader();
            reader.onload = (e) => {
                if (previewContainer) {
                    const item = document.createElement('div');
                    item.className = 'image-preview-item';
                    item.style.width = '100%';
                    item.style.height = 'auto';
                    item.style.maxHeight = '200px';
                    item.innerHTML = `
                        <img src="${e.target.result}" alt="Preview" style="width: 100%; height: auto; max-height: 200px; object-fit: contain;">
                    `;
                    previewContainer.appendChild(item);
                }
                
                // Update upload area text
                if (uploadElement) {
                    const p = uploadElement.querySelector('p');
                    if (p) {
                        p.innerHTML = `<strong style="color: var(--success);">✓ ${file.name}</strong>`;
                    }
                }
            };
            reader.readAsDataURL(file);
        });
    }
    
    // Form Validation
    document.querySelectorAll('form.needs-validation').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
    
    // WYSIWYG Editor initialization placeholder
    // Use Quill, TinyMCE, or Tiptap
    document.querySelectorAll('.wysiwyg-editor').forEach(editor => {
        // Initialize your preferred editor here
        console.log('WYSIWYG editor placeholder:', editor);
    });
    
    // Status Change
    document.querySelectorAll('.status-select').forEach(select => {
        select.addEventListener('change', async function() {
            const id = this.dataset.id;
            const model = this.dataset.model;
            const status = this.value;
            
            try {
                const response = await fetch('/admin/api/update-status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id, model, status })
                });
                
                const data = await response.json();
                if (data.success) {
                    showToast('Төлөв шинэчлэгдлээ', 'success');
                } else {
                    showToast(data.message || 'Алдаа гарлаа', 'error');
                    this.value = this.dataset.original;
                }
            } catch (error) {
                showToast('Алдаа гарлаа', 'error');
                this.value = this.dataset.original;
            }
        });
    });
    
    // Date Range Picker placeholder
    document.querySelectorAll('.date-range-picker').forEach(input => {
        // Initialize flatpickr or similar
        console.log('Date picker placeholder:', input);
    });
    
    // Export functionality
    document.querySelectorAll('[data-export]').forEach(btn => {
        btn.addEventListener('click', function() {
            const format = this.dataset.export;
            const table = this.dataset.table;
            window.location.href = `/admin/api/export.php?format=${format}&table=${table}`;
        });
    });
    
    // Search/Filter
    const searchInput = document.querySelector('.topbar-search input');
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const query = this.value.trim();
                if (query.length >= 2) {
                    // Perform search
                    console.log('Searching:', query);
                }
            }, 300);
        });
    }
    
    // Alert auto-dismiss
    document.querySelectorAll('.alert[data-dismiss]').forEach(alert => {
        const timeout = parseInt(alert.dataset.dismiss) || 5000;
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, timeout);
    });
});

// Toast Notification
function showToast(message, type = 'info') {
    const container = document.querySelector('.toast-container') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
        <button class="toast-close">&times;</button>
    `;
    
    container.appendChild(toast);
    
    toast.querySelector('.toast-close').addEventListener('click', () => {
        toast.remove();
    });
    
    setTimeout(() => {
        toast.classList.add('fade-out');
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

function createToastContainer() {
    const container = document.createElement('div');
    container.className = 'toast-container';
    container.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999;';
    document.body.appendChild(container);
    return container;
}

// Confirm Modal
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// Format functions
function formatMoney(amount) {
    return new Intl.NumberFormat('mn-MN').format(amount) + ' ₮';
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('mn-MN');
}

