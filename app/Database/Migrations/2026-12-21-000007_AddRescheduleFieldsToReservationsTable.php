<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menambahkan kolom pendukung pengajuan perubahan jadwal (reschedule) oleh pelanggan.
 */
class AddRescheduleFieldsToReservationsTable extends Migration
{
    public function up()
    {
        $fieldsToAdd = [];

        if (! $this->db->fieldExists('reschedule_status', 'reservations')) {
            $fieldsToAdd['reschedule_status'] = [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'default'    => null,
                'after'      => 'cancellation_requested_at',
            ];
        }

        if (! $this->db->fieldExists('reschedule_tanggal', 'reservations')) {
            $fieldsToAdd['reschedule_tanggal'] = [
                'type'  => 'DATE',
                'null'  => true,
                'after' => 'reschedule_status',
            ];
        }

        if (! $this->db->fieldExists('reschedule_jam_mulai', 'reservations')) {
            $fieldsToAdd['reschedule_jam_mulai'] = [
                'type'  => 'TIME',
                'null'  => true,
                'after' => 'reschedule_tanggal',
            ];
        }

        if (! $this->db->fieldExists('reschedule_jam_selesai', 'reservations')) {
            $fieldsToAdd['reschedule_jam_selesai'] = [
                'type'  => 'TIME',
                'null'  => true,
                'after' => 'reschedule_jam_mulai',
            ];
        }

        if (! $this->db->fieldExists('reschedule_reason', 'reservations')) {
            $fieldsToAdd['reschedule_reason'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'reschedule_jam_selesai',
            ];
        }

        if (! $this->db->fieldExists('reschedule_requested_at', 'reservations')) {
            $fieldsToAdd['reschedule_requested_at'] = [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'reschedule_reason',
            ];
        }

        if ($fieldsToAdd !== []) {
            $this->forge->addColumn('reservations', $fieldsToAdd);
        }
    }

    public function down()
    {
        $columnsToDrop = [];

        foreach ([
            'reschedule_requested_at',
            'reschedule_reason',
            'reschedule_jam_selesai',
            'reschedule_jam_mulai',
            'reschedule_tanggal',
            'reschedule_status',
        ] as $column) {
            if ($this->db->fieldExists($column, 'reservations')) {
                $columnsToDrop[] = $column;
            }
        }

        if ($columnsToDrop !== []) {
            $this->forge->dropColumn('reservations', $columnsToDrop);
        }
    }
}
