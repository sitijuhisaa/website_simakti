<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Document;
use Illuminate\Support\Facades\Log;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('fix:extract-content {--limit=10 : Number of documents to process}', function () {
    $limit = (int) $this->option('limit');
    
    $this->info("🚀 Starting content extraction for {$limit} documents...");
    
    $documents = Document::where('content_extraction_status', 'pending')
        ->whereNotNull('file_path')
        ->limit($limit)
        ->get();

    if ($documents->isEmpty()) {
        $this->info('✅ No documents found for extraction.');
        return 0;
    }

    $this->info("📄 Found {$documents->count()} documents to process");
    
    $bar = $this->output->createProgressBar($documents->count());
    $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% -- %message%');
    $bar->start();
    
    $successful = 0;
    $failed = 0;
    $errors = [];

    foreach ($documents as $document) {
        $bar->setMessage("Processing: " . substr($document->name, 0, 30));
        
        try {
            if ($document->extractFileContent()) {
                $successful++;
                $bar->setMessage("✅ " . substr($document->name, 0, 25));
            } else {
                $failed++;
                $errors[] = "❌ {$document->name}: {$document->extraction_error}";
                $bar->setMessage("❌ " . substr($document->name, 0, 25));
            }
        } catch (\Exception $e) {
            $failed++;
            $errors[] = "💥 {$document->name}: {$e->getMessage()}";
            $bar->setMessage("💥 " . substr($document->name, 0, 25));
            
            Log::error('Console extraction error', [
                'document_id' => $document->id,
                'error' => $e->getMessage()
            ]);
        }
        
        $bar->advance();
    }

    $bar->finish();
    $this->newLine(2);
    
    // Results
    $this->info("📊 EXTRACTION RESULTS:");
    $this->table(
        ['Status', 'Count', 'Percentage'],
        [
            ['Total Processed', $documents->count(), '100%'],
            ['✅ Successful', $successful, $documents->count() > 0 ? round(($successful/$documents->count())*100, 1).'%' : '0%'],
            ['❌ Failed', $failed, $documents->count() > 0 ? round(($failed/$documents->count())*100, 1).'%' : '0%']
        ]
    );
    
    if (!empty($errors)) {
        $this->newLine();
        $this->error('❌ ERRORS (showing first 3):');
        foreach (array_slice($errors, 0, 3) as $error) {
            $this->line("  • " . substr($error, 0, 80));
        }
        if (count($errors) > 3) {
            $this->line("  ... and " . (count($errors) - 3) . " more errors");
        }
    }
    
    if ($successful > 0) {
        $this->newLine();
        $this->info("🎉 Successfully extracted content from {$successful} documents!");
        $this->info("💡 Search functionality now works with document content.");
        
        // Show sample extracted content
        $sampleDoc = Document::where('content_extraction_status', 'completed')
            ->whereNotNull('searchable_content')
            ->first();
            
        if ($sampleDoc) {
            $contentPreview = substr($sampleDoc->searchable_content, 0, 100);
            $keywordsCount = $sampleDoc->search_keywords ? count(explode(',', $sampleDoc->search_keywords)) : 0;
            
            $this->info("📝 Sample extracted content:");
            $this->line("   Document: {$sampleDoc->name}");
            $this->line("   Content: {$contentPreview}...");
            $this->line("   Keywords: {$keywordsCount}");
        }
    }
    
    return $successful > 0 ? 0 : 1;
    
})->purpose('Extract content from documents for search functionality');

Artisan::command('fix:check-status', function () {
    $this->info('📊 CONTENT EXTRACTION STATUS:');
    
    $stats = [
        'total' => Document::count(),
        'pending' => Document::where('content_extraction_status', 'pending')->count(),
        'completed' => Document::where('content_extraction_status', 'completed')->count(),
        'failed' => Document::where('content_extraction_status', 'failed')->count(),
        'with_content' => Document::whereNotNull('searchable_content')->count(),
        'with_keywords' => Document::whereNotNull('search_keywords')->count()
    ];
    
    $this->table(
        ['Metric', 'Count', 'Percentage'],
        [
            ['📄 Total Documents', $stats['total'], '100%'],
            ['⏳ Pending Extraction', $stats['pending'], $stats['total'] > 0 ? round(($stats['pending']/$stats['total'])*100, 1).'%' : '0%'],
            ['✅ Completed Extraction', $stats['completed'], $stats['total'] > 0 ? round(($stats['completed']/$stats['total'])*100, 1).'%' : '0%'],
            ['❌ Failed Extraction', $stats['failed'], $stats['total'] > 0 ? round(($stats['failed']/$stats['total'])*100, 1).'%' : '0%'],
            ['🔍 Has Searchable Content', $stats['with_content'], $stats['total'] > 0 ? round(($stats['with_content']/$stats['total'])*100, 1).'%' : '0%'],
            ['🏷️ Has Keywords', $stats['with_keywords'], $stats['total'] > 0 ? round(($stats['with_keywords']/$stats['total'])*100, 1).'%' : '0%']
        ]
    );
    
    if ($stats['pending'] > 0) {
        $this->newLine();
        $this->warn("⚠️  {$stats['pending']} documents need content extraction.");
        $this->info("💡 Run: php artisan fix:extract-content --limit=10");
    }
    
    if ($stats['failed'] > 0) {
        $this->newLine();
        $this->error("❌ {$stats['failed']} documents failed extraction.");
        $this->info("💡 Check logs or run: php artisan fix:test-single [ID]");
    }
    
    if ($stats['completed'] > 0) {
        $this->newLine();
        $this->info("✅ {$stats['completed']} documents ready for content search!");
    }
    
})->purpose('Check content extraction status');

