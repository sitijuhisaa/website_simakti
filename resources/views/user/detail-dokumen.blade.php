@extends('layouts.dashboard')

@section('title', 'Detail Dokumen - SIMAKTI')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/user/detail-dokumen.css') }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
{{-- Header Detail Dokumen --}}
<div class="detail-header">
    <h1>Detail Dokumen</h1>
</div>

{{-- Button Kembali --}}
<div class="back-button-section">
    <a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-back">
        <i class="fas fa-arrow-left me-2"></i>Kembali
    </a>
</div>

<div class="document-detail-container">
    {{-- Card Informasi Dokumen --}}
    <div class="info-card">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i></i>
                    Informasi Dokumen
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-item">
                            <strong>Nama Dokumen</strong>
                            <div>{{ $document->nama_dokumen ?? $document->name ?? 'Tidak ada nama dokumen' }}</div>
                        </div>
                        <div class="info-item">
                            <strong>Deskripsi</strong>
                            <div>{{ $document->deskripsi ?? 'Tidak ada deskripsi' }}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-item">
                            <strong>Standar Terkait</strong>
                            <div>
                                @if(method_exists($document, 'getRelatedStandar'))
                                    @php $relatedStandards = $document->getRelatedStandar(); @endphp
                                    @if($relatedStandards && $relatedStandards->count() > 0)
                                        @foreach($relatedStandards as $standar)
                                            @php
                                                // Map warna berdasarkan ID standar seperti di dashboard
                                                $badgeClass = match($standar->id) {
                                                    1 => 'standar-1', // Biru
                                                    2 => 'standar-2', // Hijau
                                                    3 => 'standar-3', // Ungu
                                                    4 => 'standar-4', // Orange
                                                    5 => 'standar-5', // Merah
                                                    6 => 'standar-6', // Teal
                                                    7 => 'standar-7', // Biru tua
                                                    8 => 'standar-8', // Pink
                                                    9 => 'standar-9', // Kuning
                                                    default => 'standar-default'
                                                };
                                            @endphp
                                            <span class="badge rounded-pill {{ $badgeClass }} me-2 mb-1">
                                                Standar {{ $standar->id }}
                                            </span>
                                        @endforeach
                                    @else
                                        <span class="text-muted">Tidak ada standar terkait</span>
                                    @endif
                                @else
                                    <span class="text-muted">Tidak ada standar terkait</span>
                                @endif
                            </div>
                        </div>
                        <div class="info-item">
                            <strong>Dokumen</strong>
                            <div>
                                @if($document->upload_type === 'link')
                                    {{-- Jika upload via Google Drive link --}}
                                    <div class="d-flex gap-2 align-items-center">
                                        <button class="btn btn-primary btn-sm" onclick="openGoogleDriveLink('{{ $document->file_path }}')" title="Buka di Google Drive">
                                            <i></i>Buka
                                        </button>

                                        <button class="btn btn-warning btn-sm" onclick="openEditModalEnhanced()" title="Edit dokumen">
                                            <i></i>Edit
                                        </button>
                                    </div>
                                @elseif($document->hasFile())
                                    {{-- Jika upload file biasa --}}
                                    <div class="d-flex gap-2 align-items-center">
                                        <button class="btn btn-primary btn-sm" onclick="openDocumentWithFormatCheck()" title="Buka dokumen">
                                            <i></i>Buka
                                        </button>

                                        <a href="{{ route('shared.document.download', $document->id) }}"
                                        class="btn btn-success btn-sm"
                                        onclick="handleDownloadClick(event)"
                                        title="Download dokumen">
                                            <i></i>Unduh
                                        </a>

                                        <button class="btn btn-warning btn-sm" onclick="openEditModalEnhanced()" title="Edit dokumen">
                                            <i></i>Edit
                                        </button>
                                    </div>
                                @else
                                    <div class="alert alert-warning mb-0">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        Belum ada file yang diupload
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Dokumen - DESIGN SEPERTI CONTOH --}}
<div class="modal fade" id="editDocumentModal" tabindex="-1" aria-labelledby="editDocumentModalLabel" aria-hidden="true" style="overflow: visible;">
    <div class="modal-dialog modal-dialog-centered" style="overflow: visible; max-width: 1000px !important;">
        <div class="modal-content edit-modal-content" style="overflow: visible;">
            <div class="modal-header edit-modal-header">
                <h5 class="modal-title edit-modal-title" id="editDocumentModalLabel">
                    Edit Dokumen
                </h5>
            </div>
            <div class="edit-modal-divider"></div>
            <div class="modal-body edit-modal-body">
                <form id="editDocumentForm" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    {{-- Nama Dokumen --}}
                    <div class="edit-form-group">
                        <label for="editNamaDokumen" class="edit-form-label">
                            Nama Dokumen <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="edit-form-control"
                               id="editNamaDokumen"
                               name="nama_dokumen"
                               value="{{ $document->nama_dokumen ?? $document->name ?? '' }}"
                               required
                               maxlength="255"
                               placeholder="Masukkan nama dokumen">
                        <div class="edit-invalid-feedback"></div>
                    </div>

                    {{-- Deskripsi --}}
                    <div class="edit-form-group">
                        <label for="editDeskripsi" class="edit-form-label">
                            Deskripsi (Opsional)
                        </label>
                        <textarea class="edit-form-control edit-textarea"
                                  id="editDeskripsi"
                                  name="deskripsi"
                                  rows="3"
                                  maxlength="1000"
                                  placeholder="Masukkan deskripsi dokumen">{{ $document->deskripsi ?? $document->notes ?? '' }}</textarea>
                        <div class="edit-invalid-feedback"></div>
                    </div>

                    {{-- Input Tag Standar --}}
                    <div class="edit-form-group">
                        <label for="editTagSearchInput" class="edit-form-label">
                            Standar
                            <span class="text-danger">*</span>
                            <small class="text-muted">(Pilih standar yang sesuai)</small>
                        </label>

                        <div class="edit-tags-container">
                            {{-- Tag Input Field with Selected Tags Inside --}}
                            <div class="edit-tag-input-wrapper">
                                <div class="edit-tag-input-field" id="editTagInputField">

                                    {{-- Selected Tags Inside Input --}}
                                    <div class="edit-tags-inside-input" id="editTagsInsideInput">
                                        {{-- Selected tags will appear here --}}
                                    </div>

                                    <input type="text"
                                        class="edit-tag-search-input"
                                        id="editTagSearchInput"
                                        placeholder="Add a tag..."
                                        autocomplete="off">
                                    <i class="fas fa-chevron-down edit-dropdown-arrow" id="editDropdownArrow"></i>
                                </div>

                                {{-- Dropdown List --}}
                                <div class="edit-tag-dropdown" id="editTagDropdown" style="display: none;">
                                    <div class="edit-tag-dropdown-content">
                                        @if(isset($allStandards) && $allStandards->count() > 0)
                                            @foreach($allStandards as $standardItem)
                                            <div class="edit-tag-option"
                                                data-value="{{ $standardItem->id }}"
                                                data-code="Standar {{ $standardItem->id }}"
                                                data-name="{{ $standardItem->nama_standar }}">
                                                Standar {{ $standardItem->id }}
                                            </div>
                                            @endforeach
                                        @else
                                            {{-- Fallback data dengan nama yang benar --}}
                                            <div class="edit-tag-option" data-value="1" data-code="Standar 1" data-name="Standar Visi Misi">
                                                Standar 1
                                            </div>
                                            <div class="edit-tag-option" data-value="2" data-code="Standar 2" data-name="Standar Tata Pamong">
                                                Standar 2
                                            </div>
                                            <div class="edit-tag-option" data-value="3" data-code="Standar 3" data-name="Standar Mahasiswa">
                                                Standar 3
                                            </div>
                                            <div class="edit-tag-option" data-value="4" data-code="Standar 4" data-name="Standar Sumber Daya Manusia">
                                                Standar 4
                                            </div>
                                            <div class="edit-tag-option" data-value="5" data-code="Standar 5" data-name="Standar Keuangan, Sarana dan Prasarana">
                                                Standar 5
                                            </div>
                                            <div class="edit-tag-option" data-value="6" data-code="Standar 6" data-name="Standar Pendidikan">
                                                Standar 6
                                            </div>
                                            <div class="edit-tag-option" data-value="7" data-code="Standar 7" data-name="Standar Penelitian">
                                                Standar 7
                                            </div>
                                            <div class="edit-tag-option" data-value="8" data-code="Standar 8" data-name="Standar Pengabdian Kepada Masyarakat">
                                                Standar 8
                                            </div>
                                            <div class="edit-tag-option" data-value="9" data-code="Standar 9" data-name="Standar Luaran dan Capaian Tridharma">
                                                Standar 9
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Hidden inputs for form submission --}}
                            <div id="editHiddenInputs">
                                {{-- Hidden inputs will be generated here --}}
                            </div>
                        </div>

                        <div class="edit-invalid-feedback"></div>
                    </div>

                    {{-- Upload File Standar --}}
                    <div class="edit-form-group">
                        <label for="editFile" class="edit-form-label">
                            File Standar
                            <small class="text-muted" style="font-weight: 400;">(Maks. 10 MB)</small>
                        </label>
                        <div class="edit-file-input-container">
                            <input type="file"
                                class="edit-file-input"
                                id="editFile"
                                name="file"
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                            <div class="edit-file-placeholder">
                                <span class="edit-file-button">Choose File</span>
                                <span class="edit-file-name">No file chosen</span>
                            </div>
                        </div>
                        <div class="edit-invalid-feedback"></div>
                    </div>

                    {{-- Link Google Drive --}}
                    <div class="edit-form-group">
                        <label for="editGdriveUrl" class="edit-form-label">
                            Link Google Drive
                            <small class="text-muted" style="font-weight: 400;">(Opsional - Untuk file besar)</small>
                        </label>
                        <input type="url"
                            class="edit-form-control"
                            id="editGdriveUrl"
                            name="gdrive_url"
                            placeholder="https://drive.google.com/file/d/..."
                            style="padding: 0.5rem 0.75rem; font-size: 0.85rem;">
                        <div class="edit-invalid-feedback"></div>
                    </div>
                </form>
            </div>
            <div class="modal-footer edit-modal-footer" style="padding: 1rem 1.5rem 1.5rem 1.5rem !important;">
                <button type="button" class="btn edit-btn-cancel" data-bs-dismiss="modal">
                    Batal
                </button>
                <button type="button" class="btn edit-btn-upload" onclick="submitEditForm()">
                    Simpan Perubahan
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Header Title Dokumen Tambahan --}}
<div class="additional-docs-title-section">
    <h2>Dokumen Tambahan</h2>
</div>

{{-- Button Dokumen Tambahan --}}
<div class="additional-docs-button-section">
    <button type="button" class="btn btn-additional-docs" onclick="openAdditionalDocsModal()">
        <i class="fas fa-plus me-2"></i>Dokumen
    </button>
</div>

{{-- Modal Upload Dokumen Tambahan--}}
<div class="modal fade" id="additionalDocsModal" tabindex="-1" aria-labelledby="additionalDocsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="additionalDocsModalLabel">
                    Upload Dokumen Tambahan
                </h5>
            </div>
            <div class="modal-divider"></div>
            <div class="modal-body">
                <form id="additionalDocsForm" enctype="multipart/form-data">
                    @csrf

                    {{-- Choice Buttons --}}
                    <div class="simple-tabs">
                        <button type="button" class="tab-btn active" id="fileTab">Upload File</button>
                        <button type="button" class="tab-btn" id="gdriveTab">Google Drive</button>
                    </div>

                    {{-- INFO HELPER --}}
                    <div class="upload-info-helper mb-3" style="background-color: #e7f3ff; border-left: 4px solid #2196F3; padding: 0.75rem; border-radius: 4px; font-size: 0.85rem;">
                        <i class="fas fa-info-circle text-primary me-2"></i>
                        <strong>Tips:</strong>
                        <span id="helperText">
                            File maksimal 10MB. Untuk file lebih besar, gunakan tab <strong>Google Drive</strong>.
                        </span>
                    </div>

                    {{-- File Upload Section --}}
                    <div class="upload-section" id="fileUploadSection">
                        <div class="upload-area-simple" id="uploadArea">
                            <div class="upload-icon-simple">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <div class="upload-title-simple">Klik untuk upload atau drag & drop file di sini</div>
                            <div class="upload-subtitle-simple">Format yang didukung: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, PNG, HTML</div>
                            <div class="upload-limit-simple">Maksimal 10MB per file</div>
                            <input type="file" id="additionalFilesInput" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.htm,.html" style="display: none;">
                        </div>

                        <div class="uploaded-files-compact" id="uploadedFilesList">
                        </div>
                    </div>

                    {{-- Google Drive Section --}}
                    <div class="upload-section" id="gdriveSection" style="display: none;">
                        <div class="form-group">
                            <label for="gdriveNameInput" class="form-label">
                                Nama Dokumen <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control"
                                   id="gdriveNameInput"
                                   name="gdrive_name">
                        </div>

                        <div class="form-group">
                            <label for="gdriveUrlInput" class="form-label">
                                URL Google Drive <span class="text-danger">*</span>
                            </label>
                            <input type="url"
                                   class="form-control"
                                   id="gdriveUrlInput"
                                   name="gdrive_url">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Batal
                </button>
                <button type="button" class="btn btn-primary" onclick="uploadAdditionalDocs()" id="uploadButton">
                    Upload
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Error Upload - TAMBAHKAN INI --}}
<div class="modal fade" id="uploadErrorModal" tabindex="-1" aria-labelledby="uploadErrorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center py-4">
                <div class="mb-3">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
                        style="width: 60px; height: 60px; background-color: rgba(220, 53, 69, 0.1); border: 2px solid rgba(220, 53, 69, 0.2);">
                        <i class="fas fa-exclamation-triangle" style="font-size: 2rem; color: #dc3545;"></i>
                    </div>
                </div>
                <h4 class="fw-bold mb-3" style="color: #dc3545;">Error!</h4>
                <p class="text-muted mb-4" id="uploadErrorMessage">Terjadi kesalahan</p>
                <button type="button" class="btn px-4" data-bs-dismiss="modal"
                        style="background-color: #dc3545; border-color: #dc3545; color: white;">
                    OK
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Section Daftar Dokumen Tambahan dengan Filter dan Search --}}
<div class="additional-docs-list-section" id="additionalDocsListSection">
    <div class="card">
        <div class="card-header">
            {{-- Filter dan Search Container --}}
            <div class="filter-search-container">
                <div class="filter-section">
                    <label for="entriesFilter">Tampilkan</label>
                    <select id="entriesFilter">
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="150">150</option>
                        <option value="200">200</option>
                    </select>
                    <span>entri</span>
                </div>
                <div class="search-section">
                    <label for="searchInput" class="form-label me-2 mb-0 fw-bold">Cari</label>
                    <input type="text" id="searchInput">
                </div>
            </div>
        </div>
        <div class="card-body">
            <div id="additionalDocsList">
                <div class="no-documents text-center">
                    <i></i>
                    <p>Belum ada dokumen tambahan yang diupload</p>
                </div>
            </div>

            <div class="table-info mt-3" style="display: block !important; visibility: visible !important;">
                <div class="pagination-wrapper" style="display: flex !important; justify-content: space-between !important; align-items: center !important; visibility: visible !important;">
                    <div class="pagination-info">
                        Menampilkan <span id="showingStart">{{ isset($documents) && $documents->count() > 0 ? '1' : '0' }}</span>
                        sampai <span id="showingEnd">{{ isset($documents) ? min(50, $documents->count()) : '0' }}</span>
                        dari <span id="totalEntries">{{ isset($documents) ? $documents->count() : 0 }}</span> entri
                    </div>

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
@endsection

