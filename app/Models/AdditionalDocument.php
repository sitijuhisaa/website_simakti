<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class AdditionalDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'main_document_id',
        'nama_file',
        'nama_file_system',
        'path_file',
        'ukuran_file',
        'mime_type',
        'upload_type',
        'deskripsi',
        'uploaded_by',
        'searchable_content',
        'content_extraction_status',
        'content_extracted_at',
        'extraction_error',
        'search_keywords',
        'search_count',
        'last_searched_at',
        'search_priority_score',
    ];

    protected $casts = [
        'ukuran_file' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'main_document_id' => 'integer',
        'uploaded_by' => 'integer',
        'content_extracted_at' => 'datetime',
        'last_searched_at' => 'datetime',
        'search_count' => 'integer',
        'search_priority_score' => 'decimal:2',
    ];

    public function getUploaderNameAttribute()
    {
        return $this->uploader ? $this->uploader->name : 'Tidak diketahui';
    }

    public function fileExists()
    {
        if ($this->isGoogleDriveLink()) {
            return !empty($this->path_file);
        }

        return !empty($this->path_file) && Storage::disk('public')->exists($this->path_file);
    }

    public function mainDocument()
    {
        return $this->belongsTo(Document::class, 'main_document_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isGoogleDriveLink(): bool
    {
        return $this->upload_type === 'gdrive_link';
    }

    public function getFileUrlAttribute()
    {
        if ($this->isGoogleDriveLink()) {
            return $this->path_file;
        }

        if ($this->fileExists()) {
            return asset('storage/' . $this->path_file);
        }
        return null;
    }

    public function getDownloadUrlAttribute(): ?string
    {
        if ($this->isGoogleDriveLink()) {
            return null;
        }

        if ($this->fileExists()) {
            return route('shared.document.download.additional', [
                'documentId' => $this->main_document_id,
                'id' => $this->id
            ]);
        }

        return null;
    }

    public function getPreviewUrlAttribute(): ?string
    {
        if ($this->fileExists() && $this->canPreview()) {
            return route('shared.document.preview.additional', [
                'documentId' => $this->main_document_id,
                'id' => $this->id
            ]);
        }

        return null;
    }

    public function canPreview(): bool
    {
        if ($this->isGoogleDriveLink()) {
            return false;
        }

        $previewableTypes = [
            'application/pdf',
            'image/jpeg',
            'image/jpg',
            'image/png',
            'image/gif',
            'text/plain'
        ];

        return in_array($this->mime_type, $previewableTypes);
    }

    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = (int) ($this->ukuran_file ?? 0);

        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return $bytes . ' bytes';
        }
    }

    public function scopeSearch($query, $keyword)
    {
        if (empty($keyword)) {
            return $query;
        }

        return $query->where(function ($q) use ($keyword) {
            $q->where('nama_file', 'LIKE', "%{$keyword}%")
              ->orWhere('deskripsi', 'LIKE', "%{$keyword}%");
        });
    }

    public function getFileExtensionAttribute(): string
    {
        return pathinfo($this->nama_file, PATHINFO_EXTENSION);
    }

    public function getFileIconAttribute(): string
    {
        if ($this->isGoogleDriveLink()) {
            return 'fab fa-google-drive text-success';
        }

        $extension = strtolower($this->file_extension);

        $icons = [
            'pdf' => 'fas fa-file-pdf text-danger',
            'doc' => 'fas fa-file-word text-primary',
            'docx' => 'fas fa-file-word text-primary',
            'xls' => 'fas fa-file-excel text-success',
            'xlsx' => 'fas fa-file-excel text-success',
            'ppt' => 'fas fa-file-powerpoint text-warning',
            'pptx' => 'fas fa-file-powerpoint text-warning',
            'jpg' => 'fas fa-file-image text-info',
            'jpeg' => 'fas fa-file-image text-info',
            'png' => 'fas fa-file-image text-info',
            'gif' => 'fas fa-file-image text-info',
            'txt' => 'fas fa-file-alt text-secondary',
            'zip' => 'fas fa-file-archive text-dark',
            'rar' => 'fas fa-file-archive text-dark',
        ];

        return $icons[$extension] ?? 'fas fa-file text-muted';
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->nama_file ?? $this->nama_file_system ?? 'File Tidak Diketahui';
    }

    public function getFormattedCreatedAtAttribute(): string
    {
        if (!$this->created_at) {
            return '-';
        }

        try {
            return $this->created_at->format('d M Y, H:i');
        } catch (\Exception $e) {
            return '-';
        }
    }

    public function scopeByMainDocument($query, $mainDocumentId)
    {
        return $query->where('main_document_id', $mainDocumentId);
    }

    public function scopeWithExistingFiles($query)
    {
        return $query->whereNotNull('path_file')
                    ->where('path_file', '!=', '');
    }

    public function needsContentExtraction(): bool
    {
        if (!$this->fileExists()) {
            return false;
        }

        return in_array($this->content_extraction_status, ['pending', 'failed', null])
               || empty($this->searchable_content);
    }

    protected function extractPdfContent($filePath): string
    {
        try {
            \Illuminate\Support\Facades\Log::info('Attempting PDF extraction', [
                'file_path' => $filePath,
                'file_exists' => file_exists($filePath),
                'file_size' => file_exists($filePath) ? filesize($filePath) : 0
            ]);

            if (function_exists('shell_exec') && !empty(shell_exec('which pdftotext 2>/dev/null'))) {
                $escapedPath = escapeshellarg($filePath);
                $output = shell_exec("pdftotext {$escapedPath} - 2>/dev/null");
                if (!empty(trim($output))) {
                    \Illuminate\Support\Facades\Log::info('PDF extracted using pdftotext', [
                        'content_length' => strlen($output)
                    ]);
                    return trim($output);
                }
            }

            $content = file_get_contents($filePath);

            if (empty($content)) {
                throw new \Exception('File is empty or unreadable');
            }

            if (substr($content, 0, 4) !== '%PDF') {

                return $this->nama_file . ' ' . $content;
            }

            $extractedText = '';

            if (preg_match_all('/BT\s*(.+?)\s*ET/s', $content, $matches)) {
                foreach ($matches[1] as $textBlock) {

                    $textBlock = preg_replace('/\s*Td\s*/', ' ', $textBlock);
                    $textBlock = preg_replace('/\s*TL\s*/', ' ', $textBlock);
                    $textBlock = preg_replace('/\s*Tj\s*/', ' ', $textBlock);
                    $textBlock = preg_replace('/\([^)]*\)/', ' ', $textBlock);
                    $extractedText .= ' ' . $textBlock;
                }
            }

            if (empty(trim($extractedText))) {
                if (preg_match_all('/\(([^)]+)\)/', $content, $textMatches)) {
                    $extractedText = implode(' ', $textMatches[1]);
                }
            }

            if (empty(trim($extractedText))) {
                $extractedText = $this->nama_file;

                if (preg_match_all('/[a-zA-Z]{3,}/', $content, $wordMatches)) {
                    $words = array_filter($wordMatches[0], function($word) {
                        return strlen($word) > 3 && strlen($word) < 50;
                    });
                    if (!empty($words)) {
                        $extractedText .= ' ' . implode(' ', array_slice($words, 0, 50));
                    }
                }
            }

            $finalContent = trim($extractedText);

            \Illuminate\Support\Facades\Log::info('PDF extraction completed', [
                'method_used' => empty($finalContent) ? 'filename_only' : 'text_extraction',
                'content_length' => strlen($finalContent),
                'preview' => substr($finalContent, 0, 100)
            ]);

            return !empty($finalContent) ? $finalContent : $this->nama_file;

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('PDF extraction failed, using filename', [
                'file' => $filePath,
                'error' => $e->getMessage()
            ]);

            return $this->nama_file ?? 'Unknown file';
        }
    }

    protected function extractWordContent($filePath): string
    {
        try {
            if (class_exists('ZipArchive')) {
                $zip = new \ZipArchive();
                if ($zip->open($filePath) === true) {
                    $content = $zip->getFromName('word/document.xml');
                    $zip->close();

                    if ($content) {
                        // Remove XML tags dan decode
                        $content = strip_tags($content);
                        $content = html_entity_decode($content);
                        return $content;
                    }
                }
            }

            return $this->nama_file ?? '';

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Word extraction failed, using filename', [
                'file' => $filePath,
                'error' => $e->getMessage()
            ]);

            return $this->nama_file ?? '';
        }
    }

    protected function cleanExtractedContent($content): string
    {
        if (empty($content)) {
            return '';
        }

        $content = preg_replace('/\s+/', ' ', $content);

        $content = preg_replace('/[^\p{L}\p{N}\s\.\,\!\?\:\;\-\_]/u', ' ', $content);

        $content = trim($content);

        if (strlen($content) > 50000) {
            $content = substr($content, 0, 50000) . '...';
        }

        return $content;
    }

    protected function generateKeywords($content): array
    {
        if (empty($content)) {
            return [];
        }

        $words = str_word_count(strtolower($content), 1);
        $words = array_filter($words, function($word) {
            return strlen($word) > 3;
        });

        $wordCount = array_count_values($words);

        arsort($wordCount);
        $topWords = array_slice(array_keys($wordCount), 0, 20);

        $fileWords = str_word_count(strtolower($this->nama_file ?? ''), 1);
        $fileWords = array_filter($fileWords, function($word) {
            return strlen($word) > 3;
        });

        return array_unique(array_merge($topWords, $fileWords));
    }

    public function scopeNeedsExtraction($query)
    {
        return $query->where('upload_type', '!=', 'gdrive_link') // Skip Google Drive link
                    ->whereNotNull('path_file')
                    ->where('path_file', '!=', '')
                    ->where(function($q) {
                        $q->whereIn('content_extraction_status', ['pending', 'failed'])
                        ->orWhereNull('content_extraction_status')
                        ->orWhereNull('searchable_content')
                        ->orWhere('searchable_content', '');
                    });
    }

    public function scopeWithContent($query)
    {
        return $query->where('content_extraction_status', 'completed')
                    ->whereNotNull('searchable_content')
                    ->where('searchable_content', '!=', '');
    }

    public function getExtractionStatusBadgeAttribute(): string
    {
        $badges = [
            'pending' => '<span class="badge bg-warning">Pending</span>',
            'processing' => '<span class="badge bg-info">Processing</span>',
            'completed' => '<span class="badge bg-success">Completed</span>',
            'failed' => '<span class="badge bg-danger">Failed</span>',
            null => '<span class="badge bg-secondary">Not Started</span>'
        ];

        return $badges[$this->content_extraction_status] ?? $badges[null];
    }

    public function scopeSearchContent($query, $searchTerms)
    {
        if (empty($searchTerms)) {
            return $query;
        }

        return $query->where(function ($q) use ($searchTerms) {
            foreach ($searchTerms as $term) {
                $q->orWhere('nama_file', 'LIKE', "%{$term}%")
                ->orWhere('deskripsi', 'LIKE', "%{$term}%")
                ->orWhere('searchable_content', 'LIKE', "%{$term}%")
                ->orWhere('search_keywords', 'LIKE', "%{$term}%");
            }
        });
    }

    public function getMatchingTerms($searchTerms)
    {
        $matchingTerms = [];
        $allText = strtolower(
            ($this->nama_file ?? '') . ' ' .
            ($this->deskripsi ?? '') . ' ' .
            ($this->searchable_content ?? '') . ' ' .
            ($this->search_keywords ?? '')
        );

        foreach ($searchTerms as $term) {
            if (stripos($allText, strtolower($term)) !== false) {
                $matchingTerms[] = $term;
            }
        }

        return $matchingTerms;
    }

    public function incrementSearchCount()
    {
        try {
            $this->increment('search_count');
            $this->update(['last_searched_at' => now()]);

            $newScore = min(5.0, 1.0 + ($this->search_count * 0.1));
            $this->update(['search_priority_score' => $newScore]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to increment search count for additional document', [
                'document_id' => $this->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function hasExtractableContent(): bool
    {
        $extractableTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'text/plain',
            'text/html',
            'text/xml'
        ];

        return in_array($this->mime_type, $extractableTypes);
    }

    public function getContentLengthAttribute(): int
    {
        return strlen($this->searchable_content ?? '');
    }

    public function getKeywordsCountAttribute(): int
    {
        if (empty($this->search_keywords)) {
            return 0;
        }

        $keywords = explode(',', $this->search_keywords);
        return count(array_filter($keywords));
    }

    public function isRecentlySearched($hours = 24): bool
    {
        if (!$this->last_searched_at) {
            return false;
        }

        return $this->last_searched_at->gt(now()->subHours($hours));
    }

    public function getExtractionStatusWithColorAttribute(): array
    {
        $statusMap = [
            'pending' => ['text' => 'Menunggu', 'class' => 'badge bg-warning'],
            'processing' => ['text' => 'Memproses', 'class' => 'badge bg-info'],
            'completed' => ['text' => 'Selesai', 'class' => 'badge bg-success'],
            'failed' => ['text' => 'Gagal', 'class' => 'badge bg-danger'],
        ];

        return $statusMap[$this->content_extraction_status] ??
            ['text' => 'Tidak diketahui', 'class' => 'badge bg-secondary'];
    }

    public function scopeWithExtractedContent($query)
    {
        return $query->where('content_extraction_status', 'completed')
                    ->whereNotNull('searchable_content')
                    ->where('searchable_content', '!=', '');
    }

    public function scopeNeedsContentExtraction($query)
    {
        return $query->whereNotNull('path_file')
                    ->where('path_file', '!=', '')
                    ->where(function($q) {
                        $q->whereIn('content_extraction_status', ['pending', 'failed'])
                        ->orWhereNull('content_extraction_status')
                        ->orWhereNull('searchable_content')
                        ->orWhere('searchable_content', '');
                    });
    }

    public function scopePopular($query, $minSearches = 5)
    {
        return $query->where('search_count', '>=', $minSearches)
                    ->orderBy('search_count', 'desc');
    }

    public function extractFileContent(): bool
    {
        try {
            \Illuminate\Support\Facades\Log::info('=== ADDITIONAL DOCUMENT CONTENT EXTRACTION START ===', [
                'additional_document_id' => $this->id,
                'file_name' => $this->nama_file,
                'file_path' => $this->path_file,
                'mime_type' => $this->mime_type,
                'file_exists' => $this->fileExists()
            ]);

            $this->update([
                'content_extraction_status' => 'processing',
                'extraction_error' => null
            ]);

            if (!$this->fileExists()) {
                throw new \Exception('File tidak ditemukan: ' . $this->path_file);
            }

            $filePath = storage_path('app/public/' . $this->path_file);
            $extractedContent = '';
            $keywords = [];

            $mimeType = $this->mime_type;
            $extension = strtolower(pathinfo($this->nama_file, PATHINFO_EXTENSION));

            switch ($mimeType) {
                case 'application/pdf':
                    $extractedContent = $this->extractPdfContent($filePath);
                    break;

                case 'application/msword':
                case 'application/vnd.openxmlformats-officedocument.wordprocessingml.document':
                    $extractedContent = $this->extractWordContent($filePath);
                    break;

                case 'text/plain':
                case 'text/html':
                    $extractedContent = file_get_contents($filePath);
                    break;

                default:
                    // Fallback: extract berdasarkan extension
                    if (in_array($extension, ['pdf'])) {
                        $extractedContent = $this->extractPdfContent($filePath);
                    } elseif (in_array($extension, ['doc', 'docx'])) {
                        $extractedContent = $this->extractWordContent($filePath);
                    } elseif (in_array($extension, ['txt', 'html'])) {
                        $extractedContent = file_get_contents($filePath);
                    } else {
                        $extractedContent = ($this->nama_file ?? '') . ' ' . ($this->deskripsi ?? '');
                    }
                    break;
            }

            // Clean dan process content
            $cleanContent = $this->cleanExtractedContent($extractedContent);
            $keywords = $this->generateKeywords($cleanContent);

            // Simpan hasil ekstraksi
            $this->update([
                'searchable_content' => $cleanContent,
                'search_keywords' => implode(',', $keywords),
                'content_extraction_status' => 'completed',
                'content_extracted_at' => now(),
                'extraction_error' => null
            ]);

            \Illuminate\Support\Facades\Log::info('Content extraction completed successfully', [
                'additional_document_id' => $this->id,
                'content_length' => strlen($cleanContent),
                'keywords_count' => count($keywords),
                'extraction_method' => $mimeType
            ]);

            return true;

        } catch (\Exception $e) {
            // Simpan error
            $this->update([
                'content_extraction_status' => 'failed',
                'extraction_error' => $e->getMessage()
            ]);

            \Illuminate\Support\Facades\Log::error('Additional document content extraction failed', [
                'additional_document_id' => $this->id,
                'error' => $e->getMessage(),
                'file_path' => $this->path_file,
                'mime_type' => $this->mime_type,
                'file_exists' => $this->fileExists()
            ]);

            return false;
        }
    }

    public function getGoogleDriveOpenUrlAttribute(): ?string
    {
        if (!$this->isGoogleDriveLink()) {
            return null;
        }

        $url = $this->path_file;

        if (strpos($url, '/view?usp=') !== false) {
            return $url;
        } elseif (strpos($url, '/file/d/') !== false) {
            preg_match('/\/file\/d\/([a-zA-Z0-9-_]+)/', $url, $matches);
            if (isset($matches[1])) {
                return "https://drive.google.com/file/d/{$matches[1]}/view?usp=sharing";
            }
        }

        return $url;
    }
}