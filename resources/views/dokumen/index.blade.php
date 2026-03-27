@extends('layouts.dashboard')

@section('title', 'SIMAKTI - Dokumen')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/user/dokumen.css') }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
{{-- Header Dokumen --}}
<div class="dokumen-header">
    <h1>Dokumen Standar</h1>
</div>

{{-- Statistics Card - Green Theme --}}
<div class="dokumen-stats-card">
    <div class="stat-card-minimal">
        <div class="stat-content-row">
            <div class="stat-icon-mini">
                <i class="fas fa-folder-open"></i>
            </div>
            <div class="stat-info-extended">
                <div class="stat-top-row">
                    <div>
                        <span class="stat-label-inline">Total Dokumen:</span>
                        <span class="stat-value-inline">{{ number_format($totalDokumen ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="stat-badge">
                        <i class="fas fa-check-circle"></i>
                        <span>{{ $dokumen->total() ?? 0 }} Aktif</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Documents Table Card --}}
<div class="documents-table-card">
    <div class="card">
        <div class="card-body">
            <div class="table-controls-clean">
                <div class="controls-grid">
                    {{-- Left Controls - Filter Section --}}
                    <div class="left-controls">
                        <div class="filter-group">
                            <!-- Filter Tampilkan -->
                            <label for="entriesSelect" class="form-label">Tampilkan</label>
                            <select class="form-select form-select-sm" id="entriesSelect">
                                <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                                <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                                <option value="150" {{ request('per_page') == 150 ? 'selected' : '' }}>150</option>
                                <option value="200" {{ request('per_page') == 200 ? 'selected' : '' }}>200</option>
                            </select>
                            <span class="entries-text">entri</span>
                        </div>

                        <div class="filter-group">
                            <!-- Filter Standar -->
                            <label for="standardFilter" class="form-label">Standar</label>
                            <select class="form-select form-select-sm" id="standardFilter">
                                <option value="">Semua</option>
                                @try
                                    @php
                                        $availableStandards = \App\Models\StandarAkreditasi::all();
                                    @endphp
                                    @foreach($availableStandards as $standar)
                                        <option value="{{ $standar->id }}" {{ request('standar') == $standar->id ? 'selected' : '' }}>
                                            Standar {{ $standar->kategori ?? $standar->id }}
                                        </option>
                                    @endforeach
                                @endtry
                            </select>
                        </div>
                    </div>

                    {{-- Right Controls - Search Section (DIPAKSA KE KANAN) --}}
                    <div class="right-controls">
                        <div class="search-box">
                            <label for="searchInput" class="form-label">Cari</label>
                            <div class="search-input-container">
                                <input type="text"
                                    class="form-control form-control-sm"
                                    id="searchInput"
                                    value="{{ request('search') }}"
                                    title="Ketik untuk mencari dokumen"
                                >
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tabel Dokumen --}}
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 8%;">
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'id', 'direction' => request('direction') == 'asc' ? 'desc' : 'asc']) }}"
                                   class="text-decoration-none text-white">
                                    No
                                    @if(request('sort') == 'id')
                                        <i class="fas fa-sort-{{ request('direction') == 'asc' ? 'up' : 'down' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort ms-1 text-white-50"></i>
                                    @endif
                                </a>
                            </th>
                            <th style="width: 25%;">
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'name', 'direction' => request('direction') == 'asc' ? 'desc' : 'asc']) }}"
                                   class="text-decoration-none text-white">
                                    Nama Dokumen
                                    @if(request('sort') == 'name')
                                        <i class="fas fa-sort-{{ request('direction') == 'asc' ? 'up' : 'down' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort ms-1 text-white-50"></i>
                                    @endif
                                </a>
                            </th>
                            <th style="width: 15%;">
                                 <a href="{{ request()->fullUrlWithQuery(['sort' => 'standar', 'direction' => request('direction') == 'asc' ? 'desc' : 'asc']) }}"
                                   class="text-decoration-none text-white">
                                    Standar
                                    @if(request('sort') == 'standar')
                                        <i class="fas fa-sort-{{ request('direction') == 'asc' ? 'up' : 'down' }} ms-1"></i>
                                    @else
                                        <i class="fas fa-sort ms-1 text-white-50"></i>
                                    @endif
                                </a>
                            </th>
                            <th style="width: 5%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dokumen as $index => $item)
                        @php
                            $isMainDoc = $item['type'] === 'main';
                            $isAdditionalDoc = $item['type'] === 'additional';

                            $standarClass = '';
                            $relatedStandards = $item['standar_info'] ?? collect();

                            if ($relatedStandards && $relatedStandards->count() > 0) {
                                $firstStandar = $relatedStandards->first();
                                $standarId = $firstStandar->id ?? $firstStandar->kategori ?? 1;
                                $standarClass = 'standar-row-' . $standarId;
                            }

                            $rowClass = $standarClass;
                        @endphp

                        <tr class="{{ $rowClass }}"
                            data-document-id="{{ $item['id'] }}"
                            data-main-document-id="{{ $item['main_document_id'] }}"
                            data-document-type="{{ $item['type'] }}"
                            data-status="{{ $item['is_verified'] ? 'verified' : 'pending' }}">

                            {{-- No Urut --}}
                            <td class="text-center">
                                @if($isMainDoc)
                                    <span class="doc-number">{{ $dokumen->firstItem() + $loop->index }}</span>
                                @else
                                    <span class="doc-number">{{ $dokumen->firstItem() + $loop->index }}</span>
                                @endif
                            </td>

                            {{-- Nama Dokumen --}}
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="document-info w-100">
                                        @if($isMainDoc)
                                            <div class="fw-medium text-dark document-name">
                                                @php
                                                    $displayName = $item['name'];
                                                    // Hilangkan ekstensi file
                                                    $displayName = preg_replace('/\.(pdf|docx|xlsx|jpg|jpeg|png|doc|xls|ppt|pptx)$/i', '', $displayName);
                                                @endphp
                                                {{ $displayName }}
                                            </div>
                                        @else
                                            <div class="additional-doc-name-simple">
                                                @php
                                                    $displayName = $item['name'];
                                                    // Hilangkan ekstensi file untuk dokumen tambahan
                                                    $displayName = preg_replace('/\.(pdf|docx|xlsx|jpg|jpeg|png|doc|xls|ppt|pptx)$/i', '', $displayName);
                                                @endphp
                                                <span class="fw-medium text-dark">{{ $displayName }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Standar --}}
                            <td class="text-center">
                                @if($relatedStandards && $relatedStandards->count() > 0)
                                    @foreach($relatedStandards->take(2) as $standar)
                                        @php
                                            $standarId = $standar->id ?? $standar->kategori ?? 1;
                                            $badgeClass = 'badge-standar-' . $standarId;
                                        @endphp
                                        <span class="badge {{ $badgeClass }} mb-1">
                                            Standar {{ $standar->kategori ?? $standar->id }}
                                        </span><br>
                                    @endforeach
                                    @if($relatedStandards->count() > 2)
                                        <small class="text-muted">+{{ $relatedStandards->count() - 2 }} lainnya</small>
                                    @endif
                                @else
                                    <span class="badge bg-secondary">Belum dikategorikan</span>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td class="text-center">
                                <div class="action-buttons">
                                    @if($item['has_file'])
                                        @if($isMainDoc)
                                            {{-- Main Document Actions --}}
                                            <a href="{{ route('dokumen.preview', $item['id']) }}"
                                                class="btn btn-info-solid btn-action btn-preview"
                                                title="Preview dokumen"
                                                data-bs-toggle="tooltip"
                                                data-file-name="{{ $item['file_name'] ?? $item['name'] ?? '' }}"
                                                target="_blank"
                                                rel="noopener noreferrer">
                                                <i class="fas fa-eye"></i>
                                            </a>

                                            <a href="{{ route('dokumen.download', $item['id']) }}"
                                                class="btn btn-success-solid btn-action"
                                                title="Download dokumen utama"
                                                data-bs-toggle="tooltip"
                                                onclick="handleDownloadClick(event)">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        @else
                                            @php
                                                $canPreviewAdditional = true;
                                            @endphp

                                            @if($canPreviewAdditional)
                                                <a href="{{ route('shared.document.preview.additional', ['documentId' => $item['main_document_id'], 'id' => $item['id']]) }}"
                                                    class="btn btn-info-solid btn-action btn-preview"
                                                    title="Preview dokumen tambahan"
                                                    data-bs-toggle="tooltip"
                                                    data-file-name="{{ $item['file_name'] ?? $item['name'] ?? '' }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            @endif
                                            <a href="{{ route('shared.document.download.additional', ['documentId' => $item['main_document_id'], 'id' => $item['id']]) }}"
                                                class="btn btn-success-solid btn-action"
                                                title="Download dokumen tambahan"
                                                data-bs-toggle="tooltip"
                                                onclick="handleDownloadClick(event)">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        @endif
                                    @else
                                        <span class="text-muted" style="font-size: 0.8em;">File tidak tersedia</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-4">
                                <div class="empty-state-simple">
                                    Tidak ditemukan data yang sesuai
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Info --}}
            <div class="table-info">
                <div class="pagination-wrapper-sitei">
                    <div class="pagination-info-sitei">
                        Menampilkan <span id="showingStart">{{ $dokumen->firstItem() ?? 0 }}</span> sampai <span id="showingEnd">{{ $dokumen->lastItem() ?? 0 }}</span> dari <span id="totalEntries">{{ $dokumen->total() ?? 0 }}</span> entri
                    </div>
                    <nav aria-label="Document pagination">
                        @if($dokumen->hasPages())
                            <div class="pagination-sitei">
                                {{-- Previous Button --}}
                                @if($dokumen->onFirstPage())
                                    <span class="pagination-btn disabled">Sebelumnya</span>
                                @else
                                    <a href="{{ $dokumen->previousPageUrl() }}" class="pagination-btn">Sebelumnya</a>
                                @endif

                                @php
                                    $currentPage = $dokumen->currentPage();
                                    $lastPage = $dokumen->lastPage();
                                    $showPages = min(5, $lastPage); // Show max 5 pages
                                @endphp

                                {{-- Show pages 1-5 --}}
                                @for($page = 1; $page <= $showPages; $page++)
                                    @if($page == $currentPage)
                                        <span class="pagination-btn active">{{ $page }}</span>
                                    @else
                                        <a href="{{ $dokumen->url($page) }}" class="pagination-btn">{{ $page }}</a>
                                    @endif
                                @endfor

                                {{-- Show dots if there are more pages --}}
                                @if($lastPage > 5)
                                    <span class="pagination-btn disabled">...</span>
                                    {{-- Show last page --}}
                                    @if($lastPage == $currentPage)
                                        <span class="pagination-btn active">{{ $lastPage }}</span>
                                    @else
                                        <a href="{{ $dokumen->url($lastPage) }}" class="pagination-btn">{{ $lastPage }}</a>
                                    @endif
                                @endif

                                {{-- Next Button --}}
                                @if($dokumen->hasMorePages())
                                    <a href="{{ $dokumen->nextPageUrl() }}" class="pagination-btn">Selanjutnya</a>
                                @else
                                    <span class="pagination-btn disabled">Selanjutnya</span>
                                @endif
                            </div>
                        @else
                            <div class="pagination-sitei">
                                <span class="pagination-btn disabled">Sebelumnya</span>
                                <span class="pagination-btn active">1</span>
                                <span class="pagination-btn disabled">Selanjutnya</span>
                            </div>
                        @endif
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Loading Modal --}}
<div class="modal fade" id="loadingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center py-4">
                <div class="spinner-border text-primary mb-3" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <h5 id="loadingMessage">Memuat data...</h5>
            </div>
        </div>
    </div>
