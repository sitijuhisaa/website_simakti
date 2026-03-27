<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'file_name',
        'file_extension',
        'is_required',
        'is_active'
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_active' => 'boolean'
    ];

    /**
     * Relationship dengan Document
     */
    public function documents()
    {
        return $this->hasMany(Document::class, 'document_template_id');
    }

    /**
     * Relationship dengan StandarAkreditasi (Many-to-Many)
     */
    public function standarAkreditasi()
    {
        return $this->belongsToMany(
            StandarAkreditasi::class, 
            'document_standar', 
            'document_template_id', 
            'standar_akreditasi_id'
        )->withTimestamps();
    }

    /**
     * Cek apakah template sudah diupload
     */
    public function getIsUploadedAttribute()
    {
        return $this->documents()->exists();
    }

    /**
     * Get upload status
     */
    public function getUploadStatusAttribute()
    {
        $hasDocument = $this->documents()->exists();
        
        return [
            'status' => $hasDocument ? 'checked' : 'unchecked',
            'show_upload' => !$hasDocument,
            'icon' => $hasDocument ? 'fas fa-check-circle text-success' : 'far fa-circle text-muted',
            'text' => $hasDocument ? 'Sudah Upload' : 'Belum Upload',
            'badge_class' => $hasDocument ? 'badge bg-success' : 'badge bg-warning'
        ];
    }

    /**
     * Get upload info
     */
    public function getUploadInfoAttribute()
    {
        return [
            'required_name' => pathinfo($this->file_name ?? '', PATHINFO_FILENAME),
            'allowed_extensions' => [$this->file_extension ?? 'pdf'],
            'full_name' => $this->file_name ?? ''
        ];
    }

    /**
     * Validate uploaded file
     */
    public function validateFile($fileName)
    {
        $errors = [];
        
        // Check file name (without extension)
        $fileNameWithoutExt = pathinfo($fileName, PATHINFO_FILENAME);
        $requiredName = pathinfo($this->file_name ?? '', PATHINFO_FILENAME);
        
        if (strtolower($fileNameWithoutExt) !== strtolower($requiredName)) {
            $errors[] = "Nama file harus sama dengan: {$requiredName}";
        }
        
        // Check extension
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
        $allowedExtension = $this->file_extension ?? 'pdf';
        
        if (strtolower($fileExtension) !== strtolower($allowedExtension)) {
            $errors[] = "Format file harus: {$allowedExtension}";
        }
        
        return [
            'is_valid' => empty($errors),
            'errors' => $errors
        ];
    }
}