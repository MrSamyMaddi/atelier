// modal-utils.js - Utility functions for modal operations
const ModalUtils = {
    // Show modal with content
    showModal(title, bodyContent, options = {}) {
        const modalId = options.modalId || 'dynamicModal';
        let modal = document.getElementById(modalId);
        
        if (!modal) {
            modal = this.createModal(modalId, options);
        }
        
        const modalTitle = modal.querySelector('.modal-title');
        const modalBody = modal.querySelector('.modal-body');
        
        modalTitle.textContent = title;
        modalBody.innerHTML = bodyContent;
        
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
        
        return modal;
    },
    
    // Create a reusable modal
    createModal(modalId, options = {}) {
        const size = options.size || '';
        const sizeClass = size ? `modal-${size}` : '';
        
        const modalHTML = `
            <div class="modal fade" id="${modalId}" tabindex="-1">
                <div class="modal-dialog ${sizeClass}">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body"></div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        return document.getElementById(modalId);
    },
    
    // Load content via AJAX and show in modal
    loadModal(url, title, options = {}) {
        const loadingContent = '<div class="text-center p-4"><div class="spinner-border" role="status"><span class="visually-hidden">Chargement...</span></div></div>';
        const modal = this.showModal(title, loadingContent, options);
        
        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.text())
        .then(html => {
            modal.querySelector('.modal-body').innerHTML = html;
            this.initFormHandlers(modal);
        })
        .catch(error => {
            modal.querySelector('.modal-body').innerHTML = `<div class="alert alert-danger">Erreur de chargement: ${error.message}</div>`;
        });
        
        return modal;
    },
    
    // Initialize form handlers in modal
    initFormHandlers(modal) {
        const forms = modal.querySelectorAll('form[data-ajax="true"]');
        
        forms.forEach(form => {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitForm(form, modal);
            });
        });
    },
    
    // Submit form via AJAX
    submitForm(form, modal) {
        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Enregistrement...';
        
        fetch(form.action, {
            method: form.method,
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Close modal
                const bsModal = bootstrap.Modal.getInstance(modal);
                bsModal.hide();
                
                // Show success message
                this.showToast(data.message || 'Opération réussie', 'success');
                
                // Reload page or update table
                if (data.reload !== false) {
                    setTimeout(() => location.reload(), 500);
                }
            } else {
                // Show error in modal
                this.showAlert(modal, data.message || 'Une erreur est survenue', 'danger');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        })
        .catch(error => {
            this.showAlert(modal, `Erreur: ${error.message}`, 'danger');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        });
    },
    
    // Show alert in modal
    showAlert(modal, message, type = 'info') {
        const alertHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`;
        
        const existingAlert = modal.querySelector('.alert');
        if (existingAlert) {
            existingAlert.remove();
        }
        
        modal.querySelector('.modal-body').insertAdjacentHTML('afterbegin', alertHTML);
    },
    
    // Show toast notification
    showToast(message, type = 'info') {
        const toastContainer = this.getToastContainer();
        const toastId = 'toast-' + Date.now();
        
        const bgClass = {
            'success': 'bg-success',
            'danger': 'bg-danger',
            'warning': 'bg-warning',
            'info': 'bg-info'
        }[type] || 'bg-info';
        
        const toastHTML = `
            <div id="${toastId}" class="toast align-items-center text-white ${bgClass} border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body">${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `;
        
        toastContainer.insertAdjacentHTML('beforeend', toastHTML);
        const toastEl = document.getElementById(toastId);
        const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
        toast.show();
        
        toastEl.addEventListener('hidden.bs.toast', () => {
            toastEl.remove();
        });
    },
    
    // Get or create toast container
    getToastContainer() {
        let container = document.getElementById('toastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'toast-container position-fixed top-0 end-0 p-3';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }
        return container;
    },
    
    // Confirm dialog
    confirm(title, message, onConfirm, options = {}) {
        console.log('ModalUtils.confirm called');
        
        // Support old signature: confirm(message, onConfirm, options)
        if (typeof message === 'function') {
            options = onConfirm || {};
            onConfirm = message;
            message = title;
            title = options.title || 'Confirmation';
        }
        
        const confirmText = options.confirmText || 'Confirmer';
        const cancelText = options.cancelText || 'Annuler';
        const confirmClass = options.confirmClass || 'btn-danger';
        
        // Always create a new unique modal for confirmation
        const uniqueId = 'confirmModal_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        
        const modalHTML = `
            <div class="modal fade" id="${uniqueId}" tabindex="-1">
                <div class="modal-dialog modal-sm">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">${title}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>${message}</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">${cancelText}</button>
                            <button type="button" class="btn ${confirmClass}" id="${uniqueId}_confirm">${confirmText}</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Add modal to body
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        const modalElement = document.getElementById(uniqueId);
        const confirmBtn = document.getElementById(uniqueId + '_confirm');
        
        console.log('Modal created:', modalElement);
        console.log('Confirm button:', confirmBtn);
        
        // Attach click event to confirm button
        confirmBtn.onclick = function() {
            console.log('Confirm button clicked!');
            const bsModal = bootstrap.Modal.getInstance(modalElement);
            if (bsModal) {
                bsModal.hide();
            }
            if (typeof onConfirm === 'function') {
                console.log('Executing callback');
                onConfirm();
            }
        };
        
        // Show modal
        const bsModal = new bootstrap.Modal(modalElement);
        bsModal.show();
        
        // Remove modal from DOM after it's hidden
        modalElement.addEventListener('hidden.bs.modal', function() {
            console.log('Modal hidden, removing from DOM');
            modalElement.remove();
        });
    }
};

// Make it globally available
window.ModalUtils = ModalUtils;
