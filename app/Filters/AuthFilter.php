<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter untuk memastikan pengguna sudah login sebelum mengakses halaman tertentu.
 * Mendukung argumen role opsional, contoh: ['filter' => 'auth:pelanggan'].
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Jika belum login, arahkan kembali ke halaman login
        if (! session()->get('is_logged_in')) {
            return redirect()->to('/login')
                ->with('error', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        }

        // Jika filter menyertakan daftar role yang diizinkan, periksa kecocokan role
        if (! empty($arguments)) {
            $role = (string) session()->get('role');

            if (! in_array($role, $arguments, true)) {
                if ($role === 'admin') {
                    return redirect()->to('/admin/dashboard')
                        ->with('error', 'Halaman tersebut khusus untuk pelanggan.');
                }

                return redirect()->to('/dashboard')
                    ->with('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada tindakan tambahan setelah controller dijalankan
    }
}
