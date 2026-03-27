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
        Schema::create('standar_akreditasi', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Standar 1, Standar 2, dst
            $table->text('description')->nullable();
            $table->integer('kategori'); // 1-9
            $table->year('tahun'); // untuk filter berdasarkan tahun
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('standar_akreditasi');
    }
};