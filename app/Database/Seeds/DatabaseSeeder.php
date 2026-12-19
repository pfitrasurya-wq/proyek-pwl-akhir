<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder utama untuk menjalankan seluruh seeder aplikasi secara berurutan.
 * Jalankan dengan perintah: php spark db:seed DatabaseSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call('UserSeeder');

        // Tambahkan pemanggilan seeder modul lain di sini saat sudah tersedia:
        // $this->call('RoomSeeder');
    }
}
