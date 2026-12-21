<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Mengisi foto demo berdasarkan jenis ruangan.
 * Foto yang sudah diunggah admin tidak ditimpa saat seeder dijalankan ulang.
 */
class RoomImageSeeder extends Seeder
{
    private array $images = [
        'Meeting Room' => 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=900&q=80',
        'Event Space'  => 'https://images.unsplash.com/photo-1517502884422-41eaead166d4?auto=format&fit=crop&w=900&q=80',
        'Podcast Room' => 'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?auto=format&fit=crop&w=900&q=80',
        'Office Space' => 'https://images.unsplash.com/photo-1497366811353-6870744d04b2?auto=format&fit=crop&w=900&q=80',
        'Private Room' => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=900&q=80',
    ];

    public function run()
    {
        $roomTable = $this->db->table('rooms');

        foreach ($this->images as $jenis => $imageUrl) {
            $rooms = $roomTable
                ->where('jenis', $jenis)
                ->where('foto IS NULL', null, false)
                ->get()
                ->getResultArray();

            foreach ($rooms as $room) {
                $roomTable->where('id', $room['id'])->update(['foto' => $imageUrl]);
            }
        }
    }
}
