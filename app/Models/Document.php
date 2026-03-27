<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser as PdfParser;
use Carbon\Carbon;


class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_template_id',
        'document_type',
        'upload_type',
        'nama_dokumen',
        'name',
        'deskripsi',
        'file_name',
        'file_path',
        'extracted_content',
        'searchable_content',
        'content_extraction_status',
        'content_extracted_at',
        'search_keywords',
        'search_priority_score',
        'search_count',
        'file_size',
        'file_type',
        'tahun',
        'uploaded_at',
        'uploaded_by',
        'is_verified',
        'verified_at',
        'verified_by',
        'notes',
        'download_count',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'uploaded_at' => 'datetime',
        'content_extracted_at' => 'datetime',
        'document_type' => 'string',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'download_count' => 'integer',
        'search_count' => 'integer',
        'search_priority_score' => 'decimal:3',
    ];

    public function documentTemplate()
    {
        return $this->belongsTo(\App\Models\DocumentTemplate::class, 'document_template_id');
    }

    public function uploader()
    {
        return $this->belongsTo(\App\Models\User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'verified_by');
    }

    public function standarAkreditasi()
    {
        return $this->belongsToMany(\App\Models\StandarAkreditasi::class, 'document_standar_direct', 'document_id', 'standar_akreditasi_id');
    }

    public function additionalDocuments(): HasMany
    {
        return $this->hasMany(\App\Models\AdditionalDocument::class, 'main_document_id');
    }

    public function scopeSearchWithAdditional($query, $keyword)
    {
        if (empty($keyword)) {
            return $query;
        }

        return $query->where(function ($q) use ($keyword) {
            // Search di dokumen utama
            $q->where('name', 'LIKE', "%{$keyword}%")
            ->orWhere('file_name', 'LIKE', "%{$keyword}%")
            ->orWhere('notes', 'LIKE', "%{$keyword}%")
            ->orWhere('searchable_content', 'LIKE', "%{$keyword}%");

            // TAMBAHAN: Search di additional documents
            $q->orWhereHas('additionalDocuments', function($q2) use ($keyword) {
                $q2->where('nama_file', 'LIKE', "%{$keyword}%")
                ->orWhere('deskripsi', 'LIKE', "%{$keyword}%");
            });
        });
    }

    public function hasAdditionalDocumentMatch($query): bool
    {
        if (!$this->additionalDocuments || $this->additionalDocuments->count() === 0) {
            return false;
        }

        $searchTerms = array_filter(array_map('trim', explode(' ', strtolower($query))));

        foreach ($this->additionalDocuments as $additionalDoc) {
            $searchableText = strtolower(($additionalDoc->nama_file ?? '') . ' ' . ($additionalDoc->deskripsi ?? ''));

            foreach ($searchTerms as $term) {
                if (stripos($searchableText, $term) !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    public function getMatchingAdditionalDocuments($query)
    {
        if (!$this->additionalDocuments || $this->additionalDocuments->count() === 0) {
            return collect();
        }

        $searchTerms = array_filter(array_map('trim', explode(' ', strtolower($query))));
        $matches = collect();

        foreach ($this->additionalDocuments as $additionalDoc) {
            $matchedTerms = [];
            $searchableText = strtolower(($additionalDoc->nama_file ?? '') . ' ' . ($additionalDoc->deskripsi ?? ''));

            foreach ($searchTerms as $term) {
                if (stripos($searchableText, $term) !== false) {
                    $matchedTerms[] = $term;
                }
            }

            if (!empty($matchedTerms)) {
                $matches->push([
                    'id' => $additionalDoc->id,
                    'nama_file' => $additionalDoc->nama_file,
                    'deskripsi' => $additionalDoc->deskripsi,
                    'path_file' => $additionalDoc->path_file,
                    'ukuran_file' => $additionalDoc->ukuran_file,
                    'file_exists' => $additionalDoc->fileExists(),
                    'matched_terms' => array_unique($matchedTerms),
                    'created_at' => $additionalDoc->created_at,
                    'uploader_name' => $additionalDoc->uploader?->name ?? 'System'
                ]);
            }
        }

        return $matches->sortByDesc('created_at');
    }

    public function getEnhancedSearchSnippetWithAdditional(string $keyword, int $maxLength = 200): array
    {
        // Cari di dokumen utama dulu
        $mainSnippet = $this->getEnhancedSearchSnippet($keyword, $maxLength);

        // Jika tidak ada match di dokumen utama, cari di additional documents
        if (!$mainSnippet || (is_array($mainSnippet) && !($mainSnippet['has_match'] ?? false))) {
            $additionalMatches = $this->getMatchingAdditionalDocuments($keyword);

            if ($additionalMatches->count() > 0) {
                $firstMatch = $additionalMatches->first();
                $searchableText = ($firstMatch['nama_file'] ?? '') . ' ' . ($firstMatch['deskripsi'] ?? '');

                $keywordPos = stripos($searchableText, $keyword);
                if ($keywordPos !== false) {
                    $start = max(0, $keywordPos - 50);
                    $snippet = substr($searchableText, $start, $maxLength);

                    // Highlight keyword
                    $snippet = preg_replace(
                        '/(' . preg_quote($keyword, '/') . ')/i',
                        '<mark class="search-highlight">$1</mark>',
                        $snippet
                    );

                    return [
                        'text' => ($start > 0 ? '...' : '') . $snippet . (strlen($searchableText) > ($start + $maxLength) ? '...' : ''),
                        'source' => 'Dokumen Tambahan: ' . ($firstMatch['nama_file'] ?? 'Unknown'),
                        'has_match' => true,
                        'match_type' => 'additional_document',
                        'additional_doc_id' => $firstMatch['id']
                    ];
                }
            }
        }

        // Return main snippet jika ada
        if (is_array($mainSnippet)) {
            $mainSnippet['match_type'] = 'main_document';
            return $mainSnippet;
        }

        // Fallback
        return [
            'text' => substr($this->display_name ?? 'Dokumen', 0, $maxLength),
            'source' => 'Nama Dokumen',
            'has_match' => false,
            'match_type' => 'fallback'
        ];
    }

    public function calculateRelevanceScoreWithAdditional($keyword): float
    {
        $score = $this->calculateRelevanceScore($keyword);

        // Bonus score jika ada match di additional documents
        if ($this->hasAdditionalDocumentMatch($keyword)) {
            $additionalMatches = $this->getMatchingAdditionalDocuments($keyword);

            // Add points based on number of matching additional docs
            $score += min(3.0, $additionalMatches->count() * 0.5);

            // Bonus for exact matches in additional doc names
            foreach ($additionalMatches as $match) {
                if (stripos($match['nama_file'] ?? '', $keyword) === 0) {
                    $score += 1.0;
                    break;
                }
            }
        }

        return $score;
    }

    public function getSearchInfoForDisplay($keyword): array
    {
        $info = [
            'main_document' => [
                'id' => $this->id,
                'name' => $this->display_name,
                'has_match' => false,
                'match_fields' => []
            ],
            'additional_documents' => [
                'count' => $this->additionalDocuments ? $this->additionalDocuments->count() : 0,
                'matches' => [],
                'has_matches' => false
            ],
            'total_relevance_score' => 0,
            'primary_match_source' => 'none'
        ];

        // Check main document matches
        $mainFields = ['name', 'file_name', 'notes', 'searchable_content'];
        foreach ($mainFields as $field) {
            if (stripos($this->$field ?? '', $keyword) !== false) {
                $info['main_document']['has_match'] = true;
                $info['main_document']['match_fields'][] = $field;
            }
        }

        // Check additional document matches
        if ($this->additionalDocuments && $this->additionalDocuments->count() > 0) {
            $additionalMatches = $this->getMatchingAdditionalDocuments($keyword);
            $info['additional_documents']['matches'] = $additionalMatches->toArray();
            $info['additional_documents']['has_matches'] = $additionalMatches->count() > 0;
        }

        // Determine primary match source
        if ($info['main_document']['has_match'] && $info['additional_documents']['has_matches']) {
            $info['primary_match_source'] = 'both';
        } elseif ($info['main_document']['has_match']) {
            $info['primary_match_source'] = 'main';
        } elseif ($info['additional_documents']['has_matches']) {
            $info['primary_match_source'] = 'additional';
        }

        // Calculate total relevance score
        $info['total_relevance_score'] = $this->calculateRelevanceScoreWithAdditional($keyword);

        return $info;
    }

    public function attachToStandar($standarIds)
    {
        if (!is_array($standarIds)) {
            $standarIds = [$standarIds];
        }

        $this->standarAkreditasi()->syncWithoutDetaching($standarIds);
    }

    public function syncWithStandar($standarIds)
    {
        if (!is_array($standarIds)) {
            $standarIds = [$standarIds];
        }

        $this->standarAkreditasi()->sync($standarIds);
    }

    public function scopeByStandar($query, $standarId)
    {
        return $query->where(function ($q) use ($standarId) {
            // Cek di relasi template
            $q->whereHas('documentTemplate.standarAkreditasi', function ($q2) use ($standarId) {
                $q2->where('standar_akreditasi.id', $standarId);
            })
            // ATAU cek di relasi langsung
            ->orWhereHas('standarAkreditasi', function ($q2) use ($standarId) {
                $q2->where('standar_akreditasi.id', $standarId);
            });
        });
    }

    protected static function boot()
    {
        parent::boot();

        // Ketika dokumen dihapus, hapus juga file dari storage
        static::deleted(function ($document) {
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }
        });

        // Set default values sebelum create
        static::creating(function ($document) {
            if (!$document->uploaded_at) {
                $document->uploaded_at = now();
            }

            if (!$document->tahun) {
                $document->tahun = date('Y');
            }

            if (!$document->download_count) {
                $document->download_count = 0;
            }

            // Set document_type default jika belum ada
            if (!$document->document_type) {
                $document->document_type = $document->document_template_id ? 'template' : 'additional';
            }

            // TAMBAHAN: Set default extraction status ke pending
            if (!$document->content_extraction_status) {
                $document->content_extraction_status = 'pending';
            }

            // TAMBAHAN: Set default search count
            if (!$document->search_count) {
                $document->search_count = 0;
            }

            // TAMBAHAN: Set default priority score
            if (!$document->search_priority_score) {
                $document->search_priority_score = 1.0;
            }
        });

        // TAMBAHAN: Auto-extract content setelah dokumen berhasil dibuat
        static::created(function ($document) {
            // Jalankan extraction secara asynchronous
            if ($document->file_path && $document->needsContentExtraction()) {
                Log::info('Auto-extracting content for new document', [
                    'document_id' => $document->id,
                    'file_path' => $document->file_path,
                    'file_name' => $document->file_name
                ]);

                try {
                    // Langsung extract (synchronous) - lebih reliable untuk file kecil
                    $extractionResult = $document->extractFileContent();

                    Log::info('Auto-extraction completed for new document', [
                        'document_id' => $document->id,
                        'extraction_success' => $extractionResult,
                        'extraction_status' => $document->fresh()->content_extraction_status,
                        'content_length' => strlen($document->fresh()->searchable_content ?? '')
                    ]);

                } catch (\Exception $e) {
                    Log::error('Auto-extraction failed for new document', [
                        'document_id' => $document->id,
                        'error' => $e->getMessage(),
                        'line' => $e->getLine(),
                        'file' => $e->getFile()
                    ]);

                    // Update status ke failed jika ada error
                    $document->update([
                        'content_extraction_status' => 'failed',
                        'extraction_error' => 'Auto-extraction failed: ' . $e->getMessage()
                    ]);
                }
            }
        });
    }

    public function hasFile(): bool
    {
        if ($this->upload_type === 'link') {
            return !empty($this->file_path);
        }

        // Untuk file upload biasa
        return !empty($this->file_path) && Storage::disk('public')->exists($this->file_path);
    }

    public function getFileUrlAttribute(): ?string
    {
        if ($this->hasFile()) {
            return route('shared.document.download', $this->id);
        }

        return null;
    }

    public function getFileExistsAttribute(): bool
    {
        return $this->hasFile();
    }

    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = (int) ($this->file_size ?? 0);

        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } elseif ($bytes > 1) {
            return $bytes . ' bytes';
        } elseif ($bytes == 1) {
            return $bytes . ' byte';
        } else {
            return '0 bytes';
        }
    }

    public function getOriginalFilenameAttribute(): string
    {
        return $this->file_name ?? $this->display_name ?? 'Unknown';
    }

    public function getDownloadCountAttribute(): int
    {
        return (int) ($this->attributes['download_count'] ?? 0);
    }

    public function incrementDownloadCount(): void
    {
        try {
            $this->increment('download_count');
        } catch (\Exception $e) {
            Log::warning('Failed to increment download count', [
                'document_id' => $this->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function getTemplateInfoAttribute(): ?array
    {
        if (!$this->documentTemplate) {
            return null;
        }

        return [
            'id' => $this->documentTemplate->id,
            'name' => $this->documentTemplate->name,
            'is_required' => $this->documentTemplate->is_required,
            'file_name' => $this->documentTemplate->file_name,
            'file_extension' => $this->documentTemplate->file_extension
        ];
    }

    public function getVerificationStatusAttribute(): array
    {
        return [
            'is_verified' => $this->is_verified,
            'verified_at' => $this->verified_at,
            'verifier_name' => $this->verifier ? $this->verifier->name : null,
            'badge_class' => $this->is_verified ? 'badge bg-success' : 'badge bg-warning',
            'text' => $this->is_verified ? 'Terverifikasi' : 'Belum Diverifikasi',
            'icon' => $this->is_verified ? 'fas fa-check-circle' : 'fas fa-clock'
        ];
    }

    public function getDocumentStatusAttribute(): array
    {
        if ($this->hasFile()) {
            return [
                'status' => 'has_file',
                'icon' => 'fas fa-check-circle',
                'text' => 'File Tersedia',
                'badge_class' => 'badge bg-success'
            ];
        } else {
            return [
                'status' => 'no_file',
                'icon' => 'fas fa-exclamation-triangle',
                'text' => 'Belum Ada File',
                'badge_class' => 'badge bg-warning text-dark'
            ];
        }
    }

    public function getCanPreviewAttribute(): bool
    {
        return $this->file_type === 'application/pdf' ||
               strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION)) === 'pdf';
    }

    public function getUploadedAtAttribute()
    {
        $value = $this->attributes['uploaded_at'] ?? null;

        // Jika null, return created_at
        if (!$value) {
            return $this->created_at;
        }

        // Jika sudah Carbon instance, return as is
        if ($value instanceof Carbon) {
            return $value;
        }

        // Jika string, parse ke Carbon
        if (is_string($value)) {
            try {
                return Carbon::parse($value);
            } catch (\Exception $e) {
                // Jika gagal parse, return created_at
                return $this->created_at;
            }
        }

        // Default fallback
        return $this->created_at;
    }

    /**
     * SET uploaded_at attribute - untuk memastikan format yang benar
     */
    public function setUploadedAtAttribute($value)
    {
        if (!$value) {
            $this->attributes['uploaded_at'] = null;
            return;
        }

        if (is_string($value)) {
            try {
                $this->attributes['uploaded_at'] = Carbon::parse($value);
            } catch (\Exception $e) {
                $this->attributes['uploaded_at'] = now();
            }
        } else {
            $this->attributes['uploaded_at'] = $value;
        }
    }

    // Scopes untuk dokumen template dan additional
    public function scopeTemplateDocuments($query)
    {
        return $query->where('document_type', 'template');
    }

    public function scopeAdditionalDocuments($query)
    {
        return $query->where('document_type', 'additional');
    }

    // Scope existing yang sudah ada
    public function scopeByYear($query, $year)
    {
        return $query->where('tahun', $year);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function scopeUnverified($query)
    {
        return $query->where('is_verified', false);
    }

    public function scopeFromTemplate($query, $templateId)
    {
        return $query->where('document_template_id', $templateId);
    }

    public function scopeValidFiles($query)
    {
        return $query->whereNotNull('file_path');
    }

    /**
     * Scope untuk pencarian dengan keyword
     */
    public function scopeSearch($query, $keyword)
    {
        if (empty($keyword)) {
            return $query;
        }

        return $query->where(function ($q) use ($keyword) {
            // Search di kolom name
            $q->where('name', 'LIKE', "%{$keyword}%")
            // Search di file name
            ->orWhere('file_name', 'LIKE', "%{$keyword}%")
            // Search di notes
            ->orWhere('notes', 'LIKE', "%{$keyword}%")
            // Search di extracted content
            ->orWhere('searchable_content', 'LIKE', "%{$keyword}%");
        });
    }

    /**
     * Scope untuk pencarian advanced
     */
    public function scopeAdvancedSearch($query, $keyword, $addSelectForPriority = false)
    {
        if (empty($keyword)) {
            return $query;
        }

        $query = $query->search($keyword);

        if ($addSelectForPriority) {
            // Add priority untuk sorting hasil search
            $query->selectRaw("
                documents.*,
                CASE
                    WHEN name LIKE ? THEN 1
                    WHEN file_name LIKE ? THEN 2
                    WHEN notes LIKE ? THEN 3
                    WHEN searchable_content LIKE ? THEN 4
                    ELSE 5
                END as search_priority
            ", [
                "%{$keyword}%",
                "%{$keyword}%",
                "%{$keyword}%",
                "%{$keyword}%"
            ]);
        }

        return $query;
    }

    // Helper methods untuk dokumen type
    public function isTemplateDocument()
    {
        return $this->document_type === 'template';
    }

    public function isAdditionalDocument()
    {
        return $this->document_type === 'additional';
    }

    public function hasTemplate()
    {
        return !is_null($this->document_template_id);
    }

    /**
     * Get display name
     */
    public function getDisplayNameAttribute(): string
    {
        // Prioritas: name > template name > file_name
        if (!empty($this->name)) {
            return $this->name;
        }

        if ($this->documentTemplate && $this->documentTemplate->name) {
            return $this->documentTemplate->name;
        }

        return $this->file_name ?? 'Dokumen Tidak Diketahui';
    }

    public function getTotalDocumentsCountAttribute(): int
    {
        $additionalCount = $this->additionalDocuments ? $this->additionalDocuments->count() : 0;
        return 1 + $additionalCount; // 1 for main document + additional docs
    }

    /**
     * TAMBAHAN BARU: Get documents summary for display
     */
    public function getDocumentsSummaryAttribute(): array
    {
        $summary = [
            'main_document' => [
                'name' => $this->display_name,
                'file_exists' => $this->hasFile(),
                'file_size' => $this->formatted_file_size,
                'uploaded_at' => $this->uploaded_at
            ],
            'additional_documents' => [
                'count' => $this->additionalDocuments ? $this->additionalDocuments->count() : 0,
                'total_size' => 0,
                'files' => []
            ],
            'totals' => [
                'documents_count' => $this->total_documents_count,
                'total_size' => $this->file_size ?? 0
            ]
        ];

        // Process additional documents
        if ($this->additionalDocuments && $this->additionalDocuments->count() > 0) {
            foreach ($this->additionalDocuments as $additionalDoc) {
                $fileSize = $additionalDoc->ukuran_file ?? 0;
                $summary['additional_documents']['total_size'] += $fileSize;
                $summary['totals']['total_size'] += $fileSize;

                $summary['additional_documents']['files'][] = [
                    'id' => $additionalDoc->id,
                    'name' => $additionalDoc->nama_file,
                    'description' => $additionalDoc->deskripsi,
                    'file_exists' => $additionalDoc->fileExists(),
                    'file_size' => $fileSize,
                    'created_at' => $additionalDoc->created_at
                ];
            }
        }

        return $summary;
    }

    public function getRelatedStandar()
    {
        $templateStandards = collect();
        $directStandards = collect();

        // Standar dari template
        if ($this->documentTemplate && $this->documentTemplate->standarAkreditasi) {
            $templateStandards = $this->documentTemplate->standarAkreditasi;
        }

        // Standar dari direct assignment
        if ($this->standarAkreditasi) {
            $directStandards = $this->standarAkreditasi;
        }

        // Gabungkan dan remove duplicates
        return $templateStandards->merge($directStandards)->unique('id');
    }

    /**
     * Alias untuk nama_dokumen agar kompatibel dengan view
     */
    public function getNamaDokumenAttribute(): string
    {
        return $this->display_name;
    }

    /**
     * Alias untuk deskripsi agar kompatibel dengan view
     */
    public function getDeskripsiAttribute(): ?string
    {
        return $this->notes;
    }

    public function getSearchSnippet($keyword, $maxLength = 200)
    {
        if (empty($keyword)) {
            // Jika tidak ada keyword, return preview dari content atau metadata
            $content = $this->searchable_content ?? $this->getFileMetadataForSearch();
            return substr($content, 0, $maxLength) . (strlen($content) > $maxLength ? '...' : '');
        }

        $content = $this->searchable_content ?? '';

        if (empty($content)) {
            // Fallback ke metadata jika tidak ada searchable content
            $content = $this->getFileMetadataForSearch();
            if (empty($content)) {
                return 'Konten belum diekstrak - klik tombol "Ekstrak" untuk memproses';
            }
        }

        $keywordPos = stripos($content, $keyword);

        if ($keywordPos === false) {
            // Keyword tidak ditemukan di content, tapi mungkin di metadata
            $metadata = $this->getFileMetadataForSearch();
            if (stripos($metadata, $keyword) !== false) {
                $keywordPos = stripos($metadata, $keyword);
                $content = $metadata;
            } else {
                return substr($content, 0, $maxLength) . '...';
            }
        }

        // Calculate start position untuk snippet
        $start = max(0, $keywordPos - 50);
        $snippet = substr($content, $start, $maxLength);

        // Highlight keyword
        $snippet = preg_replace(
            '/(' . preg_quote($keyword, '/') . ')/i',
            '<mark class="search-highlight">$1</mark>',
            $snippet
        );

        return ($start > 0 ? '...' : '') . $snippet . (strlen($content) > ($start + $maxLength) ? '...' : '');
    }

    /**
     * Check apakah content sudah di-extract
     */
    public function hasExtractedContent()
    {
        return $this->content_extraction_status === 'completed' && !empty($this->searchable_content);
    }

    /**
     * Extract content from PDF files
     */
    protected function extractPdfContent(string $filePath): string
    {
        try {
            // Method 1: Menggunakan smalot/pdfparser (sudah ada di composer)
            if (class_exists('\Smalot\PdfParser\Parser')) {
                $parser = new \Smalot\PdfParser\Parser();
                $pdf = $parser->parseFile($filePath);
                $text = $pdf->getText();
                if (!empty(trim($text))) {
                    return $text;
                }
            }

            // Method 2: Fallback ke system command pdftotext
            if (function_exists('exec')) {
                $output = [];
                $escapedPath = escapeshellarg($filePath);
                exec("pdftotext {$escapedPath} -", $output, $returnCode);

                if ($returnCode === 0 && !empty($output)) {
                    return implode("\n", $output);
                }
            }

            // Method 3: Basic file info sebagai fallback
            return $this->getFileMetadataForSearch();

        } catch (\Exception $e) {
            Log::warning('PDF extraction failed, using metadata', [
                'file' => $filePath,
                'error' => $e->getMessage()
            ]);
            return $this->getFileMetadataForSearch();
        }
    }

    /**
     * Extract content from Word documents
     */
    protected function extractWordContent(string $filePath): string
    {
        try {
            // For .docx files (ZIP-based), try simple extraction
            if (pathinfo($filePath, PATHINFO_EXTENSION) === 'docx') {
                return $this->extractDocxContentSimple($filePath);
            }

            // For .doc files, fallback to metadata
            return $this->getFileMetadataForSearch();

        } catch (\Exception $e) {
            Log::warning('Word extraction failed, using metadata', [
                'file' => $filePath,
                'error' => $e->getMessage()
            ]);
            return $this->getFileMetadataForSearch();
        }
    }

    /**
     * Simple DOCX content extraction
     */
    protected function extractDocxContentSimple(string $filePath): string
    {
        try {
            $zip = new \ZipArchive();
            if ($zip->open($filePath) === true) {
                $content = $zip->getFromName('word/document.xml');
                $zip->close();

                if ($content !== false) {
                    // Remove XML tags and decode entities
                    $content = strip_tags($content);
                    $content = html_entity_decode($content, ENT_QUOTES, 'UTF-8');
                    // Clean up extra whitespace
                    $content = preg_replace('/\s+/', ' ', $content);
                    return trim($content);
                }
            }
            return $this->getFileMetadataForSearch();
        } catch (\Exception $e) {
            return $this->getFileMetadataForSearch();
        }
    }

    /**
     * Extract content from Excel files (basic)
     */
    protected function extractExcelContent(string $filePath): string
    {
        try {
            // For now, just return metadata for Excel files
            // Could be enhanced later with proper library
            return $this->getFileMetadataForSearch() . ' [Excel file content extraction not yet implemented]';

        } catch (\Exception $e) {
            Log::warning('Excel extraction failed, using metadata', [
                'file' => $filePath,
                'error' => $e->getMessage()
            ]);
            return $this->getFileMetadataForSearch();
        }
    }

    /**
     * Prepare content untuk search optimization
     */
    protected function prepareSearchableContent(string $content): string
    {
        // Clean whitespace
        $content = preg_replace('/\s+/', ' ', $content);

        // Remove special characters but keep important ones
        $content = preg_replace('/[^\p{L}\p{N}\s\-_\.\,\;\:\!\?]/u', ' ', $content);

        // Convert to lowercase for case-insensitive search
        $content = strtolower($content);

        // Trim and limit length
        $content = trim($content);
        $maxLength = 50000; // 50KB limit untuk database
        if (strlen($content) > $maxLength) {
            $content = substr($content, 0, $maxLength) . '... [truncated]';
        }

        // Include metadata untuk search
        $metadataString = $this->getFileMetadataForSearch();

        return $metadataString . ' ' . $content;
    }

    /**
     * Extract keywords from content untuk \\\\xing
     */
    protected function extractSearchKeywords(string $content): array
    {
        // Split into words
        $words = preg_split('/\s+/', strtolower($content));

        // Filter keywords
        $keywords = array_filter($words, function($word) {
            return strlen($word) >= 3 &&
                strlen($word) <= 50 &&
                !$this->isStopWord($word) &&
                preg_match('/^\p{L}/u', $word); // Must start with letter
        });

        // Count frequency
        $wordCounts = array_count_values($keywords);

        // Sort by frequency and take top keywords
        arsort($wordCounts);
        $topKeywords = array_slice(array_keys($wordCounts), 0, 100);

        // Add document metadata as important keywords
        $metadataKeywords = $this->getMetadataKeywords();

        return array_unique(array_merge($metadataKeywords, $topKeywords));
    }

    /**
     * Get metadata keywords
     */
    protected function getMetadataKeywords(): array
    {
        $keywords = [];

        // From document name
        if ($this->name) {
            $nameWords = preg_split('/\s+/', strtolower($this->name));
            $keywords = array_merge($keywords, array_filter($nameWords, fn($w) => strlen($w) >= 3));
        }

        // From file name
        if ($this->file_name) {
            $fileWords = preg_split('/[\s\-_\.]+/', strtolower(pathinfo($this->file_name, PATHINFO_FILENAME)));
            $keywords = array_merge($keywords, array_filter($fileWords, fn($w) => strlen($w) >= 3));
        }

        // From notes
        if ($this->notes) {
            $noteWords = preg_split('/\s+/', strtolower($this->notes));
            $keywords = array_merge($keywords, array_filter($noteWords, fn($w) => strlen($w) >= 3));
        }

        // Add document type and year
        if ($this->tahun) {
            $keywords[] = (string) $this->tahun;
        }
        $keywords[] = $this->document_type ?? 'dokumen';

        return array_unique(array_filter($keywords));
    }

    /**
     * Calculate priority score untuk ranking
     */
    public function calculatePriorityScore(): float
    {
        $score = 1.0;

        // Boost berdasarkan document type
        if ($this->document_type === 'template') {
            $score += 0.5;
        }

        // Boost jika verified
        if ($this->is_verified) {
            $score += 0.3;
        }

        // Boost berdasarkan recency
        if ($this->uploaded_at) {
            $daysSinceUpload = now()->diffInDays($this->uploaded_at);
            $recencyBoost = max(0, 1 - ($daysSinceUpload / 365));
            $score += $recencyBoost * 0.2;
        }

        // Boost berdasarkan download popularity
        if ($this->download_count > 0) {
            $popularityBoost = min(0.5, log10($this->download_count + 1) * 0.1);
            $score += $popularityBoost;
        }

        return round($score, 3);
    }

    /**
     * Check if word is a stop word
     */
    protected function isStopWord(string $word): bool
    {
        // Indonesian and English stop words
        $stopWords = [
            // Indonesian
            'dan', 'atau', 'yang', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan', 'oleh',
            'dalam', 'adalah', 'akan', 'telah', 'sudah', 'dapat', 'bisa', 'ada', 'tidak',
            'ini', 'itu', 'tersebut', 'sebagai', 'seperti', 'antara', 'setiap', 'semua',
            'juga', 'hanya', 'masih', 'saja', 'bahwa', 'jika', 'bila', 'ketika', 'saat',
            'sehingga', 'karena', 'namun', 'tetapi', 'agar', 'supaya', 'ialah',

            // English
            'the', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by',
            'is', 'are', 'was', 'were', 'be', 'been', 'have', 'has', 'had', 'do', 'does',
            'did', 'will', 'would', 'could', 'should', 'may', 'might', 'can', 'must',
            'this', 'that', 'these', 'those', 'a', 'an', 'as', 'if', 'when', 'where',
            'why', 'how', 'what', 'who', 'which', 'all', 'any', 'each', 'every', 'some'
        ];

        return in_array($word, $stopWords);
    }

    /**
     * Enhanced search scope dengan ranking
     */
    public function scopeEnhancedSearch($query, string $keyword, array $options = [])
    {
        if (empty($keyword)) {
            return $query;
        }

        // Prepare keywords
        $keywords = array_filter(explode(' ', strtolower($keyword)), fn($w) => strlen($w) >= 2);

        if (empty($keywords)) {
            return $query;
        }

        // Build relevance scoring query
        return $query->selectRaw("
            documents.*,
            (
                CASE
                    WHEN LOWER(name) LIKE ? THEN 100
                    WHEN LOWER(name) LIKE ? THEN 80
                    WHEN LOWER(file_name) LIKE ? THEN 70
                    WHEN LOWER(file_name) LIKE ? THEN 60
                    WHEN LOWER(searchable_content) LIKE ? THEN 40
                    WHEN LOWER(notes) LIKE ? THEN 20
                    ELSE 1
                END * COALESCE(search_priority_score, 1.0)
            ) as relevance_score
        ", [
            '%' . implode('%', $keywords) . '%', // All keywords in name
            '%' . $keywords[0] . '%',             // First keyword in name
            '%' . implode('%', $keywords) . '%', // All keywords in filename
            '%' . $keywords[0] . '%',             // First keyword in filename
            '%' . $keywords[0] . '%',             // First keyword in content
            '%' . $keywords[0] . '%'              // First keyword in notes
        ])
        ->where(function ($q) use ($keywords) {
            foreach ($keywords as $keyword) {
                $q->orWhere('name', 'LIKE', "%{$keyword}%")
                ->orWhere('file_name', 'LIKE', "%{$keyword}%")
                ->orWhere('searchable_content', 'LIKE', "%{$keyword}%")
                ->orWhere('notes', 'LIKE', "%{$keyword}%");
            }
        })
        ->orderByRaw('relevance_score DESC, uploaded_at DESC');
    }

    public function incrementSearchCount(): void
    {
        try {
            $this->increment('search_count');
        } catch (\Exception $e) {
            Log::warning('Failed to increment search count', [
                'document_id' => $this->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function getEnhancedSearchSnippet(string $keyword, int $maxLength = 200): string
    {
        if (empty($keyword)) {
            $content = $this->searchable_content ?? $this->getFileMetadataForSearch();
            return substr($content, 0, $maxLength) . (strlen($content) > $maxLength ? '...' : '');
        }

        $content = $this->searchable_content ?? '';

        if (empty($content)) {
            $content = $this->getFileMetadataForSearch();
            if (empty($content)) {
                return 'Konten belum diekstrak - pencarian terbatas pada metadata';
            }
        }

        // Find best snippet position
        $keywords = explode(' ', strtolower($keyword));
        $bestPosition = $this->findBestSnippetPosition($content, $keywords, $maxLength);

        // Extract snippet
        $snippet = substr($content, $bestPosition, $maxLength);

        // Add ellipsis
        if ($bestPosition > 0) $snippet = '...' . $snippet;
        if (strlen($content) > ($bestPosition + $maxLength)) $snippet = $snippet . '...';

        // Highlight keywords
        foreach ($keywords as $kw) {
            if (strlen($kw) >= 2) {
                $snippet = preg_replace(
                    '/(' . preg_quote($kw, '/') . ')/i',
                    '<mark class="search-highlight">$1</mark>',
                    $snippet
                );
            }
        }

        return $snippet;
    }

    /**
     * Find best position untuk snippet
     */
    protected function findBestSnippetPosition(string $content, array $keywords, int $maxLength): int
    {
        $content = strtolower($content);
        $positions = [];

        foreach ($keywords as $keyword) {
            if (strlen($keyword) >= 2) {
                $pos = strpos($content, $keyword);
                if ($pos !== false) {
                    $positions[] = max(0, $pos - 50);
                }
            }
        }

        return empty($positions) ? 0 : min($positions);
    }

    public function getExtractionStatusAttribute()
    {
        return [
            'status' => $this->content_extraction_status ?? 'pending',
            'has_content' => !empty($this->searchable_content),
            'error' => $this->extraction_error,
            'needs_extraction' => $this->needsContentExtraction(),
            'keywords_count' => !empty($this->search_keywords) ? count(explode(',', $this->search_keywords)) : 0,
            'priority_score' => $this->search_priority_score ?? 1.0
        ];
    }

    public function getSearchStatsAttribute(): array
    {
        return [
            'search_count' => $this->search_count ?? 0,
            'last_searched_at' => $this->last_searched_at,
            'priority_score' => $this->search_priority_score ?? 1.0,
            'has_keywords' => !empty($this->search_keywords),
            'keywords_preview' => $this->search_keywords ?
                implode(', ', array_slice(explode(',', $this->search_keywords), 0, 5)) :
                'No keywords extracted'
        ];
    }

    /**
     * Scope untuk documents yang perlu content extraction
     */
    public function scopeNeedsExtraction($query)
    {
        return $query->where(function($q) {
            $q->whereIn('content_extraction_status', ['pending', 'failed'])
            ->orWhere(function($q2) {
                $q2->whereNull('searchable_content')
                    ->whereNotNull('file_path');
            });
        });
    }

    /**
     * Scope untuk documents dengan content yang sudah diekstrak
     */
    public function scopeWithExtractedContent($query)
    {
        return $query->where('content_extraction_status', 'completed')
                    ->whereNotNull('searchable_content');
    }

    public function getExtractionStatusInfoAttribute(): array
    {
        return [
            'status' => $this->content_extraction_status ?? 'pending',
            'has_content' => !empty($this->searchable_content),
            'extracted_at' => $this->content_extracted_at,
            'error' => $this->extraction_error,
            'needs_extraction' => $this->needsContentExtraction(),
            'keywords_count' => !empty($this->search_keywords) ? count(explode(',', $this->search_keywords)) : 0,
            'priority_score' => $this->search_priority_score ?? 1.0
        ];
    }

    /**
     * Method untuk re-calculate priority score
     */
    public function recalculatePriorityScore(): bool
    {
        try {
            $newScore = $this->calculatePriorityScore();
            $this->update(['search_priority_score' => $newScore]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to recalculate priority score', [
                'document_id' => $this->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'uploaded_by_user_id');
    }

    public function getKodeDokumenAttribute(): string
    {
        return 'DOC-' . str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * HELPER METHODS: Untuk monitor standar - tidak bentrok dengan existing
     */
    public function getUploaderNameForMonitor(): string
    {
        // Gunakan relasi user yang baru dibuat
        if ($this->user && $this->user->name) {
            return $this->user->name;
        }

        return 'System';
    }

    public function getUploadDateFormattedForMonitor(): string
    {
        if (!$this->uploaded_at) {
            return 'Tidak diketahui';
        }

        try {
            if ($this->uploaded_at instanceof \Carbon\Carbon) {
                return $this->uploaded_at->format('d/m/Y H:i');
            }
            return \Carbon\Carbon::parse($this->uploaded_at)->format('d/m/Y H:i');
        } catch (\Exception $e) {
            return 'Tidak diketahui';
        }
    }

    public function getFileExistsForMonitor(): bool
    {
        // Dari database terlihat ada field file_path
        return !empty($this->file_path) && file_exists(storage_path('app/public/' . $this->file_path));
    }

    /**
     * ACCESSOR: multi_standar untuk view (berdasarkan struktur standar yang benar)
     */
    public function getMultiStandarAttribute()
    {
        if ($this->standarAkreditasi && $this->standarAkreditasi->count() > 0) {
            return $this->standarAkreditasi->map(function($standar) {
                return 'Standar ' . $standar->kategori;
            })->toArray();
        }

        return [];
    }

    /**
     * SCOPE: Berdasarkan standar menggunakan kategori
     */
    public function scopeByStandardForMonitor($query, $kategori)
    {
        return $query->whereHas('standarAkreditasi', function ($q) use ($kategori) {
            $q->where('kategori', $kategori);
        });
    }

    /**
     * Check apakah content perlu di-extract - IMPROVED
     */
    public function needsContentExtraction(): bool
    {
        // Jika tidak ada file, tidak perlu extraction
        if (!$this->hasFile()) {
            return false;
        }

        // Status yang butuh extraction
        $needsExtractionStatuses = ['pending', 'failed', null, ''];

        // Jika status butuh extraction
        if (in_array($this->content_extraction_status, $needsExtractionStatuses)) {
            return true;
        }

        // Jika status completed tapi tidak ada searchable content
        if ($this->content_extraction_status === 'completed' && empty($this->searchable_content)) {
            return true;
        }

        return false;
    }

    /**
     * Extract file content dengan improved error handling - ENHANCED
     */
    public function extractFileContent(): bool
    {
        if (!$this->hasFile()) {
            $this->update([
                'content_extraction_status' => 'failed',
                'extraction_error' => 'File not found or inaccessible'
            ]);
            return false;
        }

        try {
            Log::info('Starting content extraction', [
                'document_id' => $this->id,
                'file_path' => $this->file_path,
                'file_name' => $this->file_name,
                'file_size' => $this->file_size
            ]);

            // Update status ke processing
            $this->update(['content_extraction_status' => 'processing']);

            $filePath = storage_path('app/public/' . $this->file_path);

            // Double check file exists
            if (!file_exists($filePath)) {
                throw new \Exception("Physical file not found: {$filePath}");
            }

            $extractedContent = '';
            $fileExtension = strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION));

            Log::info('Extracting content by file type', [
                'document_id' => $this->id,
                'file_extension' => $fileExtension,
                'file_size_bytes' => filesize($filePath)
            ]);

            // Extract content berdasarkan tipe file
            switch ($fileExtension) {
                case 'pdf':
                    $extractedContent = $this->extractPdfContent($filePath);
                    break;
                case 'doc':
                case 'docx':
                    $extractedContent = $this->extractWordContent($filePath);
                    break;
                case 'txt':
                    $extractedContent = file_get_contents($filePath);
                    break;
                case 'xls':
                case 'xlsx':
                    $extractedContent = $this->extractExcelContent($filePath);
                    break;
                default:
                    // Untuk tipe file lain, gunakan metadata sebagai fallback
                    $extractedContent = $this->getFileMetadataForSearch();
                    Log::info('Using metadata for unsupported file type', [
                        'document_id' => $this->id,
                        'file_extension' => $fileExtension
                    ]);
                    break;
            }

            // Process and clean content
            $searchableContent = $this->prepareSearchableContent($extractedContent);
            $searchableContent = $this->safeContent($searchableContent);
            $searchKeywords = $this->extractSearchKeywords($searchableContent);
            $priorityScore = $this->calculatePriorityScore();

            $updateData = [
                'extracted_content' => $this->safeContent($extractedContent),
                'searchable_content' => $searchableContent,
                'search_keywords' => implode(',', $searchKeywords),
                'search_priority_score' => $priorityScore,
                'content_extraction_status' => 'completed',
                'content_extracted_at' => now(),
                'extraction_error' => null
            ];

            $this->update($updateData);

            Log::info('Content extracted successfully', [
                'document_id' => $this->id,
                'extracted_content_length' => strlen($extractedContent),
                'searchable_content_length' => strlen($searchableContent),
                'keywords_count' => count($searchKeywords),
                'priority_score' => $priorityScore,
                'extraction_status' => 'completed'
            ]);

            return true;

        } catch (\Exception $e) {
            $errorMessage = $e->getMessage();

            $this->update([
                'content_extraction_status' => 'failed',
                'extraction_error' => $errorMessage
            ]);

            Log::error('Content extraction failed', [
                'document_id' => $this->id,
                'error' => $errorMessage,
                'file_path' => $this->file_path,
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'trace' => $e->getTraceAsString()
            ]);

            return false;
        }
    }

    /**
     * Get file metadata untuk search fallback - ENHANCED
     */
    private function getFileMetadataForSearch()
    {
        $metadata = [];

        // Nama dokumen
        if (!empty($this->name)) {
            $metadata[] = $this->name;
        }

        // Nama file (tanpa extension)
        if (!empty($this->file_name)) {
            $fileNameWithoutExt = pathinfo($this->file_name, PATHINFO_FILENAME);
            $metadata[] = $fileNameWithoutExt;
        }

        // Notes/deskripsi
        if (!empty($this->notes)) {
            $metadata[] = $this->notes;
        }

        // Template name jika ada
        if ($this->documentTemplate && !empty($this->documentTemplate->name)) {
            $metadata[] = $this->documentTemplate->name;
        }

        // Template description jika ada
        if ($this->documentTemplate && !empty($this->documentTemplate->description)) {
            $metadata[] = $this->documentTemplate->description;
        }

        // Tahun
        if (!empty($this->tahun)) {
            $metadata[] = "Tahun {$this->tahun}";
        }

        // Document type
        if (!empty($this->document_type)) {
            $metadata[] = "Dokumen {$this->document_type}";
        }

        return implode(' ', array_filter($metadata));
    }

    public function getSearchableContentWithAdditional(): string
    {
        $searchableContent = $this->searchable_content ?? '';

        // Tambahkan nama dan konten dokumen tambahan
        $additionalDocs = $this->additionalDocuments ?? collect();

        foreach ($additionalDocs as $additionalDoc) {
            $searchableContent .= ' ' . ($additionalDoc->nama_file ?? '');
            $searchableContent .= ' ' . ($additionalDoc->deskripsi ?? '');

            // Jika ada konten yang sudah diekstrak dari dokumen tambahan
            if (method_exists($additionalDoc, 'searchable_content')) {
                $searchableContent .= ' ' . ($additionalDoc->searchable_content ?? '');
            }
        }

        return trim($searchableContent);
    }

    // Tambahkan accessor untuk additional documents searchable content
    public function getSearchableWithAdditionalAttribute(): string
    {
        return $this->getSearchableContentWithAdditional();
    }

    public function getFormattedUploadedAtAttribute()
    {
        if (!$this->uploaded_at) {
            return '-';
        }

        try {
            // Set locale ke Indonesia dan format tanpa jam
            $date = \Carbon\Carbon::parse($this->uploaded_at);
            $date->setLocale('id');
            return $date->isoFormat('dddd, DD MMMM YYYY');
        } catch (\Exception $e) {
            Log::warning('Date formatting error in accessor', [
                'document_id' => $this->id,
                'uploaded_at' => $this->uploaded_at,
                'error' => $e->getMessage()
            ]);
            return '-';
        }
    }

    public function getUploaderNameAttribute()
    {
        if ($this->uploader && $this->uploader->name) {
            return $this->uploader->name;
        }

        // Fallback untuk data lama
        if ($this->uploaded_by && $this->uploaded_by > 0) {
            $user = \App\Models\User::find($this->uploaded_by);
            if ($user) {
                return $user->name;
            }
        }

        return 'System';
    }

    private function safeContent($content) {
        if (empty($content)) return '';

        // Remove problematic characters
        $content = preg_replace('/[\x00-\x1F\x7F-\x9F]/u', '', $content);

        // Ensure UTF-8
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'UTF-8');
        }

        return $content;
    }

    public function isFileUpload()
    {
        return $this->upload_type === 'file';
    }

    public function isLinkUpload()
    {
        return $this->upload_type === 'link';
    }

    /**
     * Relationship: Document has many public shares
     */
    public function publicShares()
    {
        return $this->hasMany(PublicShare::class);
    }

    /**
     * Get active public share (jika ada)
     */
    public function activePublicShare()
    {
        return $this->hasOne(PublicShare::class)
                    ->where('is_active', true)
                    ->where(function($query) {
                        $query->whereNull('expires_at')
                              ->orWhere('expires_at', '>', now());
                    })
                    ->latest();
    }

    /**
     * Check jika dokumen sudah di-share
     */
    public function isShared()
    {
        return $this->activePublicShare()->exists();
    }

    /**
     * Get short share URL jika ada
     */
    public function getShareUrl()
    {
        $share = $this->activePublicShare;

        return $share ? $share->getShortUrl() : null;
    }
}