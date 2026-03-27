@extends('layouts.dashboard')

@section('title', 'Detail Dokumen - SIMAKTI')

@push('styles')
    <link href="{{ asset('css/monitor-standar/show.css') }}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
<div class="container-fluid p-0">
    <!-- Header Section -->
    <div class="header-section">
        <h1 class="header-title">Detail Dokumen</h1>
    </div>

    <!-- Button Section -->
    <div class="button-section">
        <a href="{{ route('admin.monitor-standar.index') }}" class="btn-back">
            <i class="fas fa-arrow-left"></i>
            Kembali
        </a>
    </div>

    <!-- Detail Container -->
    <div class="detail-container">
        <!-- Document Information Card -->
        <div class="card detail-card">
            <div class="card-header">
                <h5>
                    <i></i>
                    Informasi Dokumen
                </h5>
            </div>
            <div class="card-body">
                <div class="document-info-grid">
                    <!-- Nama Dokumen -->
                    <div class="info-row">
                        <div class="info-label">Nama Dokumen</div>
                        <div class="info-value">{{ $dokumen->nama_dokumen ?? 'Tidak ada nama dokumen' }}</div>
                    </div>

                    <!-- Standar Terkait -->
                    <div class="info-row">
                        <div class="info-label">Standar Terkait</div>
                        <div class="info-value">
                            @if(isset($dokumen->standarAkreditasi) && $dokumen->standarAkreditasi->count() > 0)
                                @foreach($dokumen->standarAkreditasi as $standar)
                                    @php
                                        // Menentukan class badge berdasarkan ID atau nama standar
                                        $badgeClass = 'badge-standar-' . ($standar->id ?? 1);
                                    @endphp
                                    <span class="badge {{ $badgeClass }} me-1">
                                        {{ $standar->nama_standar ?? 'Standar ' . $standar->id }}
                                    </span>
                                @endforeach
                            @elseif(isset($dokumen->multi_standar) && is_array($dokumen->multi_standar))
                                @foreach($dokumen->multi_standar as $index => $standar)
                                    @php
                                        $badgeClass = 'badge-standar-' . ($index + 1);
                                    @endphp
                                    <span class="badge {{ $badgeClass }} me-1">{{ $standar }}</span>
                                @endforeach
                            @else
                                <span class="badge badge-standar-1 me-1">Standar 1</span>
                                <span class="badge badge-standar-2 me-1">Standar 2</span>
                            @endif
                        </div>
                    </div>

                    <!-- Deskripsi -->
                    <div class="info-row">
                        <div class="info-label">Deskripsi</div>
                        <div class="info-value">
                            {{ $dokumen->deskripsi ?? 'Tidak ada deskripsi' }}
                        </div>
                    </div>

                    <!-- Tanggal Upload -->
                    <div class="info-row">
                        <div class="info-label">Tanggal Upload</div>
                        <div class="info-value">
                            <div class="upload-date-detail">
                                @if(isset($dokumen->formatted_upload_date))
                                    <span class="date-formatted">{{ $dokumen->formatted_upload_date }}</span>
                                @else
                                    <span class="text-muted">Belum diupload</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Dokumen Actions -->
                    <div class="info-row">
                        <div class="info-label">Dokumen</div>
                        <div class="info-value">
                            <div class="document-actions">
                                @php
                                    // Check for file existence in multiple possible fields
                                    $hasFile = false;
                                    $fileId = $dokumen->id;
                                    
                                    if (isset($dokumen->file_path) && !empty($dokumen->file_path)) {
                                        $hasFile = true;
                                    } elseif (isset($dokumen->filename) && !empty($dokumen->filename)) {
                                        $hasFile = true;
                                    } elseif (isset($dokumen->document_path) && !empty($dokumen->document_path)) {
                                        $hasFile = true;
                                    } elseif (isset($dokumen->attachment) && !empty($dokumen->attachment)) {
                                        $hasFile = true;
                                    }
                                @endphp

                                @if($hasFile)
                                    <button type="button" class="btn btn-primary btn-sm me-2" onclick="previewDocument({{ $fileId }})">
                                        <i></i>
                                        Buka
                                    </button>
                                    <button type="button" class="btn btn-success btn-sm" onclick="downloadDocument({{ $fileId }})">
                                        <i></i>
                                        Unduh
                                    </button>
                                @else
                                    <span class="text-muted">File belum tersedia</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if(isset($dokumen->catatan_reviewer) && !empty($dokumen->catatan_reviewer))
                    <!-- Catatan -->
                    <div class="info-row full-width">
                        <div class="info-label">Catatan</div>
                        <div class="info-value">
                            <div class="alert alert-warning">
                                <i class="fas fa-comment-alt me-2"></i>
                                {{ $dokumen->catatan_reviewer }}
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Related Documents (if exists) -->
        @if(isset($relatedDocuments) && $relatedDocuments && $relatedDocuments->count() > 0)
        <div class="card related-docs-card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i></i>
                    Dokumen Terkait
                </h6>
            </div>
            <div class="card-body p-0">
                @foreach($relatedDocuments as $related)
                    <div class="related-doc-item">
                        <div class="related-doc-info">
                            <h6>{{ $related->nama_dokumen ?? 'Dokumen Tanpa Nama' }}</h6>
                            <p class="related-doc-code">{{ $related->kode_dokumen ?? 'Tanpa Kode' }}</p>
                        </div>
                        <div class="related-doc-action">
                            <!-- Button Buka yang mengarah ke halaman detail dokumen -->
                            <a href="{{ route('admin.monitor-standar.show', $related->id) }}" 
                            class="btn-related-doc">
                                Buka
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>