@push('scripts')
<script>
let currentDocuments = [];
let filteredDocuments = [];
let currentPage = 1;
let entriesPerPage = 50;
let searchTimeout = null;
let isSearchMode = false;
let originalPreviousUrl = null;

if (typeof allDocumentsData === 'undefined') {
    var allDocumentsData = [];
}

function getDocumentId() {
    try {
        @if(isset($document))
            return {{ $document->id }};
        @endif
    } catch (error) {
        console.log('Error getting document ID from Blade:', error);
    }

    const urlMatch = window.location.href.match(/\/shared\/dokumen\/(\d+)/);
    if (urlMatch) {
        return parseInt(urlMatch[1]);
    }

    const metaDocId = document.querySelector('meta[name="document-id"]');
    if (metaDocId) {
        return parseInt(metaDocId.getAttribute('content'));
    }

    console.error('Document ID not found');
    return null;
}

function showSuccessMessage(message) {
    const existingModal = document.getElementById('successModal');
    if (existingModal) {
        existingModal.remove();
    }

    const modalHTML = `
        <div class="modal fade" id="successModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center py-4">
                        <div class="mb-3">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
                                style="width: 60px; height: 60px; background-color: rgba(40, 167, 69, 0.1); border: 2px solid rgba(40, 167, 69, 0.2);">
                                <i class="fas fa-check" style="font-size: 2.5rem; color: #28a745;"></i>
                            </div>
                        </div>
                        <h4 class="fw-bold mb-3" style="color: #28a745;">Berhasil!</h4>
                        <p class="text-muted mb-4">${message}</p>
                        <button type="button" class="btn px-4" data-bs-dismiss="modal"
                                style="background-color: #28a745; border-color: #28a745; color: white;">
                            OK
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('beforeend', modalHTML);

    const modal = new bootstrap.Modal(document.getElementById('successModal'));
    modal.show();

    const okButton = document.querySelector('#successModal .btn');
    okButton.addEventListener('mouseenter', function() {
        this.style.backgroundColor = '#218838';
        this.style.borderColor = '#1e7e34';
    });

    okButton.addEventListener('mouseleave', function() {
        this.style.backgroundColor = '#28a745';
        this.style.borderColor = '#28a745';
    });

    document.getElementById('successModal').addEventListener('hidden.bs.modal', function () {
        this.remove();
    });
}

function showConfirmationModal(title, message, onConfirm) {
    const existingModal = document.getElementById('confirmationModal');
    if (existingModal) {
        existingModal.remove();
    }

    const modalHTML = `
        <div class="modal fade" id="confirmationModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center py-4">
                        <div class="mb-3">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle"
                                style="width: 60px; height: 60px;">
                                <i class="fas fa-exclamation-triangle text-warning" style="font-size: 2.5rem;"></i>
                            </div>
                        </div>
                        <h4 class="text-warning fw-bold mb-3">${title}</h4>
                        <p class="text-muted mb-4">${message}</p>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-warning px-4" id="confirmBtn">Ya, Lanjutkan</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('beforeend', modalHTML);

    const modal = new bootstrap.Modal(document.getElementById('confirmationModal'));
    modal.show();

    document.getElementById('confirmBtn').addEventListener('click', function() {
        modal.hide();
        if (onConfirm && typeof onConfirm === 'function') {
            onConfirm();
        }
    });

    document.getElementById('confirmationModal').addEventListener('hidden.bs.modal', function () {
        this.remove();
    });
}

function showUploadError(message) {
    // Gunakan Bootstrap Toast atau buat custom
    const toastHtml = `
        <div class="position-fixed top-0 end-0 p-3" style="z-index: 9999;">
            <div class="toast show align-items-center text-white bg-danger border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('beforeend', toastHtml);

    // Auto remove setelah 5 detik
    setTimeout(() => {
        const toasts = document.querySelectorAll('.toast');
        toasts.forEach(toast => {
            toast.classList.remove('show');
            setTimeout(() => toast.parentElement.remove(), 300);
        });
    }, 5000);
}

function validateFile(file) {
    const result = {
        isValid: true,
        errors: [],
        warnings: []
    };

    const maxSize = 10 * 1024 * 1024;
    if (file.size > maxSize) {
        result.isValid = false;
        result.errors.push('Ukuran file maksimal 10MB');
        return result;
    }

    if (file.size === 0) {
        result.isValid = false;
        result.errors.push('File kosong atau rusak');
        return result;
    }

    const allowedTypes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'image/jpeg',
        'image/png',
        'text/html'
    ];

    const fileExtension = file.name.split('.').pop().toLowerCase();
    const allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'htm', 'html'];

    const isValidMimeType = allowedTypes.includes(file.type);
    const isValidExtension = allowedExtensions.includes(fileExtension);

    if (!isValidMimeType && !isValidExtension) {
        result.isValid = false;
        result.errors.push('Format file tidak didukung. Gunakan PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, PNG, atau HTML');
        return result;
    }

    if (fileExtension === 'htm' || fileExtension === 'html') {
        if (file.type === '' || file.type === 'application/octet-stream') {
            result.warnings.push('File HTML terdeteksi berdasarkan ekstensi. Pastikan file tidak rusak.');
        }

        const htmlMimeTypes = ['text/html', 'application/xhtml+xml'];

        if (!htmlMimeTypes.includes(file.type) && file.type !== '') {
            result.warnings.push(`MIME type tidak standar untuk HTML: ${file.type}`);
        }
    }

    return result;
}

function openDocumentWithFormatCheck() {
    @if(isset($document))
        const fileName = '{{ $document->file_name ?? $document->nama_file ?? "" }}';
        const fileExtension = fileName.split('.').pop().toLowerCase();

        const nonPreviewableExtensions = ['docx', 'xlsx', 'xls', 'ppt', 'pptx']; // HTML tidak masuk di sini karena bisa di-preview

        if (nonPreviewableExtensions.includes(fileExtension)) {
            showFormatNotPreviewableModal(fileExtension.toUpperCase());
            return;
        }
    @endif

    openPreviewInNewTab();
}

function showFormatNotPreviewableModal(format) {
    const existingModal = document.getElementById('formatNotPreviewableModal');
    if (existingModal) {
        existingModal.remove();
    }

    const modalHTML = `
        <div class="modal fade" id="formatNotPreviewableModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center py-4">
                        <div class="mb-3">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-info-subtle"
                                style="width: 60px; height: 60px;">
                                <i class="fas fa-info-circle text-info" style="font-size: 2.5rem;"></i>
                            </div>
                        </div>
                        <h4 class="text-info fw-bold mb-3">Format ${format}</h4>
                        <p class="text-muted mb-4">
                            Dokumen dengan format ${format} tidak dapat menampilkan preview.
                            Silakan unduh untuk melihat dokumennya.
                        </p>
                        <button type="button"
                                class="btn px-4"
                                data-bs-dismiss="modal"
                                style="background-color: #28a745; border-color: #28a745; color: white;">
                            OK
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('beforeend', modalHTML);

    const modal = new bootstrap.Modal(document.getElementById('formatNotPreviewableModal'));
    modal.show();

    document.getElementById('formatNotPreviewableModal').addEventListener('hidden.bs.modal', function () {
        this.remove();
    });
}

function preg_match(pattern, string) {
    const regex = new RegExp(pattern.slice(1, -1));
    return regex.test(string);
}

function formatFileSize(bytes) {
    if (bytes === 0 || !bytes) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

function openPreviewInNewTab() {
    @if(isset($document))
        const fileName = '{{ $document->file_name ?? $document->nama_file ?? "" }}';
        const fileExtension = fileName.split('.').pop().toLowerCase();

        const nonPreviewableExtensions = ['docx', 'xlsx'];

        if (nonPreviewableExtensions.includes(fileExtension)) {
            alert(`File dengan format ${fileExtension.toUpperCase()} tidak dapat di-preview. Silakan gunakan tombol "Unduh" untuk mengakses file.`);
            return;
        }
    @endif

    const documentId = getDocumentId();

    const timestamp = new Date().getTime();
    const previewUrl = `/shared/dokumen/${documentId}/preview?v=${timestamp}&_=${Math.random()}`;

    const newTab = window.open(previewUrl, '_blank');

    if (!newTab || newTab.closed || typeof newTab.closed == 'undefined') {
        const button = document.querySelector('button[onclick="openPreviewInNewTab()"]');
        if (button) {
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Membuka...';
            button.disabled = true;

            setTimeout(() => {
                button.innerHTML = originalText;
                button.disabled = false;
            }, 2000);
        }

        const link = document.createElement('a');
        link.href = previewUrl;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}

function isPreviewableFile(fileName) {
    if (!fileName) return false;

    const extension = fileName.split('.').pop().toLowerCase();
    const previewableExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'txt', 'doc'];
    const nonPreviewableExtensions = ['docx', 'xlsx', 'xls'];

    return !nonPreviewableExtensions.includes(extension);
}

function handleDownloadClick(event) {
    const button = event.target.closest('a');
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Mengunduh...';
    button.style.pointerEvents = 'none';

    setTimeout(() => {
        button.innerHTML = originalText;
        button.style.pointerEvents = 'auto';
    }, 3000);

    return true;
}

function openEditModalEnhanced() {
    console.log('Opening edit modal...');

    const form = document.getElementById('editDocumentForm');
    if (form) {
        form.reset();
    }

    document.getElementById('editTagsInsideInput').innerHTML = '';
    document.getElementById('editHiddenInputs').innerHTML = '';

    resetFileVisual();
    clearValidationStates();

    const modal = new bootstrap.Modal(document.getElementById('editDocumentModal'));
    modal.show();

    setTimeout(() => {
        setupEditModalEventListeners();
        updateSubmitButtonState();
    }, 200);
}

function setupEditModalEventListeners() {
    console.log('Setting up edit modal event listeners...');

    const fileInput = document.getElementById('editFile');
    if (fileInput) {
        const newFileInput = fileInput.cloneNode(true);
        fileInput.parentNode.replaceChild(newFileInput, fileInput);

        newFileInput.addEventListener('change', handleFileChange);

        const fileContainer = document.querySelector('.edit-file-placeholder');
        if (fileContainer) {
            fileContainer.addEventListener('click', () => newFileInput.click());
        }
    }

    const nameInput = document.getElementById('editNamaDokumen');
    if (nameInput) {
        nameInput.addEventListener('input', validateAndUpdateButton);
        nameInput.addEventListener('blur', validateAndUpdateButton);
    }

    const submitBtn = document.querySelector('.edit-btn-upload');
    if (submitBtn) {
        submitBtn.removeAttribute('onclick');
        const newSubmitBtn = submitBtn.cloneNode(true);
        submitBtn.parentNode.replaceChild(newSubmitBtn, submitBtn);

        newSubmitBtn.addEventListener('click', handleSubmitClick);
    }

    setupEditTagSelector();
}

function setupEditTagSelector() {
    const editTagInputField = document.getElementById('editTagInputField');
    const editTagSearchInput = document.getElementById('editTagSearchInput');
    const editTagDropdown = document.getElementById('editTagDropdown');
    const editDropdownArrow = document.getElementById('editDropdownArrow');
    const editSelectedTagsContainer = document.getElementById('editTagsInsideInput');
    const editHiddenInputsContainer = document.getElementById('editHiddenInputs');

    if (!editTagInputField || !editTagSearchInput || !editTagDropdown) {
        console.warn('Edit tag selector elements not found');
        return;
    }

    let editSelectedTags = new Set();
    let editAllOptions = [];

    document.querySelectorAll('.edit-tag-option').forEach(option => {
        editAllOptions.push({
            value: option.dataset.value,
            code: option.dataset.code,
            name: option.dataset.name,
            element: option
        });
    });

    loadExistingStandards();

    editTagInputField.addEventListener('click', (e) => {
        e.stopPropagation();
        toggleEditDropdown();
    });

    editTagSearchInput.addEventListener('input', (e) => {
        filterEditOptions(e.target.value);
    });

    editTagSearchInput.addEventListener('keydown', (e) => {
        const visibleOptions = editAllOptions.filter(opt => opt.element.style.display !== 'none' && !opt.element.classList.contains('disabled'));

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (visibleOptions.length > 0) {
                const firstOption = visibleOptions[0].element;
                firstOption.focus();
                firstOption.scrollIntoView({ block: 'nearest' });
            }
        } else if (e.key === 'Escape') {
            closeEditDropdown();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (visibleOptions.length === 1) {
                addEditTag(visibleOptions[0]);
                editTagSearchInput.value = '';
                filterEditOptions('');
                closeEditDropdown();
            }
        }
    });

    document.addEventListener('click', (e) => {
        if (!editTagInputField.contains(e.target) && !editTagDropdown.contains(e.target)) {
            closeEditDropdown();
        }
    });

    editTagDropdown.addEventListener('click', (e) => {
        const option = e.target.closest('.edit-tag-option');
        if (option && !option.classList.contains('disabled')) {
            const optionData = editAllOptions.find(opt => opt.value === option.dataset.value);
            if (optionData) {
                addEditTag(optionData);
                editTagSearchInput.value = '';
                filterEditOptions('');
                closeEditDropdown();
            }
        }
    });

    function toggleEditDropdown() {
        const isOpen = editTagDropdown.style.display === 'block';
        if (isOpen) {
            closeEditDropdown();
        } else {
            openEditDropdown();
        }
    }

    function openEditDropdown() {
        editTagDropdown.style.display = 'block';
        editTagDropdown.style.borderColor = '#28a745';
        editTagInputField.classList.add('active');
        editDropdownArrow.classList.add('rotated');
        editTagSearchInput.focus();
        updateEditOptionStates();
    }

    function closeEditDropdown() {
        editTagDropdown.style.display = 'none';
        editTagDropdown.style.borderColor = '#adb5bd';
        editTagInputField.classList.remove('active');
        editDropdownArrow.classList.remove('rotated');
        editTagSearchInput.value = '';
        filterEditOptions('');
    }

    function filterEditOptions(searchTerm) {
        const term = searchTerm.toLowerCase();
        let visibleCount = 0;

        editAllOptions.forEach(option => {
            const matchesSearch = option.code.toLowerCase().includes(term) ||
                                option.name.toLowerCase().includes(term);
            if (matchesSearch) {
                option.element.style.display = 'block';
                visibleCount++;
            } else {
                option.element.style.display = 'none';
            }
        });
    }

    function addEditTag(optionData) {
        if (editSelectedTags.has(optionData.value)) return;

        editSelectedTags.add(optionData.value);

        const tagElement = document.createElement('div');
        tagElement.className = 'tag-inside-item';
        tagElement.dataset.value = optionData.value;
        tagElement.innerHTML = `
            <span title="${optionData.code} - ${optionData.name}">
                ${optionData.code}
            </span>
            <button type="button" class="tag-inside-remove" onclick="EditTagManager.removeEditTag('${optionData.value}')">
                <i class="fas fa-times"></i>
            </button>
        `;

        editSelectedTagsContainer.appendChild(tagElement);

        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'standar_ids[]';
        hiddenInput.value = optionData.value;
        hiddenInput.dataset.tagValue = optionData.value;
        editHiddenInputsContainer.appendChild(hiddenInput);

        updateEditInputFieldState();
        updateEditOptionStates();
        clearEditValidationError();
    }

    function removeEditTag(tagValue) {
        editSelectedTags.delete(tagValue);

        const tagElement = editSelectedTagsContainer.querySelector(`[data-value="${tagValue}"]`);
        if (tagElement) {
            tagElement.remove();
        }

        const hiddenInput = editHiddenInputsContainer.querySelector(`[data-tag-value="${tagValue}"]`);
        if (hiddenInput) {
            hiddenInput.remove();
        }

        updateEditInputFieldState();
        updateEditOptionStates();
    }

    function updateEditInputFieldState() {
        const hasTagsClass = 'has-tags';
        if (editSelectedTags.size > 0) {
            editTagInputField.classList.add(hasTagsClass);
            editTagSearchInput.placeholder = '';
        } else {
            editTagInputField.classList.remove(hasTagsClass);
            editTagSearchInput.placeholder = 'Add a tag...';
        }
    }

    function updateEditOptionStates() {
        editAllOptions.forEach(option => {
            if (editSelectedTags.has(option.value)) {
                option.element.classList.add('disabled');
                option.element.classList.add('selected');
            } else {
                option.element.classList.remove('disabled');
                option.element.classList.remove('selected');
            }
        });
    }

    function clearEditValidationError() {
        const editTagsContainer = document.querySelector('.edit-tags-container');
        const feedback = editTagsContainer?.querySelector('.edit-invalid-feedback');
        if (feedback) {
            feedback.textContent = '';
            editTagsContainer.classList.remove('is-invalid');
        }
    }

    function loadExistingStandards() {
        try {
            @if(isset($document) && method_exists($document, 'standarAkreditasi'))
                const existingStandards = @json($document->standarAkreditasi->pluck('id')->toArray() ?? []);
                existingStandards.forEach(standardId => {
                    const option = editAllOptions.find(opt => opt.value == standardId);
                    if (option) {
                        addEditTag(option);
                    }
                });
            @endif
        } catch (error) {
            console.log('Could not load existing standards:', error);
        }
    }

    function debugStandardsData() {
        console.log('=== DEBUG STANDARDS ===');
        console.log('All options count:', editAllOptions.length);
        editAllOptions.forEach((option, index) => {
            console.log(`${index + 1}. ID: ${option.value}, Code: ${option.code}, Name: ${option.name}`);
        });
        console.log('======================');
    }

    debugStandardsData();

    window.EditTagManager = {
        removeEditTag: removeEditTag,
        getSelectedTags: () => Array.from(editSelectedTags),
        hasSelectedTags: () => editSelectedTags.size > 0,
        clearAll: () => {
            editSelectedTags.clear();
            editSelectedTagsContainer.innerHTML = '';
            editHiddenInputsContainer.innerHTML = '';
            updateEditInputFieldState();
            updateEditOptionStates();
        }
    };
}

