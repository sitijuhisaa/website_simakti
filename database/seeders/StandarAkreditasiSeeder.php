<?php

namespace Database\Seeders;

use App\Models\StandarAkreditasi;
use Illuminate\Database\Seeder;

class StandarAkreditasiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $standards = [
            [
                'name' => 'Visi, Misi, Tujuan dan Sasaran',
                'description' => 'Menjelaskan visi, misi, tujuan, serta strategi pencapaian program studi untuk memastikan arah pengembangan sesuai dengan rencana institusi',
                'kategori' => 1,
                'tahun' => 2024,
                'is_active' => true,
            ],
            [
                'name' => 'Tata Kelola,Tata Pamong, dan Kerjasama',
                'description' => 'Menguraikan sistem tata pamong, tata kelola yang baik, transparansi, serta bentuk kerjasama dengan berbagai pihak untuk mendukung mutu akademik',
                'kategori' => 2,
                'tahun' => 2024,
                'is_active' => true,
            ],
            [
                'name' => 'Mahasiswa',
                'description' => 'Membahas penerimaan, layanan, pembinaan, serta prestasi mahasiswa sebagai bagian dari penjaminan mutu pendidikan',
                'kategori' => 3,
                'tahun' => 2024,
                'is_active' => true,
            ],
            [
                'name' => 'Sumber Daya Manusia',
                'description' => 'Menjelaskan ketersediaan, kualifikasi, pengembangan, dan kinerja dosen serta tenaga kependidikan dalam mendukung penyelenggaraan tridarma',
                'kategori' => 4,
                'tahun' => 2024,
                'is_active' => true,
            ],
            [
                'name' => 'Keuangan, Sarana dan Prasarana',
                'description' => 'Menguraikan kecukupan, pengelolaan, serta pemanfaatan dana, sarana, dan prasarana untuk keberlangsungan program studi',
                'kategori' => 5,
                'tahun' => 2024,
                'is_active' => true,
            ],
            [
                'name' => 'Pendidikan',
                'description' => 'Menjelaskan perencanaan, pelaksanaan, evaluasi, dan pengembangan sistem pembelajaran dalam mendukung capaian pembelajaran lulusan',
                'kategori' => 6,
                'tahun' => 2024,
                'is_active' => true,
            ],
            [
                'name' => 'Penelitian',
                'description' => 'Menguraikan perencanaan, pelaksanaan, mutu, serta luaran penelitian yang dilakukan dosen dan mahasiswa',
                'kategori' => 7,
                'tahun' => 2024,
                'is_active' => true,
            ],
            [
                'name' => 'Pengabdian kepada Masyarakat',
                'description' => 'Membahas perencanaan, pelaksanaan, mutu, serta dampak kegiatan pengabdian masyarakat oleh dosen dan mahasiswa',
                'kategori' => 8,
                'tahun' => 2024,
                'is_active' => true,
            ],
            [
                'name' => 'Luaran dan Capaian Tridharma',
                'description' => 'Menjelaskan capaian pembelajaran, publikasi ilmiah, kinerja penelitian, pengabdian kepada masyarakat, serta dampak luaran terhadap pengembangan ilmu dan kesejahteraan masyarakat',
                'kategori' => 9,
                'tahun' => 2024,
                'is_active' => true,
            ],
        ];

        foreach ($standards as $standar) {
            StandarAkreditasi::create($standar);
        }
    }
}