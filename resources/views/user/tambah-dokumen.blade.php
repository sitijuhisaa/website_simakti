@extends('layouts.dashboard')

@section('title', 'Form Dokumen - SIMAKTI')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/user/tambah-dokumen.css') }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
{{-- Header Form Dokumen --}}
<div class="form-header">
    <h1>Form Dokumen</h1>
</div>

{{-- Button Kembali --}}
<div class="back-button-section">
    <a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-back">
        <i class="fas fa-arrow-left me-2"></i>Kembali
    </a>
</div>

{{-- Main Form Container --}}
<div class="form-container">
    <div class="card">
        <div class="card-body">
            <form id="formTambahDokumen" action="{{ route('shared.document.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                {{-- Input Nama Dokumen --}}
                <div class="form-group">
                    <label for="namaDokumen" class="form-label">
                        <i></i>Nama Dokumen
                        <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           class="form-control"
                           id="namaDokumen"
                           name="nama_dokumen"
                           value="{{ old('nama_dokumen') }}"
                           required>
                    <div class="invalid-feedback"></div>
                </div>

                {{-- Input Deskripsi --}}
                <div class="form-group">
                    <label for="deskripsi" class="form-label">
                        <i></i>Deskripsi
                    </label>
                    <textarea class="form-control"
                              id="deskripsi"
                              name="deskripsi"
                              rows="4">{{ old('deskripsi') }}</textarea>
                    <div class="invalid-feedback"></div>
                </div>

                {{-- Input Tag Standar --}}
                <div class="form-group">
                    <label for="tagSearchInput" class="form-label">
                        <i></i>Standar
                        <span class="text-danger">*</span>
                        <small class="text-muted">(Pilih standar yang sesuai)</small>
                    </label>

                    <div class="tags-container">
                        <div class="tag-input-wrapper">
                            <div class="tag-input-field" id="tagInputField">
                                <div class="tags-inside-input" id="tagsInsideInput">
                                </div>
                                <input type="text"
                                    class="tag-search-input"
                                    id="tagSearchInput"
                                    placeholder="Add a tag..."
                                    autocomplete="off">
                                <i class="fas fa-chevron-down dropdown-arrow" id="dropdownArrow"></i>
                            </div>

                            {{-- Dropdown List --}}
                            <div class="tag-dropdown" id="tagDropdown" style="display: none;">
                                <div class="tag-dropdown-content">
                                    @if(isset($allStandards) && $allStandards->count() > 0)
                                        @foreach($allStandards as $standardItem)
                                        <div class="tag-option"
                                            data-value="{{ $standardItem->id }}"
                                            data-code="Standar {{ $standardItem->id }}"
                                            data-name="{{ $standardItem->nama_standar ?? 'Standar ' . $standardItem->id }}">
                                            Standar {{ $standardItem->id }}
                                        </div>
                                        @endforeach
                                    @else
                                        {{-- Fallback data --}}
                                        <div class="tag-option" data-value="1" data-code="Standar 1" data-name="Standar Visi Misi">
                                            Standar 1
                                        </div>
                                        <div class="tag-option" data-value="2" data-code="Standar 2" data-name="Standar Tata Pamong">
                                            Standar 2
                                        </div>
                                        <div class="tag-option" data-value="3" data-code="Standar 3" data-name="Standar Mahasiswa">
                                            Standar 3
                                        </div>
                                        <div class="tag-option" data-value="4" data-code="Standar 4" data-name="Standar Sumber Daya Manusia">
                                            Standar 4
                                        </div>
                                        <div class="tag-option" data-value="5" data-code="Standar 5" data-name="Standar Keuangan, Sarana dan Prasarana">
                                            Standar 5
                                        </div>
                                        <div class="tag-option" data-value="6" data-code="Standar 6" data-name="Standar Pendidikan">
                                            Standar 6
                                        </div>
                                        <div class="tag-option" data-value="7" data-code="Standar 7" data-name="Standar Penelitian">
                                            Standar 7
                                        </div>
                                        <div class="tag-option" data-value="8" data-code="Standar 8" data-name="Standar Pengabdian Kepada Masyarakat">
                                            Standar 8
                                        </div>
                                        <div class="tag-option" data-value="9" data-code="Standar 9" data-name="Standar Luaran dan Capaian Tridharma">
                                            Standar 9
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Hidden inputs for form submission --}}
                        <div id="hiddenInputs">
                            {{-- Hidden inputs will be generated here --}}
                        </div>
                    </div>

                    <div class="invalid-feedback"></div>
                </div>

                {{-- Upload File --}}
                <div class="form-group">
                    <label for="fileUpload" class="form-label">
                        <i></i>File Standar
                        <small class="text-muted">(Format .pdf, .doc, .docx, .xls, .xlsx, .ppt, .pptx, .jpg, .jpeg, .png | Maks. 10 MB)</small>
                    </label>
                    <div class="file-upload-container">
                        <input type="file"
                               class="form-control"
                               id="fileUpload"
                               name="file"
                               accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,image/jpeg,image/png">

                        <div class="file-info mt-2" id="fileInfo" style="display: none;">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-file-alt text-primary me-2"></i>
                                <span class="file-name"></span>
                                <span class="file-size text-muted ms-2"></span>
                                <button type="button" class="btn btn-sm btn-outline-danger ms-auto" onclick="removeFile()">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="invalid-feedback"></div>
                </div>

                {{-- Link Google Drive --}}
                <div class="form-group">
                    <label for="linkUpload" class="form-label">
                        <i></i>Link Google Drive
                        <small class="text-muted">(Opsional - Untuk file besar)</small>
                    </label>
                    <input type="url"
                        class="form-control"
                        id="linkUpload"
                        name="link_gdrive"
                        value="{{ old('link_gdrive') }}">
                    <div class="invalid-feedback"></div>
                </div>

                {{-- Action Buttons --}}
                <div class="form-actions">
                    <div class="d-flex gap-3 justify-content-end">
                        <button type="submit"
                                class="btn btn-success btn-submit"
                                id="btnSubmit">
                            <i></i>Simpan Dokumen
                        </button>
                    </div>
                </div>
            </form>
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
                        style="width: 60px; height: 60px;">
                        <i class="fas fa-check text-success" style="font-size: 2.5rem;"></i>
                    </div>
                </div>

                <h4 class="text-success fw-bold mb-3">Berhasil!</h4>
                <p class="text-muted mb-4" id="successMessage">Dokumen berhasil ditambahkan</p>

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