</div>

{{-- Success Modal --}}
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
                <p class="text-muted mb-4" id="successMessage">Operasi berhasil dilakukan</p>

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
let currentPage = {{ $dokumen->currentPage() ?? 1 }};
let itemsPerPage = {{ $dokumen->perPage() ?? 50 }};
let totalItems = {{ $dokumen->total() ?? 0 }};
let searchQuery = '{{ request('search', '') }}';
let currentFilters = {
    standard: '{{ request('standar', '') }}',
    search: '{{ request('search', '') }}'
};

const EnhancedSearchManager = {
    searchTimeout: null,
    currentKeyword: '',
    currentSearchPage: 1,
    isSearching: false,
    originalTableContent: null,

    debugInfo() {
        console.log('=== SEARCH MANAGER STATE ===', {
            currentKeyword: this.currentKeyword,
            currentSearchPage: this.currentSearchPage,
            isSearching: this.isSearching,
            hasOriginalContent: !!this.originalTableContent
        });
    },

    init() {
        this.setupSearchEvents();
        this.initializeFilters();
        this.storeOriginalTableContent();
        this.storeOriginalPaginationData();
    },

    storeOriginalTableContent() {
        const tableBody = document.querySelector('tbody');
        if (tableBody) {
            this.originalTableContent = tableBody.innerHTML;
        }
    },

    storeOriginalPaginationData() {
        const showingStart = document.getElementById('showingStart')?.textContent || '0';
        const showingEnd = document.getElementById('showingEnd')?.textContent || '0';
        const totalEntries = document.getElementById('totalEntries')?.textContent || '0';

        // TAMBAHAN: Simpan HTML pagination controls original
        const paginationContainer = document.querySelector('nav[aria-label="Document pagination"] .pagination-sitei');
        const originalPaginationHTML = paginationContainer ? paginationContainer.innerHTML : '';

        window.originalPaginationData = {
            showingStart,
            showingEnd,
            totalEntries,
            paginationHTML: originalPaginationHTML // TAMBAHAN
        };
    },

    setupSearchEvents() {
        const searchInput = document.getElementById('searchInput');
        if (!searchInput) return;

        searchInput.addEventListener('input', (e) => {
            clearTimeout(this.searchTimeout);
            const keyword = e.target.value.trim();

            if (keyword === '') {
                this.restoreOriginalContent();
                return;
            }

            this.searchTimeout = setTimeout(() => {
                this.performEnhancedSearch(keyword);
            }, 300);
        });

        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.clearSearch();
            }
        });
    },

    initializeFilters() {
        const entriesSelect = document.getElementById('entriesSelect');
        const standardFilter = document.getElementById('standardFilter');

        if (entriesSelect) {
            entriesSelect.addEventListener('change', (e) => {
                this.redirectWithNewPerPage(e.target.value);
            });
        }

        if (standardFilter) {
            standardFilter.addEventListener('change', () => {
                this.updateFiltersAndRedirect();
            });
        }
    },

    redirectWithNewPerPage(newPerPage) {
        const currentUrl = new URL(window.location);
        const params = new URLSearchParams(currentUrl.search);

        params.set('per_page', newPerPage);
        params.set('page', '1');

        const searchValue = document.getElementById('searchInput')?.value?.trim();
        const standardValue = document.getElementById('standardFilter')?.value;

        if (searchValue) params.set('search', searchValue);
        if (standardValue) params.set('standar', standardValue);

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('sort')) params.set('sort', urlParams.get('sort'));
        if (urlParams.get('direction')) params.set('direction', urlParams.get('direction'));

        window.location.href = currentUrl.pathname + '?' + params.toString();
    },

    async performEnhancedSearch(keyword) {
        if (this.isSearching) return;

        this.currentKeyword = keyword;
        this.currentSearchPage = 1; // Reset ke halaman 1
        this.isSearching = true;

        try {
            if (!keyword || keyword.length < 2) {
                if (keyword.length === 0) {
                    this.restoreOriginalContent();
                    return;
                }
                return;
            }

            // Langsung panggil API search
            await this.callSearchAPI(keyword);

        } catch (error) {
            console.error('Enhanced search error:', error);
            this.performClientSideSearch(keyword);
        } finally {
            this.isSearching = false;
        }
    },

    async callSearchAPI(keyword) {
        try {
            const standardFilter = document.getElementById('standardFilter')?.value || '';
            const perPage = parseInt(document.getElementById('entriesSelect')?.value) || 50;
            const currentPage = this.currentSearchPage || 1;

            const searchUrl = new URL(window.location.origin + '/dokumen/search');
            const params = new URLSearchParams({
                search: keyword,
                page: currentPage,
                per_page: perPage
            });

            if (standardFilter) params.set('standar_id', standardFilter);

            searchUrl.search = params.toString();

            const response = await fetch(searchUrl.toString(), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                this.displaySearchResults(data);
            } else {
                throw new Error(data.message || 'Search failed');
            }

        } catch (apiError) {
            console.error('API search failed:', apiError);
            this.performClientSideSearch(keyword);
        }
    },

    displaySearchResults(data) {
        const tableBody = document.querySelector('tbody');
        if (!tableBody) return;

        const documents = data.data?.documents || data.documents || [];
        const searchInfo = data.data?.search_info || data.search_info || {};
        const totalResults = searchInfo.total_results || documents.length;

        if (documents.length === 0) {
            this.showNoResults();
            return;
        }

        // Ambil pagination info dari response atau hitung sendiri
        const currentPage = data.current_page || 1;
        const perPage = data.per_page || parseInt(document.getElementById('entriesSelect')?.value) || 50;
        const totalPages = Math.ceil(totalResults / perPage);

        let rowsHTML = '';
        documents.forEach((document, index) => {
            // Hitung nomor urut yang benar berdasarkan halaman
            const globalIndex = ((currentPage - 1) * perPage) + index;
            rowsHTML += this.buildCleanDocumentRow(document, globalIndex);
        });

        tableBody.innerHTML = rowsHTML;

        // Update pagination dengan data pencarian
        this.updatePaginationForSearch(totalResults, currentPage, perPage, totalPages);
        this.initializeTooltips();
    },

    buildCleanDocumentRow(document, index) {
        const docId = document.id || '';
        let docName = document.nama_dokumen || document.name || 'Dokumen Tanpa Nama';
        const isVerified = document.is_verified || false;
        const documentType = document.document_type || 'main';
        const fileExists = document.file_exists === true || document.file_exists === 'true';

        // Hilangkan ekstensi file
        docName = this.removeFileExtension(docName);

        let previewUrl = document.preview_url || '';
        let downloadUrl = document.download_url || '';

        if (!previewUrl && docId && fileExists) {
            if (documentType === 'additional') {
                previewUrl = `/shared/document/preview/additional/${document.main_document_id || document.parent_document_id}/${docId}`;
            } else {
                previewUrl = `/dokumen/${docId}/preview`;
            }
        }
        if (!downloadUrl && docId && fileExists) {
            if (documentType === 'additional') {
                downloadUrl = `/shared/document/download/additional/${document.main_document_id || document.parent_document_id}/${docId}`;
            } else {
                downloadUrl = `/dokumen/${docId}/download`;
            }
        }

        let standarBadges = this.buildStandardBadges(document);
        let searchSnippetHTML = this.buildSearchSnippet(document);
        let actionButtons = this.buildActionButtons(fileExists, previewUrl, downloadUrl, docName);

        const highlightedDocName = this.currentKeyword ?
            this.highlightSearchTerms(docName, this.currentKeyword) : docName;

        const standarIds = this.extractStandardIds(document);

        return `
            <tr data-document-id="${docId}"
                data-standar="${standarIds}"
                data-status="${isVerified ? 'verified' : 'pending'}"
                data-document-type="${documentType}"
                class="search-result">
                <td class="text-center align-middle">
                    <span class="doc-number">${index + 1}</span>
                </td>
                <td class="align-middle">
                    <div class="d-flex align-items-center">
                        <div class="document-info w-100">
                            <div class="fw-medium text-dark document-name">
                                ${highlightedDocName}
                            </div>
                            ${searchSnippetHTML}
                        </div>
                    </div>
                </td>
                <td class="text-center align-middle">
                    ${standarBadges}
                </td>
                <td class="text-center align-middle">
                    <div class="action-buttons">
                        ${actionButtons}
                    </div>
                </td>
            </tr>
        `;
    },

    removeFileExtension(fileName) {
        if (!fileName || typeof fileName !== 'string') return fileName;

        const extensionsToRemove = [
            '.pdf', '.docx', '.xlsx', '.jpg', '.jpeg',
            '.png', '.doc', '.xls', '.ppt', '.pptx'
        ];

        let cleanName = fileName;

        extensionsToRemove.forEach(ext => {
            const regex = new RegExp(ext + '$', 'i');
            if (regex.test(cleanName)) {
                cleanName = cleanName.replace(regex, '');
            }
        });

        return cleanName;
    },

    buildSearchSnippet(document) {
        const searchSnippet = document.search_snippet;
        const matchSource = document.match_source || 'unknown';

        const contentSources = [
            'content', 'notes', 'searchable_content', 'template_description',
            'additional_deskripsi', 'additional_content', 'Konten Dokumen',
            'Catatan', 'Deskripsi'
        ];

        const shouldShowSnippet = searchSnippet &&
                                searchSnippet.text &&
                                searchSnippet.has_match !== false &&
                                (contentSources.includes(matchSource) ||
                                 contentSources.includes(searchSnippet.source));

        if (shouldShowSnippet) {
            const highlightedSnippet = this.highlightSearchInSnippet(searchSnippet.text, this.currentKeyword);

            return `
                <div class="search-snippet mt-2">
                    <div class="snippet-text text-muted">${highlightedSnippet}</div>
                </div>
            `;
        }

        return '';
    },

    highlightSearchInSnippet(text, keyword) {
        if (!keyword || keyword.length < 2) return text;

        const keywords = keyword.toLowerCase().split(' ').filter(k => k.length > 1);
        let highlightedText = text;

        keywords.forEach(kw => {
            const regex = new RegExp(`(${this.escapeRegExp(kw)})`, 'gi');
            highlightedText = highlightedText.replace(regex, '<mark class="bg-warning text-dark fw-bold px-1 rounded">$1</mark>');
        });

        return highlightedText;
    },

    buildStandardBadges(document) {
        let standarBadges = '';
        const standarInfo = document.standar_info || [];

        if (Array.isArray(standarInfo) && standarInfo.length > 0) {
            standarInfo.slice(0, 2).forEach((standar) => {
                const standarId = standar.id || standar.kategori;
                const standarKategori = standar.kategori || standar.id;
                const badgeClass = `badge-standar-${standarId}`;
                standarBadges += `<span class="badge ${badgeClass} mb-1">Standar ${standarKategori}</span><br>`;
            });

            if (standarInfo.length > 2) {
                standarBadges += `<small class="text-muted">+${standarInfo.length - 2} lainnya</small>`;
            }
        } else {
            standarBadges = `<span class="badge bg-secondary">Belum dikategorikan</span>`;
        }

        return standarBadges;
    },

    buildActionButtons(fileExists, previewUrl, downloadUrl, fileName = '') {
        let actionButtons = '';

        if (fileExists) {
            if (previewUrl) {
                actionButtons += `
                    <a href="${previewUrl}"
                       class="btn btn-info-solid btn-action btn-preview"
                       title="Preview dokumen"
                       data-bs-toggle="tooltip"
                       data-file-name="${fileName}"
                       target="_blank"
                       rel="noopener noreferrer">
                        <i class="fas fa-eye"></i>
                    </a>
                `;
            }

            if (downloadUrl) {
                actionButtons += `
                    <a href="${downloadUrl}"
                       class="btn btn-success-solid btn-action"
                       title="Download dokumen"
                       data-bs-toggle="tooltip"
                       onclick="handleDownloadClick(event)">
                        <i class="fas fa-download"></i>
                    </a>
                `;
            }
        } else {
            actionButtons = '<span class="text-muted" style="font-size: 0.8em;">File tidak tersedia</span>';
        }

        return actionButtons;
    },

    extractStandardIds(document) {
        const standarInfo = document.standar_info || [];
        if (Array.isArray(standarInfo) && standarInfo.length > 0) {
            return standarInfo.map(s => {
                if (typeof s === 'object') {
                    return s.id || s.kategori || s.standar_id || '';
                }
                return s || '';
            }).filter(id => id).join(',');
        }
        return '';
    },

    performClientSideSearch(keyword) {
        this.restoreOriginalContent();

        const tableBody = document.querySelector('tbody');
        if (!tableBody) return;

        const standardFilter = document.getElementById('standardFilter')?.value || '';

        const allRows = Array.from(tableBody.querySelectorAll('tr[data-document-id]'));
        let matchingRows = [];

        allRows.forEach((row) => {
            const documentName = row.querySelector('.document-name')?.textContent || '';
            const rowStandar = row.getAttribute('data-standar') || '';

            const cleanDocName = this.removeFileExtension(documentName);
            const textMatch = cleanDocName.toLowerCase().includes(keyword.toLowerCase());

            let standardMatch = true;
            if (standardFilter && rowStandar) {
                standardMatch = rowStandar.split(',').includes(standardFilter);
            }

            const isMatch = textMatch && standardMatch;

            if (isMatch) {
                const rowNumber = row.querySelector('td:first-child span');
                if (rowNumber) {
                    rowNumber.textContent = matchingRows.length + 1;
                }

                const nameElement = row.querySelector('.document-name');
                if (nameElement && textMatch) {
                    const originalName = nameElement.textContent;
                    const cleanName = this.removeFileExtension(originalName);
                    nameElement.textContent = cleanName;
                    nameElement.innerHTML = this.highlightSearchTerms(cleanName, keyword);
                }

                matchingRows.push(row);
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });

        if (matchingRows.length === 0) {
            this.showNoResults();
        } else {
            this.updatePaginationForSearch(matchingRows.length);
        }
    },

    showNoResults() {
        const tableBody = document.querySelector('tbody');
        if (!tableBody) return;

        tableBody.innerHTML = `
            <tr>
                <td colspan="4" class="text-center py-4">
                    <div class="empty-state-simple">
                        Tidak ditemukan data yang sesuai
                    </div>
                </td>
            </tr>
        `;
    },

    restoreOriginalContent() {
        if (!this.originalTableContent) return;

        const tableBody = document.querySelector('tbody');
        if (tableBody) {
            tableBody.innerHTML = this.originalTableContent;
        }

        this.resetPaginationInfo();

        if (window.originalPaginationData && window.originalPaginationData.paginationHTML) {
            const paginationContainer = document.querySelector('nav[aria-label="Document pagination"] .pagination-sitei');
            if (paginationContainer) {
                paginationContainer.innerHTML = window.originalPaginationData.paginationHTML;
            }
        }

        this.currentKeyword = '';
        this.currentSearchPage = 1;
    },

    restoreOriginalPaginationControls() {
        if (this.currentKeyword === '' && window.location.search.includes('search=')) {
            const url = new URL(window.location);
            url.searchParams.delete('search');
            window.location.href = url.toString();
        }
    },

    highlightSearchTerms(text, keyword) {
        if (!keyword || keyword.length < 2) return text;

        const keywords = keyword.toLowerCase().split(' ').filter(k => k.length > 1);
        let highlightedText = text;

        keywords.forEach(kw => {
            const regex = new RegExp(`(${this.escapeRegExp(kw)})`, 'gi');
            highlightedText = highlightedText.replace(regex, '<mark class="bg-primary text-white fw-medium">$1</mark>');
        });

        return highlightedText;
    },

    escapeRegExp(string) {
        return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    },

    updatePaginationForSearch(totalResults, currentPage = 1, perPage = 50, totalPages = 1) {
        // Update info pagination
        const showingStart = document.getElementById('showingStart');
        const showingEnd = document.getElementById('showingEnd');
        const totalEntries = document.getElementById('totalEntries');

        const startItem = totalResults > 0 ? ((currentPage - 1) * perPage) + 1 : 0;
        const endItem = Math.min(currentPage * perPage, totalResults);

        if (showingStart) showingStart.textContent = startItem;
        if (showingEnd) showingEnd.textContent = endItem;
        if (totalEntries) totalEntries.textContent = totalResults;

        // Update pagination controls
        this.updateSearchPaginationControls(currentPage, totalPages, totalResults);
    },

    updateSearchPaginationControls(currentPage, totalPages, totalResults) {
        const paginationContainer = document.querySelector('nav[aria-label="Document pagination"] .pagination-sitei');
        if (!paginationContainer) return;

        let paginationHTML = '';

        // Previous button
        if (currentPage <= 1) {
            paginationHTML += '<span class="pagination-btn disabled">Sebelumnya</span>';
        } else {
            paginationHTML += `<a href="#" class="pagination-btn" data-search-page="${currentPage - 1}">Sebelumnya</a>`;
        }

        // Page numbers (max 5 pages)
        const showPages = Math.min(5, totalPages);
        for (let page = 1; page <= showPages; page++) {
            if (page === currentPage) {
                paginationHTML += `<span class="pagination-btn active">${page}</span>`;
            } else {
                paginationHTML += `<a href="#" class="pagination-btn" data-search-page="${page}">${page}</a>`;
            }
        }

        // Show dots and last page if needed
        if (totalPages > 5) {
            paginationHTML += '<span class="pagination-btn disabled">...</span>';
            if (totalPages !== currentPage) {
                paginationHTML += `<a href="#" class="pagination-btn" data-search-page="${totalPages}">${totalPages}</a>`;
            } else {
                paginationHTML += `<span class="pagination-btn active">${totalPages}</span>`;
            }
        }

        // Next button
        if (currentPage >= totalPages) {
            paginationHTML += '<span class="pagination-btn disabled">Selanjutnya</span>';
        } else {
            paginationHTML += `<a href="#" class="pagination-btn" data-search-page="${currentPage + 1}">Selanjutnya</a>`;
        }

        paginationContainer.innerHTML = paginationHTML;

        // Setup pagination click handlers
        this.setupSearchPaginationHandlers();
    },

    setupSearchPaginationHandlers() {
        const paginationLinks = document.querySelectorAll('[data-search-page]');
        console.log('Setting up pagination handlers for', paginationLinks.length, 'links');

        paginationLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const page = parseInt(e.target.getAttribute('data-search-page'));
                console.log('Pagination clicked, page:', page, 'currentKeyword:', this.currentKeyword);

                if (page && this.currentKeyword) {
                    this.currentSearchPage = page;
                    this.callSearchAPI(this.currentKeyword);
                }
            });
        });
    },

    async performSearchWithPage(keyword, page = 1) {
        if (this.isSearching) return;

        this.currentSearchPage = page;
        this.isSearching = true;

        try {
            const standardFilter = document.getElementById('standardFilter')?.value || '';
            const perPage = parseInt(document.getElementById('entriesSelect')?.value) || 50;

            const searchUrl = new URL(window.location.origin + '/dokumen/search');
            const params = new URLSearchParams({
                search: keyword,
                page: page,
                per_page: perPage
            });

            if (standardFilter) params.set('standar_id', standardFilter);

            searchUrl.search = params.toString();

            const response = await fetch(searchUrl.toString(), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                this.displaySearchResults(data);
            } else {
                throw new Error(data.message || 'Search failed');
            }

        } catch (error) {
            console.error('Search with pagination failed:', error);
            this.showNoResults();
        } finally {
            this.isSearching = false;
        }
    },

    resetPaginationInfo() {
        const showingStart = document.getElementById('showingStart');
        const showingEnd = document.getElementById('showingEnd');
        const totalEntries = document.getElementById('totalEntries');

        if (showingStart && window.originalPaginationData) {
            showingStart.textContent = window.originalPaginationData.showingStart;
        }
        if (showingEnd && window.originalPaginationData) {
            showingEnd.textContent = window.originalPaginationData.showingEnd;
        }
        if (totalEntries && window.originalPaginationData) {
            totalEntries.textContent = window.originalPaginationData.totalEntries;
        }

        const paginationControls = document.querySelector('nav[aria-label="Document pagination"]');
        if (paginationControls) {
            paginationControls.style.display = '';
        }
    },

    clearSearch() {
        this.currentKeyword = '';
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.value = '';
        }
        this.restoreOriginalContent();
    },

    updateFiltersAndRedirect() {
        const newFilters = {
            perPage: document.getElementById('entriesSelect')?.value,
            standard: document.getElementById('standardFilter')?.value,
            search: document.getElementById('searchInput')?.value?.trim()
        };

        const currentUrl = new URL(window.location.origin + '/dokumen/');
        const params = new URLSearchParams();

        if (newFilters.perPage) params.set('per_page', newFilters.perPage);
        if (newFilters.standard) params.set('standar', newFilters.standard);
        if (newFilters.search) params.set('search', newFilters.search);

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('sort')) params.set('sort', urlParams.get('sort'));
        if (urlParams.get('direction')) params.set('direction', urlParams.get('direction'));

        const newUrl = currentUrl.pathname + (params.toString() ? '?' + params.toString() : '');
        window.location.href = newUrl;
    },

    initializeTooltips() {
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            const existingTooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
            existingTooltips.forEach(el => {
                const existingTooltip = bootstrap.Tooltip.getInstance(el);
                if (existingTooltip) existingTooltip.dispose();
            });

            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
        }
    }
};

