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
        $this->call('RoomSeeder');
        $this->call('RoomImageSeeder');
    }
}
