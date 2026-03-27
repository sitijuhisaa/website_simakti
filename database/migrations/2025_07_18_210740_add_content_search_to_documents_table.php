<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            // Kolom untuk menyimpan teks yang diekstrak dari file (PDF, DOC, dll)
            $table->longText('extracted_content')->nullable()->after('file_path');
            
            // Kolom untuk menyimpan konten yang sudah dibersihkan untuk pencarian
            $table->longText('searchable_content')->nullable()->after('extracted_content');
            
            // Status proses ekstraksi konten
            $table->enum('content_extraction_status', ['pending', 'processing', 'completed', 'failed'])
                  ->default('pending')->after('searchable_content');
            
            // Pesan error jika ekstraksi gagal
            $table->text('extraction_error')->nullable()->after('content_extraction_status');
            
            // Timestamp kapan konten diekstrak
            $table->timestamp('content_extracted_at')->nullable()->after('extraction_error');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn([
                'extracted_content',
                'searchable_content', 
                'content_extraction_status',
                'extraction_error',
                'content_extracted_at'
            ]);
        });
    }
};