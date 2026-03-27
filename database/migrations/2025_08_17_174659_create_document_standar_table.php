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
        Schema::create('document_standar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('standar_akreditasi_id')->constrained('standar_akreditasi')->onDelete('cascade');
            $table->foreignId('document_template_id')->constrained('document_templates')->onDelete('cascade');
            $table->timestamps();
            
            // Add unique constraint to prevent duplicates
            $table->unique(['standar_akreditasi_id', 'document_template_id'], 'unique_standar_template');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_standar');
    }
};