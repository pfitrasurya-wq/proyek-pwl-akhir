<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model untuk mengelola data pengguna pada tabel users.
 */
class UserModel extends Model
{
    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['nama', 'email', 'no_hp', 'password', 'role', 'status'];

    // Mengisi kolom created_at secara otomatis saat data baru disimpan
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    /**
     * Mencari satu data pengguna berdasarkan alamat email.
     */
    public function findByEmail(string $email): ?array
    {
        return $this->where('email', $email)->first();
    }
}
