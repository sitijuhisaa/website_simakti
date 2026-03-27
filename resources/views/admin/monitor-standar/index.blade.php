@extends('layouts.dashboard')

@section('title', 'Monitor Standar Akreditasi - SIMAKTI')

@push('styles')
    <link href="{{ asset('css/monitor-standar/monitor-standar.css') }}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('page-header')
@section('page-title', 'Monitor Dokumen Akreditasi')

@section('page-actions')
    <div class="btn-group me-2" role="group">
        <button class="btn btn-success" onclick="exportReport()">
            <i class="fas fa-download me-1"></i>Export Report
        </button>
        <button class="btn btn-warning" id="syncData">
            <i class="fas fa-sync-alt me-1"></i>Sync Data
        </button>
        <button class="btn btn-info" id="refreshData">
            <i class="fas fa-refresh me-1"></i>Refresh
        </button>
    </div>
@endsection

@section('content')
    <!-- Page Header -->
    <div class="header-section">
        <h1 class="header-title">Monitor Standar Akreditasi</h1>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4 statistics-cards">
        @php
            $statistics_data = [
                [
                    'title' => 'Progress Total', 
                    'value' => $statistics['progress_total'] ?? 0, 
                    'suffix' => '%', 
                    'subtitle' => 'Rata-rata semua standar', 
                    'icon' => 'fas fa-chart-line', 
                    'color' => 'primary'
                ],
                [
                    'title' => 'Belum Diupload', 
                    'value' => $statistics['dokumen_belum_ada'] ?? 0, 
                    'suffix' => '', 
                    'subtitle' => 'Dokumen belum ada', 
                    'icon' => 'fas fa-exclamation-triangle', 
                    'color' => 'warning'
                ],
                [
                    'title' => 'Total Dokumen', 
                    'value' => $statistics['total_dokumen'] ?? 0, 
                    'suffix' => '', 
                    'subtitle' => 'Total Dokumen Keseluruhanm', 
                    'icon' => 'fas fa-file-alt', 
                    'color' => 'info'
                ]
            ];
        @endphp

        @foreach($statistics_data as $stat)
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="card border-left-{{ $stat['color'] }} shadow-sm h-100 card-hover">
                    <div class="card-body py-3">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-{{ $stat['color'] }} text-uppercase mb-1">
                                    {{ $stat['title'] }}
                                </div>
                                <div class="h4 mb-0 font-weight-bold text-gray-800">
                                    {{ $stat['value'] }}{{ $stat['suffix'] }}
                                </div>
                                <small class="text-muted">{{ $stat['subtitle'] }}</small>
                            </div>
                            <div class="col-auto">
                                <i class="{{ $stat['icon'] }} fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Progress per Standar -->
    <div class="row mb-4 progress-per-standar">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header text-white" style="background-color: #28a745 !important;">
                    <h5 class="mb-0">
                        <i></i>Laporan Kemajuan
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @php
                            $standar_list = [
                                'Standar 1' => 'Visi, Misi, Tujuan dan Strategi',
                                'Standar 2' => 'Tata Pamong, Tata Kelola dan Kerjasama',
                                'Standar 3' => 'Mahasiswa',
                                'Standar 4' => 'Sumber Daya Manusia',
                                'Standar 5' => 'Keuangan, Sarana dan Prasarana',
                                'Standar 6' => 'Pendidikan',
                                'Standar 7' => 'Penelitian',
                                'Standar 8' => 'Pengabdian kepada Masyarakat',
                                'Standar 9' => 'Luaran dan Capaian Tridharma'
                            ];

                            function getProgressConfig($percentage) {
                                $configs = [
                                    100 => ['color' => 'success', 'status' => 'Selesai', 'icon' => 'fas fa-check-circle'],
                                    75 => ['color' => 'info', 'status' => 'Hampir Selesai', 'icon' => 'fas fa-clock'],
                                    50 => ['color' => 'primary', 'status' => 'Sedang Berlangsung', 'icon' => 'fas fa-play-circle'],
                                    25 => ['color' => 'warning', 'status' => 'Perlu Perhatian', 'icon' => 'fas fa-exclamation-triangle'],
                                    1 => ['color' => 'danger', 'status' => 'Baru Dimulai', 'icon' => 'fas fa-hourglass-start'],
                                    0 => ['color' => 'secondary', 'status' => 'Belum Dimulai', 'icon' => 'fas fa-times-circle']
                                ];
                                
                                foreach ($configs as $threshold => $config) {
                                    if ($percentage >= $threshold) return $config;
                                }
                                return $configs[0];
                            }
                        @endphp
                        
                        @foreach ($standar_list as $code => $name)
                            @php
                                $percentage = $progress_kriteria[$code] ?? 0;
                                $config = getProgressConfig($percentage);
                                $displayPercentage = round($percentage);
                            @endphp
                            
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="progress-card">
                                    <div class="progress-card-header">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h6 class="progress-title mb-0">{{ $code }}</h6>
                                            <span class="badge bg-{{ $config['color'] }} progress-badge">{{ $displayPercentage }}%</span>
                                        </div>
                                    </div>
                                    
                                    <div class="progress-card-body">
                                        <div class="progress progress-simple mb-2">
                                           <div class="progress-bar bg-{{ $config['color'] }}" 
                                                role="progressbar"
                                                style="width: 0%"  
                                                data-original-width="{{ $percentage }}"  
                                                aria-valuenow="{{ $percentage }}" 
                                                aria-valuemin="0"
                                                aria-valuemax="100">
                                            </div>
                                        </div>
                                        
                                        <p class="progress-description mb-2">{{ $name }}</p>
                                        
                                        <div class="progress-status">
                                            <small class="text-{{ $config['color'] }}">
                                                <i class="{{ $config['icon'] }} me-1"></i>{{ $config['status'] }}
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    
                    <div class="row mt-2 mb-3"> 
                        <div class="col-12">
                            <div class="progress-legend-compact">  
                                <h6 class="legend-title">  
                                    <i></i>Keterangan:
                                </h6>
                                <div class="legend-items-row">  
                                    @foreach([
                                        ['bg-success', 'Selesai', '100%'],
                                        ['bg-info', 'Hampir Selesai', '75-99%'],
                                        ['bg-primary', 'Berlangsung', '50-74%'],
                                        ['bg-warning', 'Perlu Perhatian', '25-49%'],
                                        ['bg-danger', 'Baru Dimulai', '1-24%'],
                                        ['bg-secondary', 'Belum Dimulai', '0%']
                                    ] as $legend)
                                        <div class="legend-item-compact">  
                                            <span class="legend-dot {{ $legend[0] }}"></span>
                                            <span class="legend-text">{{ $legend[1] }}</span>
                                            <span class="legend-percent">({{ $legend[2] }})</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Dokumen -->
    <div class="card shadow-sm table-card-aligned">
        <!-- Filter & Search -->
        <div class="card-body border-bottom filter-aligned">
            <form method="GET" action="{{ route('admin.monitor-standar.index') }}" id="filterForm">
                <div class="filter-row">
                    <div class="filter-left-container">
                        <!-- Filter Tampilkan-->
                        <div class="filter-group">
                            <label for="tampilkan" class="filter-label">Tampilkan</label>
                            <select class="filter-select" id="tampilkan" name="tampilkan" onchange="submitFilter()">
                                <option value="50" {{ request('tampilkan') == 50 ? 'selected' : '' }}>50</option>
                                <option value="100" {{ request('tampilkan') == 100 ? 'selected' : '' }}>100</option>
                                <option value="150" {{ request('tampilkan') == 150 ? 'selected' : '' }}>150</option>
                                <option value="200" {{ request('tampilkan') == 200 ? 'selected' : '' }}>200</option>
                            </select>
                            <span class="entries-text">entri</span>
                        </div>

                        <!-- Filter Standar -->
                        <div class="filter-group">
                            <label for="standar" class="filter-label">Standar</label>
                            <select class="filter-standar" id="standar" name="standar" onchange="submitFilter()">
                                <option value="">Semua</option>
                                @for($i = 1; $i <= 9; $i++)
                                    <option value="standar_{{ $i }}" {{ $filterStandar == "standar_$i" ? 'selected' : '' }}>
                                        Standar {{ $i }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    <!-- Search -->
                    <div class="search-group">
                        <label for="search" class="filter-label">Cari</label>
                        <div class="search-container">
                            <input type="text" class="search-input" id="search" name="search" 
                                value="{{ $searchQuery }}" autocomplete="off">
                            <span class="search-clear" id="searchClear">
                                <i class="fas fa-times"></i>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Filter Actions -->
                <div class="filter-actions mt-2" style="display: none;">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-filter me-1"></i>Terapkan Filter
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="clearAllFilters()">
                        <i class="fas fa-times me-1"></i>Reset Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Tabel Data -->
        <div class="card-body table-with-padding">
            <div class="table-responsive">
                <table class="table table-bordered table-monitor mb-0">
                    <thead class="table-dark-custom">
                        <tr>
                            <th class="th-no">No</th>
                            <th class="th-nama-dokumen">Nama Dokumen</th>
                            <th class="th-standar">Standar</th>
                            <th class="th-uploader">Uploader</th>
                            <th class="th-tanggal">Tanggal</th>
                            <th class="th-aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($documents as $index => $document)
                            <tr class="fade-in table-row-custom" data-document-id="{{ $document->id }}">
                                <td class="text-center">
                                    <span class="text-muted fw-medium">{{ ($documents->currentPage() - 1) * $documents->perPage() + $index + 1 }}</span>
                                </td>
                                <td>
                                    <div class="document-info">
                                        <div class="document-name">{{ $document->nama_dokumen }}</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="standar-badges">
                                        @if (isset($document->multi_standar) && is_array($document->multi_standar))
                                            @foreach ($document->multi_standar as $standar)
                                                <span class="badge bg-primary text-white me-1 mb-1">{{ $standar }}</span>
                                            @endforeach
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="uploader-info">
                                        <span class="fw-semibold">{{ $document->uploader_name }}</span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="upload-date">
                                        <span class="fw-medium">{{ $document->upload_date_formatted }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="{{ route('admin.monitor-standar.show', $document->id) }}"
                                            class="btn btn-action btn-info-solid" title="Preview Dokumen"
                                            data-bs-toggle="tooltip">
                                            <i class="fas fa-info-circle"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center empty-table-message">
                                    Tidak ditemukan data yang sesuai
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="pagination-wrapper">
                <div class="pagination-container">
                    <div class="pagination-info-left">
                        Menampilkan {{ $documents->firstItem() ?? 0 }} sampai {{ $documents->lastItem() ?? 0 }} dari {{ $documents->total() }} entri
                    </div>
                    
                    <div class="pagination-controls">
                        {{-- Previous Button --}}
                        @if($documents->onFirstPage())
                            <span class="pagination-btn disabled">Sebelumnya</span>
                        @else
                            <a href="{{ $documents->previousPageUrl() }}" class="pagination-btn">Sebelumnya</a>
                        @endif
                        
                        {{-- Current Page Info --}}
                        <span class="pagination-current">{{ $documents->currentPage() }}</span>
                        
                        {{-- Next Button --}}
                        @if($documents->hasMorePages())
                            <a href="{{ $documents->nextPageUrl() }}" class="pagination-btn">Selanjutnya</a>
                        @else
                            <span class="pagination-btn disabled">Selanjutnya</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
// Enhanced Search Manager - Cleaned Version
const EnhancedMonitorSearchManager = {
    searchTimeout: null,
    currentKeyword: '',
    isSearching: false,
    originalTableContent: null,
    originalPaginationData: null,
    
    init() {
        this.setupSearchEvents();
        this.initializeFilters();
        this.storeOriginalContent();
        console.log('Enhanced Monitor Search Manager initialized with display filter');
    },
    
    storeOriginalContent() {
        const tableBody = document.querySelector('.table-monitor tbody');
        const paginationInfo = document.querySelector('.pagination-info');
        
        if (tableBody) this.originalTableContent = tableBody.innerHTML;
        if (paginationInfo) this.originalPaginationData = paginationInfo.innerHTML;
    },
    
    setupSearchEvents() {
        const searchInput = document.getElementById('search');
        const clearBtn = document.getElementById('searchClear');
        
        if (!searchInput) return;
        
        // Remove any existing event listeners first
        const newSearchInput = searchInput.cloneNode(true);
        searchInput.parentNode.replaceChild(newSearchInput, searchInput);
        
        // Add fresh event listeners
        newSearchInput.addEventListener('input', (e) => {
            clearTimeout(this.searchTimeout);
            const keyword = e.target.value.trim();
            
            if (clearBtn) clearBtn.style.display = keyword.length > 0 ? 'block' : 'none';
            
            if (keyword === '') {
                this.restoreOriginalContent();
                return;
            }
            
            this.searchTimeout = setTimeout(() => this.performEnhancedSearch(keyword), 800);
        });
        
        // Setup clear button dengan event listener baru
        if (clearBtn) {
            const newClearBtn = clearBtn.cloneNode(true);
            clearBtn.parentNode.replaceChild(newClearBtn, clearBtn);
            
            newClearBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.clearSearch();
            });
        }
        
        newSearchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                e.preventDefault();
                this.clearSearch();
            }
        });
        
        // Clear search on page load if input has value
        if (newSearchInput.value.trim()) {
            console.log('Found existing search value on page load, clearing...');
            this.clearSearch();
        }
    },
    
    initializeFilters() {
        // Updated to include the new 'tampilkan' filter
        ['tampilkan', 'standar'].forEach(filterId => {
            const filter = document.getElementById(filterId);
            if (filter) {
                filter.addEventListener('change', () => {
                    if (this.currentKeyword) this.performEnhancedSearch(this.currentKeyword);
                });
            }
        });
    },
    
    async performEnhancedSearch(keyword) {
        if (this.isSearching || keyword.length < 3) {
            if (keyword.length > 0 && keyword.length < 3) {
                this.showAlert('Keyword minimal 3 karakter', 'warning');
            }
            return;
        }
        
        this.currentKeyword = keyword;
        this.isSearching = true;
        this.showSearchLoading();
        
        try {
            await this.callSearchAPI(keyword);
        } catch (error) {
            console.error('Search error:', error);
            this.performClientSideSearch(keyword);
        } finally {
            this.isSearching = false;
            this.hideSearchLoading();
        }
    },
    
    async callSearchAPI(keyword) {
        const tampilkanFilter = document.getElementById('tampilkan')?.value || '50';
        const standarFilter = document.getElementById('standar')?.value || '';
        
        const searchUrl = new URL(window.location.origin + '/shared/documents/search');
        const params = new URLSearchParams({
            search: keyword,
            search_in_content: '1',
            search_type: 'enhanced',
            context: 'monitor',
            tampilkan: tampilkanFilter
        });
        
        if (standarFilter && standarFilter.startsWith('standar_')) {
            params.set('standar_id', standarFilter.replace('standar_', ''));
        }
        
        searchUrl.search = params.toString();
        
        const response = await fetch(searchUrl.toString(), {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            }
        });
        
        if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
        
        const data = await response.json();
        
        if (data.success) {
            const processedData = this.processSearchResponse(data);
            this.displaySearchResults(processedData);
        } else {
            throw new Error(data.message || 'Search failed');
        }
    },
    
    processSearchResponse(data) {
        let documents = data.data?.documents || data.documents || [];
        
        // Apply display limit if not 'all'
        const tampilkanLimit = document.getElementById('tampilkan')?.value || '50';
        if (tampilkanLimit !== 'all') {
            const limit = parseInt(tampilkanLimit);
            documents = documents.slice(0, limit);
        }
        
        const formattedDocuments = documents.map((doc, index) => ({
            id: doc.id,
            nama_dokumen: doc.nama_dokumen || doc.name || 'Dokumen Tanpa Nama',
            multi_standar: this.extractStandards(doc),
            uploader_name: doc.uploader_name || doc.uploader?.name || 'System',
            created_at: doc.created_at || new Date().toISOString(),
            formatted_date: formatDateIndonesia(doc.created_at), // Gunakan format baru
            search_snippet: this.extractSearchSnippet(doc),
            row_number: index + 1
        }));
        
        return { documents: formattedDocuments, total: formattedDocuments.length };
    },
    
    extractStandards(doc) {
        if (doc.standar_info && Array.isArray(doc.standar_info)) {
            return doc.standar_info.map(std => `Standar ${std.kategori || std.id}`);
        }
        if (doc.related_standards && Array.isArray(doc.related_standards)) {
            return doc.related_standards.map(std => `Standar ${std.kategori || std.id}`);
        }
        if (doc.documentTemplate?.standarAkreditasi) {
            return [`Standar ${doc.documentTemplate.standarAkreditasi.kategori || doc.documentTemplate.standarAkreditasi.id}`];
        }
        return [];
    },
    
    extractSearchSnippet(doc) {
        if (!doc.search_snippet) return null;
        
        const snippet = typeof doc.search_snippet === 'string' 
            ? { text: doc.search_snippet, source: 'Konten', has_match: true }
            : { 
                text: doc.search_snippet.text || '', 
                source: doc.search_snippet.source || 'Dokumen', 
                has_match: doc.search_snippet.has_match || false 
            };
            
        if (snippet.has_match && this.currentKeyword) {
            snippet.text = this.highlightSearchTerms(snippet.text, this.currentKeyword);
        }
        
        return snippet;
    },
    
    formatDate(dateString) {
        if (!dateString) return '-';
        return new Date(dateString).toLocaleDateString('id-ID');
    },

    // Display search results with display limit support
    displaySearchResults(data) {
        const tableBody = document.querySelector('.table-monitor tbody');
        if (!tableBody) return;
        
        if (!data.documents || data.documents.length === 0) {
            this.showNoResults();
            return;
        }
        
        let rowsHTML = '';
        data.documents.forEach((document, index) => {
            const standarBadges = document.multi_standar.length > 0
                ? document.multi_standar.map(standar => `<span class="badge bg-primary text-white me-1 mb-1">${standar}</span>`).join('')
                : '<span class="badge bg-secondary">Belum dikategorikan</span>';
            
            let documentNameHTML = `<div class="document-name">${document.nama_dokumen}</div>`;
            if (document.search_snippet?.has_match) {
                documentNameHTML += `
                    <div class="search-snippet">
                        <small class="text-muted">${document.search_snippet.text}</small>
                        <small class="text-info ms-2">(${document.search_snippet.source})</small>
                    </div>
                `;
            }
            
            rowsHTML += `
                <tr class="fade-in table-row-custom" data-document-id="${document.id}">
                    <td class="text-center"><span class="text-muted fw-medium">${index + 1}</span></td>
                    <td><div class="document-info">${documentNameHTML}</div></td>
                    <td><div class="standar-badges">${standarBadges}</div></td>
                    <td class="text-center"><div class="uploader-info"><span class="fw-semibold">${document.uploader_name}</span></div></td>
                    <td class="text-center"><div class="upload-date"><span class="fw-medium">${document.formatted_date}</span></div></td>
                    <td>
                        <div class="action-buttons">
                            <a href="/admin/monitor-standar/show/${document.id}" 
                            class="btn btn-info-solid btn-action" 
                            title="Lihat Detail" data-bs-toggle="tooltip">
                                <i class="fas fa-info"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            `;
        });

        tableBody.innerHTML = rowsHTML;
        this.updatePaginationForSearch(data.documents.length);
        this.initializeTooltips();
    },
    
    performClientSideSearch(keyword) {
        this.restoreOriginalContent();
        
        const tableBody = document.querySelector('.table-monitor tbody');
        if (!tableBody) return;
        
        const allRows = Array.from(tableBody.querySelectorAll('tr[data-document-id]'));
        let matchingRows = [];
        
        // Get display limit
        const tampilkanLimit = document.getElementById('tampilkan')?.value || '50';
        const maxResults = tampilkanLimit === 'all' ? allRows.length : parseInt(tampilkanLimit);
        
        allRows.forEach((row) => {
            if (matchingRows.length >= maxResults) {
                row.style.display = 'none';
                return;
            }
            
            const documentName = row.querySelector('.document-name')?.textContent || '';
            const uploaderName = row.querySelector('.fw-semibold')?.textContent || '';
            const standarText = row.querySelector('.standar-badges')?.textContent || '';
            
            const searchText = `${documentName} ${uploaderName} ${standarText}`.toLowerCase();
            const isMatch = searchText.includes(keyword.toLowerCase());
            
            if (isMatch) {
                const rowNumber = row.querySelector('td:first-child span');
                if (rowNumber) rowNumber.textContent = matchingRows.length + 1;
                
                const nameElement = row.querySelector('.document-name');
                if (nameElement) {
                    nameElement.innerHTML = this.highlightSearchTerms(nameElement.textContent, keyword);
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
    
    highlightSearchTerms(text, keyword) {
        if (!keyword || keyword.length < 3) return text;
        
        return text.replace(
            new RegExp(`(${keyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi'),
            '<mark class="search-highlight">$1</mark>'
        );
    },
    
    restoreOriginalContent() {
        // Clear search input FIRST
        const searchInput = document.getElementById('search');
        if (searchInput) {
            searchInput.value = '';
            searchInput.classList.remove('search-loading');
        }
        
        // Hide clear button
        const clearBtn = document.getElementById('searchClear');
        if (clearBtn) clearBtn.style.display = 'none';
        
        // Restore table content
        if (this.originalTableContent) {
            const tableBody = document.querySelector('.table-monitor tbody');
            if (tableBody) {
                tableBody.innerHTML = this.originalTableContent;
            }
        }
        
        // Reset pagination
        this.resetPaginationInfo();
        
        // Clear search state
        this.currentKeyword = '';
        this.isSearching = false;
        
        // Clear any search timeout
        if (this.searchTimeout) {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = null;
        }
        
        // Force re-initialize tooltips for restored content
        this.initializeTooltips();
        
        console.log('Table content restored to original state');
    },
    
    clearSearch() {
        console.log('Clearing search completely...');
        
        // Clear all search state
        this.currentKeyword = '';
        this.isSearching = false;
        
        // Clear timeout
        if (this.searchTimeout) {
            clearTimeout(this.searchTimeout);
            this.searchTimeout = null;
        }
        
        // Clear input and remove any classes
        const searchInput = document.getElementById('search');
        if (searchInput) {
            searchInput.value = '';
            searchInput.classList.remove('search-loading');
            searchInput.blur(); // Remove focus
        }
        
        // Hide clear button
        const clearBtn = document.getElementById('searchClear');
        if (clearBtn) clearBtn.style.display = 'none';
        
        // Restore original content
        this.restoreOriginalContent();
        
        // Clear URL parameters if any
        const url = new URL(window.location);
        url.searchParams.delete('search');
        window.history.replaceState({}, '', url);
        
        console.log('Search cleared successfully');
    },
    
    showNoResults() {
        const tableBody = document.querySelector('.table-monitor tbody');
        if (!tableBody) return;
        
        tableBody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center py-5">
                    <div class="simple-empty-message">
                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Tidak ada hasil pencarian</h5>
                        <p class="text-muted">Tidak ditemukan dokumen yang mengandung kata kunci "<strong>${this.currentKeyword}</strong>"</p>
                        <button type="button" class="btn btn-outline-secondary btn-sm mt-2" onclick="EnhancedMonitorSearchManager.clearSearch()">
                            <i class="fas fa-times me-1"></i> Hapus Pencarian
                        </button>
                    </div>
                </td>
            </tr>
        `;
    },
    
    updatePaginationForSearch(totalResults) {
        const paginationInfo = document.querySelector('.pagination-info');
        if (paginationInfo) {
            paginationInfo.innerHTML = `Menampilkan ${totalResults > 0 ? '1' : '0'} sampai ${totalResults} dari ${totalResults} dokumen`;
        }
        
        const paginationControls = document.querySelector('nav[aria-label="Table pagination"]');
        if (paginationControls) {
            paginationControls.style.display = 'none';
        }
    },
    
    resetPaginationInfo() {
        if (this.originalPaginationData) {
            const paginationInfo = document.querySelector('.pagination-info');
            if (paginationInfo) {
                paginationInfo.innerHTML = this.originalPaginationData;
            }
        }
        
        const paginationControls = document.querySelector('nav[aria-label="Table pagination"]');
        if (paginationControls) {
            paginationControls.style.display = '';
        }
    },
    
    showSearchLoading() {
        const searchInput = document.getElementById('search');
        if (searchInput) searchInput.classList.add('search-loading');
    },
    
    hideSearchLoading() {
        const searchInput = document.getElementById('search');
        if (searchInput) searchInput.classList.remove('search-loading');
    },
    
    initializeTooltips() {
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            const existingTooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
            existingTooltips.forEach(el => {
                const existingTooltip = bootstrap.Tooltip.getInstance(el);
                if (existingTooltip) existingTooltip.dispose();
            });
            
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        }
    },
    
    showAlert(message, type = 'info') {
        const alertClass = type === 'success' ? 'alert-success' : 
                          type === 'danger' ? 'alert-danger' : 
                          type === 'warning' ? 'alert-warning' : 'alert-info';
                          
        const iconClass = type === 'success' ? 'fas fa-check-circle' :
                         type === 'danger' ? 'fas fa-exclamation-triangle' :
                         type === 'warning' ? 'fas fa-exclamation-circle' : 'fas fa-info-circle';
                          
        const alertHtml = `
            <div class="alert ${alertClass} alert-dismissible fade show position-fixed monitor-notification" 
                 style="top: 20px; right: 20px; z-index: 9999; max-width: 350px;" role="alert">
                <i class="${iconClass} me-2"></i>${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        
        document.querySelectorAll('.monitor-notification').forEach(notification => {
            notification.remove();
        });
        
        document.body.insertAdjacentHTML('beforeend', alertHtml);
        
        setTimeout(function() {
            const notifications = document.querySelectorAll('.monitor-notification');
            notifications.forEach(notification => {
                if (notification.style.opacity !== '0') {
                    notification.style.opacity = '0';
                    setTimeout(() => notification.remove(), 300);
                }
            });
        }, 5000);
    }
};

// Progress Animation Manager - Simplified
const ProgressAnimationManager = {
    init() {
        this.injectStyles();
        setTimeout(() => {
            this.animateProgressBars();
            this.animateCounters();
            this.initializeHoverEffects();
        }, 500); // Delay sedikit lebih lama untuk memastikan DOM ready
        console.log('Progress Animation Manager initialized');
    },
    
    injectStyles() {
        if (document.getElementById('monitor-progress-styles')) return;
        
        const style = document.createElement('style');
        style.id = 'monitor-progress-styles';
        style.textContent = `
            
            @keyframes progressGlow {
                0% { box-shadow: 0 0 5px rgba(0,123,255,0.3); }
                50% { box-shadow: 0 0 20px rgba(0,123,255,0.6); }
                100% { box-shadow: 0 0 5px rgba(0,123,255,0.3); }
            }
        `;
        document.head.appendChild(style);
    },
    
    animateProgressBars() {
        // ✅ FIXED: Selector yang lebih spesifik dan debug yang lebih baik
        const progressBars = document.querySelectorAll('.progress-per-standar .progress-bar');
        
        console.log('Found progress bars:', progressBars.length);
        
        progressBars.forEach((bar, index) => {
            const targetWidth = bar.getAttribute('data-original-width');
            
            console.log(`Progress bar ${index + 1}: target width = ${targetWidth}%`);
            
            if (!targetWidth) {
                console.warn(`Progress bar ${index + 1} missing data-original-width attribute`);
                return;
            }
            
            // ✅ Set initial state dengan force
            bar.style.width = '0%';
            bar.style.transition = 'none';
            
            // ✅ Force reflow untuk memastikan style diterapkan
            bar.offsetHeight;
            
            setTimeout(() => {
                bar.style.transition = 'width 1.5s cubic-bezier(0.4, 0, 0.2, 1)';
                bar.style.width = targetWidth + '%';
                bar.classList.add('animating');
                
                console.log(`Animating progress bar ${index + 1} to ${targetWidth}%`);
                
                // Animate badge after progress bar
                setTimeout(() => {
                    const card = bar.closest('.progress-card');
                    const badge = card?.querySelector('.badge');
                    if (badge) {
                        badge.style.animation = 'bounceIn 0.6s ease-out';
                    }
                    
                    // Remove animation class
                    setTimeout(() => {
                        bar.classList.remove('animating');
                    }, 2000);
                }, 800);
                
            }, index * 200); // Stagger animation sedikit lebih lama
        });
    },
    
    animateCounters() {
        const counters = document.querySelectorAll('.statistics-cards .h4');
        
        counters.forEach(counter => {
            const originalText = counter.textContent;
            const target = parseFloat(originalText.replace(/[^\d.]/g, ''));
            const isPercentage = originalText.includes('%');
            const suffix = isPercentage ? '%' : '';
            
            if (!isNaN(target) && target > 0) {
                let current = 0;
                const increment = target / 60;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        counter.textContent = target + suffix;
                        clearInterval(timer);
                    } else {
                        const displayValue = isPercentage ? 
                            Math.floor(current * 10) / 10 : 
                            Math.floor(current);
                        counter.textContent = displayValue + suffix;
                    }
                }, 16);
            }
        });
    },
    
    initializeHoverEffects() {
        const progressCards = document.querySelectorAll('.progress-card');
        
        progressCards.forEach(card => {
            const progressBar = card.querySelector('.progress-bar');
            const badge = card.querySelector('.badge');
            
            card.addEventListener('mouseenter', function() {
                if (progressBar) {
                    progressBar.style.filter = 'brightness(1.1)';
                }
                
                if (badge) {
                    badge.style.transform = 'scale(1.1)';
                    badge.style.transition = 'transform 0.2s ease';
                }
                
                card.style.transform = 'translateY(-2px)';
                card.style.boxShadow = '0 8px 16px rgba(0,0,0,0.15)';
            });
            
            card.addEventListener('mouseleave', function() {
                if (progressBar) {
                    progressBar.style.filter = 'brightness(1)';
                }
                
                if (badge) {
                    badge.style.transform = 'scale(1)';
                }
                
                card.style.transform = 'translateY(0)';
                card.style.boxShadow = '0 1px 3px rgba(0,0,0,0.1)';
            });
        });
    },
    
    refresh() {
        setTimeout(() => {
            this.animateProgressBars();
            this.animateCounters();
        }, 100);
    }
};


// Global Functions - Simplified
function exportReport() {
    try {
        const params = new URLSearchParams(window.location.search);
        
        // Include display filter in export
        const tampilkanFilter = document.getElementById('tampilkan')?.value;
        if (tampilkanFilter) {
            params.set('tampilkan', tampilkanFilter);
        }
        
        if (window.EnhancedMonitorSearchManager && window.EnhancedMonitorSearchManager.currentKeyword) {
            params.set('search', window.EnhancedMonitorSearchManager.currentKeyword);
            params.set('search_type', 'enhanced');
        }
        
        const baseUrl = window.location.origin + window.location.pathname.replace('/index', '/export');
        const exportUrl = baseUrl + '?' + params.toString();
        
        const btn = event?.target?.closest('button');
        if (!btn) return;
        
        const originalText = btn.innerHTML;
        
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Preparing Export...';
        btn.disabled = true;

        const link = document.createElement('a');
        link.href = exportUrl;
        link.download = '';
        link.style.display = 'none';
        document.body.appendChild(link);
        
        setTimeout(() => {
            try {
                link.click();
                document.body.removeChild(link);
                
                btn.innerHTML = originalText;
                btn.disabled = false;

                if (window.EnhancedMonitorSearchManager) {
                    window.EnhancedMonitorSearchManager.showAlert('Report monitoring berhasil didownload!', 'success');
                }
            } catch (error) {
                console.error('Export error:', error);
                btn.innerHTML = originalText;
                btn.disabled = false;
                
                if (window.EnhancedMonitorSearchManager) {
                    window.EnhancedMonitorSearchManager.showAlert('Terjadi kesalahan saat export', 'danger');
                }
            }
        }, 1500);
        
    } catch (error) {
        console.error('Export function error:', error);
    }
}

function clearMonitorSearch() {
    if (window.EnhancedMonitorSearchManager) {
        window.EnhancedMonitorSearchManager.clearSearch();
    } else {
        const searchInput = document.getElementById('search');
        if (searchInput) {
            searchInput.value = '';
            const form = document.getElementById('filterForm');
            if (form) form.submit();
        }
    }
}

// Document Ready Handler - Simplified
document.addEventListener('DOMContentLoaded', function() {
    try {
        // Initialize managers
        EnhancedMonitorSearchManager.init();
        ProgressAnimationManager.init();
        
        // Setup buttons
        const refreshButton = document.getElementById('refreshData');
        if (refreshButton) {
            refreshButton.addEventListener('click', function() {
                // Clear search first
                if (window.EnhancedMonitorSearchManager) {
                    window.EnhancedMonitorSearchManager.forceRefresh();
                }
                
                // Then refresh animations
                if (window.ProgressAnimationManager) {
                    window.ProgressAnimationManager.refresh();
                }
                
                // Show success message
                if (window.EnhancedMonitorSearchManager) {
                    window.EnhancedMonitorSearchManager.showAlert('Tabel berhasil di-refresh!', 'success');
                }
            });
        }
        
        const syncButton = document.getElementById('syncData');
        if (syncButton) {
            syncButton.addEventListener('click', function() {
                console.log('Sync data clicked');
            });
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                const searchInput = document.getElementById('search');
                if (searchInput) {
                    searchInput.focus();
                    searchInput.select();
                }
            }
            
            if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
                e.preventDefault();
                const refreshBtn = document.getElementById('refreshData');
                if (refreshBtn) refreshBtn.click();
            }
            
            if (e.key === 'Escape') {
                const searchInput = document.getElementById('search');
                if (searchInput && document.activeElement === searchInput) {
                    clearMonitorSearch();
                }
            }
        });
        
        console.log('Monitor system initialized successfully');
        
    } catch (error) {
        console.error('Initialization error:', error);
    }
});

function submitFilter() {
    const form = document.getElementById('filterForm');
    if (form) {
        // Reset to page 1 when filter changes
        const pageInput = form.querySelector('input[name="page"]');
        if (pageInput) {
            pageInput.value = 1;
        } else {
            const hiddenPageInput = document.createElement('input');
            hiddenPageInput.type = 'hidden';
            hiddenPageInput.name = 'page';
            hiddenPageInput.value = 1;
            form.appendChild(hiddenPageInput);
        }
        
        form.submit();
    }
}

function clearAllFilters() {
    // Reset semua filter termasuk yang baru
    document.getElementById('tampilkan').value = '50';
    document.getElementById('standar').value = '';
    document.getElementById('search').value = '';
    
    // Submit form untuk apply reset
    submitFilter();
}

function formatDateIndonesia(dateString) {
    if (!dateString) return '-';
    
    const days = {
        'Sunday': 'Minggu',
        'Monday': 'Senin', 
        'Tuesday': 'Selasa',
        'Wednesday': 'Rabu',
        'Thursday': 'Kamis',
        'Friday': 'Jumat',
        'Saturday': 'Sabtu'
    };
    
    const months = {
        1: 'Januari', 2: 'Februari', 3: 'Maret', 4: 'April',
        5: 'Mei', 6: 'Juni', 7: 'Juli', 8: 'Agustus', 
        9: 'September', 10: 'Oktober', 11: 'November', 12: 'Desember'
    };
    
    const date = new Date(dateString);
    const dayName = days[date.toLocaleDateString('en-US', { weekday: 'long' })] || date.toLocaleDateString('en-US', { weekday: 'long' });
    const day = date.getDate().toString().padStart(2, '0');
    const monthName = months[date.getMonth() + 1] || date.toLocaleDateString('en-US', { month: 'long' });
    const year = date.getFullYear();
    
    return `${dayName}, ${day} ${monthName} ${year}`;
}

// Global exports
window.EnhancedMonitorSearchManager = EnhancedMonitorSearchManager;
window.ProgressAnimationManager = ProgressAnimationManager;
window.clearMonitorSearch = function() {
    if (window.EnhancedMonitorSearchManager) {
        window.EnhancedMonitorSearchManager.clearSearch();
    } else {
        const searchInput = document.getElementById('search');
        if (searchInput) {
            searchInput.value = '';
            const form = document.getElementById('filterForm');
            if (form) form.submit();
        }
    }
};
window.exportReport = exportReport;

// Error handling
window.addEventListener('error', function(e) {
    console.warn('Monitor page error handled:', e.message);
});

console.log('Enhanced Monitor Search system loaded successfully');
</script>
@endpush
