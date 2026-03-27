<?php

// File: database/migrations/2024_07_16_000003_update_documents_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Update documents table to add missing columns
        Schema::table('documents', function (Blueprint $table) {
            // Check if columns don't exist before adding
            if (!Schema::hasColumn('documents', 'document_template_id')) {
                $table->unsignedBigInteger('document_template_id')->nullable();
                $table->foreign('document_template_id')->references('id')->on('document_templates')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('documents', 'tahun')) {
                $table->integer('tahun')->nullable();
            }
            
            if (!Schema::hasColumn('documents', 'uploaded_by_user_id')) {
                $table->unsignedBigInteger('uploaded_by_user_id')->nullable();
                $table->foreign('uploaded_by_user_id')->references('id')->on('users')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('documents', 'file_size')) {
                $table->bigInteger('file_size')->nullable();
            }
            
            if (!Schema::hasColumn('documents', 'file_type')) {
                $table->string('file_type')->nullable();
            }
            
            if (!Schema::hasColumn('documents', 'original_filename')) {
                $table->string('original_filename')->nullable();
            }
            
            if (!Schema::hasColumn('documents', 'file_extension')) {
                $table->string('file_extension')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropForeign(['document_template_id']);
            $table->dropColumn('document_template_id');
            $table->dropColumn('tahun');
            $table->dropForeign(['uploaded_by_user_id']);
            $table->dropColumn('uploaded_by_user_id');
            $table->dropColumn('file_size');
            $table->dropColumn('file_type');
            $table->dropColumn('original_filename');
            $table->dropColumn('file_extension');
        });
    }
};