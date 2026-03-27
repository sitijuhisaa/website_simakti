<?php

namespace Database\Seeders;

use App\Models\DocumentTemplate;
use App\Models\StandarAkreditasi;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DocumentStandarSeeder extends Seeder
{

    public function run(): void
    {
        // Mapping dokumen template ke standar berdasarkan file names yang sebenarnya dari DocumentTemplatesSeeder
        $mappings = [
            // Standar 1 - Visi, Misi, Tujuan dan Sasaran, serta Strategi Pencapaian
            1 => [
                'Renstra Fakultas Teknik.pdf',
                'Renstra PSTI-UR.pdf',
                'Renstra UNRI.pdf',
                'Standar SPMI UNRI.pdf',
            ],
            
            // Standar 2 - Tata Pamong, Tata Kelola, dan Kerjasama
            2 => [
                'Kode Etik Dosen FT UNRI.pdf',
                'Kode Etik Mahasiswa.pdf',
                'Laporan Kinerja_FT.pdf',
                'Peraturan Rektor No 4 Tahun 2021.pdf',
                'Peraturan Rektor No 8 Tahun 2020 SPMI UNRI.pdf',
                'Peraturan Rektor No 9 tahun 2020.pdf',
                'Peraturan Rektor No 11 tahun 2020.pdf',
                'PERMENRISTEKDIKTI No 54 Tahun 2017 OTK UNRI.pdf',
                'POK Remunerasi.pdf',
                'RSB UNRI.pdf',
                'Statuta UNRI.pdf',
                'Tata Tertib Kehidupan Kampus UNRI.pdf',
                'SOP UNRI.pdf',
            ],
            
            // Standar 3 - Mahasiswa
            3 => [
                'Panduan Registrasi Ulang UNRI.pdf',
                'Pedoman Pendaftaran Maba UNRI 2018.pdf',
                'Pedoman Pendaftaran Maba UNRI 2019.pdf',
                'Pedoman Penerimaan Maba UNRI 2022.pdf',
                'Peraturan Akademik UNRI.pdf',
                'Peraturan Rektor No 5 Tahun 2019 Penyelenggaraan Pendidikan UNRI.pdf',
                'Rencana Strategi Bisnis UNRI Tahun 2020-2024.pdf',
                'SOP Mandiri.pdf',
                'SOP Registrasi Mahasiswa Baru 2017.pdf',
                'SOP SBMPTN.pdf',
                'SOP SNMPTN.pdf',
                'Penetapan UNRI Sebagai Badan Layanan Umum.pdf',
                'Peraturan Rektor No 5 Tahun 2017 Implementasi OTK.pdf',
                'Peraturan Rektor No 3 Tahun 2015 Peraturan Akademik.pdf',
                'PMK No 47 Tahun 2015.pdf',
                'Renstra UNRI Tahun 2020-2024 Edisi Revisi 2022.pdf',
                'SK SENAT FAKULTAS TEKNIK.pdf',
                'SOP Bimbingan Akademik PSD3-TPK UNRI.pdf',
                'SOP Kepegawaian UNRI.pdf',
                'Renstra Penelitian UNRI.pdf',
                'User Manual Bagi Sekolah dan Siswa.pdf',
                'Pelayanan Peminjaman Manual.pdf',
                'SOP Layanan Peminjaman Mandiri.pdf',
                'Buku Manual SPMI 2015.pdf',
                'Buku Pedoman UNRI.pdf',
                'Buku Panduan Perpustakaan UNRI.pdf',
                'Kalender Akademik 2023-2024.pdf',
                'SOP Administrasi UNRI 2016.pdf',
                'Panduan Penggunaan Portal Akademik Mahasiswa.pdf',
                'SOP KRS Online Mahasiswa.pdf',
                'SOP Ijazah.pdf',
                'SOP KHS.pdf',
                'SOP Pengamanan UNRI.pdf',
                'SOP Transkrip.pdf',
                'SOP Perwalian Mahasiswa.pdf',
                'Sosialisai PMB UNRI 2024.pdf',
            ],
            
            // Standar 4 - Sumber Daya Manusia
            4 => [
                'Kebijakan SPMI UNRI 2020.pdf',
                'Manual SPMI 2020.pdf',
            ],
            
            // Standar 5 - Keuangan, Sarana, dan Prasarana
            5 => [
                'PMK No 62 Tahun 2023.pdf',
                'PMK No 181 Tahun 2016.pdf',
                'PP No 27 Tahun 2014.pdf',
                'SK Alokasi Penerimaan PNBP 2024.pdf',
                'SK Penetapan Alokasi Pengelolaan Uang SPP 2017.pdf',
            ],
            
            // Standar 6 - Pendidikan
            6 => [
                'Buku Panduan Kurikulum Aptikom 2016.pdf',
                'Panduan Penyusunan Kurikulum PT.pdf',
                'Buku Panduan Kurikulum Berbasis OBE INFORMATIKA.pdf',
                'Buku Panduan Merdeka Belajar Kampus Merdeka 2020.pdf',
                'Buku Panduan Penyusunan Kurikulum Pendidikan Tinggi MBKM.pdf',
                'Buku Pengembangan Kurikulum KKNI OBE Aptikom 2019.pdf',
                'Computing Curricula 2020.pdf',
                'Keputusan Rektor No 861 Tahun 2018 Kurikulum Prodi TI.pdf',
                'Keputusan Rektor No 631 Tahun 2020 Penetapan Budaya Akademik Universitas Riau.pdf',
                'Peraturan Rektor No 15 Tahun 2020 Kode Etik Mahasiswa.pdf',
                'Peraturan Rektor No 7 Tahun 2020 Penyelenggaraan MBKM UNRI.pdf',
                'Peraturan Rektor No 8 Tahun 2020 SPM UNRI.pdf',
                'Peraturan Mendikbud No 73 Tahun 2013.pdf',
                'Permendikbud No 74 Tahun 2021.pdf',
                'Permendikbud No 3 Tahun 2020.pdf',
                'Permendikbud No 49 Tahun 2014 SNPT.pdf',
                'Permenristekdikti No 44 Tahun 2015.pdf',
                'Perpres No 8 Tahun 2012 KKNI.pdf',
                'PP No 4 Tahun 2014.pdf',
                'Permen No 53 Tahun 2023.pdf',
                'SPM UNRI 2009.pdf',
                'Stuta UNRI 2017.pdf',
                'UU No 20 Tahun 2003.pdf',
                'UU No 12 Tahun 2012 Pendidikan Tinggi.pdf',
                'Pedoman Penulisan Laporan Skripsi S1 FT UNRI 2020.pdf',
            ],
            
            // Standar 7 - Penelitian
            7 => [
                'Permendikbud No 114 Tahun 2014 OTK.pdf',
                'Kepres No 38 Tahun 1982.pdf',
                'PP No 5 Tahun 1980.pdf',
                'SE Rektor Standar Minimum Luaran Penelitian dan Pengabdian.pdf',
                'SOP Penerbitan Pengumuman.pdf',
                'Prosedur Seminar Pembahasan Proposal Penelitian dan Pengabdian.pdf',
                'SOP Penetapan Pemenang.pdf',
                'SOP Penyusunan Kontrak Penelitian dan Pengabdian.pdf',
                'SOP Pencairan Dana Penelitian dan Pengabdian.pdf',
                'SOP Monitoring dan Evaluasi Penelitian dan Pengabdian.pdf',
                'SOP Seminar Hasil Penelitian dan Pengabdian.pdf',
                'SOP Pelaporan Hasil Penelitian dan Pengabdian.pdf',
                'SOP Proses Penjaminan Mutu Penelitian dan Pengabdian.pdf',
                'SOP Tindak Lanjut Hasil Penelitian dan Pengabdian.pdf',
                'Buku Profil LPPM Tahun 2021.pdf',
                'SOP Sistem Penghargaan Penelitian dan Pengabdian.pdf',
                'Panduan Penelitian DIPA UNRI Tahun 2022.pdf',
            ],
            
            // Standar 8 - Pengabdian kepada Masyarakat
            8 => [
                'OTK UNRI.pdf',
                'Panduan Penelitian dan Pengabdian DIPA UNRI Tahun 2024.pdf',
                'Peraturan Rektor No 7 Tahun 2021.pdf',
                'SOP Rekrutmen Reviewer Internal.pdf',
                'SOP Evaluasi Proposal.pdf',
                'SOP Kerjasama Penelitian dan Pengabdian.pdf',
                'SOP Pencairan Dana Kerjasama.pdf',
                'SOP Surat Masuk dan Surat Keluar.pdf',
                'SOP Surat Tugas.pdf',
                'Renstra Pengabdian UNRI 2020-2024.pdf',
                'SK Pembentukan Pusat-Pusat Pada LPPM.pdf',
                'SK Pendirian LPPM.pdf',
                'SOP Pengadaan Barang dan Jasa dengan SPK.pdf',
                'Profil LPPM 2023.pdf',
            ],
            
            // Standar 9 - Luaran dan Capaian Tridharma
            9 => [
                'Renstra FT.pdf',
                'SOP Jurusan Teknik Elektro 2022.pdf',
            ],
        ];

        $this->command->info('Creating document-standard relationships...');

        foreach ($mappings as $standardKategori => $templateFiles) {
            $standard = StandarAkreditasi::where('kategori', $standardKategori)->first();
            
            if (!$standard) {
                $this->command->warn("Standard kategori {$standardKategori} not found, skipping...");
                continue;
            }

            $this->command->info("Processing Standard {$standardKategori}: {$standard->name}");
            
            foreach ($templateFiles as $fileName) {
                $template = DocumentTemplate::where('file_name', $fileName)->first();
                
                if ($template) {
                    // Check if relationship already exists
                    if (!$standard->documentTemplates()->where('document_template_id', $template->id)->exists()) {
                        // Attach template ke standard (many-to-many)
                        $standard->documentTemplates()->attach($template->id);
                        $this->command->info("Attached {$fileName} to {$standard->name}");
                    } else {
                        $this->command->info("{$fileName} already attached to {$standard->name}");
                    }
                } else {
                    $this->command->warn("Template {$fileName} not found for standard {$standardKategori}");
                }
            }
        }
        
        // Summary
        $totalRelationships = 0;
        foreach (StandarAkreditasi::with('documentTemplates')->get() as $standard) {
            $count = $standard->documentTemplates->count();
            $totalRelationships += $count;
            $this->command->info("Standard {$standard->kategori} ({$standard->name}): {$count} templates");
        }
        
        $this->command->info("Document-Standard relationships created successfully! Total: {$totalRelationships}");
    }
}