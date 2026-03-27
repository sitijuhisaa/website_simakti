<?php

// ===== Step 5E: Create template_statuses table =====
// Jalankan: php artisan make:migration create_template_statuses_table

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
        Schema::create('template_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('document_templates')->onDelete('cascade');
            $table->foreignId('standar_id')->constrained('standar_akreditasi')->onDelete('cascade');
            $table->foreignId('document_id')->nullable()->constrained('documents')->onDelete('set null');
            $table->enum('status', ['checked', 'unchecked'])->default('unchecked');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('uploaded_at')->nullable();
            $table->boolean('matched_automatically')->default(false);
            $table->text('notes')->nullable();
            $table->json('additional_data')->nullable();
            $table->string('upload_source', 50)->nullable();
            $table->timestamps();
            
            // Unique constraint untuk mencegah duplikat
            $table->unique(['template_id', 'standar_id'], 'template_standar_unique');
            
            // Indexes untuk performance
            $table->index('template_id');
            $table->index('standar_id');
            $table->index('document_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('template_statuses');
    }
};