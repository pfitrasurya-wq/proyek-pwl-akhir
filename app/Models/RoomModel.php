<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomModel extends Model
{
    protected $table         = 'rooms';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['nama_ruangan', 'jenis', 'kapasitas', 'harga_per_jam', 'deskripsi', 'foto', 'status'];
}
