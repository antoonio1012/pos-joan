<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminRole = Role::where('name', 'admin')->first();
        $karyawanRole = Role::where('name', 'karyawan')->first();

        // Catatan: jangan bcrypt() manual di sini — User::casts() sudah
        // menandai 'password' sebagai 'hashed', jadi Eloquent otomatis
        // meng-hash saat disimpan. Meng-hash manual di sini akan
        // menghasilkan password ter-hash dua kali sehingga login gagal.
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => 'password', // Ganti dengan yang aman di produksi
                'role_id' => $adminRole->id,
            ]
        );

        User::firstOrCreate(
            ['email' => 'karyawan@example.com'],
            [
                'name' => 'Karyawan User',
                'password' => 'password',
                'role_id' => $karyawanRole->id,
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin2@example.com'],
            [
                'name' => 'Admin User 2',
                'password' => 'password',
                'role_id' => $adminRole->id,
            ]
        );

        User::firstOrCreate(
            ['email' => 'karyawan2@example.com'],
            [
                'name' => 'Karyawan User 2',
                'password' => 'password',
                'role_id' => $karyawanRole->id,
            ]
        );
    }
}