{{-- Modal Error --}}
<div class="modal fade" id="errorModal" tabindex="-1" aria-labelledby="errorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center py-4">
                <div class="mb-3">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle"
                        style="width: 60px; height: 60px;">
                        <i class="fas fa-exclamation-triangle text-danger" style="font-size: 2.5rem;"></i>
                    </div>
                </div>

                <h4 class="text-danger fw-bold mb-3">Error!</h4>
                <p class="text-muted mb-4" id="errorMessage">Terjadi kesalahan saat menyimpan dokumen</p>

                <button type="button"
                        class="btn btn-danger px-4"
                        data-bs-dismiss="modal">
                    OK
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let selectedFile = null;

const FILE_VALIDATION = {
    maxSize: 10 * 1024 * 1024,
    allowedTypes: ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'],
    documentTypes: ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'],
    imageTypes: ['jpg', 'jpeg', 'png']
};

// Form management
const FormManager = {
    isSubmitting: false, // Add flag to prevent multiple submissions

    init() {
        console.log('FormManager initializing...');
        this.setupFileUpload();
        this.setupFormValidation();
        this.setupFormSubmission();
        this.setupTagSelector();
        console.log('FormManager initialized');
    },

    setupFileUpload() {
        const fileInput = document.getElementById('fileUpload');
        const linkInput = document.getElementById('linkUpload');
        const fileInfo = document.getElementById('fileInfo');

        // File input change
        fileInput.addEventListener('change', (e) => {
            this.handleFileSelect(e.target.files[0]);
            // Clear link when file is selected
            if (e.target.files[0]) {
                linkInput.value = '';
                this.clearFieldError(linkInput);
            }
        });

        // Link input change
        linkInput.addEventListener('input', (e) => {
            const linkValue = e.target.value.trim();
            if (linkValue) {
                // Clear file when link is entered
                fileInput.value = '';
                this.hideFileInfo();
                this.clearFieldError(fileInput);

                // Validate Google Drive link
                if (linkValue.length > 10) { // Only validate if substantial input
                    if (this.validateGoogleDriveLink(linkValue)) {
                        this.clearFieldError(linkInput);
                    } else {
                        this.showFieldError(linkInput, 'Format link Google Drive tidak valid');
                    }
                }
            }
        });

        // Link blur validation
        linkInput.addEventListener('blur', (e) => {
            const linkValue = e.target.value.trim();
            if (linkValue && !this.validateGoogleDriveLink(linkValue)) {
                this.showFieldError(linkInput, 'Format link Google Drive tidak valid. Contoh: https://drive.google.com/file/d/...');
            }
        });
    },

    handleFileSelect(file) {
        if (!file) {
            this.hideFileInfo();
            return;
        }

        // Validate file
        if (!this.validateFile(file)) {
            this.hideFileInfo();
            return;
        }

        selectedFile = file;
        this.showFileInfo(file);
    },

    validateFile(file) {
        const fileInput = document.getElementById('fileUpload');
        if (!fileInput) {
            console.warn('File input not found');
            return false;
        }

        const parentElement = fileInput.parentElement;
        if (!parentElement) {
            console.warn('Parent element not found');
            return false;
        }

        const feedback = parentElement.querySelector('.invalid-feedback');

        // Check file size
        if (file.size > FILE_VALIDATION.maxSize) {
            this.showFileError('Ukuran file terlalu besar. Maksimal 10MB.');
            return false;
        }

        // Check file type
        const extension = file.name.split('.').pop().toLowerCase();
        if (!FILE_VALIDATION.allowedTypes.includes(extension)) {
            this.showFileError('Format file tidak didukung. Gunakan PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, atau PNG.');
            return false;
        }

        // TAMBAHAN: Validasi khusus untuk file gambar (opsional)
        if (FILE_VALIDATION.imageTypes.includes(extension)) {
            console.log('Image file detected:', file.name);
        }

        // Clear any previous errors - dengan null check
        fileInput.classList.remove('is-invalid');
        if (feedback) {
            feedback.textContent = '';
        }

        return true;
    },

    validateGoogleDriveLink(url) {
        if (!url) return false;

        // Pattern untuk URL Google Drive
        const gdrivePattterns = [
            /^https:\/\/drive\.google\.com\/file\/d\/([a-zA-Z0-9-_]+)/,
            /^https:\/\/docs\.google\.com\/document\/d\/([a-zA-Z0-9-_]+)/,
            /^https:\/\/docs\.google\.com\/spreadsheets\/d\/([a-zA-Z0-9-_]+)/,
            /^https:\/\/docs\.google\.com\/presentation\/d\/([a-zA-Z0-9-_]+)/
        ];

        return gdrivePattterns.some(pattern => pattern.test(url));
    },

    showFileError(message) {
        const fileInput = document.getElementById('fileUpload');
        if (!fileInput) return;

        const parentElement = fileInput.parentElement;
        if (!parentElement) return;

        const feedback = parentElement.querySelector('.invalid-feedback');

        fileInput.classList.add('is-invalid');
        if (feedback) {
            feedback.textContent = message;
        } else {
            console.warn('Feedback element not found, showing alert instead');
            alert(message);
        }

        // Hide file info if shown
        this.hideFileInfo();
    },

    showFileInfo(file) {
        const fileInfo = document.getElementById('fileInfo');
        const fileName = fileInfo.querySelector('.file-name');
        const fileSize = fileInfo.querySelector('.file-size');

    },

    hideFileInfo() {
        const fileInfo = document.getElementById('fileInfo');
        if (fileInfo) fileInfo.style.display = 'none';
        selectedFile = null;
    },

    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    },

    setupFormValidation() {
        const form = document.getElementById('formTambahDokumen');
        const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');

        inputs.forEach(input => {
            input.addEventListener('blur', () => this.validateField(input));
            input.addEventListener('input', () => this.clearFieldError(input));
            // Tambah event listener untuk select
            if (input.tagName.toLowerCase() === 'select') {
                input.addEventListener('change', () => this.clearFieldError(input));
            }
        });
    },

    setupTagSelector() {
        const tagInputField = document.getElementById('tagInputField');
        const tagSearchInput = document.getElementById('tagSearchInput');
        const tagDropdown = document.getElementById('tagDropdown');
        const dropdownArrow = document.getElementById('dropdownArrow');
        const selectedTagsContainer = document.getElementById('tagsInsideInput');
        const hiddenInputsContainer = document.getElementById('hiddenInputs');

        let selectedTags = new Set();
        let allOptions = [];

        // Initialize options
        document.querySelectorAll('.tag-option').forEach(option => {
            allOptions.push({
                value: option.dataset.value,
                code: option.dataset.code,
                name: option.dataset.name,
                element: option
            });
        });

        // Auto-select current standar if available
        @if(isset($current_standar_id))
            const currentStandarId = '{{ $current_standar_id }}';
            const currentOption = allOptions.find(opt => opt.value === currentStandarId);
            if (currentOption) {
                addTag(currentOption);
            }
        @endif

        // Toggle dropdown
        tagInputField.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleDropdown();
        });

        // Search functionality with keyboard navigation
        tagSearchInput.addEventListener('input', (e) => {
            filterOptions(e.target.value);
        });

        // Keyboard navigation
        tagSearchInput.addEventListener('keydown', (e) => {
            const visibleOptions = allOptions.filter(opt => opt.element.style.display !== 'none' && !opt.element.classList.contains('disabled'));

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (visibleOptions.length > 0) {
                    const firstOption = visibleOptions[0].element;
                    firstOption.focus();
                    firstOption.scrollIntoView({ block: 'nearest' });
                }
            } else if (e.key === 'Escape') {
                closeDropdown();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (visibleOptions.length === 1) {
                    addTag(visibleOptions[0]);
                    tagSearchInput.value = '';
                    filterOptions('');
                    closeDropdown();
                }
            }
        });

        // Option keyboard navigation
        tagDropdown.addEventListener('keydown', (e) => {
            const focusedOption = document.activeElement;
            const allVisibleOptions = Array.from(tagDropdown.querySelectorAll('.tag-option:not([style*="display: none"]):not(.disabled)'));
            const currentIndex = allVisibleOptions.indexOf(focusedOption);

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                const nextIndex = (currentIndex + 1) % allVisibleOptions.length;
                allVisibleOptions[nextIndex].focus();
                allVisibleOptions[nextIndex].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const prevIndex = currentIndex === 0 ? allVisibleOptions.length - 1 : currentIndex - 1;
                if (prevIndex >= 0) {
                    allVisibleOptions[prevIndex].focus();
                    allVisibleOptions[prevIndex].scrollIntoView({ block: 'nearest' });
                } else {
                    tagSearchInput.focus();
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (focusedOption && focusedOption.classList.contains('tag-option')) {
                    const optionData = allOptions.find(opt => opt.value === focusedOption.dataset.value);
                    if (optionData) {
                        addTag(optionData);
                        tagSearchInput.value = '';
                        filterOptions('');
                        closeDropdown();
                        tagSearchInput.focus();
                    }
                }
            } else if (e.key === 'Escape') {
                closeDropdown();
                tagSearchInput.focus();
            }
        });

        // Make options focusable
        allOptions.forEach(option => {
            option.element.setAttribute('tabindex', '0');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!tagInputField.contains(e.target) && !tagDropdown.contains(e.target)) {
                closeDropdown();
            }
        });

        // Option click handler
        tagDropdown.addEventListener('click', (e) => {
            const option = e.target.closest('.tag-option');
            if (option && !option.classList.contains('disabled')) {
                const optionData = allOptions.find(opt => opt.value === option.dataset.value);
                if (optionData) {
                    addTag(optionData);
                    tagSearchInput.value = '';
                    filterOptions('');
                    closeDropdown();
                }
            }
        });

        function toggleDropdown() {
            const isOpen = tagDropdown.style.display === 'block';
            if (isOpen) {
                closeDropdown();
            } else {
                openDropdown();
            }
        }

        function openDropdown() {
            tagDropdown.style.display = 'block';
            tagDropdown.style.borderColor = '#28a745';
            tagInputField.classList.add('active');
            dropdownArrow.classList.add('rotated');
            tagSearchInput.focus();
            updateOptionStates();
        }

        function closeDropdown() {
            tagDropdown.style.display = 'none';
            tagDropdown.style.borderColor = '#adb5bd';
            tagInputField.classList.remove('active');
            dropdownArrow.classList.remove('rotated');
            tagSearchInput.value = '';
            filterOptions('');
        }

        function filterOptions(searchTerm) {
            const term = searchTerm.toLowerCase();
            let visibleCount = 0;

            allOptions.forEach(option => {
                const matchesSearch = option.code.toLowerCase().includes(term) ||
                                    option.name.toLowerCase().includes(term);
                if (matchesSearch) {
                    option.element.style.display = 'block';
                    visibleCount++;
                } else {
                    option.element.style.display = 'none';
                }
            });

            // Show/hide no results message
            showNoResultsMessage(visibleCount === 0 && searchTerm.length > 0);
        }

        function showNoResultsMessage(show) {
            let noResultsElement = tagDropdown.querySelector('.no-results-message');

            if (show && !noResultsElement) {
                noResultsElement = document.createElement('div');
                noResultsElement.className = 'no-results-message';
                noResultsElement.innerHTML = `
                    <div style="text-align: center; padding: 1rem; color: #6c757d; font-style: italic;">
                        <i class="fas fa-search me-2"></i>No standards found
                    </div>
                `;
                tagDropdown.querySelector('.tag-dropdown-content').appendChild(noResultsElement);
            } else if (!show && noResultsElement) {
                noResultsElement.remove();
            }
        }

        function addTag(optionData) {
            if (selectedTags.has(optionData.value)) return;

            selectedTags.add(optionData.value);

            // Create tag element inside input
            const tagElement = document.createElement('div');
            tagElement.className = 'tag-inside-item';
            tagElement.dataset.value = optionData.value;
            tagElement.innerHTML = `
                <span title="${optionData.code} - ${optionData.name}">
                    ${optionData.code}
                </span>
                <button type="button" class="tag-inside-remove" onclick="TagManager.removeTag('${optionData.value}')">
                    <i class="fas fa-times"></i>
                </button>
            `;

            selectedTagsContainer.appendChild(tagElement);

            // Create hidden input
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'standar_ids[]';
            hiddenInput.value = optionData.value;
            hiddenInput.dataset.tagValue = optionData.value;
            hiddenInputsContainer.appendChild(hiddenInput);

            // Update input field state
            updateInputFieldState();
            updateOptionStates();
            clearValidationError();
        }

        function removeTag(tagValue) {
            selectedTags.delete(tagValue);

            // Remove tag element
            const tagElement = selectedTagsContainer.querySelector(`[data-value="${tagValue}"]`);
            if (tagElement) {
                tagElement.remove();
            }

            // Remove hidden input
            const hiddenInput = hiddenInputsContainer.querySelector(`[data-tag-value="${tagValue}"]`);
            if (hiddenInput) {
                hiddenInput.remove();
            }

            // Update input field state
            updateInputFieldState();
            updateOptionStates();
        }

        function updateInputFieldState() {
            const hasTagsClass = 'has-tags';
            if (selectedTags.size > 0) {
                tagInputField.classList.add(hasTagsClass);
                tagSearchInput.placeholder = '';
            } else {
                tagInputField.classList.remove(hasTagsClass);
                tagSearchInput.placeholder = 'Add a tag...';
            }
        }

        function updateOptionStates() {
            allOptions.forEach(option => {
                if (selectedTags.has(option.value)) {
                    option.element.classList.add('disabled');
                    option.element.classList.add('selected');
                } else {
                    option.element.classList.remove('disabled');
                    option.element.classList.remove('selected');
                }
            });
        }

        function clearValidationError() {
            const tagsContainer = document.querySelector('.tags-container');
            const feedback = tagsContainer.querySelector('.invalid-feedback');
            if (feedback) {
                feedback.textContent = '';
                tagsContainer.classList.remove('is-invalid');
            }
        }

        // Expose functions globally
        window.TagManager = {
            removeTag: removeTag,
            getSelectedTags: () => Array.from(selectedTags),
            hasSelectedTags: () => selectedTags.size > 0
        };
    },

    validateField(field) {
        if (!field) {
            console.warn('Field is null or undefined');
            return false;
        }

        const value = field.value ? field.value.trim() : '';
        const parentElement = field.parentElement;

        if (!parentElement) {
            console.warn('Parent element not found for field:', field.name);
            return false;
        }

        const feedback = parentElement.querySelector('.invalid-feedback');

        if (field.hasAttribute('required') && !value) {
            field.classList.add('is-invalid');
            if (feedback) {
                // Safely get field label
                const labels = field.labels;
                let fieldName = field.name || 'Field';

                if (labels && labels[0]) {
                    fieldName = labels[0].textContent.replace(/\s*\(.*?\)\s*/g, '').replace(/\s*\*/g, '');
                }

                feedback.textContent = `${fieldName} harus diisi.`;
            }
            return false;
        }

        field.classList.remove('is-invalid');
        if (feedback) {
            feedback.textContent = '';
        }
        return true;
    },

    showFieldError(field, message) {
        if (!field) return;

        field.classList.add('is-invalid');
        const parentElement = field.parentElement;
        if (parentElement) {
            const feedback = parentElement.querySelector('.invalid-feedback');
            if (feedback) {
                feedback.textContent = message;
            }
        }
    },

    clearFieldError(field) {
        if (!field) {
            console.warn('Field is null for clearFieldError');
            return;
        }

        field.classList.remove('is-invalid');
        const parentElement = field.parentElement;
        if (parentElement) {
            const feedback = parentElement.querySelector('.invalid-feedback');
            if (feedback) {
                feedback.textContent = '';
            }
        }
    },

    validateForm() {
        console.log('=== DEBUGGING FORM VALIDATION ===');

        const form = document.getElementById('formTambahDokumen');
        const fileInput = form.querySelector('input[name="file"]');
        const linkInput = form.querySelector('input[name="link_gdrive"]');
        const hasFile = fileInput.files.length > 0;
        const hasLink = linkInput.value.trim().length > 0;

        console.log('File input:', fileInput);
        console.log('Link input:', linkInput);
        console.log('Has file:', hasFile);
        console.log('Has link:', hasLink);
        console.log('Link value:', linkInput.value);
        console.log('Validating form...');

        const requiredFields = form.querySelectorAll('input[required], select[required]');
        let isValid = true;

        // Clear previous alerts
        const existingAlert = document.querySelector('.form-container .card-body .alert');
        if (existingAlert) {
            existingAlert.remove();
        }

        // Validate required fields
        requiredFields.forEach(field => {
            if (!this.validateField(field)) {
                isValid = false;
            }
        });

        // Validate at least one standar selected
        const hasStandards = window.TagManager && window.TagManager.hasSelectedTags();
        if (!hasStandards) {
            const tagsContainer = document.querySelector('.tags-container');
            const feedback = tagsContainer.querySelector('.invalid-feedback');
            tagsContainer.classList.add('is-invalid');
            if (feedback) feedback.textContent = 'Pilih minimal satu standar untuk dokumen ini.';
            this.showError('Pilih minimal satu standar untuk dokumen ini.');
            isValid = false;
        }

        // Validate file OR link (salah satu harus ada)
        console.log('Has file selected:', hasFile);
        console.log('Has link provided:', hasLink);

        if (!hasFile && !hasLink) {
            this.showError('Upload file atau masukkan link Google Drive diperlukan.');
            // Mark both fields as invalid
            this.showFieldError(fileInput, 'Pilih file atau masukkan link Google Drive');
            this.showFieldError(linkInput, 'Pilih file atau masukkan link Google Drive');
            isValid = false;
        } else if (hasFile && hasLink) {
            this.showError('Pilih salah satu: Upload file ATAU link Google Drive, bukan keduanya.');
            this.showFieldError(fileInput, 'Pilih salah satu opsi saja');
            this.showFieldError(linkInput, 'Pilih salah satu opsi saja');
            isValid = false;
        } else if (hasLink && !this.validateGoogleDriveLink(linkInput.value.trim())) {
            this.showFieldError(linkInput, 'Format link Google Drive tidak valid');
            isValid = false;
        }

        console.log('Form validation result:', isValid);
        return isValid;
    },

    setupFormSubmission() {
        const form = document.getElementById('formTambahDokumen');

        if (!form) {
            console.error('Form not found!');
            return;
        }

        // Remove any existing listeners to prevent multiple bindings
        form.removeEventListener('submit', this.submitHandler);

        // Store reference untuk removeEventListener
        this.submitHandler = async (e) => {
            e.preventDefault();
            e.stopPropagation();

            console.log('=== FORM SUBMISSION STARTED ===');

            // Prevent multiple submissions
            if (this.isSubmitting) {
                console.log('Already submitting, ignoring...');
                return;
            }

            this.isSubmitting = true;

            try {
                if (!this.validateForm()) {
                    console.log('Validation failed');
                    return;
                }

                console.log('Validation passed, submitting...');
                await this.submitForm();

            } catch (error) {
                console.error('Form submission error:', error);
            } finally {
                this.isSubmitting = false;
            }
        };

        form.addEventListener('submit', this.submitHandler);
        console.log('Form submission handler attached');
    },

    async submitForm() {
        const form = document.getElementById('formTambahDokumen');
        const submitBtn = document.getElementById('btnSubmit');
        const originalText = submitBtn.innerHTML;

        try {
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.style.cursor = 'not-allowed';
            submitBtn.style.opacity = '0.7';

            // Prepare form data - gunakan FormData dari form langsung
            const formData = new FormData(form);

            console.log('=== DEBUGGING FORM SUBMISSION ===');
            console.log('Form action:', form.action);

            // Debug: Log form data
            for (let [key, value] of formData.entries()) {
                if (value instanceof File) {
                    console.log(key + ':', value.name, '(' + value.size + ' bytes)');
                } else {
                    console.log(key + ':', value);
                }
            }

            // Submit form
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers.get('content-type'));

            const responseText = await response.text();
            console.log('Raw response length:', responseText.length);
            console.log('Raw response preview:', responseText.substring(0, 200));

            if (response.ok) {
                try {
                    const data = JSON.parse(responseText);
                    console.log('Parsed JSON:', data);

                    if (data.success) {
                        this.showSuccessModal(data.message || 'Dokumen berhasil ditambahkan!');
                        return;
                    } else {
                        throw new Error(data.message || 'Gagal menyimpan dokumen');
                    }
                } catch (parseError) {
                    console.log('JSON parse error:', parseError);
                    console.log('Response mungkin redirect success');
                    this.showSuccessModal('Dokumen berhasil ditambahkan!');
                    return;
                }
            } else {
                console.error('HTTP Error:', response.status);
                console.error('Error response:', responseText);
                throw new Error(`Server error: ${response.status}`);
            }

        } catch (error) {
            console.error('AJAX Submit error:', error);

            // Show error modal instead of fallback
            this.showErrorModal('Terjadi kesalahan: ' + error.message);

        } finally {
            // Always reset button state
            submitBtn.disabled = false;
            submitBtn.style.cursor = 'pointer';
            submitBtn.style.opacity = '1';
            this.isSubmitting = false;
        }
    },

    showSuccessModal(message) {
        const successMessage = document.getElementById('successMessage');
        const successModal = new bootstrap.Modal(document.getElementById('successModal'));
        const successOkBtn = document.getElementById('successOkBtn');

        if (successMessage) successMessage.textContent = message;

        // Pastikan styling hijau diterapkan
        if (successOkBtn) {
            successOkBtn.style.backgroundColor = '#28a745';
            successOkBtn.style.borderColor = '#28a745';
            successOkBtn.style.color = 'white';
        }

        successModal.show();

        const handleModalClose = () => {
            console.log('Success modal closing, triggering refresh...');

            // PERBAIKAN: Panggil refresh sebelum navigasi
            FormManager.refreshParentPageTable();

            // Tunggu sebentar untuk memastikan data tersimpan
            setTimeout(() => {
                console.log('Navigating back after refresh...');

                // Kembali ke halaman sebelumnya dengan refresh flag
                const previousUrl = document.referrer || '/dashboard';
                const url = new URL(previousUrl);
                url.searchParams.set('refresh_documents', '1');
                url.searchParams.set('document_added', '1');
                url.searchParams.set('timestamp', Date.now().toString());

                window.location.href = url.toString();
            }, 500);
        };

        // Remove existing listeners
        successOkBtn.removeEventListener('click', handleModalClose);
        document.getElementById('successModal').removeEventListener('hidden.bs.modal', handleModalClose);

        // Add new listeners
        successOkBtn.addEventListener('click', handleModalClose);
        document.getElementById('successModal').addEventListener('hidden.bs.modal', handleModalClose);
    },

    showErrorModal(message) {
        const errorMessage = document.getElementById('errorMessage');
        const errorModal = new bootstrap.Modal(document.getElementById('errorModal'));

        if (errorMessage) errorMessage.textContent = message;
        errorModal.show();
    },

    showError(message) {
        // Show inline validation error
        const errorAlert = document.createElement('div');
        errorAlert.className = 'alert alert-danger mt-3';
        errorAlert.innerHTML = `<i class="fas fa-exclamation-triangle me-2"></i>${message}`;

        const formContainer = document.querySelector('.form-container .card-body');
        const existingAlert = formContainer.querySelector('.alert');

        if (existingAlert) {
            existingAlert.remove();
        }

        formContainer.insertBefore(errorAlert, formContainer.firstChild);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (errorAlert && errorAlert.parentNode) {
                errorAlert.remove();
            }
        }, 5000);
    },

    refreshParentPageTable() {
        try {
            // Method untuk refresh tabel dokumen di halaman yang memanggil form ini
            console.log('Attempting to refresh parent page table...');

            // Jika dibuka di popup/window baru
            if (window.opener && !window.opener.closed) {
                console.log('Refreshing via window.opener...');

                if (typeof window.opener.TableManager !== 'undefined' && window.opener.TableManager.refreshTableData) {
                    window.opener.TableManager.refreshTableData();
                }

                if (typeof window.opener.DocumentManager !== 'undefined' && window.opener.DocumentManager.refreshTableData) {
                    window.opener.DocumentManager.refreshTableData();
                }

                // Trigger refresh event di parent window
                if (window.opener.document) {
                    const refreshEvent = new CustomEvent('document-added', {
                        detail: {
                            action: 'document_added',
                            timestamp: Date.now(),
                            message: 'Dokumen berhasil ditambahkan'
                        }
                    });
                    window.opener.document.dispatchEvent(refreshEvent);
                }

            } else {
                // Jika navigasi normal, set multiple flags untuk refresh di halaman tujuan
                console.log('Setting refresh flags for normal navigation...');

                // Set di sessionStorage
                const refreshData = {
                    action: 'document_added',
                    timestamp: Date.now(),
                    message: 'Dokumen berhasil ditambahkan',
                    needsRefresh: true,
                    refreshTableData: true
                };

                sessionStorage.setItem('pendingRefresh', JSON.stringify(refreshData));

                // Set di localStorage sebagai backup
                localStorage.setItem('tempRefreshFlag', JSON.stringify(refreshData));

                // Set URL parameters untuk halaman tujuan
                const urlParams = new URLSearchParams();
                urlParams.set('document_added', '1');
                urlParams.set('upload_success', '1');
                urlParams.set('auto_refresh', '1');
                urlParams.set('refresh_table', '1');
                urlParams.set('timestamp', Date.now().toString());

                // Broadcast event untuk tabs yang mungkin terbuka
                if (typeof BroadcastChannel !== 'undefined') {
                    const channel = new BroadcastChannel('document_refresh');
                    channel.postMessage({
                        type: 'document_added',
                        timestamp: Date.now(),
                        standarId: getCurrentStandardId?.() || null
                    });
                    channel.close();
                }

                console.log('Refresh flags set successfully');
            }
        } catch (error) {
            console.warn('Could not refresh parent page table:', error);
        }
    },

    // TAMBAHKAN JUGA METHOD BARU ini ke FormManager:
    checkPendingRefresh() {
        // Method untuk mengecek apakah ada refresh yang pending
        try {
            const pendingRefresh = sessionStorage.getItem('pendingRefresh');
            if (pendingRefresh) {
                const refreshData = JSON.parse(pendingRefresh);

                // Check if refresh data is recent (within 10 seconds)
                if (Date.now() - refreshData.timestamp < 10000) {
                    console.log('Pending refresh detected:', refreshData);

                    // Clear the flag
                    sessionStorage.removeItem('pendingRefresh');

                    // Trigger refresh methods if available
                    setTimeout(() => {
                        if (typeof TableManager !== 'undefined' && TableManager.refreshTableData) {
                            TableManager.refreshTableData();
                            console.log('Table refreshed automatically after document addition');
                        }

                        if (typeof EnhancedTemplateManager !== 'undefined' && EnhancedTemplateManager.refreshTemplateStatistics) {
                            EnhancedTemplateManager.refreshTemplateStatistics();
                            console.log('Template statistics refreshed automatically');
                        }

                        // Optional: Show notification
                        if (typeof EnhancedTemplateManager !== 'undefined' && EnhancedTemplateManager.showAlert) {
                            EnhancedTemplateManager.showAlert(refreshData.message || 'Dokumen berhasil ditambahkan', 'success');
                        }
                    }, 500);

                    return true;
                } else {
                    // Remove old refresh data
                    sessionStorage.removeItem('pendingRefresh');
                }
            }
        } catch (error) {
            console.warn('Error checking pending refresh:', error);
            // Clear potentially corrupted data
            sessionStorage.removeItem('pendingRefresh');
        }

        return false;
    }
};

// Global function for removing file
function removeFile() {
    FormManager.hideFileInfo();
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    FormManager.init();

    // Initialize Bootstrap tooltips if any
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Display Laravel validation errors
    @if($errors->any())
        const errors = @json($errors->all());
        errors.forEach(error => {
            FormManager.showError(error);
        });
    @endif

    // Display session messages
    @if(session('error'))
        FormManager.showError(@json(session('error')));
    @endif

    @if(session('success'))
        FormManager.showSuccessModal(@json(session('success')));
    @endif
});
</script>
@endpush