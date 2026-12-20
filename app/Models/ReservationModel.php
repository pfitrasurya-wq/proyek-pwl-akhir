<?php

namespace App\Models;

use CodeIgniter\Model;

class ReservationModel extends Model
{
    protected $table         = 'reservations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'kode', 'user_id', 'room_id', 'tanggal', 'jam_mulai', 'jam_selesai',
        'total_harga', 'opsi_bayar', 'metode_bayar', 'dp_nominal', 'keperluan',
        'status', 'status_bayar', 'batas_bayar', 'jumlah_reschedule', 'pengajuan',
        'pembatalan_oleh', 'refund_nominal', 'catatan_admin',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}
