<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Cek apakah tabel ada dan column belum ada
        if (Schema::hasTable('document_templates') && !Schema::hasColumn('document_templates', 'standar_id')) {
            Schema::table('document_templates', function (Blueprint $table) {
                // Add standar_id column
                $table->unsignedBigInteger('standar_id')->nullable()->after('id');
            });

            // Tambah foreign key constraint hanya jika tabel standar_akreditasi ada
            if (Schema::hasTable('standar_akreditasi')) {
                // Cek apakah foreign key belum ada
                $foreignKeyExists = DB::select("
                    SELECT COUNT(*) as count 
                    FROM information_schema.KEY_COLUMN_USAGE 
                    WHERE CONSTRAINT_NAME = 'document_templates_standar_id_foreign'
                    AND TABLE_SCHEMA = DATABASE()
                    AND TABLE_NAME = 'document_templates'
                ");

                if ($foreignKeyExists[0]->count == 0) {
                    Schema::table('document_templates', function (Blueprint $table) {
                        $table->foreign('standar_id')->references('id')->on('standar_akreditasi')->onDelete('cascade');
                        $table->index('standar_id');
                    });
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('document_templates')) {
            // Cek dan drop foreign key jika ada
            try {
                $foreignKeyExists = DB::select("
                    SELECT COUNT(*) as count 
                    FROM information_schema.KEY_COLUMN_USAGE 
                    WHERE CONSTRAINT_NAME = 'document_templates_standar_id_foreign'
                    AND TABLE_SCHEMA = DATABASE()
                    AND TABLE_NAME = 'document_templates'
                ");

                if ($foreignKeyExists[0]->count > 0) {
                    Schema::table('document_templates', function (Blueprint $table) {
                        $table->dropForeign(['standar_id']);
                    });
                }
            } catch (\Exception $e) {
                // Ignore jika foreign key tidak ada
            }

            // Drop column jika ada
            if (Schema::hasColumn('document_templates', 'standar_id')) {
                Schema::table('document_templates', function (Blueprint $table) {
                    $table->dropColumn('standar_id');
                });
            }
        }
    }
};