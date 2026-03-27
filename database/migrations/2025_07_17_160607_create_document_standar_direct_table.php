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
        Schema::create('document_standar_direct', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->onDelete('cascade');
            $table->foreignId('standar_akreditasi_id')->constrained('standar_akreditasi')->onDelete('cascade');
            $table->timestamps();
            
            // Indeks untuk optimasi query
            $table->index(['document_id', 'standar_akreditasi_id']);
            $table->index(['standar_akreditasi_id', 'document_id']);
            
            // Unique constraint untuk mencegah duplikasi
            $table->unique(['document_id', 'standar_akreditasi_id'], 'document_standar_direct_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_standar_direct');
    }
};