function handleFileChange(event) {
    console.log('File changed...');

    const file = event.target.files[0];

    if (!file) {
        resetFileVisual();
        updateSubmitButtonState();
        return;
    }

    console.log('File selected:', file.name);

    updateFileNameDisplay(file.name);

    const validation = validateFile(file);

    if (validation.isValid) {
        console.log('File validation passed');
        showFileSuccess();
    } else {
        console.log('File validation failed:', validation.errors);
        showFileError(validation.errors[0]);
    }

    setTimeout(() => {
        updateSubmitButtonState();
    }, 100);
}

function validateAndUpdateButton() {
    const nameInput = document.getElementById('editNamaDokumen');
    const value = nameInput.value.trim();

    if (value.length >= 3) {
        showFieldSuccess('editNamaDokumen');
    } else if (value.length > 0) {
        showFieldError('editNamaDokumen', 'Nama dokumen minimal 3 karakter');
    } else {
        resetFieldValidation('editNamaDokumen');
    }

    updateSubmitButtonState();
}

function updateSubmitButtonState() {
    console.log('Updating submit button state...');

    const submitBtn = document.querySelector('.edit-btn-upload');
    const nameInput = document.getElementById('editNamaDokumen');
    const fileContainer = document.querySelector('.edit-file-input-container');

    if (!submitBtn) {
        console.log('Submit button not found');
        return;
    }

    let isFormValid = true;
    let errors = [];

    const nameValue = nameInput ? nameInput.value.trim() : '';
    if (!nameValue || nameValue.length < 3) {
        isFormValid = false;
        errors.push('Nama dokumen minimal 3 karakter');
    }

    if (fileContainer && fileContainer.classList.contains('has-error')) {
        isFormValid = false;
        errors.push('File validation error');
    }

    const hasStandards = window.EditTagManager && window.EditTagManager.hasSelectedTags();
    if (!hasStandards) {
        isFormValid = false;
        errors.push('Minimal satu standar harus dipilih');
    }

    console.log('Form validation status:', {
        isValid: isFormValid,
        errors: errors,
        nameLength: nameValue.length,
        fileContainerHasError: fileContainer?.classList.contains('has-error'),
        hasStandards: hasStandards
    });

    if (isFormValid) {
        submitBtn.disabled = false;
        submitBtn.style.setProperty('background-color', '#28a745', 'important');
        submitBtn.style.setProperty('border-color', '#28a745', 'important');
        submitBtn.style.setProperty('color', 'white', 'important');
        submitBtn.style.setProperty('opacity', '1', 'important');
        submitBtn.style.setProperty('cursor', 'pointer', 'important');
        submitBtn.style.setProperty('pointer-events', 'auto', 'important');

        console.log('Button ENABLED (green)');
    } else {
        submitBtn.disabled = true;
        submitBtn.style.setProperty('background-color', '#6c757d', 'important');
        submitBtn.style.setProperty('border-color', '#6c757d', 'important');
        submitBtn.style.setProperty('color', 'white', 'important');
        submitBtn.style.setProperty('opacity', '0.6', 'important');
        submitBtn.style.setProperty('cursor', 'not-allowed', 'important');
        submitBtn.style.setProperty('pointer-events', 'none', 'important');

        console.log('Button DISABLED (gray)');
    }
}

function handleSubmitClick(event) {
    event.preventDefault();
    event.stopPropagation();

    console.log('Submit button clicked');

    const submitBtn = event.target;

    if (submitBtn.disabled || submitBtn.style.pointerEvents === 'none') {
        console.log('Button is disabled - blocking submit');
        alert('Form tidak valid. Silakan perbaiki error terlebih dahulu.');
        return false;
    }

    const fileContainer = document.querySelector('.edit-file-input-container');
    if (fileContainer && fileContainer.classList.contains('has-error')) {
        console.log('File container has error - blocking submit');
        alert('File tidak valid. Silakan perbaiki terlebih dahulu.');
        return false;
    }

    submitEditForm();
}

function submitEditForm() {
    console.log('Submitting edit form...');

    const submitBtn = document.querySelector('.edit-btn-upload');
    const nameInput = document.getElementById('editNamaDokumen');
    const descInput = document.getElementById('editDeskripsi');
    const fileInput = document.getElementById('editFile');

    const nameValue = nameInput.value.trim();
    if (!nameValue || nameValue.length < 3) {
        alert('Nama dokumen minimal 3 karakter');
        return false;
    }

    const hasStandards = window.EditTagManager && window.EditTagManager.hasSelectedTags();
    if (!hasStandards) {
        alert('Pilih minimal satu standar untuk dokumen ini.');
        return false;
    }

    const selectedStandards = window.EditTagManager.getSelectedTags();
    console.log('Selected standards:', selectedStandards);

    if (fileInput.files.length > 0) {
        const file = fileInput.files[0];
        const validation = validateFile(file);

        if (!validation.isValid) {
            alert('File tidak valid: ' + validation.errors.join(', '));
            return false;
        }
    }

    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Menyimpan...';

    const documentId = getDocumentId();
    if (!documentId) {
        alert('Error: Document ID tidak ditemukan. Silakan refresh halaman.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        return;
    }

    const formData = new FormData();
    formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
    formData.append('_method', 'PUT');
    formData.append('nama_dokumen', nameValue);
    formData.append('deskripsi', descInput.value.trim());

    selectedStandards.forEach(standardId => {
        formData.append('standar_ids[]', standardId);
    });

    if (fileInput.files.length > 0) {
        formData.append('file', fileInput.files[0]);
        formData.append('upload_type', 'file');
    }

    const gdriveUrl = document.getElementById('editGdriveUrl').value.trim();
    if (gdriveUrl) {
        formData.append('gdrive_url', gdriveUrl);

        // Jika tidak ada file tapi ada gdrive URL
        if (fileInput.files.length === 0) {
            formData.append('upload_type', 'link');
        }
    }

    console.log('=== FORM DATA DEBUG ===');
    for (let [key, value] of formData.entries()) {
        console.log(key + ':', value);
    }

    const updateUrl = `/shared/dokumen/${documentId}/edit`;
    console.log('Submitting to URL:', updateUrl);

    fetch(updateUrl, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: formData
    })
    .then(response => {
        console.log('Response status:', response.status);

        if (!response.ok) {
            return response.json().then(errorData => {
                console.error('Validation errors:', errorData);
                throw new Error(JSON.stringify(errorData));
            });
        }
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);

        if (data.success) {
            const modal = bootstrap.Modal.getInstance(document.getElementById('editDocumentModal'));
            modal.hide();

            showSuccessMessage('Dokumen berhasil diperbarui!');

            // Update DOM tanpa reload
            updateDocumentInfoDisplay(data);

            // PENTING: Pastikan back button tetap mengarah ke URL yang benar
            updateBackButton();

            if ('caches' in window) {
                caches.keys().then(function(names) {
                    names.forEach(function(name) {
                        caches.delete(name);
                    });
                });
            }
        } else {
            throw new Error(data.message || 'Gagal memperbarui dokumen');
        }
    })
    .catch(error => {
        console.error('Submit error:', error);

        let errorMessage = 'Gagal memperbarui dokumen';

        try {
            const errorData = JSON.parse(error.message);
            if (errorData.errors) {
                const errorList = Object.values(errorData.errors).flat();
                errorMessage = errorList.join('\n');
            } else if (errorData.message) {
                errorMessage = errorData.message;
            }
        } catch (e) {
            errorMessage = error.message;
        }

        alert(errorMessage);
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function updateDocumentInfoDisplay(responseData) {
    console.log('Updating document info display...');

    // Update nama dokumen
    if (responseData.document && responseData.document.nama_dokumen) {
        const nameElements = document.querySelectorAll('.info-item div');
        nameElements.forEach(el => {
            if (el.previousElementSibling && el.previousElementSibling.textContent === 'Nama Dokumen') {
                el.textContent = responseData.document.nama_dokumen;
            }
        });
    }

    // Update deskripsi
    if (responseData.document && responseData.document.deskripsi !== undefined) {
        const descElements = document.querySelectorAll('.info-item div');
        descElements.forEach(el => {
            if (el.previousElementSibling && el.previousElementSibling.textContent === 'Deskripsi') {
                el.textContent = responseData.document.deskripsi || 'Tidak ada deskripsi';
            }
        });
    }

    // Update standar badges jika ada
    if (responseData.standards) {
        updateStandardBadges(responseData.standards);
    }

    console.log('✅ Document info display updated');
}

function updateStandardBadges(standards) {
    const standarItems = document.querySelectorAll('.info-item strong');

    standarItems.forEach(item => {
        if (item.textContent === 'Standar Terkait') {
            const container = item.nextElementSibling;
            if (container) {
                // Clear existing badges
                container.innerHTML = '';

                // Add new badges
                if (standards && standards.length > 0) {
                    standards.forEach(standar => {
                        const badgeClass = `standar-${standar.id}`;
                        const badge = document.createElement('span');
                        badge.className = `badge rounded-pill ${badgeClass} me-2 mb-1`;
                        badge.textContent = `Standar ${standar.id}`;
                        container.appendChild(badge);
                    });
                } else {
                    container.innerHTML = '<span class="text-muted">Tidak ada standar terkait</span>';
                }
            }
        }
    });
}

function showFileSuccess() {
    const container = document.querySelector('.edit-file-input-container');

    // Hapus class error jika ada
    if (container) {
        container.classList.remove('has-error');
        // JANGAN tambahkan has-success
    }

    // Button tetap "Choose File" - tidak berubah
    // Tidak ada perubahan warna atau style
}

function showFileError(message) {
    const container = document.querySelector('.edit-file-input-container');

    // Hanya log error, tidak mengubah tampilan
    if (message) {
        console.log('File validation error:', message);
    }

    // Button tetap "Choose File" - tidak berubah
    // Tidak ada perubahan warna atau style
}

function resetFileVisual() {
    const container = document.querySelector('.edit-file-input-container');

    // Hapus semua class jika ada
    if (container) {
        container.classList.remove('has-error', 'has-success');
    }

    // Reset ke "No file chosen"
    updateFileNameDisplay('No file chosen');
}

function updateFileNameDisplay(fileName) {
    const fileNameSpan = document.querySelector('.edit-file-name');
    if (fileNameSpan) {
        fileNameSpan.textContent = fileName;
    }
}

function clearValidationStates() {
    const inputs = document.querySelectorAll('.edit-form-control');
    const feedbacks = document.querySelectorAll('.edit-invalid-feedback');

    inputs.forEach(input => {
        input.classList.remove('is-invalid', 'is-valid');
    });

    feedbacks.forEach(feedback => {
        feedback.textContent = '';
        feedback.style.display = 'none';
    });
}

function showFieldError(fieldId, message) {
    const field = document.getElementById(fieldId);
    if (!field) return;

    const feedback = field.parentNode.querySelector('.edit-invalid-feedback');

    field.classList.add('is-invalid');
    field.classList.remove('is-valid');

    if (feedback) {
        feedback.textContent = message;
        feedback.style.display = 'block';
    }
}

function showFieldSuccess(fieldId) {
    const field = document.getElementById(fieldId);
    if (!field) return;

    const feedback = field.parentNode.querySelector('.edit-invalid-feedback');

    field.classList.add('is-valid');
    field.classList.remove('is-invalid');

    if (feedback) {
        feedback.style.display = 'none';
    }
}

function resetFieldValidation(fieldId) {
    const field = document.getElementById(fieldId);
    if (!field) return;

    const feedback = field.parentNode.querySelector('.edit-invalid-feedback');

    field.classList.remove('is-valid', 'is-invalid');

    if (feedback) {
        feedback.style.display = 'none';
    }
}

function setupFileUploadArea() {
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('additionalFilesInput');

    if (uploadArea && fileInput) {
        uploadArea.addEventListener('click', () => fileInput.click());

        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');

            const dragHint = uploadArea.querySelector('.drag-hint');
            if (!dragHint) {
                const hint = document.createElement('div');
                hint.className = 'drag-hint';
                hint.innerHTML = `
                    <small class="text-primary">
                        <i class="fas fa-file-import me-1"></i>
                        Lepas file PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, PNG, atau HTML di sini
                    </small>
                `;
                hint.style.cssText = 'position: absolute; bottom: 10px; left: 50%; transform: translateX(-50%); background: rgba(0,123,255,0.1); padding: 5px 10px; border-radius: 4px;';
                uploadArea.style.position = 'relative';
                uploadArea.appendChild(hint);
            }
        });

        uploadArea.addEventListener('dragleave', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');

            const dragHint = uploadArea.querySelector('.drag-hint');
            if (dragHint) {
                dragHint.remove();
            }
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');

            const dragHint = uploadArea.querySelector('.drag-hint');
            if (dragHint) {
                dragHint.remove();
            }

            const files = e.dataTransfer.files;

            const validFiles = [];
            const invalidFiles = [];

            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                const fileExtension = file.name.split('.').pop().toLowerCase();
                const allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];

                if (allowedExtensions.includes(fileExtension)) {
                    validFiles.push(file);
                } else {
                    invalidFiles.push(file.name);
                }
            }

            if (invalidFiles.length > 0) {
                const invalidList = invalidFiles.join(', ');
                alert(`File tidak didukung: ${invalidList}\n\nHanya file dengan format PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, PNG yang diperbolehkan.`);
            }

            if (validFiles.length > 0) {
                const dt = new DataTransfer();
                validFiles.forEach(file => dt.items.add(file));
                fileInput.files = dt.files;

                handleFiles(dt.files);
            }
        });

        fileInput.addEventListener('change', (e) => handleFiles(e.target.files));
    }
}

