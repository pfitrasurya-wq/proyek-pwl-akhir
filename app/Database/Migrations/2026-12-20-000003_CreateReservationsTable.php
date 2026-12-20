<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Membuat tabel reservasi dan aturan pembayaran/reschedule-nya.
 */
class CreateReservationsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'kode' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'room_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'tanggal' => [
                'type' => 'DATE',
            ],
            'jam_mulai' => [
                'type' => 'TIME',
            ],
            'jam_selesai' => [
                'type' => 'TIME',
            ],
            'total_harga' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'unsigned'   => true,
            ],
            'opsi_bayar' => [
                'type'       => 'ENUM',
                'constraint' => ['dp', 'lunas'],
            ],
            'metode_bayar' => [
                'type'       => 'ENUM',
                'constraint' => ['online', 'di_tempat'],
            ],
            'dp_nominal' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'unsigned'   => true,
                'default'    => 0,
            ],
            'keperluan' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['terbooking', 'selesai', 'dibatalkan'],
                'default'    => 'terbooking',
            ],
            'status_bayar' => [
                'type'       => 'ENUM',
                'constraint' => ['menunggu_pembayaran', 'dp_dibayar', 'lunas'],
                'default'    => 'menunggu_pembayaran',
            ],
            'batas_bayar' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'jumlah_reschedule' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'pengajuan' => [
                'type'       => 'ENUM',
                'constraint' => ['batal', 'reschedule'],
                'null'       => true,
            ],
            'pembatalan_oleh' => [
                'type'       => 'ENUM',
                'constraint' => ['pelanggan', 'no_show', 'kolektif'],
                'null'       => true,
            ],
            'refund_nominal' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'unsigned'   => true,
                'default'    => 0,
            ],
            'catatan_admin' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kode');
        $this->forge->addKey(['room_id', 'tanggal']);
        $this->forge->addKey(['user_id', 'tanggal']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('room_id', 'rooms', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('reservations');
    }

    public function down()
    {
        $this->forge->dropTable('reservations');
    }
}
