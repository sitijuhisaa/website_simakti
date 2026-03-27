<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentTemplate;
use App\Models\StandarAkreditasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class MonitorStandarController extends Controller
{
    public function index(Request $request)
    {
        $query = Document::with(['standarAkreditasi', 'user', 'additionalDocuments'])
                        ->whereNotNull('file_path')
                        ->where('file_path', '!=', '')
                        ->where('file_path', '!=', 'NULL');

        $this->applyFilters($query, $request);

        $dateColumn = Schema::hasColumn('documents', 'uploaded_at') ? 'uploaded_at' : 'created_at';
        $mainDocuments = $query->orderBy($dateColumn, 'asc')->get();

        $allDocumentItems = collect();

        foreach ($mainDocuments as $document) {
            $this->processDocument($document);

            $allDocumentItems->push($document);

            if ($document->additionalDocuments && $document->additionalDocuments->count() > 0) {
                foreach ($document->additionalDocuments as $addDoc) {
                    $additionalAsDocument = new \stdClass();
                    $additionalAsDocument->id = $addDoc->id;
                    $additionalAsDocument->nama_dokumen = $addDoc->nama_file ?? 'Dokumen Tambahan';
                    $additionalAsDocument->name = $addDoc->nama_file ?? 'Dokumen Tambahan';
                    $additionalAsDocument->file_name = $addDoc->nama_file ?? '';
                    $additionalAsDocument->file_path = $addDoc->path_file ?? '';

                    $additionalAsDocument->standarAkreditasi = $document->standarAkreditasi;
                    $additionalAsDocument->multi_standar = $document->multi_standar ?? [];

                    $additionalAsDocument->file_exists = method_exists($addDoc, 'fileExists') ?
                        $addDoc->fileExists() : !empty($addDoc->path_file);
                    $additionalAsDocument->file_status = $additionalAsDocument->file_exists ? 'available' : 'missing';

                    $additionalAsDocument->uploader_name = $document->uploader_name ?? 'System';
                    $additionalAsDocument->upload_date_formatted = $addDoc->created_at ?
                        $this->formatDateWithDay($addDoc->created_at) : '-';

                    $additionalAsDocument->user = $document->user;

                    $additionalAsDocument->is_additional = true;
                    $additionalAsDocument->main_document_id = $document->id;
                    $additionalAsDocument->main_document_name = $document->nama_dokumen ?? $document->name;
                    $additionalAsDocument->original_additional_doc = $addDoc;

                    if (property_exists($addDoc, 'file_size') || method_exists($addDoc, 'getFileSize')) {
                        $additionalAsDocument->file_size = $addDoc->file_size ?? null;
                    }

                    $allDocumentItems->push($additionalAsDocument);
                }
            }
        }

        $tampilkan = $request->get('tampilkan', '50');

        if ($tampilkan === 'all') {
            $perPage = $allDocumentItems->count();
            $currentPage = 1;
        } else {
            $perPage = max(1, (int)$tampilkan);
            $currentPage = $request->get('page', 1);
        }

        $total = $allDocumentItems->count();

        $paginatedItems = $allDocumentItems->forPage($currentPage, $perPage);

        $documents = new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedItems,
            $total,
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'pageName' => 'page',
            ]
        );
        $documents->appends($request->all());

        $data = $this->getViewData($request);

        Log::info('MonitorStandarController - Document counts:', [
            'main_documents' => $mainDocuments->count(),
            'total_items' => $allDocumentItems->count(),
            'additional_documents' => $allDocumentItems->where('is_additional', true)->count(),
            'current_page_items' => $paginatedItems->count()
        ]);

        return view('admin.monitor-standar.index', array_merge($data, [
            'documents' => $documents,
            'filterStandar' => $request->get('standar', ''),
            'searchQuery' => $request->get('search', ''),
            'totalDocuments' => $total,
            'mainDocumentsCount' => $mainDocuments->count(),
            'additionalDocumentsCount' => $allDocumentItems->where('is_additional', true)->count()
        ]));
    }

    private function applyFilters($query, $request)
    {
        if ($searchQuery = $request->get('search')) {
            $query->where(function($q) use ($searchQuery) {
                $q->where('name', 'LIKE', "%{$searchQuery}%")
                ->orWhere('file_name', 'LIKE', "%{$searchQuery}%");

                if (Schema::hasColumn('documents', 'nama_dokumen')) {
                    $q->orWhere('nama_dokumen', 'LIKE', "%{$searchQuery}%");
                }

                if (Schema::hasTable('additional_documents')) {
                    $q->orWhereHas('additionalDocuments', function($subQ) use ($searchQuery) {
                        $subQ->where('nama_file', 'LIKE', "%{$searchQuery}%");

                        if (Schema::hasColumn('additional_documents', 'deskripsi')) {
                            $subQ->orWhere('deskripsi', 'LIKE', "%{$searchQuery}%");
                        }

                        if (Schema::hasColumn('additional_documents', 'searchable_content')) {
                            $subQ->orWhere('searchable_content', 'LIKE', "%{$searchQuery}%");
                        }
                    });
                }
            });
        }

        if ($filterStandar = $request->get('standar')) {
            $standarNumber = str_replace('standar_', '', $filterStandar);
            $query->whereHas('standarAkreditasi', function($q) use ($standarNumber) {
                $q->where('kategori', $standarNumber);
            });
        }
    }

    private function processDocument($document)
    {
        $document->nama_dokumen = $this->getDocumentName($document);

        if ($document->standarAkreditasi && $document->standarAkreditasi->count() > 0) {
            $document->multi_standar = $document->standarAkreditasi->map(function($standar) {
                return 'Standar ' . $standar->kategori;
            })->toArray();
        } else {
            $document->multi_standar = [];
        }

        $document->file_exists = $this->checkFileExists($document);
        $document->file_status = $document->file_exists ? 'available' : 'missing';

        $document->uploader_name = $this->getUploaderName($document);
        $document->upload_date_formatted = $this->getUploadDateFormatted($document);
    }

    private function getViewData($request)
    {
        $standards = StandarAkreditasi::orderBy('kategori')->get();
        $statistics = $this->getStatistics();
        $progress_kriteria = $this->getProgressKriteria();
        $breakdown = $this->getBreakdownJenisDokumen();

        return compact('standards', 'statistics', 'progress_kriteria', 'breakdown');
    }

    private function getDocumentName($document)
    {
        if (Schema::hasColumn('documents', 'nama_dokumen') && !empty($document->nama_dokumen)) {
            return $document->nama_dokumen;
        }

        if (!empty($document->name)) {
            return $document->name;
        }

        if (!empty($document->file_name)) {
            return $document->file_name;
        }

        if (!empty($document->original_filename)) {
            return pathinfo($document->original_filename, PATHINFO_FILENAME);
        }

        return 'Dokumen #' . $document->id;
    }

    private function getStatistics()
    {
        try {
            $totalTemplate = DocumentTemplate::count();
            $templateUploaded = Document::distinct('document_template_id')
                                    ->whereNotNull('document_template_id')
                                    ->count();
            $dokumenTambahan = Document::whereNull('document_template_id')->count();

            $additionalDocuments = 0;
            if (Schema::hasTable('additional_documents')) {
                $additionalDocuments = DB::table('additional_documents')->count();
            }

            $templateMissing = $totalTemplate - $templateUploaded;

            $basePercentage = $totalTemplate > 0 ?
                round(($templateUploaded / $totalTemplate) * 100, 0) : 0;

            $bonusPercentage = 0;
            $totalBonusDocuments = $dokumenTambahan + $additionalDocuments;
            if ($totalBonusDocuments > 0 && $totalTemplate > 0) {
                $bonusPercentage = min(20, $totalBonusDocuments * 2);
            }

            $progressTotal = min(100, $basePercentage + $bonusPercentage);

            $totalDokumenFinal = $totalTemplate + $dokumenTambahan + $additionalDocuments;
            $sudahDiupload = $templateUploaded + $dokumenTambahan + $additionalDocuments;

            Log::info('Progress Total Calculation - Monitor Standar:', [
                'total_template' => $totalTemplate,
                'template_uploaded' => $templateUploaded,
                'dokumen_tambahan' => $dokumenTambahan,
                'additional_documents' => $additionalDocuments,
                'total_bonus_documents' => $totalBonusDocuments,
                'base_percentage' => $basePercentage,
                'bonus_percentage' => $bonusPercentage,
                'final_progress_total' => $progressTotal,
                'total_dokumen_final' => $totalDokumenFinal,
                'sudah_diupload' => $sudahDiupload,
                'calculation_formula' => "Base({$basePercentage}%) + Bonus({$bonusPercentage}%) = {$progressTotal}%"
            ]);

            return [
                'progress_total' => $progressTotal,
                'dokumen_belum_ada' => $templateMissing,
                'total_dokumen' => $totalDokumenFinal,
                'total' => $totalDokumenFinal,
                'uploaded' => $sudahDiupload,
                'missing' => $templateMissing,
                'dokumen_tambahan' => $dokumenTambahan,
                'additional_documents' => $additionalDocuments,
                'persentase' => $progressTotal,
                'completion_rate' => $progressTotal,
                'dokumen_uploaded_count' => $sudahDiupload,
                'base_percentage' => $basePercentage,
                'bonus_percentage' => $bonusPercentage
            ];

        } catch (\Exception $e) {
            Log::error('Error in getStatistics: ' . $e->getMessage());
            return $this->getDefaultStatistics();
        }
    }

    private function getProgressKriteria()
    {
        try {
            $progress = [];

            for ($i = 1; $i <= 9; $i++) {
                $progress['Standar ' . $i] = 0;
            }

            $standards = StandarAkreditasi::orderBy('kategori')->get();

            if ($standards->isEmpty()) {
                $this->createDefaultStandards();
                $standards = StandarAkreditasi::orderBy('kategori')->get();
            }

            foreach ($standards as $standar) {
                $kategori = $standar->kategori;
                $kriteria = 'Standar ' . $kategori;

                $templates = DocumentTemplate::where('standar_id', $standar->id)->get();
                $totalTemplates = $templates->count();

                if ($totalTemplates > 0) {
                    $uploadedCount = 0;

                    foreach ($templates as $template) {
                        $hasDocument = Document::where('document_template_id', $template->id)
                                            ->whereNotNull('file_path')
                                            ->where('file_path', '!=', '')
                                            ->where('file_path', '!=', 'NULL')
                                            ->exists();

                        if ($hasDocument) {
                            $uploadedCount++;
                        }
                    }

                    $progressPercentage = round(($uploadedCount / $totalTemplates) * 100);
                } else {
                    $additionalDocuments = $this->getAdditionalDocumentsCount($standar);
                    $progressPercentage = $additionalDocuments > 0 ? 100 : 0;
                }

                $progress[$kriteria] = $progressPercentage;
            }

            return $progress;

        } catch (\Exception $e) {
            Log::error('Error in getProgressKriteria: ' . $e->getMessage());
            return array_fill_keys(array_map(fn($i) => "Standar $i", range(1, 9)), 0);
        }
    }

    private function getAdditionalDocumentsCount($standar)
    {
        if (Schema::hasTable('document_standar_direct')) {
            return DB::table('document_standar_direct')
                ->join('documents', 'document_standar_direct.document_id', '=', 'documents.id')
                ->where('document_standar_direct.standar_akreditasi_id', $standar->id)
                ->whereNull('documents.document_template_id')
                ->whereNotNull('documents.file_path')
                ->where('documents.file_path', '!=', '')
                ->where('documents.file_path', '!=', 'NULL')
                ->count();
        }

        return $standar->documents()
            ->whereNull('document_template_id')
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '')
            ->where('file_path', '!=', 'NULL')
            ->count();
    }

    private function createDefaultStandards()
    {
        $defaultData = [
            1 => 'Visi, Misi, Tujuan dan Strategi',
            2 => 'Tata Pamong, Tata Kelola dan Kerjasama',
            3 => 'Mahasiswa',
            4 => 'Sumber Daya Manusia',
            5 => 'Keuangan, Sarana, dan Prasarana',
            6 => 'Pendidikan',
            7 => 'Penelitian',
            8 => 'Pengabdian kepada Masyarakat',
            9 => 'Luaran dan Capaian Tridharma'
        ];

        foreach ($defaultData as $kategori => $nama) {
            if (!StandarAkreditasi::where('kategori', $kategori)->exists()) {
                StandarAkreditasi::create([
                    'name' => $nama,
                    'description' => "Standar tentang {$nama}",
                    'kategori' => $kategori,
                    'is_active' => true
                ]);
            }
        }
    }

    private function getBreakdownJenisDokumen()
    {
        try {
            $breakdown = [];
            $jenisOptions = ['input', 'proses', 'outcome'];

            foreach ($jenisOptions as $jenis) {
                $totalTemplate = DocumentTemplate::where('jenis_dokumen', $jenis)->count();

                $templateUploaded = 0;
                if ($totalTemplate > 0) {
                    $templateIds = DocumentTemplate::where('jenis_dokumen', $jenis)->pluck('id');
                    $templateUploaded = Document::whereIn('document_template_id', $templateIds)
                                              ->distinct('document_template_id')
                                              ->count();
                }

                $dokumenTambahan = 0;
                if (Schema::hasColumn('documents', 'jenis_dokumen')) {
                    $dokumenTambahan = Document::whereNull('document_template_id')
                                             ->where('jenis_dokumen', $jenis)
                                             ->count();
                }

                $dokumenTersedia = $templateUploaded + $dokumenTambahan;

                $percentage = $totalTemplate > 0
                    ? round(($templateUploaded / $totalTemplate) * 100, 0)
                    : ($dokumenTambahan > 0 ? 100 : 0);

                $breakdown[$jenis] = [
                    'percentage' => $percentage,
                    'dokumen_tersedia' => $dokumenTersedia,
                    'total_dokumen' => $totalTemplate,
                    'template_uploaded' => $templateUploaded,
                    'dokumen_tambahan' => $dokumenTambahan
                ];
            }

            return $breakdown;

        } catch (\Exception $e) {
            Log::error('Error in getBreakdownJenisDokumen: ' . $e->getMessage());
            return array_fill_keys(['input', 'proses', 'outcome'], [
                'percentage' => 0, 'dokumen_tersedia' => 0, 'total_dokumen' => 0,
                'template_uploaded' => 0, 'dokumen_tambahan' => 0
            ]);
        }
    }

    private function checkFileExists($document)
    {
        if (!$document->file_path) return false;

        $filePath = storage_path('app/public/' . $document->file_path);
        return file_exists($filePath);
    }

    private function getUploaderName($document)
    {
        if ($document->user) {
            return $document->user->name;
        }

        if (isset($document->uploaded_by)) {
            return $document->uploaded_by;
        }

        return 'System';
    }

    private function getUploadDateFormatted($document)
    {
        if (Schema::hasColumn('documents', 'uploaded_at') && $document->uploaded_at) {
            return $this->formatDateWithDay($document->uploaded_at);
        }

        if ($document->created_at) {
            return $this->formatDateWithDay($document->created_at);
        }

        return '-';
    }

    private function formatDateWithDay($date)
    {
        $days = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu'
        ];

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        $carbonDate = \Carbon\Carbon::parse($date);
        $dayName = $days[$carbonDate->format('l')] ?? $carbonDate->format('l');
        $day = $carbonDate->format('d');
        $monthName = $months[(int)$carbonDate->format('n')] ?? $carbonDate->format('F');
        $year = $carbonDate->format('Y');

        return "{$dayName}, {$day} {$monthName} {$year}";
    }

    private function getDefaultStatistics()
    {
        return [
            'progress_total' => 0,
            'dokumen_belum_ada' => 0,
            'total_dokumen' => 0,
            'total' => 0,
            'uploaded' => 0,
            'missing' => 0,
            'dokumen_tambahan' => 0,
            'additional_documents' => 0,
            'persentase' => 0,
            'completion_rate' => 0,
            'dokumen_uploaded_count' => 0,
            'base_percentage' => 0,
            'bonus_percentage' => 0
        ];
    }

    public function show($id)
    {
        try {
            $dokumen = null;

            if (class_exists('\App\Models\Document')) {
                $dokumen = \App\Models\Document::with(['standarAkreditasi', 'uploader'])
                    ->find($id);
            }

            if (!$dokumen && class_exists('\App\Models\DocumentTemplate')) {
                $dokumen = \App\Models\DocumentTemplate::with(['standarAkreditasi', 'uploadedBy'])
                    ->find($id);
            }

            if (!$dokumen) {
                return redirect()->route('admin.monitor-standar.index')
                    ->with('error', 'Dokumen tidak ditemukan.');
            }

            if ($dokumen->uploaded_at) {
                $dokumen->formatted_upload_date = $this->formatDateWithDay($dokumen->uploaded_at);
            } elseif ($dokumen->created_at) {
                $dokumen->formatted_upload_date = $this->formatDateWithDay($dokumen->created_at);
            } else {
                $dokumen->formatted_upload_date = 'Belum diupload';
            }

            if ($dokumen->updated_at) {
                $dokumen->formatted_update_date = $this->formatDateWithDay($dokumen->updated_at);
            }

            $dokumen->nama_dokumen = $this->getDocumentName($dokumen);

            $relatedDocuments = collect();
            if (method_exists($dokumen, 'standarAkreditasi') && $dokumen->standarAkreditasi) {
                $standardIds = $dokumen->standarAkreditasi->pluck('id');
                $relatedDocuments = \App\Models\Document::whereHas('standarAkreditasi', function($q) use ($standardIds) {
                    $q->whereIn('standar_akreditasi.id', $standardIds);
                })
                ->where('id', '!=', $id)
                ->limit(5)
                ->get();

                foreach ($relatedDocuments as $related) {
                    $related->nama_dokumen = $this->getDocumentName($related);
                    if ($related->created_at) {
                        $related->formatted_date = $this->formatDateWithDay($related->created_at);
                    }
                }
            }

            return view('admin.monitor-standar.show', compact('dokumen', 'relatedDocuments'));

        } catch (\Exception $e) {
            Log::error('Error in MonitorStandarController@show: ' . $e->getMessage());
            return redirect()->route('admin.monitor-standar.index')
                ->with('error', 'Terjadi kesalahan saat memuat dokumen.');
        }
    }

    public function download($id)
    {
        $document = Document::findOrFail($id);

        if (!$document->file_path || !file_exists(storage_path('app/public/' . $document->file_path))) {
            abort(404, 'File tidak ditemukan atau sudah dihapus');
        }

        if (Schema::hasColumn('documents', 'download_count')) {
            $document->increment('download_count');
        }

        $filePath = storage_path('app/public/' . $document->file_path);

        $filename = $document->original_filename ??
                   $document->file_name ??
                   $this->getDocumentName($document) . '.pdf';

        return Response::download($filePath, $filename);
    }

    public function preview($id)
    {
        $document = Document::findOrFail($id);

        if (!$document->file_path || !file_exists(storage_path('app/public/' . $document->file_path))) {
            abort(404, 'File tidak ditemukan atau sudah dihapus');
        }

        $filePath = storage_path('app/public/' . $document->file_path);
        $mimeType = mime_content_type($filePath);

        $filename = $document->original_filename ??
                   $document->file_name ??
                   $this->getDocumentName($document) . '.pdf';

        return Response::file($filePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $filename . '"'
        ]);
    }

    public function exportReport(Request $request)
    {
        try {
            $query = Document::with(['standarAkreditasi', 'user'])
                            ->whereNotNull('file_path')
                            ->where('file_path', '!=', '')
                            ->where('file_path', '!=', 'NULL');

            $this->applyFilters($query, $request);

            $dateColumn = Schema::hasColumn('documents', 'uploaded_at') ? 'uploaded_at' : 'created_at';
            $documents = $query->orderBy($dateColumn, 'asc')->get();

            $filename = 'monitoring_report_' . date('Y-m-d_H-i-s') . '.csv';

            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ];

            $callback = function() use ($documents) {
                $file = fopen('php://output', 'w');

                fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

                fputcsv($file, [
                    'No', 'Kode Dokumen', 'Nama Dokumen', 'Standar Terkait',
                    'Uploader', 'Tanggal Upload', 'Ukuran File', 'Status File',
                    'Jumlah Download', 'Terakhir Update'
                ]);

                $no = 1;
                foreach ($documents as $doc) {
                    $statusFile = $this->checkFileExists($doc) ? 'Tersedia' : 'File Hilang';
                    $kodeDokumen = $doc->kode_dokumen ?? 'DOC-' . str_pad($doc->id, 6, '0', STR_PAD_LEFT);
                    $namaDokumen = $this->getDocumentName($doc);
                    $uploaderName = $this->getUploaderName($doc);

                    $uploadDate = $this->getUploadDateFormatted($doc);
                    $lastUpdate = $doc->updated_at ? $this->formatDateWithDay($doc->updated_at) : 'N/A';

                    fputcsv($file, [
                        $no++,
                        $kodeDokumen,
                        $namaDokumen,
                        $doc->standarAkreditasi->map(function($std) {
                            return 'Standar ' . $std->kategori;
                        })->implode(', '),
                        $uploaderName,
                        $uploadDate,
                        $doc->file_size ? $this->formatFileSize($doc->file_size) : 'N/A',
                        $statusFile,
                        $doc->download_count ?? 0,
                        $lastUpdate
                    ]);
                }

                fclose($file);
            };

            return Response::stream($callback, 200, $headers);

        } catch (\Exception $e) {
            Log::error('Error in exportReport: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat export report: ' . $e->getMessage());
        }
    }

    private function formatFileSize($bytes)
    {
        if ($bytes == 0) return '0 B';

        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, 2) . ' ' . $units[$pow];
    }

    public function syncData()
    {
        try {
            $documents = Document::whereNotNull('file_path')
                               ->where('file_path', '!=', '')
                               ->where('file_path', '!=', 'NULL')
                               ->get();

            $deletedCount = 0;
            $updatedCount = 0;

            foreach ($documents as $document) {
                if ($document->file_path) {
                    $filePath = storage_path('app/public/' . $document->file_path);

                    if (!file_exists($filePath)) {
                        $updateData = ['file_path' => null];

                        if (Schema::hasColumn('documents', 'file_size')) {
                            $updateData['file_size'] = null;
                        }
                        if (Schema::hasColumn('documents', 'original_filename')) {
                            $updateData['original_filename'] = null;
                        }
                        if (Schema::hasColumn('documents', 'uploaded_at')) {
                            $updateData['uploaded_at'] = null;
                        }

                        $document->update($updateData);
                        $deletedCount++;
                    } else {
                        $updatedCount++;
                    }
                }
            }

            return response()->json([
                'success' => true,
                'message' => "Data berhasil disinkronkan. {$deletedCount} dokumen dengan file hilang telah direset.",
                'deleted_count' => $deletedCount,
                'checked_count' => $updatedCount
            ]);

        } catch (\Exception $e) {
            Log::error('Error in syncData: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat melakukan sinkronisasi: ' . $e->getMessage()
            ], 500);
        }
    }
}
