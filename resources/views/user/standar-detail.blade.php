@extends('layouts.dashboard')

@section('title', 'Detail Standar - SIMAKTI')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/user/detail-standar.css') }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
{{-- Header Detail Standar --}}
<div class="detail-header">
    <h1>Rincian Standar</h1>
</div>

{{-- Button Kembali --}}
<div class="back-button-section">
    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-back">
        <i class="fas fa-arrow-left me-2"></i>Kembali
    </a>
</div>

{{-- Card Informasi Detail Standar --}}
<div class="standar-info-card">
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i></i>Informasi {{ $standar->kategori_display ?? $standar->nama_standar ?? 'Standar' }}
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-lg-6">
                    <div class="info-item">
                        <strong>Nama Standar</strong>
                        <div>{{ $standar->nama_standar ?? ($standar->kategori_display ?? 'Standar') }}</div>
                    </div>
                    <div class="info-item">
                        <strong>Kategori</strong>
                        <div>{{ $standar->kategori_display ?? $standar->kategori ?? 'Standar' }}</div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="info-item">
                        <strong>Status</strong>
                        <div>{{ $standar->status ?? 'Belum Upload' }}</div>
                    </div>
                    <div class="info-item">
                        <strong>Progress</strong>
                        <div>
                            <span class="text-muted progress-percentage">{{ $statistik['percentage'] ?? 0 }}%</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <div class="info-item">
                        <strong>Deskripsi</strong>
                        <div class="mt-2">{{ $standar->deskripsi ?? 'Tidak ada deskripsi' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Template Checklist Section --}}
@if($hasTemplates && !empty($documentChecklist) && count($documentChecklist) > 0)
<div class="checklist-table-card">
    <div class="card">
        <div class="card-header-tabs">
            <div class="tab-navigation-inside">
                <span class="tab-button-clean active">
                    <i></i>
                    Dokumen Wajib
                    <span class="tab-count">({{ collect($documentChecklist)->where('status.show_upload', false)->count() }}/{{ count($documentChecklist) }})</span>
                </span>
            </div>
        </div>

        <div class="card-body">
            <div class="template-checklist-container">
                <ul class="template-checklist-list" id="template-checklist-list">
                    @forelse($documentChecklist as $index => $template)
                        <li class="template-checklist-item" data-template-id="{{ $template['id'] ?? 'unknown' }}">
                            <div class="template-item-number">{{ $index + 1 }}</div>

                            <div class="template-item-content">
                                <div class="template-item-info">
                                    <h6 class="template-item-title">
                                        {{ $template['nama_dokumen'] ?? 'Nama tidak tersedia' }}
                                    </h6>

                                    @if(isset($template['deskripsi']) && $template['deskripsi'])
                                        <p class="template-item-description">{{ $template['deskripsi'] }}</p>
                                    @endif
                                </div>

                                <div class="template-item-actions">
                                    @if(isset($template['status']) && isset($template['status']['show_upload']) && $template['status']['show_upload'])
                                        <div class="template-action-buttons">
                                            <button type="button"
                                                    class="template-action-btn upload-btn upload-template-btn"
                                                    data-template-id="{{ $template['id'] ?? 'unknown' }}"
                                                    data-template-name="{{ $template['nama_dokumen'] ?? 'Unknown' }}"
                                                    data-required-name="{{ $template['upload_info']['required_name'] ?? 'unknown' }}"
                                                    data-allowed-extensions="{{ isset($template['upload_info']['allowed_extensions']) ? implode(',', $template['upload_info']['allowed_extensions']) : 'pdf' }}"
                                                    title="Upload {{ $template['nama_dokumen'] ?? 'dokumen' }}"
                                                    data-bs-toggle="tooltip">
                                                <i class="fas fa-upload" style="color: white !important;"></i>
                                            </button>
                                        </div>
                                    @else
                                        <div class="template-action-buttons">
                                            <a href="{{ route('shared.document.detail', $template['document_id'] ?? '#') }}"
                                            class="btn btn-info-solid btn-action"
                                            title="Detail"
                                            data-bs-toggle="tooltip">
                                                <i class="fas fa-info-circle"></i>
                                            </a>

                                            <button type="button"
                                                    class="btn btn-primary-solid btn-action btn-share-document"
                                                    title="Bagikan"
                                                    data-bs-toggle="tooltip"
                                                    data-document-id="{{ $template['document_id'] ?? '' }}"
                                                    onclick="shareDocument(this)">
                                                <i class="fas fa-share"></i>
                                            </button>

                                            <button type="button"
                                                    class="btn btn-danger-solid btn-action"
                                                    title="Hapus"
                                                    data-bs-toggle="tooltip"
                                                    data-document-id="{{ $template['document_id'] ?? '' }}"
                                                    onclick="deleteDocument(this)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="template-empty-state">
                            <i class="fas fa-folder-open"></i>
                            <h6>Tidak ada template dokumen</h6>
                            <p>Template dokumen yang diperlukan akan ditampilkan di sini</p>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endif

{{-- Header Dokumen Standar --}}
<div class="dokumen-header">
    <h2>Dokumen Pelengkap</h2>
</div>

{{-- Button Tambah Dokumen --}}
<div class="add-document-section">
    @if(isset($standar) && $standar->id)
        <a href="{{ route('shared.document.create.for.standar', $standar->id) }}" class="btn btn-success btn-add-document">
            <i class="fas fa-plus me-2"></i>Dokumen
        </a>
    @else
        <p class="text-danger">Error: Standar ID tidak tersedia</p>
    @endif
</div>

{{-- Card Daftar Dokumen --}}
<div class="documents-table-card">
    <div class="card">
        <div class="card-body">
            <div class="table-controls-clean">
                <div class="controls-grid">
                    <div class="left-controls">
                        <label for="entriesSelect" class="form-label me-2 mb-0 fw-bold">Tampilkan</label>
                        <select class="form-select form-select-sm me-2" id="entriesSelect">
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="150">150</option>
                            <option value="200">200</option>
                        </select>
                        <span class="me-3">entri</span>
                    </div>
                   <div class="right-controls">
                        <div class="search-box">
                            <label for="searchInput" class="form-label me-2 mb-0 fw-bold">Cari</label>
                            <input type="text"
                                class="form-control form-control-sm"
                                id="searchInput"
                                title="Ketik untuk mencari dokumen">
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>Nama Dokumen</th>
                            <th>Tanggal</th>
                            <th>Uploader</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($documents as $index => $document)
                        <tr data-document-id="{{ $document->id }}">
                            <td><span>{{ $loop->iteration }}</span></td>
                            <td>
                                <div class="document-name">
                                    {{ $document->display_name ?? $document->nama_dokumen ?? 'Nama tidak tersedia' }}
                                </div>
                            </td>
                            <td>
                                @if(isset($document->uploaded_at) && $document->uploaded_at)
                                    <span class="text-muted">
                                        {{ $document->uploaded_at->locale('id')->isoFormat('dddd, DD MMMM YYYY') }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="text-muted">{{ $document->uploader_name ?? 'System' }}</span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="{{ route('shared.document.detail', $document->id) }}"
                                    class="btn btn-info-solid btn-action"
                                    title="Detail"
                                    data-bs-toggle="tooltip">
                                        <i class="fas fa-info-circle"></i>
                                    </a>

                                    <button type="button"
                                            class="btn btn-primary-solid btn-action btn-share-document"
                                            title="Bagikan"
                                            data-bs-toggle="tooltip"
                                            data-document-id="{{ $document->id }}"
                                            onclick="shareDocument(this)">
                                        <i class="fas fa-share"></i>
                                    </button>

                                    <button type="button"
                                            class="btn btn-danger-solid btn-action"
                                            title="Hapus"
                                            data-bs-toggle="tooltip"
                                            data-document-id="{{ $document->id }}"
                                            onclick="deleteDocument(this)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-4">
                                <div class="empty-state">
                                    <h6 class="text-muted mb-0">Belum ada dokumen</h6>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="table-info mt-3" style="display: block !important; visibility: visible !important;">
                <div class="pagination-wrapper" style="display: flex !important; justify-content: space-between !important; align-items: center !important; visibility: visible !important;">
                    <div class="pagination-info">
                        Menampilkan <span id="showingStart">{{ isset($documents) && $documents->count() > 0 ? '1' : '0' }}</span>
                        sampai <span id="showingEnd">{{ isset($documents) ? min(10, $documents->count()) : '0' }}</span>
                        dari <span id="totalEntries">{{ isset($documents) ? $documents->count() : 0 }}</span> entri
                    </div>

                    <!-- Pagination Controls - SELALU tampil dengan inline styles -->
                    <nav aria-label="Document pagination" style="display: block !important; visibility: visible !important;">
                        <ul class="pagination pagination-custom-indo" id="documentPagination" style="display: flex !important; visibility: visible !important; margin: 0 !important;">
                            <li class="page-item disabled">
                                <span class="page-link">Sebelumnya</span>
                            </li>
                            <li class="page-item active">
                                <span class="page-link">1</span>
                            </li>
                            <li class="page-item disabled">
                                <span class="page-link">Selanjutnya</span>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Upload Template Modal --}}
