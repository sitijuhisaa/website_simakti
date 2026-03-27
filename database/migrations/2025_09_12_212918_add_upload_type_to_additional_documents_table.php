<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('additional_documents', function (Blueprint $table) {
            $table->string('upload_type', 20)->default('file')->after('mime_type');
            $table->index(['upload_type']);
        });
    }

    public function down(): void
    {
        Schema::table('additional_documents', function (Blueprint $table) {
            $table->dropIndex(['upload_type']);
            $table->dropColumn('upload_type');
        });
    }
};