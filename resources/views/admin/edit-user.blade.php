@extends('layouts.dashboard')

@section('title', 'Edit User - SIMAKTI')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/edit-user.css') }}">
@endpush

@section('content')
<!-- Header Section -->
<div class="page-header">
    <h1 class="h2 page-title">Edit User</h1>
</div>

<!-- Button Section -->
<div class="button-section">
    <a href="{{ route('admin.users') }}" class="btn-custom-green">
        <i class="fas fa-arrow-left me-1"></i>Kembali
    </a>
</div>

<!-- Form Container -->
<div class="form-container">
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Edit User</h5>
                </div>
                <div class="card-body">
                    <!-- Form Update User -->
                    <form method="POST" action="{{ route('admin.users.update', $user) }}" id="updateUserForm">
                        @csrf
                        @method('PUT')
                        
                        <!-- NIP/NIM Field -->
                        <div class="mb-3">
                            <label for="nip_nim" class="form-label">
                                NIP/NIM <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control @error('nip_nim') is-invalid @enderror" 
                                   id="nip_nim" name="nip_nim" value="{{ old('nip_nim', $user->nip_nim) }}" 
                                   placeholder="Masukkan NIP/NIM" required>
                            @error('nip_nim')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <!-- Nama Lengkap Field -->
                        <div class="mb-3">
                            <label for="name" class="form-label">
                                Nama Lengkap <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" 
                                   id="name" name="name" value="{{ old('name', $user->name) }}" 
                                   placeholder="Masukkan nama lengkap" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Email Field -->
                        <div class="mb-3">
                            <label for="email" class="form-label">
                                Email <span class="text-danger">*</span>
                            </label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" 
                                   id="email" name="email" value="{{ old('email', $user->email) }}" 
                                   placeholder="contoh@unri.ac.id">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                         <div class="mb-3">
                            <label for="role" class="form-label">
                                Jabatan <span class="text-danger">*</span>
                            </label>
                            <select class="form-select @error('role') is-invalid @enderror" 
                                    id="role" name="role" required>
                                <option value="">-- Pilih Jabatan --</option>
                                <option value="koordinator_prodi" {{ old('role', $user->role) == 'koordinator_prodi' ? 'selected' : '' }}>
                                    Koordinator Prodi
                                </option>
                                <option value="ketua_tim_akreditasi" {{ old('role', $user->role) == 'ketua_tim_akreditasi' ? 'selected' : '' }}>
                                    Ketua Tim Akreditasi
                                </option>
                                <option value="anggota_tim_akreditasi" {{ old('role', $user->role) == 'anggota_tim_akreditasi' ? 'selected' : '' }}>
                                    Anggota Tim Akreditasi
                                </option>
                            </select>
                            @error('role')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                    </form>

                    <!-- Button Container - Reset Password dan Update User sejajar -->
                    <div class="button-container">
                        <button type="button" class="btn btn-warning" onclick="confirmReset()">
                            <i></i>Reset Kata Sandi
                        </button>
                        
                        <button type="button" class="btn btn-success" onclick="confirmUpdate()">
                            <i></i>Update User
                        </button>
                    </div>

                    <!-- Hidden Reset Password Form -->
                    <form action="{{ route('admin.users.reset', $user) }}" 
                          method="POST" id="resetPasswordForm" style="display: none;">
                        @csrf
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Tampilkan SweetAlert untuk success messages
    @if(session('success'))
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: '{{ session('success') }}',
            position: 'center',
            showConfirmButton: true,
            confirmButtonText: 'OK',
            confirmButtonColor: '#28a745',
            timer: 5000,
            timerProgressBar: true,
            customClass: {
                popup: 'swal2-popup-center',
                title: 'swal2-title-success',
                content: 'swal2-content-success'
            }
        });
    @endif

    // Tampilkan SweetAlert untuk error messages
    @if(session('error'))
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: '{{ session('error') }}',
            position: 'center',
            showConfirmButton: true,
            confirmButtonText: 'OK',
            confirmButtonColor: '#dc3545',
            customClass: {
                popup: 'swal2-popup-center',
                title: 'swal2-title-error',
                content: 'swal2-content-error'
            }
        });
    @endif
});

// Konfirmasi Update User
function confirmUpdate() {
    Swal.fire({
        title: 'Apakah Anda Yakin?',
        text: 'Jika belum, silahkan cek kembali Data yang akan Anda Kirim',
        icon: 'question',
        showCancelButton: true,
        cancelButtonText: 'Tidak',
        confirmButtonText: 'Kirim',
        reverseButtons: true,
        cancelButtonColor: '#6c757d',
        confirmButtonColor: '#28a745',
        customClass: {
            actions: 'swal2-actions-custom'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // Tampilkan loading
            Swal.fire({
                title: 'Mengupdate User...',
                text: 'Mohon tunggu sebentar',
                allowOutsideClick: false,
                showConfirmButton: false,
                willOpen: () => {
                    Swal.showLoading();
                }
            });
            
            document.getElementById('updateUserForm').submit();
        }
    });
}

function confirmReset() {
    Swal.fire({
        title: 'Apakah Anda Yakin?',
        text: 'Kata sandi user "{{ $user->name }}" akan direset ke default. Jika belum, silahkan cek kembali Data yang akan Anda Kirim',
        icon: 'warning',
        showCancelButton: true,
        cancelButtonText: 'Tidak',
        confirmButtonText: 'Kirim',
        reverseButtons: true,
        cancelButtonColor: '#6c757d',
        confirmButtonColor: '#28a745',
        customClass: {
            actions: 'swal2-actions-custom'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // Tampilkan loading
            Swal.fire({
                title: 'Mereset Kata Sandi...',
                text: 'Mohon tunggu sebentar',
                allowOutsideClick: false,
                showConfirmButton: false,
                willOpen: () => {
                    Swal.showLoading();
                }
            });
            
            document.getElementById('resetPasswordForm').submit();
        }
    });
}
</script>
@endpush
@endsection