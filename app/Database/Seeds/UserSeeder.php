<?php

namespace App\Database\Seeds;

use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

/**
 * Seeder untuk mengisi akun awal admin dan pelanggan contoh.
 */
class UserSeeder extends Seeder
{
    public function run()
    {
        $userModel = new UserModel();

        $daftarAkun = [
            [
                'nama'     => 'Admin Kolektif',
                'email'    => 'admin@kolektif.com',
                'no_hp'    => '081200000001',
                'password' => password_hash('admin123', PASSWORD_DEFAULT),
                'role'     => 'admin',
                'status'   => 'aktif',
            ],
            [
                'nama'     => 'Rina',
                'email'    => 'rina@email.com',
                'no_hp'    => '081234567890',
                'password' => password_hash('password123', PASSWORD_DEFAULT),
                'role'     => 'pelanggan',
                'status'   => 'aktif',
            ],
        ];

        // Simpan hanya jika email belum terdaftar agar aman dijalankan ulang
        foreach ($daftarAkun as $akun) {
            if ($userModel->findByEmail($akun['email']) === null) {
                $userModel->insert($akun);
            }
        }
    }
}
