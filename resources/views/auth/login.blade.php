<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SIMAKTI</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Login CSS -->
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="login-container d-flex align-items-center justify-content-center">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-lg-10 col-xl-10">
                    <!-- Login Card -->
                    <div class="login-card card border-0">
                        <div class="card-body p-0">
                            <div class="row g-0">
                                <!-- Left Banner Section with Photo -->
                                <div class="col-lg-7 left-banner d-flex align-items-center justify-content-center text-white" 
                                     style="background-image: url('{{ asset('welcome.png') }}');">
                                </div>
                                
                                <!-- Login Form Section -->
                                <div class="col-lg-5 login-form-section">
                                    <!-- Brand Header -->
                                    <div class="logo-container">
                                        <img src="{{ asset('logo.png') }}" alt="Logo UNRI" class="brand-logo">
                                        <!-- Border hijau pemisah -->
                                        <div class="logo-divider"></div>
                                        <div class="brand-text">
                                            <h5 class="mb-1">Sistem Manajemen Dokumen Akreditasi Teknik Informatika</h5>
                                        </div>
                                    </div>

                                    <!-- Alert Messages -->
                                    @if(session('error'))
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            {{ session('error') }}
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    @endif

                                    <!-- Login Form dengan Floating Labels -->
                                    <form method="POST" action="{{ route('login') }}">
                                        @csrf
                                        
                                        <!-- NIP/NIM Field dengan Floating Label -->
                                        <div class="mb-3">
                                            <div class="floating-label-container">
                                                <input type="text" class="form-control floating-input @error('nip_nim') is-invalid @enderror" 
                                                    id="nip_nim" name="nip_nim" value="{{ old('nip_nim') }}" required>
                                                <label for="nip_nim" class="floating-label">
                                                    NIP/NIM <span class="text-danger">*</span>
                                                </label>
                                                @error('nip_nim')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>

                                        <!-- Password Field dengan Floating Label -->
                                        <div class="mb-3">
                                            <div class="floating-label-container password-container">
                                                <input type="password" class="form-control floating-input @error('password') is-invalid @enderror" 
                                                    id="password" name="password" required>
                                                <label for="password" class="floating-label">
                                                    Password <span class="text-danger">*</span>
                                                </label>
                                                <button type="button" class="password-toggle" onclick="togglePassword()">
                                                    <i class="fas fa-eye" id="toggleIcon"></i>
                                                </button>
                                                @error('password')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>

                                        <button type="submit" class="btn btn-success w-100 py-2">Masuk</button>
                                        
                                        <div class="text-center">
                                            <small class="text-muted">
                                                Belum Punya Akun atau Lupa Password<br>
                                                (Hubungi Admin Prodi)
                                            </small>
                                        </div>
                                    </form>

                                    <!-- Footer -->
                                    <hr class="my-3">

                                    <div class="text-center footer-text">
                                        <small>
                                            Dibangun oleh:<br>
                                            <a href="#" target="_blank" class="prodi-link">SITI JUHISA</a><br>
                                            <span class="copyright-text">2025 © SIMAKTI FT UNRI</span> <!-- TAMBAH class ini -->
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- JavaScript untuk Floating Labels dan Password Toggle -->
    <script>
        // Floating Label Functionality - IMPROVED
        function initFloatingLabels() {
            const floatingInputs = document.querySelectorAll('.floating-input');
            
            floatingInputs.forEach(input => {
                const container = input.closest('.floating-label-container');
                const label = container.querySelector('.floating-label');
                
                if (!label) return; // Skip jika tidak ada label
                
                // Check initial state saat load
                checkFloatingState(input, label);
                
                // Focus event - paksa label naik
                input.addEventListener('focus', function() {
                    container.classList.add('focused');
                    label.classList.add('active');
                    console.log('Focus: Label should be active'); // Debug
                });
                
                // Blur event - cek apakah perlu turun
                input.addEventListener('blur', function() {
                    container.classList.remove('focused');
                    checkFloatingState(this, label);
                });
                
                // Input event - realtime check saat typing
                input.addEventListener('input', function() {
                    checkFloatingState(this, label);
                });
                
                // Keyup event - additional check
                input.addEventListener('keyup', function() {
                    checkFloatingState(this, label);
                });
            });
        }
        
        function checkFloatingState(input, label) {
            const hasValue = input.value.trim() !== '';
            
            if (hasValue) {
                label.classList.add('active');
                console.log('Has value: Label active'); // Debug
            } else {
                label.classList.remove('active');
                console.log('No value: Label inactive'); // Debug
            }
        }
        
        // Password Toggle Functionality
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.className = 'fas fa-eye-slash';
            } else {
                passwordField.type = 'password';
                toggleIcon.className = 'fas fa-eye';
            }
        }
        
        // Initialize when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded, initializing floating labels'); // Debug
            initFloatingLabels();
            
            // Force check pada page load untuk browser autofill
            setTimeout(() => {
                const inputs = document.querySelectorAll('.floating-input');
                inputs.forEach(input => {
                    const container = input.closest('.floating-label-container');
                    const label = container.querySelector('.floating-label');
                    if (label) {
                        checkFloatingState(input, label);
                    }
                });
            }, 100);
        });
    </script>
</body>
</html>