<?php
// database/factories/StandarAkreditasiFactory.php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StandarAkreditasi>
 */
class StandarAkreditasiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $statuses = ['belum_mulai', 'dalam_progress', 'selesai', 'perlu_perbaikan'];
        $categories = ['standar_1', 'standar_2', 'standar_3', 'standar_4', 'standar_5', 'standar_6', 'standar_7', 'standar_8', 'standar_9'];
        
        $progress = $this->faker->numberBetween(0, 100);
        
        // Logic untuk status berdasarkan progress
        if ($progress == 0) {
            $status = 'belum_mulai';
        } elseif ($progress == 100) {
            $status = 'selesai';
        } elseif ($progress < 30) {
            $status = $this->faker->randomElement(['dalam_progress', 'perlu_perbaikan']);
        } else {
            $status = 'dalam_progress';
        }

        return [
            'kode_standar' => $this->faker->unique()->regexify('[A-Z]{3}-[0-9]{3}'),
            'nama_standar' => $this->faker->sentence(6, true),
            'deskripsi' => $this->faker->paragraph(3),
            'kategori' => $this->faker->randomElement($categories),
            'bobot' => $this->faker->numberBetween(10, 100),
            'status' => $status,
            'progress_percentage' => $progress,
            'target_selesai' => $this->faker->dateTimeBetween('now', '+1 year'),
            'dokumen_pendukung' => $this->faker->randomElements([
                'Dokumen Kebijakan.pdf',
                'SOP Standar.docx', 
                'Laporan Evaluasi.xlsx',
                'Manual Prosedur.pdf',
                'Checklist Audit.docx',
                'Form Monitoring.xlsx'
            ], $this->faker->numberBetween(1, 4))
        ];
    }

    /**
     * Indicate that the standard is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'selesai',
            'progress_percentage' => 100,
            'target_selesai' => $this->faker->dateTimeBetween('-6 months', 'now'),
        ]);
    }

    /**
     * Indicate that the standard is in progress.
     */
    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'dalam_progress',
            'progress_percentage' => $this->faker->numberBetween(25, 85),
        ]);
    }

    /**
     * Indicate that the standard needs improvement.
     */
    public function needsImprovement(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'perlu_perbaikan',
            'progress_percentage' => $this->faker->numberBetween(10, 40),
        ]);
    }

    /**
     * Indicate that the standard hasn't started.
     */
    public function notStarted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'belum_mulai',
            'progress_percentage' => 0,
        ]);
    }
}