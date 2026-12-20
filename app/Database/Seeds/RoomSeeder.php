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
                'kapasitas'    => 10,
                'harga_per_jam' => 100000,
                'deskripsi'    => 'Meja rapat kapasitas 10 orang, proyektor, dan papan tulis.',
                'status'       => 'aktif',
            ],
            [
                'nama_ruangan' => 'Aula Collaboration',
                'jenis'        => 'Event Space',
                'kapasitas'    => 60,
                'harga_per_jam' => 350000,
                'deskripsi'    => 'Area luas untuk workshop, seminar komunikasi, dan talkshow.',
                'status'       => 'aktif',
            ],
            [
                'nama_ruangan' => 'Studio Suara',
                'jenis'        => 'Podcast Room',
                'kapasitas'    => 4,
                'harga_per_jam' => 150000,
                'deskripsi'    => 'Ruangan kedap suara untuk rekaman podcast audio.',
                'status'       => 'aktif',
            ],
            [
                'nama_ruangan' => 'Ruang Fokus A',
                'jenis'        => 'Office Space',
                'kapasitas'    => 6,
                'harga_per_jam' => 120000,
                'deskripsi'    => 'Ruangan kerja tim tertutup, dengan meja kerja dan koneksi internet cepat.',
                'status'       => 'aktif',
            ],
            [
                'nama_ruangan' => 'Ruang Privat B',
                'jenis'        => 'Private Room',
                'kapasitas'    => 2,
                'harga_per_jam' => 75000,
                'deskripsi'    => 'Ruangan privat tenang untuk panggilan bisnis, wawancara, atau konsultasi.',
                'status'       => 'aktif',
            ],
        ];

        $roomTable = $this->db->table('rooms');

        foreach ($rooms as $room) {
            $exists = $roomTable->where('nama_ruangan', $room['nama_ruangan'])->countAllResults();

            if ($exists > 0) {
                $roomTable->where('nama_ruangan', $room['nama_ruangan'])->update($room);
            } else {
                $roomTable->insert($room);
            }
        }

        // Nonaktifkan data ruangan lama agar daftar pelanggan menampilkan lima contoh aktif.
        $roomTable->whereIn('nama_ruangan', [
            'Event Space Kolektif',
            'Podcast Room',
        ])->update(['status' => 'nonaktif']);
    }
}
