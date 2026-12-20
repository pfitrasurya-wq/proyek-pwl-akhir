<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\RedirectResponse;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Controller halaman admin, termasuk ringkasan dashboard dan kelola data pengguna.
 */
class AdminController extends BaseController
{
    /** Menampilkan ringkasan operasional admin. */
    public function index(): string
    {
        $db       = db_connect();
        $today    = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $date     = $today->format('Y-m-d');
        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $dateText = $today->format('d') . ' ' . $monthNames[(int) $today->format('n')] . ' ' . $today->format('Y');

        $roomCounts = $db->table('rooms')
            ->select('status, COUNT(*) AS total', false)
            ->groupBy('status')
            ->get()
            ->getResultArray();

        $roomStats = ['aktif' => 0, 'nonaktif' => 0];
        foreach ($roomCounts as $roomCount) {
            $roomStats[$roomCount['status']] = (int) $roomCount['total'];
        }

        $totalUsers = $db->table('users')
            ->where('role', 'pelanggan')
            ->countAllResults();

        $reservationsToday = $db->table('reservations')
            ->where('tanggal', $date)
            ->countAllResults();

        $unpaidReservations = $db->table('reservations r')
            ->select('r.*, u.nama AS nama_pelanggan, rm.nama_ruangan')
            ->join('users u', 'u.id = r.user_id')
            ->join('rooms rm', 'rm.id = r.room_id')
            ->where('r.status_bayar', 'dp_dibayar')
            ->orderBy('r.tanggal', 'ASC')
            ->orderBy('r.jam_mulai', 'ASC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $unpaidCount = $db->table('reservations')
            ->where('status_bayar', 'dp_dibayar')
            ->countAllResults();

        $scheduleToday = $db->table('reservations r')
            ->select('r.*, u.nama AS nama_pelanggan, rm.nama_ruangan')
            ->join('users u', 'u.id = r.user_id')
            ->join('rooms rm', 'rm.id = r.room_id')
            ->where('r.tanggal', $date)
            ->orderBy('r.jam_mulai', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/dashboard/index', [
            'title'               => 'Dashboard Admin - Kolektif Space',
            'date'                => $date,
            'dateText'            => $dateText,
            'totalRooms'          => $roomStats['aktif'] + $roomStats['nonaktif'],
            'activeRooms'         => $roomStats['aktif'],
            'inactiveRooms'       => $roomStats['nonaktif'],
            'totalUsers'          => $totalUsers,
            'reservationsToday'   => $reservationsToday,
            'unpaidCount'         => $unpaidCount,
            'unpaidReservations'  => $unpaidReservations,
            'scheduleToday'       => $scheduleToday,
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