function handleFiles(files) {
    const filesList = document.getElementById('uploadedFilesList');

    // Clear previous files display
    filesList.innerHTML = '';

    // Validate and display each file
    for (let i = 0; i < files.length; i++) {
        const file = files[i];

        // File size validation
        if (file.size > 10 * 1024 * 1024) {
            showUploadError(`File ${file.name} terlalu besar. Maksimal 10MB per file.`);
            continue;
        }

        // Updated file type validation - TAMBAHAN SUPPORT XLSX
        const allowedTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel', // Excel 97-2003
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', // Excel 2007+ (XLSX)
            'application/vnd.ms-powerpoint', // PowerPoint 97-2003
            'application/vnd.openxmlformats-officedocument.presentationml.presentation', // PowerPoint 2007+ (PPTX)
            'image/jpeg',
            'image/jpg',
            'image/png',
            'text/html'
        ];

        // Enhanced file type checking
        const fileExtension = file.name.split('.').pop().toLowerCase();
        const allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'htm', 'html'];

        // Check both MIME type and extension
        const isValidMimeType = allowedTypes.includes(file.type);
        const isValidExtension = allowedExtensions.includes(fileExtension);

        if (!isValidMimeType && !isValidExtension) {
            showUploadError(`File ${file.name} tidak didukung. Gunakan format PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, PNG, atau HTML.`);
            continue;
        }

        // Special handling for Excel files
        if (fileExtension === 'xlsx' || fileExtension === 'xls') {
            // Additional validation for Excel files if needed
            console.log(`Excel file detected: ${file.name}, type: ${file.type}`);
        }

        // Add file to display list
        addFileToList(file);
    }
}

function addFileToList(file) {
    const filesList = document.getElementById('uploadedFilesList');
    filesList.classList.add('has-files');

    // Show container saat ada file
    filesList.style.display = 'block';

    const fileItem = document.createElement('div');
    fileItem.className = 'uploaded-file-compact';
    fileItem.innerHTML = `
        <div class="file-info-compact">
            <i class="fas fa-file-alt"></i>
            <div class="file-details-compact">
                <div class="file-name-compact">${file.name}</div>
                <div class="file-size-compact">${formatFileSize(file.size)}</div>
            </div>
        </div>
        <div class="file-actions-compact">
            <button type="button" class="btn btn-danger btn-sm" onclick="removeFileCompact(this)" title="Hapus file">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    filesList.appendChild(fileItem);
}

function removeFileCompact(button) {
    const fileItem = button.closest('.uploaded-file-compact');
    const filesList = document.getElementById('uploadedFilesList');

    // HAPUS animasi - langsung remove tanpa transisi
    fileItem.remove();

    // Remove class if empty
    if (filesList.children.length === 0) {
        filesList.classList.remove('has-files');
        filesList.style.display = 'none'; // Hide jika kosong
    }
}

function uploadAdditionalDocs() {
    const activeTab = document.querySelector('.tab-btn.active');

    // Cek tab mana yang aktif berdasarkan ID
    if (activeTab && activeTab.id === 'gdriveTab') {
        uploadGoogleDriveLink();
    } else {
        uploadFiles();
    }
}

function uploadFiles() {
    const fileInput = document.getElementById('additionalFilesInput');
    const uploadButton = document.getElementById('uploadButton');

    // Cek apakah ada file yang dipilih
    if (fileInput.files.length === 0) {
        // Gunakan toast merah seperti gambar 2
        showFileRequiredToast();
        return;
    }

    // Disable button saat proses upload
    uploadButton.disabled = true;
    uploadButton.style.cursor = 'not-allowed';
    uploadButton.style.opacity = '0.7';

    const documentId = getDocumentId();
    const uploadUrl = `/shared/dokumen/${documentId}/additional/upload`;
    const fileCount = fileInput.files.length;

    const formData = new FormData();
    for (let i = 0; i < fileInput.files.length; i++) {
        formData.append('files[]', fileInput.files[i]);
    }

    fetch(uploadUrl, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            const modal = bootstrap.Modal.getInstance(document.getElementById('additionalDocsModal'));
            modal.hide();

            document.getElementById('additionalDocsForm').reset();
            document.getElementById('uploadedFilesList').innerHTML = '';

            const message = fileCount === 1 ?
                '1 dokumen berhasil diupload!' :
                `${fileCount} dokumen berhasil diupload!`;
            showSuccessMessage(message);

            refreshAdditionalDocsList();
        } else {
            throw new Error(data.message || 'Upload gagal');
        }
    })
    .catch(error => {
        console.error('Upload error:', error);
        showUploadError('Gagal upload: ' + error.message);
    })
    .finally(() => {
        uploadButton.disabled = false;
        uploadButton.style.cursor = 'pointer';
        uploadButton.style.opacity = '1';
    });
}

function showFileRequiredToast() {
    // Hapus toast sebelumnya jika ada
    const existingToast = document.getElementById('fileRequiredToast');
    if (existingToast) {
        existingToast.remove();
    }

    const toastHTML = `
        <div id="fileRequiredToast" class="position-fixed top-0 end-0" style="z-index: 99999; margin-top: 20px; margin-right: 20px;">
            <div class="toast show align-items-center text-white bg-danger border-0" role="alert" style="min-width: 320px; max-width: 380px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                <div class="toast-body d-flex align-items-center" style="padding: 0.75rem 1rem;">
                    <i class="fas fa-exclamation-triangle me-2" style="font-size: 1.25rem;"></i>
                    <div style="line-height: 1.4;">
                        <strong style="font-size: 0.95rem; display: block; margin-bottom: 2px;">Silakan pilih file terlebih dahulu.</strong>
                        <span style="font-size: 0.85rem;">File belum dipilih untuk diupload.</span>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('beforeend', toastHTML);

    // Auto dismiss setelah 4 detik
    setTimeout(() => {
        const toast = document.getElementById('fileRequiredToast');
        if (toast) {
            // Fade out animation
            toast.style.transition = 'opacity 0.3s ease-out';
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }
    }, 4000);
}

function uploadGoogleDriveLink() {
    const gdriveUrl = document.getElementById('gdriveUrlInput');
    const gdriveName = document.getElementById('gdriveNameInput');
    const uploadButton = document.getElementById('uploadButton');

    const url = gdriveUrl.value.trim();
    const name = gdriveName.value.trim();

    // Reset validation states
    gdriveUrl.classList.remove('is-invalid');
    gdriveName.classList.remove('is-invalid');

    // Clear previous error messages
    clearGdriveErrors();

    let hasError = false;

    // Validate nama dokumen
    if (!name) {
        gdriveName.classList.add('is-invalid');
        showGdriveFieldError(gdriveName, 'Nama dokumen harus diisi');
        hasError = true;
    }

    // Validate URL
    if (!url) {
        gdriveUrl.classList.add('is-invalid');
        showGdriveFieldError(gdriveUrl, 'URL Google Drive harus diisi');
        hasError = true;
    } else if (!isValidGoogleDriveUrl(url)) {
        gdriveUrl.classList.add('is-invalid');
        showGdriveFieldError(gdriveUrl, 'URL Google Drive tidak valid');
        hasError = true;
    }

    if (hasError) {
        return; // Stop jika ada error
    }

    // Proceed with upload
    uploadButton.disabled = true;

    const documentId = getDocumentId();
    const formData = new FormData();
    formData.append('gdrive_url', url);
    formData.append('gdrive_name', name);

    fetch(`/shared/dokumen/${documentId}/additional/upload-gdrive`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const activeElement = document.activeElement;
            if (activeElement && activeElement.blur) {
                activeElement.blur();
            }

            gdriveName.value = '';
            gdriveUrl.value = '';

            const modal = bootstrap.Modal.getInstance(document.getElementById('additionalDocsModal'));
            modal.hide();

            showSuccessMessage('Link Google Drive berhasil ditambahkan!');
            refreshAdditionalDocsList();
        } else {
            alert('Gagal: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Upload error:', error);
        alert('Terjadi kesalahan saat upload');
    })
    .finally(() => {
        uploadButton.disabled = false;
    });
}

function clearGdriveErrors() {
    const existingFeedbacks = document.querySelectorAll('#gdriveSection .invalid-feedback');
    existingFeedbacks.forEach(fb => fb.remove());
}

// Helper function untuk show error di form Google Drive
function showGdriveFieldError(fieldElement, message) {
    if (!fieldElement) return;

    const feedback = document.createElement('div');
    feedback.className = 'invalid-feedback';
    feedback.style.display = 'block';
    feedback.style.color = '#dc3545';
    feedback.style.fontSize = '0.875rem';
    feedback.style.marginTop = '0.25rem';
    feedback.textContent = message;

    fieldElement.parentElement.appendChild(feedback);
}

function setupGoogleDriveAutoValidation() {
    const gdriveUrl = document.getElementById('gdriveUrlInput');
    const gdriveName = document.getElementById('gdriveNameInput');

    // Auto-clear validation saat user mulai mengetik
    if (gdriveName) {
        gdriveName.addEventListener('input', function() {
            if (this.value.trim().length > 0) {
                this.classList.remove('is-invalid');
                const feedback = this.parentElement.querySelector('.invalid-feedback');
                if (feedback) {
                    feedback.remove();
                }
            }
        });
    }

    if (gdriveUrl) {
        gdriveUrl.addEventListener('input', function() {
            if (this.value.trim().length > 0) {
                this.classList.remove('is-invalid');
                const feedback = this.parentElement.querySelector('.invalid-feedback');
                if (feedback) {
                    feedback.remove();
                }
            }
        });
    }
}

// Helper function untuk validasi URL Google Drive
function isValidGoogleDriveUrl(url) {
    const drivePatterns = [
        /^https:\/\/drive\.google\.com\/file\/d\//,
        /^https:\/\/drive\.google\.com\/drive\/folders\//,
        /^https:\/\/docs\.google\.com\//
    ];

    return drivePatterns.some(pattern => pattern.test(url));
}

function setupGoogleDriveValidation() {
    const gdriveUrl = document.getElementById('gdriveUrlInput');
    const gdriveName = document.getElementById('gdriveNameInput');
    const uploadButton = document.getElementById('uploadButton');

    function validateGoogleDriveForm() {
        const url = gdriveUrl.value.trim();
        const name = gdriveName.value.trim();

        const isValid = name.length > 0 && url.length > 0 && isValidGoogleDriveUrl(url);

        // Enable/disable button based on validation
        if (isValid) {
            uploadButton.disabled = false;
            uploadButton.style.opacity = '1';
            uploadButton.style.cursor = 'pointer';
            uploadButton.style.backgroundColor = '#28a745';
        } else {
            uploadButton.disabled = true;
            uploadButton.style.opacity = '0.6';
            uploadButton.style.cursor = 'not-allowed';
            uploadButton.style.backgroundColor = '#6c757d';
        }
    }

    if (gdriveUrl && gdriveName) {
        gdriveUrl.addEventListener('input', validateGoogleDriveForm);
        gdriveName.addEventListener('input', validateGoogleDriveForm);

        // Initial validation saat modal dibuka
        validateGoogleDriveForm();
    }
}

// Helper function untuk show error di form
function showFieldError(fieldId, message) {
    const field = document.getElementById(fieldId);
    if (!field) return;

    // Cari atau buat feedback element
    let feedback = field.parentElement.querySelector('.invalid-feedback');
    if (!feedback) {
        feedback = document.createElement('div');
        feedback.className = 'invalid-feedback';
        feedback.style.display = 'block';
        feedback.style.color = '#dc3545';
        feedback.style.fontSize = '0.875rem';
        feedback.style.marginTop = '0.25rem';
        field.parentElement.appendChild(feedback);
    }

    feedback.textContent = message;
    feedback.style.display = 'block';
}