<div class="modal fade" id="uploadTemplateModal" tabindex="-1" aria-labelledby="uploadTemplateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="uploadTemplateModalLabel">
                    <i></i>Form Dokumen Wajib
                </h5>
            </div>
            <form id="uploadTemplateForm" enctype="multipart/form-data">
                <div class="modal-body">
                    @csrf
                    <input type="hidden" id="template_id" name="template_id">

                    <div class="mb-3">
                        <label for="template_nama_dokumen" class="form-label">
                            Nama Dokumen <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="form-control"
                               id="template_nama_dokumen"
                               name="nama_dokumen"
                               placeholder="Masukkan nama dokumen"
                               required>
                        <div class="invalid-feedback" id="nama-dokumen-error"></div>
                    </div>

                    <div class="mb-3">
                        <label for="template_description" class="form-label">Deskripsi (Opsional)</label>
                        <textarea class="form-control"
                                  id="template_description"
                                  name="deskripsi"
                                  rows="3">
                        </textarea>
                    </div>

                    <fieldset class="mb-3">
                        <legend class="form-label">
                            Standar <span class="text-danger">*</span>
                        </legend>

                        <div class="multi-select-container">
                            <div class="multi-select-input" id="template_standar_input" tabindex="0"
                                role="combobox" aria-expanded="false" aria-haspopup="listbox"
                                aria-describedby="standar-error">
                                <span class="multi-select-placeholder">Pilih standar yang sesuai</span>
                                <i class="fas fa-chevron-down multi-select-arrow"></i>
                            </div>

                            <input type="hidden" id="template_standar" name="standar_id[]" required>

                            <div class="multi-select-dropdown hide" id="template_standar_dropdown"
                                role="listbox" aria-multiselectable="true">
                                <div class="multi-select-option multi-select-select-all"
                                    data-action="select-all" role="option">
                                    <strong>Pilih Semua</strong>
                                </div>

                                <div id="standar_options_container">
                                    <div class="multi-select-option" data-value="1" data-text="Standar 1">Standar 1</div>
                                    <div class="multi-select-option" data-value="2" data-text="Standar 2">Standar 2</div>
                                    <div class="multi-select-option" data-value="3" data-text="Standar 3">Standar 3</div>
                                    <div class="multi-select-option" data-value="4" data-text="Standar 4">Standar 4</div>
                                    <div class="multi-select-option" data-value="5" data-text="Standar 5">Standar 5</div>
                                    <div class="multi-select-option" data-value="6" data-text="Standar 6">Standar 6</div>
                                    <div class="multi-select-option" data-value="7" data-text="Standar 7">Standar 7</div>
                                    <div class="multi-select-option" data-value="8" data-text="Standar 8">Standar 8</div>
                                    <div class="multi-select-option" data-value="9" data-text="Standar 9">Standar 9</div>
                                </div>
                            </div>
                        </div>
                        <div class="invalid-feedback" id="standar-error"></div>
                    </fieldset>

                    <div class="mb-3">
                        <label for="template_file" class="form-label">
                            File Dokumen <small class="text-muted" style="font-weight: 400;">(Maks. 10 MB)</small>
                        </label>
                        <input type="file"
                               class="form-control"
                               id="template_file"
                               name="file"
                               accept=".pdf,.doc,.docx">
                        <div class="invalid-feedback" id="file-error"></div>
                    </div>

                    <div class="mb-3">
                        <label for="template_gdrive_link" class="form-label">
                            Link Google Drive <small class="text-muted" style="font-weight: 400;">(Opsional - Untuk file besar)</small>
                        </label>
                        <input type="url"
                            class="form-control"
                            id="template_gdrive_link"
                            name="gdrive_link"
                            placeholder="https://drive.google.com/...">
                        <div class="invalid-feedback" id="gdrive-link-error"></div>
                    </div>

                    <div id="upload-validation-messages" class="d-none">
                        <div class="alert alert-danger mb-0">
                            <h6 class="alert-heading">
                                <i class="fas fa-exclamation-triangle me-1"></i>
                                Terdapat kesalahan dalam form:
                            </h6>
                            <ul class="mb-0" id="validation-errors-list"></ul>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i></i>Batal
                    </button>
                    <button type="submit" class="btn btn-primary" id="upload-submit-btn">
                        <i></i>Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Delete Confirmation --}}
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center py-4">
                <div class="mb-3">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle"
                        style="width: 80px; height: 80px;">
                        <i class="fas fa-exclamation-triangle text-danger" style="font-size: 2.5rem;"></i>
                    </div>
                </div>

                <h4 class="text-danger fw-bold mb-3">Konfirmasi Hapus</h4>
                <p class="text-muted mb-4">
                    Apakah Anda yakin ingin menghapus dokumen ini?<br>
                    Tindakan ini tidak dapat dibatalkan.
                </p>

                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger px-4" id="confirmDeleteBtn">Hapus</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Success --}}
<div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center py-4">
                <div class="mb-3">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle"
                        style="width: 80px; height: 80px;">
                        <i class="fas fa-check text-success" style="font-size: 2.5rem;"></i>
                    </div>
                </div>

                <h4 class="text-success fw-bold mb-3">Berhasil!</h4>
                <p class="text-muted mb-4" id="successMessage">Dokumen berhasil dihapus</p>

                <button type="button"
                        class="btn px-4"
                        data-bs-dismiss="modal"
                        id="successOkBtn"
                        style="background-color: #28a745; border-color: #28a745; color: white;">
                    OK
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// ===== GLOBAL VARIABLES =====
let documentToDelete = null;
let currentPage = 1;
let itemsPerPage = 50;
let totalItems = 0;
let filteredItems = [];
let allTableRows = [];
let searchQuery = '';
let isSearchMode = false;

// Template upload variables
let currentTemplateId = null;
let templateValidationInfo = null;
let standarMultiSelect = null;

// ===== UTILITY FUNCTIONS =====
function getCurrentStandardId() {
    if (window.currentStandardId) {
        return window.currentStandardId;
    }

    const pathParts = window.location.pathname.split('/');
    for (let i = pathParts.length - 1; i >= 0; i--) {
        const part = pathParts[i];
        if (part && !isNaN(part) && parseInt(part) > 0) {
            window.currentStandardId = part;
            return part;
        }
    }

    const titleMatch = document.title.match(/Standar (\d+)/i);
    if (titleMatch) {
        window.currentStandardId = titleMatch[1];
        return titleMatch[1];
    }

    return null;
}

function getProgressColor(percentage) {
    if (percentage >= 80) return '#28a745';
    if (percentage >= 60) return '#ffc107';
    if (percentage >= 40) return '#fd7e14';
    return '#dc3545';
}

function deleteDocument(buttonElement) {
    const documentId = buttonElement.getAttribute('data-document-id');
    documentToDelete = documentId;

    const deleteModalElement = document.getElementById('deleteModal');
    if (!deleteModalElement) {
        if (confirm('Apakah Anda yakin ingin menghapus dokumen ini?')) {
            DocumentManager.deleteDocument(documentId);
        }
        return;
    }

    const deleteModal = new bootstrap.Modal(deleteModalElement);
    deleteModal.show();
}

function checkForAutoRefresh() {
    const urlParams = new URLSearchParams(window.location.search);
    const uploadSuccess = urlParams.get('upload_success');
    const documentAdded = urlParams.get('document_added');

    if (uploadSuccess === '1' || documentAdded === '1') {
        console.log('Upload success detected, refreshing...');

        const newUrl = window.location.pathname;
        window.history.replaceState({}, document.title, newUrl);

        setTimeout(() => {
            if (typeof TableManager !== 'undefined' && TableManager.refreshTableData) {
                TableManager.refreshTableData();
            }
        }, 500);
    }
}

function checkProgressCelebration() {
    const totalTemplates = $('.template-checklist-item').length;
    const completedTemplates = $('.template-upload-success').length;

    if (totalTemplates > 0 && completedTemplates === totalTemplates) {
        setTimeout(() => {
            if (typeof TemplateManager !== 'undefined') {
                TemplateManager.showSuccessModal('Selamat! Semua dokumen template wajib telah terupload!');
            }

            $('.tab-count').addClass('celebration-text');
            setTimeout(() => {
                $('.tab-count').removeClass('celebration-text');
            }, 2000);
        }, 500);
    }
}

// ===== DOM INITIALIZATION =====
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM Content Loaded - Starting System');

    currentPage = 1;
    itemsPerPage = 50;
    searchQuery = '';

    const entriesSelect = document.getElementById('entriesSelect');
    if (entriesSelect) {
        entriesSelect.value = itemsPerPage.toString();
    }

    const pathParts = window.location.pathname.split('/');
    const possibleStandardId = pathParts[pathParts.length - 1];
    const currentId = getCurrentStandardId();

    if (possibleStandardId && !isNaN(possibleStandardId)) {
        window.currentStandardId = possibleStandardId;
        console.log('Current Standard ID detected:', window.currentStandardId);
    }

    if (!localStorage.getItem('search_mode_standar')) {
        if (typeof TableManager !== 'undefined') {
            TableManager.setSearchMode('flexible');
        }
    }

    setTimeout(() => {
        try {
            if (typeof TableManager !== 'undefined') {
                TableManager.init();
                console.log('TableManager initialized successfully');
            }

            if (typeof TemplateManager !== 'undefined') {
                TemplateManager.init();
                console.log('TemplateManager initialized successfully');
            }

            if (typeof DocumentManager !== 'undefined') {
                DocumentManager.init();
                console.log('DocumentManager initialized successfully');
            }

        } catch (error) {
            console.error('Failed to initialize system:', error);
        }
    }, 100);
});

// Export global functions
window.deleteDocument = deleteDocument;
window.getCurrentStandardId = getCurrentStandardId;
window.getProgressColor = getProgressColor;
window.checkProgressCelebration = checkProgressCelebration;
window.checkForAutoRefresh = checkForAutoRefresh;

