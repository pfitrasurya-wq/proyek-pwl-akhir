<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run()
    {
        $rooms = [
            [
                'nama_ruangan' => 'Meeting Room A',
                'jenis'        => 'Meeting Room',
                'kapasitas'    => 8,
                'harga_per_jam' => 75000,
                'deskripsi'    => 'Ruangan rapat nyaman untuk tim kecil.',
                'status'       => 'aktif',
            ],
            [
                'nama_ruangan' => 'Event Space Kolektif',
                'jenis'        => 'Event Space',
                'kapasitas'    => 80,
                'harga_per_jam' => 250000,
                'deskripsi'    => 'Ruang acara untuk workshop dan komunitas.',
                'status'       => 'aktif',
            ],
            [
                'nama_ruangan' => 'Podcast Room',
                'jenis'        => 'Podcast Room',
                'kapasitas'    => 4,
                'harga_per_jam' => 100000,
                'deskripsi'    => 'Ruangan rekaman podcast dengan suasana tenang.',
                'status'       => 'aktif',
            ],
        ];

        $roomTable = $this->db->table('rooms');

        foreach ($rooms as $room) {
            $exists = $roomTable->where('nama_ruangan', $room['nama_ruangan'])->countAllResults();

            if ($exists === 0) {
                $roomTable->insert($room);
            }
        }
    }
}