function handleGoogleDriveDownload(url) {
    if (!url) {
        alert('Link Google Drive tidak tersedia');
        return;
    }

    // Buka langsung ke Google Drive - tidak ada download fisik
    window.open(url, '_blank', 'noopener,noreferrer');
}

function refreshAdditionalDocsList() {
    console.log('Refreshing additional documents list...');

    // Tampilkan loading state minimal
    const listContainer = document.getElementById('additionalDocsList');

    const documentId = getDocumentId();
    const listUrl = `/shared/dokumen/${documentId}/additional/list`;

    // Fetch dengan cache control untuk kecepatan
    fetch(listUrl, {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'Cache-Control': 'no-cache', // Pastikan data terbaru
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success && data.documents && data.documents.length > 0) {
            displayDocumentsTable(data.documents, documentId);

            // Initialize controls tanpa delay
            initializeTableControls();
        } else {
            displayEmptyStateWithPagination();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        displayErrorStateWithPagination(`Gagal memuat dokumen: ${error.message}`);
    });
}

function displayDocumentsTable(documents) {
    console.log('displayDocumentsTable called with:', documents.length, 'documents');

    currentDocuments = documents;
    filteredDocuments = documents;
    currentPage = 1;

    renderTableWithPagination();

    console.log('Table displayed successfully with pagination');
}

function displayLoadingState() {
    const listContainer = document.getElementById('additionalDocsList');
    listContainer.innerHTML = `
        <div class="empty-table-container">
            <div class="empty-table-header">
                <table class="documents-table table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Dokumen</th>
                            <th>Tanggal</th>
                            <th>Upload Oleh</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
            <div class="empty-table-body">
                <i class="fas fa-spinner fa-spin fa-2x text-primary mb-3"></i>
                <p class="text-muted">Memuat dokumen tambahan...</p>
            </div>
        </div>
    `;
}

function displayEmptyStateWithPagination() {
    const listContainer = document.getElementById('additionalDocsList');
    listContainer.innerHTML = `
        <div class="empty-table-container">
            <div class="empty-table-header">
                <table class="documents-table table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Dokumen</th>
                            <th>Tanggal</th>
                            <th>Upload Oleh</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
            <div class="empty-table-body">
                <p>Belum ada dokumen tambahan yang diupload</p>
            </div>
        </div>
    `;

    // PENTING: Update pagination info dan navigation bahkan untuk empty state
    updatePaginationInfo(0, 0, 0);

    // PAKSA tampilkan pagination dengan teks Indonesian
    const pagination = document.getElementById('documentPagination');
    if (pagination) {
        pagination.className = 'pagination pagination-custom-indo';
        pagination.innerHTML = `
            <li class="page-item disabled">
                <span class="page-link">Sebelumnya</span>
            </li>
            <li class="page-item active">
                <span class="page-link">1</span>
            </li>
            <li class="page-item disabled">
                <span class="page-link">Selanjutnya</span>
            </li>
        `;
    }
}

function displayErrorStateWithPagination(message) {
    const listContainer = document.getElementById('additionalDocsList');
    listContainer.innerHTML = `
        <div class="empty-table-container">
            <div class="empty-table-header">
                <table class="documents-table table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Dokumen</th>
                            <th>Tanggal</th>
                            <th>Upload Oleh</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
            <div class="empty-table-body">
                <i class="fas fa-exclamation-triangle fa-2x mb-3 text-warning"></i>
                <p class="text-danger mb-3">${message}</p>
                <button class="btn btn-sm btn-outline-primary" onclick="refreshAdditionalDocsList()">
                    <i class="fas fa-redo me-1"></i>Coba Lagi
                </button>
            </div>
        </div>
    `;

    // Update pagination info for error state
    updatePaginationInfo(0, 0, 0);
    updatePaginationNavigation(0);
}

function previewAdditionalDoc(docId) {
    const documentId = getDocumentId();
    const previewUrl = `/shared/dokumen/${documentId}/additional/${docId}/preview`;
    window.open(previewUrl, '_blank');
}

function deleteAdditionalDoc(docId) {
    showDeleteConfirmationModal(docId);
}

function showDeleteConfirmationModal(docId) {
    const existingModal = document.getElementById('deleteConfirmModal');
    if (existingModal) {
        existingModal.remove();
    }

    const modalHTML = `
        <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center py-4">
                        <div class="mb-3">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle"
                                style="width: 60px; height: 60px;">
                                <i class="fas fa-exclamation-triangle text-danger" style="font-size: 2.5rem;"></i>
                            </div>
                        </div>

                        <h4 class="text-danger fw-bold mb-3">Konfirmasi Hapus</h4>
                        <p class="text-muted mb-4">
                            Apakah Anda yakin ingin menghapus dokumen ini?<br>
                            Tindakan ini tidak dapat dibatalkan.
                        </p>

                        <div class="d-flex gap-2 justify-content-center">
                            <button type="button"
                                    class="btn btn-secondary px-4"
                                    data-bs-dismiss="modal">
                                Batal
                            </button>
                            <button type="button"
                                    class="btn btn-danger px-4"
                                    id="confirmDeleteBtn"
                                    onclick="executeDelete(${docId})">
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('beforeend', modalHTML);

    const modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
    modal.show();

    document.getElementById('deleteConfirmModal').addEventListener('hidden.bs.modal', function () {
        this.remove();
    });
}

function executeDelete(docId) {
    const documentId = getDocumentId();
    const deleteUrl = `/shared/dokumen/${documentId}/additional/${docId}`;

    const confirmBtn = document.getElementById('confirmDeleteBtn');
    const originalHtml = confirmBtn.innerHTML;
    confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menghapus...';
    confirmBtn.disabled = true;

    fetch(deleteUrl, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const deleteModal = bootstrap.Modal.getInstance(document.getElementById('deleteConfirmModal'));
            deleteModal.hide();

            showSuccessMessage('Dokumen berhasil dihapus!');

            setTimeout(() => {
                refreshAdditionalDocsList();
            }, 500);

        } else {
            throw new Error(data.message || 'Gagal menghapus dokumen');
        }
    })
    .catch(error => {
        console.error('Delete error:', error);
        alert('Gagal menghapus dokumen: ' + error.message);

        confirmBtn.innerHTML = originalHtml;
        confirmBtn.disabled = false;
    });
}

function renderTableWithPagination() {
    const searchInput = document.getElementById('searchInput');
    const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';

    // Filter documents
    if (!isSearchMode) {
        filteredDocuments = currentDocuments.filter(doc => {
            const text = `${doc.nama_file} ${doc.uploader_name || ''}`.toLowerCase();
            return text.includes(searchTerm);
        });
    }

    const totalEntries = filteredDocuments.length;
    const totalPages = Math.ceil(totalEntries / entriesPerPage);
    const startIndex = (currentPage - 1) * entriesPerPage;
    const endIndex = Math.min(startIndex + entriesPerPage, totalEntries);
    const currentEntries = filteredDocuments.slice(startIndex, endIndex);

    // Render search info if needed
    renderSearchInfo(searchTerm);

    // Render table
    renderTable(currentEntries, startIndex);

    // Render pagination controls
    renderPaginationControls(totalEntries, totalPages, startIndex, endIndex);
}

function renderSearchInfo(searchTerm) {
    if (!isSearchMode || !searchTerm) return;

    const searchWords = searchTerm.split(/\s+/).filter(word => word.length > 0);
    const listContainer = document.getElementById('additionalDocsList');

    if (searchWords.length > 1) {
        const currentMode = getCurrentSearchMode();
        const modeText = currentMode === 'strict' ? 'Ketat (Semua kata)' : 'Fleksibel (Minimal 1 kata)';

        // Tambahkan info search di atas tabel
        const searchInfoHtml = `
            <div class="search-info-banner mb-3" style="background-color: #e3f2fd; border: 1px solid #bbdefb; border-radius: 6px; padding: 0.75rem 1rem;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-primary">
                            <i class="fas fa-search me-1"></i>
                            <strong>Pencarian Multi-Kata:</strong> "${searchTerm}"
                        </small>
                        <br>
                        <small class="text-muted">
                            Mode: ${modeText} | Kata kunci: ${searchWords.map(w => `"${w}"`).join(', ')} |
                            Ditemukan ${filteredDocuments.length} hasil
                        </small>
                    </div>
                    <div class="search-controls">
                        <button type="button" class="btn btn-outline-primary btn-sm me-1" onclick="toggleSearchMode()" style="font-size: 0.75rem; padding: 0.25rem 0.5rem;">
                            <i class="fas fa-cog me-1"></i>Mode
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearEnhancedSearch()" style="font-size: 0.75rem; padding: 0.25rem 0.5rem;">
                            <i class="fas fa-times me-1"></i>Bersihkan
                        </button>
                    </div>
                </div>
            </div>
        `;

        // Insert sebelum tabel
        const existingInfo = listContainer.querySelector('.search-info-banner');
        if (existingInfo) {
            existingInfo.remove();
        }

        listContainer.insertAdjacentHTML('afterbegin', searchInfoHtml);
    }
}

function renderTable(entries, startIndex) {
    const listContainer = document.getElementById('additionalDocsList');
    const documentId = getDocumentId();

    if (entries.length === 0) {
        listContainer.innerHTML = `
            <div class="empty-table-container">
                <div class="empty-table-header">
                    <table class="documents-table table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Dokumen</th>
                                <th>Tanggal</th>
                                <th>Upload Oleh</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
                <div class="empty-table-body">
                    <p>Tidak ditemukan data yang sesuai</p>
                </div>
            </div>
        `;
        return;
    }

    let tableHtml = `
        <table class="documents-table table table-sm mb-0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Dokumen</th>
                    <th>Tanggal</th>
                    <th>Upload Oleh</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
    `;

    entries.forEach((doc, index) => {
        const uploaderName = doc.uploader_name || 'Tidak diketahui';
        const displayNumber = startIndex + index + 1;

        // PERBAIKAN: Bersihkan nama file dari ekstensi
        const originalFileName = doc.nama_file;
        const cleanFileName = removeFileExtension(originalFileName);

        let displayDate = doc.created_at;
        if (!displayDate || displayDate === 'Tanggal tidak valid') {
            if (doc.created_at_iso) {
                try {
                    displayDate = formatIndonesianDate(doc.created_at_iso);
                } catch (e) {
                    displayDate = 'Tanggal tidak tersedia';
                }
            } else {
                displayDate = 'Tanggal tidak tersedia';
            }
        }

        tableHtml += `
            <tr data-doc-id="${doc.id}">
                <td>${displayNumber}</td>
                <td title="File asli: ${originalFileName}">
                    ${cleanFileName}
                </td>
                <td>${displayDate}</td>
                <td>${uploaderName}</td>
                <td>
                    <div class="action-buttons">
                        <button type="button" class="btn btn-action btn-preview" onclick="${doc.upload_type === 'gdrive_link' ? `openGoogleDriveDirectly('${doc.path_file}')` : `previewAdditionalDocWithFormatCheck(${doc.id}, '${originalFileName}')`}" title="${doc.upload_type === 'gdrive_link' ? 'Buka Google Drive' : 'Buka dokumen'}">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${doc.upload_type === 'gdrive_link' ?
                            `<button type="button" class="btn btn-action btn-download-gdrive" onclick="handleGoogleDriveDownload('${doc.path_file}')" title="Buka file di Google Drive">
                                <i class="fab fa-google-drive"></i>
                            </button>` :
                            `<a href="/shared/dokumen/${documentId}/additional/${doc.id}/download" class="btn btn-action btn-download" title="Unduh dokumen">
                                <i class="fas fa-download"></i>
                            </a>`
                        }
                        <button type="button" class="btn btn-action btn-delete" onclick="deleteAdditionalDoc(${doc.id})" title="Hapus dokumen">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });

    tableHtml += `
            </tbody>
        </table>
    `;

    listContainer.innerHTML = tableHtml;
}

function openGoogleDriveLink(url) {
    if (!url) {
        alert('Link Google Drive tidak tersedia');
        return;
    }

    // Buka link Google Drive di tab baru
    window.open(url, '_blank', 'noopener,noreferrer');
}

function openGoogleDriveDirectly(url) {
    if (!url) {
        alert('Link Google Drive tidak tersedia');
        return;
    }

    // Buka langsung di tab baru
    window.open(url, '_blank', 'noopener,noreferrer');
}

function previewAdditionalDocWithFormatCheck(docId, fileName) {
    const fileExtension = fileName.split('.').pop().toLowerCase();
    const nonPreviewableExtensions = ['docx', 'xlsx', 'xls', 'ppt', 'pptx']; // HTML tidak masuk di sini

    if (nonPreviewableExtensions.includes(fileExtension)) {
        showFormatNotPreviewableModal(fileExtension.toUpperCase());
        return;
    }

    previewAdditionalDoc(docId);
}

function renderPaginationControls(totalEntries, totalPages, startIndex, endIndex) {
    const listContainer = document.getElementById('additionalDocsList');

    // Update pagination info
    updatePaginationInfo(totalEntries, startIndex, endIndex);

    // Update pagination navigation
    updatePaginationNavigation(totalPages);
}

function updatePaginationInfo(totalEntries, startIndex, endIndex) {
    const showingStart = document.getElementById('showingStart');
    const showingEnd = document.getElementById('showingEnd');
    const totalEntriesSpan = document.getElementById('totalEntries');

    if (showingStart) {
        showingStart.textContent = totalEntries === 0 ? '0' : (startIndex + 1).toString();
    }

    if (showingEnd) {
        showingEnd.textContent = endIndex.toString();
    }

    if (totalEntriesSpan) {
        totalEntriesSpan.textContent = totalEntries.toString();
    }
}

