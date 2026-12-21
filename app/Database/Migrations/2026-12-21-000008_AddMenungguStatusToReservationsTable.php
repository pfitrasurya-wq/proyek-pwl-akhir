<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menambahkan status 'menunggu' untuk reservasi Bayar di Tempat yang belum dibayar di kasir
 * sehingga jadwal belum terkunci (siapa cepat bayar dia dapat).
 */
class AddMenungguStatusToReservationsTable extends Migration
{
    public function up()
    {
        if ($this->db->DBDriver === 'MySQLi') {
            $this->db->query(
                "ALTER TABLE `reservations` MODIFY COLUMN `status` ENUM('menunggu','terbooking','selesai','dibatalkan') NOT NULL DEFAULT 'terbooking'"
            );
        }
    }

    public function down()
    {
        if ($this->db->DBDriver === 'MySQLi') {
            $this->db->query("UPDATE `reservations` SET `status` = 'dibatalkan' WHERE `status` = 'menunggu'");
            $this->db->query(
                "ALTER TABLE `reservations` MODIFY COLUMN `status` ENUM('terbooking','selesai','dibatalkan') NOT NULL DEFAULT 'terbooking'"
            );
        }
    }
}