const EnhancedDocumentManager = {
    init() {
        EnhancedSearchManager.init();
    }
};

const SimplePreviewManager = {
    nonPreviewableFormats: ['docx', 'xlsx', 'pptx', 'doc', 'xls', 'ppt'],

    init() {
        this.setupPreviewHandlers();
    },

    setupPreviewHandlers() {
        document.addEventListener('click', (e) => {
            const previewBtn = e.target.closest('.btn-preview');
            if (previewBtn) {
                e.preventDefault();
                this.handlePreviewClick(previewBtn);
            }
        });
    },

    handlePreviewClick(button) {
        try {
            const fileName = button.getAttribute('data-file-name') || '';
            const previewUrl = button.getAttribute('href') || '';
            const fileExtension = this.getFileExtension(fileName);

            if (this.canPreview(fileExtension)) {
                if (previewUrl) {
                    window.open(previewUrl, '_blank', 'noopener,noreferrer');
                }
            } else {
                this.showPreviewNotSupportedModal(fileExtension);
            }
        } catch (error) {
            // Silent error handling
        }
    },

    getFileExtension(fileName) {
        if (!fileName || typeof fileName !== 'string') return '';
        return fileName.split('.').pop().toLowerCase();
    },

    canPreview(extension) {
        return !this.nonPreviewableFormats.includes(extension);
    },

    showPreviewNotSupportedModal(extension) {
        const formatName = extension.toUpperCase();

        const existingModal = document.getElementById('formatNotPreviewableModal');
        if (existingModal) existingModal.remove();

        const modalHTML = `
            <div class="modal fade" id="formatNotPreviewableModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-body text-center py-4">
                            <div class="mb-3">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-info-subtle"
                                    style="width: 80px; height: 80px;">
                                    <i class="fas fa-info-circle text-info" style="font-size: 2.5rem;"></i>
                                </div>
                            </div>
                            <h4 class="text-info fw-bold mb-3">Format ${formatName}</h4>
                            <p class="text-muted mb-4">
                                Dokumen dengan format ${formatName} tidak dapat menampilkan preview.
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
};

function clearSearch() {
    EnhancedSearchManager.clearSearch();
}

function handleDownloadClick(event) {
    // Silent handling
}

document.addEventListener('DOMContentLoaded', function() {
    try {
        SimplePreviewManager.init();
        EnhancedDocumentManager.init();
    } catch (error) {
        // Silent error handling
    }
});

// Export minimal untuk debugging saat diperlukan
window.EnhancedSearchManager = EnhancedSearchManager;
</script>
@endpush