function updatePaginationNavigation(totalPages) {
    const pagination = document.getElementById('documentPagination');

    if (!pagination) return;

    // PENTING: Ganti class ke Indonesian style
    pagination.className = 'pagination pagination-custom-indo';

    // Clear existing pagination
    pagination.innerHTML = '';

    // Previous button - SELALU tampilkan dengan teks "Sebelumnya"
    const prevItem = document.createElement('li');
    prevItem.className = `page-item ${currentPage === 1 || filteredDocuments.length === 0 ? 'disabled' : ''}`;

    if (currentPage === 1 || filteredDocuments.length === 0) {
        prevItem.innerHTML = '<span class="page-link">Sebelumnya</span>';
    } else {
        prevItem.innerHTML = '<a class="page-link" href="#" data-action="prev">Sebelumnya</a>';
    }

    pagination.appendChild(prevItem);

    // Page numbers (only show if there are pages)
    if (totalPages > 0) {
        const maxVisiblePages = 5;
        let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
        let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);

        // Adjust start page if we're near the end
        if (endPage - startPage + 1 < maxVisiblePages) {
            startPage = Math.max(1, endPage - maxVisiblePages + 1);
        }

        for (let i = startPage; i <= endPage; i++) {
            const pageItem = document.createElement('li');
            pageItem.className = `page-item ${i === currentPage ? 'active' : ''}`;

            if (i === currentPage) {
                pageItem.innerHTML = `<span class="page-link">${i}</span>`;
            } else {
                pageItem.innerHTML = `<a class="page-link" href="#" data-action="page" data-page="${i}">${i}</a>`;
            }

            pagination.appendChild(pageItem);
        }
    }

    // Next button - SELALU tampilkan dengan teks "Selanjutnya"
    const nextItem = document.createElement('li');
    nextItem.className = `page-item ${currentPage >= totalPages || totalPages === 0 || filteredDocuments.length === 0 ? 'disabled' : ''}`;

    if (currentPage >= totalPages || totalPages === 0 || filteredDocuments.length === 0) {
        nextItem.innerHTML = '<span class="page-link">Selanjutnya</span>';
    } else {
        nextItem.innerHTML = '<a class="page-link" href="#" data-action="next">Selanjutnya</a>';
    }

    pagination.appendChild(nextItem);

    // PENTING: Setup event listeners setelah membuat pagination
    setupPaginationEventListeners();
}


function setupPaginationEventListeners() {
    const pagination = document.getElementById('documentPagination');

    if (!pagination) return;

    pagination.addEventListener('click', function(e) {
        e.preventDefault();

        const target = e.target.closest('a');
        if (!target) return;

        const action = target.dataset.action;
        const totalPages = Math.ceil(filteredDocuments.length / entriesPerPage);

        if (action === 'prev' && currentPage > 1) {
            currentPage--;
        } else if (action === 'next' && currentPage < totalPages) {
            currentPage++;
        } else if (action === 'page') {
            const newPage = parseInt(target.dataset.page);
            if (newPage >= 1 && newPage <= totalPages) {
                currentPage = newPage;
            }
        }

        renderTableWithPagination();
    });
}

function changePage(page) {
    const totalPages = Math.ceil(filteredDocuments.length / entriesPerPage);

    if (page < 1 || page > totalPages) {
        return;
    }

    console.log(`Changing to page ${page} of ${totalPages}`);
    currentPage = page;
    renderTableWithPagination();
}

function initializeTableControls() {
    console.log('Initializing table controls...');

    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.removeEventListener('input', handleSearch);
        searchInput.addEventListener('input', handleSearch);
        console.log('Search control initialized');
    }

    const entriesFilter = document.getElementById('entriesFilter');
    if (entriesFilter) {
        entriesFilter.removeEventListener('change', handleEntriesFilter);
        entriesFilter.addEventListener('change', handleEntriesFilter);
        entriesFilter.value = entriesPerPage;
        console.log('Entries filter initialized with value:', entriesPerPage);
    }

    // Initialize pagination event listeners
    setupPaginationEventListeners();
}

function handleSearch(event) {
    const searchTerm = event.target.value.toLowerCase().trim();
    currentPage = 1; // Reset ke halaman pertama

    console.log('🔍 Search triggered:', searchTerm);

    // Clear previous timeout
    clearTimeout(searchTimeout);

    if (searchTerm.length === 0) {
        // Jika search kosong, tampilkan data normal
        isSearchMode = false;
        renderTableWithPagination();
        return;
    }

    if (searchTerm.length < 2) {
        console.log('Search term too short, minimum 2 characters required');
        return;
    }

    // Set timeout untuk avoid excessive calls
    searchTimeout = setTimeout(() => {
        isSearchMode = true;

        // PERBAIKAN: Gunakan pencarian normal untuk semua jenis pencarian
        // Deteksi multi-word tapi tetap gunakan method yang sama
        const searchWords = searchTerm.split(/\s+/).filter(word => word.length > 0);

        if (searchWords.length > 1) {
            console.log('🔍 Multi-word search detected:', searchWords);
            console.log('🔍 Using normal table filtering for multi-word search');
        }

        // Gunakan method normal filtering untuk semua pencarian
        performNormalTableSearch(searchTerm, searchWords);
    }, 300); // 300ms debounce
}

function performNormalTableSearch(searchTerm, searchWords) {
    console.log('🔍 Performing normal table search:', {
        original_term: searchTerm,
        words: searchWords,
        word_count: searchWords.length
    });

    // Filter documents menggunakan algoritma yang sudah ada tapi dengan dukungan multi-word
    filteredDocuments = currentDocuments.filter(doc => {
        return performMultiWordFilter(doc, searchWords, getCurrentSearchMode());
    });

    // Render hasil dengan tabel normal
    renderTableWithPagination();
}

function performMultiWordFilter(doc, searchWords, searchMode = 'flexible') {
    if (!doc || searchWords.length === 0) return false;

    // Gabungkan semua text yang bisa dicari
    const searchableText = [
        doc.nama_file || '',
        doc.uploader_name || '',
        doc.deskripsi || '',
        doc.file_name || ''
    ].join(' ').toLowerCase();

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
}

function performMultiWordSearch(searchTerm, searchWords) {
    console.log('🔍 Performing multi-word search:', {
        original_term: searchTerm,
        words: searchWords,
        word_count: searchWords.length
    });

    showSearchLoading();

    const documentId = getDocumentId();

    if (!documentId) {
        console.error('Document ID not found');
        showSearchError('Document ID tidak ditemukan');
        return;
    }

    // Construct enhanced search URL
    const searchUrl = `/shared/dokumen/${documentId}/search`;
    const searchParams = new URLSearchParams({
        search: searchTerm,
        search_mode: 'flexible', // atau 'strict' untuk semua kata harus ada
        include_additional: 'true',
        multi_word: 'true'
    });

    // Perform enhanced search request
    fetch(searchUrl + '?' + searchParams.toString(), {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Multi-word search response received:', data);

        if (data.success) {
            displayMultiWordSearchResults(data.data, searchTerm, searchWords);
        } else {
            showSearchError(data.message || 'Pencarian gagal');
        }
    })
    .catch(error => {
        console.error('Multi-word search error:', error);
        showSearchError('Terjadi kesalahan saat melakukan pencarian: ' + error.message);
    });
}

function displayMultiWordSearchResults(searchData, searchTerm, searchWords) {
    console.log('Displaying multi-word search results:', {
        search_term: searchTerm,
        words: searchWords,
        results: searchData
    });

    const listContainer = document.getElementById('additionalDocsList');
    if (!listContainer) {
        console.error('Additional docs list container not found');
        return;
    }

    const { query, search_terms, results, statistics } = searchData;

    if (!results || results.length === 0) {
        displayNoMultiWordResults(searchTerm, searchWords);
        return;
    }

    // PERBAIKAN: Enhanced display untuk multi-word search
    listContainer.innerHTML = `
        <div class="multi-word-search-results">
            <div class="search-results-header mb-3">
                <div class="alert alert-info">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-search me-2"></i>
                            <strong>Pencarian Multi-Kata: "${query}"</strong>
                            <br>
                            <small class="text-muted">
                                Kata kunci: ${search_terms.map(term => `"${term}"`).join(', ')} |
                                Ditemukan ${statistics.total_results} hasil dengan ${statistics.total_matches} kecocokan
                            </small>
                        </div>
                        <div class="search-actions">
                            <button type="button" class="btn btn-outline-secondary btn-sm me-2" onclick="toggleSearchMode()">
                                <i class="fas fa-cog me-1"></i>Mode Pencarian
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearEnhancedSearch()">
                                <i class="fas fa-times me-1"></i>Bersihkan
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="search-results-container">
                ${results.map((result, index) => createMultiWordResultCard(result, index + 1, searchWords)).join('')}
            </div>

            <div class="search-results-footer mt-3">
                <div class="alert alert-light">
                    <small class="text-muted">
                        💡 <strong>Tips:</strong> Gunakan tanda kutip untuk pencarian frase exact, atau pisahkan kata dengan spasi untuk pencarian fleksibel.
                    </small>
                </div>
            </div>
        </div>
    `;
}

function createMultiWordResultCard(result, index, searchWords) {
    const cardClass = result.type === 'main_document' ? 'border-primary' : 'border-info';
    const headerClass = result.type === 'main_document' ? 'bg-primary text-white' : 'bg-info text-white';
    const iconClass = result.type === 'main_document' ? 'fas fa-file-alt' : 'fas fa-paperclip';

    // PERBAIKAN: Bersihkan nama dari ekstensi
    const originalTitle = result.title || 'Dokumen';
    const cleanTitle = removeFileExtension(originalTitle);

    // Enhanced match analysis untuk multi-word
    const matchAnalysis = analyzeMultiWordMatches(result.matches || [], searchWords);

    return `
        <div class="multi-word-result-card mb-3">
            <div class="card ${cardClass}">
                <div class="card-header ${headerClass}">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0" title="File asli: ${originalTitle}">
                                <i class="${iconClass} me-2"></i>
                                ${cleanTitle}
                                <span class="badge bg-light text-dark ms-2">
                                    ${result.match_count || 1} kecocokan
                                </span>
                                ${matchAnalysis.completeness_badge}
                            </h6>
                            <small>${result.subtitle || ''}</small>
                        </div>
                        <div class="btn-group">
                            <a href="${result.preview_url}" target="_blank" class="btn btn-light btn-sm" title="Preview">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="${result.download_url}" class="btn btn-light btn-sm" title="Download">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="match-completeness mb-2">
                        <small class="text-muted">
                            <i class="fas fa-chart-pie me-1"></i>
                            Kelengkapan kata: ${matchAnalysis.matched_words_count}/${searchWords.length} kata ditemukan
                            ${matchAnalysis.progress_bar}
                        </small>
                    </div>

                    ${createEnhancedMatchesList(result.matches || [], searchWords)}

                    ${result.uploaded_by ? `
                        <div class="document-meta mt-2">
                            <small class="text-muted">
                                <i class="fas fa-user me-1"></i>Diupload oleh: ${result.uploaded_by}
                                <i class="fas fa-calendar me-1 ms-2"></i>pada ${result.uploaded_at}
                            </small>
                        </div>
                    ` : ''}
                </div>
            </div>
        </div>
    `;
}

function setupAutoCleanNames() {
    // Observer untuk mendeteksi perubahan DOM pada tabel
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.type === 'childList') {
                // Cek apakah ada tabel baru yang ditambahkan
                const addedNodes = Array.from(mutation.addedNodes);
                const hasNewTable = addedNodes.some(node =>
                    node.nodeType === 1 &&
                    (node.querySelector('.documents-table') ||
                     node.querySelector('.search-result-card') ||
                     node.querySelector('.multi-word-result-card'))
                );

                if (hasNewTable) {
                    // Delay sedikit untuk memastikan DOM sudah settle
                    setTimeout(() => {
                        cleanDocumentNamesInTable();
                        cleanSearchResultNames();
                    }, 100);
                }
            }
        });
    });

    // Observe perubahan pada container utama
    const additionalDocsList = document.getElementById('additionalDocsList');
    if (additionalDocsList) {
        observer.observe(additionalDocsList, {
            childList: true,
            subtree: true
        });
    }
}

function analyzeMultiWordMatches(matches, searchWords) {
    const matchedWords = new Set();

    // Ekstrak kata-kata yang ditemukan dari matches
    matches.forEach(match => {
        const content = (match.content || '').toLowerCase();
        searchWords.forEach(word => {
            if (content.includes(word.toLowerCase())) {
                matchedWords.add(word.toLowerCase());
            }
        });
    });

    const matchedWordsCount = matchedWords.size;
    const totalWords = searchWords.length;
    const completenessPercentage = Math.round((matchedWordsCount / totalWords) * 100);

    // Badge untuk kelengkapan
    let completenessBadge = '';
    if (completenessPercentage === 100) {
        completenessBadge = '<span class="badge bg-success ms-1">Semua kata</span>';
    } else if (completenessPercentage >= 50) {
        completenessBadge = '<span class="badge bg-warning ms-1">Sebagian kata</span>';
    } else {
        completenessBadge = '<span class="badge bg-secondary ms-1">Sedikit kata</span>';
    }

    // Progress bar mini
    const progressBar = `
        <div class="progress ms-2" style="width: 100px; height: 8px;">
            <div class="progress-bar ${completenessPercentage === 100 ? 'bg-success' : completenessPercentage >= 50 ? 'bg-warning' : 'bg-secondary'}"
                 style="width: ${completenessPercentage}%"></div>
        </div>
    `;

    return {
        matched_words_count: matchedWordsCount,
        total_words: totalWords,
        completeness_percentage: completenessPercentage,
        completeness_badge: completenessBadge,
        progress_bar: progressBar,
        matched_words: Array.from(matchedWords)
    };
}

function createEnhancedMatchesList(matches, searchWords) {
    if (!matches || matches.length === 0) {
        return '<p class="text-muted">Tidak ada detail kecocokan</p>';
    }

    let matchesHtml = '<div class="enhanced-matches-list">';

    matches.forEach((match, index) => {
        const strengthClass = match.match_strength === 'high' ? 'success' :
                             match.match_strength === 'medium' ? 'warning' : 'secondary';

        // Highlight semua search words dalam snippet
        let enhancedSnippet = match.snippet || match.content || 'Match ditemukan';
        searchWords.forEach(word => {
            const regex = new RegExp(`(${word})`, 'gi');
            enhancedSnippet = enhancedSnippet.replace(regex, '<mark class="search-highlight-word">$1</mark>');
        });

        matchesHtml += `
            <div class="enhanced-match-item mb-2 p-3 bg-light rounded">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <div class="match-header mb-1">
                            <small class="text-muted">
                                <i class="fas fa-map-marker-alt me-1"></i>
                                ${match.field_label || 'Konten'}
                                <span class="badge bg-${strengthClass} ms-2" style="font-size: 0.7em;">
                                    ${match.match_strength || 'medium'}
                                </span>
                            </small>
                        </div>
                        <div class="match-content mt-1" style="font-size: 0.9em; line-height: 1.4;">
                            ${enhancedSnippet}
                        </div>
                        ${match.position_info ? `
                            <div class="match-position mt-1">
                                <small class="text-muted">
                                    <i class="fas fa-percent me-1"></i>
                                    Posisi: ${match.position_info.relative_position || 'N/A'}
                                </small>
                            </div>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
    });

    matchesHtml += '</div>';
    return matchesHtml;
}

