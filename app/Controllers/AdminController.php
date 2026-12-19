<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Controller halaman admin, termasuk ringkasan dashboard dan kelola data pengguna.
 */
class AdminController extends BaseController
{
    /**
     * Menampilkan dashboard admin beserta ringkasan jumlah pengguna.
     */
    public function index(): string
    {
        $userModel = new UserModel();

        $totalUsers     = $userModel->countAllResults();
        $totalPelanggan = $userModel->where('role', 'pelanggan')->countAllResults();
        $totalAdmin     = $userModel->where('role', 'admin')->countAllResults();

        return view('admin/dashboard/index', [
            'title'          => 'Dashboard Admin - Kolektif Space',
            'totalUsers'     => $totalUsers,
            'totalPelanggan' => $totalPelanggan,
            'totalAdmin'     => $totalAdmin,
        ]);
    }

    /**
     * Menampilkan daftar seluruh pengguna dengan dukungan pencarian dan filter role.
     */
    public function users(): string
    {
        $keyword    = trim((string) $this->request->getGet('q'));
        $roleFilter = trim((string) $this->request->getGet('role'));

        $userModel = new UserModel();

        if ($keyword !== '') {
            $userModel->groupStart()
                ->like('nama', $keyword)
                ->orLike('email', $keyword)
                ->groupEnd();
        }

        if (in_array($roleFilter, ['admin', 'pelanggan'], true)) {
            $userModel->where('role', $roleFilter);
        }

        $users = $userModel->orderBy('id', 'DESC')->findAll();

        return view('admin/users/index', [
            'title'      => 'Data Pengguna - Kolektif Space',
            'users'      => $users,
            'keyword'    => $keyword,
            'roleFilter' => $roleFilter,
        ]);
    }

    /**
     * Menghapus data pengguna pelanggan berdasarkan ID.
     */
    public function deleteUser(int $id): RedirectResponse
    {
        $userModel = new UserModel();
        $user      = $userModel->find($id);

        if ($user === null) {
            return redirect()->to('/admin/users')
                ->with('error', 'Data pengguna tidak ditemukan.');
        }

        // Cegah admin menghapus akunnya sendiri
        if ((int) $user['id'] === (int) session()->get('user_id')) {
            return redirect()->to('/admin/users')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        // Cegah penghapusan akun admin lain melalui halaman ini
        if ($user['role'] === 'admin') {
            return redirect()->to('/admin/users')
                ->with('error', 'Akun admin tidak dapat dihapus melalui halaman ini.');
        }

        try {
            $userModel->delete($id);
        } catch (DatabaseException $e) {
            return redirect()->to('/admin/users')
                ->with('error', 'Pengguna tidak dapat dihapus karena masih memiliki data terkait.');
        }

        return redirect()->to('/admin/users')
            ->with('success', 'Data pengguna berhasil dihapus.');
    }
}
