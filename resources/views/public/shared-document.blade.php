<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $document->nama_dokumen }} - SIMAKTI Public Share</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link href="{{ asset('css/public-share.css') }}" rel="stylesheet">
</head>
<body>
    <div class="document-container">
        <!-- Main Card -->
        <div class="main-card">
            <!-- Informasi Dokumen -->
            <div class="info-section">
                <h2 class="info-title">Informasi Dokumen</h2>

                <div class="info-grid">
                    <!-- Nama Dokumen -->
                    <div class="info-item">
                        <div class="info-label">Nama Dokumen</div>
                        <div class="info-value">{{ $document->nama_dokumen }}</div>
                    </div>

                    <!-- Standar Terkait -->
                    <div class="info-item">
                        <div class="info-label">Standar Terkait</div>
                        <div class="standar-badges">
                            @if($document->standarAkreditasi && $document->standarAkreditasi->count() > 0)
                                @foreach($document->standarAkreditasi as $standar)
                                    @php
                                        $kategoriNum = preg_replace('/[^0-9]/', '', $standar->kategori);
                                    @endphp
                                    <span class="standar-badge standar-{{ $kategoriNum }}">
                                        Standar {{ $kategoriNum }}
                                    </span>
                                @endforeach
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </div>
                    </div>

                    <!-- Deskripsi -->
                    @if($document->deskripsi)
                    <div class="info-item info-full-width">
                        <div class="info-label">Deskripsi</div>
                        <div class="info-value">{{ $document->deskripsi }}</div>
                    </div>
                    @endif

                    <!-- Dokumen Actions -->
                    <div class="info-item info-full-width">
                        <div class="info-label">Dokumen</div>
                        <div class="dokumen-actions">
                            @if($document->hasFile())
                                @php
                                    $extension = strtolower(pathinfo($document->file_name, PATHINFO_EXTENSION));
                                @endphp

                                @if($extension === 'pdf')
                                <a href="{{ route('public.share.preview', $share->short_token) }}"
                                   class="btn-dokumen btn-buka"
                                   target="_blank">
                                    <i></i>
                                    Buka
                                </a>
                                @endif

                                <a href="{{ route('public.share.download', $share->short_token) }}"
                                   class="btn-dokumen btn-unduh">
                                    <i></i>
                                    Unduh
                                </a>
                            @else
                                <span class="text-muted">Tidak ada file</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Divider -->
            <div class="section-divider"></div>

            <!-- Dokumen Tambahan -->
            @if($document->additionalDocuments && $document->additionalDocuments->count() > 0)
            <div class="files-section">
                <div class="section-title">
                    <i></i>
                    Dokumen Tambahan ({{ $document->additionalDocuments->count() }})
                </div>

                @foreach($document->additionalDocuments as $file)
                    @if($file->fileExists())
                    <div class="file-item">
                        @php
                            $fileExt = strtolower(pathinfo($file->nama_file, PATHINFO_EXTENSION));
                            $fileIconClass = 'fa-file-pdf';
                            $fileIconType = 'pdf';

                            if(in_array($fileExt, ['doc', 'docx'])) {
                                $fileIconClass = 'fa-file-word';
                                $fileIconType = 'doc';
                            } elseif(in_array($fileExt, ['xls', 'xlsx'])) {
                                $fileIconClass = 'fa-file-excel';
                                $fileIconType = 'xls';
                            }
                        @endphp

                        <div class="file-info">
                            <div class="file-name">{{ $file->nama_file }}</div>
                            @if($file->deskripsi)
                            <div class="file-meta">{{ $file->deskripsi }}</div>
                            @endif
                        </div>

                        <div class="file-actions">
                            @if($fileExt === 'pdf')
                            <a href="{{ route('public.share.preview.file', [$share->short_token, $file->id]) }}"
                               class="btn-action btn-preview"
                               target="_blank">
                                <i></i>
                                Preview
                            </a>
                            @endif
                            <a href="{{ route('public.share.download.file', [$share->short_token, $file->id]) }}"
                               class="btn-action btn-download">
                                <i></i>
                                Download
                            </a>
                        </div>
                    </div>
                    @endif
                @endforeach
            </div>
            @endif
        </div>

        <!-- Footer -->
        <div class="footer-info">
            <p class="mb-1">
                <i class="fas fa-lock me-1"></i>
                Dokumen dibagikan melalui sistem yang aman
            </p>
            <p class="mb-0">
                <span class="branding">SIMAKTI</span> - Sistem Manajemen Dokumen Akreditasi
            </p>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>