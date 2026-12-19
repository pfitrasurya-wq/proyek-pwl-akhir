<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Controller untuk menangani proses registrasi, login, dan logout pengguna.
 */
class AuthController extends BaseController
{
    /**
     * Mengarahkan pengguna ke halaman utama sesuai role masing-masing.
     */
    private function redirectByRole(string $role): RedirectResponse
    {
        if ($role === 'admin') {
            return redirect()->to('/admin/dashboard');
        }

        return redirect()->to('/dashboard');
    }

    /**
     * Menampilkan halaman login.
     */
    public function login(): string|RedirectResponse
    {
        if (session()->get('is_logged_in')) {
            return $this->redirectByRole((string) session()->get('role'));
        }

        return view('auth/login');
    }

    /**
     * Memproses autentikasi login pengguna.
     */
    public function processLogin(): RedirectResponse
    {
        // Validasi input email dan password
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required',
        ];

        $messages = [
            'email' => [
                'required'    => 'Email wajib diisi.',
                'valid_email' => 'Format email tidak valid.',
            ],
            'password' => [
                'required' => 'Password wajib diisi.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        // Cari data pengguna berdasarkan email
        $userModel = new UserModel();
        $user      = $userModel->findByEmail($email);

        // Periksa apakah email ditemukan dan password cocok dengan hash di database
        if ($user === null || ! password_verify($password, $user['password'])) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Email atau password salah.');
        }

        // Pastikan akun berstatus aktif
        if ($user['status'] !== 'aktif') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Akun Anda sedang tidak aktif. Silakan hubungi admin.');
        }

        // Regenerasi ID session demi keamanan lalu simpan data pengguna tanpa password
        session()->regenerate();
        session()->set([
            'user_id'      => $user['id'],
            'nama'         => $user['nama'],
            'email'        => $user['email'],
            'role'         => $user['role'],
            'is_logged_in' => true,
        ]);

        return $this->redirectByRole($user['role'])
            ->with('success', 'Login berhasil! Selamat datang, ' . $user['nama'] . '.');
    }

    /**
     * Menampilkan halaman registrasi pelanggan.
     */
    public function register(): string|RedirectResponse
    {
        if (session()->get('is_logged_in')) {
            return $this->redirectByRole((string) session()->get('role'));
        }

        return view('auth/register');
    }

    /**
     * Memproses pendaftaran akun pelanggan baru.
     */
    public function processRegister(): RedirectResponse
    {
        $data = [
            'nama'                => trim((string) $this->request->getPost('nama')),
            'email'               => strtolower(trim((string) $this->request->getPost('email'))),
            'no_hp'               => trim((string) $this->request->getPost('no_hp')),
            'password'            => (string) $this->request->getPost('password'),
            'konfirmasi_password' => (string) $this->request->getPost('konfirmasi_password'),
        ];

        // Validasi seluruh input registrasi
        $rules = [
            'nama'                => 'required|min_length[3]|max_length[100]',
            'email'               => 'required|valid_email|max_length[100]|is_unique[users.email]',
            'no_hp'               => 'required|numeric|min_length[10]|max_length[15]',
            'password'            => 'required|min_length[8]',
            'konfirmasi_password' => 'required|matches[password]',
        ];

        $messages = [
            'nama' => [
                'required'   => 'Nama lengkap wajib diisi.',
                'min_length' => 'Nama lengkap minimal 3 karakter.',
                'max_length' => 'Nama lengkap maksimal 100 karakter.',
            ],
            'email' => [
                'required'    => 'Email wajib diisi.',
                'valid_email' => 'Format email tidak valid.',
                'max_length'  => 'Email maksimal 100 karakter.',
                'is_unique'   => 'Email sudah terdaftar. Gunakan email lain.',
            ],
            'no_hp' => [
                'required'   => 'Nomor HP wajib diisi.',
                'numeric'    => 'Nomor HP hanya boleh berisi angka.',
                'min_length' => 'Nomor HP minimal 10 digit.',
                'max_length' => 'Nomor HP maksimal 15 digit.',
            ],
            'password' => [
                'required'   => 'Password wajib diisi.',
                'min_length' => 'Password minimal 8 karakter.',
            ],
            'konfirmasi_password' => [
                'required' => 'Konfirmasi password wajib diisi.',
                'matches'  => 'Konfirmasi password tidak cocok dengan password.',
            ],
        ];

        if (! $this->validateData($data, $rules, $messages)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        // Simpan pengguna baru; role pelanggan dan status aktif ditetapkan sistem
        $userModel = new UserModel();
        $berhasil  = $userModel->insert([
            'nama'     => $data['nama'],
            'email'    => $data['email'],
            'no_hp'    => $data['no_hp'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role'     => 'pelanggan',
            'status'   => 'aktif',
        ]);

        if (! $berhasil) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Registrasi gagal. Silakan coba lagi.');
        }

        return redirect()->to('/login')
            ->with('success', 'Registrasi berhasil! Silakan login menggunakan akun Anda.');
    }

    /**
     * Menghapus session pengguna dan mengarahkan kembali ke halaman login.
     */
    public function logout(): RedirectResponse
    {
        // Hapus data session pengguna dan hancurkan session aktif
        session()->remove(['user_id', 'nama', 'email', 'role', 'is_logged_in']);
        session()->destroy();

        // Mulai session baru yang kosong di lingkungan web agar flashdata logout bisa ditampilkan
        if (session_status() === PHP_SESSION_NONE && ENVIRONMENT !== 'testing') {
            session_start();
        }

        return redirect()->to('/login')
            ->with('success', 'Anda berhasil logout.');
    }
}
