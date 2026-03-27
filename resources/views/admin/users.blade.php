@extends('layouts.dashboard')

@section('title', 'User - SIMAKTI')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/users.css') }}">
@endpush

@section('content')
<div class="header-section">
    <h1 class="h2 header-title">Kelola User</h1>
</div>

<!-- Bagian Tombol -->
<div class="button-section">
    <a href="{{ route('admin.users.create') }}" class="btn-custom-green">
        <i class="fas fa-plus me-2"></i>User
    </a>
</div>

<!-- Kontainer Card untuk Tabel dengan Filter -->
<div class="kelolauser-container">
    
    <!-- Filter dan Search Section -->
    <div class="filter-search-section">
        <div class="filter-controls">
            <!-- Filter Tampilkan -->
            <div class="filter-group">
                <label class="filter-label">Tampilkan</label>
                <select class="filter-select" id="entriesPerPage">
                    <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                    <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                    <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                </select>
                <span class="entries-text">entri</span>
            </div>
            
            <!-- Search Box -->
            <div class="search-group">
                <label class="search-label">Cari</label>
                <div class="search-input-container">
                    <input type="text" 
                           class="search-input" 
                           id="searchInput" 
                           value="{{ request('search') }}">
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel -->
    <div class="table-responsive">
        <table class="table mb-0" id="usersTable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>NIP</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Jabatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $index => $user)
                    <tr>
                        <td>{{ $users->firstItem() + $index }}</td>
                        <td>{{ $user->nip_nim }}</td>
                        <td><strong>{{ $user->name }}</strong></td>
                        <td>{{ $user->email ?? '-' }}</td>
                        <td>
                            @if($user->role == 'koordinator_prodi')
                                <span class="badge-koordinator">Koordinator Prodi</span>
                            @elseif($user->role == 'ketua_tim_akreditasi')
                                <span class="badge-dosen">Ketua Tim Akreditasi</span>
                            @elseif($user->role == 'anggota_tim_akreditasi')
                                <span class="badge-dosen">Anggota Tim Akreditasi</span>
                            @else
                                <span class="badge-default">{{ ucfirst(str_replace('_', ' ', $user->role)) }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="action-buttons">
                                <!-- Tombol Edit -->
                                <a href="{{ route('admin.users.edit', $user) }}" 
                                    class="btn-action-cyan" 
                                    title="Edit User">
                                    <i class="fas fa-edit"></i>
                                </a>

                                <!-- Tombol Hapus -->
                                <button type="button" 
                                        class="btn-action-red" 
                                        title="Hapus User"
                                        onclick="confirmDelete({{ $user->id }}, '{{ $user->name }}')">
                                    <i class="fas fa-trash"></i>
                                </button>
                                
                                <!-- Form Delete Tersembunyi -->  
                                <form id="delete-form-{{ $user->id }}" 
                                    action="{{ route('admin.users.delete', $user) }}" 
                                    method="POST" style="display: none;">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="empty-row">
                        <td colspan="6">
                            <div class="py-4 text-center">
                                <i class="fas fa-users fa-2x text-muted mb-2"></i>
                                <p class="text-muted mb-0">Tidak ditemukan data yang sesuai</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <!-- GANTI bagian pagination yang lama -->
    <div class="pagination-wrapper">
        <div class="pagination-container">
            <div class="pagination-info-left">
                Menampilkan {{ $users->firstItem() ?? 0 }} sampai {{ $users->lastItem() ?? 0 }} dari {{ $users->total() }} entri
            </div>
            
            <div class="pagination-controls">
                @if($users->onFirstPage())
                    <span class="pagination-btn disabled">Sebelumnya</span>
                @else
                    <a href="{{ $users->previousPageUrl() }}" class="pagination-btn">Sebelumnya</a>
                @endif
                
                {{-- Current Page Info --}}
                <span class="pagination-current">{{ $users->currentPage() }}</span>
                
                {{-- Next Button --}}
                @if($users->hasMorePages())
                    <a href="{{ $users->nextPageUrl() }}" class="pagination-btn">Selanjutnya</a>
                @else
                    <span class="pagination-btn disabled">Selanjutnya</span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Search functionality
    let searchTimeout;
    const searchInput = $('#searchInput');
    const clearButton = $('#clearSearch');
    const searchInfo = $('#searchInfo');
    const searchInfoText = $('#searchInfoText');
    
    // Show/hide clear button
    function toggleClearButton() {
        if (searchInput.val().length > 0) {
            clearButton.show();
        } else {
            clearButton.hide();
            searchInfo.hide();
        }
    }
    
    // Perform search
    function performSearch() {
        const searchTerm = searchInput.val().trim();
        const perPage = $('#entriesPerPage').val();
        
        // Build URL with parameters
        const url = new URL(window.location.href);
        url.searchParams.delete('page'); // Reset pagination saat search/filter
        
        if (searchTerm) {
            url.searchParams.set('search', searchTerm);
            searchInfoText.text(`Mencari: "${searchTerm}"`);
            searchInfo.show();
        } else {
            url.searchParams.delete('search');
            searchInfo.hide();
        }
        
        url.searchParams.set('per_page', perPage);
        window.location.href = url.toString();
    }
    
    // Search input events
    searchInput.on('input', function() {
        toggleClearButton();
        
        // Clear previous timeout
        clearTimeout(searchTimeout);
        
        // Set new timeout for search
        searchTimeout = setTimeout(function() {
            performSearch();
        }, 800); // Delay 800ms
    });
    
    // Enter key search
    searchInput.on('keypress', function(e) {
        if (e.which === 13) { // Enter key
            clearTimeout(searchTimeout);
            performSearch();
        }
    });
    
    // Clear search
    clearButton.on('click', function() {
        searchInput.val('');
        toggleClearButton();
        performSearch();
    });
    
    // Entries per page change
    $('#entriesPerPage').on('change', function() {
        performSearch();
    });
    
    // Initialize clear button state
    toggleClearButton();
    
    // Show search info if there's an active search
    @if(request('search'))
        searchInfoText.text('Mencari: "{{ request('search') }}"');
        searchInfo.show();
    @endif
    
    // Success/Error messages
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

    @if(session('warning'))
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan!',
            text: '{{ session('warning') }}',
            position: 'center',
            showConfirmButton: true,
            confirmButtonText: 'OK',
            confirmButtonColor: '#ffc107',
            customClass: {
                popup: 'swal2-popup-center'
            }
        });
    @endif
});

// Fungsi konfirmasi delete
function confirmDelete(userId, userName) {
    Swal.fire({
        title: 'Apakah Anda Yakin?',
        text: 'Akan menghapus user "' + userName + '". Data yang telah dihapus tidak dapat dikembalikan',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        customClass: {
            popup: 'swal2-popup-center'
        },
        scrollbarPadding: false,
        heightAuto: false
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('delete-form-' + userId).submit();
        }
    });
}
</script>
@endpush