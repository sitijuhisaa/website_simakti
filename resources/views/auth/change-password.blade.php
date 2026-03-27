@extends('layouts.dashboard')

@section('title', 'Ubah Password - SIMAKTI')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/ubah-password.css') }}">
@endpush

@section('content')
<!-- Header Section -->
<div class="page-header">
    <h1 class="h2 page-title">Ubah Password</h1>
</div>

<!-- Form Container -->
<div class="form-container">
    <div class="row justify-content-start">
        <div class="col-lg-10 col-md-11 col-sm-12">
            @if(session('success'))
                <!-- Success Modal -->
                <div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-body text-center">
                                <div class="success-icon mb-3">
                                    <i class="fas fa-check-circle" style="font-size: 4rem; color: #28a745;"></i>
                                </div>
                                <h4 class="text-success mb-3">Berhasil!</h4>
                                <p class="mb-4">{{ session('success') }}</p>
                                <button type="button" class="btn btn-success" id="successModalBtn">
                                    OK
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    {{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Card Container -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-lock me-2"></i>Ubah Password Akun
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Form Ubah Password - DIPERBAIKI: route action untuk POST -->
                    <form method="POST" action="{{ route('password.update') }}" id="changePasswordForm">
                        @csrf
                        
                        <!-- Password Saat Ini Field -->
                        <div class="row">
                            <div class="col-lg-6 mb-3">
                                <label for="current_password" class="form-label">
                                    Password Saat Ini <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password" 
                                           class="form-control @error('current_password') is-invalid @enderror" 
                                           id="current_password" 
                                           name="current_password" 
                                           placeholder="Masukkan password saat ini"
                                           required>
                                    @error('current_password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Password Baru Field -->
                        <div class="row">
                            <div class="col-lg-6 mb-3">
                                <label for="password" class="form-label">
                                    Password Baru <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password" 
                                           class="form-control @error('password') is-invalid @enderror" 
                                           id="password" 
                                           name="password" 
                                           placeholder="Masukkan password baru"
                                           minlength="6"
                                           required>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Konfirmasi Password Field -->
                        <div class="row">
                            <div class="col-lg-6 mb-3">
                                <label for="password_confirmation" class="form-label">
                                    Konfirmasi Password Baru <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password" 
                                           class="form-control" 
                                           id="password_confirmation" 
                                           name="password_confirmation" 
                                           placeholder="Konfirmasi password baru"
                                           minlength="6"
                                           required>
                                </div>
                            </div>
                        </div>

                        <!-- Button Container - Positioned to the right with spacing -->
                        <div class="row mt-4">
                            <div class="col-lg-6">
                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-success btn-sm" id="submitBtn">
                                        <i></i>Ubah Password
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show success modal if session success exists
    @if(session('success'))
        var successModal = new bootstrap.Modal(document.getElementById('successModal'));
        successModal.show();
        
        // Handle OK button click
        document.getElementById('successModalBtn').addEventListener('click', function() {
            // Redirect to dashboard
            window.location.href = "{{ route('dashboard') }}";
        });
    @endif
    
    // Handle form submission
    document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
        var submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Mengubah Password...';
    });
});
</script>
@endpush
@endsection