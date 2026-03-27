@extends('layouts.dashboard')

@section('title', 'Dashboard - SIMAKTI')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/user/user-dashboard.css') }}">
@endpush

@section('content')
{{-- Dashboard Header --}}
<div class="dashboard-header">
    <h1>Progress Akreditasi</h1>
</div>

{{-- Statistics Cards --}}
<div class="stats-container">
    <div class="stats-card card bg-success text-white">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <div>
                    <h4 class="card-title">{{ $statistikDokumen['uploaded'] ?? 0 }}</h4>
                    <p class="card-text">Dokumen Terunggah</p>
                </div>
                <div class="align-self-center">
                    <i class="fas fa-check-circle fa-2x"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="stats-card card bg-info text-white">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <div>
                    <h4 class="card-title">{{ $statistikDokumen['persentase'] ?? 0 }}%</h4>
                    <p class="card-text">persentase Kelengkapan</p>
                </div>
                <div class="align-self-center">
                    <i class="fas fa-chart-pie fa-2x"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="stats-card card bg-danger text-white">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <div>
                    <h4 class="card-title">{{ $statistikDokumen['missing'] ?? 0 }}</h4>
                    <p class="card-text">Belum Diunggah</p>
                </div>
                <div class="align-self-center">
                    <i class="fas fa-exclamation-triangle fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Standar Akreditasi Section --}}
<div class="standar-section">
    <h2><i></i>Standar Akreditasi</h2>

    {{-- Standar Cards Grid --}}
    <div class="row">
        @foreach($daftarStandar as $nomor => $standar)
            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                <div class="card standar-card gradient-{{ $standar['color'] ?? 'blue' }}">
                    <div class="card-body">
                        <div class="card-content">
                            <h5 class="card-title">{{ $standar['nama'] ?? "Standar {$nomor}" }}</h5>
                            <p class="card-text">{{ $standar['subtitle'] ?? 'Deskripsi tidak tersedia' }}</p>
                        </div>

                        <div class="d-flex justify-content-end align-items-end">
                            {{-- Link button tetap sama --}}
                            @if(isset($standar['id']) && $standar['id'])
                                <a href="{{ route('shared.standar.detail', $standar['id']) }}"
                                class="btn btn-circle"
                                title="Lihat detail {{ $standar['nama'] ?? 'Standar ' . $nomor }}">
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            @else
                                <a href="{{ route('shared.standar.detail', $nomor) }}"
                                class="btn btn-circle"
                                title="Lihat detail Standar {{ $nomor }}">
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Animate stat numbers
    const statNumbers = document.querySelectorAll('.stats-card .card-title');

    statNumbers.forEach(stat => {
        const text = stat.textContent;
        const finalNumber = parseInt(text.replace('%', ''));
        const isPercentage = text.includes('%');

        if (!isNaN(finalNumber)) {
            let currentNumber = 0;
            const increment = finalNumber / 50;

            const timer = setInterval(() => {
                currentNumber += increment;
                if (currentNumber >= finalNumber) {
                    stat.textContent = finalNumber + (isPercentage ? '%' : '');
                    clearInterval(timer);
                } else {
                    stat.textContent = Math.floor(currentNumber) + (isPercentage ? '%' : '');
                }
            }, 30);
        }
    });

    // ✅ Debug untuk memastikan button berfungsi
    const buttons = document.querySelectorAll('.btn-circle');
    console.log(`Found ${buttons.length} buttons`);

    buttons.forEach((button, index) => {
        console.log(`Button ${index + 1}: ${button.href}`);

        button.addEventListener('click', function(e) {
            console.log(`Button ${index + 1} clicked! Going to: ${this.href}`);

            // Cek apakah href valid
            if (!this.href || this.href === '#' || this.href.endsWith('#')) {
                e.preventDefault();
                console.error('Invalid href:', this.href);
                alert('Link tidak valid. Debug: ' + this.href);
                return false;
            }
        });
    });

    // ✅ Test keyboard navigation
    buttons.forEach(button => {
        button.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.click();
            }
        });
    });
});
</script>
@endpush