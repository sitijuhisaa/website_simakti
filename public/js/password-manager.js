// ===== KONFIGURASI GLOBAL =====
const PasswordConfig = {
    minLength: 6,
    requireUppercase: true,
    requireLowercase: true,
    requireNumbers: true,
    apiEndpoint: '/change-password', // Sesuaikan dengan route Laravel Anda
    csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
};

// ===== UTILITY FUNCTIONS =====
const Utils = {
    /**
     * Mendapatkan elemen berdasarkan ID
     */
    getElement(id) {
        const element = document.getElementById(id);
        if (!element) {
            console.warn(`Element dengan ID '${id}' tidak ditemukan`);
        }
        return element;
    },

    /**
     * Menampilkan/menyembunyikan elemen
     */
    toggleElement(element, show) {
        if (element) {
            element.style.display = show ? 'block' : 'none';
        }
    },

    /**
     * Menambah/menghapus class dari elemen
     */
    toggleClass(element, className, add) {
        if (element) {
            if (add) {
                element.classList.add(className);
            } else {
                element.classList.remove(className);
            }
        }
    }
};

// ===== MODAL MANAGEMENT =====
const ModalManager = {
    /**
     * Membuka modal ubah password
     */
    open() {
        const modal = Utils.getElement('passwordModal');
        const dropdown = Utils.getElement('dropdownMenu');
        
        // Tutup dropdown jika ada
        if (dropdown) {
            Utils.toggleClass(dropdown, 'show', false);
        }
        
        // Tampilkan modal
        Utils.toggleClass(modal, 'show', true);
        document.body.style.overflow = 'hidden';
        
        // Focus ke input pertama setelah animasi selesai
        setTimeout(() => {
            const firstInput = Utils.getElement('oldPassword');
            if (firstInput) {
                firstInput.focus();
            }
        }, 300);
        
        console.log('Modal password dibuka');
    },

    /**
     * Menutup modal ubah password
     */
    close() {
        const modal = Utils.getElement('passwordModal');
        
        // Sembunyikan modal
        Utils.toggleClass(modal, 'show', false);
        document.body.style.overflow = '';
        
        // Reset form dan pesan
        FormManager.reset();
        AlertManager.hideAll();
        
        console.log('Modal password ditutup');
    },

    /**
     * Setup event listener untuk modal
     */
    setupEvents() {
        // Tutup modal ketika klik overlay
        const modal = Utils.getElement('passwordModal');
        if (modal) {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    this.close();
                }
            });
        }

        // Tutup modal dengan tombol ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.close();
            }
        });

        // Event listener untuk tombol close
        const closeBtn = modal?.querySelector('.close-btn');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => this.close());
        }
    }
};

// ===== ALERT MANAGEMENT =====
const AlertManager = {
    /**
     * Menampilkan pesan sukses
     */
    showSuccess(message) {
        const alert = Utils.getElement('successAlert');
        if (alert) {
            alert.textContent = message;
            Utils.toggleElement(alert, true);
        }
    },

    /**
     * Menampilkan pesan error
     */
    showError(message) {
        const alert = Utils.getElement('errorAlert');
        if (alert) {
            alert.textContent = message;
            Utils.toggleElement(alert, true);
        }
    },

    /**
     * Menyembunyikan semua alert
     */
    hideAll() {
        const successAlert = Utils.getElement('successAlert');
        const errorAlert = Utils.getElement('errorAlert');
        
        Utils.toggleElement(successAlert, false);
        Utils.toggleElement(errorAlert, false);
    }
};

// ===== FORM MANAGEMENT =====
const FormManager = {
    /**
     * Reset form ke kondisi awal
     */
    reset() {
        const form = Utils.getElement('passwordForm');
        if (form) {
            form.reset();
            this.clearValidationErrors();
        }
    },

    /**
     * Menghapus semua error validasi
     */
    clearValidationErrors() {
        const form = Utils.getElement('passwordForm');
        if (!form) return;

        // Hapus class error dari input
        form.querySelectorAll('.form-input.error').forEach(input => {
            input.classList.remove('error');
        });

        // Hapus pesan error field
        form.querySelectorAll('.field-error').forEach(error => {
            error.remove();
        });
    },

    /**
     * Menampilkan error pada field tertentu
     */
    showFieldError(fieldId, message) {
        const field = Utils.getElement(fieldId);
        if (!field) return;

        // Tambah class error
        field.classList.add('error');

        // Hapus pesan error lama
        const existingError = field.parentNode.querySelector('.field-error');
        if (existingError) {
            existingError.remove();
        }

        // Tambah pesan error baru
        const errorElement = document.createElement('div');
        errorElement.className = 'field-error';
        errorElement.textContent = message;
        field.parentNode.appendChild(errorElement);
    },

    /**
     * Mendapatkan data form
     */
    getData() {
        return {
            oldPassword: Utils.getElement('oldPassword')?.value || '',
            newPassword: Utils.getElement('newPassword')?.value || '',
            confirmPassword: Utils.getElement('confirmPassword')?.value || ''
        };
    },

    /**
     * Set loading state untuk form
     */
    setLoading(loading) {
        const form = Utils.getElement('passwordForm');
        const submitBtn = form?.querySelector('button[type="submit"]');
        const inputs = form?.querySelectorAll('input');

        if (loading) {
            // Disable semua input dan tombol
            inputs?.forEach(input => input.disabled = true);
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" opacity="0.25"/>
                        <path d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" fill="currentColor"/>
                    </svg>
                    Memproses...
                `;
            }
        } else {
            // Enable kembali
            inputs?.forEach(input => input.disabled = false);
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Ubah';
            }
        }
    }
};

// ===== VALIDATION =====
const Validator = {
    /**
     * Validasi kekuatan password
     */
    validatePasswordStrength(password) {
        const errors = [];

        if (password.length < PasswordConfig.minLength) {
            errors.push(`Password minimal ${PasswordConfig.minLength} karakter`);
        }

        if (PasswordConfig.requireUppercase && !/[A-Z]/.test(password)) {
            errors.push('Password harus mengandung huruf besar');
        }

        if (PasswordConfig.requireLowercase && !/[a-z]/.test(password)) {
            errors.push('Password harus mengandung huruf kecil');
        }

        if (PasswordConfig.requireNumbers && !/\d/.test(password)) {
            errors.push('Password harus mengandung angka');
        }

        return errors;
    },

    /**
     * Validasi form secara keseluruhan
     */
    validateForm(data) {
        const errors = {};

        // Validasi password lama
        if (!data.oldPassword) {
            errors.oldPassword = 'Password lama harus diisi';
        }

        // Validasi password baru
        if (!data.newPassword) {
            errors.newPassword = 'Password baru harus diisi';
        } else {
            const strengthErrors = this.validatePasswordStrength(data.newPassword);
            if (strengthErrors.length > 0) {
                errors.newPassword = strengthErrors.join(', ');
            }
        }

        // Validasi konfirmasi password
        if (!data.confirmPassword) {
            errors.confirmPassword = 'Konfirmasi password harus diisi';
        } else if (data.newPassword !== data.confirmPassword) {
            errors.confirmPassword = 'Konfirmasi password tidak sama';
        }

        // Validasi password tidak boleh sama
        if (data.oldPassword && data.newPassword && data.oldPassword === data.newPassword) {
            errors.newPassword = 'Password baru tidak boleh sama dengan password lama';
        }

        return errors;
    }
};

// ===== API HANDLER =====
const ApiHandler = {
    /**
     * Mengirim request ubah password ke server
     */
    async changePassword(data) {
        try {
            const response = await fetch(PasswordConfig.apiEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': PasswordConfig.csrfToken || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    current_password: data.oldPassword,      
                    password: data.newPassword,              
                    password_confirmation: data.confirmPassword
                })
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || `HTTP error! status: ${response.status}`);
            }

            return result;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }
};

// ===== MAIN PASSWORD MANAGER =====
const PasswordManager = {
    /**
     * Inisialisasi semua event listener
     */
    init() {
        this.setupFormEvents();
        this.setupModalEvents();
        this.setupDropdownEvents();
        this.setupRealTimeValidation();
        
        console.log('Password Manager initialized');
    },

    /**
     * Setup event untuk form
     */
    setupFormEvents() {
        const form = Utils.getElement('passwordForm');
        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleSubmit();
            });
        }
    },

    /**
     * Setup event untuk modal
     */
    setupModalEvents() {
        ModalManager.setupEvents();
    },

    /**
     * Setup event untuk dropdown
     */
    setupDropdownEvents() {
        // Event untuk membuka dropdown
        const userInfo = document.querySelector('.user-info');
        if (userInfo) {
            userInfo.addEventListener('click', this.toggleDropdown);
        }

        // Event untuk menutup dropdown ketika klik di luar
        document.addEventListener('click', (e) => {
            const dropdown = Utils.getElement('dropdownMenu');
            const userInfo = document.querySelector('.user-info');
            
            if (dropdown && userInfo && 
                !userInfo.contains(e.target) && 
                !dropdown.contains(e.target)) {
                Utils.toggleClass(dropdown, 'show', false);
            }
        });
    },

    /**
     * Setup validasi real-time
     */
    setupRealTimeValidation() {
        const newPasswordInput = Utils.getElement('newPassword');
        const confirmPasswordInput = Utils.getElement('confirmPassword');

        if (newPasswordInput) {
            newPasswordInput.addEventListener('input', () => {
                this.validatePasswordField();
            });
        }

        if (confirmPasswordInput) {
            confirmPasswordInput.addEventListener('input', () => {
                this.validateConfirmPasswordField();
            });
        }
    },

    /**
     * Toggle dropdown
     */
    toggleDropdown() {
        const dropdown = Utils.getElement('dropdownMenu');
        if (dropdown) {
            Utils.toggleClass(dropdown, 'show', !dropdown.classList.contains('show'));
        }
    },

    /**
     * Validasi field password baru
     */
    validatePasswordField() {
        const newPassword = Utils.getElement('newPassword')?.value || '';
        
        if (newPassword.length > 0) {
            const errors = Validator.validatePasswordStrength(newPassword);
            if (errors.length > 0) {
                FormManager.showFieldError('newPassword', errors.join(', '));
            } else {
                // Hapus error jika valid
                const field = Utils.getElement('newPassword');
                field?.classList.remove('error');
                const errorElement = field?.parentNode.querySelector('.field-error');
                if (errorElement) {
                    errorElement.remove();
                }
            }
        }
    },

    /**
     * Validasi field konfirmasi password
     */
    validateConfirmPasswordField() {
        const newPassword = Utils.getElement('newPassword')?.value || '';
        const confirmPassword = Utils.getElement('confirmPassword')?.value || '';
        
        if (confirmPassword.length > 0 && newPassword !== confirmPassword) {
            FormManager.showFieldError('confirmPassword', 'Konfirmasi password tidak sama');
        } else {
            // Hapus error jika valid
            const field = Utils.getElement('confirmPassword');
            field?.classList.remove('error');
            const errorElement = field?.parentNode.querySelector('.field-error');
            if (errorElement) {
                errorElement.remove();
            }
        }
    },

    /**
     * Handle submit form
     */
    async handleSubmit() {
        try {
            // Ambil data form
            const formData = FormManager.getData();
            
            // Validasi client-side
            const validationErrors = Validator.validateForm(formData);
            
            // Tampilkan error validasi jika ada
            if (Object.keys(validationErrors).length > 0) {
                FormManager.clearValidationErrors();
                AlertManager.hideAll();
                
                for (const [field, message] of Object.entries(validationErrors)) {
                    FormManager.showFieldError(field, message);
                }
                
                AlertManager.showError('Mohon perbaiki kesalahan pada form');
                return;
            }

            // Sembunyikan alert dan set loading
            AlertManager.hideAll();
            FormManager.setLoading(true);

            // Kirim request ke server
            const result = await ApiHandler.changePassword(formData);

            // Handle response sukses
            if (result.success) {
                AlertManager.showSuccess(result.message || 'Password berhasil diubah!');
                FormManager.reset();
                
                // Auto close modal setelah 2 detik
                setTimeout(() => {
                    ModalManager.close();
                }, 2000);

                // Dispatch custom event untuk notifikasi
                document.dispatchEvent(new CustomEvent('passwordChanged', {
                    detail: { message: result.message }
                }));
            } else {
                AlertManager.showError(result.message || 'Terjadi kesalahan saat mengubah password');
            }

        } catch (error) {
            console.error('Submit error:', error);
            AlertManager.showError('Terjadi kesalahan jaringan. Silakan coba lagi.');
        } finally {
            FormManager.setLoading(false);
        }
    }
};

// ===== GLOBAL FUNCTIONS (untuk dipanggil dari HTML) =====
function openPasswordModal() {
    ModalManager.open();
}

function closePasswordModal() {
    ModalManager.close();
}

function toggleDropdown() {
    PasswordManager.toggleDropdown();
}

// ===== AUTO INITIALIZATION =====
document.addEventListener('DOMContentLoaded', function() {
    // Cek apakah CSRF token tersedia
    if (!PasswordConfig.csrfToken) {
        console.warn('CSRF token tidak ditemukan. Pastikan meta tag csrf-token ada di halaman.');
    }

    // Initialize password manager
    PasswordManager.init();
    
    console.log('Password Manager siap digunakan!');
});

// ===== EXPORT UNTUK TESTING =====
if (typeof window !== 'undefined') {
    window.PasswordManager = PasswordManager;
    window.PasswordConfig = PasswordConfig;
}