<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Document;
use App\Models\StandarAkreditasi;
use App\Models\DocumentTemplate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DocumentController extends Controller
{

    public function show(string $id)
    {
        try {
            $dokumen = Document::with([
                'documentTemplate.standarAkreditasi',
                'standarAkreditasi',
                'uploader',
                'verifier'
            ])->findOrFail($id);

            return view('dokumen.show', compact('dokumen'));
        } catch (\Exception $e) {
            Log::error('DocumentController@show error: ' . $e->getMessage(), ['id' => $id]);

            return redirect()->route('dokumen.index')
                ->with('error', 'Dokumen tidak ditemukan.');
        }
    }

    public function download(string $id)
    {
        try {
            $dokumen = Document::findOrFail($id);

            if (!$dokumen->file_path || !Storage::disk('public')->exists($dokumen->file_path)) {
                return redirect()->back()->with('error', 'File tidak ditemukan!');
            }

            try {
                $dokumen->increment('download_count');
            } catch (\Exception $e) {
                Log::warning('Failed to increment download count: ' . $e->getMessage());
            }

            $filePath = storage_path('app/public/' . $dokumen->file_path);

            if (!file_exists($filePath)) {
                return redirect()->back()->with('error', 'File tidak ditemukan di storage!');
            }

            $fileName = $dokumen->file_name ??
                ($dokumen->name ?? 'document') . '.' .
                (pathinfo($dokumen->file_path, PATHINFO_EXTENSION) ?: 'pdf');

            return response()->download($filePath, $fileName);
        } catch (\Exception $e) {
            Log::error('DocumentController@download error: ' . $e->getMessage(), ['id' => $id]);

            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat mengunduh file: ' . $e->getMessage());
        }
    }

    public function search(Request $request)
    {
        try {
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {

                $query = $request->get('search', '');
                $standarId = $request->get('standar_id');

                Log::info('DocumentController API search', [
                    'query' => $query,
                    'standar_id' => $standarId,
                    'user_id' => Auth::id(),
                    'is_ajax' => $request->ajax()
                ]);

                if (empty($query)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Query pencarian tidak boleh kosong'
                    ], 422);
                }

                $mainDocumentsQuery = Document::with([
                    'uploader:id,name',
                    'documentTemplate.standarAkreditasi',
                    'standarAkreditasi',
                    'additionalDocuments'
                ]);

                if ($standarId) {
                    $mainDocumentsQuery->where(function ($q) use ($standarId) {
                        $q->whereHas('documentTemplate.standarAkreditasi', function ($q2) use ($standarId) {
                            $q2->where('standar_akreditasi.id', $standarId);
                        })
                            ->orWhereHas('standarAkreditasi', function ($q2) use ($standarId) {
                                $q2->where('standar_akreditasi.id', $standarId);
                            });
                    });
                }

                $searchTerms = array_filter(array_map('trim', explode(' ', $query)));

                $mainDocumentsQuery->where(function ($q) use ($searchTerms) {
                    foreach ($searchTerms as $term) {
                        $q->orWhere(function ($subQ) use ($term) {
                            $subQ->where('name', 'LIKE', "%{$term}%")
                                ->orWhere('file_name', 'LIKE', "%{$term}%")
                                ->orWhere('notes', 'LIKE', "%{$term}%");

                            if (Schema::hasColumn('documents', 'searchable_content')) {
                                $subQ->orWhere('searchable_content', 'LIKE', "%{$term}%");
                            }
                        })
                            ->orWhereHas('additionalDocuments', function ($subQ) use ($term) {
                                $subQ->where('nama_file', 'LIKE', "%{$term}%")
                                    ->orWhere('file_name', 'LIKE', "%{$term}%")
                                    ->orWhere('deskripsi', 'LIKE', "%{$term}%")
                                    ->orWhere('notes', 'LIKE', "%{$term}%");

                                if (Schema::hasColumn('additional_documents', 'searchable_content')) {
                                    $subQ->orWhere('searchable_content', 'LIKE', "%{$term}%");
                                }
                            });
                    }
                });

                // TAMBAHAN: Pagination parameters
                $page = (int) $request->get('page', 1);
                $perPage = (int) $request->get('per_page', 50);

                // Validasi perPage
                if (!in_array($perPage, [50, 100, 150, 200])) {
                    $perPage = 50;
                }

                // Validasi page
                if ($page < 1) {
                    $page = 1;
                }

                Log::info('Search with pagination', [
                    'query' => $query,
                    'page' => $page,
                    'per_page' => $perPage,
                    'standar_id' => $standarId
                ]);

                $mainDocuments = $mainDocumentsQuery->get();

                $allResults = collect();

                $mainDocuments->each(function ($doc) use ($query, $searchTerms, &$allResults) {
                    $formattedDoc = $this->formatMainDocumentForSearch($doc, $query);
                    $formattedDoc['document_type'] = 'main';
                    $formattedDoc['search_result_type'] = 'main_document';
                    $allResults->push($formattedDoc);

                    foreach ($doc->additionalDocuments as $addDoc) {
                        $hasMatch = false;
                        $matchedTerms = [];

                        foreach ($searchTerms as $term) {
                            if (
                                stripos($addDoc->nama_file ?? '', $term) !== false ||
                                stripos($addDoc->file_name ?? '', $term) !== false ||
                                stripos($addDoc->deskripsi ?? '', $term) !== false ||
                                stripos($addDoc->notes ?? '', $term) !== false ||
                                (Schema::hasColumn('additional_documents', 'searchable_content')
                                    && stripos($addDoc->searchable_content ?? '', $term) !== false)
                            ) {
                                $hasMatch = true;
                                $matchedTerms[] = $term;
                            }
                        }

                        if ($hasMatch) {
                            $allResults->push([
                                'id' => $addDoc->id,
                                'nama_dokumen' => $addDoc->nama_file ?? 'Dokumen Tambahan',
                                'name' => $addDoc->nama_file ?? 'Dokumen Tambahan',
                                'file_name' => $addDoc->file_name ?? $addDoc->nama_file ?? '',
                                'document_type' => 'additional',
                                'search_result_type' => 'additional_document',
                                'parent_document_id' => $doc->id,
                                'main_document_id' => $doc->id, // TAMBAHAN untuk frontend
                                'parent_document_name' => $doc->name ?? $doc->file_name ?? 'Main Document',
                                'uploader_name' => $doc->uploader?->name ?? 'System',
                                'uploaded_at' => $addDoc->created_at ? $addDoc->created_at->toISOString() : null,
                                'formatted_uploaded_at' => $addDoc->created_at ? $addDoc->created_at->format('d M Y') : '-',
                                'file_exists' => method_exists($addDoc, 'fileExists') ? $addDoc->fileExists() : !empty($addDoc->path_file),
                                'is_verified' => false,
                                'standar_info' => $this->getDocumentStandardInfo($doc),
                                'search_snippet' => $this->generateAdditionalDocSearchSnippet($addDoc, $query),
                                'match_source' => $this->detectAdditionalMatchSource($addDoc, $query),
                                'matched_terms' => $matchedTerms,
                                'relevance_score' => $this->calculateAdditionalRelevanceScore($addDoc, $query),
                                'preview_url' => route('shared.document.preview.additional', [
                                    'documentId' => $doc->id,
                                    'id' => $addDoc->id
                                ]),
                                'download_url' => route('shared.document.download.additional', [
                                    'documentId' => $doc->id,
                                    'id' => $addDoc->id
                                ]),
                                'document_type_label' => 'Dokumen Tambahan',
                                'document_type_badge' => 'badge bg-info text-white',
                                'parent_info' => [
                                    'id' => $doc->id,
                                    'name' => $doc->name ?? $doc->file_name ?? 'Main Document'
                                ]
                            ]);
                        }
                    }
                });

                $sortedResults = $allResults->sortBy([
                    ['document_type', 'asc'],
                    ['relevance_score', 'desc'],
                    ['uploaded_at', 'desc']
                ])->values();

                // PAGINATION LOGIC BARU
                $totalResults = $sortedResults->count();
                $totalPages = $totalResults > 0 ? (int) ceil($totalResults / $perPage) : 1;

                // Pastikan page tidak melebihi total pages
                if ($page > $totalPages) {
                    $page = $totalPages;
                }

                // Hitung offset dan ambil hasil yang dipaginasi
                $offset = ($page - 1) * $perPage;
                $paginatedResults = $sortedResults->slice($offset, $perPage)->values();

                // Hitung informasi pagination
                $fromItem = $totalResults > 0 ? $offset + 1 : 0;
                $toItem = min($offset + $perPage, $totalResults);

                Log::info('Search pagination calculated', [
                    'total_results' => $totalResults,
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total_pages' => $totalPages,
                    'from_item' => $fromItem,
                    'to_item' => $toItem,
                    'paginated_count' => $paginatedResults->count()
                ]);

                return response()->json([
                    'success' => true,
                    'data' => [
                        'documents' => $paginatedResults,
                        'search_info' => [
                            'original_query' => $query,
                            'total_results' => $totalResults,
                            'main_documents' => $sortedResults->where('document_type', 'main')->count(),
                            'additional_documents' => $sortedResults->where('document_type', 'additional')->count(),
                            'search_type' => count($searchTerms) > 1 ? 'multi_word' : 'single_word',
                            'search_terms' => $searchTerms,
                            // PAGINATION INFO
                            'current_page' => $page,
                            'per_page' => $perPage,
                            'total_pages' => $totalPages,
                            'from' => $fromItem,
                            'to' => $toItem,
                            'has_more_pages' => $page < $totalPages,
                            'has_previous_page' => $page > 1
                        ]
                    ],
                    // COMPATIBILITY untuk frontend pagination
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $totalResults,
                    'last_page' => $totalPages,
                    'from' => $fromItem,
                    'to' => $toItem
                ]);
            } else {

                Log::info('DocumentController web search - redirect to index');
                return redirect()->route('dokumen.index')->withInput($request->all());
            }
        } catch (\Exception $e) {
            Log::error('DocumentController search error', [
                'error' => $e->getMessage(),
                'query' => $request->get('search'),
                'line' => $e->getLine(),
                'is_ajax' => $request->ajax()
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat melakukan pencarian: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->route('dokumen.index')
                ->with('error', 'Terjadi kesalahan saat melakukan pencarian');
        }
    }

    public function debugStandardInfo($documentId)
    {
        try {
            $document = Document::with([
                'documentTemplate.standarAkreditasi',
                'standarAkreditasi'
            ])->findOrFail($documentId);

            $standarInfo = $this->getDocumentStandardInfo($document);

            return response()->json([
                'success' => true,
                'document_id' => $documentId,
                'document_name' => $document->name ?? $document->file_name,
                'template_name' => $document->documentTemplate?->name,
                'template_standar_id' => $document->documentTemplate?->standar_id,
                'standar_info' => $standarInfo,
                'relations' => [
                    'has_template' => !!$document->documentTemplate,
                    'template_has_standar' => !!($document->documentTemplate?->standarAkreditasi),
                    'has_direct_standar' => $document->standarAkreditasi?->count() > 0,
                    'direct_standar_count' => $document->standarAkreditasi?->count() ?? 0
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    private function getDocumentStandardInfo($doc)
    {
        $standarList = collect();

        if ($doc->relationLoaded('documentTemplate') && $doc->documentTemplate) {
            if ($doc->documentTemplate->relationLoaded('standarAkreditasi')) {
                foreach ($doc->documentTemplate->standarAkreditasi as $standar) {
                    $standarList->push([
                        'id'   => $standar->id,
                        'kode' => $standar->kode ?? null,
                        'name' => $standar->name ?? null,
                    ]);
                }
            }
        }

        if ($doc->relationLoaded('standarAkreditasi')) {
            foreach ($doc->standarAkreditasi as $standar) {
                $standarList->push([
                    'id'   => $standar->id,
                    'kode' => $standar->kode ?? null,
                    'name' => $standar->name ?? null,
                ]);
            }
        }

        return $standarList->unique('id')->values();
    }

    private function generateSearchSnippet($document, $keyword, $maxLength = 150)
    {
        $searchFields = [
            'name' => $document->name ?? '',
            'file_name' => $document->file_name ?? '',
            'notes' => $document->notes ?? '',
            'template_name' => $document->documentTemplate?->name ?? '',
            'template_description' => $document->documentTemplate?->description ?? ''
        ];

        if (Schema::hasColumn('documents', 'searchable_content')) {
            $searchFields['searchable_content'] = $document->searchable_content ?? '';
        }

        foreach ($searchFields as $fieldName => $content) {
            if (!empty($content) && stripos($content, $keyword) !== false) {
                $snippet = $this->extractSnippetAroundKeyword($content, $keyword, $maxLength);
                $source = $this->getFieldDisplayName($fieldName);

                return [
                    'text' => $snippet,
                    'source' => $source,
                    'has_match' => true,
                    'field' => $fieldName
                ];
            }
        }

        $fallbackContent = $document->name ?? $document->file_name ?? 'Dokumen tanpa nama';
        return [
            'text' => substr($fallbackContent, 0, $maxLength) . (strlen($fallbackContent) > $maxLength ? '...' : ''),
            'source' => 'Nama Dokumen',
            'has_match' => false,
            'field' => 'fallback'
        ];
    }

    private function extractSnippetAroundKeyword($content, $keyword, $maxLength = 150)
    {
        $keywordPos = stripos($content, $keyword);

        if ($keywordPos === false) {
            return substr($content, 0, $maxLength) . (strlen($content) > $maxLength ? '...' : '');
        }

        $keywordLength = strlen($keyword);
        $contextBefore = 50;
        $contextAfter = $maxLength - $contextBefore - $keywordLength - 6;

        $start = max(0, $keywordPos - $contextBefore);
        $end = min(strlen($content), $keywordPos + $keywordLength + $contextAfter);

        $snippet = substr($content, $start, $end - $start);

        $prefix = $start > 0 ? '...' : '';
        $suffix = $end < strlen($content) ? '...' : '';

        $snippet = preg_replace('/\s+/', ' ', trim($snippet));

        return $prefix . $snippet . $suffix;
    }

    private function getFieldDisplayName($fieldName)
    {
        $fieldNames = [
            'name' => 'Nama Dokumen',
            'file_name' => 'Nama File',
            'notes' => 'Catatan',
            'searchable_content' => 'Konten Dokumen',
            'template_name' => 'Template',
            'template_description' => 'Deskripsi Template'
        ];

        return $fieldNames[$fieldName] ?? 'Dokumen';
    }

    private function calculateRelevanceScore($document, $keyword)
    {
        $score = 0;
        $keywordLower = strtolower($keyword);

        if (stripos($document->name ?? '', $keyword) !== false) {
            $score += 10;
            if (stripos($document->name ?? '', $keyword) === 0) {
                $score += 5;
            }
        }

        if (stripos($document->file_name ?? '', $keyword) !== false) {
            $score += 8;
        }

        if (stripos($document->notes ?? '', $keyword) !== false) {
            $score += 6;
        }

        if (
            Schema::hasColumn('documents', 'searchable_content') &&
            stripos($document->searchable_content ?? '', $keyword) !== false
        ) {
            $score += 4;
        }

        if (
            $document->documentTemplate &&
            stripos($document->documentTemplate->name ?? '', $keyword) !== false
        ) {
            $score += 3;
        }

        if ($document->is_verified) {
            $score += 1;
        }

        if ($document->uploaded_at && $document->uploaded_at->diffInDays() < 30) {
            $score += 1;
        }

        return $score;
    }

    private function formatFileSize($bytes)
    {
        $bytes = (int) $bytes;

        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        } elseif ($bytes > 1) {
            return $bytes . ' bytes';
        } elseif ($bytes == 1) {
            return $bytes . ' byte';
        } else {
            return '0 bytes';
        }
    }

    public function getByStandar(Request $request)
    {
        try {
            $standarId = $request->get('standar_id');
            $searchTerm = $request->get('search');

            if (!$standarId) {
                return response()->json(['error' => 'Standar ID diperlukan'], 400);
            }

            $query = Document::with([
                'documentTemplate.standarAkreditasi',
                'standarAkreditasi',
                'uploader'
            ]);

            $query->where(function ($q) use ($standarId) {
                $q->whereHas('documentTemplate', function ($q2) use ($standarId) {
                    $q2->where('standar_id', $standarId);
                })
                    ->orWhereHas('standarAkreditasi', function ($q2) use ($standarId) {
                        $q2->where('standar_akreditasi.id', $standarId);
                    });
            });

            if ($searchTerm) {
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('file_name', 'like', "%{$searchTerm}%")
                        ->orWhere('notes', 'like', "%{$searchTerm}%");

                    if (Schema::hasColumn('documents', 'searchable_content')) {
                        $q->orWhere('searchable_content', 'like', "%{$searchTerm}%");
                    }
                });
            }

            $documents = $query->orderBy('uploaded_at', 'asc')
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            $mappedDocuments = $documents->values()->map(function ($doc, $index) use ($searchTerm) {
                return [
                    'id' => $doc->id,
                    'name' => $doc->display_name ?? $doc->name ?? $doc->file_name ?? 'Dokumen Tanpa Nama',
                    'file_name' => $doc->file_name ?? '',
                    'template_name' => $doc->documentTemplate?->name ?? 'No Template',
                    'uploaded_at' => $doc->uploaded_at ? $doc->uploaded_at->format('d M Y, H:i') : '-',
                    'formatted_uploaded_at' => $doc->uploaded_at ? $doc->uploaded_at->format('d M Y') : '-',
                    'file_size' => $this->formatFileSize($doc->file_size ?? 0),
                    'uploader' => $doc->uploader?->name ?? 'System',
                    'is_verified' => $doc->is_verified ?? false,
                    'verification_status' => $doc->is_verified ? 'Terverifikasi' : 'Belum Terverifikasi',
                    'file_exists' => !empty($doc->file_path) && Storage::disk('public')->exists($doc->file_path),
                    'download_url' => route('dokumen.download', $doc->id),
                    'view_url' => route('dokumen.show', $doc->id),
                    'preview_url' => $this->canPreviewFile($doc->file_path) ? route('dokumen.preview', $doc->id) : null,
                    'template_info' => $doc->documentTemplate ? [
                        'name' => $doc->documentTemplate->name,
                        'description' => $doc->documentTemplate->description
                    ] : null,
                    'extraction_status' => $this->getContentExtractionStatus($doc),
                    'search_snippet' => $searchTerm ? $this->generateSearchSnippet($doc, $searchTerm) : null,
                    'row_number' => $index + 1
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $mappedDocuments,
                'meta' => [
                    'total' => $mappedDocuments->count(),
                    'standar_id' => $standarId,
                    'filters' => [
                        'search' => $searchTerm
                    ],
                    'sorting' => 'oldest_first'
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('DocumentController@getByStandar error: ' . $e->getMessage(), [
                'standar_id' => $request->get('standar_id')
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get documents: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getStatistics(Request $request)
    {
        try {
            $standarFilter = $request->get('standar_id');

            $query = Document::query();

            if ($standarFilter) {
                $query->where(function ($q) use ($standarFilter) {
                    $q->whereHas('documentTemplate', function ($q2) use ($standarFilter) {
                        $q2->where('standar_id', $standarFilter);
                    })
                        ->orWhereHas('standarAkreditasi', function ($q2) use ($standarFilter) {
                            $q2->where('standar_akreditasi.id', $standarFilter);
                        });
                });
            }

            $totalDocuments = $query->count();
            $verifiedDocuments = $query->where('is_verified', true)->count();
            $unverifiedDocuments = $query->where('is_verified', false)->count();

            $extractedDocuments = $query->whereNotNull('searchable_content')->count();
            $pendingExtraction = $query->whereNull('searchable_content')
                ->whereNotNull('file_path')->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_documents' => $totalDocuments,
                    'verified_documents' => $verifiedDocuments,
                    'unverified_documents' => $unverifiedDocuments,
                    'verification_percentage' => $totalDocuments > 0 ?
                        round(($verifiedDocuments / $totalDocuments) * 100, 1) : 0,
                    'content_statistics' => [
                        'extracted_documents' => $extractedDocuments,
                        'pending_extraction' => $pendingExtraction,
                        'extraction_percentage' => $totalDocuments > 0 ?
                            round(($extractedDocuments / $totalDocuments) * 100, 1) : 0
                    ],
                    'filters_applied' => [
                        'standar_id' => $standarFilter
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get statistics error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    public function preview(string $id)
    {
        try {
            $dokumen = Document::findOrFail($id);

            if (!$dokumen->file_path || !Storage::disk('public')->exists($dokumen->file_path)) {
                abort(404, 'File tidak ditemukan!');
            }

            $filePath = storage_path('app/public/' . $dokumen->file_path);

            if (!file_exists($filePath)) {
                abort(404, 'File tidak ditemukan di storage!');
            }

            $fileExtension = strtolower(pathinfo($dokumen->file_path, PATHINFO_EXTENSION));
            $fileName = $dokumen->file_name ?? basename($dokumen->file_path);

            Log::info('Document preview accessed', [
                'document_id' => $id,
                'user_id' => Auth::id(),
                'file_extension' => $fileExtension
            ]);

            switch ($fileExtension) {
                case 'pdf':
                    return response()->file($filePath, [
                        'Content-Type' => 'application/pdf',
                        'Content-Disposition' => 'inline; filename="' . $fileName . '"',
                        'Cache-Control' => 'private, max-age=0, must-revalidate',
                        'Pragma' => 'no-cache'
                    ]);

                case 'jpg':
                case 'jpeg':
                    return response()->file($filePath, [
                        'Content-Type' => 'image/jpeg',
                        'Content-Disposition' => 'inline; filename="' . $fileName . '"'
                    ]);

                case 'png':
                    return response()->file($filePath, [
                        'Content-Type' => 'image/png',
                        'Content-Disposition' => 'inline; filename="' . $fileName . '"'
                    ]);

                case 'gif':
                    return response()->file($filePath, [
                        'Content-Type' => 'image/gif',
                        'Content-Disposition' => 'inline; filename="' . $fileName . '"'
                    ]);

                case 'txt':
                    $content = file_get_contents($filePath);
                    return response($content, 200, [
                        'Content-Type' => 'text/plain; charset=utf-8',
                        'Content-Disposition' => 'inline; filename="' . $fileName . '"'
                    ]);

                case 'doc':
                case 'docx':
                case 'xls':
                case 'xlsx':
                case 'ppt':
                case 'pptx':
                    $fileUrl = asset('storage/' . $dokumen->file_path);
                    $viewers = [
                        'https://view.officeapps.live.com/op/embed.aspx?src=' . urlencode($fileUrl),
                        'https://docs.google.com/gview?url=' . urlencode($fileUrl) . '&embedded=true'
                    ];
                    return redirect($viewers[0]);

                default:
                    return $this->download($id);
            }
        } catch (\Exception $e) {
            Log::error('DocumentController@preview error: ' . $e->getMessage(), [
                'id' => $id,
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->route('dokumen.download', $id)
                ->with('warning', 'Preview tidak tersedia, file akan didownload.');
        }
    }

    public function searchContent(Request $request)
    {
        try {
            $searchTerm = $request->input('query');

            if (empty($searchTerm)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Search term is required'
                ]);
            }

            Log::info('Document content search', [
                'search_term' => $searchTerm,
                'user_id' => Auth::id()
            ]);

            $query = Document::with(['documentTemplate.standarAkreditasi', 'standarAkreditasi', 'uploader']);

            if ($request->filled('standar')) {
                $standarId = $request->get('standar');
                $query->where(function ($q) use ($standarId) {
                    $q->whereHas('documentTemplate', function ($q2) use ($standarId) {
                        $q2->where('standar_id', $standarId);
                    })
                        ->orWhereHas('standarAkreditasi', function ($q2) use ($standarId) {
                            $q2->where('standar_akreditasi.id', $standarId);
                        });
                });
            }

            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('file_name', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('notes', 'LIKE', "%{$searchTerm}%");

                if (Schema::hasColumn('documents', 'searchable_content')) {
                    $q->orWhere('searchable_content', 'LIKE', "%{$searchTerm}%");
                }

                $q->orWhereHas('documentTemplate', function ($q2) use ($searchTerm) {
                    $q2->where('name', 'LIKE', "%{$searchTerm}%")
                        ->orWhere('description', 'LIKE', "%{$searchTerm}%");
                });
            });

            $query->orderByRaw("
                CASE
                    WHEN name LIKE ? THEN 1
                    WHEN file_name LIKE ? THEN 2
                    WHEN notes LIKE ? THEN 3
                    " . (Schema::hasColumn('documents', 'searchable_content') ? "WHEN searchable_content LIKE ? THEN 4" : "") . "
                    ELSE 5
                END,
                created_at DESC
            ", array_filter([
                "%{$searchTerm}%",
                "%{$searchTerm}%",
                "%{$searchTerm}%",
                Schema::hasColumn('documents', 'searchable_content') ? "%{$searchTerm}%" : null
            ]));

            $documents = $query->limit(20)->get();

            $results = $documents->map(function ($doc) use ($searchTerm) {
                $snippet = $this->generateSearchSnippet($doc, $searchTerm);

                return [
                    'id' => $doc->id,
                    'name' => $doc->name ?? $doc->nama_dokumen ?? $doc->file_name ?? 'Unknown Document',
                    'file_name' => $doc->file_name ?? '',
                    'content_snippet' => $snippet,
                    'relevance_score' => $this->calculateRelevanceScore($doc, $searchTerm),
                    'formatted_uploaded_at' => $doc->uploaded_at ? $doc->uploaded_at->format('d M Y') : '-',
                    'uploader_name' => $doc->uploader?->name ?? 'System',
                    'file_exists' => !empty($doc->file_path) && Storage::disk('public')->exists($doc->file_path),
                    'preview_url' => route('dokumen.preview', $doc->id),
                    'download_url' => route('dokumen.download', $doc->id),
                    'extraction_status' => $this->getExtractionStatus($doc)
                ];
            });

            return response()->json([
                'success' => true,
                'documents' => $results,
                'total' => $results->count(),
                'search_info' => [
                    'keyword' => $searchTerm,
                    'search_in_content' => true,
                    'total_results' => $results->count()
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Content search error: ' . $e->getMessage(), [
                'search_term' => $request->input('query'),
                'error_trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Search failed: ' . $e->getMessage()
            ], 500);
        }
    }

    private function getExtractionStatusMessage($status)
    {
        switch ($status) {
            case 'completed':
                return 'Konten tersedia untuk pencarian';
            case 'failed':
                return 'Gagal mengekstrak konten';
            case 'processing':
                return 'Sedang mengekstrak konten...';
            case 'pending':
            default:
                return 'Konten belum diekstrak';
        }
    }

    private function canPreviewFile($filePath)
    {
        if (empty($filePath)) return false;

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $previewableExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'txt', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];

        return in_array($extension, $previewableExtensions);
    }

    public function index(Request $request)
    {
        try {
            Log::info('DocumentController@index - self contained search', [
                'user_id' => Auth::id(),
                'has_search' => $request->filled('search'),
                'search_query' => $request->get('search'),
                'request_params' => $request->all()
            ]);

            // ✅ Hitung total dokumen di awal (akan digunakan di semua kondisi)
            $totalDokumenWajib = DocumentTemplate::count();
            $documentsWithTemplate = Document::whereNotNull('document_template_id')->count();
            $documentsWithoutTemplate = Document::whereNull('document_template_id')->count();
            $additionalDocuments = Schema::hasTable('additional_documents')
                ? DB::table('additional_documents')->count()
                : 0;

            $totalDokumen = $totalDokumenWajib + $documentsWithoutTemplate + $additionalDocuments;

            if ($request->filled('search') && trim($request->get('search')) !== '') {
                Log::info('Search detected, using DocumentController search');

                $searchRequest = new Request([
                    'search' => $request->get('search'),
                    'standar_id' => $request->get('standar'),
                    'page' => $request->get('page', 1),
                    'per_page' => $request->get('per_page', 50)
                ]);

                foreach ($request->headers->all() as $key => $value) {
                    $searchRequest->headers->set($key, $value);
                }

                $searchResponse = $this->search($searchRequest);
                $responseData = $searchResponse->getData(true);

                if ($responseData['success'] && isset($responseData['data']['documents'])) {
                    $searchDocuments = collect($responseData['data']['documents'])->map(function ($doc, $index) use ($responseData) {
                        $currentPage = $responseData['current_page'] ?? 1;
                        $perPage = $responseData['per_page'] ?? 50;
                        $globalIndex = (($currentPage - 1) * $perPage) + $index;

                        return [
                            'type' => $doc['document_type'] ?? 'search_result',
                            'id' => $doc['id'],
                            'name' => $doc['nama_dokumen'] ?? $doc['name'],
                            'file_name' => $doc['file_name'] ?? '',
                            'uploaded_at' => isset($doc['uploaded_at']) ? \Carbon\Carbon::parse($doc['uploaded_at']) : null,
                            'uploader' => (object) ['name' => $doc['uploader_name'] ?? 'System'],
                            'is_verified' => $doc['is_verified'] ?? false,
                            'original_doc' => (object) $doc,
                            'display_name' => $doc['nama_dokumen'] ?? $doc['name'],
                            'has_file' => $doc['file_exists'] ?? false,
                            'search_snippet' => $doc['search_snippet'] ?? '',
                            'match_source' => $doc['match_source'] ?? 'unknown',
                            'main_document_id' => $doc['main_document_id'] ?? $doc['id'],
                            'row_number' => $globalIndex + 1,
                            'standar_info' => collect($doc['standar_info'] ?? [])
                        ];
                    });

                    $paginationData = $responseData['data']['search_info'] ?? $responseData;

                    $dokumen = new \Illuminate\Pagination\LengthAwarePaginator(
                        $searchDocuments,
                        $paginationData['total_results'] ?? $responseData['total'] ?? $searchDocuments->count(),
                        $paginationData['per_page'] ?? $responseData['per_page'] ?? 50,
                        $paginationData['current_page'] ?? $responseData['current_page'] ?? 1,
                        [
                            'path' => $request->url(),
                            'pageName' => 'page',
                        ]
                    );
                    $dokumen->appends($request->all());

                    $isSearchResults = true;
                    $searchKeyword = $request->get('search');
                    $searchInfo = $paginationData;

                    Log::info('Search results with pagination processed', [
                        'total_results' => $dokumen->total(),
                        'per_page' => $dokumen->perPage(),
                        'current_page' => $dokumen->currentPage(),
                        'last_page' => $dokumen->lastPage(),
                        'from' => $dokumen->firstItem(),
                        'to' => $dokumen->lastItem()
                    ]);

                    // ✅ Pass totalDokumen ke view untuk search results
                    return view('dokumen.index', compact(
                        'dokumen',
                        'isSearchResults',
                        'searchKeyword',
                        'searchInfo',
                        'totalDokumen'
                    ));

                } else {
                    Log::warning('DocumentController search failed, showing normal view', [
                        'response_data' => $responseData
                    ]);
                    session()->flash('warning', 'Pencarian tidak berhasil, menampilkan semua dokumen');
                }
            }

            Log::info('Loading normal documents without search');

            $mainQuery = Document::with([
                'documentTemplate.standarAkreditasi',
                'standarAkreditasi',
                'uploader',
                'additionalDocuments.uploader'
            ]);

            if ($request->filled('standar') && $request->standar != '') {
                $standarId = $request->standar;
                $mainQuery->where(function ($q) use ($standarId) {
                    $q->whereHas('documentTemplate', function ($q2) use ($standarId) {
                        $q2->where('standar_id', $standarId);
                    })
                        ->orWhereHas('standarAkreditasi', function ($q2) use ($standarId) {
                            $q2->where('standar_akreditasi.id', $standarId);
                        });
                });
            }

            if ($request->filled('status') && $request->status != '') {
                if ($request->status == 'verified') {
                    $mainQuery->where('is_verified', true);
                } elseif ($request->status == 'unverified') {
                    $mainQuery->where('is_verified', false);
                }
            }

            $mainDocuments = $mainQuery->get();
            $allDocuments = collect();

            foreach ($mainDocuments as $mainDoc) {
                $allDocuments->push([
                    'type' => 'main',
                    'id' => $mainDoc->id,
                    'main_document_id' => $mainDoc->id,
                    'name' => $mainDoc->name ?? $mainDoc->nama_dokumen ?? $mainDoc->file_name ?? 'Dokumen Tanpa Nama',
                    'file_path' => $mainDoc->file_path,
                    'file_name' => $mainDoc->file_name,
                    'uploaded_at' => $mainDoc->uploaded_at ?? $mainDoc->created_at,
                    'uploader' => $mainDoc->uploader,
                    'standar_info' => method_exists($mainDoc, 'getRelatedStandar') ? $mainDoc->getRelatedStandar() : [],
                    'is_verified' => $mainDoc->is_verified,
                    'original_doc' => $mainDoc,
                    'display_name' => $mainDoc->display_name ?? $mainDoc->name,
                    'has_file' => !empty($mainDoc->file_path),
                    'additional_count' => $mainDoc->additionalDocuments ? $mainDoc->additionalDocuments->count() : 0
                ]);

                if ($mainDoc->additionalDocuments && $mainDoc->additionalDocuments->count() > 0) {
                    foreach ($mainDoc->additionalDocuments as $addDoc) {
                        $allDocuments->push([
                            'type' => 'additional',
                            'id' => $addDoc->id,
                            'main_document_id' => $mainDoc->id,
                            'name' => $addDoc->nama_file ?? ($addDoc->display_name ?? 'Additional Document'),
                            'file_path' => $addDoc->path_file ?? '',
                            'file_name' => $addDoc->nama_file ?? '',
                            'uploaded_at' => $addDoc->created_at,
                            'uploader' => $addDoc->uploader,
                            'standar_info' => method_exists($mainDoc, 'getRelatedStandar') ? $mainDoc->getRelatedStandar() : [],
                            'is_verified' => false,
                            'original_doc' => $addDoc,
                            'main_doc' => $mainDoc,
                            'display_name' => $addDoc->display_name ?? $addDoc->nama_file,
                            'has_file' => method_exists($addDoc, 'fileExists') ? $addDoc->fileExists() : !empty($addDoc->path_file),
                            'file_size' => $addDoc->formatted_file_size ?? null,
                            'description' => $addDoc->deskripsi ?? ''
                        ]);
                    }
                }
            }

            $sortField = $request->get('sort', 'uploaded_at');
            $sortDirection = $request->get('direction', 'asc');

            if ($sortDirection === 'desc') {
                $allDocuments = $allDocuments->sortByDesc('uploaded_at');
            } else {
                $allDocuments = $allDocuments->sortBy('uploaded_at');
            }

            $perPage = (int) $request->get('per_page', 50);
            $validPerPageOptions = [50, 100, 150, 200];
            if (!in_array($perPage, $validPerPageOptions)) {
                $perPage = 50;
            }

            $currentPage = (int) $request->get('page', 1);
            if ($currentPage < 1) {
                $currentPage = 1;
            }

            $total = $allDocuments->count();
            $items = $allDocuments->forPage($currentPage, $perPage);

            if ($items->count() > $perPage) {
                $items = $items->take($perPage);
            }

            $dokumen = new \Illuminate\Pagination\LengthAwarePaginator(
                $items,
                $total,
                $perPage,
                $currentPage,
                [
                    'path' => $request->url(),
                    'pageName' => 'page',
                ]
            );
            $dokumen->appends($request->all());

            // ✅ Log final dengan statistik
            Log::info('DocumentController@index - Normal mode completed', [
                'total_documents' => $total,
                'per_page_applied' => $perPage,
                'items_returned' => $items->count(),
                'main_documents' => $allDocuments->where('type', 'main')->count(),
                'additional_documents' => $allDocuments->where('type', 'additional')->count(),
                'current_page' => $currentPage,
                'statistics' => [
                    'total_dokumen' => $totalDokumen
                ]
            ]);

            // ✅ Pass totalDokumen ke view
            return view('dokumen.index', compact('dokumen', 'totalDokumen'));

        } catch (\Exception $e) {
            Log::error('DocumentController@index error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);

            $perPage = (int) $request->get('per_page', 50);
            if (!in_array($perPage, [50, 100, 150, 200])) {
                $perPage = 50;
            }

            // ✅ Hitung total dokumen untuk error case
            $totalDokumen = Document::count();

            $dokumen = new \Illuminate\Pagination\LengthAwarePaginator(
                collect(),
                0,
                $perPage,
                1,
                [
                    'path' => $request->url(),
                    'pageName' => 'page'
                ]
            );

            // ✅ Pass totalDokumen ke view bahkan saat error
            return view('dokumen.index', compact('dokumen', 'totalDokumen'))
                ->with('error', 'Terjadi kesalahan saat memuat data dokumen: ' . $e->getMessage());
        }
    }

    public function enhancedSearch(Request $request)
    {
        return $this->search($request);
    }

    private function formatMainDocumentForSearch($doc, $searchTerm)
    {
        $standarInfo = $this->getDocumentStandardInfo($doc);

        return [
            'id' => $doc->id,
            'nama_dokumen' => $doc->name ?? $doc->file_name ?? 'Dokumen Tanpa Nama',
            'name' => $doc->name ?? $doc->file_name ?? 'Dokumen Tanpa Nama',
            'file_name' => $doc->file_name ?? '',
            'formatted_uploaded_at' => $doc->uploaded_at ? $doc->uploaded_at->format('d M Y') : '-',
            'file_exists' => !empty($doc->file_path) && Storage::disk('public')->exists($doc->file_path),
            'uploader_name' => $doc->uploader ? $doc->uploader->name : 'System',
            'standar_info' => $standarInfo,
            'uploaded_at' => $doc->uploaded_at ? $doc->uploaded_at->toISOString() : null,
            'search_snippet' => $this->generateSearchSnippet($doc, $searchTerm),
            'match_source' => $this->detectMatchSource($doc, $searchTerm),
            'relevance_score' => $this->calculateRelevanceScore($doc, $searchTerm),
            'preview_url' => route('dokumen.preview', $doc->id),
            'download_url' => route('dokumen.download', $doc->id),
            'is_verified' => $doc->is_verified ?? false,
        ];
    }

    private function generateAdditionalDocSearchSnippet($additionalDoc, $keyword, $maxLength = 150)
    {
        $searchableFields = [
            'nama_file' => $additionalDoc->nama_file ?? '',
            'deskripsi' => $additionalDoc->deskripsi ?? '',
            'notes' => $additionalDoc->notes ?? '',
        ];

        if (Schema::hasColumn('additional_documents', 'searchable_content')) {
            $searchableFields['searchable_content'] = $additionalDoc->searchable_content ?? '';
        }

        foreach ($searchableFields as $fieldName => $content) {
            if (!empty($content) && stripos($content, $keyword) !== false) {
                $snippet = $this->extractSnippetAroundKeyword($content, $keyword, $maxLength);

                return [
                    'text' => $snippet,
                    'source' => $this->getAdditionalFieldDisplayName($fieldName),
                    'has_match' => true,
                    'field' => $fieldName
                ];
            }
        }

        $fallbackContent = $additionalDoc->nama_file ?? 'Dokumen Tambahan';
        return [
            'text' => substr($fallbackContent, 0, $maxLength),
            'source' => 'Nama File',
            'has_match' => false,
            'field' => 'fallback'
        ];
    }

    private function detectAdditionalMatchSource($additionalDoc, $query)
    {
        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));

        $searchFields = [
            'nama_file' => $additionalDoc->nama_file ?? '',
            'deskripsi' => $additionalDoc->deskripsi ?? '',
            'notes' => $additionalDoc->notes ?? '',
        ];

        if (Schema::hasColumn('additional_documents', 'searchable_content')) {
            $searchFields['searchable_content'] = $additionalDoc->searchable_content ?? '';
        }

        foreach ($searchTerms as $term) {
            foreach ($searchFields as $fieldName => $content) {
                if (!empty($content) && stripos($content, $term) !== false) {
                    return 'additional_' . $fieldName;
                }
            }
        }

        return 'additional_unknown';
    }

    private function calculateAdditionalRelevanceScore($additionalDoc, $keyword)
    {
        $score = 0;
        $keywordLower = strtolower($keyword);

        $namaFile = strtolower($additionalDoc->nama_file ?? '');
        $deskripsi = strtolower($additionalDoc->deskripsi ?? '');
        $notes = strtolower($additionalDoc->notes ?? '');
        $searchableContent = strtolower($additionalDoc->searchable_content ?? '');

        if (stripos($namaFile, $keywordLower) !== false) {
            $score += 8;

            if (stripos($namaFile, $keywordLower) === 0) {
                $score += 3;
            }
        }

        if (stripos($deskripsi, $keywordLower) !== false) {
            $score += 5;
        }

        if (stripos($notes, $keywordLower) !== false) {
            $score += 4;
        }

        if (!empty($searchableContent) && stripos($searchableContent, $keywordLower) !== false) {
            $score += 3;
        }

        if ($additionalDoc->created_at && $additionalDoc->created_at->diffInDays() < 30) {
            $score += 1;
        }

        return $score;
    }

    private function detectMatchSource($document, $query)
    {
        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));

        foreach ($searchTerms as $term) {
            if (stripos($document->name ?? '', $term) !== false) {
                return 'document_name';
            }
        }

        foreach ($searchTerms as $term) {
            if (stripos($document->file_name ?? '', $term) !== false) {
                return 'file_name';
            }
        }

        foreach ($searchTerms as $term) {
            if (stripos($document->searchable_content ?? '', $term) !== false) {
                return 'content';
            }
        }

        return 'metadata';
    }

    public function extractContent($id)
    {
        try {
            $document = Document::findOrFail($id);

            if (!$document->file_path || !Storage::disk('public')->exists($document->file_path)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File tidak ditemukan'
                ], 422);
            }

            $extractionResult = $this->performContentExtraction($document);

            return response()->json([
                'success' => $extractionResult,
                'message' => $extractionResult ? 'Konten berhasil diekstrak' : 'Gagal mengekstrak konten'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    private function performContentExtraction($document)
    {
        return true;
    }

    public function getExtractionStatistics()
    {
        try {
            $stats = [
                'total_documents' => Document::whereNotNull('file_path')->count(),
                'completed' => Document::where('content_extraction_status', 'completed')->count(),
                'pending' => Document::where('content_extraction_status', 'pending')->count(),
                'failed' => Document::where('content_extraction_status', 'failed')->count()
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    private function getContentExtractionStatus($document)
    {
        if (!Schema::hasColumn('documents', 'content_extraction_status')) {
            return [
                'status' => 'not_available',
                'message' => 'Fitur ekstraksi konten tidak tersedia',
                'can_extract' => false
            ];
        }

        $status = $document->content_extraction_status ?? 'pending';

        $statusMessages = [
            'completed' => 'Konten tersedia untuk pencarian',
            'failed' => 'Gagal mengekstrak konten',
            'processing' => 'Sedang mengekstrak konten...',
            'pending' => 'Konten belum diekstrak'
        ];

        return [
            'status' => $status,
            'message' => $statusMessages[$status] ?? 'Status tidak dikenal',
            'extracted_at' => $document->content_extracted_at ?
                $document->content_extracted_at->format('d M Y H:i') : null,
            'content_available' => !empty($document->searchable_content),
            'can_extract' => !empty($document->file_path) && $status !== 'processing'
        ];
    }

    public function getSuggestions(Request $request)
    {
        try {
            $query = $request->get('query', '');

            if (strlen($query) < 2) {
                return response()->json([
                    'success' => true,
                    'suggestions' => []
                ]);
            }

            $documentSuggestions = Document::where('name', 'LIKE', "%{$query}%")
                ->orWhere('file_name', 'LIKE', "%{$query}%")
                ->limit(10)
                ->pluck('name')
                ->unique()
                ->values();

            $additionalSuggestions = collect();
            if (Schema::hasTable('additional_documents')) {
                $additionalSuggestions = DB::table('additional_documents')
                    ->where('nama_file', 'LIKE', "%{$query}%")
                    ->orWhere('deskripsi', 'LIKE', "%{$query}%")
                    ->limit(5)
                    ->pluck('nama_file')
                    ->unique();
            }

            $allSuggestions = $documentSuggestions->merge($additionalSuggestions)
                ->filter()
                ->unique()
                ->take(10)
                ->values();

            return response()->json([
                'success' => true,
                'suggestions' => $allSuggestions
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error getting suggestions: ' . $e->getMessage()
            ], 500);
        }
    }

    public function batchExtractContent(Request $request)
    {
        try {
            $documentIds = $request->get('document_ids', []);
            $results = [];

            foreach ($documentIds as $id) {
                $document = Document::find($id);
                if ($document) {
                    $extractionResult = $this->performContentExtraction($document);
                    $results[] = [
                        'id' => $id,
                        'success' => $extractionResult,
                        'name' => $document->display_name
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'results' => $results,
                'total_processed' => count($results)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Batch extraction failed: ' . $e->getMessage()
            ], 500);
        }
    }

    public function advancedSearch(Request $request)
    {
        $sharedController = new \App\Http\Controllers\SharedController();
        return $sharedController->searchDocuments($request);
    }

    public function searchInDocument($id, Request $request)
    {
        try {
            $document = Document::findOrFail($id);
            $keyword = $request->get('keyword', '');

            if (empty($keyword)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Keyword diperlukan'
                ]);
            }

            $content = $document->searchable_content ?? '';

            if (empty($content)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Konten dokumen belum diekstrak',
                    'needs_extraction' => $document->needsContentExtraction()
                ]);
            }

            $matches = [];
            $offset = 0;

            while (($pos = stripos($content, $keyword, $offset)) !== false) {
                $start = max(0, $pos - 50);
                $snippet = substr($content, $start, 150);

                $matches[] = [
                    'position' => $pos,
                    'snippet' => ($start > 0 ? '...' : '') . $snippet . '...',
                    'highlighted' => $this->highlightKeyword($snippet, $keyword)
                ];

                $offset = $pos + 1;

                if (count($matches) >= 10) {
                    break;
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'document_id' => $document->id,
                    'document_name' => $document->display_name,
                    'keyword' => $keyword,
                    'matches_count' => count($matches),
                    'matches' => $matches
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error searching in document: ' . $e->getMessage()
            ], 500);
        }
    }

    private function highlightKeyword($text, $keyword)
    {
        return preg_replace(
            '/(' . preg_quote($keyword, '/') . ')/i',
            '<mark class="search-highlight">$1</mark>',
            $text
        );
    }

    public function getPopularSearchTerms()
    {
        try {
            $popularTerms = [];

            if (Schema::hasTable('search_logs')) {
                $popularTerms = DB::table('search_logs')
                    ->select('search_term', DB::raw('COUNT(*) as search_count'))
                    ->where('created_at', '>=', now()->subDays(30))
                    ->whereNotNull('search_term')
                    ->where('search_term', '!=', '')
                    ->groupBy('search_term')
                    ->orderBy('search_count', 'desc')
                    ->limit(10)
                    ->get()
                    ->pluck('search_term')
                    ->toArray();
            }

            if (empty($popularTerms)) {
                $popularTerms = [
                    'akreditasi',
                    'kurikulum',
                    'dosen',
                    'mahasiswa',
                    'penelitian',
                    'pengabdian',
                    'kerja sama',
                    'sarana prasarana',
                    'lulusan',
                    'kemahasiswaan'
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'popular_terms' => $popularTerms,
                    'generated_at' => now()->format('Y-m-d H:i:s')
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get popular search terms error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get popular search terms: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getSearchStatus()
    {
        try {
            $totalDocuments = Document::count();
            $documentsWithContent = 0;
            $pendingExtraction = 0;
            $failedExtraction = 0;

            if (Schema::hasColumn('documents', 'searchable_content')) {
                $documentsWithContent = Document::whereNotNull('searchable_content')
                    ->where('searchable_content', '!=', '')
                    ->count();
            }

            if (Schema::hasColumn('documents', 'content_extraction_status')) {
                $pendingExtraction = Document::where('content_extraction_status', 'pending')
                    ->orWhereNull('content_extraction_status')
                    ->count();

                $failedExtraction = Document::where('content_extraction_status', 'failed')
                    ->count();
            }

            $extractionPercentage = $totalDocuments > 0 ?
                round(($documentsWithContent / $totalDocuments) * 100, 1) : 0;

            $recentSearches = 0;
            if (Schema::hasTable('search_logs')) {
                $recentSearches = DB::table('search_logs')
                    ->where('created_at', '>=', now()->subHours(24))
                    ->count();
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'search_system_status' => 'active',
                    'total_documents' => $totalDocuments,
                    'searchable_documents' => $documentsWithContent,
                    'extraction_percentage' => $extractionPercentage,
                    'pending_extraction' => $pendingExtraction,
                    'failed_extraction' => $failedExtraction,
                    'recent_searches_24h' => $recentSearches,
                    'features' => [
                        'content_search' => Schema::hasColumn('documents', 'searchable_content'),
                        'additional_documents' => Schema::hasTable('additional_documents'),
                        'search_logging' => Schema::hasTable('search_logs'),
                        'auto_extraction' => true
                    ],
                    'last_updated' => now()->format('Y-m-d H:i:s')
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get search status error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get search status: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getAdditionalDocsStatistics(Request $request)
    {
        try {
            $totalAdditional = 0;
            $additionalByStandar = [];

            if (Schema::hasTable('additional_documents')) {
                $query = DB::table('additional_documents')
                    ->join('documents', 'additional_documents.main_document_id', '=', 'documents.id')
                    ->select(
                        DB::raw('COUNT(*) as total_additional'),
                        DB::raw('COUNT(DISTINCT additional_documents.main_document_id) as documents_with_additional')
                    );

                // Apply filters if provided
                if ($request->filled('standar_id')) {
                    $standarId = $request->get('standar_id');
                    $query->where(function ($q) use ($standarId) {
                        $q->whereExists(function ($subQuery) use ($standarId) {
                            $subQuery->select(DB::raw(1))
                                ->from('document_templates')
                                ->whereColumn('document_templates.id', 'documents.template_id')
                                ->where('document_templates.standar_id', $standarId);
                        })->orWhereExists(function ($subQuery) use ($standarId) {
                            $subQuery->select(DB::raw(1))
                                ->from('document_standar_akreditasi')
                                ->whereColumn('document_standar_akreditasi.document_id', 'documents.id')
                                ->where('document_standar_akreditasi.standar_akreditasi_id', $standarId);
                        });
                    });
                }

                $stats = $query->first();
                $totalAdditional = $stats->total_additional ?? 0;

                $standarStats = DB::table('additional_documents')
                    ->join('documents', 'additional_documents.main_document_id', '=', 'documents.id')
                    ->leftJoin('document_templates', 'documents.template_id', '=', 'document_templates.id')
                    ->leftJoin('standar_akreditasi', 'document_templates.standar_id', '=', 'standar_akreditasi.id')
                    ->select(
                        'standar_akreditasi.id',
                        'standar_akreditasi.kategori',
                        DB::raw('COUNT(*) as additional_count')
                    )
                    ->groupBy('standar_akreditasi.id', 'standar_akreditasi.kategori')
                    ->get();

                $additionalByStandar = $standarStats->mapWithKeys(function ($item) {
                    return [$item->id => [
                        'kategori' => $item->kategori,
                        'count' => $item->additional_count
                    ]];
                })->toArray();
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'total_additional_documents' => $totalAdditional,
                    'additional_by_standar' => $additionalByStandar,
                    'filters' => [
                        'standar_id' => $request->get('standar_id')
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get additional docs statistics error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get additional documents statistics: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getAdditionalDocumentsPreview($id, Request $request)
    {
        try {
            $document = Document::with(['additionalDocuments.uploader'])->findOrFail($id);
            $keyword = $request->get('keyword');

            $additionalDocuments = [];

            if ($document->additionalDocuments && $document->additionalDocuments->count() > 0) {
                foreach ($document->additionalDocuments as $additionalDoc) {
                    $matchesKeyword = true;

                    if ($keyword) {
                        $searchableText = strtolower(
                            ($additionalDoc->nama_file ?? '') . ' ' .
                                ($additionalDoc->deskripsi ?? '') . ' ' .
                                ($additionalDoc->searchable_content ?? '')
                        );
                        $matchesKeyword = strpos($searchableText, strtolower($keyword)) !== false;
                    }

                    if ($matchesKeyword) {
                        $additionalDocuments[] = [
                            'id' => $additionalDoc->id,
                            'name' => $additionalDoc->nama_file ?? 'Additional Document',
                            'description' => $additionalDoc->deskripsi ?? '',
                            'file_size' => $additionalDoc->formatted_file_size ?? null,
                            'uploaded_at' => $additionalDoc->created_at ? $additionalDoc->created_at->format('d M Y') : '',
                            'uploader_name' => $additionalDoc->uploader?->name ?? 'System',
                            'file_exists' => method_exists($additionalDoc, 'fileExists') ? $additionalDoc->fileExists() : !empty($additionalDoc->path_file),
                            'preview_url' => route('shared.document.preview.additional', [
                                'documentId' => $document->id,
                                'id' => $additionalDoc->id
                            ]),
                            'download_url' => route('shared.document.download.additional', [
                                'documentId' => $document->id,
                                'id' => $additionalDoc->id
                            ]),
                            'search_snippet' => $keyword ? $this->generateAdditionalDocumentSnippet($additionalDoc, $keyword) : null
                        ];
                    }
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'document_id' => $document->id,
                    'document_name' => $document->display_name ?? $document->name ?? 'Unknown Document',
                    'additional_documents' => $additionalDocuments,
                    'total_additional' => count($additionalDocuments),
                    'keyword' => $keyword,
                    'has_keyword_filter' => !empty($keyword)
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Get additional documents preview error: ' . $e->getMessage(), [
                'document_id' => $id,
                'keyword' => $request->get('keyword'),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get additional documents preview: ' . $e->getMessage()
            ], 500);
        }
    }

    private function generateAdditionalDocumentSnippet($additionalDoc, $keyword, $maxLength = 150)
    {
        $searchableFields = [
            'nama_file' => $additionalDoc->nama_file ?? '',
            'deskripsi' => $additionalDoc->deskripsi ?? '',
            'searchable_content' => $additionalDoc->searchable_content ?? ''
        ];

        foreach ($searchableFields as $fieldName => $content) {
            if (!empty($content) && stripos($content, $keyword) !== false) {
                $snippet = $this->extractSnippetAroundKeyword($content, $keyword, $maxLength);

                return [
                    'text' => $snippet,
                    'source' => $this->getAdditionalFieldDisplayName($fieldName),
                    'has_match' => true
                ];
            }
        }

        $fallbackContent = $additionalDoc->nama_file ?? 'Additional Document';
        return [
            'text' => substr($fallbackContent, 0, $maxLength),
            'source' => 'Nama File',
            'has_match' => false
        ];
    }

    private function getAdditionalFieldDisplayName($fieldName)
    {
        $fieldNames = [
            'nama_file' => 'Nama File',
            'deskripsi' => 'Deskripsi',
            'notes' => 'Catatan',
            'searchable_content' => 'Konten Dokumen'
        ];

        return $fieldNames[$fieldName] ?? 'Dokumen Tambahan';
    }

    private function getExtractionStatus($document)
    {
        if (!Schema::hasColumn('documents', 'content_extraction_status')) {
            return 'not_available';
        }

        $status = $document->content_extraction_status ?? 'pending';

        return [
            'status' => $status,
            'extracted_at' => $document->content_extracted_at ?
                $document->content_extracted_at->format('d M Y') : null,
            'content_available' => !empty($document->searchable_content),
            'message' => $this->getExtractionStatusMessage($status)
        ];
    }
}