<!-- Modal untuk Format File yang Tidak Bisa Preview -->
<div class="modal fade" id="formatModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content" style="border: none; border-radius: 12px; box-shadow: 0 8px 32px rgba(0,0,0,0.15);">
            <div class="modal-body text-center" style="padding: 2rem 1.5rem;">
                <div class="format-icon" style="width: 64px; height: 64px; background: linear-gradient(135deg, #4dd0e1, #26c6da); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; animation: pulse 2s infinite;">
                    <i class="fas fa-info" style="font-size: 24px; color: white;"></i>
                </div>
                <h5 class="format-title" id="formatTitle" style="font-size: 1.25rem; font-weight: 600; color: #26c6da; margin-bottom: 1rem;">
                    Format DOCX
                </h5>
                <p class="format-message" id="formatMessage" style="color: #6c757d; font-size: 14px; line-height: 1.5; margin-bottom: 1.5rem;">
                    Dokumen dengan format DOCX tidak dapat menampilkan preview.<br>
                    Silakan unduh untuk melihat dokumennya.
                </p>
                <button type="button" class="btn" data-bs-dismiss="modal" 
                        style="background-color: #28a745; border: none; padding: 10px 30px; border-radius: 6px; color: white; font-weight: 500; min-width: 80px;">
                    OK
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Document ready handler
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips if needed
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
    
    console.log('Detail dokumen page loaded');
});

function previewDocument(documentId) {
    try {
        // Show loading state
        const previewBtn = event.target.closest('button');
        const originalText = previewBtn.innerHTML;
        previewBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Membuka...';
        previewBtn.disabled = true;

        const documentInfo = getDocumentInfo(documentId); 
        
        previewBtn.innerHTML = originalText;
        previewBtn.disabled = false;

        if (documentInfo && documentInfo.extension) {
            const extension = documentInfo.extension.toLowerCase();
            
            if (['docx', 'pptx', 'xlsx', 'doc', 'ppt', 'xls'].includes(extension)) {
                showFormatModal(extension.toUpperCase(), documentInfo.filename || 'dokumen');
                return;
            }
        }

        let previewUrl;
        
        const possibleRoutes = [
            @if(Route::has('admin.monitor-standar.preview'))
                '{{ route("admin.monitor-standar.preview", ":id") }}'.replace(':id', documentId),
            @endif
            @if(Route::has('shared.document.preview'))
                '{{ route("shared.document.preview", ":id") }}'.replace(':id', documentId),
            @endif
            @if(Route::has('dokumen.preview'))
                '{{ route("dokumen.preview", ":id") }}'.replace(':id', documentId),
            @endif
            '/admin/monitor-standar/preview/' + documentId,
            '/shared/dokumen/' + documentId + '/preview',
            '/dokumen/' + documentId + '/preview'
        ];

        const validRoutes = possibleRoutes.filter(route => route && !route.includes('undefined'));
        previewUrl = validRoutes[0] || '/admin/monitor-standar/preview/' + documentId;

        // Open in new tab
        const newWindow = window.open(previewUrl, '_blank');
        
        if (!newWindow || newWindow.closed || typeof newWindow.closed == 'undefined') {
            showAlert('Popup diblokir. Silakan izinkan popup untuk melihat dokumen.', 'warning');
        }

    } catch (error) {
        console.error('Preview error:', error);
        showAlert('Terjadi kesalahan saat membuka dokumen', 'danger');
        
        const previewBtn = event.target.closest('button');
        previewBtn.innerHTML = '<i class="fas fa-eye me-1"></i>Buka';
        previewBtn.disabled = false;
    }
}

