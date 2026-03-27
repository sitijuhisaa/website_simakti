@extends('layouts.dashboard')

@section('title', 'Tambah User - SIMAKTI')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/create-user.css') }}">
@endpush

@section('content')
<!-- Header Section - Sejajar dengan navbar -->
<div class="page-header">
    <h1 class="h2 page-title">Tambah User</h1>
</div>

<!-- Button Section - Dibawah border bottom -->
<div class="button-section">
    <a href="{{ route('admin.users') }}" class="btn-custom-green">
        <i class="fas fa-arrow-left me-1"></i>Kembali
    </a>
</div>

<!-- Form Container -->
<div class="form-container">
    <div class="row justify-content">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i></i>Formulir Tambah User
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.users.store') }}">
                        @csrf

                        <!-- NIP/NIM Field -->
                        <div class="mb-3">
                            <label for="nip_nim" class="form-label">
                                NIP/NIM <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control @error('nip_nim') is-invalid @enderror"
                                   id="nip_nim" name="nip_nim" value="{{ old('nip_nim') }}"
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
                                   id="name" name="name" value="{{ old('name') }}"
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
                                   id="email" name="email" value="{{ old('email') }}"
                                   placeholder="contoh@unri.ac.id">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Jabatan Field -->
                        <div class="mb-3">
                            <label for="role" class="form-label">
                                Jabatan<span class="text-danger">*</span>
                            </label>
                            <select class="form-select @error('role') is-invalid @enderror"
                                    id="role" name="role" required>
                                <option value="">-- Pilih Jabatan --</option>
                                <option value="koordinator_prodi" {{ old('role') == 'koordinator_prodi' ? 'selected' : '' }}>
                                    Koordinator Prodi
                                </option>
                                <option value="ketua_tim_akreditasi" {{ old('role') == 'ketua_tim_akreditasi' ? 'selected' : '' }}>
                                    Ketua Tim Akreditasi
                                </option>
                                <option value="anggota_tim_akreditasi" {{ old('role') == 'anggota_tim_akreditasi' ? 'selected' : '' }}>
                                    Anggota Tim Akreditasi
                                </option>
                            </select>
                            @error('role')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Button Container -->
                        <div class="button-container">
                            <button type="submit" class="btn-custom-green">
                                <i></i>Simpan User
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection