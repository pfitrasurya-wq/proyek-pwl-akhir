<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\RedirectResponse;
use DateTimeImmutable;
use DateTimeZone;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Controller halaman admin, termasuk ringkasan dashboard dan kelola data pengguna.
 */
class AdminController extends BaseController
{
    private const ROOM_TYPES = [
        'Meeting Room',
        'Event Space',
        'Podcast Room',
        'Office Space',
        'Private Room',
    ];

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

        $pendingCancelBuilder = $db->table('reservations r')
            ->select('r.*, u.nama AS nama_pelanggan, rm.nama_ruangan')
            ->join('users u', 'u.id = r.user_id')
            ->join('rooms rm', 'rm.id = r.room_id')
            ->where('r.status', 'terbooking')
            ->groupStart()
                ->where('r.cancellation_status', 'pending')
                ->orWhere('r.pengajuan', 'batal')
            ->groupEnd();

        $pendingCancelCount = (clone $pendingCancelBuilder)->countAllResults(false);
        $pendingCancellations = $pendingCancelBuilder
            ->orderBy('r.cancellation_requested_at', 'DESC')
            ->orderBy('r.id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return view('admin/dashboard/index', [
            'title'                => 'Dashboard Admin - Kolektif Space',
            'date'                 => $date,
            'dateText'             => $dateText,
            'totalRooms'           => $roomStats['aktif'] + $roomStats['nonaktif'],
            'activeRooms'          => $roomStats['aktif'],
            'inactiveRooms'        => $roomStats['nonaktif'],
            'totalUsers'           => $totalUsers,
            'reservationsToday'    => $reservationsToday,
            'unpaidCount'          => $unpaidCount,
            'unpaidReservations'   => $unpaidReservations,
            'scheduleToday'        => $scheduleToday,
            'pendingCancelCount'   => $pendingCancelCount,
            'pendingCancellations' => $pendingCancellations,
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

    /** Menampilkan daftar ruangan admin dengan pencarian dan filter. */
    public function rooms(): string
    {
        $keyword = trim((string) $this->request->getGet('q'));
        $jenis   = trim((string) $this->request->getGet('jenis'));
        $status  = trim((string) $this->request->getGet('status'));

        $roomModel = new \App\Models\RoomModel();
        $roomModel->select('rooms.*, COUNT(reservations.id) AS reservasi_aktif')
            ->join(
                'reservations',
                "reservations.room_id = rooms.id AND reservations.status IN ('terbooking', 'selesai')",
                'left',
                false,
            )
            ->groupBy('rooms.id');

        if ($keyword !== '') {
            $roomModel->groupStart()
                ->like('rooms.nama_ruangan', $keyword)
                ->orLike('rooms.deskripsi', $keyword)
                ->groupEnd();
        }
        if (in_array($jenis, self::ROOM_TYPES, true)) {
            $roomModel->where('rooms.jenis', $jenis);
        }
        if (in_array($status, ['aktif', 'nonaktif'], true)) {
            $roomModel->where('rooms.status', $status);
        }

        return view('admin/rooms/index', [
            'title'     => 'Data Ruangan - Kolektif Space',
            'rooms'     => $roomModel->orderBy('rooms.id', 'ASC')->findAll(),
            'keyword'   => $keyword,
            'jenis'     => $jenis,
            'status'    => $status,
            'roomTypes' => self::ROOM_TYPES,
        ]);
    }

    /** Menampilkan form tambah atau edit ruangan. */
    public function roomForm(?int $id = null): string
    {
        $room = null;
        if ($id !== null) {
            $room = (new \App\Models\RoomModel())->find($id);
            if ($room === null) {
                throw PageNotFoundException::forPageNotFound('Ruangan tidak ditemukan.');
            }
        }

        return view('admin/rooms/form', [
            'title'     => $room === null ? 'Tambah Ruangan - Kolektif Space' : 'Edit Ruangan - Kolektif Space',
            'room'      => $room,
            'roomTypes' => self::ROOM_TYPES,
        ]);
    }

    /** Menyimpan ruangan baru. */
    public function storeRoom(): RedirectResponse
    {
        $data = $this->roomInput();
        if (! $this->validateRoom($data)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data['foto'] = $this->uploadRoomPhoto();
        (new \App\Models\RoomModel())->insert($data);

        return redirect()->to('/admin/rooms')->with('success', 'Ruangan berhasil ditambahkan.');
    }

    /** Memperbarui ruangan yang sudah ada. */
    public function updateRoom(int $id): RedirectResponse
    {
        $roomModel = new \App\Models\RoomModel();
        $room = $roomModel->find($id);
        if ($room === null) {
            throw PageNotFoundException::forPageNotFound('Ruangan tidak ditemukan.');
        }

        $data = $this->roomInput();
        if (! $this->validateRoom($data)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $newPhoto = $this->uploadRoomPhoto();
        $data['foto'] = $newPhoto ?? $room['foto'];
        $roomModel->update($id, $data);

        return redirect()->to('/admin/rooms')->with('success', 'Data ruangan berhasil diperbarui.');
    }

    /** Mengaktifkan atau menonaktifkan ruangan. */
    public function toggleRoomStatus(int $id): RedirectResponse
    {
        $roomModel = new \App\Models\RoomModel();
        $room = $roomModel->find($id);
        if ($room === null) {
            throw PageNotFoundException::forPageNotFound('Ruangan tidak ditemukan.');
        }

        $newStatus = $room['status'] === 'aktif' ? 'nonaktif' : 'aktif';
        $roomModel->update($id, ['status' => $newStatus]);

        return redirect()->to('/admin/rooms')->with('success', 'Status ruangan berhasil diubah.');
    }

    /** Menghapus ruangan jika tidak memiliki reservasi aktif. */
    public function deleteRoom(int $id): RedirectResponse
    {
        $roomModel = new \App\Models\RoomModel();
        $room = $roomModel->find($id);
        if ($room === null) {
            return redirect()->to('/admin/rooms')->with('error', 'Ruangan tidak ditemukan.');
        }

        $activeReservations = (new \App\Models\ReservationModel())
            ->where('room_id', $id)
            ->whereIn('status', ['terbooking', 'selesai'])
            ->countAllResults();

        if ($activeReservations > 0) {
            return redirect()->to('/admin/rooms')
                ->with('error', 'Ruangan tidak dapat dihapus karena masih memiliki reservasi aktif.');
        }

        $roomModel->delete($id);

        return redirect()->to('/admin/rooms')->with('success', 'Ruangan berhasil dihapus.');
    }

    /** Menampilkan seluruh reservasi untuk dikelola admin. */
    public function reservations(): string
    {
        $keyword       = trim((string) $this->request->getGet('q'));
        $status        = trim((string) $this->request->getGet('status'));
        $statusPayment = trim((string) $this->request->getGet('status_bayar'));
        $tanggal       = trim((string) $this->request->getGet('tanggal'));
        $pengajuan     = trim((string) $this->request->getGet('pengajuan'));

        $db = db_connect();
        $pendingCancelCount = $db->table('reservations r')
            ->where('r.status', 'terbooking')
            ->groupStart()
                ->where('r.cancellation_status', 'pending')
                ->orWhere('r.pengajuan', 'batal')
            ->groupEnd()
            ->countAllResults();

        $query = $db->table('reservations r')
            ->select('r.*, u.nama AS nama_pelanggan, u.no_hp, rm.nama_ruangan')
            ->join('users u', 'u.id = r.user_id')
            ->join('rooms rm', 'rm.id = r.room_id');

        if ($keyword !== '') {
            $query->groupStart()
                ->like('r.kode', $keyword)
                ->orLike('u.nama', $keyword)
                ->groupEnd();
        }
        if (in_array($status, ['terbooking', 'selesai', 'dibatalkan'], true)) {
            $query->where('r.status', $status);
        }
        if (in_array($statusPayment, ['menunggu_pembayaran', 'dp_dibayar', 'lunas'], true)) {
            $query->where('r.status_bayar', $statusPayment);
        }
        if ($tanggal !== '') {
            $query->where('r.tanggal', $tanggal);
        }
        if ($pengajuan === 'batal') {
            $query->where('r.status', 'terbooking')
                ->groupStart()
                    ->where('r.cancellation_status', 'pending')
                    ->orWhere('r.pengajuan', 'batal')
                ->groupEnd();
        }

        $reservations = $query
            ->orderBy("CASE WHEN r.status = 'terbooking' AND (r.cancellation_status = 'pending' OR r.pengajuan = 'batal') THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('r.tanggal', 'DESC')
            ->orderBy('r.jam_mulai', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/reservations/index', [
            'title'              => 'Data Reservasi - Kolektif Space',
            'reservations'       => $reservations,
            'keyword'            => $keyword,
            'status'             => $status,
            'statusPayment'      => $statusPayment,
            'tanggal'            => $tanggal,
            'pengajuan'          => $pengajuan,
            'pendingCancelCount' => $pendingCancelCount,
        ]);
    }

    /** Menampilkan kartu detail reservasi admin. */
    public function reservationDetail(int $id): string
    {
        $reservation = db_connect()->table('reservations r')
            ->select('r.*, u.nama AS nama_pelanggan, u.email, u.no_hp, rm.nama_ruangan')
            ->join('users u', 'u.id = r.user_id')
            ->join('rooms rm', 'rm.id = r.room_id')
            ->where('r.id', $id)
            ->get()
            ->getRowArray();

        if ($reservation === null) {
            throw PageNotFoundException::forPageNotFound('Reservasi tidak ditemukan.');
        }

        $payments = (new \App\Models\PaymentModel())
            ->where('reservation_id', $id)
            ->where('status', 'berhasil')
            ->findAll();
        $paid = 0.0;
        foreach ($payments as $payment) {
            $paid += (float) $payment['jumlah'];
        }
        if ($reservation['status_bayar'] === 'lunas') {
            $paid = max($paid, (float) $reservation['total_harga']);
        } elseif ($reservation['status_bayar'] === 'dp_dibayar') {
            $paid = max($paid, (float) $reservation['dp_nominal']);
        }

        $reservationModel = new \App\Models\ReservationModel();
        $isPendingCancel  = $reservationModel->isCancellationPending($reservation) && $reservation['status'] === 'terbooking';
        $refundGuide      = $reservationModel->calculateSuggestedRefund($reservation, $paid, 'pelanggan');

        return view('admin/reservations/detail', [
            'title'           => 'Detail Reservasi - Kolektif Space',
            'reservation'     => $reservation,
            'paid'            => $paid,
            'remaining'       => max(0, (float) $reservation['total_harga'] - $paid),
            'isPendingCancel' => $isPendingCancel,
            'refundGuide'     => $refundGuide,
        ]);
    }

    /** Menyetujui atau memproses pembatalan reservasi oleh admin (membuka kembali jadwal). */
    public function approveCancellation(int $id): RedirectResponse
    {
        $reservationModel = new \App\Models\ReservationModel();
        $reservation      = $reservationModel->find($id);

        if ($reservation === null) {
            return redirect()->to('/admin/reservations')
                ->with('error', 'Reservasi tidak ditemukan.');
        }

        if (($reservation['status'] ?? '') !== 'terbooking') {
            return redirect()->to('/admin/reservations/' . $id)
                ->with('error', 'Hanya reservasi berstatus Dibooking yang dapat dibatalkan.');
        }

        $pembatalanOleh = trim((string) $this->request->getPost('pembatalan_oleh'));
        if (! in_array($pembatalanOleh, ['pelanggan', 'no_show', 'kolektif'], true)) {
            return redirect()->to('/admin/reservations/' . $id . '#pembatalan-reservasi')
                ->withInput()
                ->with('error', 'Pilih penyebab pembatalan.');
        }

        $refundRaw = trim((string) $this->request->getPost('refund_nominal'));
        if ($refundRaw === '') {
            $refundNominal = 0.0;
        } elseif (! is_numeric($refundRaw)) {
            return redirect()->to('/admin/reservations/' . $id . '#pembatalan-reservasi')
                ->withInput()
                ->with('error', 'Nominal refund tidak valid atau melebihi total harga reservasi.');
        } else {
            $refundNominal = (float) $refundRaw;
        }

        if ($refundNominal < 0 || $refundNominal > (float) $reservation['total_harga']) {
            return redirect()->to('/admin/reservations/' . $id . '#pembatalan-reservasi')
                ->withInput()
                ->with('error', 'Nominal refund tidak valid atau melebihi total harga reservasi.');
        }

        $catatanAdmin = trim((string) $this->request->getPost('catatan_admin'));
        if (mb_strlen($catatanAdmin) > 255) {
            return redirect()->to('/admin/reservations/' . $id . '#pembatalan-reservasi')
                ->withInput()
                ->with('error', 'Catatan admin maksimal 255 karakter.');
        }

        $reservationModel->update($id, [
            'status'              => 'dibatalkan',
            'pengajuan'           => null,
            'cancellation_status' => 'approved',
            'pembatalan_oleh'     => $pembatalanOleh,
            'refund_nominal'      => round($refundNominal, 2),
            'catatan_admin'       => $catatanAdmin !== '' ? $catatanAdmin : null,
        ]);

        return redirect()->to('/admin/reservations/' . $id)
            ->with('success', 'Pembatalan reservasi disetujui. Status berubah menjadi Dibatalkan dan jadwal ruangan telah dibuka kembali.');
    }

    /** Menolak pengajuan pembatalan pelanggan (status tetap Dibooking & jadwal tetap terkunci). */
    public function rejectCancellation(int $id): RedirectResponse
    {
        $reservationModel = new \App\Models\ReservationModel();
        $reservation      = $reservationModel->find($id);

        if ($reservation === null) {
            return redirect()->to('/admin/reservations')
                ->with('error', 'Reservasi tidak ditemukan.');
        }

        if (($reservation['status'] ?? '') !== 'terbooking' || ! $reservationModel->isCancellationPending($reservation)) {
            return redirect()->to('/admin/reservations/' . $id)
                ->with('error', 'Tidak ada pengajuan pembatalan yang sedang menunggu untuk reservasi ini.');
        }

        $catatanAdmin = trim((string) $this->request->getPost('catatan_admin'));
        if (mb_strlen($catatanAdmin) > 255) {
            return redirect()->to('/admin/reservations/' . $id . '#pembatalan-reservasi')
                ->withInput()
                ->with('error', 'Catatan admin maksimal 255 karakter.');
        }

        $reservationModel->update($id, [
            'pengajuan'           => null,
            'cancellation_status' => 'rejected',
            'catatan_admin'       => $catatanAdmin !== '' ? $catatanAdmin : null,
        ]);

        return redirect()->to('/admin/reservations/' . $id)
            ->with('success', 'Pengajuan pembatalan ditolak. Reservasi tetap berstatus Dibooking dan jadwal tetap terkunci.');
    }

    /** Menghapus reservasi dari daftar admin, tanpa memproses pembatalan. */
    public function deleteReservation(int $id): RedirectResponse
    {
        $reservationModel = new \App\Models\ReservationModel();
        if ($reservationModel->find($id) === null) {
            return redirect()->to('/admin/reservations')->with('error', 'Reservasi tidak ditemukan.');
        }

        $reservationModel->delete($id);

        return redirect()->to('/admin/reservations')->with('success', 'Reservasi berhasil dihapus dari daftar admin.');
    }

    private function roomInput(): array
    {
        return [
            'nama_ruangan'  => trim((string) $this->request->getPost('nama_ruangan')),
            'jenis'         => trim((string) $this->request->getPost('jenis')),
            'status'        => trim((string) ($this->request->getPost('status') ?: 'aktif')),
            'kapasitas'     => (int) $this->request->getPost('kapasitas'),
            'harga_per_jam' => (float) $this->request->getPost('harga_per_jam'),
            'deskripsi'     => trim((string) $this->request->getPost('deskripsi')),
        ];
    }

    private function validateRoom(array $data): bool
    {
        return $this->validateData($data, [
            'nama_ruangan'  => 'required|min_length[3]|max_length[100]',
            'jenis'         => 'required|in_list[' . implode(',', self::ROOM_TYPES) . ']',
            'status'        => 'required|in_list[aktif,nonaktif]',
            'kapasitas'     => 'required|is_natural_no_zero',
            'harga_per_jam' => 'required|decimal|greater_than_equal_to[0]',
            'deskripsi'     => 'permit_empty|max_length[1000]',
        ], [
            'nama_ruangan' => [
                'required'   => 'Nama ruangan wajib diisi.',
                'min_length' => 'Nama ruangan minimal 3 karakter.',
            ],
            'jenis' => ['required' => 'Jenis ruangan wajib dipilih.', 'in_list' => 'Jenis ruangan tidak valid.'],
            'status' => ['required' => 'Status ruangan wajib dipilih.', 'in_list' => 'Status ruangan tidak valid.'],
            'kapasitas' => ['required' => 'Kapasitas wajib diisi.', 'is_natural_no_zero' => 'Kapasitas harus lebih dari 0.'],
            'harga_per_jam' => ['required' => 'Harga per jam wajib diisi.', 'decimal' => 'Harga harus berupa angka.', 'greater_than_equal_to' => 'Harga tidak boleh negatif.'],
        ]);
    }

    private function uploadRoomPhoto(): ?string
    {
        $file = $this->request->getFile('foto');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }

        $directory = FCPATH . 'uploads/rooms';
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $fileName = $file->getRandomName();
        $file->move($directory, $fileName);

        return 'uploads/rooms/' . $fileName;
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
