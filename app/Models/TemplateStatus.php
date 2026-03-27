<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TemplateStatus extends Model
{
    use HasFactory;

    protected $table = 'template_statuses';

    protected $fillable = [
        'template_id',
        'standar_id', 
        'document_id',
        'status',
        'uploaded_by',
        'uploaded_at',
        'matched_automatically',
        'notes'
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
        'matched_automatically' => 'boolean'
    ];

    /**
     * Relasi ke DocumentTemplate (atau sesuaikan dengan nama model template Anda)
     */
    public function template()
    {
        return $this->belongsTo(DocumentTemplate::class, 'template_id');
    }

    /**
     * Relasi ke Document
     */
    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Relasi ke User (uploader)
     */
    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Relasi ke Standar
     */
    public function standar()
    {
        return $this->belongsTo(StandarAkreditasi::class);
    }

    /**
     * Scope untuk status checked
     */
    public function scopeChecked($query)
    {
        return $query->where('status', 'checked');
    }

    /**
     * Scope untuk status unchecked
     */
    public function scopeUnchecked($query)
    {
        return $query->where('status', 'unchecked');
    }

    /**
     * Scope untuk matched automatically
     */
    public function scopeAutoMatched($query)
    {
        return $query->where('matched_automatically', true);
    }
}