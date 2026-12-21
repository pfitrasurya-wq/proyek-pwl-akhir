<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menambahkan kolom pendukung pengajuan pembatalan reservasi oleh pelanggan.
 */
class AddCancellationFieldsToReservationsTable extends Migration
{
    public function up()
    {
        $fieldsToAdd = [];

        if (! $this->db->fieldExists('cancellation_status', 'reservations')) {
            $fieldsToAdd['cancellation_status'] = [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'default'    => null,
                'after'      => 'pengajuan',
            ];
        }

        if (! $this->db->fieldExists('cancellation_reason', 'reservations')) {
            $fieldsToAdd['cancellation_reason'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'cancellation_status',
            ];
        }

        if (! $this->db->fieldExists('cancellation_requested_at', 'reservations')) {
            $fieldsToAdd['cancellation_requested_at'] = [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'cancellation_reason',
            ];
        }

        if ($fieldsToAdd !== []) {
            $this->forge->addColumn('reservations', $fieldsToAdd);
        }
    }

    public function down()
    {
        $columnsToDrop = [];

        foreach (['cancellation_requested_at', 'cancellation_reason', 'cancellation_status'] as $column) {
            if ($this->db->fieldExists($column, 'reservations')) {
                $columnsToDrop[] = $column;
            }
        }

        if ($columnsToDrop !== []) {
            $this->forge->dropColumn('reservations', $columnsToDrop);
        }
    }
}
