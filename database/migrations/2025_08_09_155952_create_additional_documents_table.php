<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('additional_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('main_document_id');
            $table->string('nama_file');
            $table->string('nama_file_system');
            $table->string('path_file');
            $table->bigInteger('ukuran_file');
            $table->string('mime_type');
            $table->text('deskripsi')->nullable();
            $table->unsignedBigInteger('uploaded_by');
            $table->timestamps();

            // Foreign keys
            $table->foreign('main_document_id')->references('id')->on('documents')->onDelete('cascade');
            $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('cascade');
            
            // Indexes
            $table->index('main_document_id');
            $table->index('uploaded_by');
        });
    }

    public function down()
    {
        Schema::dropIfExists('additional_documents');
    }
};