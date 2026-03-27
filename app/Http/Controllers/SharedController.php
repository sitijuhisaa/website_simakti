<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\StandarAkreditasi;
use App\Models\Document;
use App\Models\DocumentTemplate;
use App\Models\TemplateStatus;
use Illuminate\Support\Str;

class SharedController extends Controller
{
    public function detailStandar($id, Request $request)
    {
        try {
            Log::info("=== ACCESSING STANDAR DETAIL ===", [
                'requested_id' => $id,
                'user_id' => Auth::id(),
            ]);

            if (!is_numeric($id) || $id <= 0) {
                Log::error("Invalid ID format", ['id' => $id]);
                return redirect()->route('dashboard')->with('error', 'ID Standar tidak valid: ' . $id);
            }

            $standar = StandarAkreditasi::with(['documentTemplates.documents.uploader'])->find($id);

            if (!$standar) {
                Log::error("Standar not found", ['id' => $id]);
                return redirect()->route('dashboard')->with('error', 'Standar tidak ditemukan dengan ID: ' . $id);
            }

            $standar->nama_standar = $standar->name ?? $this->formatKategoriName($standar->kategori);
            $standar->deskripsi = $standar->description ?? 'Tidak ada deskripsi';
            $standar->kategori_display = $this->formatKategoriName($standar->kategori);

            $documents = collect();
            $documentChecklist = [];
            $hasTemplates = $standar->documentTemplates->count() > 0;

            if ($hasTemplates) {
                // Create document checklist (untuk list dokumen wajib)
                $documentChecklist = $standar->documentTemplates->map(function ($template) {
                    $latestDocument = $template->documents()->latest('uploaded_at')->first();
                    $hasDocument = $latestDocument !== null;

                    return [
                        'id' => $template->id,
                        'nama_dokumen' => $template->name,
                        'deskripsi' => $template->description ?? '',
                        'is_required' => $template->is_required,
                        'is_uploaded' => $hasDocument,
                        'uploaded_at' => $latestDocument ? $latestDocument->uploaded_at : null,
                        'uploader_name' => $latestDocument ? $latestDocument->uploader_name : null,
                        'file_url' => $latestDocument ? $latestDocument->file_url : null,
                        'document_id' => $latestDocument ? $latestDocument->id : null,
                        'status' => [
                            'status' => $hasDocument ? 'checked' : 'unchecked',
                            'icon' => $hasDocument ? 'fas fa-check-circle text-success' : 'far fa-circle text-muted',
                            'text' => $hasDocument ? 'Sudah Upload' : 'Belum Upload',
                            'show_upload' => !$hasDocument,
                            'badge_class' => $hasDocument ? 'badge bg-success' : 'badge bg-warning'
                        ],
                        'upload_info' => [
                            'required_name' => pathinfo($template->file_name ?? '', PATHINFO_FILENAME),
                            'allowed_extensions' => [$template->file_extension ?? 'pdf'],
                            'full_name' => $template->file_name ?? ''
                        ]
                    ];
                })->toArray();

                $documentsQuery = Document::where(function ($query) use ($standar) {
                    // 1. Dokumen tambahan (additional) yang di-tag ke standar ini
                    $query->where(function($q) use ($standar) {
                        $q->where('document_type', 'additional')
                        ->whereHas('standarAkreditasi', function ($q2) use ($standar) {
                            $q2->where('standar_akreditasi.id', $standar->id);
                        });
                    })
                    // 2. ATAU dokumen template dari standar LAIN yang di-tag ke standar ini
                    ->orWhere(function($q) use ($standar) {
                        $q->where('document_type', 'template')
                        ->whereHas('standarAkreditasi', function ($q2) use ($standar) {
                            $q2->where('standar_akreditasi.id', $standar->id);
                        })
                        // PENTING: Template-nya harus BUKAN dari standar ini
                        ->whereHas('documentTemplate', function($q3) use ($standar) {
                            $q3->whereDoesntHave('standarAkreditasi', function($q4) use ($standar) {
                                $q4->where('standar_akreditasi.id', $standar->id);
                            });
                        });
                    });
                })->with(['uploader:id,name', 'documentTemplate']);

                $documents = $documentsQuery->orderBy('uploaded_at', 'asc')->get();

                // Map dokumen dengan informasi yang jelas
                $documents = $documents->values()->map(function($doc, $index) use ($standar) {
                    $doc->formatted_uploaded_at = $doc->formatted_uploaded_at;
                    $doc->file_exists = $doc->file_exists;
                    $doc->nama_dokumen = $doc->display_name;

                    // Label yang jelas untuk user
                    if ($doc->document_type === 'additional') {
                        $doc->document_type_label = 'Dokumen Tambahan';
                        $doc->document_type_badge = 'badge bg-info';
                    } else {
                        // Template dari standar lain
                        $doc->document_type_label = 'Dokumen dari Standar Lain';
                        $doc->document_type_badge = 'badge bg-warning';
                    }

                    $doc->row_number = $index + 1;
                    return $doc;
                });

                Log::info("Documents for table loaded", [
                    'standar_id' => $standar->id,
                    'total_documents' => $documents->count(),
                    'additional_docs' => $documents->where('document_type', 'additional')->count(),
                    'template_from_other_standar' => $documents->where('document_type', 'template')->count(),
                ]);
            }

            // Hitung statistik dengan benar
            $templateUploaded = $standar->documentTemplates->filter(function($template) {
                return $template->documents()->exists();
            })->count();

            $additionalDocuments = Document::where('document_type', 'additional')
                ->whereHas('standarAkreditasi', function ($q) use ($standar) {
                    $q->where('standar_akreditasi.id', $standar->id);
                })
                ->count();

            $totalUploaded = $templateUploaded + $additionalDocuments;
            $totalTemplates = $standar->documentTemplates->count();
            $totalExpected = $totalTemplates + $additionalDocuments;
            $percentage = $totalExpected > 0 ? round(($totalUploaded / $totalExpected) * 100, 2) : 0;

            $status = 'Belum Upload';
            $statusBadgeClass = 'badge bg-danger';

            if ($percentage == 100) {
                $status = 'Lengkap';
                $statusBadgeClass = 'badge bg-success';
            } elseif ($percentage >= 75) {
                $status = 'Hampir Lengkap';
                $statusBadgeClass = 'badge bg-info';
            } elseif ($percentage >= 50) {
                $status = 'Sebagian';
                $statusBadgeClass = 'badge bg-warning';
            } elseif ($percentage > 0) {
                $status = 'Mulai Upload';
                $statusBadgeClass = 'badge bg-secondary';
            }

            $statistik = [
                'total' => $totalTemplates,
                'uploaded' => $totalUploaded,
                'template_uploaded' => $templateUploaded,
                'additional_uploaded' => $additionalDocuments,
                'total_expected' => $totalExpected,
                'missing' => max(0, $totalExpected - $totalUploaded),
                'percentage' => $percentage,
                'status' => $status,
                'status_badge_class' => $statusBadgeClass,
            ];

            Log::info("Statistics calculated", $statistik);

            return view('user.standar-detail', compact(
                'standar',
                'documents',
                'statistik',
                'hasTemplates',
                'documentChecklist'
            ));

        } catch (\Exception $e) {
            Log::error('=== STANDAR DETAIL ERROR ===', [
                'error_message' => $e->getMessage(),
                'standar_id' => $id,
            ]);

            return redirect()->route('dashboard')->with('error', 'Terjadi kesalahan saat mengakses standar: ' . $e->getMessage());
        }
    }

    private function formatKategoriName($kategori)
    {
        if (!$kategori) return 'Standar';

        if (is_numeric($kategori)) {
            return "Standar {$kategori}";
        }

        if (stripos($kategori, 'standar') !== false) {
            return $kategori;
        }

        $formatted = str_replace('_', ' ', ucwords(strtolower($kategori), '_'));

        if (stripos($formatted, 'standar') === false) {
            return "Standar {$formatted}";
        }

        return $formatted;
    }

    public function getDocuments($id, Request $request)
    {
        try {
            $standar = StandarAkreditasi::with(['documentTemplates.documents.uploader'])->findOrFail($id);

            Log::info('=== GET DOCUMENTS AJAX REQUEST ===', [
                'standar_id' => $id,
                'user_id' => Auth::id()
            ]);

            $documentsQuery = Document::where(function ($query) use ($standar) {
                $query->where(function($q) use ($standar) {
                    $q->where('document_type', 'additional')
                    ->whereHas('standarAkreditasi', function ($q2) use ($standar) {
                        $q2->where('standar_akreditasi.id', $standar->id);
                    });
                })

                ->orWhere(function($q) use ($standar) {
                    $q->where('document_type', 'template')
                    ->whereHas('standarAkreditasi', function ($q2) use ($standar) {
                        $q2->where('standar_akreditasi.id', $standar->id);
                    })

                    ->whereHas('documentTemplate', function($q3) use ($standar) {
                        $q3->whereDoesntHave('standarAkreditasi', function($q4) use ($standar) {
                            $q4->where('standar_akreditasi.id', $standar->id);
                        });
                    });
                });
            })->with(['uploader:id,name', 'documentTemplate']);

            $documents = $documentsQuery->orderBy('uploaded_at', 'asc')->get();

            Log::info('=== DOCUMENTS QUERY RESULT ===', [
                'standar_id' => $id,
                'total_found' => $documents->count(),
                'additional_docs' => $documents->where('document_type', 'additional')->count(),
                'template_from_other_standar' => $documents->where('document_type', 'template')->count(),
            ]);

            $documents = $documents->values()->map(function($doc, $index) use ($standar) {
                if ($doc->document_type === 'additional') {
                    $documentTypeLabel = 'Dokumen Tambahan';
                    $documentTypeBadge = 'badge bg-info';
                } else {
                    $documentTypeLabel = 'Dokumen dari Standar Lain';
                    $documentTypeBadge = 'badge bg-warning';
                }

                return [
                    'id' => $doc->id,
                    'nama_dokumen' => $doc->display_name ?? $doc->name ?? 'Nama tidak tersedia',
                    'file_name' => $doc->file_name,
                    'formatted_uploaded_at' => $doc->formatted_uploaded_at,
                    'uploader_name' => $doc->uploader_name ?? ($doc->uploader ? $doc->uploader->name : 'System'),
                    'file_exists' => $doc->file_exists,
                    'file_url' => $doc->file_url,
                    'uploaded_at' => $doc->uploaded_at ? $doc->uploaded_at->toISOString() : null,
                    'template_info' => $doc->template_info,
                    'document_type' => $doc->document_type,
                    'document_type_label' => $documentTypeLabel,
                    'document_type_badge' => $documentTypeBadge,
                    'row_number' => $index + 1,
                ];
            });

            Log::info('=== AJAX getDocuments FINAL RESULT ===', [
                'standar_id' => $id,
                'documents_count' => $documents->count(),
            ]);

            return response()->json([
                'success' => true,
                'documents' => $documents,
            ]);

        } catch (\Exception $e) {
            Log::error('=== GET DOCUMENTS AJAX ERROR ===', [
                'error' => $e->getMessage(),
                'standar_id' => $id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat dokumen: ' . $e->getMessage()
            ], 500);
        }
    }

    public function createDocument($standar_id = null)
    {
        $standar = null;
        $allStandards = StandarAkreditasi::orderBy('kategori')->get();
        $current_standar_id = $standar_id;

        $availableTemplates = collect();

        if ($standar_id) {
            $standar = StandarAkreditasi::findOrFail($standar_id);

            $availableTemplates = $standar->documentTemplates()
                ->whereDoesntHave('documents')
                ->orderBy('name')
                ->get();
        }

        return view('user.tambah-dokumen', compact(
            'standar',
            'allStandards',
            'current_standar_id',
            'availableTemplates'
        ));
    }

    public function storeDocument(Request $request)
    {
        Log::info('=== STORE DOCUMENT START ===', [
            'has_file' => $request->hasFile('file'),
            'has_link' => !empty($request->get('link_gdrive')),
            'user_id' => Auth::id(),
            'nama_dokumen' => $request->get('nama_dokumen'),
            'standar_ids_count' => is_array($request->get('standar_ids')) ? count($request->get('standar_ids')) : 0
        ]);

        try {
            $rules = [
                'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png|max:10240',
                'link_gdrive' => ['nullable','url',
                    function ($attribute, $value, $fail) {
                        if (!empty($value)) {
                            $pattern = '/^https:\/\/(drive|docs)\.google\.com\/.+/i';
                            if (!preg_match($pattern, $value)) {
                                $fail('Link harus berupa URL Google Drive yang valid.');
                            }
                        }
                    },
                ],
                'nama_dokumen' => 'required|string|max:255|min:3',
                'deskripsi' => 'nullable|string|max:1000',
                'standar_ids' => 'required|array|min:1',
                'standar_ids.*' => 'exists:standar_akreditasi,id'
            ];

            $customMessages = [
                'file.file' => 'File yang diupload tidak valid.',
                'file.mimes' => 'File harus berformat PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, atau PNG.',
                'file.max' => 'Ukuran file tidak boleh lebih dari 10MB.',
                'link_gdrive.url' => 'Link harus berupa URL yang valid.',
                'link_gdrive.regex' => 'Link harus berupa URL Google Drive yang valid.',
                'standar_ids.required' => 'Pilih minimal satu standar.',
                'standar_ids.min' => 'Pilih minimal satu standar.',
            ];

            $validated = $request->validate($rules, $customMessages);

            $hasFile = $request->hasFile('file');
            $hasLink = !empty($validated['link_gdrive']);

            if (!$hasFile && !$hasLink) {
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Upload file atau masukkan link Google Drive diperlukan.',
                        'errors' => [
                            'file' => ['Upload file atau masukkan link Google Drive diperlukan.'],
                            'link_gdrive' => ['Upload file atau masukkan link Google Drive diperlukan.']
                        ],
                        'error_type' => 'validation_error'
                    ], 422);
                }