Artisan::command('fix:test-single {id : Document ID to test}', function () {
    $id = $this->argument('id');
    
    try {
        $document = Document::findOrFail($id);
        
        $this->info("🧪 Testing extraction for document ID: {$id}");
        $this->info("📄 Document: {$document->name}");
        $this->info("📁 File: {$document->file_name}");
        $this->info("📍 Path: {$document->file_path}");
        
        // File checks
        $filePath = storage_path('app/public/' . $document->file_path);
        $fileExists = file_exists($filePath);
        $fileReadable = $fileExists && is_readable($filePath);
        $fileSize = $fileExists ? filesize($filePath) : 0;
        
        $this->table(
            ['Check', 'Result'],
            [
                ['File path set', $document->file_path ? '✅ Yes' : '❌ No'],
                ['File exists', $fileExists ? '✅ Yes' : '❌ No'],
                ['File readable', $fileReadable ? '✅ Yes' : '❌ No'],
                ['File size', $fileSize > 0 ? "✅ {$fileSize} bytes" : '❌ 0 bytes'],
                ['PDF Parser available', class_exists('\Smalot\PdfParser\Parser') ? '✅ Yes' : '❌ No']
            ]
        );
        
        if (!$fileReadable) {
            $this->error('❌ Cannot proceed - file is not readable');
            return 1;
        }
        
        // Reset status for clean test
        $document->update([
            'content_extraction_status' => 'pending',
            'extraction_error' => null,
            'searchable_content' => null,
            'search_keywords' => null
        ]);
        
        $this->info("🔄 Starting extraction...");
        
        $startTime = microtime(true);
        $result = $document->extractFileContent();
        $endTime = microtime(true);
        
        $executionTime = round($endTime - $startTime, 2);
        
        if ($result) {
            $this->info("✅ Extraction successful in {$executionTime} seconds!");
            
            $document->refresh();
            
            $this->table(
                ['Result', 'Value'],
                [
                    ['Status', $document->content_extraction_status],
                    ['Content Length', strlen($document->searchable_content ?? '')],
                    ['Keywords Count', $document->search_keywords ? count(explode(',', $document->search_keywords)) : 0],
                    ['Priority Score', $document->search_priority_score ?? 'N/A'],
                    ['Execution Time', "{$executionTime}s"]
                ]
            );
            
            // Show content preview
            if ($document->searchable_content) {
                $preview = substr($document->searchable_content, 0, 200);
                $this->info("📝 Content Preview:");
                $this->line("   {$preview}...");
            }
            
            // Show keywords preview
            if ($document->search_keywords) {
                $keywords = explode(',', $document->search_keywords);
                $keywordPreview = implode(', ', array_slice($keywords, 0, 10));
                $this->info("🏷️ Keywords Preview:");
                $this->line("   {$keywordPreview}...");
            }
            
        } else {
            $this->error("❌ Extraction failed in {$executionTime} seconds");
            $this->error("Error: " . ($document->extraction_error ?? 'Unknown error'));
        }
        
    } catch (\Exception $e) {
        $this->error("💥 Exception: " . $e->getMessage());
        $this->error("Line: " . $e->getLine());
        $this->error("File: " . $e->getFile());
        return 1;
    }
    
    return 0;
    
})->purpose('Test extraction for a single document');

Artisan::command('fix:test-parser', function () {
    $this->info('🔍 Testing PDF Parser Setup...');
    
    // Component tests
    $tests = [
        'Smalot PDF Parser' => class_exists('\Smalot\PdfParser\Parser'),
        'ZipArchive (for DOCX)' => class_exists('\ZipArchive'),
        'Storage Facade' => class_exists('\Illuminate\Support\Facades\Storage'),
        'Document Model' => class_exists('\App\Models\Document')
    ];
    
    $this->table(
        ['Component', 'Status'],
        collect($tests)->map(fn($available, $name) => [
            $name, 
            $available ? '✅ Available' : '❌ Missing'
        ])->toArray()
    );
    
    // Find a test document
    $testDoc = Document::whereNotNull('file_path')
        ->where('file_name', 'like', '%.pdf')
        ->first();
    
    if (!$testDoc) {
        $this->warn('⚠️  No PDF documents found for testing');
        return 0;
    }
    
    $this->newLine();
    $this->info("🧪 Testing with: {$testDoc->name}");
    
    $filePath = storage_path('app/public/' . $testDoc->file_path);
    
    if (!file_exists($filePath)) {
        $this->error("❌ Test file not found: {$filePath}");
        return 1;
    }
    
    // Test PDF parsing
    try {
        if (class_exists('\Smalot\PdfParser\Parser')) {
            $parser = new \Smalot\PdfParser\Parser();
            $pdf = $parser->parseFile($filePath);
            $text = $pdf->getText();
            
            $this->info("✅ PDF parsing successful!");
            $this->info("   Extracted text length: " . strlen($text));
            $this->info("   Preview: " . substr(trim($text), 0, 100) . "...");
        }
    } catch (\Exception $e) {
        $this->error("❌ PDF parsing failed: " . $e->getMessage());
    }
    
})->purpose('Test PDF parser functionality');