// Tambahkan fungsi untuk toggle search mode
function toggleSearchMode() {
    const currentMode = getCurrentSearchMode();
    const newMode = currentMode === 'flexible' ? 'strict' : 'flexible';

    setSearchMode(newMode);

    // Re-run search jika ada search term aktif
    const searchInput = document.getElementById('searchInput');
    if (searchInput && searchInput.value.trim().length > 0) {
        handleSearch({ target: searchInput });
    }
}

function getCurrentSearchMode() {
    return localStorage.getItem('search_mode') || 'flexible';
}

function setSearchMode(mode) {
    localStorage.setItem('search_mode', mode);
    updateSearchModeUI(mode);
}

function updateSearchModeUI(mode) {
    const modeLabel = mode === 'strict' ? 'Ketat (Semua kata)' : 'Fleksibel (Minimal 1 kata)';
    const modeIcon = mode === 'strict' ? 'fas fa-lock' : 'fas fa-unlock';

    // Update button text jika ada
    const toggleBtn = document.querySelector('[onclick="toggleSearchMode()"]');
    if (toggleBtn) {
        toggleBtn.innerHTML = `<i class="${modeIcon} me-1"></i>${modeLabel}`;
    }
}

// Tambahkan fungsi untuk display no results dengan tips
function displayNoMultiWordResults(searchTerm, searchWords) {
    const listContainer = document.getElementById('additionalDocsList');
    const currentMode = getCurrentSearchMode();

    listContainer.innerHTML = `
        <div class="no-multi-word-results">
            <div class="alert alert-warning text-center">
                <div class="mb-3">
                    <i class="fas fa-search fa-3x text-muted"></i>
                </div>
                <h5 class="alert-heading">Tidak ada hasil untuk pencarian multi-kata</h5>
                <p class="mb-3">
                    Pencarian "${searchTerm}" dengan mode <strong>${currentMode === 'strict' ? 'Ketat' : 'Fleksibel'}</strong>
                    tidak menemukan dokumen yang cocok.
                </p>

                <div class="search-suggestions mb-3">
                    <h6><i class="fas fa-lightbulb me-2"></i>Saran Pencarian:</h6>
                    <ul class="list-unstyled text-start">
                        <li><i class="fas fa-check text-success me-2"></i>Coba gunakan kata yang lebih umum</li>
                        <li><i class="fas fa-check text-success me-2"></i>Kurangi jumlah kata pencarian</li>
                        <li><i class="fas fa-check text-success me-2"></i>Ubah mode pencarian ke ${currentMode === 'strict' ? 'Fleksibel' : 'Ketat'}</li>
                        <li><i class="fas fa-check text-success me-2"></i>Periksa ejaan kata kunci</li>
                    </ul>
                </div>

                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="toggleSearchMode()">
                        <i class="fas fa-exchange-alt me-1"></i>Ubah Mode Pencarian
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearEnhancedSearch()">
                        <i class="fas fa-times me-1"></i>Bersihkan Pencarian
                    </button>
                    <button type="button" class="btn btn-outline-info btn-sm" onclick="showSearchTips()">
                        <i class="fas fa-question-circle me-1"></i>Tips Pencarian
                    </button>
                </div>
            </div>
        </div>
    `;
}

// Enhanced search tips dengan multi-word guidance
function showSearchTips() {
    const existingModal = document.getElementById('searchTipsModal');
    if (existingModal) {
        existingModal.remove();
    }

    const tipModal = `
        <div class="modal fade" id="searchTipsModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-lightbulb me-2"></i>Tips Pencarian Lanjutan
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6><i class="fas fa-search me-2"></i>Pencarian Dasar</h6>
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success me-2"></i>
                                        Minimal 2 karakter untuk pencarian
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success me-2"></i>
                                        Tidak case-sensitive (besar/kecil sama)
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success me-2"></i>
                                        Pencarian di nama file dan konten
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success me-2"></i>
                                        Termasuk dokumen tambahan
                                    </li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fas fa-layer-group me-2"></i>Pencarian Multi-Kata</h6>
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <i class="fas fa-unlock text-info me-2"></i>
                                        <strong>Mode Fleksibel:</strong> Minimal 1 kata ditemukan
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-lock text-warning me-2"></i>
                                        <strong>Mode Ketat:</strong> Semua kata harus ditemukan
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-chart-pie text-primary me-2"></i>
                                        Hasil diurutkan berdasarkan kelengkapan
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-highlight text-success me-2"></i>
                                        Kata yang ditemukan akan di-highlight
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <hr>

                        <div class="examples-section">
                            <h6><i class="fas fa-code me-2"></i>Contoh Pencarian</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Query</th>
                                            <th>Mode</th>
                                            <th>Hasil</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><code>laporan keuangan</code></td>
                                            <td><span class="badge bg-info">Fleksibel</span></td>
                                            <td>Dokumen dengan kata "laporan" ATAU "keuangan"</td>
                                        </tr>
                                        <tr>
                                            <td><code>laporan keuangan</code></td>
                                            <td><span class="badge bg-warning">Ketat</span></td>
                                            <td>Dokumen dengan kata "laporan" DAN "keuangan"</td>
                                        </tr>
                                        <tr>
                                            <td><code>rencana kerja 2025</code></td>
                                            <td><span class="badge bg-info">Fleksibel</span></td>
                                            <td>Minimal 1 dari 3 kata ditemukan</td>
                                        </tr>
                                        <tr>
                                            <td><code>rencana kerja 2025</code></td>
                                            <td><span class="badge bg-warning">Ketat</span></td>
                                            <td>Semua 3 kata harus ditemukan</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Pro Tip:</strong> Dalam mode fleksibel, dokumen dengan lebih banyak kata yang cocok akan muncul di urutan teratas.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">
                            <i class="fas fa-check me-1"></i>Mengerti
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('beforeend', tipModal);

    const modal = new bootstrap.Modal(document.getElementById('searchTipsModal'));
    modal.show();

    document.getElementById('searchTipsModal').addEventListener('hidden.bs.modal', function () {
        this.remove();
    });
}

function forceIndonesianPagination() {
    const pagination = document.getElementById('documentPagination');
    if (!pagination) return;

    // Force class dan visibility
    pagination.className = 'pagination pagination-custom-indo';
    pagination.style.setProperty('display', 'flex', 'important');
    pagination.style.setProperty('visibility', 'visible', 'important');

    // Jika masih kosong, paksa tampilkan structure dasar
    if (pagination.innerHTML.trim() === '') {
        pagination.innerHTML = `
            <li class="page-item disabled">
                <span class="page-link">Sebelumnya</span>
            </li>
            <li class="page-item active">
                <span class="page-link">1</span>
            </li>
            <li class="page-item disabled">
                <span class="page-link">Selanjutnya</span>
            </li>
        `;
    }

    console.log('✅ Indonesian pagination forced visible');
}

// Initialize search mode saat halaman dimuat
document.addEventListener('DOMContentLoaded', function() {
    // Set default search mode jika belum ada
    if (!localStorage.getItem('search_mode')) {
        setSearchMode('flexible');
    } else {
        updateSearchModeUI(getCurrentSearchMode());
    }

    // Enhanced search input dengan multi-word indicator
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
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
        });
    }
});

function handleEntriesFilter(event) {
    entriesPerPage = parseInt(event.target.value);
    currentPage = 1; // Reset to first page

    console.log('Entries per page changed to:', entriesPerPage);

    renderTableWithPagination();
}

function formatIndonesianDate(isoDateString) {
    if (!isoDateString) {
        return 'Tanggal tidak tersedia';
    }

    try {
        const date = new Date(isoDateString);

        if (isNaN(date.getTime())) {
            return 'Tanggal tidak valid';
        }

        const namaHari = [
            'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'
        ];

        const namaBulan = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        const hari = namaHari[date.getDay()];
        const tanggal = date.getDate();
        const bulan = namaBulan[date.getMonth()];
        const tahun = date.getFullYear();

        return `${hari}, ${tanggal} ${bulan} ${tahun}`;

    } catch (error) {
        console.error('Error formatting Indonesian date:', error);
        return 'Format tanggal error';
    }
}

function formatDateDisplay(dateInput) {
    if (!dateInput) {
        return 'Tanggal tidak valid';
    }

    if (typeof dateInput === 'string' && dateInput.includes(',')) {
        const indonesianDatePattern = /^(Minggu|Senin|Selasa|Rabu|Kamis|Jumat|Sabtu),\s\d{1,2}\s(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)\s\d{4}$/;
        if (indonesianDatePattern.test(dateInput)) {
            return dateInput;
        }
    }

    try {
        let date;

        if (typeof dateInput === 'string' && dateInput.includes('T')) {
            return formatIndonesianDate(dateInput);
        }
        else if (typeof dateInput === 'number') {
            date = new Date(dateInput * 1000);
            return formatIndonesianDate(date.toISOString());
        }
        else {
            date = new Date(dateInput);
            if (isNaN(date.getTime())) {
                return 'Tanggal tidak valid';
            }
            return formatIndonesianDate(date.toISOString());
        }

    } catch (error) {
        console.error('Error formatting date:', error, 'Original:', dateInput);
        return 'Error format tanggal';
    }
}

function isRecentlyUploaded(dateString) {
    if (!dateString) return false;

    try {
        const uploadDate = new Date(dateString);

        if (isNaN(uploadDate.getTime())) {
            return false;
        }

        const now = new Date();
        const diffInMinutes = (now - uploadDate) / (1000 * 60);

        return diffInMinutes <= 5;
    } catch (error) {
        console.error('Error checking upload date:', error);
        return false;
    }
}

function performEnhancedSearch(searchTerm) {
    isSearchMode = true;

    // Show loading state
    showSearchLoading();

    const documentId = getDocumentId();

    if (!documentId) {
        console.error('Document ID not found');
        showSearchError('Document ID tidak ditemukan');
        return;
    }

    // Construct search URL
    const searchUrl = `/shared/dokumen/${documentId}/search`;
    const searchParams = new URLSearchParams({
        search: searchTerm,
        include_additional: 'true'
    });

    // Perform search request
    fetch(searchUrl + '?' + searchParams.toString(), {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Search response received:', data);

        if (data.success) {
            displayEnhancedSearchResults(data.data, searchTerm);
        } else {
            showSearchError(data.message || 'Pencarian gagal');
        }
    })
    .catch(error => {
        console.error('Search error:', error);
        showSearchError('Terjadi kesalahan saat melakukan pencarian: ' + error.message);
    });
}

function showSearchLoading() {
    const listContainer = document.getElementById('additionalDocsList');
    listContainer.innerHTML = `
        <div class="search-loading text-center py-5">
            <div class="mb-3">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
            <h6 class="text-muted">Mencari dokumen...</h6>
            <p class="text-muted small">Sedang melakukan pencarian dalam dokumen utama dan dokumen tambahan</p>
        </div>
    `;
}

function showSearchError(message) {
    const listContainer = document.getElementById('additionalDocsList');
    listContainer.innerHTML = `
        <div class="search-error">
            <div class="alert alert-danger">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <i></i>
                        <strong>Error Pencarian:</strong> ${message}
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearEnhancedSearch()">
                        <i></i>Coba Lagi
                    </button>
                </div>
            </div>
        </div>
    `;
}

function clearEnhancedSearch() {
    console.log('Clearing enhanced search');

    // Clear search input
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.value = '';
    }

    // Reset state
    isSearchMode = false;
    currentPage = 1;

    // Refresh dokumen tambahan normal
    refreshAdditionalDocsList();
}

function displayEnhancedSearchResults(searchData, searchTerm) {
    console.log('Displaying enhanced search results:', searchData);

    const listContainer = document.getElementById('additionalDocsList');
    if (!listContainer) {
        console.error('Additional docs list container not found');
        return;
    }

    // Display search results with proper formatting
    const { query, results, statistics } = searchData;

    if (!results || results.length === 0) {
        displayNoSearchResults(searchTerm);
        return;
    }

    listContainer.innerHTML = `
        <div class="search-results-info mb-3">
            <div class="alert alert-info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <i></i>
                        <strong>Hasil pencarian untuk "${query}"</strong>
                        <br>
                        <small class="text-muted">
                            Ditemukan ${statistics?.total_matches || results.length} hasil pencarian
                        </small>
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearEnhancedSearch()">
                        <i></i>Bersihkan
                    </button>
                </div>
            </div>
        </div>

        <div class="search-results-container">
            ${results.map((result, index) => createSearchResultCard(result, index + 1)).join('')}
        </div>
    `;
}

function createSearchResultCard(result, index) {
    const cardClass = result.type === 'main_document' ? 'border-primary' : 'border-info';
    const headerClass = result.type === 'main_document' ? 'bg-primary text-white' : 'bg-info text-white';
    const iconClass = result.type === 'main_document' ? 'fas fa-file-alt' : 'fas fa-paperclip';

    // PERBAIKAN: Bersihkan nama dari ekstensi untuk tampilan
    const originalTitle = result.title || 'Dokumen';
    const cleanTitle = removeFileExtension(originalTitle);

    return `
        <div class="search-result-card mb-3">
            <div class="card ${cardClass}">
                <div class="card-header ${headerClass}">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0" title="File asli: ${originalTitle}">
                                <i class="${iconClass} me-2"></i>
                                ${cleanTitle}
                                <span class="badge bg-light text-dark ms-2">${result.match_count || 1} kecocokan</span>
                            </h6>
                            <small>${result.subtitle || ''}</small>
                        </div>
                        <div class="btn-group">
                            <a href="${result.preview_url}" target="_blank" class="btn btn-light btn-sm" title="Preview">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="${result.download_url}" class="btn btn-light btn-sm" title="Download">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    ${createMatchesList(result.matches || [])}
                    ${result.uploaded_by ? `<small class="text-muted d-block mt-2">Diupload oleh: ${result.uploaded_by} pada ${result.uploaded_at}</small>` : ''}
                </div>
            </div>
        </div>
    `;
}
function createMatchesList(matches) {
    if (!matches || matches.length === 0) {
        return '<p class="text-muted">Tidak ada detail kecocokan</p>';
    }

    let matchesHtml = '<div class="matches-list">';

    matches.forEach(match => {
        const strengthClass = match.match_strength === 'high' ? 'success' :
                             match.match_strength === 'medium' ? 'warning' : 'secondary';

        matchesHtml += `
            <div class="match-item mb-2 p-2 bg-light rounded">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <small class="text-muted">
                            <i class="fas fa-map-marker-alt me-1"></i>
                            ${match.field_label || 'Konten'}
                            <span class="badge bg-${strengthClass} ms-2" style="font-size: 0.7em;">
                                ${match.match_strength || 'medium'}
                            </span>
                        </small>
                        <div class="match-content mt-1" style="font-size: 0.9em;">
                            ${match.snippet || match.content || 'Match ditemukan'}
                        </div>
                        ${match.position_info ? `
                            <small class="text-muted">
                                <i class="fas fa-percent me-1"></i>
                                Posisi: ${match.position_info.relative_position || 'N/A'}
                            </small>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
    });

    matchesHtml += '</div>';
    return matchesHtml;
}

function displayNoSearchResults(searchTerm) {
    const listContainer = document.getElementById('additionalDocsList');
    listContainer.innerHTML = `
        <div class="search-no-results">
            <div class="alert alert-warning text-center">
                <div class="mb-3">
                    <i class="fas fa-search fa-2x text-muted"></i>
                </div>
                <h6 class="alert-heading">Tidak ada hasil untuk "${searchTerm}"</h6>
                <p class="mb-3">Pencarian tidak menemukan dokumen yang cocok dengan kata kunci tersebut.</p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="clearEnhancedSearch()">
                        <i class="fas fa-times me-1"></i>Bersihkan Pencarian
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="showSearchTips()">
                        <i class="fas fa-lightbulb me-1"></i>Tips Pencarian
                    </button>
                </div>
            </div>
        </div>
    `;
}

function showSearchTips() {
    const tipModal = `
        <div class="modal fade" id="searchTipsModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-lightbulb me-2"></i>Tips Pencarian
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Gunakan kata kunci yang spesifik
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Minimal 2 karakter untuk pencarian
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Pencarian akan mencari di nama file dan konten dokumen
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                Gunakan beberapa kata untuk hasil yang lebih akurat
                            </li>
                        </ul>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Mengerti</button>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Remove existing modal
    const existingModal = document.getElementById('searchTipsModal');
    if (existingModal) {
        existingModal.remove();
    }

    document.body.insertAdjacentHTML('beforeend', tipModal);

    const modal = new bootstrap.Modal(document.getElementById('searchTipsModal'));
    modal.show();

    document.getElementById('searchTipsModal').addEventListener('hidden.bs.modal', function () {
        this.remove();
    });
}

function addStrictButtonStyles() {
    const style = document.createElement('style');
    style.textContent = `
        /* HEADER TABEL - PRIORITAS TINGGI */
        .documents-table thead th,
        .empty-table-header th {
            background-color: #212529 !important;
            color: white !important;
            font-weight: 600 !important;
            border-bottom: 1px solid #495057 !important;
            border-right: 1px solid #495057 !important;
        }

        /* PAGINATION BERSIH */
        .pagination-section {
            background-color: transparent !important;
            border-top: none !important;
            box-shadow: none !important;
        }

        /* CSS lainnya yang sudah ada... */
        .s-btn-upload:disabled,
        .edit-btn-upload[disabled] {
            pointer-events: none !important;
            cursor: not-allowed !important;
            opacity: 0.6 !important;
            background-color: #6c757d !important;
            border-color: #6c757d !important;
        }

        /* ... sisa CSS */
    `;
    document.head.appendChild(style);
}

// Enhanced search input setup
function setupEnhancedSearchInput() {
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        // Add placeholder yang lebih deskriptif
        searchInput.placeholder = '';

        // Add search icon di sebelah input jika belum ada
        if (!searchInput.parentElement.querySelector('.search-icon')) {
            const searchIcon = document.createElement('i');
            searchIcon.className = '';
            searchIcon.style.cssText = 'position: absolute; right: 10px; top: 50%; transform: translateY(-50%); color: #6c757d; pointer-events: none; z-index: 5;';

            // Make input container relative
            searchInput.parentElement.style.position = 'relative';
            searchInput.style.paddingRight = '35px';

            searchInput.parentElement.appendChild(searchIcon);
        }

        console.log('✅ Enhanced search input configured');
    }
}