                return back()->withInput()->withErrors([
                    'file' => 'Upload file atau masukkan link Google Drive diperlukan.',
                    'link_gdrive' => 'Upload file atau masukkan link Google Drive diperlukan.'
                ]);
            }

            if ($hasFile && $hasLink) {
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Pilih salah satu: Upload file ATAU link Google Drive.',
                        'errors' => [
                            'file' => ['Pilih salah satu: Upload file ATAU link Google Drive.'],
                            'link_gdrive' => ['Pilih salah satu: Upload file ATAU link Google Drive.']
                        ],
                        'error_type' => 'validation_error'
                    ], 422);
                }

                return back()->withInput()->withErrors([
                    'file' => 'Pilih salah satu: Upload file ATAU link Google Drive.',
                    'link_gdrive' => 'Pilih salah satu: Upload file ATAU link Google Drive.'
                ]);
            }

            Log::info('Validation passed', [
                'nama_dokumen' => $validated['nama_dokumen'],
                'standar_ids' => $validated['standar_ids'],
                'has_file' => $hasFile,
                'has_link' => $hasLink
            ]);

            DB::beginTransaction();

            $namaDokumen = $validated['nama_dokumen'];
            $documentType = 'additional';
            $uploadType = $hasFile ? 'file' : 'link';

            $originalName = null;
            $fileSize = 0;
            $mimeType = null;
            $extension = null;
            $isImage = false;
            $filePath = null;

            if ($hasFile) {
                $uploadedFile = $request->file('file');
                $originalName = $uploadedFile->getClientOriginalName();
                $fileSize = $uploadedFile->getSize();
                $mimeType = $uploadedFile->getMimeType();
                $extension = strtolower($uploadedFile->getClientOriginalExtension());

                $imageExtensions = ['jpg', 'jpeg', 'png'];
                $isImage = in_array($extension, $imageExtensions);

                $fileName = time() . '_' . str_replace(' ', '_', pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;
                $storageFolder = 'documents';
                $filePath = $uploadedFile->storeAs($storageFolder, $fileName, 'public');

                Log::info('File uploaded and stored successfully', [
                    'original_name' => $originalName,
                    'stored_filename' => $fileName,
                    'extension' => $extension,
                    'is_image' => $isImage,
                    'storage_path' => $filePath,
                    'file_size' => $fileSize,
                    'mime_type' => $mimeType
                ]);

            } else {
                $originalName = 'Google Drive Link';
                $fileSize = 0;
                $mimeType = 'application/link';
                $extension = 'link';
                $isImage = false;
                $filePath = $validated['link_gdrive'];

                Log::info('Google Drive link processed', [
                    'link_url' => $filePath,
                    'upload_type' => 'link'
                ]);
            }

            $documentData = [
                'document_template_id' => null,
                'document_type' => $documentType,
                'upload_type' => $uploadType,
                'name' => $namaDokumen,
                'file_name' => $originalName,
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'file_type' => $mimeType,
                'uploaded_at' => now(),
                'uploaded_by' => Auth::id(),
                'notes' => $validated['deskripsi'],
                'is_verified' => false,
                'download_count' => 0,
                'content_extraction_status' => ($uploadType === 'link' || $isImage) ? 'completed' : 'pending',
                'search_count' => 0,
                'search_priority_score' => ($uploadType === 'link') ? 0.3 : ($isImage ? 0.5 : 1.0)
            ];

            $document = Document::create($documentData);

            Log::info('Document created successfully', [
                'document_id' => $document->id,
                'document_name' => $document->name,
                'upload_type' => $uploadType,
                'is_image' => $isImage
            ]);

            $standardsToAttach = [];
            $skippedStandards = [];

            foreach ($validated['standar_ids'] as $standarId) {
                $existingRelation = DB::table('document_standar_direct')
                    ->where('document_id', $document->id)
                    ->where('standar_akreditasi_id', $standarId)
                    ->exists();

                if (!$existingRelation) {
                    $standardsToAttach[] = $standarId;
                } else {
                    $skippedStandards[] = $standarId;
                }
            }

            if (!empty($standardsToAttach)) {
                $document->standarAkreditasi()->attach($standardsToAttach);

                Log::info('Standards attached successfully', [
                    'document_id' => $document->id,
                    'attached_standards' => $standardsToAttach,
                    'upload_type' => $uploadType,
                    'is_image_document' => $isImage
                ]);
            }

            $totalStandards = count($validated['standar_ids']);
            $attachedStandards = count($standardsToAttach);

            DB::commit();

            Log::info('=== DOCUMENT UPLOAD SUCCESS ===', [
                'document_id' => $document->id,
                'document_type' => $documentType,
                'upload_type' => $uploadType,
                'nama_dokumen' => $namaDokumen,
                'is_image' => $isImage,
                'file_extension' => $extension,
                'total_standards_requested' => $totalStandards,
                'standards_attached' => $attachedStandards
            ]);

            $fileTypeLabel = $uploadType === 'link' ? 'link dokumen' : ($isImage ? 'gambar' : 'dokumen');
            $successMessage = ucfirst($fileTypeLabel) . " tambahan berhasil ditambahkan";

            if ($attachedStandards > 0) {
                $successMessage .= " ke {$attachedStandards} standar";
            }
            if (!empty($skippedStandards)) {
                $successMessage .= " (beberapa standar sudah memiliki {$fileTypeLabel} ini)";
            }
            $successMessage .= "!";

            $redirectUrl = url()->previous();

            if (count($validated['standar_ids']) == 1) {
                $standarId = $validated['standar_ids'][0];
                $redirectUrl = route('shared.standar.detail', $standarId) . '?upload_success=1&document_added=1&document_type=additional';
            }

            if ($request->ajax()) {
                $freshDocument = $document->fresh(['uploader:id,name', 'documentTemplate', 'standarAkreditasi']);

                return response()->json([
                    'success' => true,
                    'message' => $successMessage,
                    'data' => [
                        'document_id' => $document->id,
                        'document_type' => $documentType,
                        'upload_type' => $uploadType,
                        'nama_dokumen' => $namaDokumen,
                        'total_standards' => $totalStandards,
                        'standards_attached' => $attachedStandards,
                        'standards_skipped' => count($skippedStandards),
                        'standards_ids' => $validated['standar_ids'],
                        'is_image' => $isImage,
                        'file_extension' => $extension,
                        'file_type_label' => $fileTypeLabel
                    ],
                    'redirect_url' => $redirectUrl,
                    'trigger_refresh' => true
                ]);
            }

            return redirect($redirectUrl)->with('success', $successMessage);

        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();

            if (isset($filePath) && isset($uploadType) && $uploadType === 'file' && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
                Log::info('Cleaned up uploaded file after database error', ['file_path' => $filePath]);
            }

            Log::error('Database query error in store document', [
                'error' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'user_id' => Auth::id()
            ]);

            $errorMessage = 'Gagal menambahkan dokumen tambahan.';

            if (strpos($e->getMessage(), 'Unknown column') !== false) {
                $errorMessage = 'Error: Kolom database tidak ditemukan. Pastikan migration sudah dijalankan.';
            } elseif (strpos($e->getMessage(), 'upload_type') !== false) {
                $errorMessage = 'Error: Kolom upload_type belum ada di database. Jalankan migration terlebih dahulu.';
            } elseif (strpos($e->getMessage(), 'Data truncated') !== false) {
                $errorMessage = 'Error: Format data tidak sesuai dengan database.';
            } elseif (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $errorMessage = 'Dokumen ini sudah terkait dengan standar yang dipilih.';
            }

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                    'error_type' => 'database_error'
                ], 500);
            }

            return back()->withInput()->with('error', $errorMessage);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();

            Log::error('Validation error in store document', [
                'errors' => $e->errors(),
                'user_id' => Auth::id()
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data yang Anda masukkan tidak valid.',
                    'errors' => $e->errors(),
                    'error_type' => 'validation_error'
                ], 422);
            }

            return back()->withInput()->withErrors($e->errors());

        } catch (\Exception $e) {
            DB::rollBack();

            if (isset($filePath) && isset($uploadType) && $uploadType === 'file' && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
                Log::info('Cleaned up uploaded file after general error', ['file_path' => $filePath]);
            }

            Log::error('General error in store document', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'user_id' => Auth::id()
            ]);

            $errorMessage = 'Terjadi kesalahan sistem saat mengupload file. Silakan coba lagi.';

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                    'error_type' => 'system_error'
                ], 500);
            }

            return back()->withInput()->with('error', $errorMessage);
        }
    }

    public function downloadDocument($id)
    {
        try {
            $document = Document::findOrFail($id);

            // Log download attempt
            Log::info('Download attempt', [
                'document_id' => $id,
                'document_name' => $document->display_name,
                'user_id' => Auth::id(),
                'has_file' => $document->hasFile()
            ]);

            // Check if file exists using hasFile method
            if (!$document->hasFile()) {
                Log::warning('File not found for download', [
                    'document_id' => $id,
                    'file_path' => $document->file_path
                ]);

                if (request()->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'File tidak ditemukan'
                    ], 404);
                }

                return back()->with('error', 'File tidak ditemukan.');
            }

            // Increment download count safely
            $document->incrementDownloadCount();

            $filePath = storage_path('app/public/' . $document->file_path);
            $fileName = $document->original_filename ?? $document->file_name ?? $document->display_name;

            // Ensure filename has extension
            if (!pathinfo($fileName, PATHINFO_EXTENSION) && $document->file_path) {
                $extension = pathinfo($document->file_path, PATHINFO_EXTENSION);
                if ($extension) {
                    $fileName .= '.' . $extension;
                }
            }

            // Log successful download
            Log::info('File download started', [
                'document_id' => $id,
                'file_name' => $fileName,
                'file_path' => $document->file_path,
                'user_id' => Auth::id()
            ]);

            return response()->download($filePath, $fileName);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::error('Document not found for download', [
                'document_id' => $id,
                'user_id' => Auth::id()
            ]);

            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dokumen tidak ditemukan'
                ], 404);
            }

            return back()->with('error', 'Dokumen tidak ditemukan.');

        } catch (\Exception $e) {
            Log::error('Download error', [
                'document_id' => $id,
                'error' => $e->getMessage(),
                'user_id' => Auth::id()
            ]);

            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengunduh dokumen: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Gagal mengunduh dokumen.');
        }
    }

    public function documentDetail($id)
    {
        try {
            $document = Document::with([
                'uploader:id,name',
                'standarAkreditasi' // TAMBAHKAN relasi standar
            ])->findOrFail($id);

            $allStandards = StandarAkreditasi::orderBy('id')->get();

            return view('user.detail-dokumen', compact('document', 'allStandards'));

            // Get related standards
            if (method_exists($document, 'getRelatedStandar')) {
                $document->load('documentTemplate.standarAkreditasi');
            }

            return view('user.detail-dokumen', compact('document'));

        } catch (\Exception $e) {
            Log::error('Document detail error', [
                'error' => $e->getMessage(),
                'document_id' => $id
            ]);

            return redirect()->route('dashboard')
                           ->with('error', 'Dokumen tidak ditemukan.');
        }
    }

    public function uploadFile(Request $request)
    {
        $request->validate([
            'document_id' => 'required|exists:documents,id',
            'files.*' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx|max:10240'
        ]);

        try {
            $document = Document::findOrFail($request->document_id);
            $uploadedFiles = [];

            foreach ($request->file('files') as $file) {
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('documents', $fileName, 'public');

                // If you have a separate files table, create record here
                // Otherwise, you might want to handle this differently
                $uploadedFiles[] = [
                    'name' => $file->getClientOriginalName(),
                    'path' => $filePath,
                    'size' => $file->getSize()
                ];
            }

            return response()->json([
                'success' => true,
                'message' => 'File berhasil diupload',
                'files' => $uploadedFiles
            ]);

        } catch (\Exception $e) {
            Log::error('File upload error', [
                'error' => $e->getMessage(),
                'document_id' => $request->document_id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupload file: ' . $e->getMessage()
            ], 500);
        }
    }

    public function downloadFile($id)
    {
        try {
            $document = Document::findOrFail($id);

            if (!$document->file_path || !Storage::disk('public')->exists($document->file_path)) {
                return back()->with('error', 'File tidak ditemukan.');
            }

            $document->incrementDownloadCount();

            $filePath = storage_path('app/public/' . $document->file_path);

            return response()->download($filePath, $document->original_filename ?? $document->file_name);

        } catch (\Exception $e) {
            Log::error('File download error', [
                'error' => $e->getMessage(),
                'file_id' => $id
            ]);

            return back()->with('error', 'File tidak ditemukan.');
        }
    }

    public function previewFile($id)
    {
        try {
            $document = Document::findOrFail($id);

            if (!$document->file_path || !Storage::disk('public')->exists($document->file_path)) {
                return back()->with('error', 'File tidak ditemukan.');
            }

            $filePath = storage_path('app/public/' . $document->file_path);
            $mimeType = mime_content_type($filePath);

            // Only PDFs can be previewed
            if ($mimeType !== 'application/pdf') {
                return $this->downloadFile($id);
            }

            return response()->file($filePath, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="' . ($document->original_filename ?? $document->file_name) . '"'
            ]);

        } catch (\Exception $e) {
            Log::error('File preview error', [
                'error' => $e->getMessage(),
                'file_id' => $id
            ]);

            return back()->with('error', 'File tidak ditemukan.');
        }
    }

    public function deleteDocument($id)
    {
        try {
            $document = Document::with(['documentTemplate', 'uploader'])->findOrFail($id);

            // Store template ID untuk update status jika diperlukan
            $templateId = $document->document_template_id;
            $template = $document->documentTemplate;

            DB::beginTransaction();

            // Delete file from storage (ini akan dihandle otomatis oleh model boot method)
            // tapi kita bisa juga handle manual untuk memastikan
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }

            // Delete database record
            $document->delete();

            DB::commit();

            $response = [
                'success' => true,
                'message' => 'Dokumen berhasil dihapus!'
            ];

            // If document was from template, return template status update
            if ($templateId && $template) {
                // Get updated template status using accessor
                $updatedTemplate = $template->fresh();
                $response['template_id'] = $templateId;
                $response['template_status'] = $updatedTemplate->upload_status;

                Log::info('Template document deleted', [
                    'template_id' => $templateId,
                    'document_id' => $id,
                    'template_name' => $template->name
                ]);
            }

            // Return JSON response for AJAX
            if (request()->ajax()) {
                return response()->json($response);
            }

            return redirect()->back()->with('success', 'Dokumen berhasil dihapus!');

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Delete document error', [
                'error' => $e->getMessage(),
                'document_id' => $id,
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus dokumen: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Gagal menghapus dokumen.');
        }
    }

    public function previewDocument($id)
    {
        try {
            $document = Document::findOrFail($id);

            if (!$document->hasFile()) {
                return $this->downloadDocument($id);
            }

            $filePath = storage_path('app/public/' . $document->file_path);
            $fileName = $document->original_filename ?? $document->file_name ?? $document->display_name;

            // Get file extension
            $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            if (!$extension && $document->file_path) {
                $extension = strtolower(pathinfo($document->file_path, PATHINFO_EXTENSION));
            }

            // Get mime type
            $mimeType = 'application/octet-stream';
            if (file_exists($filePath)) {
                $detectedMimeType = mime_content_type($filePath);
                if ($detectedMimeType) {
                    $mimeType = $detectedMimeType;
                }
            }

            // Define previewable types
            $previewableTypes = [
                'pdf' => 'application/pdf',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'txt' => 'text/plain'
            ];

            // Check if file can be previewed
            if (!isset($previewableTypes[$extension])) {
                return $this->downloadDocument($id);
            }

            // Use detected mime type or fallback to predefined
            $responseMimeType = $mimeType === 'application/octet-stream' ?
                $previewableTypes[$extension] : $mimeType;

            // PERBAIKAN: Headers anti-cache untuk file yang sudah diupdate
            $lastModified = file_exists($filePath) ? filemtime($filePath) : time();
            $etag = '"' . md5($filePath . $lastModified) . '"';

            $headers = [
                'Content-Type' => $responseMimeType,
                'Content-Disposition' => 'inline; filename="' . $fileName . '"',
                // ANTI-CACHE HEADERS
                'Cache-Control' => 'no-cache, no-store, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => 'Thu, 01 Jan 1970 00:00:00 GMT',
                'Last-Modified' => gmdate('D, d M Y H:i:s', $lastModified) . ' GMT',
                'ETag' => $etag,
                // Security headers
                'X-Content-Type-Options' => 'nosniff'
            ];

            // Untuk PDF, pastikan tidak ada frame restrictions
            if ($extension === 'pdf') {
                $headers['Content-Disposition'] = 'inline; filename="' . $fileName . '"';
            }

            return response()->file($filePath, $headers);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return back()->with('error', 'Dokumen tidak ditemukan.');

        } catch (\Exception $e) {
            return $this->downloadDocument($id);
        }
    }

    public function uploadFromTemplate(Request $request)
    {
        try {
            // Enhanced validation
            $request->validate([
                'template_id' => 'required|exists:document_templates,id',
                'nama_dokumen' => 'required|string|min:3|max:255',
                'standar_id' => 'required|array|min:1',
                'standar_id.*' => 'integer|exists:standar_akreditasi,id',
                'file' => 'nullable|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx',
                'gdrive_link' => 'nullable|url',
                'deskripsi' => 'nullable|string|max:1000'
            ]);

            // *** VALIDASI CUSTOM: Minimal salah satu (file ATAU gdrive_link) ***
            $hasFile = $request->hasFile('file');
            $hasGdriveLink = !empty($request->input('gdrive_link'));

            if (!$hasFile && !$hasGdriveLink) {
                return response()->json([
                    'success' => false,
                    'message' => 'Minimal salah satu harus diisi',
                    'errors' => [
                        'file' => ['Pilih file dokumen'],
                        'gdrive_link' => ['Atau masukkan link Google Drive']
                    ]
                ], 422);
            }

            if ($hasFile && $hasGdriveLink) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pilih salah satu saja',
                    'errors' => [
                        'file' => ['Tidak boleh keduanya diisi'],
                        'gdrive_link' => ['Tidak boleh keduanya diisi']
                    ]
                ], 422);
            }

            $template = DocumentTemplate::with('standarAkreditasi')->findOrFail($request->template_id);

            // *** VALIDASI FILE (hanya jika upload file) ***
            if ($hasFile) {
                $file = $request->file('file');

                // Validasi ukuran file
                if ($file->getSize() > 10 * 1024 * 1024) {
                    $fileSizeMB = round($file->getSize() / (1024 * 1024), 2);
                    return response()->json([
                        'success' => false,
                        'message' => 'File terlalu besar',
                        'errors' => [
                            'file' => ["File terlalu besar ({$fileSizeMB} MB). Maksimal 10 MB. Gunakan Link Google Drive untuk file besar."]
                        ]
                    ], 422);
                }
            }

            // Validasi URL Google Drive jika menggunakan link
            if ($hasGdriveLink) {
                $gdriveUrl = $request->input('gdrive_link');
                $pattern = '/^https:\/\/(drive|docs)\.google\.com\/.+/i';

                if (!preg_match($pattern, $gdriveUrl)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Link Google Drive tidak valid',
                        'errors' => [
                            'gdrive_link' => ['Link harus berupa URL Google Drive yang valid (drive.google.com atau docs.google.com)']
                        ]
                    ], 422);
                }
            }

            $selectedStandardIds = $request->standar_id;
            $selectedStandards = StandarAkreditasi::whereIn('id', $selectedStandardIds)->get();

            if ($selectedStandards->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Standar yang dipilih tidak valid',
                    'errors' => ['Minimal pilih satu standar yang valid']
                ], 422);
            }

            // Check if template already has document
            $existingDocument = $template->documents()->first();
            if ($existingDocument) {
                return response()->json([
                    'success' => false,
                    'message' => 'Template ini sudah memiliki dokumen.',
                    'errors' => ["Hapus dokumen yang ada terlebih dahulu"]
                ], 422);
            }

            DB::beginTransaction();

            // *** PREPARE DOCUMENT DATA ***
            $documentData = [
                'document_template_id' => $template->id,
                'document_type' => 'template',
                'name' => $request->nama_dokumen,
                'uploaded_at' => now(),
                'uploaded_by' => Auth::id(),
                'notes' => $request->deskripsi,
                'is_verified' => false,
                'download_count' => 0
            ];

            // *** CONDITIONAL: Upload file ATAU simpan Google Drive link ***
            $filePath = null; // Initialize untuk cleanup nanti

            if ($hasFile) {
                // Upload file ke server
                $file = $request->file('file');
                $timestamp = now()->format('YmdHis');
                $randomString = Str::random(8);
                $fileName = "{$timestamp}_{$randomString}_" . $file->getClientOriginalName();
                $filePath = $file->storeAs('documents', $fileName, 'public');

                $documentData['upload_type'] = 'file';
                $documentData['file_name'] = $file->getClientOriginalName();
                $documentData['file_path'] = $filePath;
                $documentData['file_size'] = $file->getSize();
                $documentData['file_type'] = $file->getMimeType();

                Log::info('File uploaded', [
                    'original_name' => $file->getClientOriginalName(),
                    'stored_path' => $filePath,
                    'size' => $file->getSize()
                ]);

            } else {
                // Simpan Google Drive link
                $gdriveUrl = $request->input('gdrive_link');

                $documentData['upload_type'] = 'link';
                $documentData['file_name'] = $request->nama_dokumen;
                $documentData['file_path'] = $gdriveUrl;
                $documentData['file_size'] = 0;
                $documentData['file_type'] = 'application/vnd.google-apps.link';

                Log::info('Google Drive link saved', [
                    'link' => $gdriveUrl,
                    'document_name' => $request->nama_dokumen
                ]);
            }

            // Create document
            $document = Document::create($documentData);

            // Attach dokumen ke standar yang dipilih menggunakan relasi langsung
            $document->attachToStandar($selectedStandardIds);

            // Update TemplateStatus untuk setiap standar yang dipilih
            foreach ($selectedStandards as $standard) {
                TemplateStatus::updateOrCreate(
                    [
                        'template_id' => $template->id,
                        'standar_id' => $standard->id,
                    ],
                    [
                        'status' => 'checked',
                        'document_id' => $document->id,
                        'uploaded_by' => Auth::id(),
                        'uploaded_at' => now(),
                        'matched_automatically' => false,
                        'notes' => "Template document uploaded: {$request->nama_dokumen} untuk {$standard->name}"
                    ]
                );
            }

            DB::commit();

            Log::info('Template document uploaded successfully', [
                'document_id' => $document->id,
                'template_id' => $template->id,
                'upload_type' => $documentData['upload_type'],
                'standards_count' => $selectedStandards->count(),
                'standards' => $selectedStandards->pluck('name')->toArray(),
                'user_id' => Auth::id()
            ]);

            // Response status untuk template yang sudah diupload
            $responseStatus = [
                'status' => 'checked',
                'show_upload' => false,
                'icon' => 'fas fa-check-circle text-success',
                'text' => 'Sudah Upload',
                'badge_class' => 'badge bg-success'
            ];

            // Prepare response data
            $responseData = [
                'document_id' => $document->id,
                'document_type' => 'template',
                'upload_type' => $documentData['upload_type'],
                'template_id' => $template->id,
                'template_status' => $responseStatus,
                'uploaded_at' => $document->uploaded_at->format('d M Y'),
                'uploader_name' => Auth::user()->name ?? 'User',
                'standards_count' => $selectedStandards->count(),
                'selected_standards' => $selectedStandards->map(function($std) {
                    return [
                        'id' => $std->id,
                        'name' => $std->name,
                        'kategori' => $std->kategori
                    ];
                }),
                'nama_dokumen' => $request->nama_dokumen,
            ];

            // Add file_url only if it's a file upload
            if ($documentData['upload_type'] === 'file') {
                $responseData['file_url'] = asset('storage/' . $document->file_path);
            } else {
                $responseData['gdrive_url'] = $document->file_path;
            }

            $successMessage = $documentData['upload_type'] === 'file'
                ? "Dokumen template berhasil diupload dan akan muncul di {$selectedStandards->count()} standar!"
                : "Link Google Drive berhasil disimpan dan akan muncul di {$selectedStandards->count()} standar!";

            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'data' => $responseData
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => collect($e->errors())->flatten()->toArray()
            ], 422);

        } catch (\Exception $e) {
            DB::rollBack();

            // *** CLEANUP: Hapus file hanya jika tipe upload adalah file ***
            if (isset($filePath) && isset($documentData['upload_type']) && $documentData['upload_type'] === 'file') {
                if (Storage::disk('public')->exists($filePath)) {
                    Storage::disk('public')->delete($filePath);
                    Log::info('Cleaned up uploaded file after error', ['file_path' => $filePath]);
                }
            }

            Log::error('Template upload error: ' . $e->getMessage(), [
                'template_id' => $request->template_id ?? null,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengupload: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getTemplateInfo($templateId)
    {
        try {
            $template = DocumentTemplate::with('documents.uploader')->findOrFail($templateId);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $template->id,
                    'nama_dokumen' => $template->name,
                    'deskripsi' => $template->description,
                    'is_required' => $template->is_required,
                    'file_name' => $template->file_name,
                    'file_extension' => $template->file_extension,
                    'upload_status' => $template->upload_status,
                    'upload_info' => $template->upload_info
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Template tidak ditemukan'
            ], 404);
        }
    }

    public function getTemplateChecklist($id)
    {
        try {
            $standar = StandarAkreditasi::with(['documentTemplates.documents.uploader'])->findOrFail($id);

            $checklist = $standar->documentTemplates->map(function ($template) {
                $latestDocument = $template->documents()->latest('uploaded_at')->first();
                $hasDocument = $latestDocument !== null;

                return [
                    'id' => $template->id,
                    'nama_dokumen' => $template->name,
                    'deskripsi' => $template->description,
                    'is_required' => $template->is_required,
                    'upload_status' => [
                        'status' => $hasDocument ? 'checked' : 'unchecked',
                        'show_upload' => !$hasDocument,
                        'badge_class' => $hasDocument ? 'badge bg-success' : 'badge bg-warning'
                    ],
                    'upload_info' => [
                        'required_name' => pathinfo($template->file_name ?? '', PATHINFO_FILENAME),
                        'allowed_extensions' => [$template->file_extension ?? 'pdf'],
                        'full_name' => $template->file_name ?? ''
                    ]
                ];
            });

            // Get statistics
            $total = $standar->documentTemplates->count();
            $uploaded = $standar->documentTemplates->filter(function($template) {
                return $template->documents()->exists();
            })->count();

            $stats = [
                'total' => $total,
                'uploaded' => $uploaded,
                'percentage' => $total > 0 ? round(($uploaded / $total) * 100) : 0
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'checklist' => $checklist,
                    'stats' => $stats
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Get template checklist error', [
                'error' => $e->getMessage(),
                'standar_id' => $id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat checklist template'
            ], 500);
        }
    }

    public function deleteTemplateDocument($templateId)
    {
        try {
            $template = DocumentTemplate::with(['standarAkreditasi', 'documents'])->findOrFail($templateId);

            // Find associated document
            $document = $template->documents()->first();

            if (!$document) {
                return response()->json([
                    'success' => false,
                    'message' => 'Template belum memiliki dokumen yang dapat dihapus'
                ], 422);
            }

            DB::beginTransaction();

            // PERBAIKAN: Update TemplateStatus untuk semua standar terkait
            $relatedStandards = $template->standarAkreditasi;

            foreach ($relatedStandards as $standard) {
                TemplateStatus::where('template_id', $template->id)
                    ->where('standar_id', $standard->id)
                    ->update([
                        'status' => 'unchecked',
                        'document_id' => null,
                        'uploaded_by' => null,
                        'uploaded_at' => null,
                        'notes' => "Document deleted at " . now()->format('Y-m-d H:i:s')
                    ]);
            }

            // Delete file from storage and database record
            $document->delete(); // Model boot method akan handle penghapusan file

            DB::commit();

            Log::info('Template document deleted from multiple standards', [
                'template_id' => $templateId,
                'document_id' => $document->id,
                'standards_count' => $relatedStandards->count(),
                'standards' => $relatedStandards->pluck('name')->toArray()
            ]);

            // Get updated status using template accessor
            $responseStatus = $template->fresh()->upload_status;

            return response()->json([
                'success' => true,
                'message' => "Dokumen template berhasil dihapus dari {$relatedStandards->count()} standar",
                'data' => [
                    'template_id' => $templateId,
                    'template_status' => $responseStatus,
                    'affected_standards' => $relatedStandards->count()
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Delete template document error', [
                'error' => $e->getMessage(),
                'template_id' => $templateId
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus dokumen template: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getTemplateValidation($templateId)
    {
        try {
            $template = DocumentTemplate::findOrFail($templateId);

            return response()->json([
                'success' => true,
                'data' => [
                    'template_id' => $template->id,
                    'validation_rules' => [
                        'required_name' => pathinfo($template->file_name, PATHINFO_FILENAME),
                        'required_extension' => $template->file_extension,
                        'full_name' => $template->file_name
                    ],
                    'upload_info' => $template->upload_info,
                    'has_document' => $template->is_uploaded
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Template tidak ditemukan'
            ], 404);
        }
    }

    public function getTemplateStats($standardId)
    {
        try {
            $standar = StandarAkreditasi::findOrFail($standardId);

            // Use model accessor for statistics
            $stats = $standar->statistik;

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat statistik template'
            ], 500);
        }
    }

    public function checkDocumentStandardRelation($documentId)
    {
        try {
            $document = Document::with(['documentTemplate.standarAkreditasi'])->findOrFail($documentId);

            $relatedStandards = $document->getRelatedStandar();

            return response()->json([
                'success' => true,
                'data' => [
                    'document' => [
                        'id' => $document->id,
                        'name' => $document->name,
                        'file_name' => $document->file_name,
                        'template_id' => $document->document_template_id,
                        'template_name' => $document->documentTemplate->name ?? null
                    ],
                    'related_standards' => $relatedStandards->map(function ($standar) {
                        return [
                            'id' => $standar->id,
                            'name' => $standar->name,
                            'kategori' => $standar->kategori,
                        ];
                    }),
                    'standards_count' => $relatedStandards->count(),
                    'message' => "Dokumen ini muncul di {$relatedStandards->count()} standar"
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function hasFile($document): bool
    {
        return !empty($document->file_path) && Storage::disk('public')->exists($document->file_path);
    }

    public function deleteMainFile($id)
    {
        try {
            $document = Document::findOrFail($id);

            DB::beginTransaction();

            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }

            // Clear file-related fields
            $document->update([
                'file_path' => null,
                'file_name' => null,
                'file_size' => null,
                'file_type' => null,
                'uploaded_at' => null
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'File utama berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Main file delete error', [
                'error' => $e->getMessage(),
                'document_id' => $id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus file utama: ' . $e->getMessage()
            ], 500);
        }
    }

    public function deleteFile($id)
    {
        try {
            // For now, redirect to main file deletion
            return $this->deleteMainFile($id);

        } catch (\Exception $e) {
            Log::error('File delete error', [
                'error' => $e->getMessage(),
                'file_id' => $id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus file: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getTemplatesChecklist($standardId)
    {
        return $this->getTemplateChecklist($standardId);
    }

    public function markTemplateNotUploaded($templateId)
    {
        try {
            $template = DocumentTemplate::with('standarAkreditasi')->findOrFail($templateId);

            DB::beginTransaction();

            // Update TemplateStatus untuk semua standar terkait
            foreach ($template->standarAkreditasi as $standard) {
                TemplateStatus::where('template_id', $template->id)
                    ->where('standar_id', $standard->id)
                    ->update([
                        'status' => 'unchecked',
                        'document_id' => null,
                        'uploaded_by' => null,
                        'uploaded_at' => null,
                        'notes' => "Marked as not uploaded at " . now()->format('Y-m-d H:i:s')
                    ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Template berhasil ditandai sebagai belum upload'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Mark template not uploaded error', [
                'error' => $e->getMessage(),
                'template_id' => $templateId
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menandai template: ' . $e->getMessage()
            ], 500);
        }
    }

    public function batchMarkUploaded(Request $request)
    {
        $request->validate([
            'template_ids' => 'required|array',
            'template_ids.*' => 'exists:document_templates,id'
        ]);

        try {
            DB::beginTransaction();

            foreach ($request->template_ids as $templateId) {
                $template = DocumentTemplate::with('standarAkreditasi')->findOrFail($templateId);

                foreach ($template->standarAkreditasi as $standard) {
                    TemplateStatus::updateOrCreate(
                        [
                            'template_id' => $template->id,
                            'standar_id' => $standard->id,
                        ],
                        [
                            'status' => 'checked',
                            'uploaded_by' => Auth::id(),
                            'uploaded_at' => now(),
                            'matched_automatically' => false,
                            'notes' => "Batch marked as uploaded"
                        ]
                    );
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Templates berhasil ditandai sebagai sudah upload'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal batch update: ' . $e->getMessage()
            ], 500);
        }
    }

    public function batchDeleteTemplateDocuments(Request $request)
    {
        $request->validate([
            'template_ids' => 'required|array',
            'template_ids.*' => 'exists:document_templates,id'
        ]);

        try {
            DB::beginTransaction();

            $deletedCount = 0;

            foreach ($request->template_ids as $templateId) {
                $template = DocumentTemplate::with(['standarAkreditasi', 'documents'])->findOrFail($templateId);
                $document = $template->documents()->first();

                if ($document) {
                    // Update TemplateStatus untuk semua standar terkait
                    foreach ($template->standarAkreditasi as $standard) {
                        TemplateStatus::where('template_id', $template->id)
                            ->where('standar_id', $standard->id)
                            ->update([
                                'status' => 'unchecked',
                                'document_id' => null,
                                'uploaded_by' => null,
                                'uploaded_at' => null,
                                'notes' => "Batch deleted at " . now()->format('Y-m-d H:i:s')
                            ]);
                    }

                    // Delete document
                    $document->delete();
                    $deletedCount++;
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "{$deletedCount} dokumen template berhasil dihapus"
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal batch delete: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getOverallTemplateStats()
    {
        try {
            $allStandards = StandarAkreditasi::with(['documentTemplates'])->get();

            $overallStats = [
                'total_standards' => $allStandards->count(),
                'total_templates' => $allStandards->sum(function($standar) {
                    return $standar->documentTemplates->count();
                }),
                'total_uploaded' => $allStandards->sum(function($standar) {
                    return $standar->documentTemplates->filter(function($template) {
                        return $template->documents()->exists();
                    })->count();
                }),
                'standards_progress' => $allStandards->map(function($standar) {
                    return [
                        'id' => $standar->id,
                        'name' => $standar->name,
                        'kategori' => $standar->kategori,
                        'progress' => $standar->progress,
                        'status' => $standar->status,
                        'total_templates' => $standar->documentTemplates->count(),
                        'uploaded_templates' => $standar->documentTemplates->filter(function($template) {
                            return $template->documents()->exists();
                        })->count()
                    ];
                })
            ];

            $overallStats['overall_percentage'] = $overallStats['total_templates'] > 0 ?
                round(($overallStats['total_uploaded'] / $overallStats['total_templates']) * 100, 2) : 0;

            return response()->json([
                'success' => true,
                'data' => $overallStats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat statistik keseluruhan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getStatistics(Request $request)
    {
        try {
            $standarId = $request->get('standar_id');

            $query = Document::query();

            if ($standarId) {
                $query->where(function ($q) use ($standarId) {
                    $q->whereHas('documentTemplate.standarAkreditasi', function ($q2) use ($standarId) {
                        $q2->where('standar_akreditasi.id', $standarId);
                    })
                    ->orWhereHas('standarAkreditasi', function ($q2) use ($standarId) {
                        $q2->where('standar_akreditasi.id', $standarId);
                    });
                });
            }

            $stats = [
                'total_documents' => $query->count(),
                'verified_documents' => $query->where('is_verified', true)->count(),
                'unverified_documents' => $query->where('is_verified', false)->count(),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat statistik: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getStandardStatistics($id, Request $request)
    {
        try {
            $standar = StandarAkreditasi::findOrFail($id);

            $stats = [
                'standar_info' => [
                    'id' => $standar->id,
                    'name' => $standar->name,
                    'kategori' => $standar->kategori
                ],
                'overall_stats' => $standar->statistik
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat statistik standar: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportDocuments(Request $request)
    {
        try {
            return response()->json([
                'success' => false,
                'message' => 'Fitur export belum diimplementasikan'
            ], 501);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal export dokumen: ' . $e->getMessage()
            ], 500);
        }
    }

    public function syncTemplateStatus($id, Request $request)
    {
        try {
            $standar = StandarAkreditasi::findOrFail($id);

            // Sync logic here

            return response()->json([
                'success' => true,
                'message' => 'Template status berhasil disinkronkan'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal sinkronisasi: ' . $e->getMessage()
            ], 500);
        }
    }

    public function searchDocuments(Request $request)
    {
        try {
            $query = $request->get('search', '');
            $standarId = $request->get('standar_id');
            $searchMode = $request->get('search_mode', 'flexible');
            $includeAdditional = true;

            Log::info('Enhanced document search with additional docs', [
                'query' => $query,
                'standar_id' => $standarId,
                'user_id' => Auth::id()
            ]);

            $documentsQuery = Document::with([
                'uploader:id,name',
                'documentTemplate.standarAkreditasi',
                'standarAkreditasi',
                'additionalDocuments'
            ]);

            // Apply filters
            if ($standarId) {
                $documentsQuery->where(function ($q) use ($standarId) {
                    $q->whereHas('documentTemplate.standarAkreditasi', function ($q2) use ($standarId) {
                        $q2->where('standar_akreditasi.id', $standarId);
                    })
                    ->orWhereHas('standarAkreditasi', function ($q2) use ($standarId) {
                        $q2->where('standar_akreditasi.id', $standarId);
                    });
                });
            }

            // ===== ENHANCED SEARCH WITH PRIORITY SYSTEM =====
            if (!empty($query)) {
                $searchTerms = array_filter(array_map('trim', explode(' ', $query)));

                if (count($searchTerms) > 1) {
                    if ($searchMode === 'strict') {
                        $documentsQuery->where(function ($q) use ($searchTerms) {
                            foreach ($searchTerms as $term) {
                                $q->where(function ($subQ) use ($term) {
                                    $subQ->where('name', 'LIKE', "%{$term}%")
                                        ->orWhere('file_name', 'LIKE', "%{$term}%")
                                        ->orWhere('notes', 'LIKE', "%{$term}%")
                                        ->orWhere('searchable_content', 'LIKE', "%{$term}%")
                                        ->orWhere('search_keywords', 'LIKE', "%{$term}%")
                                        ->orWhereHas('additionalDocuments', function ($addQ) use ($term) {
                                            $addQ->where('nama_file', 'LIKE', "%{$term}%")
                                                ->orWhere('deskripsi', 'LIKE', "%{$term}%")
                                                ->orWhere('searchable_content', 'LIKE', "%{$term}%");
                                        });
                                });
                            }
                        });
                    } else {
                        $documentsQuery->where(function ($q) use ($searchTerms) {
                            foreach ($searchTerms as $term) {
                                $q->orWhere(function ($subQ) use ($term) {
                                    $subQ->where('name', 'LIKE', "%{$term}%")
                                        ->orWhere('file_name', 'LIKE', "%{$term}%")
                                        ->orWhere('notes', 'LIKE', "%{$term}%")
                                        ->orWhere('searchable_content', 'LIKE', "%{$term}%")
                                        ->orWhere('search_keywords', 'LIKE', "%{$term}%")
                                        ->orWhereHas('additionalDocuments', function ($addQ) use ($term) {
                                            $addQ->where('nama_file', 'LIKE', "%{$term}%")
                                                ->orWhere('deskripsi', 'LIKE', "%{$term}%")
                                                ->orWhere('searchable_content', 'LIKE', "%{$term}%");
                                        });
                                });
                            }
                        });
                    }
                } else {
                    $singleTerm = $searchTerms[0] ?? $query;

                    $documentsQuery->where(function ($q) use ($singleTerm) {
                        $q->where('name', 'LIKE', "%{$singleTerm}%")
                        ->orWhere('file_name', 'LIKE', "%{$singleTerm}%")
                        ->orWhere('notes', 'LIKE', "%{$singleTerm}%")
                        ->orWhere('searchable_content', 'LIKE', "%{$singleTerm}%")
                        ->orWhere('search_keywords', 'LIKE', "%{$singleTerm}%")
                        ->orWhereHas('additionalDocuments', function ($addQ) use ($singleTerm) {
                            $addQ->where('nama_file', 'LIKE', "%{$singleTerm}%")
                                ->orWhere('deskripsi', 'LIKE', "%{$singleTerm}%");
                        });
                    });
                }
            } else {
                $documentsQuery->orderBy('uploaded_at', 'desc');
            }

            $documents = $documentsQuery->get();

            // ===== ENHANCED FORMATTING WITH CONSISTENT DATA =====
            $documents = $documents->values()->map(function($doc, $index) use ($query) {
                $doc->row_number = $index + 1;

                // PERBAIKAN: Pastikan konsistensi dengan tabel normal
                $doc->formatted_uploaded_at = $doc->formatted_uploaded_at;
                $doc->file_exists = $doc->file_exists;
                $doc->nama_dokumen = $doc->display_name;

                // PERBAIKAN: Format uploader name yang konsisten
                $uploaderName = 'System'; // Default fallback
                if ($doc->uploader && $doc->uploader->name) {
                    $uploaderName = $doc->uploader->name;
                } elseif (!empty($doc->uploader_name)) {
                    $uploaderName = $doc->uploader_name;
                }
                $doc->uploader_name = $uploaderName;

                // PERBAIKAN: Format tanggal yang konsisten (tanpa jam)
                if ($doc->uploaded_at) {
                    try {
                        // Format ke bahasa Indonesia tanpa jam (sama seperti tabel normal)
                        $carbonDate = \Carbon\Carbon::parse($doc->uploaded_at);
                        $carbonDate->setLocale('id'); // Set locale ke Indonesia
                        $doc->formatted_uploaded_at = $carbonDate->isoFormat('dddd, DD MMMM YYYY');
                    } catch (\Exception $e) {
                        $doc->formatted_uploaded_at = '-';
                        Log::warning('Date formatting error', [
                            'document_id' => $doc->id,
                            'uploaded_at' => $doc->uploaded_at,
                            'error' => $e->getMessage()
                        ]);
                    }
                } else {
                    $doc->formatted_uploaded_at = '-';
                }

                $relatedStandards = collect();

                // Dari template relationship
                if ($doc->documentTemplate && $doc->documentTemplate->standarAkreditasi) {
                    $templateStandards = $doc->documentTemplate->standarAkreditasi;
                    if ($templateStandards->count() > 0) {
                        $relatedStandards = $relatedStandards->merge($templateStandards);
                    }
                }

                // Dari direct relationship
                if ($doc->standarAkreditasi && $doc->standarAkreditasi->count() > 0) {
                    $relatedStandards = $relatedStandards->merge($doc->standarAkreditasi);
                }

                // Format standar_info untuk JavaScript
                $doc->standar_info = $relatedStandards->map(function($standar) {
                    return [
                        'id' => $standar->id,
                        'kategori' => $standar->kategori ?? $standar->id,
                        'nama' => $standar->name ?? "Standar {$standar->kategori}",
                        'standar_id' => $standar->id
                    ];
                })->unique('id')->values()->toArray();

                // TAMBAHAN: Debug info untuk troubleshooting
                $doc->debug_standar = [
                    'has_template' => !!$doc->documentTemplate,
                    'template_standar_count' => $doc->documentTemplate && $doc->documentTemplate->standarAkreditasi ?
                                              $doc->documentTemplate->standarAkreditasi->count() : 0,
                    'direct_standar_count' => $doc->standarAkreditasi ? $doc->standarAkreditasi->count() : 0,
                    'total_standar_found' => $relatedStandards->count(),
                    'template_id' => $doc->document_template_id ?? null
                ];

                if (!empty($query)) {
                    try {
                        $matchSource = $this->detectMatchSource($doc, $query);
                        $doc->match_source = $matchSource;
                        $doc->search_snippet = $this->generateContextualSnippet($doc, $query, $matchSource);
                        $doc->match_analysis = $this->generateEnhancedMatchAnalysis($doc, $query);
                        $doc->additional_documents_count = $doc->additionalDocuments ? $doc->additionalDocuments->count() : 0;

                        try {
                            $doc->increment('search_count');
                            $doc->update(['last_searched_at' => now()]);
                        } catch (\Exception $e) {
                            Log::warning('Failed to increment search count', [
                                'document_id' => $doc->id,
                                'error' => $e->getMessage()
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::warning('Error processing search data', [
                            'document_id' => $doc->id,
                            'error' => $e->getMessage()
                        ]);

                        $doc->match_source = 'unknown';
                        $doc->search_snippet = '';
                        $doc->match_analysis = [];
                        $doc->additional_documents_count = 0;
                    }
                } else {
                    $doc->match_source = 'none';
                    $doc->search_snippet = '';
                    $doc->match_analysis = [];
                    $doc->additional_documents_count = 0;
                }

                return $doc;
            });

            Log::info('Enhanced search completed', [
                'query' => $query,
                'results_count' => $documents->count()
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'documents' => $documents,
                    'search_info' => [
                        'original_query' => $query,
                        'total_results' => $documents->count(),
                        'search_type' => count(explode(' ', trim($query))) > 1 ? 'multi_word' : 'single_word'
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Enhanced search error', [
                'error' => $e->getMessage(),
                'query' => $request->get('search'),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat melakukan pencarian: ' . $e->getMessage()
            ], 500);
        }
    }

    protected function detectMatchSource($document, $query)
    {
        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));

        if ($document->additionalDocuments && $document->additionalDocuments->count() > 0) {
            foreach ($document->additionalDocuments as $additionalDoc) {
                foreach ($searchTerms as $term) {
                    if (stripos($additionalDoc->nama_file ?? '', $term) !== false ||
                        stripos($additionalDoc->deskripsi ?? '', $term) !== false) {
                        return 'additional_documents';
                    }
                }
            }
        }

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

        foreach ($searchTerms as $term) {
            if (stripos($document->notes ?? '', $term) !== false ||
                stripos($document->search_keywords ?? '', $term) !== false) {
                return 'metadata';
            }
        }

        return 'unknown';
    }

    protected function generateContextualSnippet($document, $query, $matchSource)
    {
        switch ($matchSource) {
            case 'additional_documents':
                return $this->generateAdditionalDocumentSnippet($document, $query);

            case 'document_name':
            case 'name':
            case 'filename':
                return '';

            case 'content':
                return $this->generateContentSnippet($document, $query);

            case 'metadata':
                return $this->generateMetadataSnippet($document, $query);

            default:
                if (!empty($document->searchable_content)) {
                    return $this->generateContentSnippet($document, $query);
                }
                return '';
        }
    }

    protected function generateAdditionalDocumentSnippet($document, $query)
    {
        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));
        $matchingFiles = [];

        if ($document->additionalDocuments && $document->additionalDocuments->count() > 0) {
            foreach ($document->additionalDocuments as $additionalDoc) {
                foreach ($searchTerms as $term) {
                    if (stripos($additionalDoc->nama_file ?? '', $term) !== false ||
                        stripos($additionalDoc->deskripsi ?? '', $term) !== false) {
                        $highlightedName = $this->highlightInText($additionalDoc->nama_file, $query);
                        $matchingFiles[] = $highlightedName;
                        break;
                    }
                }
            }
        }

        if (empty($matchingFiles)) {
            return '';
        }

        if (count($matchingFiles) == 1) {
            return "Dokumen tambahan: " . $matchingFiles[0];
        } else {
            $displayFiles = array_slice($matchingFiles, 0, 2);
            $moreCount = count($matchingFiles) - 2;

            $result = "Dokumen tambahan: " . implode(", ", $displayFiles);
            if ($moreCount > 0) {
                $result .= " +" . $moreCount . " lainnya";
            }

            return $result;
        }
    }


    protected function generateContentSnippet($document, $query, $maxLength = 200)
    {
        $content = $document->searchable_content ?? '';

        if (empty($content)) {
            return '';
        }

        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));
        $keywordPos = false;
        $matchedTerm = '';

        foreach ($searchTerms as $term) {
            $pos = stripos($content, $term);
            if ($pos !== false) {
                $keywordPos = $pos;
                $matchedTerm = $term;
                break;
            }
        }

        if ($keywordPos === false) {
            return substr($content, 0, $maxLength) . (strlen($content) > $maxLength ? '...' : '');
        }

        $contextBefore = 60;
        $contextAfter = $maxLength - $contextBefore - strlen($matchedTerm);

        $start = max(0, $keywordPos - $contextBefore);
        $snippet = substr($content, $start, $maxLength);

        if ($start > 0) {
            $spacePos = strpos($snippet, ' ');
            if ($spacePos !== false && $spacePos < 20) {
                $snippet = substr($snippet, $spacePos + 1);
                $snippet = '...' . $snippet;
            } else {
                $snippet = '...' . $snippet;
            }
        }

        if (strlen($content) > ($start + $maxLength)) {
            $lastSpace = strrpos($snippet, ' ');
            if ($lastSpace !== false && $lastSpace > (strlen($snippet) - 20)) {
                $snippet = substr($snippet, 0, $lastSpace) . '...';
            } else {
                $snippet = $snippet . '...';
            }
        }
        return $snippet;
    }

    protected function generateMetadataSnippet($document, $query, $maxLength = 100)
    {
        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));
        $metadata = [];
        $matchedFields = [];

        if (!empty($document->notes)) {
            foreach ($searchTerms as $term) {
                if (stripos($document->notes, $term) !== false) {
                    $metadata[] = $document->notes;
                    $matchedFields[] = 'notes';
                    break;
                }
            }
        }

        if (!empty($document->search_keywords)) {
            foreach ($searchTerms as $term) {
                if (stripos($document->search_keywords, $term) !== false) {
                    $metadata[] = $document->search_keywords;
                    $matchedFields[] = 'keywords';
                    break;
                }
            }
        }

        if (empty($metadata) && !empty($document->name)) {
            foreach ($searchTerms as $term) {
                if (stripos($document->name, $term) !== false) {
                    $metadata[] = $document->name;
                    $matchedFields[] = 'name';
                    break;
                }
            }
        }

        if (empty($metadata) && !empty($document->file_name)) {
            foreach ($searchTerms as $term) {
                if (stripos($document->file_name, $term) !== false) {
                    $metadata[] = $document->file_name;
                    $matchedFields[] = 'filename';
                    break;
                }
            }
        }

        if (empty($metadata)) {
            return 'Match ditemukan dalam metadata dokumen';
        }

        $content = implode(' ', $metadata);

        if (strlen($content) > $maxLength) {
            $content = substr($content, 0, $maxLength) . '...';
        }

        $highlightedContent = $this->highlightInText($content, $query);

        $prefix = '';
        if (in_array('notes', $matchedFields)) {
            $prefix = 'Catatan: ';
        } elseif (in_array('keywords', $matchedFields)) {
            $prefix = 'Keywords: ';
        } elseif (in_array('name', $matchedFields)) {
            $prefix = 'Nama: ';
        } elseif (in_array('filename', $matchedFields)) {
            $prefix = 'File: ';
        }

        return $prefix . $highlightedContent;
    }

    protected function highlightInText($text, $query)
    {
        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));

        foreach ($searchTerms as $term) {
            $text = preg_replace(
                '/(' . preg_quote($term, '/') . ')/i',
                '<mark class="search-highlight">$1</mark>',
                $text
            );
        }

        return $text;
    }

    protected function generateEnhancedMatchAnalysis($document, $query)
    {
        $analysis = [
            'query' => $query,
            'match_source' => $document->match_source ?? 'unknown',
            'additional_documents' => [
                'total_count' => $document->additionalDocuments ? $document->additionalDocuments->count() : 0,
                'matched_documents' => [],
                'match_count' => 0
            ]
        ];

        if ($document->additionalDocuments && $document->additionalDocuments->count() > 0) {
            $matchingDocs = $document->getMatchingAdditionalDocuments($query);
            $analysis['additional_documents']['matched_documents'] = $matchingDocs->toArray();
            $analysis['additional_documents']['match_count'] = $matchingDocs->count();
        }

        return $analysis;
    }

    protected function getSafeMatchAnalysis($document, $query, $includeAdditional): array
    {
        try {
            $searchTerms = array_filter(array_map('trim', explode(' ', $query)));
            $analysis = [
                'total_terms' => count($searchTerms),
                'matched_terms' => [],
                'match_locations' => []
            ];

            if ($includeAdditional && isset($document->additionalDocuments) && $document->additionalDocuments) {
                $analysis['additional_documents'] = [
                    'total_count' => $document->additionalDocuments->count(),
                    'matched_documents' => [],
                    'match_count' => 0
                ];

                foreach ($document->additionalDocuments as $additionalDoc) {
                    $matchedTerms = [];
                    foreach ($searchTerms as $term) {
                        if (stripos($additionalDoc->nama_file ?? '', $term) !== false ||
                            stripos($additionalDoc->deskripsi ?? '', $term) !== false) {
                            $matchedTerms[] = $term;
                        }
                    }

                    if (!empty($matchedTerms)) {
                        $analysis['additional_documents']['matched_documents'][] = [
                            'id' => $additionalDoc->id,
                            'nama_file' => $additionalDoc->nama_file,
                            'matched_terms' => $matchedTerms
                        ];
                        $analysis['additional_documents']['match_count']++;
                    }
                }
            }

            return $analysis;

        } catch (\Exception $e) {
            Log::warning('Error in safe match analysis', [
                'error' => $e->getMessage(),
                'document_id' => $document->id ?? 'unknown'
            ]);

            return [
                'total_terms' => 0,
                'matched_terms' => [],
                'match_locations' => []
            ];
        }
    }

    protected function buildEnhancedRelevanceScoring($searchTerms, $searchMode, $includeAdditional): string
    {
        $conditions = [];

        foreach ($searchTerms as $index => $term) {
            $baseScore = 100 - ($index * 5);

            // Main document scoring
            $conditions[] = "WHEN name LIKE '%{$term}%' THEN {$baseScore}";
            $conditions[] = "WHEN file_name LIKE '%{$term}%' THEN " . ($baseScore - 20);
            $conditions[] = "WHEN searchable_content LIKE '%{$term}%' THEN " . ($baseScore - 40);

            if ($includeAdditional) {
                $additionalScore = $baseScore - 30;
                $conditions[] = "WHEN EXISTS(
                    SELECT 1 FROM additional_documents ad
                    WHERE ad.main_document_id = documents.id
                    AND ad.nama_file LIKE '%{$term}%'
                ) THEN {$additionalScore}";
            }
        }

        return "CASE " . implode(' ', $conditions) . " ELSE 1 END";
    }

    protected function getEnhancedMatchAnalysis($document, $query, $includeAdditional): array
    {
        $analysis = $this->getMatchAnalysis($document, $query);

        if ($includeAdditional && $document->additionalDocuments) {
            $analysis['additional_documents'] = [
                'total_count' => $document->additionalDocuments->count(),
                'matched_documents' => [],
                'match_count' => 0
            ];

            $searchTerms = array_filter(array_map('trim', explode(' ', $query)));

            foreach ($document->additionalDocuments as $additionalDoc) {
                $matchedTerms = [];
                foreach ($searchTerms as $term) {
                    if (stripos($additionalDoc->nama_file ?? '', $term) !== false ||
                        stripos($additionalDoc->deskripsi ?? '', $term) !== false) {
                        $matchedTerms[] = $term;
                    }
                }

                if (!empty($matchedTerms)) {
                    $analysis['additional_documents']['matched_documents'][] = [
                        'id' => $additionalDoc->id,
                        'nama_file' => $additionalDoc->nama_file,
                        'matched_terms' => $matchedTerms
                    ];
                    $analysis['additional_documents']['match_count']++;
                }
            }
        }

        return $analysis;
    }

    protected function getEnhancedSearchSnippet($document, $query, $includeAdditional, $maxLength = 150): string
    {
        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));

        $additionalMatches = [];
        $hasAdditionalMatch = false;

        if ($includeAdditional && isset($document->additionalDocuments) && $document->additionalDocuments) {
            foreach ($document->additionalDocuments as $additionalDoc) {
                $fileName = $additionalDoc->nama_file ?? '';
                $description = $additionalDoc->deskripsi ?? '';

                $matchedTerms = [];
                foreach ($searchTerms as $term) {
                    if (stripos($fileName, $term) !== false || stripos($description, $term) !== false) {
                        $matchedTerms[] = $term;
                        $hasAdditionalMatch = true;
                    }
                }

                if (!empty($matchedTerms)) {
                    $snippet = $fileName;
                    if ($description && stripos($description, implode('|', $searchTerms)) !== false) {
                        $snippet .= " - " . substr($description, 0, 50);
                    }

                    $additionalMatches[] = [
                        'file_name' => $fileName,
                        'snippet' => $snippet,
                        'matched_terms' => $matchedTerms,
                        'match_type' => 'additional_document'
                    ];
                }
            }
        }

        if (!empty($additionalMatches)) {
            $primaryMatch = $additionalMatches[0];
            $snippet = $primaryMatch['snippet'];

            foreach ($primaryMatch['matched_terms'] as $term) {
                $snippet = preg_replace(
                    '/(' . preg_quote($term, '/') . ')/i',
                    '<strong>$1</strong>',
                    $snippet
                );
            }

            $additionalCount = count($additionalMatches);
            if ($additionalCount > 1) {
                $snippet .= " (+{$additionalCount} dokumen tambahan lainnya)";
            }

            return "📎 Dokumen tambahan: " . $snippet;
        }

        // Fallback ke konten utama jika tidak ada match di additional documents
        $content = $document->searchable_content ?? '';

        if (empty($content)) {
            $metadata = [];
            if ($document->name) $metadata[] = $document->name;
            if ($document->file_name) $metadata[] = $document->file_name;
            if ($document->notes) $metadata[] = $document->notes;

            $content = implode(' ', $metadata);

            if (empty($content)) {
                return 'Konten belum diekstrak - pencarian terbatas pada metadata';
            }
        }

        // Cari posisi keyword dalam content
        $keywordPos = false;
        foreach ($searchTerms as $term) {
            $pos = stripos($content, $term);
            if ($pos !== false) {
                $keywordPos = $pos;
                break;
            }
        }

        if ($keywordPos === false) {
            // Jika tidak ditemukan, return awal content
            return substr($content, 0, $maxLength) . (strlen($content) > $maxLength ? '...' : '');
        }

        // Ambil snippet di sekitar keyword
        $start = max(0, $keywordPos - 50);
        $snippet = substr($content, $start, $maxLength);

        // Add ellipsis if needed
        if ($start > 0) $snippet = '...' . $snippet;
        if (strlen($content) > ($start + $maxLength)) $snippet = $snippet . '...';

        return $snippet;
    }

    // Helper method untuk check additional document match
    protected function hasAdditionalDocumentMatch($document, $query): bool
    {
        if (!$document->additionalDocuments || $document->additionalDocuments->isEmpty()) {
            return false;
        }

        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));

        foreach ($document->additionalDocuments as $additionalDoc) {
            foreach ($searchTerms as $term) {
                if (stripos($additionalDoc->nama_file ?? '', $term) !== false ||
                    stripos($additionalDoc->deskripsi ?? '', $term) !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    // Helper method untuk enhanced search explanation
    protected function getEnhancedSearchExplanation($query, $searchMode, $includeAdditional): string
    {
        $explanation = $this->getSearchExplanation($query, $searchMode);

        if ($includeAdditional) {
            $explanation .= " (termasuk pencarian dalam dokumen tambahan)";
        }

        return $explanation;
    }

    protected function buildRelevanceScoring($searchTerms, $searchMode): string
    {
        $conditions = [];

        foreach ($searchTerms as $index => $term) {
            $baseScore = 100 - ($index * 5); // Kata pertama lebih penting

            // Bonus score jika di nama dokumen
            $conditions[] = "WHEN name LIKE '%{$term}%' THEN {$baseScore}";

            // Score menengah jika di nama file
            $fileScore = $baseScore - 20;
            $conditions[] = "WHEN file_name LIKE '%{$term}%' THEN {$fileScore}";

            // Score rendah jika di konten
            $contentScore = $baseScore - 40;
            $conditions[] = "WHEN searchable_content LIKE '%{$term}%' THEN {$contentScore}";
        }

        // Bonus untuk dokumen yang mengandung semua kata
        if ($searchMode === 'flexible') {
            $allTermsCondition = [];
            foreach ($searchTerms as $term) {
                $allTermsCondition[] = "(name LIKE '%{$term}%' OR file_name LIKE '%{$term}%' OR searchable_content LIKE '%{$term}%')";
            }
            $conditions[] = "WHEN " . implode(' AND ', $allTermsCondition) . " THEN 150"; // Bonus tinggi
        }

        return "CASE " . implode(' ', $conditions) . " ELSE 1 END";
    }

    protected function getMatchAnalysis($document, $query): array
    {
        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));
        $analysis = [
            'total_terms' => count($searchTerms),
            'matched_terms' => [],
            'match_locations' => [],
            'match_percentage' => 0
        ];

        $allText = strtolower(
            ($document->name ?? '') . ' ' .
            ($document->file_name ?? '') . ' ' .
            ($document->searchable_content ?? '') . ' ' .
            ($document->notes ?? '')
        );

        foreach ($searchTerms as $term) {
            $termLower = strtolower($term);
            $found = false;
            $locations = [];

            // Check di nama
            if (stripos($document->name ?? '', $term) !== false) {
                $found = true;
                $locations[] = 'name';
            }

            // Check di file name
            if (stripos($document->file_name ?? '', $term) !== false) {
                $found = true;
                $locations[] = 'filename';
            }

            // Check di konten
            if (stripos($document->searchable_content ?? '', $term) !== false) {
                $found = true;
                $locations[] = 'content';
            }

            // Check di notes
            if (stripos($document->notes ?? '', $term) !== false) {
                $found = true;
                $locations[] = 'notes';
            }

            if ($found) {
                $analysis['matched_terms'][] = $term;
                $analysis['match_locations'][$term] = $locations;
            }
        }

        $analysis['match_percentage'] = count($analysis['matched_terms']) / count($searchTerms) * 100;

        return $analysis;
    }

    protected function getSearchExplanation($query, $searchMode): string
    {
        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));

        if (count($searchTerms) <= 1) {
            return "Mencari dokumen yang mengandung kata '{$query}'";
        }

        $termsText = '"' . implode('", "', $searchTerms) . '"';

        if ($searchMode === 'strict') {
            return "Mencari dokumen yang mengandung SEMUA kata: {$termsText}";
        } else {
            return "Mencari dokumen yang mengandung SALAH SATU atau SEMUA kata: {$termsText} (dokumen dengan semua kata diprioritaskan)";
        }
    }

    protected function containsAllTerms($text, $query): bool
    {
        if (empty($text) || empty($query)) return false;

        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));
        $text = strtolower($text);

        foreach ($searchTerms as $term) {
            if (stripos($text, strtolower($term)) === false) {
                return false;
            }
        }

        return true;
    }

    public function getSearchSuggestions(Request $request)
    {
        try {
            $query = $request->get('q', '');
            $limit = min((int) $request->get('limit', 8), 15);

            if (strlen($query) < 2) {
                return response()->json(['success' => true, 'data' => []]);
            }

            $suggestions = [];

            // Get from document names
            $nameMatches = Document::where('name', 'LIKE', "%{$query}%")
                ->whereNotNull('name')
                ->limit($limit)
                ->pluck('name')
                ->unique()
                ->take(5);

            foreach ($nameMatches as $name) {
                $suggestions[] = [
                    'value' => $name,
                    'type' => 'document_name',
                    'display' => $name,
                    'icon' => 'fas fa-file-alt'
                ];
            }

            // Get from filenames (without extension)
            if (count($suggestions) < $limit) {
                $filenameMatches = Document::where('file_name', 'LIKE', "%{$query}%")
                    ->whereNotNull('file_name')
                    ->limit($limit - count($suggestions))
                    ->get()
                    ->map(function($doc) {
                        return pathinfo($doc->file_name, PATHINFO_FILENAME);
                    })
                    ->unique()
                    ->filter(function($filename) use ($query) {
                        return stripos($filename, $query) !== false;
                    });

                foreach ($filenameMatches as $filename) {
                    $suggestions[] = [
                        'value' => $filename,
                        'type' => 'filename',
                        'display' => $filename,
                        'icon' => 'fas fa-file'
                    ];
                }
            }

            // Get from keywords (if we have space)
            if (count($suggestions) < $limit) {
                $keywordMatches = Document::whereNotNull('search_keywords')
                    ->where('search_keywords', 'LIKE', "%{$query}%")
                    ->limit(10)
                    ->get()
                    ->flatMap(function($doc) use ($query) {
                        if (empty($doc->search_keywords)) return [];

                        $keywords = explode(',', $doc->search_keywords);
                        return array_filter($keywords, function($keyword) use ($query) {
                            $keyword = trim($keyword);
                            return strlen($keyword) >= 3 && stripos($keyword, $query) !== false;
                        });
                    })
                    ->unique()
                    ->take($limit - count($suggestions));

                foreach ($keywordMatches as $keyword) {
                    $suggestions[] = [
                        'value' => trim($keyword),
                        'type' => 'keyword',
                        'display' => trim($keyword),
                        'icon' => 'fas fa-tag'
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'data' => array_slice($suggestions, 0, $limit)
            ]);

        } catch (\Exception $e) {
            Log::error('Search suggestions error', [
                'error' => $e->getMessage(),
                'query' => $request->get('q')
            ]);

            return response()->json([
                'success' => false,
                'data' => []
            ]);
        }
    }

    public function batchExtractContent(Request $request)
    {
        $request->validate([
            'standar_id' => 'nullable|exists:standar_akreditasi,id',
            'force_reextract' => 'boolean',
            'limit' => 'integer|min:1|max:50'
        ]);

        try {
            $standarId = $request->get('standar_id');
            $forceReextract = $request->get('force_reextract', false);
            $limit = $request->get('limit', 10);

            Log::info('Batch extraction started', [
                'standar_id' => $standarId,
                'force_reextract' => $forceReextract,
                'limit' => $limit,
                'user_id' => Auth::id()
            ]);

            // Get documents yang perlu di-extract
            $query = Document::whereNotNull('file_path');

            if ($standarId) {
                $query->where(function ($q) use ($standarId) {
                    $q->whereHas('documentTemplate.standarAkreditasi', function ($q2) use ($standarId) {
                        $q2->where('standar_akreditasi.id', $standarId);
                    })
                    ->orWhereHas('standarAkreditasi', function ($q2) use ($standarId) {
                        $q2->where('standar_akreditasi.id', $standarId);
                    });
                });
            }

            if ($forceReextract) {
                // Re-extract semua dokumen yang ada file
                $query->whereNotNull('file_path');
            } else {
                // Hanya extract yang pending/failed atau belum ada content
                $query->where(function ($q) {
                    $q->whereIn('content_extraction_status', ['pending', 'failed'])
                      ->orWhere(function($q2) {
                          $q2->whereNull('searchable_content')
                              ->orWhere('searchable_content', '');
                      });
                });
            }

            $documents = $query->limit($limit)->get();

            $extracted = 0;
            $failed = 0;
            $errors = [];

            foreach ($documents as $document) {
                try {
                    Log::info('Processing batch extraction', [
                        'document_id' => $document->id,
                        'file_name' => $document->file_name,
                        'current_status' => $document->content_extraction_status
                    ]);

                    if ($document->extractFileContent()) {
                        $extracted++;
                        Log::info('Batch extraction successful', [
                            'document_id' => $document->id,
                            'content_length' => strlen($document->fresh()->searchable_content ?? '')
                        ]);
                    } else {
                        $failed++;
                        $error = "Doc ID {$document->id} ({$document->file_name}): " .
                                ($document->fresh()->extraction_error ?? 'Unknown error');
                        $errors[] = $error;

                        Log::warning('Batch extraction failed', [
                            'document_id' => $document->id,
                            'error' => $document->fresh()->extraction_error
                        ]);
                    }
                } catch (\Exception $e) {
                    $failed++;
                    $error = "Doc ID {$document->id} ({$document->file_name}): " . $e->getMessage();
                    $errors[] = $error;

                    Log::error('Batch extraction exception', [
                        'document_id' => $document->id,
                        'error' => $e->getMessage(),
                        'line' => $e->getLine()
                    ]);
                }

                usleep(100000);
            }

            $message = "Batch extraction selesai: {$extracted} berhasil, {$failed} gagal dari {$documents->count()} dokumen";

            Log::info('Batch extraction completed', [
                'total_processed' => $documents->count(),
                'successful_extractions' => $extracted,
                'failed_extractions' => $failed,
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'total_processed' => $documents->count(),
                    'successful_extractions' => $extracted,
                    'failed_extractions' => $failed,
                    'errors' => array_slice($errors, 0, 5), // Max 5 errors in response
                    'has_more_errors' => count($errors) > 5
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Batch content extraction error', [
                'error' => $e->getMessage(),
                'standar_id' => $request->get('standar_id'),
                'user_id' => Auth::id(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat batch extraction: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getSearchStatistics($id = null)
    {
        try {
            $query = Document::query();

            if ($id) {
                $standar = StandarAkreditasi::findOrFail($id);
                $query->where(function ($q) use ($id) {
                    $q->whereHas('documentTemplate.standarAkreditasi', function ($q2) use ($id) {
                        $q2->where('standar_akreditasi.id', $id);
                    })
                    ->orWhereHas('standarAkreditasi', function ($q2) use ($id) {
                        $q2->where('standar_akreditasi.id', $id);
                    });
                });
            }

            $stats = [
                'total_documents' => $query->count(),
                'content_extracted' => $query->where('content_extraction_status', 'completed')->count(),
                'extraction_pending' => $query->where('content_extraction_status', 'pending')->count(),
                'extraction_failed' => $query->where('content_extraction_status', 'failed')->count(),
                'searchable_documents' => $query->whereNotNull('searchable_content')->count()
            ];

            $stats['extraction_percentage'] = $stats['total_documents'] > 0 ?
                round(($stats['content_extracted'] / $stats['total_documents']) * 100, 2) : 0;

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat statistik pencarian: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getExtractionStatus($id = null)
    {
        try {
            if ($id) {
                // Get status untuk dokumen tertentu
                $document = Document::findOrFail($id);

                return response()->json([
                    'success' => true,
                    'status' => [
                        'status' => $document->content_extraction_status ?? 'pending',
                        'has_content' => !empty($document->searchable_content),
                        'extracted_at' => $document->content_extracted_at,
                        'error' => $document->extraction_error,
                        'needs_extraction' => $document->needsContentExtraction(),
                        'content_length' => strlen($document->searchable_content ?? ''),
                        'keywords_count' => !empty($document->search_keywords) ?
                            count(explode(',', $document->search_keywords)) : 0,
                        'file_exists' => $document->hasFile(),
                        'file_path' => $document->file_path,
                        'file_name' => $document->file_name
                    ]
                ]);
            } else {
                // Get overall statistics
                $stats = [
                    'total_documents' => Document::whereNotNull('file_path')->count(),
                    'completed' => Document::where('content_extraction_status', 'completed')->count(),
                    'pending' => Document::where('content_extraction_status', 'pending')->count(),
                    'failed' => Document::where('content_extraction_status', 'failed')->count(),
                    'processing' => Document::where('content_extraction_status', 'processing')->count(),
                    'with_content' => Document::whereNotNull('searchable_content')
                        ->where('searchable_content', '!=', '')->count()
                ];

                $stats['completion_percentage'] = $stats['total_documents'] > 0 ?
                    round(($stats['completed'] / $stats['total_documents']) * 100, 2) : 0;

                return response()->json([
                    'success' => true,
                    'stats' => $stats
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Get extraction status error', [
                'error' => $e->getMessage(),
                'document_id' => $id,
                'line' => $e->getLine()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat status ekstraksi: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getExtractionStatistics()
    {
        try {
            $stats = [
                'overview' => [
                    'total_documents' => Document::whereNotNull('file_path')->count(),
                    'completed' => Document::where('content_extraction_status', 'completed')->count(),
                    'pending' => Document::where('content_extraction_status', 'pending')->count(),
                    'failed' => Document::where('content_extraction_status', 'failed')->count(),
                    'processing' => Document::where('content_extraction_status', 'processing')->count()
                ],
                'content_stats' => [
                    'with_content' => Document::whereNotNull('searchable_content')
                        ->where('searchable_content', '!=', '')->count(),
                    'avg_content_length' => Document::whereNotNull('searchable_content')
                        ->where('searchable_content', '!=', '')
                        ->selectRaw('AVG(LENGTH(searchable_content)) as avg_length')
                        ->value('avg_length'),
                    'total_keywords' => Document::whereNotNull('search_keywords')
                        ->where('search_keywords', '!=', '')
                        ->count()
                ],
                'file_types' => Document::whereNotNull('file_path')
                    ->selectRaw('
                        LOWER(SUBSTRING_INDEX(file_name, ".", -1)) as file_extension,
                        COUNT(*) as count,
                        SUM(CASE WHEN content_extraction_status = "completed" THEN 1 ELSE 0 END) as completed_count
                    ')
                    ->groupBy('file_extension')
                    ->orderBy('count', 'desc')
                    ->get(),
                'recent_extractions' => Document::where('content_extraction_status', 'completed')
                    ->whereNotNull('content_extracted_at')
                    ->with(['uploader:id,name'])
                    ->orderBy('content_extracted_at', 'desc')
                    ->limit(10)
                    ->get()
                    ->map(function($doc) {
                        return [
                            'id' => $doc->id,
                            'name' => $doc->display_name,
                            'file_name' => $doc->file_name,
                            'extracted_at' => $doc->content_extracted_at,
                            'uploader_name' => $doc->uploader_name,
                            'content_length' => strlen($doc->searchable_content ?? ''),
                            'keywords_count' => !empty($doc->search_keywords) ?
                                count(explode(',', $doc->search_keywords)) : 0
                        ];
                    })
            ];

            // Calculate completion percentage
            $stats['overview']['completion_percentage'] = $stats['overview']['total_documents'] > 0 ?
                round(($stats['overview']['completed'] / $stats['overview']['total_documents']) * 100, 2) : 0;

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Get extraction statistics error', [
                'error' => $e->getMessage(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat statistik ekstraksi: ' . $e->getMessage()
            ], 500);
        }
    }

    public function extractDocumentContent($id)
    {
        try {
            $document = Document::findOrFail($id);

            Log::info('Manual extraction triggered', [
                'document_id' => $id,
                'current_status' => $document->content_extraction_status,
                'user_id' => Auth::id(),
                'file_path' => $document->file_path,
                'has_file' => $document->hasFile()
            ]);

            if (!$document->hasFile()) {
                return response()->json([
                    'success' => false,
                    'message' => 'File tidak ditemukan untuk dokumen ini'
                ], 422);
            }

            if ($document->extractFileContent()) {
                $freshDocument = $document->fresh();

                Log::info('Manual extraction successful', [
                    'document_id' => $id,
                    'new_status' => $freshDocument->content_extraction_status,
                    'content_length' => strlen($freshDocument->searchable_content ?? ''),
                    'keywords_count' => !empty($freshDocument->search_keywords) ?
                        count(explode(',', $freshDocument->search_keywords)) : 0
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Konten berhasil diekstrak',
                    'data' => [
                        'document_id' => $document->id,
                        'extraction_status' => $freshDocument->content_extraction_status,
                        'extracted_at' => $freshDocument->content_extracted_at,
                        'content_length' => strlen($freshDocument->searchable_content ?? ''),
                        'has_content' => !empty($freshDocument->searchable_content),
                        'keywords_count' => !empty($freshDocument->search_keywords) ?
                            count(explode(',', $freshDocument->search_keywords)) : 0
                    ]
                ]);
            } else {
                $freshDocument = $document->fresh();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengekstrak konten: ' . ($freshDocument->extraction_error ?? 'Unknown error')
                ], 422);
            }

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen tidak ditemukan'
            ], 404);

        } catch (\Exception $e) {
            Log::error('Manual extraction error', [
                'error' => $e->getMessage(),
                'document_id' => $id,
                'user_id' => Auth::id(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengekstrak konten: ' . $e->getMessage()
            ], 500);
        }
    }

    protected function getMatchType($document, $query): string
    {
        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));

        // Check if all terms found in name
        if ($this->containsAllTerms($document->name ?? '', $query)) {
            return 'name';
        }

        // Check if all terms found in filename
        if ($this->containsAllTerms($document->file_name ?? '', $query)) {
            return 'filename';
        }

        // Check if all terms found in content
        if ($this->containsAllTerms($document->searchable_content ?? '', $query)) {
            return 'content';
        }

        // Check partial matches
        $text = strtolower(($document->name ?? '') . ' ' . ($document->file_name ?? '') . ' ' . ($document->searchable_content ?? ''));
        $foundTerms = 0;

        foreach ($searchTerms as $term) {
            if (stripos($text, strtolower($term)) !== false) {
                $foundTerms++;
            }
        }

        if ($foundTerms === count($searchTerms)) {
            return 'mixed';
        } elseif ($foundTerms > 0) {
            return 'partial';
        }

        return 'none';
    }

    protected function getSearchSnippet($document, $query, $maxLength = 150): string
    {
        if (empty($query)) {
            return '';
        }

        $content = $document->searchable_content ?? '';

        if (empty($content)) {
            $metadata = [];
            if ($document->name) $metadata[] = $document->name;
            if ($document->file_name) $metadata[] = $document->file_name;
            if ($document->notes) $metadata[] = $document->notes;

            $content = implode(' ', $metadata);

            if (empty($content)) {
                return 'Konten belum diekstrak - pencarian terbatas pada metadata';
            }
        }

        $keywordPos = stripos($content, $query);

        if ($keywordPos === false) {
            return substr($content, 0, $maxLength) . (strlen($content) > $maxLength ? '...' : '');
        }

        $start = max(0, $keywordPos - 50);
        $snippet = substr($content, $start, $maxLength);

        if ($start > 0) $snippet = '...' . $snippet;
        if (strlen($content) > ($start + $maxLength)) $snippet = $snippet . '...';

        return $snippet;
    }

    public function getAdditionalDocuments($documentId)
    {
        try {
            \Illuminate\Support\Facades\Log::info('=== GET ADDITIONAL DOCUMENTS START ===', [
                'document_id' => $documentId,
                'user_id' => \Illuminate\Support\Facades\Auth::id(),
                'server_time' => now()->format('Y-m-d H:i:s'),
                'timezone' => config('app.timezone', 'UTC')
            ]);

            $mainDocument = Document::find($documentId);
            if (!$mainDocument) {
                return response()->json([
                    'success' => false,
                    'message' => 'Dokumen utama tidak ditemukan',
                    'documents' => [],
                    'count' => 0
                ], 404);
            }

            $additionalDocs = \App\Models\AdditionalDocument::where('main_document_id', $documentId)
                ->with(['uploader:id,name'])
                ->orderBy('created_at', 'asc')
                ->get();

            \Illuminate\Support\Facades\Log::info('Additional documents found', [
                'document_id' => $documentId,
                'count' => $additionalDocs->count()
            ]);

            if ($additionalDocs->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'documents' => [],
                    'count' => 0,
                    'message' => 'Belum ada dokumen tambahan yang diupload'
                ]);
            }

            $formattedDocs = $additionalDocs->map(function($doc) use ($documentId) {
                $createdAt = $doc->created_at;

                if (config('app.timezone') !== 'UTC') {
                    $createdAt = $createdAt->setTimezone(config('app.timezone', 'Asia/Jakarta'));
                }

                $namaHari = [
                    'Sunday' => 'Minggu',
                    'Monday' => 'Senin',
                    'Tuesday' => 'Selasa',
                    'Wednesday' => 'Rabu',
                    'Thursday' => 'Kamis',
                    'Friday' => 'Jumat',
                    'Saturday' => 'Sabtu'
                ];

                $namaBulan = [
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                ];

                $hariInggris = $createdAt->format('l');
                $hari = $namaHari[$hariInggris] ?? $hariInggris;
                $tanggal = $createdAt->format('j');
                $bulan = $namaBulan[(int)$createdAt->format('n')] ?? $createdAt->format('F');
                $tahun = $createdAt->format('Y');

                $tanggalIndonesia = "{$hari}, {$tanggal} {$bulan} {$tahun}";

                // PERBAIKAN: Base data dengan upload_type dan path_file
                $baseData = [
                    'id' => $doc->id,
                    'nama_file' => $doc->nama_file,
                    'ukuran_file' => $doc->ukuran_file,
                    'mime_type' => $doc->mime_type,
                    'deskripsi' => $doc->deskripsi,
                    'uploader_name' => $doc->uploader ? $doc->uploader->name : 'Tidak diketahui',
                    'upload_type' => $doc->upload_type ?? 'file', // PENTING: Tambahkan ini
                    'path_file' => $doc->path_file, // PENTING: Tambahkan ini

                    'created_at' => $tanggalIndonesia,
                    'created_at_iso' => $createdAt->toISOString(),
                    'upload_timestamp' => $createdAt->timestamp,
                    'formatted_date' => $tanggalIndonesia,
                    'file_exists' => $doc->fileExists(),
                ];

                // PERBAIKAN: Conditional URLs berdasarkan upload_type
                if ($doc->upload_type === 'gdrive_link') {
                    // Google Drive link tidak memerlukan URL download/preview internal
                    $baseData['download_url'] = null;
                    $baseData['preview_url'] = null;
                } else {
                    // File biasa menggunakan URL internal
                    $baseData['download_url'] = route('shared.document.download.additional', [
                        'documentId' => $documentId,
                        'id' => $doc->id
                    ]);
                    $baseData['preview_url'] = route('shared.document.preview.additional', [
                        'documentId' => $documentId,
                        'id' => $doc->id
                    ]);
                }

                // Debug information
                $baseData['debug_info'] = [
                    'original_created_at' => $doc->created_at->toISOString(),
                    'server_timezone' => config('app.timezone'),
                    'adjusted_time' => $createdAt->format('Y-m-d H:i:s T'),
                    'formatted_date' => $tanggalIndonesia,
                    'upload_type' => $doc->upload_type ?? 'file',
                    'is_gdrive_link' => $doc->upload_type === 'gdrive_link',
                    'has_physical_file' => $doc->upload_type !== 'gdrive_link'
                ];

                return $baseData;
            });

            return response()->json([
                'success' => true,
                'documents' => $formattedDocs,
                'count' => $additionalDocs->count(),
                'server_time' => now()->toISOString(),
                'server_timezone' => config('app.timezone', 'UTC'),
                'debug' => [
                    'timezone_config' => config('app.timezone'),
                    'server_time_formatted' => now()->format('Y-m-d H:i:s T'),
                    'documents_processed' => $formattedDocs->count(),
                    'gdrive_links_found' => $additionalDocs->where('upload_type', 'gdrive_link')->count()
                ]
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Get additional documents error', [
                'error' => $e->getMessage(),
                'document_id' => $documentId,
                'line' => $e->getLine()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
                'documents' => [],
                'count' => 0
            ], 500);
        }
    }

    public function uploadAdditionalDocuments(Request $request, $documentId)
    {
        try {
            $request->validate([
                'files.*' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,htm,html|max:10240',
            ]);

            $mainDocument = Document::findOrFail($documentId);
            $uploadedFiles = [];

            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    // Generate unique filename dengan panjang terbatas
                    $originalName = $file->getClientOriginalName();
                    $extension = $file->getClientOriginalExtension();

                    // Batasi nama file asli (tanpa ekstensi) maksimal 50 karakter
                    $nameWithoutExt = pathinfo($originalName, PATHINFO_FILENAME);
                    $truncatedName = \Illuminate\Support\Str::limit($nameWithoutExt, 50, '');

                    // Generate filename yang lebih pendek
                    $timestamp = time();
                    $randomString = \Illuminate\Support\Str::random(5); // Kurangi dari 10 ke 5
                    $filename = $timestamp . '_' . $randomString . '_' . $truncatedName . '.' . $extension;

                    // Pastikan total panjang filename tidak melebihi 80 karakter
                    if (strlen($filename) > 80) {
                        $filename = $timestamp . '_' . $randomString . '.' . $extension;
                    }

                    // Store file
                    $path = $file->storeAs('additional_documents', $filename, 'public');

                    // Pastikan path tidak terlalu panjang untuk kolom database (maksimal 190 karakter)
                    if (strlen($path) > 190) {
                        // Jika masih terlalu panjang, gunakan nama file yang lebih sederhana
                        $simpleFilename = $timestamp . '_' . $randomString . '.' . $extension;
                        $path = $file->storeAs('additional_documents', $simpleFilename, 'public');
                        $filename = $simpleFilename;
                    }

                    // Create database record
                    $additionalDoc = \App\Models\AdditionalDocument::create([
                        'main_document_id' => $documentId,
                        'nama_file' => $originalName, // Tetap simpan nama asli untuk display
                        'nama_file_system' => $filename,
                        'path_file' => $path,
                        'ukuran_file' => $file->getSize(),
                        'mime_type' => $file->getMimeType(),
                        'deskripsi' => null,
                        'uploaded_by' => \Illuminate\Support\Facades\Auth::id(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    try {
                        $additionalDoc->extractFileContent();
                        Log::info('Auto-extraction successful for uploaded additional document', [
                            'document_id' => $additionalDoc->id,
                            'file_name' => $originalName
                        ]);
                    } catch (\Exception $e) {
                        Log::warning('Auto-extraction failed for uploaded additional document', [
                            'document_id' => $additionalDoc->id,
                            'file_name' => $originalName,
                            'error' => $e->getMessage()
                        ]);
                        // Don't fail the upload if extraction fails
                    }

                    $uploadedFiles[] = [
                        'id' => $additionalDoc->id,
                        'nama_file' => $additionalDoc->nama_file,
                        'created_at' => $additionalDoc->created_at->toISOString(),
                        'uploaded_by' => $additionalDoc->uploaded_by
                    ];

                    \Illuminate\Support\Facades\Log::info('Additional document uploaded', [
                        'document_id' => $additionalDoc->id,
                        'main_document_id' => $documentId,
                        'filename' => $originalName,
                        'system_filename' => $filename,
                        'path_length' => strlen($path),
                        'user_id' => \Illuminate\Support\Facades\Auth::id(),
                        'upload_time' => $additionalDoc->created_at->toISOString()
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Dokumen tambahan berhasil diupload',
                'data' => $uploadedFiles,
                'uploaded_at' => now()->toISOString(),
                'count' => count($uploadedFiles)
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error uploading additional documents: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat upload dokumen: ' . $e->getMessage()
            ], 500);
        }
    }

    public function uploadGoogleDriveLink(Request $request, $documentId)
    {
        try {
            $request->validate([
                'gdrive_url' => [
                    'required',
                    'url',
                    'regex:/^https:\/\/(drive|docs)\.google\.com\//'
                ],
                'gdrive_name' => 'required|string|max:255',
                'gdrive_description' => 'nullable|string|max:1000'
            ]);

            // Rest of the method remains the same...
            $mainDocument = Document::findOrFail($documentId);

            $additionalDoc = \App\Models\AdditionalDocument::create([
                'main_document_id' => $documentId,
                'nama_file' => $request->gdrive_name,
                'nama_file_system' => null,
                'path_file' => $request->gdrive_url,
                'ukuran_file' => 0,
                'mime_type' => 'application/vnd.google-apps.link',
                'deskripsi' => $request->gdrive_description,
                'uploaded_by' => \Illuminate\Support\Facades\Auth::id(),
                'upload_type' => 'gdrive_link',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            \Illuminate\Support\Facades\Log::info('Google Drive link added', [
                'document_id' => $additionalDoc->id,
                'main_document_id' => $documentId,
                'gdrive_url' => $request->gdrive_url,
                'name' => $request->gdrive_name,
                'user_id' => \Illuminate\Support\Facades\Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Link Google Drive berhasil ditambahkan',
                'data' => [
                    'id' => $additionalDoc->id,
                    'nama_file' => $additionalDoc->nama_file,
                    'upload_type' => 'gdrive_link',
                    'created_at' => $additionalDoc->created_at->toISOString(),
                    'uploaded_by' => $additionalDoc->uploaded_by
                ],
                'uploaded_at' => now()->toISOString()
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error adding Google Drive link: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menambahkan link: ' . $e->getMessage()
            ], 500);
        }
    }

    public function previewAdditionalDocument($documentId, $additionalId)
    {
        try {
            $additionalDoc = \App\Models\AdditionalDocument::where('main_document_id', $documentId)
                ->where('id', $additionalId)
                ->firstOrFail();

            $filePath = storage_path('app/public/' . $additionalDoc->path_file);

            if (!file_exists($filePath)) {
                abort(404, 'File tidak ditemukan');
            }

            return response()->file($filePath, [
                'Content-Type' => $additionalDoc->mime_type,
                'Content-Disposition' => 'inline; filename="' . $additionalDoc->nama_file . '"'
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error previewing additional document: ' . $e->getMessage());
            abort(404, 'Dokumen tidak dapat dipreview');
        }
    }

    public function downloadAdditionalDocument($documentId, $additionalId)
    {
        try {
            $additionalDoc = \App\Models\AdditionalDocument::where('main_document_id', $documentId)
                ->where('id', $additionalId)
                ->firstOrFail();

            $filePath = storage_path('app/public/' . $additionalDoc->path_file);

            if (!file_exists($filePath)) {
                abort(404, 'File tidak ditemukan');
            }

            return response()->download($filePath, $additionalDoc->nama_file);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error downloading additional document: ' . $e->getMessage());
            abort(404, 'Dokumen tidak dapat didownload');
        }
    }

    public function deleteAdditionalDocument($documentId, $additionalId)
    {
        try {
            $additionalDoc = \App\Models\AdditionalDocument::where('main_document_id', $documentId)
                ->where('id', $additionalId)
                ->firstOrFail();

            // Delete file from storage
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($additionalDoc->path_file)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($additionalDoc->path_file);
            }

            // Delete database record
            $additionalDoc->delete();

            \Illuminate\Support\Facades\Log::info('Additional document deleted', [
                'document_id' => $additionalId,
                'main_document_id' => $documentId,
                'user_id' => \Illuminate\Support\Facades\Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Dokumen berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error deleting additional document: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus dokumen'
            ], 500);
        }
    }

    public function getRealTimeStatistics($id)
    {
        try {

            Log::info('=== GET REAL TIME STATISTICS ===', [
                'standar_id' => $id,
                'request_time' => now()->toISOString(),
                'user_id' => Auth::id()
            ]);

            $standar = StandarAkreditasi::with(['documentTemplates'])->findOrFail($id);

            $templateUploaded = $standar->documentTemplates->filter(function($template) {
                return $template->documents()->exists();
            })->count();

            $additionalDocuments = Document::where('document_type', 'additional')
                ->whereHas('standarAkreditasi', function ($q) use ($standar) {
                    $q->where('standar_akreditasi.id', $standar->id);
                })
                ->count();

            $totalUploaded = $templateUploaded + $additionalDocuments;

            $totalTemplates = $standar->documentTemplates->count();

            $totalExpectedDocuments = $totalTemplates + $additionalDocuments;

            $percentage = $totalExpectedDocuments > 0 ?
                round(($totalUploaded / $totalExpectedDocuments) * 100, 2) : 0;

            $status = 'Belum Upload';
            $statusBadgeClass = 'badge bg-danger';

            if ($percentage == 100) {
                $status = 'Lengkap';
                $statusBadgeClass = 'badge bg-success';
            } elseif ($percentage >= 75) {
                $status = 'Hampir Lengkap';
                $statusBadgeClass = 'badge bg-info';
            } elseif ($percentage >= 50) {
                $status = 'Sebagian';
                $statusBadgeClass = 'badge bg-warning';
            } elseif ($percentage > 0) {
                $status = 'Mulai Upload';
                $statusBadgeClass = 'badge bg-secondary';
            }

            $statistics = [
                'standar_id' => $id,
                'total_templates' => $totalTemplates,
                'total_expected' => $totalExpectedDocuments,
                'template_uploaded' => $templateUploaded,
                'additional_uploaded' => $additionalDocuments,
                'total_uploaded' => $totalUploaded,
                'missing' => max(0, $totalExpectedDocuments - $totalUploaded),
                'percentage' => $percentage,
                'status' => $status,
                'status_badge_class' => $statusBadgeClass,
                'calculation_method' => 'real_time_fresh_query',
                'calculation_formula' => "{$totalUploaded}/{$totalExpectedDocuments} × 100% = {$percentage}%",
                'query_timestamp' => now()->toISOString(),
            ];

            Log::info('=== REAL TIME STATISTICS CALCULATED ===', $statistics);

            return response()->json([
                'success' => true,
                'data' => $statistics
            ]);

        } catch (\Exception $e) {
            Log::error('=== GET REAL TIME STATISTICS ERROR ===', [
                'error' => $e->getMessage(),
                'standard_id' => $id,
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat statistik: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateDocument(Request $request, $id)
    {
        try {
            Log::info('=== ENHANCED UPDATE DOCUMENT START ===', [
                'document_id' => $id,
                'user_id' => Auth::id(),
                'has_file' => $request->hasFile('file'),
                'has_gdrive_url' => $request->filled('gdrive_url'),
                'nama_dokumen' => $request->get('nama_dokumen'),
                'standar_ids' => $request->get('standar_ids')
            ]);

            // Validation Rules
            $rules = [
                'nama_dokumen' => 'required|string|min:3|max:255',
                'deskripsi' => 'nullable|string|max:1000',
                'standar_ids' => 'required|array|min:1',
                'standar_ids.*' => 'integer|exists:standar_akreditasi,id',
                'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:10240',
                'gdrive_url' => 'nullable|url|max:500',
                'upload_type' => 'nullable|string|in:file,link'
            ];

            $messages = [
                'nama_dokumen.required' => 'Nama dokumen wajib diisi',
                'nama_dokumen.min' => 'Nama dokumen minimal 3 karakter',
                'standar_ids.required' => 'Pilih minimal satu standar untuk dokumen ini',
                'standar_ids.min' => 'Pilih minimal satu standar untuk dokumen ini',
                'standar_ids.*.exists' => 'Standar yang dipilih tidak valid',
                'file.mimes' => 'File harus berformat PDF, DOC, DOCX, XLS, XLSX, JPG, atau PNG',
                'file.max' => 'Ukuran file maksimal 10MB',
                'gdrive_url.url' => 'Format URL Google Drive tidak valid',
                'gdrive_url.max' => 'URL terlalu panjang (maksimal 500 karakter)',
                'upload_type.in' => 'Tipe upload tidak valid'
            ];

            $validated = $request->validate($rules, $messages);

            DB::beginTransaction();

            // Cari dokumen dengan relasi standar
            $document = Document::with('standarAkreditasi')->findOrFail($id);

            // Log existing standards sebelum update
            $existingStandardIds = $document->standarAkreditasi->pluck('id')->toArray();
            Log::info('Existing standards before update', [
                'document_id' => $id,
                'existing_standards' => $existingStandardIds,
                'new_standards' => $validated['standar_ids']
            ]);

            // Update data dokumen
            $updateData = [
                'name' => $validated['nama_dokumen'],
                'notes' => $validated['deskripsi'],
                'updated_at' => now(),
                'updated_by' => Auth::id()
            ];

            // Handle file upload atau Google Drive
            $hasFile = $request->hasFile('file');
            $hasGdriveUrl = $request->filled('gdrive_url');

            // Log upload method
            Log::info('Upload method detected', [
                'has_file' => $hasFile,
                'has_gdrive_url' => $hasGdriveUrl,
                'upload_type' => $request->input('upload_type')
            ]);

            // Prioritas: File upload > Google Drive link
            if ($hasFile) {
                // Handle file upload jika ada file baru
                $uploadResult = $this->handleSecureFileUpdate($document, $request->file('file'));

                if (!$uploadResult['success']) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => $uploadResult['message'],
                        'errors' => ['file' => [$uploadResult['message']]]
                    ], 422);
                }

                // Merge file update data
                $updateData = array_merge($updateData, $uploadResult['data']);
                $updateData['upload_type'] = 'file';

                Log::info('File upload processed', [
                    'document_id' => $id,
                    'file_name' => $uploadResult['data']['file_name'] ?? null
                ]);

            } elseif ($hasGdriveUrl) {
                // Handle Google Drive link
                $gdriveUrl = $validated['gdrive_url'];

                // Validasi URL Google Drive
                if (!$this->isValidGoogleDriveUrl($gdriveUrl)) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'URL bukan link Google Drive yang valid',
                        'errors' => ['gdrive_url' => ['URL harus dari Google Drive (drive.google.com atau docs.google.com)']]
                    ], 422);
                }

                // Hapus file lama jika ada (saat switch dari file ke Google Drive)
                if ($document->upload_type === 'file' && $document->file_path) {
                    $oldFilePath = storage_path('app/private/' . $document->file_path);
                    if (file_exists($oldFilePath)) {
                        @unlink($oldFilePath);
                        Log::info('Old file deleted when switching to Google Drive', [
                            'document_id' => $id,
                            'old_file_path' => $document->file_path
                        ]);
                    }
                }

                // Update dengan Google Drive link
                $updateData['upload_type'] = 'link';
                $updateData['file_path'] = $gdriveUrl;
                $updateData['file_name'] = $validated['nama_dokumen'];
                $updateData['file_size'] = '0';

                Log::info('Google Drive link processed', [
                    'document_id' => $id,
                    'gdrive_url' => $gdriveUrl
                ]);
            }

            // Update dokumen
            $document->update($updateData);

            // Update standar relationships
            try {
                // Sync standar dengan pivot table
                $syncResult = $document->standarAkreditasi()->sync($validated['standar_ids']);

                Log::info('Standards sync completed', [
                    'document_id' => $id,
                    'attached' => $syncResult['attached'] ?? [],
                    'detached' => $syncResult['detached'] ?? [],
                    'updated' => $syncResult['updated'] ?? []
                ]);

            } catch (\Exception $e) {
                Log::error('Failed to sync standards', [
                    'document_id' => $id,
                    'error' => $e->getMessage(),
                    'standar_ids' => $validated['standar_ids']
                ]);

                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memperbarui standar dokumen: ' . $e->getMessage(),
                    'errors' => ['standar_ids' => ['Gagal memperbarui standar dokumen']]
                ], 422);
            }

            // Reload document dengan standar terbaru untuk response
            $document->load('standarAkreditasi');

            DB::commit();

            Log::info('=== UPDATE DOCUMENT SUCCESS ===', [
                'document_id' => $id,
                'nama_dokumen' => $validated['nama_dokumen'],
                'upload_type' => $updateData['upload_type'] ?? $document->upload_type,
                'file_updated' => $hasFile || $hasGdriveUrl,
                'gdrive_url' => $hasGdriveUrl ? $validated['gdrive_url'] : null,
                'standards_updated' => $validated['standar_ids'],
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Dokumen berhasil diperbarui',
                'data' => [
                    'document_id' => $document->id,
                    'nama_dokumen' => $document->name,
                    'upload_type' => $document->upload_type,
                    'file_updated' => $hasFile || $hasGdriveUrl,
                    'file_name' => $document->file_name,
                    'file_path' => $document->file_path,
                    'standards' => $document->standarAkreditasi->map(function($std) {
                        return [
                            'id' => $std->id,
                            'name' => $std->nama_standar ?? 'Standar ' . $std->id,
                            'code' => 'Standar ' . $std->id
                        ];
                    }),
                    'updated_at' => $document->updated_at->toISOString()
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();

            Log::warning('Validation failed in update document', [
                'document_id' => $id,
                'validation_errors' => $e->errors(),
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Data yang Anda masukkan tidak valid',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('General error in update document', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'document_id' => $id,
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
            ], 500);
        }
    }

    private function isValidFileName($fileName)
    {
        if (!preg_match('/^[a-zA-Z0-9._\-\s()]+$/', $fileName)) {
            return false;
        }

        // Check minimum length
        if (strlen($fileName) < 3) {
            return false;
        }

        // Check for valid extension - TAMBAHKAN XLS DAN XLSX
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];

        if (!in_array($extension, $allowedExtensions)) {
            return false;
        }

        // Special validation untuk Excel files
        if (in_array($extension, ['xls', 'xlsx'])) {
            // Check filename pattern untuk Excel (tidak boleh mengandung karakter khusus Excel)
            $excelForbiddenChars = ['[', ']', '*', '?', ':', '\\', '/'];
            foreach ($excelForbiddenChars as $char) {
                if (strpos($fileName, $char) !== false) {
                    Log::warning('Invalid Excel filename character detected', [
                        'filename' => $fileName,
                        'forbidden_char' => $char
                    ]);
                    return false;
                }
            }

            // Check Excel filename length (Excel has limits)
            if (strlen($fileName) > 218) { // Excel filename limit
                return false;
            }
        }

        // Check for dangerous patterns
        $dangerousPatterns = ['..', '<', '>', '"', '|'];
        foreach ($dangerousPatterns as $pattern) {
            if (strpos($fileName, $pattern) !== false) {
                return false;
            }
        }

        return true;
    }

    private function validateFileIntegrity($file)
    {
        try {
            // Check if file is readable
            if (!$file->isValid()) {
                return false;
            }

            // Check file size (not empty, not too big)
            $size = $file->getSize();
            if ($size <= 0 || $size > (10 * 1024 * 1024)) { // 10MB limit
                return false;
            }

            // Check MIME type
            $mimeType = $file->getMimeType();
            $allowedMimeTypes = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'image/jpeg',
                'image/png'
            ];

            if (!in_array($mimeType, $allowedMimeTypes)) {
                return false;
            }

            return true;

        } catch (\Exception $e) {
            Log::error('File integrity validation error', [
                'error' => $e->getMessage(),
                'file_name' => $file->getClientOriginalName()
            ]);
            return false;
        }
    }

    private function handleSecureFileUpdate($document, $uploadedFile)
    {
        try {
            $originalName = $uploadedFile->getClientOriginalName();
            $fileSize = $uploadedFile->getSize();

            // Create backup of old file if exists
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                $backupPath = 'backups/' . $document->id . '_' . time() . '_' . basename($document->file_path);
                Storage::disk('public')->copy($document->file_path, $backupPath);

                Log::info('File backup created', [
                    'document_id' => $document->id,
                    'backup_path' => $backupPath
                ]);
            }

            // Generate secure filename
            $timestamp = now()->format('YmdHis');
            $randomString = Str::random(8);
            $extension = pathinfo($originalName, PATHINFO_EXTENSION);
            $secureFilename = "doc_{$document->id}_{$timestamp}_{$randomString}.{$extension}";

            // Upload new file
            $filePath = $uploadedFile->storeAs('documents', $secureFilename, 'public');

            // Verify upload success
            if (!Storage::disk('public')->exists($filePath)) {
                throw new \Exception('File upload failed - file not found after storage');
            }

            // Delete old file after successful upload
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }

            Log::info('Secure file update completed', [
                'document_id' => $document->id,
                'original_name' => $originalName,
                'secure_filename' => $secureFilename,
                'file_size' => $fileSize
            ]);

            return [
                'success' => true,
                'data' => [
                    'file_name' => $originalName,
                    'file_path' => $filePath,
                    'file_size' => $fileSize,
                    'file_type' => $uploadedFile->getMimeType(),
                    'uploaded_at' => now(),
                    'content_extraction_status' => 'pending'
                ]
            ];

        } catch (\Exception $e) {
            Log::error('Secure file update error', [
                'error' => $e->getMessage(),
                'document_id' => $document->id,
                'file_name' => $uploadedFile->getClientOriginalName()
            ]);

            return [
                'success' => false,
                'message' => 'Gagal mengupload file: ' . $e->getMessage()
            ];
        }
    }

    public function getFileRequirements($id)
    {
        try {
            $document = Document::with(['documentTemplate'])->findOrFail($id);

            $requirements = [
                'document_id' => $document->id,
                'current_file_name' => $document->file_name,
                'has_existing_file' => !empty($document->file_name),
                'required_file_name' => $document->file_name,
                'allowed_extensions' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'],
                'max_size_mb' => 10,
                'validation_rules' => [
                    'exact_name_match' => !empty($document->file_name),
                    'character_validation' => true,
                    'file_integrity_check' => true,
                    'size_limit_check' => true,
                    'mime_type_check' => true
                ],
                'error_messages' => [
                    'name_mismatch' => $document->file_name ?
                        "Nama file harus sama persis dengan: {$document->file_name}" :
                        "Nama file harus sesuai dengan template",
                    'invalid_characters' => "Nama file hanya boleh mengandung huruf, angka, titik, underscore, dan dash",
                    'file_too_large' => "Ukuran file maksimal 10MB",
                    'invalid_format' => "Format file harus PDF, DOC, DOCX, JPG, atau PNG"
                ]
            ];

            return response()->json([
                'success' => true,
                'requirements' => $requirements
            ]);

        } catch (\Exception $e) {
            Log::error('Get file requirements error', [
                'error' => $e->getMessage(),
                'document_id' => $id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil requirements file'
            ], 500);
        }
    }

    public function previewFileValidation(Request $request, $id)
    {
        try {
            $request->validate([
                'file_name' => 'required|string|max:255'
            ]);

            $document = Document::findOrFail($id);
            $fileName = $request->input('file_name');

            $validationResults = [
                'is_valid' => true,
                'errors' => [],
                'warnings' => []
            ];

            // Check exact name match
            if (!empty($document->file_name) && $fileName !== $document->file_name) {
                $validationResults['is_valid'] = false;
                $validationResults['errors'][] = "Nama file harus sama persis dengan: {$document->file_name}";
            }

            // Check character validation
            if (!$this->isValidFileName($fileName)) {
                $validationResults['is_valid'] = false;
                $validationResults['errors'][] = "Nama file mengandung karakter yang tidak diizinkan";
            }

            // Check extension
            $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
            if (!in_array($extension, $allowedExtensions)) {
                $validationResults['is_valid'] = false;
                $validationResults['errors'][] = "Ekstensi file harus salah satu dari: " . implode(', ', $allowedExtensions);
            }

            return response()->json([
                'success' => true,
                'validation' => $validationResults,
                'requirements' => [
                    'expected_filename' => $document->file_name,
                    'current_filename' => $fileName,
                    'exact_match_required' => !empty($document->file_name)
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Preview file validation error', [
                'error' => $e->getMessage(),
                'document_id' => $id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal melakukan validasi preview'
            ], 500);
        }
    }

    public function searchInDocument(Request $request, $documentId)
    {
        try {
            $query = $request->get('search', '');
            $includeAdditional = filter_var($request->get('include_additional', true), FILTER_VALIDATE_BOOLEAN);

            Log::info('=== ENHANCED DOCUMENT SEARCH WITH CONTENT ===', [
                'document_id' => $documentId,
                'query' => $query,
                'include_additional' => $includeAdditional,
                'user_id' => Auth::id()
            ]);

            // Validasi query minimal
            if (strlen(trim($query)) < 2) {
                return response()->json([
                    'success' => false,
                    'message' => 'Query pencarian minimal 2 karakter',
                    'data' => [
                        'results' => [],
                        'statistics' => [
                            'total_results' => 0,
                            'total_matches' => 0,
                            'main_document_matches' => 0,
                            'additional_document_matches' => 0
                        ]
                    ]
                ], 422);
            }

            // Get main document dengan additional documents
            $mainDocument = Document::with([
                'uploader:id,name',
                'documentTemplate',
                'additionalDocuments' => function($query) {
                    $query->with('uploader:id,name')->orderBy('created_at', 'desc');
                }
            ])->findOrFail($documentId);

            $searchResults = [];
            $searchTerms = array_filter(array_map('trim', explode(' ', strtolower($query))));

            Log::info('Search terms processed', [
                'original_query' => $query,
                'search_terms' => $searchTerms,
                'terms_count' => count($searchTerms)
            ]);

            // ===== SEARCH DALAM MAIN DOCUMENT =====
            $mainMatches = $this->searchMainDocumentEnhanced($mainDocument, $searchTerms);
            if (!empty($mainMatches)) {
                $searchResults[] = [
                    'type' => 'main_document',
                    'document_id' => $mainDocument->id,
                    'title' => 'Dokumen Utama',
                    'subtitle' => $mainDocument->display_name ?? $mainDocument->name,
                    'file_name' => $mainDocument->file_name,
                    'matches' => $mainMatches,
                    'match_count' => count($mainMatches),
                    'preview_url' => route('shared.document.preview', $mainDocument->id),
                    'download_url' => route('shared.document.download', $mainDocument->id),
                    'uploaded_by' => $mainDocument->uploader ? $mainDocument->uploader->name : null,
                    'uploaded_at' => $mainDocument->uploaded_at ? $mainDocument->uploaded_at->format('d M Y') : null,
                    'content_extraction_status' => $mainDocument->content_extraction_status ?? 'unknown',
                    'has_searchable_content' => !empty($mainDocument->searchable_content)
                ];
            }

            // ===== SEARCH DALAM ADDITIONAL DOCUMENTS DENGAN CONTENT =====
            if ($includeAdditional && $mainDocument->additionalDocuments->count() > 0) {
                $additionalResults = $this->searchAdditionalDocumentsWithContent(
                    $mainDocument->additionalDocuments,
                    $searchTerms,
                    $documentId
                );
                $searchResults = array_merge($searchResults, $additionalResults);
            }

            // ===== AUTO-EXTRACT CONTENT JIKA DIPERLUKAN =====
            $this->autoExtractContentIfNeeded($mainDocument, $includeAdditional);

            // ===== COMPILE STATISTICS =====
            $totalMatches = array_sum(array_column($searchResults, 'match_count'));
            $mainDocumentHasMatch = !empty($mainMatches);
            $additionalMatches = count($searchResults) - ($mainDocumentHasMatch ? 1 : 0);

            // Get extraction info untuk troubleshooting
            $extractionInfo = $this->getExtractionInfo($mainDocument, $includeAdditional);

            Log::info('Enhanced document search completed', [
                'document_id' => $documentId,
                'query' => $query,
                'total_results' => count($searchResults),
                'total_matches' => $totalMatches,
                'extraction_info' => $extractionInfo
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'query' => $query,
                    'search_terms' => $searchTerms,
                    'main_document' => [
                        'id' => $mainDocument->id,
                        'name' => $mainDocument->display_name ?? $mainDocument->name,
                        'file_name' => $mainDocument->file_name,
                        'content_extraction_status' => $mainDocument->content_extraction_status ?? 'unknown',
                        'has_content' => !empty($mainDocument->searchable_content),
                        'additional_documents_count' => $mainDocument->additionalDocuments->count()
                    ],
                    'results' => $searchResults,
                    'statistics' => [
                        'total_results' => count($searchResults),
                        'total_matches' => $totalMatches,
                        'main_document_matches' => $mainDocumentHasMatch ? count($mainMatches) : 0,
                        'additional_document_matches' => $additionalMatches,
                        'search_in_additional' => $includeAdditional,
                        'content_search_enabled' => true,
                        'extraction_info' => $extractionInfo
                    ],
                    'search_explanation' => $this->generateSearchExplanation($query, $includeAdditional, true)
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen tidak ditemukan'
            ], 404);

        } catch (\Exception $e) {
            Log::error('Enhanced document search error', [
                'error' => $e->getMessage(),
                'document_id' => $documentId,
                'query' => $query,
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat melakukan pencarian: ' . $e->getMessage()
            ], 500);
        }
    }

    protected function searchMainDocumentEnhanced($document, $searchTerms)
    {
        $matches = [];

        // Search in document name (HIGHEST PRIORITY)
        if ($this->textContainsAnyTerm($document->name ?? '', $searchTerms)) {
            $matches[] = [
                'field' => 'name',
                'field_label' => 'Nama Dokumen',
                'content' => $document->name,
                'snippet' => $this->highlightSearchTerms($document->name, $searchTerms),
                'match_strength' => 'high'
            ];
        }

        // Search in file name (HIGH PRIORITY)
        if ($this->textContainsAnyTerm($document->file_name ?? '', $searchTerms)) {
            $matches[] = [
                'field' => 'file_name',
                'field_label' => 'Nama File',
                'content' => $document->file_name,
                'snippet' => $this->highlightSearchTerms($document->file_name, $searchTerms),
                'match_strength' => 'high'
            ];
        }

        // ===== SEARCH DALAM EXTRACTED CONTENT (MEDIUM-HIGH PRIORITY) =====
        if (!empty($document->searchable_content)) {
            $contentMatches = $this->searchInTextContentEnhanced(
                $document->searchable_content,
                $searchTerms,
                'Konten Dokumen Utama'
            );
            $matches = array_merge($matches, $contentMatches);
        }

        // Search in notes (MEDIUM PRIORITY)
        if ($this->textContainsAnyTerm($document->notes ?? '', $searchTerms)) {
            $matches[] = [
                'field' => 'notes',
                'field_label' => 'Catatan',
                'content' => $document->notes,
                'snippet' => $this->createContextualSnippet($document->notes, $searchTerms),
                'match_strength' => 'medium'
            ];
        }

        return $matches;
    }

    protected function searchAdditionalDocumentsWithContent($additionalDocs, $searchTerms, $mainDocumentId)
    {
        $results = [];

        foreach ($additionalDocs as $additional) {
            $matches = [];
            $hasMatch = false;

            // Search in file name (HIGH PRIORITY)
            if ($this->textContainsAnyTerm($additional->nama_file ?? '', $searchTerms)) {
                $matches[] = [
                    'field' => 'nama_file',
                    'field_label' => 'Nama File',
                    'content' => $additional->nama_file,
                    'snippet' => $this->highlightSearchTerms($additional->nama_file, $searchTerms),
                    'match_strength' => 'high'
                ];
                $hasMatch = true;
            }

            // Search in description (MEDIUM PRIORITY)
            if ($this->textContainsAnyTerm($additional->deskripsi ?? '', $searchTerms)) {
                $matches[] = [
                    'field' => 'deskripsi',
                    'field_label' => 'Deskripsi',
                    'content' => $additional->deskripsi,
                    'snippet' => $this->createContextualSnippet($additional->deskripsi, $searchTerms),
                    'match_strength' => 'medium'
                ];
                $hasMatch = true;
            }

            // ===== SEARCH DALAM EXTRACTED CONTENT FILE (MEDIUM-HIGH PRIORITY) =====
            if (!empty($additional->searchable_content)) {
                $contentMatches = $this->searchInTextContentEnhanced(
                    $additional->searchable_content,
                    $searchTerms,
                    'Konten File Tambahan'
                );

                if (!empty($contentMatches)) {
                    $matches = array_merge($matches, $contentMatches);
                    $hasMatch = true;
                }
            }

            // Search in keywords (MEDIUM PRIORITY)
            if ($this->textContainsAnyTerm($additional->search_keywords ?? '', $searchTerms)) {
                $matches[] = [
                    'field' => 'keywords',
                    'field_label' => 'Kata Kunci',
                    'content' => $additional->search_keywords,
                    'snippet' => $this->highlightSearchTerms($additional->search_keywords, $searchTerms),
                    'match_strength' => 'medium'
                ];
                $hasMatch = true;
            }

            // Auto extract content jika belum ada dan file bisa diekstrak
            if ($additional->needsContentExtraction() && $additional->hasExtractableContent()) {
                try {
                    Log::info('Auto-extracting content for search', [
                        'additional_doc_id' => $additional->id,
                        'file_name' => $additional->nama_file
                    ]);

                    $extractionSuccess = $additional->extractFileContent();

                    if ($extractionSuccess) {
                        // Re-search dalam content yang baru diekstrak
                        $freshContent = $additional->fresh()->searchable_content;
                        if (!empty($freshContent)) {
                            $newContentMatches = $this->searchInTextContentEnhanced(
                                $freshContent,
                                $searchTerms,
                                'Konten File (Baru Diekstrak)'
                            );

                            if (!empty($newContentMatches)) {
                                $matches = array_merge($matches, $newContentMatches);
                                $hasMatch = true;
                            }
                        }
                    }

                } catch (\Exception $e) {
                    Log::warning('Auto-extraction failed during search', [
                        'additional_doc_id' => $additional->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            // Add to results jika ada match
            if ($hasMatch && !empty($matches)) {
                // Update search statistics
                $additional->incrementSearchCount();

                $results[] = [
                    'type' => 'additional_document',
                    'document_id' => $additional->id,
                    'title' => 'Dokumen Tambahan',
                    'subtitle' => $additional->nama_file,
                    'file_size' => $additional->ukuran_file,
                    'mime_type' => $additional->mime_type,
                    'uploaded_by' => $additional->uploader ? $additional->uploader->name : 'Unknown',
                    'uploaded_at' => $additional->created_at ? $additional->created_at->format('d M Y') : '-',
                    'matches' => $matches,
                    'match_count' => count($matches),
                    'preview_url' => route('shared.document.preview.additional', [
                        'documentId' => $mainDocumentId,
                        'id' => $additional->id
                    ]),
                    'download_url' => route('shared.document.download.additional', [
                        'documentId' => $mainDocumentId,
                        'id' => $additional->id
                    ]),
                    'content_extraction_status' => $additional->content_extraction_status ?? 'pending',
                    'has_searchable_content' => !empty($additional->searchable_content),
                    'content_length' => strlen($additional->searchable_content ?? ''),
                    'search_count' => $additional->search_count ?? 0
                ];
            }
        }

        return $results;
    }

    protected function searchInTextContentEnhanced($content, $searchTerms, $fieldLabel = 'Konten', $maxSnippets = 2)
    {
        $matches = [];
        $contentLength = strlen($content);

        if ($contentLength === 0) {
            return $matches;
        }

        $foundPositions = [];

        // Find positions of all search terms
        foreach ($searchTerms as $term) {
            $pos = 0;
            while (($pos = stripos($content, $term, $pos)) !== false) {
                $foundPositions[] = [
                    'term' => $term,
                    'position' => $pos,
                    'length' => strlen($term)
                ];
                $pos += strlen($term);
            }
        }

        if (empty($foundPositions)) {
            return $matches;
        }

        // Sort by position
        usort($foundPositions, function($a, $b) {
            return $a['position'] - $b['position'];
        });

        // Generate context snippets
        $snippetsCreated = 0;
        $lastSnippetEnd = -1;

        foreach ($foundPositions as $found) {
            if ($snippetsCreated >= $maxSnippets) {
                break;
            }

            $snippetStart = max(0, $found['position'] - 100);

            // Avoid overlapping snippets
            if ($snippetStart <= $lastSnippetEnd + 20) {
                continue;
            }

            $snippetLength = 250;
            $snippet = substr($content, $snippetStart, $snippetLength);

            // Clean snippet boundaries
            if ($snippetStart > 0) {
                $snippet = '...' . $snippet;
            }
            if (($snippetStart + $snippetLength) < $contentLength) {
                $snippet = $snippet . '...';
            }

            $matches[] = [
                'field' => 'content',
                'field_label' => $fieldLabel,
                'content' => $snippet,
                'snippet' => $this->highlightSearchTerms($snippet, $searchTerms),
                'match_strength' => 'medium',
                'position_info' => [
                    'start_char' => $snippetStart,
                    'term_position' => $found['position'],
                    'relative_position' => round(($found['position'] / $contentLength) * 100, 1) . '%'
                ]
            ];

            $lastSnippetEnd = $snippetStart + $snippetLength;
            $snippetsCreated++;
        }

        return $matches;
    }

    protected function autoExtractContentIfNeeded($mainDocument, $includeAdditional = true)
    {
        // Extract main document jika diperlukan
        if (method_exists($mainDocument, 'needsContentExtraction') &&
            $mainDocument->needsContentExtraction()) {
            try {
                $mainDocument->extractFileContent();
                Log::info('Auto-extracted main document content', [
                    'document_id' => $mainDocument->id
                ]);
            } catch (\Exception $e) {
                Log::warning('Auto-extraction failed for main document', [
                    'document_id' => $mainDocument->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Extract additional documents jika diperlukan
        if ($includeAdditional && $mainDocument->additionalDocuments) {
            $extractionNeeded = $mainDocument->additionalDocuments->filter(function($additional) {
                return $additional->needsContentExtraction() && $additional->hasExtractableContent();
            });

            Log::info('Additional documents needing extraction', [
                'count' => $extractionNeeded->count(),
                'document_ids' => $extractionNeeded->pluck('id')->toArray()
            ]);

            foreach ($extractionNeeded as $additional) {
                try {
                    $additional->extractFileContent();
                    Log::info('Auto-extracted additional document content', [
                        'document_id' => $additional->id,
                        'file_name' => $additional->nama_file
                    ]);
                } catch (\Exception $e) {
                    Log::warning('Auto-extraction failed for additional document', [
                        'document_id' => $additional->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }
    }

    protected function getExtractionInfo($mainDocument, $includeAdditional)
    {
        $info = [
            'main_document' => [
                'has_content' => !empty($mainDocument->searchable_content),
                'content_length' => strlen($mainDocument->searchable_content ?? ''),
                'extraction_status' => $mainDocument->content_extraction_status ?? 'unknown'
            ]
        ];

        if ($includeAdditional && $mainDocument->additionalDocuments) {
            $additionalStats = [
                'total' => $mainDocument->additionalDocuments->count(),
                'with_content' => 0,
                'extraction_completed' => 0,
                'extraction_pending' => 0,
                'extraction_failed' => 0
            ];

            foreach ($mainDocument->additionalDocuments as $additional) {
                if (!empty($additional->searchable_content)) {
                    $additionalStats['with_content']++;
                }

                $status = $additional->content_extraction_status ?? 'pending';
                switch ($status) {
                    case 'completed':
                        $additionalStats['extraction_completed']++;
                        break;
                    case 'pending':
                        $additionalStats['extraction_pending']++;
                        break;
                    case 'failed':
                        $additionalStats['extraction_failed']++;
                        break;
                }
            }

            $info['additional_documents'] = $additionalStats;
        }

        return $info;
    }

    protected function textContainsAnyTerm($text, $searchTerms)
    {
        if (empty($text) || empty($searchTerms)) {
            return false;
        }

        $text = strtolower($text);
        foreach ($searchTerms as $term) {
            if (stripos($text, strtolower($term)) !== false) {
                return true;
            }
        }
        return false;
    }

    protected function highlightSearchTerms($text, $searchTerms)
    {
        if (empty($text) || empty($searchTerms)) {
            return $text;
        }

        foreach ($searchTerms as $term) {
            $text = preg_replace(
                '/(' . preg_quote($term, '/') . ')/i',
                '<mark class="search-highlight">$1</mark>',
                $text
            );
        }

        return $text;
    }

    protected function createContextualSnippet($text, $searchTerms, $maxLength = 120)
    {
        if (empty($text)) {
            return '';
        }

        // Find first occurrence of any search term
        $firstPos = false;
        foreach ($searchTerms as $term) {
            $pos = stripos($text, $term);
            if ($pos !== false && ($firstPos === false || $pos < $firstPos)) {
                $firstPos = $pos;
            }
        }

        if ($firstPos === false) {
            return substr($text, 0, $maxLength) . (strlen($text) > $maxLength ? '...' : '');
        }

        // Extract context around first match
        $start = max(0, $firstPos - 40);
        $snippet = substr($text, $start, $maxLength);

        if ($start > 0) $snippet = '...' . $snippet;
        if (strlen($text) > ($start + $maxLength)) $snippet .= '...';

        return $this->highlightSearchTerms($snippet, $searchTerms);
    }

    protected function generateSearchExplanation($query, $includeAdditional, $contentSearch = true)
    {
        $searchTerms = array_filter(array_map('trim', explode(' ', $query)));
        $termsCount = count($searchTerms);

        if ($termsCount === 1) {
            $explanation = "Mencari kata '{$query}'";
        } else {
            $explanation = "Mencari {$termsCount} kata: '" . implode("', '", $searchTerms) . "'";
        }

        $searchAreas = ['nama dokumen', 'nama file'];

        if ($contentSearch) {
            $searchAreas[] = 'konten dokumen';
            $searchAreas[] = 'metadata';
        }

        if ($includeAdditional) {
            $searchAreas[] = 'dokumen tambahan';
        }

        $explanation .= " dalam " . implode(', ', array_slice($searchAreas, 0, -1));
        if (count($searchAreas) > 1) {
            $explanation .= " dan " . end($searchAreas);
        }

        return $explanation;
    }


    private function isValidGoogleDriveUrl($url)
    {
        $drivePatterns = [
            '/^https:\/\/drive\.google\.com\/file\/d\//',
            '/^https:\/\/drive\.google\.com\/drive\/folders\//',
            '/^https:\/\/docs\.google\.com\/(document|spreadsheets|presentation|forms)\/d\//',
            '/^https:\/\/drive\.google\.com\/open\?id=/'
        ];

        foreach ($drivePatterns as $pattern) {
            if (preg_match($pattern, $url)) {
                return true;
            }
        }

        return false;
    }
}