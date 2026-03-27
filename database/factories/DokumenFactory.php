<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;

class DokumenFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        $statuses = ['pending', 'review', 'approved', 'rejected'];
        $extensions = ['pdf', 'docx', 'xlsx', 'pptx'];
        
        $hasFile = $this->faker->boolean(70); // 70% chance of having file
        $uploadedAt = $hasFile ? $this->faker->dateTimeBetween('-3 years', 'now') : null;
        
        return [
            'nama_dokumen' => $this->faker->sentence(4, true),
            'deskripsi' => $this->faker->paragraph(2),
            'status_approval' => $this->faker->randomElement($statuses),
            'file_path' => $hasFile ? 'documents/' . $this->faker->uuid . '.pdf' : null,
            'file_extension' => $hasFile ? $this->faker->randomElement($extensions) : null,
            'original_filename' => $hasFile ? $this->faker->words(3, true) . '.pdf' : null,
            'file_size' => $hasFile ? $this->faker->numberBetween(100000, 5000000) : null,
            'uploaded_at' => $uploadedAt,
            'download_count' => $this->faker->numberBetween(0, 50),
            'jenis_dokumen' => $this->faker->randomElement(['akreditasi', 'kurikulum', 'penelitian', 'pengabdian']),
            'uploaded_by' => $this->faker->name,
            'uploaded_by_user_id' => User::factory(),
            'user_id' => User::factory(),
        ];
    }

    /**
     * ===== TAMBAHAN: State untuk dokumen dengan tahun tertentu =====
     */
    public function year($year): static
    {
        return $this->state(fn (array $attributes) => [
            'uploaded_at' => $this->faker->dateTimeBetween("{$year}-01-01", "{$year}-12-31"),
        ]);
    }

    /**
     * ===== TAMBAHAN: State untuk dokumen tahun ini =====
     */
    public function currentYear(): static
    {
        $currentYear = date('Y');
        return $this->year($currentYear);
    }

    /**
     * ===== TAMBAHAN: State untuk dokumen tahun lalu =====
     */
    public function lastYear(): static
    {
        $lastYear = date('Y') - 1;
        return $this->year($lastYear);
    }

    /**
     * ===== TAMBAHAN: State untuk dokumen 2-3 tahun lalu =====
     */
    public function oldDocuments(): static
    {
        return $this->state(fn (array $attributes) => [
            'uploaded_at' => $this->faker->dateTimeBetween('-3 years', '-2 years'),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_approval' => 'approved',
            'catatan_reviewer' => 'Dokumen telah memenuhi persyaratan',
        ]);
    }

    public function withFile(): static
    {
        return $this->state(fn (array $attributes) => [
            'file_path' => 'documents/' . $this->faker->uuid . '.pdf',
            'file_extension' => 'pdf',
            'original_filename' => $this->faker->words(3, true) . '.pdf',
            'file_size' => $this->faker->numberBetween(100000, 5000000),
            'uploaded_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
        ]);
    }

    public function withoutFile(): static
    {
        return $this->state(fn (array $attributes) => [
            'file_path' => null,
            'file_extension' => null,
            'original_filename' => null,
            'file_size' => null,
            'uploaded_at' => null,
        ]);
    }

    /**
     * ===== TAMBAHAN: State untuk berbagai jenis dokumen akreditasi =====
     */
    public function jenisAkreditasi(): static
    {
        return $this->state(fn (array $attributes) => [
            'jenis_dokumen' => 'akreditasi',
            'nama_dokumen' => $this->faker->randomElement([
                'Dokumen Kurikulum dan Pembelajaran',
                'Laporan Kinerja Program Studi',
                'Data Mahasiswa dan Lulusan',
                'Dokumen Penelitian Dosen',
                'Laporan Pengabdian Masyarakat',
                'Dokumen Kerja Sama',
                'Profil Program Studi',
                'Dokumen Visi Misi',
                'Standar Operasional Prosedur'
            ]),
        ]);
    }
}