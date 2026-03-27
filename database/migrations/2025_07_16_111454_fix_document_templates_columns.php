<?php

// File: database/migrations/2024_07_16_000004_fix_document_templates_columns.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Check and add missing columns to document_templates table
        Schema::table('document_templates', function (Blueprint $table) {
            // Only add standar_id if it doesn't exist
            if (!Schema::hasColumn('document_templates', 'standar_id')) {
                $table->unsignedBigInteger('standar_id')->nullable();
                $table->foreign('standar_id')->references('id')->on('standar_akreditasi')->onDelete('cascade');
            }
        });
    }

    public function down()
    {
        Schema::table('document_templates', function (Blueprint $table) {
            if (Schema::hasColumn('document_templates', 'standar_id')) {
                $table->dropForeign(['standar_id']);
                $table->dropColumn('standar_id');
            }
        });
    }
};