// Function untuk mendapatkan info dokumen
function getDocumentInfo(documentId) {
    // Metode 1: Dari data yang sudah ada di halaman
    const documentData = @json($dokumen ?? null);
    
    if (documentData) {
        let filename = '';
        let extension = '';
        
        // Cari filename dari berbagai kemungkinan field
        if (documentData.file_path) {
            filename = documentData.file_path.split('/').pop();
        } else if (documentData.filename) {
            filename = documentData.filename;
        } else if (documentData.document_path) {
            filename = documentData.document_path.split('/').pop();
        } else if (documentData.attachment) {
            filename = documentData.attachment;
        }
        
        if (filename) {
            extension = filename.split('.').pop();
        }
        
        return {
            filename: filename,
            extension: extension
        };
    }
    
    return null;
}

// Function untuk menampilkan modal format
function showFormatModal(format, filename = '') {
    const modal = new bootstrap.Modal(document.getElementById('formatModal'));
    const title = document.getElementById('formatTitle');
    const message = document.getElementById('formatMessage');
    
    title.textContent = `Format ${format}`;
    
    let formatName = format;
    if (format === 'DOCX' || format === 'DOC') formatName = 'Word';
    else if (format === 'PPTX' || format === 'PPT') formatName = 'PowerPoint';
    else if (format === 'XLSX' || format === 'XLS') formatName = 'Excel';
    
    message.innerHTML = `Dokumen dengan format ${format} tidak dapat menampilkan preview.<br>Silakan unduh untuk melihat dokumennya.`;
    
    modal.show();
}

// Download document function
function downloadDocument(documentId) {
    try {
        // Show loading state
        const downloadBtn = event.target.closest('button');
        const originalText = downloadBtn.innerHTML;
        downloadBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Mengunduh...';
        downloadBtn.disabled = true;

        // Create download URL - using correct routes from web.php
        let downloadUrl;
        
        // Try different possible route patterns based on your web.php
        const possibleRoutes = [
            @if(Route::has('admin.monitor-standar.download'))
                '{{ route("admin.monitor-standar.download", ":id") }}'.replace(':id', documentId),
            @endif
            @if(Route::has('shared.document.download'))
                '{{ route("shared.document.download", ":id") }}'.replace(':id', documentId),
            @endif
            @if(Route::has('dokumen.download'))
                '{{ route("dokumen.download", ":id") }}'.replace(':id', documentId),
            @endif
            '/admin/monitor-standar/download/' + documentId,
            '/shared/dokumen/' + documentId + '/download',
            '/dokumen/' + documentId + '/download'
        ];

        // Filter out any undefined routes and use the first available
        const validRoutes = possibleRoutes.filter(route => route && !route.includes('undefined'));
        downloadUrl = validRoutes[0] || '/admin/monitor-standar/download/' + documentId;

        // Create temporary link element for download
        const link = document.createElement('a');
        link.href = downloadUrl;
        link.download = '';
        link.style.display = 'none';
        document.body.appendChild(link);
        
        // Trigger download
        link.click();
        
        // Clean up
        document.body.removeChild(link);
        
        // Reset button state
        setTimeout(() => {
            downloadBtn.innerHTML = originalText;
            downloadBtn.disabled = false;
        }, 2000);

        // Show success message
        showAlert('Download dimulai...', 'success');

    } catch (error) {
        console.error('Download error:', error);
        showAlert('Terjadi kesalahan saat mengunduh dokumen', 'danger');
        
        // Reset button state
        const downloadBtn = event.target.closest('button');
        downloadBtn.innerHTML = '<i class="fas fa-download me-1"></i>Unduh';
        downloadBtn.disabled = false;
    }
}

// Show alert function
function showAlert(message, type = 'info') {
    const alertClass = type === 'success' ? 'alert-success' : 
                      type === 'danger' ? 'alert-danger' : 
                      type === 'warning' ? 'alert-warning' : 'alert-info';
                      
    const iconClass = type === 'success' ? 'fas fa-check-circle' :
                     type === 'danger' ? 'fas fa-exclamation-triangle' :
                     type === 'warning' ? 'fas fa-exclamation-circle' : 'fas fa-info-circle';
                      
    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
             style="top: 20px; right: 20px; z-index: 9999; max-width: 350px;" role="alert">
            <i class="${iconClass} me-2"></i>${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `;
    
    // Remove existing alerts
    document.querySelectorAll('.alert.position-fixed').forEach(alert => {
        alert.remove();
    });
    
    // Add new alert
    document.body.insertAdjacentHTML('beforeend', alertHtml);
    
    // Auto remove after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert.position-fixed');
        alerts.forEach(alert => {
            if (alert.style.opacity !== '0') {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }
        });
    }, 5000);
}
</script>
@endpush