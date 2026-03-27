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
        Schema::table('additional_documents', function (Blueprint $table) {
            // Kolom untuk menyimpan konten yang diekstrak dari file
            $table->longText('searchable_content')->nullable()->after('deskripsi');
            
            // Kolom untuk status ekstraksi konten
            $table->enum('content_extraction_status', [
                'pending', 
                'processing', 
                'completed', 
                'failed'
            ])->default('pending')->after('searchable_content');
            
            // Kolom untuk menyimpan waktu ekstraksi
            $table->timestamp('content_extracted_at')->nullable()->after('content_extraction_status');
            
            // Kolom untuk menyimpan error message jika ekstraksi gagal
            $table->text('extraction_error')->nullable()->after('content_extracted_at');
            
            // Kolom untuk menyimpan keywords yang diekstrak
            $table->text('search_keywords')->nullable()->after('extraction_error');
            
            // Index untuk performa pencarian
            $table->index('content_extraction_status');
            $table->fullText(['searchable_content'], 'additional_docs_content_search');
            $table->fullText(['search_keywords'], 'additional_docs_keywords_search');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('additional_documents', function (Blueprint $table) {
            // Drop indexes first
            $table->dropIndex(['content_extraction_status']);
            $table->dropFullText('additional_docs_content_search');
            $table->dropFullText('additional_docs_keywords_search');
            
            // Drop columns
            $table->dropColumn([
                'searchable_content',
                'content_extraction_status', 
                'content_extracted_at',
                'extraction_error',
                'search_keywords'
            ]);
        });
    }
};