<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\StandarAkreditasi;
use App\Models\Document;
use App\Models\DocumentTemplate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        switch ($user->role) {
            case 'admin':
                return redirect()->route('admin.dashboard');

            case 'koordinator_prodi':
                return redirect()->route('kaprodi.dashboard');

            case 'ketua_tim_akreditasi':
                return redirect()->route('ketua.dashboard');

            case 'anggota_tim_akreditasi':
                return redirect()->route('anggota.dashboard');

            default:
                Auth::logout();
                return redirect()->route('login')
                    ->with('error', 'Role tidak valid. Silakan login kembali.');
        }
    }

    public function dokumenDispatcher()
    {
        $user = Auth::user();

        Log::info('dokumenDispatcher called for user role: ' . $user->role);

        return redirect()->route('dokumen.index');
    }

    public function anggotaDashboard()
    {
        $statistikDokumen = $this->getStatistikDokumen();
        $daftarStandar = $this->getDaftarStandar();

        return view('user.dashboard', compact('statistikDokumen', 'daftarStandar'));
    }

    public function ketuaDashboard()
    {
        $statistikDokumen = $this->getStatistikDokumen();
        $daftarStandar = $this->getDaftarStandar();

        return view('user.dashboard', compact('statistikDokumen', 'daftarStandar'));
    }

    public function kaprodiDashboard()
    {
        $statistikDokumen = $this->getStatistikDokumen();
        $daftarStandar = $this->getDaftarStandar();

        return view('user.dashboard', compact('statistikDokumen', 'daftarStandar'));
    }

    private function getStatistikDokumen()
    {
        try {
            // Hitung dokumen yang sudah diupload
            $documentsWithTemplate = Document::whereNotNull('document_template_id')->count();
            $documentsWithoutTemplate = Document::whereNull('document_template_id')->count();
            $additionalDocuments = Schema::hasTable('additional_documents')
                ? DB::table('additional_documents')->count()
                : 0;

            $sudahDiupload = $documentsWithTemplate + $documentsWithoutTemplate + $additionalDocuments;

            // Hitung dokumen yang belum lengkap
            $totalDokumenWajib = DocumentTemplate::count();
            $uploadedWajib = Document::whereNotNull('document_template_id')
                                    ->distinct('document_template_id')
                                    ->count();

            $belumLengkap = max(0, $totalDokumenWajib - $uploadedWajib);

            // Hitung tingkat kelengkapan dengan penalty progresif
            $missing = $totalDokumenWajib - $uploadedWajib;

            // Terapkan penalty progresif untuk dokumen wajib yang kurang
            if ($missing == 0) {
                $tingkatKelengkapan = 100;
            } elseif ($missing == 1) {
                $tingkatKelengkapan = 95; // 1 dokumen kurang = penalty 5%
            } elseif ($missing <= 3) {
                $tingkatKelengkapan = 90; // 2-3 dokumen kurang = penalty 10%
            } elseif ($missing <= 5) {
                $tingkatKelengkapan = 85; // 4-5 dokumen kurang = penalty 15%
            } elseif ($missing <= 10) {
                $tingkatKelengkapan = 75; // 6-10 dokumen kurang = penalty 25%
            } else {
                // Lebih dari 10 dokumen, gunakan perhitungan linear biasa
                $rawPercentage = $totalDokumenWajib > 0
                    ? ($uploadedWajib / $totalDokumenWajib) * 100
                    : 0;
                $tingkatKelengkapan = round($rawPercentage, 0);
            }

            // Dokumen kosong
            $uploadedTemplateIds = Document::whereNotNull('document_template_id')
                                        ->distinct('document_template_id')
                                        ->pluck('document_template_id');

            $dokumenKosong = DocumentTemplate::with(['standarAkreditasi'])
                                            ->whereNotIn('id', $uploadedTemplateIds)
                                            ->limit(10)
                                            ->get()
                                            ->map(function($template) {
                                                $standarNama = 'Standar Tidak Diketahui';
                                                if ($template->standarAkreditasi && $template->standarAkreditasi->count() > 0) {
                                                    $standarNama = $template->standarAkreditasi->first()->name ?? 'Standar Tidak Diketahui';
                                                }
                                                $template->standar_nama = $standarNama;
                                                return $template;
                                            });

            return [
                'uploaded' => $sudahDiupload,
                'missing' => $belumLengkap,
                'persentase' => $tingkatKelengkapan,
                'dokumen_kosong' => $dokumenKosong
            ];

        } catch (\Exception $e) {
            Log::error('Error getting document statistics: ' . $e->getMessage());

            return [
                'uploaded' => 0,
                'missing' => 0,
                'persentase' => 0,
                'dokumen_kosong' => collect()
            ];
        }
    }

    private function getDaftarStandar()
    {
        try {
            Log::info('=== STEP 1 - START getDaftarStandar ===');

            $standardsFromDB = StandarAkreditasi::with(['documentTemplates'])
                                              ->orderBy('kategori')
                                              ->get();

            Log::info('STEP 1 - Standards from DB count: ' . $standardsFromDB->count());

            $daftarStandar = [];
            $colors = ['blue', 'green', 'purple', 'orange', 'red', 'teal', 'indigo', 'pink', 'yellow'];

            if ($standardsFromDB->isNotEmpty()) {
                foreach ($standardsFromDB as $standar) {
                    $kategori = $standar->kategori;

                    $totalTemplates = $standar->documentTemplates->count();
                    $uploadedTemplates = $this->countUploadedTemplates($standar);
                    $additionalDocuments = $this->countAdditionalDocuments($standar);

                    $progress = 0;
                    if ($totalTemplates == 0) {
                        $progress = $additionalDocuments > 0 ? 100 : 0;
                    } elseif ($uploadedTemplates < $totalTemplates) {
                        $progress = round(($uploadedTemplates / $totalTemplates) * 100);
                    } else {
                        $progress = 100;
                    }

                    $status = $this->getStatusFromProgress($progress);

                    $daftarStandar[$kategori] = [
                        'id' => $standar->id,
                        'nama' => "Standar {$kategori}",
                        'subtitle' => $standar->description ?? $standar->name,
                        'color' => $colors[($kategori - 1) % count($colors)],
                        'progress' => $progress,
                        'status' => $status,
                        'has_templates' => true,
                        'total_templates' => $totalTemplates,
                        'uploaded_templates' => $uploadedTemplates,
                        'additional_documents' => $additionalDocuments
                    ];

                    Log::info("STEP 1 - Standar {$kategori}: Progress={$progress}%, Templates={$uploadedTemplates}/{$totalTemplates}, Additional={$additionalDocuments}");
                }

                Log::info('✅ STEP 1 - getDaftarStandar completed successfully');
                return $daftarStandar;

            } else {
                Log::warning('⚠️ STEP 1 - No standards found in database, creating default data');
                return $this->createDefaultStandards();
            }

        } catch (\Exception $e) {
            Log::error('❌ STEP 1 - Error in getDaftarStandar: ' . $e->getMessage());
            Log::error('STEP 1 - Stack trace: ' . $e->getTraceAsString());

            return $this->createDefaultStandards();
        }
    }

    private function countAdditionalDocuments($standar)
    {
        $count = $standar->documents()
                        ->whereNull('document_template_id')
                        ->count();

        Log::debug("STEP 1 - Additional documents for standar {$standar->id}: {$count}");

        return $count;
    }

    private function createDefaultStandards()
    {
        Log::info('=== STEP 1 - Creating default standards ===');

        $defaultData = [
            1 => ['nama' => 'Visi, Misi, Tujuan dan Strategi', 'description' => 'visi, misi, tujuan dan strategi institusi'],
            2 => ['nama' => 'Tata Pamong, Tata Kelola dan Kerjasama', 'description' => 'tata pamong, tata kelola dan kerjasama'],
            3 => ['nama' => 'Mahasiswa', 'description' => 'mahasiswa'],
            4 => ['nama' => 'Sumber Daya Manusia', 'description' => 'sumber daya manusia'],
            5 => ['nama' => 'Keuangan, Sarana, dan Prasarana', 'description' => 'keuangan, sarana, dan prasarana'],
            6 => ['nama' => 'Pendidikan', 'description' => 'pendidikan'],
            7 => ['nama' => 'Penelitian', 'description' => 'penelitian'],
            8 => ['nama' => 'Pengabdian kepada Masyarakat', 'description' => 'pengabdian kepada masyarakat'],
            9 => ['nama' => 'Luaran dan Capaian Tridharma', 'description' => 'luaran dan capaian tridharma'],
        ];

        $colors = ['blue', 'green', 'purple', 'orange', 'red', 'teal', 'indigo', 'pink', 'yellow'];
        $daftarStandar = [];

        foreach ($defaultData as $kategori => $data) {
            try {
                $existingStandar = StandarAkreditasi::where('kategori', $kategori)->first();

                if (!$existingStandar) {
                    $existingStandar = StandarAkreditasi::create([
                        'name' => $data['nama'],
                        'description' => $data['description'],
                        'kategori' => $kategori,
                        'tahun' => date('Y'),
                        'is_active' => true,
                    ]);

                    Log::info("STEP 1 - Created new standard - Database ID: {$existingStandar->id}, Kategori: {$kategori}");
                } else {
                    Log::info("STEP 1 - Found existing standard - Database ID: {$existingStandar->id}, Kategori: {$kategori}");
                }

                $daftarStandar[$kategori] = [
                    'id' => $existingStandar->id,
                    'nama' => "Standar {$kategori}",
                    'subtitle' => $data['description'],
                    'color' => $colors[($kategori - 1) % count($colors)],
                    'progress' => 0,
                    'status' => 'belum_mulai',
                    'has_templates' => false,
                    'total_templates' => 0,
                    'uploaded_templates' => 0,
                    'additional_documents' => 0 // ✅ TAMBAHAN BARU
                ];

            } catch (\Exception $e) {
                Log::error("STEP 1 - Error creating/finding standard {$kategori}: " . $e->getMessage());
                continue;
            }
        }

        Log::info('✅ STEP 1 - Default standards creation completed');
        return $daftarStandar;
    }

    private function countUploadedTemplates($standar)
    {
        $templateIds = $standar->documentTemplates->pluck('id');
        return Document::whereIn('document_template_id', $templateIds)
                      ->distinct('document_template_id')
                      ->count();
    }

    private function getStatusFromProgress($progress)
    {
        if ($progress == 100) {
            return 'selesai';
        } elseif ($progress >= 75) {
            return 'hampir_selesai';
        } elseif ($progress >= 50) {
            return 'sedang_berlangsung';
        } elseif ($progress > 0) {
            return 'baru_dimulai';
        } else {
            return 'belum_mulai';
        }
    }

    public function detailStandar($id)
    {
        try {
            $standar = StandarAkreditasi::with(['documents' => function($query) {
                $query->orderBy('uploaded_at', 'desc');
            }, 'documentTemplates' => function($query) {
                $query->orderBy('name');
            }])->findOrFail($id);

            $hasTemplates = $standar->documentTemplates()->count() > 0;

            $documentChecklist = [];
            if ($hasTemplates) {
                $progress = $standar->progress;

                $documentChecklist = $standar->documentTemplates->map(function($template) {
                    return [
                        'id' => $template->id,
                        'nama_dokumen' => $template->name,
                        'deskripsi' => $template->description,
                        'is_required' => true,
                        'is_uploaded' => $template->is_uploaded,
                        'uploaded_at' => $template->documents()->latest()->first()?->uploaded_at,
                        'uploader_name' => $template->documents()->latest()->first()?->uploader?->name,
                        'file_url' => $template->documents()->latest()->first()?->file_url,
                        'status' => [
                            'status' => $template->is_uploaded ? 'checked' : 'unchecked',
                            'icon' => $template->is_uploaded ? 'fas fa-check-circle text-success' : 'far fa-circle text-muted',
                            'text' => $template->is_uploaded ? 'Sudah Upload' : 'Belum Upload',
                            'show_upload' => !$template->is_uploaded
                        ],
                        'upload_info' => [
                            'required_name' => pathinfo($template->file_name, PATHINFO_FILENAME),
                            'allowed_extensions' => [$template->file_extension],
                            'full_name' => $template->file_name
                        ]
                    ];
                })->toArray();
            }

            $documents = $standar->documents;

            return view('user.standar-detail', compact('standar', 'documents', 'documentChecklist', 'hasTemplates'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Standar tidak ditemukan.');
        }
    }

    public function daftarStandar()
    {
        $standars = StandarAkreditasi::with(['documents', 'documentTemplates'])->get();
        return view('user.standar-list', compact('standars'));
    }

    public function dokumen()
    {
        $documents = Document::with('standarAkreditasi')
                           ->orderBy('uploaded_at', 'desc')
                           ->paginate(20);
        return view('user.dokumen', compact('documents'));
    }



    public function createDocumentForStandar($standar_id)
    {
        try {
            $standar = StandarAkreditasi::findOrFail($standar_id);
            return view('documents.create', compact('standar'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Standar tidak ditemukan.');
        }
    }

    public function createDocument()
    {
        $standars = StandarAkreditasi::orderBy('kategori')->get();
        return view('documents.create', compact('standars'));
    }

    public function storeDocument(Request $request)
    {
        $validated = $request->validate([
            'nama_dokumen' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'tahun_dokumen' => 'nullable|integer|min:2020|max:' . (date('Y') + 1),
            'file_dokumen' => 'required|file|mimes:pdf,doc,docx,xls,xlsx|max:10240',
            'standar_id' => 'nullable|exists:standar_akreditasi,id',
            'standar_ids' => 'nullable|array',
            'standar_ids.*' => 'exists:standar_akreditasi,id'
        ]);

        try {
            $uploadedFile = $request->file('file_dokumen');
            $originalName = $uploadedFile->getClientOriginalName();
            $fileSize = $uploadedFile->getSize();
            $fileExtension = $uploadedFile->getClientOriginalExtension();

            $fileName = time() . '_' . str_replace(' ', '_', $originalName);
            $filePath = $uploadedFile->storeAs('documents', $fileName, 'public');

            $documentData = [
                'nama_dokumen' => $validated['nama_dokumen'],
                'deskripsi' => $validated['deskripsi'],
                'file_path' => $filePath,
                'original_filename' => $originalName,
                'file_size' => $fileSize,
                'file_extension' => $fileExtension,
                'uploaded_at' => now(),
                'uploaded_by_user_id' => Auth::id(),
                'uploaded_by' => Auth::user()->name ?? 'User',
                'user_id' => Auth::id(),
                'tahun_dokumen' => $validated['tahun_dokumen'] ?? date('Y')
            ];

            $document = Document::create($documentData);

            if (isset($validated['standar_id'])) {
                $document->standarAkreditasi()->attach($validated['standar_id']);
                $redirectRoute = route('shared.standar.detail', $validated['standar_id']);
            } elseif (isset($validated['standar_ids'])) {
                $document->standarAkreditasi()->attach($validated['standar_ids']);
                $redirectRoute = route('dokumen.all');
            } else {
                $redirectRoute = route('dokumen.all');
            }

            return redirect($redirectRoute)
                   ->with('success', 'Dokumen berhasil ditambahkan!');

        } catch (\Exception $e) {
            return back()
                   ->withInput()
                   ->with('error', 'Gagal menambahkan dokumen. ' . $e->getMessage());
        }
    }

    public function downloadDocument($id)
    {
        $document = Document::find($id);

        if (!$document) {
            return back()->with('error', 'Dokumen tidak ditemukan');
        }

        $filePath = storage_path('app/public/' . $document->file_path);

        if (!file_exists($filePath)) {
            return back()->with('error', 'File tidak ada: ' . $filePath);
        }

        return response()->download($filePath);
    }

    public function documentDetail($code)
    {
        try {
            $document = Document::with(['standarAkreditasi', 'uploader'])
                              ->where('id', $code)
                              ->firstOrFail();

            return view('documents.detail', compact('document'));

        } catch (\Exception $e) {
            return redirect()->route('dokumen.all')
                           ->with('error', 'Dokumen tidak ditemukan.');
        }
    }

    public function searchDocument(Request $request)
    {
        $query = $request->get('q');

        $documents = Document::with('standarAkreditasi')
                           ->where('nama_dokumen', 'like', "%{$query}%")
                           ->orWhere('deskripsi', 'like', "%{$query}%")
                           ->orderBy('uploaded_at', 'desc')
                           ->paginate(20);

        return view('user.dokumen', compact('documents', 'query'));
    }
}