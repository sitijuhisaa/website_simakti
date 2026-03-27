<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StandarAkreditasi extends Model
{
    use HasFactory;

    protected $table = 'standar_akreditasi';

    protected $fillable = [
        'name',
        'description',
        'kategori',
        'tahun',
        'is_active',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi many-to-many dengan document templates
     */
    public function documentTemplates(): BelongsToMany
    {
        return $this->belongsToMany(
            DocumentTemplate::class, 
            'document_standar', 
            'standar_akreditasi_id', 
            'document_template_id'
        )->withTimestamps();
    }

    /**
     * Mendapatkan dokumen yang sudah diupload untuk standar ini
     */
    public function uploadedDocuments()
    {
        return $this->hasManyThrough(
            Document::class,
            DocumentTemplate::class,
            'id',
            'document_template_id',
            'id',
            'id'
        )->whereHas('documentTemplate.standarAkreditasi', function ($query) {
            $query->where('standar_akreditasi.id', $this->id);
        });
    }

    /**
     * Method untuk mendapatkan semua dokumen yang terkait dengan standar ini
     * Melalui relasi template yang sudah di-assign ke standar
     */
    public function getAllDocuments()
    {
        $documents = collect();
        
        foreach ($this->documentTemplates as $template) {
            $templateDocuments = $template->documents;
            $documents = $documents->merge($templateDocuments);
        }
        
        return $documents;
    }

    /**
     * Method untuk mendapatkan template dan status dokumen
     * Khusus untuk tampilan per standar
     */
    public function getTemplatesWithDocumentStatus()
    {
        return $this->documentTemplates->map(function ($template) {
            $documents = $template->documents()->get();
            $hasDocument = $documents->isNotEmpty();
            
            return [
                'template' => $template,
                'has_document' => $hasDocument,
                'documents' => $documents,
                'latest_document' => $hasDocument ? $documents->sortByDesc('created_at')->first() : null,
                'upload_status' => [
                    'status' => $hasDocument ? 'checked' : 'unchecked',
                    'show_upload' => !$hasDocument,
                    'icon' => $hasDocument ? 'fas fa-check-circle text-success' : 'far fa-circle text-muted',
                    'text' => $hasDocument ? 'Sudah Upload' : 'Belum Upload',
                    'badge_class' => $hasDocument ? 'badge bg-success' : 'badge bg-warning'
                ]
            ];
        });
    }

    /**
     * Method untuk mendapatkan dokumen berdasarkan template tertentu
     */
    public function getDocumentsByTemplate($templateId = null)
    {
        if ($templateId) {
            $template = $this->documentTemplates()->where('document_templates.id', $templateId)->first();
            return $template ? $template->documents : collect();
        }
        
        return $this->getAllDocuments();
    }

    /**
     * Method untuk mendapatkan template yang belum memiliki dokumen
     */
    public function getTemplatesWithoutDocuments()
    {
        return $this->documentTemplates->filter(function ($template) {
            return !$template->documents()->exists();
        });
    }

    public function getProgressAttribute(): float
    {
        $totalDocuments = $this->documentTemplates()->count();
        
        if ($totalDocuments === 0) {
            return 0;
        }

        // Hitung dokumen yang sudah diupload
        $uploadedCount = 0;
        foreach ($this->documentTemplates as $template) {
            if ($template->documents()->exists()) {
                $uploadedCount++;
            }
        }
        
        return round(($uploadedCount / $totalDocuments) * 100, 2);
    }

    /**
     * Helper untuk mendapatkan status dari progress percentage
     */
    private function getStatusFromProgress($progress)
    {
        if ($progress == 100) {
            return 'selesai';
        } elseif ($progress >= 75) {
            return 'hampir_selesai';
        } elseif ($progress >= 50) {
            return 'sedang_berlangsung';
        } elseif ($progress > 0) {
            return 'baru_tersedia';
        } else {
            return 'belum_upload';
        }
    }

    public function getStatusAttribute(): string
    {
        $progress = $this->progress;
        
        if ($progress == 100) {
            return 'Selesai';
        } elseif ($progress >= 50) {
            return 'Dalam Proses';
        } elseif ($progress > 0) {
            return 'Belum Lengkap';
        } else {
            return 'Belum Upload';
        }
    }

    public function getStatusBadgeClassAttribute(): string
    {
        $progress = $this->progress;
        
        if ($progress == 100) {
            return 'badge bg-success'; // Hijau untuk selesai
        } elseif ($progress >= 50) {
            return 'badge bg-warning'; // Kuning untuk dalam proses
        } elseif ($progress > 0) {
            return 'badge bg-info'; // Biru untuk belum lengkap
        } else {
            return 'badge bg-danger'; // Merah untuk belum upload
        }
    }

    public function getTotalDokumenAttribute(): int
    {
        return $this->documentTemplates()->count();
    }

    public function getUploadedDokumenAttribute(): int
    {
        $uploadedCount = 0;
        foreach ($this->documentTemplates as $template) {
            if ($template->documents()->exists()) {
                $uploadedCount++;
            }
        }
        return $uploadedCount;
    }

    public function getMissingDocuments()
    {
        return $this->documentTemplates->filter(function ($template) {
            return !$template->documents()->exists();
        });
    }

    public function scopeByYear($query, $year)
    {
        return $query->where('tahun', $year);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getProgressByYear($year): float
    {
        $totalDocuments = $this->documentTemplates()->count();
        
        if ($totalDocuments === 0) {
            return 0;
        }

        $uploadedCount = 0;
        foreach ($this->documentTemplates as $template) {
            if ($template->documents()->where('tahun', $year)->exists()) {
                $uploadedCount++;
            }
        }
        
        return round(($uploadedCount / $totalDocuments) * 100, 2);
    }

    public function getStatistikAttribute(): array
    {
        $total = $this->total_dokumen;
        $uploaded = $this->uploaded_dokumen;
        $progress = $this->progress;
        
        return [
            'total' => $total,
            'uploaded' => $uploaded,
            'missing' => $total - $uploaded,
            'percentage' => $progress,
            'status' => $this->status,
            'status_badge_class' => $this->status_badge_class
        ];
    }
}