// Monitor untuk memastikan button state selalu benar
function startButtonStateMonitor() {
    console.log('🕐 Starting button state monitor...');

    // Cek button state setiap 1 detik
    setInterval(() => {
        const fileContainer = document.querySelector('.edit-file-input-container');
        const submitBtn = document.querySelector('.edit-btn-upload');

        if (fileContainer && submitBtn) {
            const hasError = fileContainer.classList.contains('has-error');
            const isDisabled = submitBtn.disabled;

            // Jika ada error tapi button tidak disabled, paksa disable
            if (hasError && !isDisabled) {
                console.log('🚨 MONITOR DETECTED: Error state tapi button tidak disabled');
                updateSubmitButtonState();
            }
        }
    }, 1000);
}

// Setup initial page state
function initializePageState() {
    console.log('🚀 Initializing page state...');

    // Add strict styles
    addStrictButtonStyles();

    // Setup enhanced search
    setupEnhancedSearchInput();

    // Load additional documents list after delay
    setTimeout(() => {
        console.log('📋 Loading additional documents list...');
        refreshAdditionalDocsList();
    }, 500);

    console.log('✅ Page state initialized');
}

// Enhanced error handler untuk debugging
function setupGlobalErrorHandler() {
    window.addEventListener('error', function(event) {
        console.error('🚨 Global JavaScript Error:', {
            message: event.message,
            filename: event.filename,
            lineno: event.lineno,
            colno: event.colno,
            error: event.error
        });
    });

    window.addEventListener('unhandledrejection', function(event) {
        console.error('🚨 Unhandled Promise Rejection:', event.reason);
    });
}

// Utility untuk debugging DOM state
function debugDOMState() {
    console.group('🔍 DOM State Debug');

    const documentId = getDocumentId();
    console.log('Document ID:', documentId);

    const editModal = document.getElementById('editDocumentModal');
    console.log('Edit Modal exists:', !!editModal);

    const additionalModal = document.getElementById('additionalDocsModal');
    console.log('Additional Docs Modal exists:', !!additionalModal);

    const searchInput = document.getElementById('searchInput');
    console.log('Search Input exists:', !!searchInput);

    const additionalDocsList = document.getElementById('additionalDocsList');
    console.log('Additional Docs List exists:', !!additionalDocsList);

    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    console.log('CSRF Token exists:', !!csrfToken);

    console.groupEnd();
}

// Function untuk handle page visibility changes
function handleVisibilityChange() {
    if (document.visibilityState === 'visible') {
        console.log('📄 Page became visible - refreshing data if needed');

        // Refresh data jika sudah lebih dari 5 menit
        const lastRefresh = localStorage.getItem('lastAdditionalDocsRefresh');
        const now = Date.now();

        if (!lastRefresh || (now - parseInt(lastRefresh)) > 300000) { // 5 minutes
            console.log('🔄 Auto-refreshing additional docs due to page visibility');
            refreshAdditionalDocsList();
            localStorage.setItem('lastAdditionalDocsRefresh', now.toString());
        }
    }
}

function removeFileExtension(fileName) {
    if (!fileName || typeof fileName !== 'string') {
        return fileName || '';
    }

    const extensionsToRemove = ['.pdf', '.docx', '.doc', '.xlsx', '.xls', '.ppt', '.pptx', '.jpg', '.jpeg', '.png', '.gif', '.htm', '.html']; // TAMBAHKAN .htm dan .html

    const lowerFileName = fileName.toLowerCase();

    for (let ext of extensionsToRemove) {
        if (lowerFileName.endsWith(ext.toLowerCase())) {
            return fileName.substring(0, fileName.length - ext.length);
        }
    }

    return fileName;
}

function cleanDocumentNamesInTable() {
    // Target semua cell nama dokumen di tabel
    const documentNameCells = document.querySelectorAll('.documents-table tbody td:nth-child(2)');

    documentNameCells.forEach(cell => {
        const originalText = cell.textContent.trim();
        const cleanedText = removeFileExtension(originalText);

        if (cleanedText !== originalText) {
            cell.textContent = cleanedText;
            // Tambahkan title untuk menunjukkan nama file asli jika diperlukan
            cell.setAttribute('title', `File asli: ${originalText}`);
        }
    });
}

function cleanSearchResultNames() {
    // Target hasil pencarian dalam kartu
    const searchResultTitles = document.querySelectorAll('.search-result-card .card-header h6, .multi-word-result-card .card-header h6');

    searchResultTitles.forEach(titleElement => {
        // Ambil text dari elemen utama, bukan dari badge
        const titleText = titleElement.childNodes[0].textContent.trim();
        const cleanedTitle = removeFileExtension(titleText);

        if (cleanedTitle !== titleText) {
            // Update text node pertama saja (bukan badge)
            titleElement.childNodes[0].textContent = cleanedTitle + ' ';
        }
    });

    // Target juga untuk tabel hasil pencarian biasa
    cleanDocumentNamesInTable();
}

function updateBackButton() {
    const backButton = document.querySelector('.btn-back');
    const storedUrl = localStorage.getItem('originalPreviousUrl');

    if (backButton && storedUrl) {
        backButton.href = storedUrl;
        console.log('✅ Back button updated to:', storedUrl);
    }
}

function updateBackButtonFromStorage() {
    const backButton = document.querySelector('.btn-back');
    const storedUrl = localStorage.getItem('originalPreviousUrl');

    if (backButton && storedUrl) {
        // Jangan ubah jika current URL sama dengan stored URL (avoid loop)
        if (window.location.href !== storedUrl) {
            backButton.href = storedUrl;
            console.log('✅ Back button restored from storage:', storedUrl);
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 DOM Content Loaded - Starting initialization...');

    const currentPreviousUrl = "{{ url()->previous() }}";

    // Hanya simpan jika belum ada atau berbeda
    const storedPreviousUrl = localStorage.getItem('originalPreviousUrl');
    if (!storedPreviousUrl || storedPreviousUrl !== currentPreviousUrl) {
        localStorage.setItem('originalPreviousUrl', currentPreviousUrl);
        console.log('✅ Original previous URL saved:', currentPreviousUrl);
    }

    // Restore back button jika ada stored URL
    updateBackButtonFromStorage();

    // Setup global error handling
    setupGlobalErrorHandler();

    // Initialize page state
    initializePageState();

    setupAutoCleanNames();

    // Debug DOM state
    setTimeout(() => {
        debugDOMState();
        cleanDocumentNamesInTable();
        cleanSearchResultNames();
        forceIndonesianPagination();
    }, 500);

    // Setup visibility change handler
    document.addEventListener('visibilitychange', handleVisibilityChange);

    console.log('✅ Initialization complete');
});

// Cleanup function untuk development
function cleanupDevHelpers() {
    // Remove any duplicate event listeners or elements
    const duplicateModals = document.querySelectorAll('[id$="Modal"]:not(:first-of-type)');
    duplicateModals.forEach(modal => {
        console.log('🧹 Removing duplicate modal:', modal.id);
        modal.remove();
    });

    // Clear any lingering timeouts
    if (searchTimeout) {
        clearTimeout(searchTimeout);
        searchTimeout = null;
    }
}

function setupSimpleTabs() {
    const fileTab = document.getElementById('fileTab');
    const gdriveTab = document.getElementById('gdriveTab');
    const fileSection = document.getElementById('fileUploadSection');
    const gdriveSection = document.getElementById('gdriveSection');
    const helperText = document.getElementById('helperText');

    fileTab.addEventListener('click', function() {
        fileTab.classList.add('active');
        gdriveTab.classList.remove('active');
        fileSection.style.display = 'block';
        gdriveSection.style.display = 'none';

        // Update helper text
        if (helperText) {
            helperText.innerHTML = 'File maksimal 10MB. Untuk file lebih besar, gunakan tab <strong>Google Drive</strong>.';
        }

        // TAMBAHKAN: Reset validation Google Drive saat pindah ke tab File
        resetGoogleDriveValidation();
    });

    gdriveTab.addEventListener('click', function() {
        gdriveTab.classList.add('active');
        fileTab.classList.remove('active');
        gdriveSection.style.display = 'block';
        fileSection.style.display = 'none';

        // Update helper text
        if (helperText) {
            helperText.innerHTML = 'Paste link Google Drive Anda di sini. Pastikan link dapat diakses oleh siapa saja.';
        }

    });

    // Set initial state
    fileTab.classList.add('active');
    gdriveTab.classList.remove('active');
    fileSection.style.display = 'block';
    gdriveSection.style.display = 'none';
}

function resetGoogleDriveValidation() {
    const gdriveUrl = document.getElementById('gdriveUrlInput');
    const gdriveName = document.getElementById('gdriveNameInput');

    // Reset border merah
    if (gdriveUrl) {
        gdriveUrl.classList.remove('is-invalid');
        gdriveUrl.value = ''; // Opsional: clear value juga
    }

    if (gdriveName) {
        gdriveName.classList.remove('is-invalid');
        gdriveName.value = ''; // Opsional: clear value juga
    }

    // Hapus semua pesan error
    clearGdriveErrors();
}

function openAdditionalDocsModal() {
    const modal = new bootstrap.Modal(document.getElementById('additionalDocsModal'));
    modal.show();

    setupFileUploadArea();
    setupSimpleTabs();
    setupGoogleDriveAutoValidation();
}

// Cleanup localStorage saat navigasi berhasil
document.addEventListener('click', function(e) {
    if (e.target.closest('.btn-back')) {
        // User clicked back button, cleanup after navigation
        setTimeout(() => {
            localStorage.removeItem('originalPreviousUrl');
        }, 1000);
    }
});

// Alternative cleanup saat page unload (jika user navigate manual)
window.addEventListener('beforeunload', function() {
    const backButton = document.querySelector('.btn-back');
    if (backButton && backButton.href &&
        backButton.href !== window.location.href) {
        // Delay cleanup untuk memastikan navigation berhasil
        setTimeout(() => {
            localStorage.removeItem('originalPreviousUrl');
        }, 1000);
    }
});

// Expose functions globally for onclick handlers
window.openEditModalEnhanced = openEditModalEnhanced;
window.openAdditionalDocsModal = openAdditionalDocsModal;
window.uploadAdditionalDocs = uploadAdditionalDocs;
window.refreshAdditionalDocsList = refreshAdditionalDocsList;
window.previewAdditionalDoc = previewAdditionalDoc;
window.deleteAdditionalDoc = deleteAdditionalDoc;
window.executeDelete = executeDelete;
window.changePage = changePage;
window.removeFileCompact = removeFileCompact;
window.clearEnhancedSearch = clearEnhancedSearch;
window.showSearchTips = showSearchTips;
window.openPreviewInNewTab = openPreviewInNewTab;
window.handleDownloadClick = handleDownloadClick;
window.openDocumentWithFormatCheck = openDocumentWithFormatCheck;
window.previewAdditionalDocWithFormatCheck = previewAdditionalDocWithFormatCheck;
window.showFormatNotPreviewableModal = showFormatNotPreviewableModal;
window.uploadGoogleDriveLink = uploadGoogleDriveLink;
window.openGoogleDriveDirectly = openGoogleDriveDirectly;
window.handleGoogleDriveDownload = handleGoogleDriveDownload;
</script>
@endpush