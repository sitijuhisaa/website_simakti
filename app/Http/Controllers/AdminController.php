<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function dashboard()
    {
        $user = Auth::user();
        $userName = $user->name;
        
        // User statistics
        $totalUsers = User::where('role', '!=', 'admin')->count();
        $totalKetuaTim = User::where('role', 'ketua_tim_akreditasi')->count();
        $totalAnggotaTim = User::where('role', 'anggota_tim_akreditasi')->count();
        $totalKoordi = User::where('role', 'koordinator_prodi')->count();
        
        // Legacy compatibility
        $totalDosen = $totalAnggotaTim; // untuk backward compatibility
    
        $recentUsers = User::where('role', '!=', 'admin')
                          ->orderBy('created_at', 'desc')
                          ->limit(5)
                          ->get();
        
        $usersDefaultPassword = User::where('role', '!=', 'admin')
                                  ->where('is_default_password', true)
                                  ->count();

        // Admin-specific statistics
        $adminStats = [
            'total_users' => $totalUsers,
            'koordinator_prodi' => $totalKoordi,
            'ketua_tim' => $totalKetuaTim,
            'anggota_tim' => $totalAnggotaTim,
            'users_default_password' => $usersDefaultPassword,
            'recent_users' => $recentUsers
        ];
    
        return view('admin.dashboard', compact(
            'user', 
            'userName', 
            'totalUsers', 
            'totalKetuaTim', 
            'totalAnggotaTim', 
            'totalKoordi',
            'totalDosen', // untuk backward compatibility
            'recentUsers', 
            'usersDefaultPassword',
            'adminStats'
        ));
    }

    public function users(Request $request)
    {
        // Get search and pagination parameters
        $search = $request->get('search');
        $perPage = $request->get('per_page', 10); // Default 10 entries per page
        
        // Validate per_page parameter
        $perPage = in_array($perPage, [10, 25, 50, 100]) ? $perPage : 10;
        
        // Build query
        $query = User::where('role', '!=', 'admin');
        
        // Apply search filter if provided (search by name or NIP/NIM)
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('nip_nim', 'LIKE', "%{$search}%");
            });
        }
        
        // Legacy: Keep role filter if still needed
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }
        
        // Order by created_at desc (newest first)
        $query->orderBy('created_at', 'asc');
        
        // Paginate results
        $users = $query->paginate($perPage);
        
        // Append query parameters to pagination links
        $users->appends($request->query());
        
        return view('admin.users', compact('users'));
    }

    public function createUser()
    {
        return view('admin.create-user');
    }

    public function storeUser(Request $request)
    {
        $request->validate([
            'nip_nim' => 'required|unique:users',
            'name' => 'required',
            'email' => 'nullable|email',
            'role' => 'required|in:koordinator_prodi,ketua_tim_akreditasi,anggota_tim_akreditasi',
        ]);

        User::create([
            'nip_nim' => $request->nip_nim,
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make('123456'),
            'role' => $request->role,
            'is_default_password' => true
        ]);

        return redirect()->route('admin.users')->with('success', 'User berhasil ditambahkan');
    }

    public function editUser(User $user)
    {
        if ($user->role == 'admin') {
            abort(403, 'Tidak dapat mengedit admin');
        }
        return view('admin.edit-user', compact('user'));
    }

    public function updateUser(Request $request, User $user)
    {
        if ($user->role == 'admin') {
            abort(403, 'Tidak dapat mengedit admin');
        }

        $request->validate([
            'nip_nim' => 'required|unique:users,nip_nim,' . $user->id,
            'name' => 'required',
            'email' => 'nullable|email',
            'role' => 'required|in:koordinator_prodi,ketua_tim_akreditasi,anggota_tim_akreditasi',
        ]);

        $user->update([
            'nip_nim' => $request->nip_nim,
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
        ]);

        return redirect()->route('admin.users')->with('success', 'User berhasil diupdate');
    }

    public function deleteUser(User $user)
    {
        if ($user->role == 'admin') {
            abort(403, 'Tidak dapat menghapus admin');
        }

        // Prevent deleting current user
        if ($user->id === Auth::id()) {
            return redirect()->route('admin.users')->with('error', 'Anda tidak dapat menghapus akun sendiri');
        }

        try {
            $userName = $user->name;
            $user->delete();
            
            return redirect()->route('admin.users')->with('success', "User '{$userName}' berhasil dihapus");
        } catch (\Exception $e) {
            return redirect()->route('admin.users')->with('error', 'Gagal menghapus user. Silakan coba lagi.');
        }
    }

    public function resetPassword(User $user)
    {
        if ($user->role == 'admin') {
            abort(403, 'Tidak dapat reset password admin');
        }

        $user->update([
            'password' => Hash::make('123456'),
            'is_default_password' => true
        ]);

        return redirect()->route('admin.users')->with('success', 'Password berhasil direset ke 123456');
    }

    /**
     * Menampilkan halaman monitor standar akreditasi
     */
    public function monitorStandar(Request $request)
    {
        // Ambil parameter filter
        $filterStatus = $request->get('status', '');
        $filterKategori = $request->get('kategori', '');
        $searchQuery = $request->get('search', '');

        // Data dummy dokumen untuk monitoring
        $documentsData = collect([
            [
                'id' => 1,
                'nama_dokumen' => 'Dokumen Visi Institusi',
                'standar_number' => 1,
                'file_path' => 'documents/visi_institusi.pdf',
                'status' => 'tersedia',
                'updated_at' => now()->subDays(5),
                'multi_standar' => ['STD-001']
            ],
            [
                'id' => 2,
                'nama_dokumen' => 'Dokumen Misi Institusi',
                'standar_number' => 1,
                'file_path' => 'documents/misi_institusi.pdf',
                'status' => 'tersedia',
                'updated_at' => now()->subDays(3),
                'multi_standar' => ['STD-001']
            ],
            [
                'id' => 3,
                'nama_dokumen' => 'Dokumen Tujuan Strategis',
                'standar_number' => 1,
                'file_path' => null,
                'status' => 'belum_ada',
                'updated_at' => now()->subDays(1),
                'multi_standar' => ['STD-001']
            ],
            [
                'id' => 4,
                'nama_dokumen' => 'Dokumen Sistem Tata Kelola',
                'standar_number' => 2,
                'file_path' => 'documents/tata_kelola.pdf',
                'status' => 'perlu_update',
                'updated_at' => now()->subDays(15),
                'multi_standar' => ['STD-002']
            ],
            [
                'id' => 5,
                'nama_dokumen' => 'Dokumen Kerjasama',
                'standar_number' => 2,
                'file_path' => 'documents/kerjasama.pdf',
                'status' => 'tersedia',
                'updated_at' => now()->subDays(2),
                'multi_standar' => ['STD-002']
            ],
            [
                'id' => 6,
                'nama_dokumen' => 'Dokumen Penerimaan Mahasiswa',
                'standar_number' => 3,
                'file_path' => null,
                'status' => 'belum_ada',
                'updated_at' => now()->subDays(7),
                'multi_standar' => ['STD-003']
            ],
            [
                'id' => 7,
                'nama_dokumen' => 'Dokumen Layanan Kemahasiswaan',
                'standar_number' => 3,
                'file_path' => 'documents/layanan_mahasiswa.pdf',
                'status' => 'tersedia',
                'updated_at' => now()->subDays(4),
                'multi_standar' => ['STD-003']
            ],
            [
                'id' => 8,
                'nama_dokumen' => 'Dokumen SDM Dosen',
                'standar_number' => 4,
                'file_path' => 'documents/sdm_dosen.pdf',
                'status' => 'tersedia',
                'updated_at' => now()->subDays(6),
                'multi_standar' => ['STD-004']
            ],
            [
                'id' => 9,
                'nama_dokumen' => 'Dokumen Keuangan',
                'standar_number' => 5,
                'file_path' => null,
                'status' => 'belum_ada',
                'updated_at' => now()->subDays(10),
                'multi_standar' => ['STD-005']
            ],
            [
                'id' => 10,
                'nama_dokumen' => 'Dokumen Kurikulum',
                'standar_number' => 6,
                'file_path' => 'documents/kurikulum.pdf',
                'status' => 'tersedia',
                'updated_at' => now()->subDays(8),
                'multi_standar' => ['STD-006']
            ],
            [
                'id' => 11,
                'nama_dokumen' => 'Dokumen Penelitian Dosen',
                'standar_number' => 7,
                'file_path' => 'documents/penelitian_dosen.pdf',
                'status' => 'perlu_update',
                'updated_at' => now()->subDays(20),
                'multi_standar' => ['STD-007']
            ],
            [
                'id' => 12,
                'nama_dokumen' => 'Dokumen Pengabdian Masyarakat',
                'standar_number' => 8,
                'file_path' => null,
                'status' => 'belum_ada',
                'updated_at' => now()->subDays(12),
                'multi_standar' => ['STD-008']
            ],
            [
                'id' => 13,
                'nama_dokumen' => 'Dokumen Luaran Penelitian',
                'standar_number' => 9,
                'file_path' => 'documents/luaran_penelitian.pdf',
                'status' => 'tersedia',
                'updated_at' => now()->subDays(1),
                'multi_standar' => ['STD-009']
            ]
        ]);

        // Terapkan filter
        if ($filterStatus) {
            $documentsData = $documentsData->filter(function($doc) use ($filterStatus) {
                return $doc['status'] === $filterStatus;
            });
        }

        if ($filterKategori) {
            $standarNumber = (int) str_replace('standar_', '', $filterKategori);
            $documentsData = $documentsData->filter(function($doc) use ($standarNumber) {
                return $doc['standar_number'] === $standarNumber;
            });
        }

        if ($searchQuery) {
            $documentsData = $documentsData->filter(function($doc) use ($searchQuery) {
                return stripos($doc['nama_dokumen'], $searchQuery) !== false;
            });
        }

        // Convert to objects untuk konsistensi dengan view
        $documentsData = $documentsData->map(function($doc) {
            return (object) $doc;
        });

        // Pagination manual untuk data dummy
        $perPage = 10;
        $currentPage = $request->get('page', 1);
        $total = $documentsData->count();
        $items = $documentsData->slice(($currentPage - 1) * $perPage, $perPage)->values();

        // Create pagination instance
        $documents = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Statistik untuk dashboard
        $totalDocuments = 13;
        $documentsWithFiles = 7;
        $documentsWithoutFiles = 4;
        $documentsNeedUpdate = 2;

        $statistics = [
            'progress_total' => round(($documentsWithFiles / $totalDocuments) * 100),
            'completion_rate' => round(($documentsWithFiles / $totalDocuments) * 100),
            'dokumen_tersedia' => $documentsWithFiles,
            'dokumen_belum_ada' => $documentsWithoutFiles
        ];

        // Progress per kriteria
        $progress_kriteria = [
            'Standar 1' => 67,
            'Standar 2' => 50,
            'Standar 3' => 50,
            'Standar 4' => 100,
            'Standar 5' => 0,
            'Standar 6' => 100,
            'Standar 7' => 50,
            'Standar 8' => 0,
            'Standar 9' => 100
        ];

        // Fix the view path - change from 'admin.monitor-standar' to 'admin.monitor-standar.index'
        return view('admin.monitor-standar.index', compact(
            'documents',
            'statistics',
            'progress_kriteria',
            'filterStatus',
            'filterKategori',
            'searchQuery'
        ));
    }

    /**
     * Menampilkan detail monitor standar akreditasi
     */
    public function monitorStandarDetail($id)
    {
        // Data dummy dokumen untuk detail view
        $dokumenData = [
            1 => [
                'id' => 1,
                'kode_dokumen' => 'DOK-001',
                'nama_dokumen' => 'Dokumen Visi Institusi',
                'deskripsi' => 'Dokumen yang berisi visi institusi dan program studi',
                'file_path' => 'documents/visi_institusi.pdf',
                'original_filename' => 'visi_institusi.pdf',
                'file_extension' => 'pdf',
                'file_size_formatted' => '2.5 MB',
                'download_count' => 15,
                'status' => 'approved',
                'catatan_reviewer' => null,
                'uploaded_at' => now()->subDays(5),
                'updated_at' => now()->subDays(3)
            ],
            2 => [
                'id' => 2,
                'kode_dokumen' => 'DOK-002',
                'nama_dokumen' => 'Dokumen Misi Institusi',
                'deskripsi' => 'Dokumen yang berisi misi institusi dan program studi',
                'file_path' => 'documents/misi_institusi.pdf',
                'original_filename' => 'misi_institusi.pdf',
                'file_extension' => 'pdf',
                'file_size_formatted' => '1.8 MB',
                'download_count' => 12,
                'status' => 'approved',
                'catatan_reviewer' => null,
                'uploaded_at' => now()->subDays(4),
                'updated_at' => now()->subDays(2)
            ],
            3 => [
                'id' => 3,
                'kode_dokumen' => 'DOK-003',
                'nama_dokumen' => 'Dokumen Tujuan Strategis',
                'deskripsi' => 'Dokumen yang berisi tujuan strategis program studi',
                'file_path' => null,
                'original_filename' => null,
                'file_extension' => null,
                'file_size_formatted' => null,
                'download_count' => 0,
                'status' => 'pending',
                'catatan_reviewer' => 'Dokumen perlu dilengkapi dengan data terbaru',
                'uploaded_at' => null,
                'updated_at' => now()->subDays(1)
            ]
        ];

        $dokumenArray = $dokumenData[$id] ?? null;
        
        if (!$dokumenArray) {
            abort(404, 'Dokumen tidak ditemukan');
        }

        // Convert to object dan tambahkan properti yang diperlukan
        $dokumen = (object) $dokumenArray;
        
        // Tambahkan status badge
        switch ($dokumen->status) {
            case 'approved':
                $dokumen->status_badge = '<span class="badge bg-success">Disetujui</span>';
                break;
            case 'rejected':
                $dokumen->status_badge = '<span class="badge bg-danger">Ditolak</span>';
                break;
            case 'pending':
                $dokumen->status_badge = '<span class="badge bg-warning">Menunggu Review</span>';
                break;
            default:
                $dokumen->status_badge = '<span class="badge bg-secondary">Draft</span>';
        }

        // Format tanggal
        $dokumen->uploaded_at = $dokumen->uploaded_at ? \Carbon\Carbon::parse($dokumen->uploaded_at) : null;
        $dokumen->updated_at = \Carbon\Carbon::parse($dokumen->updated_at);

        // Mock standar akreditasi collection
        $standarAkreditasi = collect([
            (object) ['nama_standar' => 'Standar 1: Visi, Misi, Tujuan'],
            (object) ['nama_standar' => 'Standar 2: Tata Pamong']
        ]);
        $dokumen->standarAkreditasi = $standarAkreditasi;

        // Mock related documents
        $relatedDocuments = collect([
            (object) [
                'id' => 2,
                'nama_dokumen' => 'Dokumen Misi Institusi',
                'kode_dokumen' => 'DOK-002',
                'status_badge' => '<span class="badge bg-success">Disetujui</span>'
            ],
            (object) [
                'id' => 3,
                'nama_dokumen' => 'Dokumen Tujuan Strategis',
                'kode_dokumen' => 'DOK-003',
                'status_badge' => '<span class="badge bg-warning">Menunggu Review</span>'
            ]
        ])->where('id', '!=', $id);

        // Fix the view path - change from 'admin.monitor-standar-show' to 'admin.monitor-standar.show'
        return view('admin.monitor-standar.show', compact('dokumen', 'relatedDocuments'));
    }

    /**
     * Export report monitoring standar
     */
    public function exportReport(Request $request)
    {
        $fileName = 'monitor_standar_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function() use ($request) {
            $file = fopen('php://output', 'w');
            
            // Header CSV
            fputcsv($file, ['No', 'Nama Dokumen', 'Standar', 'Status', 'Tanggal Update']);
            
            // Data dummy untuk export
            $data = [
                [1, 'Dokumen Visi Institusi', 'Standar 1', 'Tersedia', date('d/m/Y')],
                [2, 'Dokumen Misi Institusi', 'Standar 1', 'Tersedia', date('d/m/Y')],
                [3, 'Dokumen Tujuan Strategis', 'Standar 1', 'Belum Ada', date('d/m/Y')],
                [4, 'Dokumen Sistem Tata Kelola', 'Standar 2', 'Perlu Update', date('d/m/Y')],
                [5, 'Dokumen Kerjasama', 'Standar 2', 'Tersedia', date('d/m/Y')]
            ];
            
            foreach ($data as $row) {
                fputcsv($file, $row);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Preview document
     */
    public function previewDocument($id)
    {
        return response()->json(['message' => 'Preview not implemented yet']);
    }

    /**
     * Download document
     */
    public function downloadDocument($id)
    {
        // Implementasi download dokumen
        return response()->json(['message' => 'Download not implemented yet']);
    }
}