// ===== TABLE MANAGER - FIXED PAGINATION =====
const TableManager = {
    init() {
        console.log('TableManager initializing...');
        this.setupTableRows();
        this.setupEventListeners();
        this.updatePagination();
        this.displayCurrentPage();
    },

    setupTableRows() {
        const tableBody = document.querySelector('.documents-table-card tbody');
        if (!tableBody) {
            console.warn('Table body not found');
            return;
        }

        allTableRows = Array.from(tableBody.querySelectorAll('tr[data-document-id]'));
        filteredItems = [...allTableRows]; // Clone array dengan benar
        totalItems = allTableRows.length;

        console.log('=== SETUP TABLE ROWS ===');
        console.log('All table rows found:', allTableRows.length);
        console.log('Filtered items set to:', filteredItems.length);
        console.log('Total items:', totalItems);

        this.updatePaginationInfo();
    },

    setupEventListeners() {
        // Entries per page
        const entriesSelect = document.getElementById('entriesSelect');
        if (entriesSelect) {
            entriesSelect.addEventListener('change', (e) => {
                itemsPerPage = parseInt(e.target.value);
                currentPage = 1;
                console.log('Items per page changed to:', itemsPerPage);
                this.updatePagination();
                this.displayCurrentPage();
            });
        }

        // Search
        // Search - di dalam setupEventListeners()
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            let searchTimeout;

            // Enhanced search input dengan multi-word indicator
            searchInput.addEventListener('input', (e) => {
                const value = e.target.value.trim();
                const words = value.split(/\s+/).filter(w => w.length > 0);

                // Add visual indicator untuk multi-word
                if (words.length > 1) {
                    searchInput.classList.add('multi-word-search');
                    searchInput.setAttribute('title', `Pencarian ${words.length} kata: ${words.join(', ')}`);
                } else {
                    searchInput.classList.remove('multi-word-search');
                    searchInput.removeAttribute('title');
                }

                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    searchQuery = value.toLowerCase().trim();
                    currentPage = 1;
                    console.log('Search query:', searchQuery);
                    this.performSearch();
                }, 300);
            });
        }

        const pagination = document.getElementById('documentPagination');
        if (pagination) {
            // Hapus event listener lama jika ada
            pagination.removeEventListener('click', this.handlePaginationClick);

            // Tambah event listener baru dengan named function
            this.handlePaginationClick = (e) => {
                e.preventDefault();

                // Pastikan hanya link yang diklik
                if (!e.target.matches('a[data-action]')) return;

                const action = e.target.dataset.action;
                const totalPages = Math.ceil(filteredItems.length / itemsPerPage);

                console.log('BEFORE:', currentPage, 'Action:', action);

                // Logic pagination yang sangat sederhana
                switch(action) {
                    case 'prev':
                        if (currentPage > 1) currentPage--;
                        break;
                    case 'next':
                        if (currentPage < totalPages) currentPage++;
                        break;
                    case 'page':
                        const page = parseInt(e.target.dataset.page);
                        if (page >= 1 && page <= totalPages) currentPage = page;
                        break;
                }

                console.log('AFTER:', currentPage);

                this.updatePagination();
                this.displayCurrentPage();
            };

            pagination.addEventListener('click', this.handlePaginationClick);
        }
    },

    // FIXED: Simplified updatePagination - Always show Prev/Next + Numbers
    updatePagination() {
        // Tentukan total items berdasarkan mode
        let totalItemsForPagination;
        if (isSearchMode) {
            const tbody = document.querySelector('.documents-table-card tbody');
            const searchRows = tbody ? tbody.querySelectorAll('tr[data-document-id].search-result-row') : [];
            totalItemsForPagination = searchRows.length;
        } else {
            totalItemsForPagination = filteredItems.length;
        }

        const totalPages = Math.ceil(totalItemsForPagination / itemsPerPage);
        const pagination = document.getElementById('documentPagination');

        if (!pagination) {
            console.error('Pagination element not found');
            return;
        }

        console.log('Updating pagination - Current page:', currentPage, 'Total pages:', totalPages, 'Total items:', totalItemsForPagination);

        // Validasi currentPage
        if (currentPage > totalPages && totalPages > 0) {
            currentPage = totalPages;
        }
        if (currentPage < 1) {
            currentPage = 1;
        }

        pagination.innerHTML = '';

        // Previous button
        const prevItem = document.createElement('li');
        prevItem.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;

        if (currentPage === 1) {
            prevItem.innerHTML = `<span class="page-link">Sebelumnya</span>`;
        } else {
            prevItem.innerHTML = `<a class="page-link" href="#" data-action="prev">Sebelumnya</a>`;
        }
        pagination.appendChild(prevItem);

        // Page numbers
        for (let i = 1; i <= totalPages; i++) {
            const pageItem = document.createElement('li');
            pageItem.className = `page-item ${i === currentPage ? 'active' : ''}`;

            if (i === currentPage) {
                pageItem.innerHTML = `<span class="page-link">${i}</span>`;
            } else {
                pageItem.innerHTML = `<a class="page-link" href="#" data-action="page" data-page="${i}">${i}</a>`;
            }
            pagination.appendChild(pageItem);
        }

        // Next button
        const nextItem = document.createElement('li');
        nextItem.className = `page-item ${currentPage >= totalPages ? 'disabled' : ''}`;

        if (currentPage >= totalPages) {
            nextItem.innerHTML = `<span class="page-link">Selanjutnya</span>`;
        } else {
            nextItem.innerHTML = `<a class="page-link" href="#" data-action="next">Selanjutnya</a>`;
        }
        pagination.appendChild(nextItem);

        console.log('Pagination updated successfully');
    },

    forceResetPagination() {
        console.log('=== FORCE RESET PAGINATION ===');
        currentPage = 1;
        isSearchMode = false;
        searchQuery = '';

        // Setup ulang table rows
        this.setupTableRows();

        // Update tampilan
        this.updatePagination();
        this.displayCurrentPage();

        console.log('Pagination has been reset to page 1');
    },

    performSearch() {
        console.log('Performing search with query:', searchQuery);

        if (searchQuery === '') {
            this.clearSearch();
            return;
        }

        // Deteksi multi-word search
        const searchWords = searchQuery.split(/\s+/).filter(word => word.length > 0);

        if (searchWords.length > 1 || searchQuery.length >= 3) {
            // Gunakan server search untuk pencarian yang lebih kompleks
            this.performServerSearch(searchQuery, searchWords);
        } else {
            // Gunakan client-side search untuk pencarian sederhana
            this.performClientSearch();
        }
    },

    performClientSearch() {
        filteredItems = allTableRows.filter(row => {
            const textContent = row.textContent.toLowerCase();
            return textContent.includes(searchQuery);
        });

        isSearchMode = false;
        currentPage = 1;
        this.updatePagination();
        this.displayCurrentPage();
        this.renderSearchInfo();
    },

    async performServerSearch(query, searchWords) {
        console.log('Performing server search:', query);

        try {
            // Show loading state
            this.showSearchLoading();

            const currentStandardId = getCurrentStandardId();
            if (!currentStandardId) {
                throw new Error('Standard ID tidak ditemukan');
            }

            const searchParams = new URLSearchParams({
                search: query,
                standar_id: currentStandardId,
                search_mode: this.getCurrentSearchMode(),
                include_additional: 'true'
            });

            const response = await fetch(`/shared/documents/search?${searchParams}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const data = await response.json();

            if (data.success) {
                this.displayServerSearchResults(data.data.documents, query, searchWords);
                isSearchMode = true;
            } else {
                throw new Error(data.message || 'Pencarian gagal');
            }

        } catch (error) {
            console.error('Server search error:', error);
            this.showSearchError('Terjadi kesalahan saat melakukan pencarian: ' + error.message);

            // Fallback to client search
            this.performClientSearch();
        }
    },

    displayServerSearchResults(documents, query, searchWords) {
        console.log('Displaying server search results:', documents.length, 'documents');

        // Clear existing table
        this.clearTableContent();

        if (documents.length === 0) {
            this.showNoSearchResults(query);
            return;
        }

        // Create enhanced search results
        const tbody = document.querySelector('.documents-table-card tbody');
        if (!tbody) return;

        documents.forEach((doc, index) => {
            const rowHtml = this.createEnhancedDocumentRow(doc, index + 1, query);
            tbody.insertAdjacentHTML('beforeend', rowHtml);
        });

        // PENTING: Set search mode dan reset pagination
        isSearchMode = true;
        currentPage = 1;

        // Update pagination berdasarkan search results
        this.updatePagination();
        this.displayCurrentPage();
        this.updatePaginationInfo();
        this.renderSearchInfo();
    },

    createEnhancedDocumentRow(document, index, query) {
        const hasAdditionalDocs = document.additional_documents_count > 0;
        const additionalDocsInfo = '';

        return `
            <tr data-document-id="${document.id}" class="search-result-row">
                <td><span>${index}</span></td>
                <td>
                    <div class="document-name-enhanced">
                        <div class="main-document-name">
                            ${this.highlightSearchTerms(document.nama_dokumen || document.name, query)}
                        </div>
                        ${additionalDocsInfo}
                        ${document.search_snippet ? `
                        <div class="search-snippet mt-1">
                            <small class="text-muted">
                                ${document.search_snippet.length > 100 ?
                                    document.search_snippet.substring(0, 100) + '...' :
                                    document.search_snippet}
                            </small>
                        </div>
                    ` : ''}
                    </div>
                </td>
                <td>
                    <span class="text-muted">${document.formatted_uploaded_at || '-'}</span>
                </td>
                <td>
                    <span class="text-muted">${document.uploader_name || 'System'}</span>
                </td>
                <td>
                    <div class="action-buttons">
                        <a href="/shared/dokumen/${document.id}"
                        class="btn btn-info-solid btn-action"
                        title="Detail"
                        data-bs-toggle="tooltip">
                            <i class="fas fa-info-circle"></i>
                        </a>
                        <button type="button"
                                class="btn btn-danger-solid btn-action"
                                title="Hapus"
                                data-bs-toggle="tooltip"
                                data-document-id="${document.id}"
                                onclick="deleteDocument(this)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    },

    getAdditionalDocsPreview(document, query) {
        if (!document.additionalDocuments || document.additionalDocuments.length === 0) {
            return `${document.additional_documents_count || 0} file`;
        }

        // Cari dokumen tambahan yang match dengan query
        const matchedDocs = document.additionalDocuments.filter(addDoc => {
            const searchText = `${addDoc.nama_file} ${addDoc.deskripsi || ''}`.toLowerCase();
            return searchText.includes(query.toLowerCase());
        });

        if (matchedDocs.length > 0) {
            const firstMatch = matchedDocs[0];
            const cleanName = this.removeFileExtension(firstMatch.nama_file);
            const highlighted = this.highlightSearchTerms(cleanName, query);

            if (matchedDocs.length > 1) {
                return `${highlighted} <span class="text-muted">+${matchedDocs.length - 1} file lainnya</span>`;
            } else {
                return highlighted;
            }
        }

        return `${document.additional_documents_count} file`;
    },

    highlightSearchTerms(text, query) {
        if (!text || !query) return text || '';

        const searchTerms = query.split(/\s+/).filter(term => term.length > 0);
        let highlightedText = text;

        searchTerms.forEach(term => {
            const regex = new RegExp(`(${term})`, 'gi');
            highlightedText = highlightedText.replace(regex, '<mark class="search-highlight">$1</mark>');
        });

        return highlightedText;
    },

    removeFileExtension(fileName) {
        if (!fileName || typeof fileName !== 'string') {
            return fileName || '';
        }

        const extensionsToRemove = ['.pdf', '.docx', '.doc', '.xlsx', '.xls', '.jpg', '.jpeg', '.png'];
        const lowerFileName = fileName.toLowerCase();

        for (let ext of extensionsToRemove) {
            if (lowerFileName.endsWith(ext.toLowerCase())) {
                return fileName.substring(0, fileName.length - ext.length);
            }
        }

        return fileName;
    },

    showSearchLoading() {
        const tbody = document.querySelector('.documents-table-card tbody');
        if (!tbody) return;

        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center py-4">
                    <div class="search-loading">
                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <span class="text-muted">Mencari dokumen...</span>
                    </div>
                </td>
            </tr>
        `;
    },

    showSearchError(message) {
        const tbody = document.querySelector('.documents-table-card tbody');
        if (!tbody) return;

        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center py-4">
                    <div class="search-error">
                        <i class="fas fa-exclamation-triangle text-warning mb-2"></i>
                        <div class="text-danger">${message}</div>
                        <button class="btn btn-outline-primary btn-sm mt-2" onclick="TableManager.clearSearch()">
                            <i class="fas fa-redo me-1"></i>Coba Lagi
                        </button>
                    </div>
                </td>
            </tr>
        `;
    },

    showNoSearchResults(query) {
        const tbody = document.querySelector('.documents-table-card tbody');
        if (!tbody) return;

        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center py-4">
                    <div class="no-search-results">
                        <i class="fas fa-search fa-2x text-muted mb-3"></i>
                        <h6 class="text-muted">Tidak ada hasil untuk "${query}"</h6>
                        <p class="text-muted small mb-3">Pencarian mencakup nama dokumen, deskripsi, dan dokumen tambahan</p>
                        <button class="btn btn-outline-secondary btn-sm" onclick="TableManager.clearSearch()">
                            <i class="fas fa-times me-1"></i>Bersihkan Pencarian
                        </button>
                    </div>
                </td>
            </tr>
        `;
    },

    clearTableContent() {
        const tbody = document.querySelector('.documents-table-card tbody');
        if (tbody) {
            tbody.innerHTML = '';
        }
    },

    restoreOriginalTable() {
        // Reload original table data
        filteredItems = [...allTableRows];

        const tbody = document.querySelector('.documents-table-card tbody');
        if (tbody && allTableRows.length > 0) {
            tbody.innerHTML = '';
            allTableRows.forEach(row => {
                tbody.appendChild(row.cloneNode(true));
            });
        }

        this.updatePagination();
        this.displayCurrentPage();
    },

    displayCurrentPage() {
        console.log('Displaying page:', currentPage, 'with', itemsPerPage, 'items per page');

        const tbody = document.querySelector('.documents-table-card tbody');
        if (!tbody) return;

        // Tentukan rows yang akan ditampilkan
        let allRowsInTable;
        if (isSearchMode) {
            allRowsInTable = Array.from(tbody.querySelectorAll('tr[data-document-id].search-result-row'));
        } else {
            allRowsInTable = Array.from(tbody.querySelectorAll('tr[data-document-id]:not(.search-result-row)'));
        }

        // Hide semua rows terlebih dahulu
        allRowsInTable.forEach(row => {
            row.style.display = 'none';
        });

        // Calculate pagination
        const startIndex = (currentPage - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;
        const rowsToShow = allRowsInTable.slice(startIndex, endIndex);

        console.log('Total rows in table:', allRowsInTable.length);
        console.log('Showing rows from index', startIndex, 'to', endIndex - 1);
        console.log('Rows to show:', rowsToShow.length);

        // Show selected rows
        rowsToShow.forEach((row, index) => {
            row.style.display = '';

            // Update row number
            const numberCell = row.querySelector('td:first-child span');
            if (numberCell) {
                const globalNumber = startIndex + index + 1;
                numberCell.textContent = globalNumber;
            }
        });

        this.updatePaginationInfo();
    },

    showNoResultsMessage() {
        if (searchQuery.trim() === '' && allTableRows.length === 0) {
            return;
        }

        const tbody = document.querySelector('.documents-table-card tbody');
        if (!tbody) return;

        let noResultsRow = document.querySelector('#noResultsRow');
        if (!noResultsRow) {
            noResultsRow = document.createElement('tr');
            noResultsRow.id = 'noResultsRow';
            noResultsRow.innerHTML = `
                <td colspan="5" class="text-center py-4">
                    <div class="empty-state">
                        <h6 class="text-muted mb-0">Tidak ditemukan data yang sesuai</h6>
                    </div>
                </td>
            `;
            tbody.appendChild(noResultsRow);
        }

        noResultsRow.style.display = '';
    },

    updatePaginationInfo() {
        const showingStart = document.getElementById('showingStart');
        const showingEnd = document.getElementById('showingEnd');
        const totalEntries = document.getElementById('totalEntries');

        if (!showingStart || !showingEnd || !totalEntries) return;

        // Tentukan total berdasarkan mode
        let totalCount;
        if (isSearchMode) {
            const tbody = document.querySelector('.documents-table-card tbody');
            const searchRows = tbody ? tbody.querySelectorAll('tr[data-document-id].search-result-row') : [];
            totalCount = searchRows.length;
        } else {
            totalCount = filteredItems.length;
        }

        const startIndex = totalCount > 0 ? ((currentPage - 1) * itemsPerPage + 1) : 0;
        const endIndex = Math.min(currentPage * itemsPerPage, totalCount);

        showingStart.textContent = startIndex;
        showingEnd.textContent = endIndex;
        totalEntries.textContent = totalCount;

        console.log(`Updated pagination info: Showing ${startIndex} to ${endIndex} of ${totalCount} entries`);
    },

    updateRowNumbers() {
        const visibleRows = document.querySelectorAll('.documents-table-card tbody tr[data-document-id][style=""], .documents-table-card tbody tr[data-document-id]:not([style])');

        visibleRows.forEach((row, index) => {
            const numberCell = row.querySelector('td:first-child span');
            if (numberCell) {
                const globalIndex = (currentPage - 1) * itemsPerPage + index + 1;
                numberCell.textContent = globalIndex;
            }
        });

        console.log('Updated row numbers for', visibleRows.length, 'visible rows');
    },

    performMultiWordFilter(rows, searchWords, searchMode = 'flexible') {
        return rows.filter(row => {
            const searchableText = row.textContent.toLowerCase();

            if (searchMode === 'strict') {
                // Mode ketat: semua kata harus ditemukan
                return searchWords.every(word =>
                    searchableText.includes(word.toLowerCase())
                );
            } else {
                // Mode fleksibel: minimal 1 kata ditemukan
                return searchWords.some(word =>
                    searchableText.includes(word.toLowerCase())
                );
            }
        });
    },

    getCurrentSearchMode() {
        return localStorage.getItem('search_mode_standar') || 'flexible';
    },

    setSearchMode(mode) {
        localStorage.setItem('search_mode_standar', mode);
        this.updateSearchModeUI(mode);
    },

    updateSearchModeUI(mode) {
        const modeLabel = mode === 'strict' ? 'Ketat (Semua kata)' : 'Fleksibel (Minimal 1 kata)';
        const modeIcon = mode === 'strict' ? 'fas fa-lock' : 'fas fa-unlock';

        const toggleBtn = document.querySelector('[onclick="toggleSearchMode()"]');
        if (toggleBtn) {
            toggleBtn.innerHTML = `<i class="${modeIcon} me-1"></i>${modeLabel}`;
        }
    },

    toggleSearchMode() {
        const currentMode = this.getCurrentSearchMode();
        const newMode = currentMode === 'flexible' ? 'strict' : 'flexible';

        this.setSearchMode(newMode);

        // Re-run search jika ada search term aktif
        if (searchQuery && searchQuery.trim().length > 0) {
            this.performSearch();
        }
    },

    renderSearchInfo() {
        const existingInfo = document.querySelector('.search-info-banner');
        if (existingInfo) {
            existingInfo.remove();
        }

        // Tidak menampilkan banner apapun - pencarian tetap berfungsi di background
        console.log('Search info hidden - search functionality remains active');
    },

    clearSearch() {
        console.log('=== CLEARING SEARCH ===');

        // Reset search input dan styling
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.value = '';
            searchInput.classList.remove('multi-word-search');
            searchInput.removeAttribute('title');
        }

        // Reset global variables
        searchQuery = '';
        isSearchMode = false;
        currentPage = 1;

        // Reset filteredItems ke data asli
        filteredItems = [...allTableRows];

        // Restore original table content
        const tbody = document.querySelector('.documents-table-card tbody');
        if (tbody) {
            tbody.innerHTML = '';

            // Restore original rows jika ada
            if (allTableRows && allTableRows.length > 0) {
                allTableRows.forEach(row => {
                    const clonedRow = row.cloneNode(true);
                    clonedRow.classList.remove('search-result-row');
                    clonedRow.style.display = '';
                    tbody.appendChild(clonedRow);
                });
            }
        }

        // Update pagination dan display
        this.updatePagination();
        this.displayCurrentPage();
        this.updatePaginationInfo();

        // Clear search info banner
        this.renderSearchInfo();

        console.log('✓ Search cleared - Normal view restored');
    }
};

// Export TableManager to global scope
window.TableManager = TableManager;

// ===== MULTI-SELECT STANDAR CLASS =====
class MultiSelectStandar {
    constructor(containerId) {
        this.container = document.getElementById(containerId + '_input');
        this.dropdown = document.getElementById(containerId + '_dropdown');
        this.hiddenInput = document.getElementById(containerId);
        this.searchInput = document.getElementById('standar_search_input');
        this.optionsContainer = document.getElementById('standar_options_container');
        this.selectedValues = [];
        this.options = [];

        if (this.container && this.dropdown && this.hiddenInput) {
            this.init();
        }
    }

    init() {
        this.loadOptions();
        this.bindEvents();
        this.setupKeyboard();
        this.autoSelectCurrentStandar();
    }

    loadOptions() {
        const optionElements = this.optionsContainer.querySelectorAll('.multi-select-option:not(.multi-select-select-all)');
        this.options = Array.from(optionElements).map(el => ({
            value: el.dataset.value,
            text: el.dataset.text || el.textContent.trim()
        }));
    }

    bindEvents() {
        this.container.addEventListener('click', () => this.toggleDropdown());

        this.optionsContainer.addEventListener('click', (e) => {
            if (e.target.classList.contains('multi-select-option') && !e.target.classList.contains('multi-select-select-all')) {
                this.toggleOption(e.target.dataset.value, e.target.dataset.text);
            }
        });

        const selectAllBtn = this.dropdown.querySelector('.multi-select-select-all');
        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', () => this.selectAll());
        }

        if (this.searchInput) {
            this.searchInput.addEventListener('input', (e) => this.filterOptions(e.target.value));
        }

        document.addEventListener('click', (e) => {
            if (!this.container.contains(e.target) && !this.dropdown.contains(e.target)) {
                this.closeDropdown();
            }
        });

        this.dropdown.addEventListener('click', (e) => e.stopPropagation());
    }

    setupKeyboard() {
        this.container.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.toggleDropdown();
            } else if (e.key === 'Escape') {
                this.closeDropdown();
            }
        });
    }

    autoSelectCurrentStandar() {
        // Dapatkan ID standar saat ini
        let currentStandardId = getCurrentStandardId();

        console.log('Auto-selecting standard:', currentStandardId);

        if (currentStandardId) {
            // Reload options dari DOM untuk memastikan data terbaru
            this.loadOptions();

            // Cari option yang sesuai
            const option = this.options.find(opt => opt.value == currentStandardId);

            if (option) {
                // Clear existing selections
                this.selectedValues = [];

                // Add current standard
                this.selectedValues.push({
                    value: option.value,
                    text: option.text
                });

                // Update tampilan
                this.updateDisplay();
                this.updateOptionsDisplay();
                this.updateHiddenInput();
                this.removeValidationError();

                console.log('✓ Standard auto-selected:', option.text);
            } else {
                console.warn('Standard not found in options. Available:', this.options.map(o => o.value));
            }
        }
    }

    toggleDropdown() {
        if (this.dropdown.classList.contains('show')) {
            this.closeDropdown();
        } else {
            this.openDropdown();
        }
    }

    openDropdown() {
        this.dropdown.classList.remove('hide');
        this.dropdown.classList.add('show');
        if (this.searchInput) {
            this.searchInput.focus();
        }
        this.updateOptionsDisplay();
    }

    closeDropdown() {
        this.dropdown.classList.remove('show');
        this.dropdown.classList.add('hide');
        if (this.searchInput) {
            this.searchInput.value = '';
            this.filterOptions('');
        }
    }

    toggleOption(value, text) {
        const index = this.selectedValues.findIndex(item => item.value === value);

        if (index > -1) {
            this.selectedValues.splice(index, 1);
        } else {
            this.selectedValues.push({ value, text });
        }

        this.updateDisplay();
        this.updateOptionsDisplay();
        this.updateHiddenInput();
        this.removeValidationError();

        $(document).trigger('standar-selection-changed', [this.getSelectedValues()]);
    }

    selectAll() {
        if (this.selectedValues.length === this.options.length) {
            this.selectedValues = [];
        } else {
            this.selectedValues = [...this.options];
        }

        this.updateDisplay();
        this.updateOptionsDisplay();
        this.updateHiddenInput();

        $(document).trigger('standar-selection-changed', [this.getSelectedValues()]);
    }

    updateDisplay() {
        const placeholder = this.container.querySelector('.multi-select-placeholder');
        const existingTags = this.container.querySelectorAll('.multi-select-tag');

        existingTags.forEach(tag => tag.remove());

        if (this.selectedValues.length === 0) {
            if (placeholder) placeholder.style.display = 'block';
        } else {
            if (placeholder) placeholder.style.display = 'none';

            this.selectedValues.forEach(item => {
                const tag = this.createTag(item.value, item.text);
                this.container.insertBefore(tag, this.container.querySelector('.multi-select-arrow'));
            });
        }
    }

    createTag(value, text) {
        const tag = document.createElement('div');
        tag.className = 'multi-select-tag';
        tag.innerHTML = `
            <span class="multi-select-tag-text" title="${text}">${text}</span>
            <button type="button" class="multi-select-tag-remove" data-value="${value}">
                <i class="fas fa-times"></i>
            </button>
        `;

        tag.querySelector('.multi-select-tag-remove').addEventListener('click', (e) => {
            e.stopPropagation();
            this.toggleOption(value, text);
        });

        return tag;
    }

    updateOptionsDisplay() {
        const options = this.optionsContainer.querySelectorAll('.multi-select-option:not(.multi-select-select-all)');

        options.forEach(option => {
            const isSelected = this.selectedValues.some(item => item.value === option.dataset.value);
            option.classList.toggle('selected', isSelected);
        });

        const selectAllBtn = this.dropdown.querySelector('.multi-select-select-all strong');
        if (selectAllBtn) {
            selectAllBtn.textContent = this.selectedValues.length === this.options.length ? 'Batalkan Semua' : 'Pilih Semua';
        }
    }

    filterOptions(searchTerm) {
        const options = this.optionsContainer.querySelectorAll('.multi-select-option:not(.multi-select-select-all)');
        let hasVisibleOptions = false;

        options.forEach(option => {
            const text = option.textContent.toLowerCase();
            const matches = text.includes(searchTerm.toLowerCase());
            option.style.display = matches ? 'block' : 'none';
            if (matches) hasVisibleOptions = true;
        });

        let noResultsMsg = this.dropdown.querySelector('.multi-select-no-results');
        if (!hasVisibleOptions && searchTerm) {
            if (!noResultsMsg) {
                noResultsMsg = document.createElement('div');
                noResultsMsg.className = 'multi-select-no-results';
                noResultsMsg.textContent = 'Tidak ada standar yang ditemukan';
                this.dropdown.appendChild(noResultsMsg);
            }
            noResultsMsg.style.display = 'block';
        } else if (noResultsMsg) {
            noResultsMsg.style.display = 'none';
        }
    }

    updateHiddenInput() {
        this.hiddenInput.value = this.selectedValues.length > 0 ?
            this.selectedValues.map(item => item.value).join(',') : '';
        this.hiddenInput.dispatchEvent(new Event('change'));
    }

    removeValidationError() {
        this.container.classList.remove('is-invalid');
        const errorElement = document.getElementById('standar-error');
        if (errorElement) errorElement.textContent = '';
    }

    showValidationError(message) {
        this.container.classList.add('is-invalid');
        const errorElement = document.getElementById('standar-error');
        if (errorElement) errorElement.textContent = message;
    }

    getSelectedValues() {
        return this.selectedValues;
    }

    reset() {
        this.selectedValues = [];
        this.updateDisplay();
        this.updateOptionsDisplay();
        this.updateHiddenInput();
        this.removeValidationError();
        this.closeDropdown();
    }
}

// Export to global scope
window.MultiSelectStandar = MultiSelectStandar;

// ===== TEMPLATE MANAGER =====
const TemplateManager = {
    init() {
        this.setupEventListeners();
    },

    setupEventListeners() {
        // Upload button click
        $(document).off('click', '.upload-template-btn').on('click', '.upload-template-btn', function() {
            const templateId = $(this).data('template-id');
            const templateName = $(this).data('template-name');
            const requiredName = $(this).data('required-name');
            const allowedExtensions = $(this).data('allowed-extensions') ? $(this).data('allowed-extensions').split(',') : ['pdf'];

            currentTemplateId = templateId;
            templateValidationInfo = {
                required_name: requiredName,
                allowed_extensions: allowedExtensions,
                full_name: templateName
            };

            TemplateManager.populateModalForm(templateId, templateName, requiredName, allowedExtensions);
            $('#uploadTemplateModal').modal('show');
        });

        $('#template_file').off('change').on('change', function() {
            const file = this.files[0];
            const gdriveLink = $('#template_gdrive_link').val().trim();

            $('#file-error').empty();
            $('#template_file').removeClass('is-invalid is-valid');

            if (file && gdriveLink) {
                $('#template_gdrive_link').addClass('is-invalid');
                $('#gdrive-link-error').text('Hapus link Google Drive jika ingin upload file');
                $('#template_file').addClass('is-invalid');
                $('#file-error').text('Hapus link Google Drive terlebih dahulu');
                return;
            }

            if (!file) {
                $('#template_file').removeClass('is-invalid is-valid');
                $('#file-error').text('');
                $('#template_gdrive_link').removeClass('is-invalid is-valid');
                $('#gdrive-link-error').text('');
                return;
            }

            $('#template_gdrive_link').removeClass('is-invalid is-valid');
            $('#gdrive-link-error').text('');

            const fileSize = file.size;
            const maxSize = 10 * 1024 * 1024;

            if (fileSize > maxSize) {
                $('#template_file').addClass('is-invalid');
                const fileSizeMB = (fileSize / (1024 * 1024)).toFixed(2);
                $('#file-error').html(`
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    File terlalu besar (${fileSizeMB} MB). Maksimal 10 MB.<br>
                    <small class="text-muted">Gunakan Link Google Drive untuk file besar</small>
                `);
            } else {
                $('#template_file').removeClass('is-invalid');
                $('#file-error').empty();
            }
        });

        $('#template_gdrive_link').off('input').on('input', function() {
            const gdriveLink = $(this).val().trim();
            const fileInput = document.getElementById('template_file');
            const hasFile = fileInput.files && fileInput.files.length > 0;

            // Clear file validation jika user isi Google Drive
            if (gdriveLink && hasFile) {
                $('#template_file').addClass('is-invalid');
                $('#file-error').text('Hapus file jika ingin menggunakan link Google Drive');

                $(this).addClass('is-invalid');
                $('#gdrive-link-error').text('Hapus file yang diupload terlebih dahulu');
                return;
            }

            // Clear validation jika kosong
            if (!gdriveLink) {
                $(this).removeClass('is-invalid is-valid');
                $('#gdrive-link-error').text('');
                $('#template_file').removeClass('is-invalid is-valid');
                $('#file-error').text('');
                return;
            }

            // Validasi URL Google Drive
            const urlPattern = /^https?:\/\/(drive\.google\.com|docs\.google\.com)\/.+$/i;

            if (!urlPattern.test(gdriveLink)) {
                $(this).addClass('is-invalid');
                $('#gdrive-link-error').text('Link harus berupa URL Google Drive yang valid');
            } else {
                $(this).removeClass('is-invalid');
                $('#gdrive-link-error').text('');

                // Clear file validation jika Google Drive valid
                $('#template_file').removeClass('is-invalid');
                $('#file-error').text('');
            }
        });

        // Form submission
        $('#uploadTemplateForm').off('submit').on('submit', function(e) {
            e.preventDefault();

            if (TemplateManager.validateForm()) {
                TemplateManager.submitForm();
            }
        });

        // Modal reset on close
        $('#uploadTemplateModal').on('hidden.bs.modal', function() {
            TemplateManager.resetForm();
        });

        // Modal setup on show
        $('#uploadTemplateModal').on('shown.bs.modal', function() {
            if (!window.standarMultiSelect) {
                window.standarMultiSelect = new MultiSelectStandar('template_standar');
            }

            // PENTING: Tambahkan delay untuk auto-select
            setTimeout(() => {
                if (window.standarMultiSelect) {
                    window.standarMultiSelect.autoSelectCurrentStandar();
                }
                $('#template_nama_dokumen').focus();
            }, 500); // Increase delay dari 200ms ke 500ms
        });
    },

    populateModalForm(templateId, templateName, requiredName, allowedExtensions) {
        $('#template_id').val(templateId);
        $('#template_nama_dokumen').val('').attr('placeholder', 'Masukkan nama dokumen');
    },

    validateTemplateFile(fileName, validationInfo) {
        const errors = [];

        const fileNameWithoutExt = fileName.substring(0, fileName.lastIndexOf('.')) || fileName;
        const requiredName = validationInfo.required_name;

        if (fileNameWithoutExt.toLowerCase() !== requiredName.toLowerCase()) {
            errors.push(`Nama file harus sama dengan: ${requiredName}`);
        }

        const fileExtension = fileName.substring(fileName.lastIndexOf('.') + 1).toLowerCase();
        const allowedExtensions = validationInfo.allowed_extensions.map(ext => ext.toLowerCase());

        if (!allowedExtensions.includes(fileExtension)) {
            errors.push(`Format file harus salah satu dari: ${allowedExtensions.join(', ').toUpperCase()}`);
        }

        return {
            is_valid: errors.length === 0,
            errors: errors
        };
    },

    validateForm() {
        let isValid = true;

        $('#uploadTemplateForm .form-control, #uploadTemplateForm .form-select').removeClass('is-invalid is-valid');
        $('.invalid-feedback').text('');

        const namaDokumen = $('#template_nama_dokumen').val().trim();
        if (!namaDokumen) {
            $('#template_nama_dokumen').addClass('is-invalid');
            $('#nama-dokumen-error').text('Nama dokumen wajib diisi');
            isValid = false;
        } else if (namaDokumen.length < 3) {
            $('#template_nama_dokumen').addClass('is-invalid');
            $('#nama-dokumen-error').text('Nama dokumen minimal 3 karakter');
            isValid = false;
        }

        if (window.standarMultiSelect) {
            const selectedStandards = window.standarMultiSelect.getSelectedValues();
            if (selectedStandards.length === 0) {
                window.standarMultiSelect.showValidationError('Minimal pilih satu standar');
                isValid = false;
            } else {
                window.standarMultiSelect.removeValidationError();
            }
        }

        const fileInput = document.getElementById('template_file');
        const hasFile = fileInput.files && fileInput.files.length > 0;
        const gdriveLink = $('#template_gdrive_link').val().trim();
        const hasGdriveLink = gdriveLink !== '';

        if (!hasFile && !hasGdriveLink) {
            $('#template_file').addClass('is-invalid');
            $('#file-error').text('Pilih file dokumen');

            $('#template_gdrive_link').addClass('is-invalid');
            $('#gdrive-link-error').text('Atau masukkan link Google Drive');

            isValid = false;
        } else if (hasFile && hasGdriveLink) {
            $('#template_file').addClass('is-invalid');
            $('#file-error').text('Pilih salah satu: Upload file ATAU link Google Drive');

            $('#template_gdrive_link').addClass('is-invalid');
            $('#gdrive-link-error').text('Pilih salah satu: Upload file ATAU link Google Drive');

            isValid = false;
        } else {
            if (hasFile) {
                const fileSize = fileInput.files[0].size;

                if (fileSize > 10 * 1024 * 1024) {
                    $('#template_file').addClass('is-invalid');
                    const fileSizeMB = (fileSize / (1024 * 1024)).toFixed(2);
                    $('#file-error').html(`File terlalu besar (${fileSizeMB} MB). Maksimal 10 MB`);
                    isValid = false;
                } else {
                    $('#template_file').removeClass('is-invalid');
                    $('#file-error').text('');
                }
            }

            if (hasGdriveLink) {
                const urlPattern = /^https?:\/\/(drive\.google\.com|docs\.google\.com)\/.+$/i;

                if (!urlPattern.test(gdriveLink)) {
                    $('#template_gdrive_link').addClass('is-invalid');
                    $('#gdrive-link-error').text('Link harus berupa URL Google Drive yang valid');
                    isValid = false;
                } else {
                    $('#template_gdrive_link').removeClass('is-invalid');
                    $('#gdrive-link-error').text('');
                }
            }
        }

        return isValid;
    },

    submitForm() {
        const formData = new FormData();

        formData.append('template_id', $('#template_id').val());
        formData.append('nama_dokumen', $('#template_nama_dokumen').val().trim());

        // Add selected standards
        if (window.standarMultiSelect) {
            const selectedStandards = window.standarMultiSelect.getSelectedValues();
            selectedStandards.forEach((standard, index) => {
                formData.append(`standar_id[${index}]`, standard.value);
            });
        }

        // Add file
        const fileInput = document.getElementById('template_file');
        if (fileInput.files && fileInput.files[0]) {
            formData.append('file', fileInput.files[0]);
        }

        // Add description if exists
        const deskripsi = $('#template_description').val().trim();
        if (deskripsi) {
            formData.append('deskripsi', deskripsi);
        }

        const gdriveLink = $('#template_gdrive_link').val().trim();
        if (gdriveLink) {
            formData.append('gdrive_link', gdriveLink);
        }

        formData.append('_token', $('meta[name="csrf-token"]').attr('content'));

        // Set loading state
        const submitBtn = $('#upload-submit-btn');
        const originalText = submitBtn.html();
        const templateId = $('#template_id').val();

        submitBtn.prop('disabled', true).html('<i></i>Upload');

        // Submit via AJAX
        $.ajax({
            url: '/shared/template/upload',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: (response) => {
                submitBtn.prop('disabled', false).html(originalText);

                if (response.success) {
                    $('#uploadTemplateModal').modal('hide');

                    // 1. Update template checklist item menjadi "terupload"
                    const templateId = $('#template_id').val();
                    this.updateTemplateChecklistStatus(templateId, true);

                    // 2. Refresh tabel dokumen
                    this.refreshDocumentTable();

                    // 3. Show success modal
                    this.showSuccessModal(response.message || 'Dokumen berhasil diupload');

                    // 4. Reset form
                    this.resetForm();

                    // 5. Update progress if available
                    if (response.new_progress) {
                        this.updateProgressDisplay(response.new_progress);
                    }

                    // 6. Trigger celebration if all templates completed
                    setTimeout(() => {
                        window.location.reload(); // Simple reload untuk update progress
                    }, 1500);

                } else {
                    this.showAlert(response.message || 'Gagal mengupload file', 'danger');
                }
            },
            error: (xhr) => {
                submitBtn.prop('disabled', false).html(originalText);

                let errorMessage = 'Terjadi kesalahan saat mengupload file';

                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }

                this.showAlert(errorMessage, 'danger');
            }
        });
    },

    updateTemplateChecklistStatus(templateId, isUploaded) {
        console.log('Updating template status:', templateId, isUploaded);

        // Find template item by template ID
        const templateItem = document.querySelector(`[data-template-id="${templateId}"]`);
        if (!templateItem) {
            console.warn('Template item not found:', templateId);
            return;
        }

        const actionContainer = templateItem.querySelector('.template-item-actions');
        if (!actionContainer) return;

        if (isUploaded) {
            // Replace upload button with success indicator
            actionContainer.innerHTML = `
                <div class="template-action-buttons">
                    <span class="template-upload-success">
                        <small class="text-success">
                            <i class="fas fa-check-circle me-1"></i>
                            Terupload
                        </small>
                    </span>
                </div>
            `;

            // Update tab count
            this.updateTabCount();
        }
    },

    updateTabCount() {
        const totalTemplates = document.querySelectorAll('.template-checklist-item').length;
        const completedTemplates = document.querySelectorAll('.template-upload-success').length;

        const tabCountElement = document.querySelector('.tab-count');
        if (tabCountElement) {
            tabCountElement.textContent = `(${totalTemplates - completedTemplates}/${totalTemplates})`;

            // Add celebration animation if all completed
            if (completedTemplates === totalTemplates && totalTemplates > 0) {
                tabCountElement.classList.add('celebration-text');
                setTimeout(() => {
                    tabCountElement.classList.remove('celebration-text');
                }, 2000);
            }
        }
    },

    refreshDocumentTable() {
        console.log('Refreshing document table...');

        // Method 1: Force reload from server
        this.reloadTableData();

        // Method 2: Also try TableManager refresh as fallback
        setTimeout(() => {
            if (typeof TableManager !== 'undefined' && TableManager.setupTableRows) {
                TableManager.setupTableRows();
                TableManager.displayCurrentPage();
            }
        }, 500);
    },

    async reloadTableData() {
        try {
            const currentStandardId = getCurrentStandardId();
            if (!currentStandardId) {
                console.warn('Cannot refresh table: Standard ID not found');
                return;
            }

            console.log('Fetching documents for standard:', currentStandardId);

            const response = await fetch(`/shared/standar/${currentStandardId}/documents`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Cache-Control': 'no-cache'
                }
            });

            if (response.ok) {
                const data = await response.json();
                console.log('Documents fetched:', data);

                if (data.success && data.documents) {
                    this.updateTableWithNewDocuments(data.documents);

                    // Update progress if provided
                    if (data.progress !== undefined) {
                        this.updateProgressDisplay(data.progress);
                    }

                    console.log('✓ Document table refreshed successfully');
                } else {
                    console.warn('No documents in response or response not successful');
                }
            } else {
                console.error('Failed to fetch documents:', response.status, response.statusText);
            }
        } catch (error) {
            console.error('Error refreshing table data:', error);
        }
    },

    updateTableWithNewDocuments(documents) {
        const tbody = document.querySelector('.documents-table-card tbody');
        if (!tbody) return;

        // Remove existing data rows (keep empty state if exists)
        const existingRows = tbody.querySelectorAll('tr[data-document-id]');
        existingRows.forEach(row => row.remove());

        // Add new documents
        if (documents && documents.length > 0) {
            // Hide empty state row if exists
            const emptyRow = tbody.querySelector('tr:not([data-document-id])');
            if (emptyRow) {
                emptyRow.style.display = 'none';
            }

            documents.forEach((doc, index) => {
                const rowHtml = this.createDocumentRowHTML(doc, index + 1);
                tbody.insertAdjacentHTML('beforeend', rowHtml);
            });
        }

        // Reinitialize table manager
        if (typeof TableManager !== 'undefined') {
            TableManager.setupTableRows();
            TableManager.displayCurrentPage();
        }
    },

    updateProgressDisplay(newProgress) {
        console.log('Updating progress display to:', newProgress + '%');

        // Update progress percentage in UI if exists
        const progressElements = document.querySelectorAll('.progress-percentage');
        progressElements.forEach(el => {
            el.textContent = `${newProgress}%`;
        });

        // Update any progress bars
        const progressBars = document.querySelectorAll('.progress-bar[data-progress]');
        progressBars.forEach(bar => {
            bar.style.width = newProgress + '%';
            bar.setAttribute('aria-valuenow', newProgress);
            bar.setAttribute('data-progress', newProgress);
        });

        // Update status text if needed
        const statusElements = document.querySelectorAll('.status-text');
        statusElements.forEach(el => {
            if (newProgress >= 100) {
                el.textContent = 'Selesai';
                el.className = 'status-text text-success';
            } else if (newProgress >= 75) {
                el.textContent = 'Hampir Selesai';
                el.className = 'status-text text-info';
            } else if (newProgress >= 50) {
                el.textContent = 'Sedang Berlangsung';
                el.className = 'status-text text-primary';
            } else if (newProgress >= 25) {
                el.textContent = 'Perlu Perhatian';
                el.className = 'status-text text-warning';
            } else if (newProgress > 0) {
                el.textContent = 'Baru Dimulai';
                el.className = 'status-text text-danger';
            } else {
                el.textContent = 'Belum Upload';
                el.className = 'status-text text-muted';
            }
        });
    },

    createDocumentRowHTML(document, index) {
        const formattedDate = document.formatted_uploaded_at ||
                            (document.uploaded_at ? new Date(document.uploaded_at).toLocaleDateString('id-ID') : '-');
        const uploaderName = document.uploader_name || 'System';
        const documentName = document.nama_dokumen || document.display_name || 'Dokumen';

        return `
            <tr data-document-id="${document.id}">
                <td><span>${index}</span></td>
                <td>
                    <div class="document-name">${documentName}</div>
                </td>
                <td>
                    <span class="text-muted">${formattedDate}</span>
                </td>
                <td>
                    <span class="text-muted">${uploaderName}</span>
                </td>
                <td>
                    <div class="action-buttons">
                        <a href="/shared/dokumen/${document.id}"
                        class="btn btn-info-solid btn-action"
                        title="Detail"
                        data-bs-toggle="tooltip">
                            <i class="fas fa-info-circle"></i>
                        </a>
                        <button type="button"
                                class="btn btn-danger-solid btn-action"
                                title="Hapus"
                                data-bs-toggle="tooltip"
                                data-document-id="${document.id}"
                                onclick="deleteDocument(this)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    },

    showSuccessModal(message) {
        const existingModal = document.getElementById('templateSuccessModal');
        if (existingModal) {
            existingModal.remove();
        }

        const modalHTML = `
            <div class="modal fade" id="templateSuccessModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-body text-center py-4">
                            <div class="mb-3">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle"
                                    style="width: 80px; height: 80px;">
                                    <i class="fas fa-check text-success" style="font-size: 2.5rem;"></i>
                                </div>
                            </div>

                            <h4 class="text-success fw-bold mb-3">Berhasil!</h4>
                            <p class="text-muted mb-4">${message}</p>

                            <button type="button"
                                    class="btn btn-success px-4"
                                    data-bs-dismiss="modal">
                                OK
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHTML);

        const modal = new bootstrap.Modal(document.getElementById('templateSuccessModal'));
        modal.show();

        document.getElementById('templateSuccessModal').addEventListener('hidden.bs.modal', function () {
            this.remove();
        });
    },

    showAlert(message, type = 'info') {
        const alertClass = type === 'danger' ? 'alert-danger' :
                          type === 'warning' ? 'alert-warning' : 'alert-info';

        const iconClass = type === 'danger' ? 'fas fa-exclamation-triangle' :
                         type === 'warning' ? 'fas fa-exclamation-circle' : 'fas fa-info-circle';

        const alertHtml = `
            <div class="alert ${alertClass} alert-dismissible fade show position-fixed"
                 style="top: 20px; right: 20px; z-index: 9999; max-width: 350px;" role="alert">
                <i class="${iconClass} me-2"></i>${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;

        $('.alert.position-fixed').remove();
        $('body').append(alertHtml);

        setTimeout(() => {
            $('.alert.position-fixed').fadeOut();
        }, 5000);
    },

    resetForm() {
        $('#uploadTemplateForm')[0].reset();
        $('#uploadTemplateForm .form-control, #uploadTemplateForm .form-select').removeClass('is-invalid is-valid');
        $('.invalid-feedback').text('');

        if (window.standarMultiSelect) {
            window.standarMultiSelect.reset();
        }

        currentTemplateId = null;
        templateValidationInfo = null;

        $('#template_nama_dokumen').val('').attr('placeholder', 'Masukkan nama dokumen');
        $('#file-help-text').text('Pilih file dokumen template').show();
        $('#template_gdrive_link').val('');
        $('#gdrive-link-error').text('');
    }
};

// Export to global scope
window.TemplateManager = TemplateManager;

// ===== DOCUMENT MANAGER =====
const DocumentManager = {
    init() {
        this.setupDeleteModal();
    },

    setupDeleteModal() {
        const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
        if (confirmDeleteBtn) {
            confirmDeleteBtn.addEventListener('click', () => {
                if (!documentToDelete) return;

                confirmDeleteBtn.disabled = true;
                confirmDeleteBtn.innerHTML = '<i></i>Hapus';

                this.deleteDocument(documentToDelete);

                const deleteModal = bootstrap.Modal.getInstance(document.getElementById('deleteModal'));
                if (deleteModal) deleteModal.hide();

                setTimeout(() => {
                    confirmDeleteBtn.disabled = false;
                    confirmDeleteBtn.innerHTML = 'Hapus';
                    documentToDelete = null;
                }, 1000);
            });
        }
    },

    async deleteDocument(documentId) {
        try {
            const response = await fetch('/shared/dokumen/' + documentId + '/delete', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: '_method=DELETE'
            });

            if (response.ok) {
                this.showSuccessModal('Dokumen berhasil dihapus');
                this.removeDocumentFromTable(documentId);

                setTimeout(() => {
                    window.location.reload();
                }, 800); // Ubah dari 1500 ke 800ms
            }

        } catch (error) {
            console.error('Delete error:', error);
            this.showErrorModal('Terjadi kesalahan sistem');
        }
    },

    removeDocumentFromTable(documentId) {
        const documentRow = document.querySelector(`tr[data-document-id="${documentId}"]`);
        if (documentRow) {
            documentRow.remove();

            // Update table after removing row
            if (typeof TableManager !== 'undefined') {
                TableManager.setupTableRows();
                TableManager.performSearch();
            }
        }
    },

    showSuccessModal(message) {
        const successMessage = document.getElementById('successMessage');
        const successModal = new bootstrap.Modal(document.getElementById('successModal'));

        if (successMessage) successMessage.textContent = message;

        // Style the success modal
        const successOkBtn = document.getElementById('successOkBtn');
        if (successOkBtn) {
            successOkBtn.style.backgroundColor = '#28a745';
            successOkBtn.style.borderColor = '#28a745';
            successOkBtn.style.color = 'white';
        }

        const icon = document.querySelector('#successModal .fas');
        const title = document.querySelector('#successModal h4');
        const iconContainer = document.querySelector('#successModal .bg-success-subtle');

        if (icon) {
            icon.className = 'fas fa-check text-success';
            icon.style.color = '#28a745';
        }
        if (title) {
            title.textContent = 'Berhasil!';
            title.className = 'text-success fw-bold mb-3';
            title.style.color = '#28a745';
        }
        if (iconContainer) {
            iconContainer.style.backgroundColor = 'rgba(40, 167, 69, 0.1)';
            iconContainer.style.border = '2px solid rgba(40, 167, 69, 0.2)';
        }

        successModal.show();

        // Handle modal close events
        const handleModalClose = () => {
            window.location.reload();
        };

        // Remove any existing event listeners
        if (successOkBtn) {
            successOkBtn.removeEventListener('click', handleModalClose);
            successOkBtn.addEventListener('click', handleModalClose);
        }

        document.getElementById('successModal').removeEventListener('hidden.bs.modal', handleModalClose);
        document.getElementById('successModal').addEventListener('hidden.bs.modal', handleModalClose);
    },

    showErrorModal(message) {
        const successMessage = document.getElementById('successMessage');
        const successModal = new bootstrap.Modal(document.getElementById('successModal'));
        const icon = document.querySelector('#successModal .fas');
        const title = document.querySelector('#successModal h4');
        const iconContainer = document.querySelector('#successModal .bg-success-subtle');

        // Change to error styling
        if (icon) {
            icon.className = 'fas fa-exclamation-triangle text-danger';
            icon.style.color = '#dc3545';
        }
        if (title) {
            title.textContent = 'Error!';
            title.className = 'text-danger fw-bold mb-3';
            title.style.color = '#dc3545';
        }
        if (iconContainer) {
            iconContainer.style.backgroundColor = 'rgba(220, 53, 69, 0.1)';
            iconContainer.style.border = '2px solid rgba(220, 53, 69, 0.2)';
        }

        if (successMessage) successMessage.textContent = message;
        successModal.show();

        // Reset modal styling when hidden
        document.getElementById('successModal').addEventListener('hidden.bs.modal', function() {
            if (icon) {
                icon.className = 'fas fa-check text-success';
                icon.style.color = '#28a745';
            }
            if (title) {
                title.textContent = 'Berhasil!';
                title.className = 'text-success fw-bold mb-3';
                title.style.color = '#28a745';
            }
            if (iconContainer) {
                iconContainer.style.backgroundColor = 'rgba(40, 167, 69, 0.1)';
                iconContainer.style.border = '2px solid rgba(40, 167, 69, 0.2)';
            }
        }, { once: true });
    },

    // Additional method for refreshing table data from server
    async refreshTableData() {
        try {
            const pathParts = window.location.pathname.split('/');
            const standarId = pathParts[pathParts.length - 1];

            const response = await fetch(`/shared/standar/${standarId}/documents`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Cache-Control': 'no-cache'
                }
            });

            if (response.ok) {
                const data = await response.json();

                if (data.success && data.documents) {
                    this.updateTableWithNewData(data.documents);
                    console.log('Document table refreshed successfully');
                }
            }
        } catch (error) {
            console.error('Refresh table error:', error);
        }
    },

    updateTableWithNewData(documents) {
        const tbody = document.querySelector('.documents-table-card tbody');
        if (!tbody) return;

        // Clear existing rows
        const existingRows = tbody.querySelectorAll('tr[data-document-id]');
        existingRows.forEach(row => row.remove());

        // Add new rows
        if (documents && documents.length > 0) {
            documents.forEach((document, index) => {
                const rowHtml = this.createDocumentRowHTML(document, index + 1);
                tbody.insertAdjacentHTML('beforeend', rowHtml);
            });
        }

        // Reinitialize table manager
        if (typeof TableManager !== 'undefined') {
            TableManager.setupTableRows();
            TableManager.performSearch(); // Reapply current search
        }
    },

    createDocumentRowHTML(document, index) {
        const formattedDate = document.formatted_uploaded_at ||
                            (document.uploaded_at ? new Date(document.uploaded_at).toLocaleDateString('id-ID') : '-');
        const uploaderName = document.uploader_name || 'System';
        const documentName = document.nama_dokumen || document.display_name || 'Dokumen';

        return `
            <tr data-document-id="${document.id}">
                <td><span>${index}</span></td>
                <td>
                    <div class="document-name">${documentName}</div>
                </td>
                <td>
                    <span class="text-muted">${formattedDate}</span>
                </td>
                <td>
                    <span class="text-muted">${uploaderName}</span>
                </td>
                <td>
                    <div class="action-buttons">
                        <a href="/shared/dokumen/${document.id}"
                        class="btn btn-info-solid btn-action"
                        title="Detail"
                        data-bs-toggle="tooltip">
                            <i class="fas fa-info-circle"></i>
                        </a>
                        <button type="button"
                                class="btn btn-danger-solid btn-action"
                                title="Hapus"
                                data-bs-toggle="tooltip"
                                data-document-id="${document.id}"
                                onclick="deleteDocument(this)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    },

    // Method for handling bulk document operations (if needed)
    async bulkDeleteDocuments(documentIds) {
        if (!documentIds || documentIds.length === 0) return;

        const promises = documentIds.map(id => this.deleteDocument(id));

        try {
            await Promise.all(promises);
            console.log('Bulk delete completed successfully');

            // Refresh table after bulk delete
            if (typeof TableManager !== 'undefined' && TableManager.refreshTableData) {
                setTimeout(() => {
                    TableManager.refreshTableData();
                }, 1000);
            }
        } catch (error) {
            console.error('Bulk delete error:', error);
            this.showErrorModal('Gagal menghapus beberapa dokumen');
        }
    },

    // Method for searching documents (integration with search functionality)
    searchDocuments(query) {
        if (typeof TableManager !== 'undefined') {
            // Update search query and perform search
            searchQuery = query.toLowerCase().trim();
            currentPage = 1;
            TableManager.performSearch();
        }
    },

    // Method for filtering documents by date range
    filterDocumentsByDate(startDate, endDate) {
        if (!startDate || !endDate) return;

        // This would integrate with TableManager's filtering system
        if (typeof TableManager !== 'undefined') {
            // Custom date filtering logic would go here
            console.log('Filtering documents by date range:', startDate, 'to', endDate);
        }
    }
};

// Export to global scope
window.DocumentManager = DocumentManager;

// ===== SYSTEM INITIALIZATION =====
const SystemInitializer = {
    init() {
        // Hapus injectCSS() karena CSS sudah ada di file terpisah
        this.initializeManagers();
        this.initializeTooltips();
        this.setupAutoRefresh();
    },

    // HAPUS METHOD injectCSS() karena menyebabkan error

    initializeManagers() {
        const managers = [
            { name: 'TableManager', manager: TableManager },
            { name: 'TemplateManager', manager: TemplateManager },
            { name: 'DocumentManager', manager: DocumentManager }
        ];

        managers.forEach(({ name, manager }) => {
            try {
                if (manager && typeof manager.init === 'function') {
                    manager.init();
                    console.log(`✓ ${name} initialized successfully`);
                } else {
                    console.warn(`⚠ ${name} not available or missing init method`);
                }
            } catch (error) {
                console.error(`✗ Failed to initialize ${name}:`, error);
            }
        });
    },

    initializeTooltips() {
        try {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
            console.log('✓ Tooltips initialized');
        } catch (error) {
            console.warn('Failed to initialize tooltips:', error);
        }
    },

    setupAutoRefresh() {
        checkForAutoRefresh();

        // Check for pending refresh from session storage
        try {
            const pendingRefresh = sessionStorage.getItem('pendingRefresh');
            if (pendingRefresh) {
                const refreshData = JSON.parse(pendingRefresh);

                if (Date.now() - refreshData.timestamp < 10000) {
                    console.log('Pending refresh detected:', refreshData);
                    sessionStorage.removeItem('pendingRefresh');

                    setTimeout(() => {
                        if (typeof TableManager !== 'undefined' && TableManager.refreshTableData) {
                            TableManager.refreshTableData();
                            console.log('✓ Table refreshed automatically');
                        }
                    }, 500);
                } else {
                    sessionStorage.removeItem('pendingRefresh');
                }
            }
        } catch (error) {
            console.warn('Error checking pending refresh:', error);
            sessionStorage.removeItem('pendingRefresh');
        }
    }
};

// ===== ENHANCED EVENT LISTENERS =====
const EventListenerManager = {
    init() {
        this.setupModalEvents();
        this.setupFormEvents();
        this.setupTableEvents();
    },

    setupModalEvents() {
        // Template upload modal events
        $('#uploadTemplateModal').on('shown.bs.modal', function() {
            if (!window.standarMultiSelect) {
                window.standarMultiSelect = new MultiSelectStandar('template_standar');
            }

            setTimeout(() => {
                if (window.standarMultiSelect) {
                    window.standarMultiSelect.autoSelectCurrentStandar();
                }
                $('#template_nama_dokumen').focus();
            }, 200);
        });

        $('#uploadTemplateModal').on('hidden.bs.modal', function() {
            if (typeof TemplateManager !== 'undefined') {
                TemplateManager.resetForm();
            }
        });
    },

    setupFormEvents() {
        // Enhanced interactions for template items
        $(document).on('mouseenter', '.template-upload-success', function() {
            const $this = $(this);
            if (!$this.attr('data-bs-original-title')) {
                $this.attr('title', 'Dokumen sudah terupload. Lihat detail di tabel "Dokumen Standar" di bawah.');
                $this.attr('data-bs-toggle', 'tooltip');
                $this.attr('data-bs-placement', 'top');

                new bootstrap.Tooltip($this[0]);
            }
        });

        // Input length limiter
        $('#template_nama_dokumen').on('input', function() {
            const value = $(this).val().trim();

            if (value.length > 255) {
                $(this).val(value.substring(0, 255));
            }
        });
    },

    setupTableEvents() {
        // Table refresh event
        $(document).on('table-refreshed', function(e, data) {
            console.log('Table refresh completed:', data);
        });

        // Template upload success event
        $(document).on('template-upload-success', function(e, data) {
            console.log('Template upload success:', data);

            setTimeout(() => {
                if (typeof TableManager !== 'undefined' && TableManager.refreshTableData) {
                    TableManager.refreshTableData();
                }
            }, 1000);
        });
    }
};

// ===== FINAL INITIALIZATION =====
// Wait for DOM and initialize everything
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeSystem);
} else {
    initializeSystem();
}

function initializeSystem() {
    console.log('=== SYSTEM INITIALIZATION ===');

    try {
        // Initialize core system
        SystemInitializer.init();

        // Initialize event listeners
        EventListenerManager.init();

        // Set up global error handling
        $(document).ajaxError(function(event, xhr, settings) {
            if (settings.url && settings.url.includes('/shared/template/upload')) {
                console.error('Upload error:', xhr.responseText);

                const errorMessages = {
                    419: 'Sesi telah berakhir. Silakan refresh halaman dan coba lagi.',
                    413: 'File terlalu besar. Maksimal ukuran file adalah 10MB.'
                };

                if (errorMessages[xhr.status] && typeof TemplateManager !== 'undefined') {
                    const alertType = xhr.status === 419 ? 'warning' : 'danger';
                    TemplateManager.showAlert(errorMessages[xhr.status], alertType);
                }
            }
        });

        console.log('✓ System initialization completed successfully');

    } catch (error) {
        console.error('✗ System initialization failed:', error);
    }
}

// ===== SHARE DOCUMENT FUNCTIONALITY =====
async function shareDocument(buttonElement) {
    const documentId = buttonElement.getAttribute('data-document-id');

    try {
        // Show loading state
        buttonElement.disabled = true;
        buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        const response = await fetch(`/shared/dokumen/${documentId}/generate-share`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        });

        const data = await response.json();

        // Reset button
        buttonElement.disabled = false;
        buttonElement.innerHTML = '<i class="fas fa-share-alt"></i>';

        if (data.success) {
            showShareModal(data.share_url, data.short_token, documentId, data.share);
        } else {
            showAlert(data.message || 'Gagal membuat link berbagi', 'danger');
        }
    } catch (error) {
        console.error('Error:', error);
        buttonElement.disabled = false;
        buttonElement.innerHTML = '<i class="fas fa-share-alt"></i>';
        showAlert('Terjadi kesalahan saat membuat link berbagi', 'danger');
    }
}

function showShareModal(shareUrl, shortToken, documentId, shareData) {
    const modalHTML = `
        <div class="modal fade" id="shareModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title">
                            <i></i>Bagikan Dokumen
                        </h5>
                    </div>
                    <div class="modal-body">
                        <!-- Share URL -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Link</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="shareUrlInput" value="${shareUrl}" readonly>
                                <button class="btn btn-success" type="button" onclick="copyShareLink()">
                                    <i></i> Salin
                                </button>
                            </div>
                        </div>

                        <!-- Info Text -->
                        <p class="text-muted mb-0" style="font-size: 0.875rem;">
                            <i class="fas fa-info-circle me-1"></i>
                            Link ini dapat diakses oleh siapa saja tanpa perlu login
                        </p>

                        <div id="copySuccessMessage" class="alert alert-success mt-2 mb-0" style="display: none;">
                            <i class="fas fa-check-circle me-1"></i> Link berhasil disalin!
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-danger" onclick="revokeShare(${documentId})">
                            <i></i> Cabut Akses
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;

    const existingModal = document.getElementById('shareModal');
    if (existingModal) {
        existingModal.remove();
    }

    document.body.insertAdjacentHTML('beforeend', modalHTML);
    const modal = new bootstrap.Modal(document.getElementById('shareModal'));
    modal.show();
}

function copyShareLink() {
    const input = document.getElementById('shareUrlInput');
    input.select();
    input.setSelectionRange(0, 99999); // For mobile

    navigator.clipboard.writeText(input.value).then(() => {
        const successMsg = document.getElementById('copySuccessMessage');
        successMsg.style.display = 'block';

        setTimeout(() => {
            successMsg.style.display = 'none';
        }, 3000);
    }).catch(() => {
        // Fallback for older browsers
        document.execCommand('copy');
        const successMsg = document.getElementById('copySuccessMessage');
        successMsg.style.display = 'block';

        setTimeout(() => {
            successMsg.style.display = 'none';
        }, 3000);
    });
}

async function revokeShare(documentId) {
    if (!confirm('Apakah Anda yakin ingin mencabut akses berbagi? Link yang sudah dibagikan tidak akan bisa diakses lagi.')) {
        return;
    }

    try {
        const response = await fetch(`/shared/dokumen/${documentId}/revoke-share`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        });

        const data = await response.json();

        if (data.success) {
            showAlert('Link berbagi berhasil dicabut', 'success');
            const modal = bootstrap.Modal.getInstance(document.getElementById('shareModal'));
            modal.hide();
        } else {
            showAlert(data.message || 'Gagal mencabut link berbagi', 'danger');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('Terjadi kesalahan saat mencabut link berbagi', 'danger');
    }
}

function showAlert(message, type = 'info') {
    const alertClass = type === 'danger' ? 'alert-danger' :
                      type === 'success' ? 'alert-success' :
                      type === 'warning' ? 'alert-warning' : 'alert-info';

    const iconClass = type === 'danger' ? 'fas fa-exclamation-triangle' :
                     type === 'success' ? 'fas fa-check-circle' :
                     type === 'warning' ? 'fas fa-exclamation-circle' : 'fas fa-info-circle';

    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show position-fixed"
             style="top: 20px; right: 20px; z-index: 9999; max-width: 350px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);"
             role="alert">
            <i class="${iconClass} me-2"></i>${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;

    $('.alert.position-fixed').remove();
    $('body').append(alertHtml);

    setTimeout(() => {
        $('.alert.position-fixed').fadeOut(300, function() {
            $(this).remove();
        });
    }, 5000);
}

// Export to global scope
window.shareDocument = shareDocument;
window.copyShareLink = copyShareLink;
window.revokeShare = revokeShare;

// ===== PAGINATION FORCE VISIBLE FUNCTIONS =====
window.forcePaginationVisible = function() {
    const elements = [
        { id: 'documentPagination', display: 'flex' },
        { class: '.pagination-wrapper', display: 'flex' },
        { class: '.table-info', display: 'block' }
    ];

    elements.forEach(({ id, class: className, display }) => {
        const element = id ? document.getElementById(id) : document.querySelector(className);
        if (element) {
            element.style.setProperty('display', display, 'important');
            element.style.setProperty('visibility', 'visible', 'important');
            element.style.setProperty('opacity', '1', 'important');
        }
    });

    console.log('✓ Pagination forced visible');
};

// ===== EXPORT ALL MANAGERS =====
window.TableManager = TableManager;
window.TemplateManager = TemplateManager;
window.DocumentManager = DocumentManager;
window.SystemInitializer = SystemInitializer;
window.EventListenerManager = EventListenerManager;

// Expose additional methods
window.toggleSearchMode = function() {
    if (typeof TableManager !== 'undefined') {
        TableManager.toggleSearchMode();
    }
};

window.clearSearch = function() {
    if (typeof TableManager !== 'undefined') {
        TableManager.clearSearch();
    }
};

console.log('=== PAGINATION FIX SYSTEM LOADED ===');
console.log('Available functions:');
console.log('- forcePaginationVisible()');
console.log('- deleteDocument(buttonElement)');
console.log('- getCurrentStandardId()');
console.log('- checkProgressCelebration()');
</script>
@endpush