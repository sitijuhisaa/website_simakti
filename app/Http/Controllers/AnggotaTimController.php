<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\StandarAkreditasi;
use App\Models\Document;
use App\Models\DocumentTemplate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AnggotaTimController extends Controller
{
    public function dashboard()
    {
        $statistikDokumen = $this->getStatistikDokumen();
        $daftarStandar = $this->getDaftarStandar();

        return view('user.dashboard', compact('statistikDokumen', 'daftarStandar'));
    }

    public function dokumen(Request $request)
    {
        $firstStandar = StandarAkreditasi::first();

        if ($firstStandar) {
            return redirect()->route('shared.standar.detail', $firstStandar->id)
                           ->with('info', 'Pilih standar untuk melihat daftar dokumen');
        }

        return redirect()->route('anggota.dashboard')
                       ->with('warning', 'Belum ada standar akreditasi yang tersedia');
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
            Log::info('=== STEP 4 - Anggota Tim - START getDaftarStandar ===');

            $standardsFromDB = StandarAkreditasi::with(['documentTemplates'])
                                              ->orderBy('kategori')
                                              ->get();
            $daftarStandar = [];
            $colors = ['blue', 'green', 'purple', 'orange', 'red', 'teal', 'indigo', 'pink', 'yellow'];

            if ($standardsFromDB->isNotEmpty()) {
                foreach ($standardsFromDB as $standar) {
                    $kategori = $standar->kategori;

                    // ✅ PERBAIKAN PERHITUNGAN PROGRESS PER STANDAR
                    $totalTemplates = $standar->documentTemplates->count();
                    $uploadedTemplates = $this->countUploadedTemplates($standar);
                    $additionalDocuments = $this->countAdditionalDocuments($standar);

                    // ✅ APLIKASI FORMULA PROGRESS YANG BENAR
                    $progress = 0;
                    if ($totalTemplates == 0) {
                        $progress = $additionalDocuments > 0 ? 100 : 0;
                    } elseif ($uploadedTemplates < $totalTemplates) {
                        // Template wajib belum lengkap
                        $progress = round(($uploadedTemplates / $totalTemplates) * 100);
                    } else {
                        // Template wajib sudah lengkap - selalu 100%
                        $progress = 100;
                    }

                    $status = $this->getStatusFromProgress($progress);

                    // PENTING: Gunakan database ID
                    $daftarStandar[$standar->id] = [
                        'id' => $standar->id,
                        'nama' => "Standar {$kategori}",
                        'subtitle' => $standar->description ?? $standar->name ?? "Standar {$kategori}",
                        'color' => $colors[($kategori - 1) % count($colors)],
                        'progress' => $progress,
                        'status' => $status,
                        'has_templates' => $totalTemplates > 0,
                        'total_templates' => $totalTemplates,
                        'uploaded_templates' => $uploadedTemplates,
                        'additional_documents' => $additionalDocuments,
                        'kategori' => $kategori
                    ];

                    Log::info("STEP 4 - Anggota Tim - Standar {$kategori}: Progress={$progress}%, Templates={$uploadedTemplates}/{$totalTemplates}, Additional={$additionalDocuments}");
                }

                Log::info('STEP 4 - Anggota Tim - getDaftarStandar completed successfully');
                return $daftarStandar;
            } else {
                Log::warning('STEP 4 - Anggota Tim - No standards found, creating defaults');
                return $this->createDefaultStandards();
            }
        } catch (\Exception $e) {
            Log::error('STEP 4 - Anggota Tim - Error in getDaftarStandar: ' . $e->getMessage());
            return $this->createDefaultStandards();
        }
    }

    private function createDefaultStandards()
    {
        Log::info('=== STEP 4 - Anggota Tim - Creating default standards ===');

        $defaultData = [
            1 => ['nama' => 'Visi, Misi, Tujuan dan Strategi', 'description' => 'Visi, Misi, Tujuan dan Sasaran'],
            2 => ['nama' => 'Tata Pamong, Tata Kelola dan Kerjasama', 'description' => 'Tata Kelola, Tata Pamong dan Kerjasama'],
            3 => ['nama' => 'Mahasiswa', 'description' => 'Mahasiswa'],
            4 => ['nama' => 'Sumber Daya Manusia', 'description' => 'Sumber Daya Manusia'],
            5 => ['nama' => 'Keuangan, Sarana, dan Prasarana', 'description' => 'Keuangan, Sarana, dan Prasarana'],
            6 => ['nama' => 'Pendidikan', 'description' => 'Pendidikan'],
            7 => ['nama' => 'Penelitian', 'description' => 'Penelitian'],
            8 => ['nama' => 'Pengabdian kepada Masyarakat', 'description' => 'Pengabdian Kepada Masyarakat'],
            9 => ['nama' => 'Luaran dan Capaian Tridharma', 'description' => 'Luaran dan Capaian Tridharma'],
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
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);

                    Log::info("STEP 4 - Anggota Tim - Created new standard - Database ID: {$existingStandar->id}, Kategori: {$kategori}");
                } else {
                    Log::info("STEP 4 - Anggota Tim - Found existing standard - Database ID: {$existingStandar->id}, Kategori: {$kategori}");
                }

                $daftarStandar[$existingStandar->id] = [
                    'id' => $existingStandar->id,
                    'nama' => "Standar {$kategori}",
                    'subtitle' => $data['description'],
                    'color' => $colors[($kategori - 1) % count($colors)],
                    'progress' => 0,
                    'status' => 'belum_mulai',
                    'has_templates' => false,
                    'total_templates' => 0,
                    'uploaded_templates' => 0,
                    'additional_documents' => 0,
                    'kategori' => $kategori
                ];

            } catch (\Exception $e) {
                Log::error("STEP 4 - Anggota Tim - Error creating standard {$kategori}: " . $e->getMessage());
                continue;
            }
        }

        Log::info('✅ STEP 4 - Anggota Tim - Default standards creation completed');
        return $daftarStandar;
    }

    private function countAdditionalDocuments($standar)
    {
        $count = $standar->documents()
                        ->whereNull('document_template_id')
                        ->count();

        Log::debug("STEP 4 - Anggota Tim - Additional documents for standar {$standar->id}: {$count}");

        return $count;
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
            return 'baru_tersedia';
        } else {
            return 'belum_mulai';
        }
    }
}