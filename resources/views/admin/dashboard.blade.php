@extends('layouts.dashboard')

@section('title', 'Admin Dashboard - SIMAKTI')

{{-- Push CSS file terpisah --}}
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/admin-dashboard.css') }}">
@endpush

@section('content')
<!-- Dashboard Header - Sejajar dengan Logo -->
<div class="dashboard-header">
    <h1>Dashboard Admin</h1>
</div>

<!-- Statistics Cards - Center Layout -->
<div class="stats-container">
    <div class="stats-card card bg-primary text-white">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <div>
                    <h4 class="card-title">{{ $totalUsers}}</h4>
                    <p class="card-text">Total User</p>
                </div>
                <div class="align-self-center">
                    <i class="fas fa-users fa-2x"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="stats-card card bg-warning text-white">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <div>
                    <h4 class="card-title">9</h4>
                    <p class="card-text">Standar Akreditasi</p>
                </div>
                <div class="align-self-center">
                    <i class="fas fa-clipboard-list fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Management Cards -->
<div class="management-card card">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i></i>Pengelolaan Sistem
        </h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <a href="{{ route('admin.users') }}" class="management-btn btn btn-outline-primary w-100">
                    <i class="fas fa-users fa-2x"></i>
                    <strong>Kelola User</strong>
                    <small>Tambah, edit, hapus user</small>
                </a>
            </div>
            <div class="col-md-6 mb-3">
                <a href="{{ route('admin.monitor-standar.index') }}" class="management-btn btn btn-outline-success w-100">
                    <i class="fas fa-clipboard-check fa-2x"></i>
                    <strong>Monitor Standar</strong>
                    <small>Pantau progress standar akreditasi</small>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection