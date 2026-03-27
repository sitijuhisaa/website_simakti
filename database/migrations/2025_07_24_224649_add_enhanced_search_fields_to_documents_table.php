<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            // Add search optimization columns if they don't exist
            if (!Schema::hasColumn('documents', 'search_keywords')) {
                $table->text('search_keywords')->nullable()->after('content_extracted_at')
                      ->comment('Preprocessed keywords for faster search');
            }
            
            if (!Schema::hasColumn('documents', 'search_priority_score')) {
                $table->decimal('search_priority_score', 8, 3)->default(1.000)->after('search_keywords')
                      ->comment('Base priority score for search ranking');
            }
            
            // Add search analytics columns
            if (!Schema::hasColumn('documents', 'search_count')) {
                $table->integer('search_count')->default(0)->after('download_count')
                      ->comment('Number of times this document appeared in search results');
            }
            
            if (!Schema::hasColumn('documents', 'last_searched_at')) {
                $table->timestamp('last_searched_at')->nullable()->after('search_count');
            }
        });

        // Add indexes for better search performance
        Schema::table('documents', function (Blueprint $table) {
            // Check and add indexes only if they don't exist
            $indexes = $this->getExistingIndexes('documents');
            
            if (!in_array('documents_search_status_index', $indexes)) {
                $table->index('content_extraction_status', 'documents_search_status_index');
            }
            
            if (!in_array('documents_search_priority_index', $indexes)) {
                $table->index('search_priority_score', 'documents_search_priority_index');
            }
            
            if (!in_array('documents_name_search_index', $indexes)) {
                $table->index('name', 'documents_name_search_index');
            }
            
            if (!in_array('documents_filename_search_index', $indexes)) {
                $table->index('file_name', 'documents_filename_search_index');
            }
            
            // Composite index for common search patterns
            if (!in_array('documents_search_composite_index', $indexes)) {
                $table->index(['content_extraction_status', 'search_priority_score'], 'documents_search_composite_index');
            }
            
            // Index for search analytics
            if (!in_array('documents_search_analytics_index', $indexes)) {
                $table->index(['search_count', 'last_searched_at'], 'documents_search_analytics_index');
            }
        });

        // Try to create full-text search index if MySQL and not exists
        if ($this->isMysql()) {
            try {
                // Check if fulltext index already exists
                $existingFulltextIndexes = DB::select("
                    SELECT INDEX_NAME 
                    FROM INFORMATION_SCHEMA.STATISTICS 
                    WHERE TABLE_SCHEMA = DATABASE() 
                    AND TABLE_NAME = 'documents' 
                    AND INDEX_TYPE = 'FULLTEXT'
                ");
                
                if (empty($existingFulltextIndexes)) {
                    DB::statement('ALTER TABLE documents ADD FULLTEXT search_fulltext_index (name, file_name, notes, searchable_content)');
                    echo "✅ Fulltext index created successfully\n";
                } else {
                    echo "ℹ️ Fulltext index already exists\n";
                }
            } catch (\Exception $e) {
                // Log the error but don't fail the migration
                echo "⚠️ Could not create fulltext index: " . $e->getMessage() . "\n";
                Log::info('Fulltext index creation skipped: ' . $e->getMessage());
            }
        }

        echo "✅ Enhanced search fields and indexes added successfully\n";
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop fulltext index first if it exists
        if ($this->isMysql()) {
            try {
                $existingFulltextIndexes = DB::select("
                    SELECT INDEX_NAME 
                    FROM INFORMATION_SCHEMA.STATISTICS 
                    WHERE TABLE_SCHEMA = DATABASE() 
                    AND TABLE_NAME = 'documents' 
                    AND INDEX_TYPE = 'FULLTEXT'
                ");
                
                if (!empty($existingFulltextIndexes)) {
                    DB::statement('ALTER TABLE documents DROP INDEX search_fulltext_index');
                }
            } catch (\Exception $e) {
                // Ignore if index doesn't exist
            }
        }
        
        Schema::table('documents', function (Blueprint $table) {
            // Drop regular indexes
            $indexesToDrop = [
                'documents_search_analytics_index',
                'documents_search_composite_index',
                'documents_filename_search_index',
                'documents_name_search_index',
                'documents_search_priority_index',
                'documents_search_status_index'
            ];
            
            $existingIndexes = $this->getExistingIndexes('documents');
            
            foreach ($indexesToDrop as $index) {
                if (in_array($index, $existingIndexes)) {
                    try {
                        $table->dropIndex($index);
                    } catch (\Exception $e) {
                        // Continue if index doesn't exist
                    }
                }
            }
            
            // Drop columns
            $columnsToDrop = [
                'last_searched_at',
                'search_count', 
                'search_priority_score',
                'search_keywords'
            ];
            
            foreach ($columnsToDrop as $column) {
                if (Schema::hasColumn('documents', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    /**
     * Get existing indexes for a table
     */
    private function getExistingIndexes(string $table): array
    {
        try {
            if ($this->isMysql()) {
                $indexes = DB::select("SHOW INDEX FROM {$table}");
                return array_column($indexes, 'Key_name');
            } else {
                // For other database types, return empty array
                return [];
            }
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Check if database is MySQL
     */
    private function isMysql(): bool
    {
        return config('database.default') === 'mysql' || 
               DB::connection()->getDriverName() === 'mysql';
    }
};