<?php
// database/seeders/UserSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
         User::create([
            'nip_nim' => '123456',
            'name' => 'Admin Master',
            'email' => 'siti.juhisa0677@student.unri.ac.id',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'is_default_password' => false,
        ]);

        User::create([
            'nip_nim' => '197404282002121003',
            'name' => 'Feri Candra, S.T., M.T., Ph.D',
            'email' => 'feri@eng.unri.ac.id',
            'password' => Hash::make('123456'),
            'role' => 'koordinator_prodi',
            'is_default_password' => true,
        ]);

        // User Dosen - Dian Ramadhani
        User::create([
            'nip_nim' => '2107113405',
            'name' => 'Ketua Tim Akreditasi',
            'email' => 'ketua.tim@gmail.com',
            'password' => Hash::make('123456'),
            'role' => 'ketua_tim_akreditasi',
            'is_default_password' => true,
        ]);

        User::create([
            'nip_nim' => '198805052020122012',
            'name' => 'Dian Ramadhani, S.T., M.T.',
            'email' => 'dianramadhani@lecturer.unri.ac.id',
            'password' => Hash::make('123456'),
            'role' => 'anggota_tim_akreditasi',
            'is_default_password' => true,
        ]);

    }
}