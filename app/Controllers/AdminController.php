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
        (new \App\Models\ReservationModel())->expireOverduePayments();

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
            ->where('r.status !=', 'dibatalkan')
            ->groupStart()
                ->where('r.status_bayar', 'dp_dibayar')
                ->orGroupStart()
                    ->where('r.metode_bayar', 'di_tempat')
                    ->where('r.status_bayar', 'menunggu_pembayaran')
                ->groupEnd()
            ->groupEnd()
            ->orderBy('r.tanggal', 'ASC')
            ->orderBy('r.jam_mulai', 'ASC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $unpaidCount = $db->table('reservations')
            ->where('status !=', 'dibatalkan')
            ->groupStart()
                ->where('status_bayar', 'dp_dibayar')
                ->orGroupStart()
                    ->where('metode_bayar', 'di_tempat')
                    ->where('status_bayar', 'menunggu_pembayaran')
                ->groupEnd()
            ->groupEnd()
            ->countAllResults();

        $scheduleToday = $db->table('reservations r')
            ->select('r.*, u.nama AS nama_pelanggan, rm.nama_ruangan')
            ->join('users u', 'u.id = r.user_id')
            ->join('rooms rm', 'rm.id = r.room_id')
            ->where('r.tanggal', $date)
            ->orderBy('r.jam_mulai', 'ASC')
            ->get()
            ->getResultArray();

        $pendingCancelCount = $db->table('reservations r')
            ->where('r.status', 'terbooking')
            ->groupStart()
                ->where('r.cancellation_status', 'pending')
                ->orWhere('r.pengajuan', 'batal')
            ->groupEnd()
            ->countAllResults();

        $pendingRescheduleCount = $db->table('reservations r')
            ->where('r.status', 'terbooking')
            ->groupStart()
                ->where('r.reschedule_status', 'pending')
                ->orWhere('r.pengajuan', 'reschedule')
            ->groupEnd()
            ->countAllResults();

        return view('admin/dashboard/index', [
            'title'                  => 'Dashboard Admin - Kolektif Space',
            'date'                   => $date,
            'dateText'               => $dateText,
            'totalRooms'             => $roomStats['aktif'] + $roomStats['nonaktif'],
            'activeRooms'            => $roomStats['aktif'],
            'inactiveRooms'          => $roomStats['nonaktif'],
            'totalUsers'             => $totalUsers,
            'reservationsToday'      => $reservationsToday,
            'unpaidCount'            => $unpaidCount,
            'unpaidReservations'     => $unpaidReservations,
            'scheduleToday'          => $scheduleToday,
            'pendingCancelCount'     => $pendingCancelCount,
            'pendingRescheduleCount' => $pendingRescheduleCount,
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

    /** Menentukan tujuan redirect setelah aksi admin pada reservasi (popup list atau halaman detail). */
    private function adminReservationRedirect(int $id, string $hash = ''): string
    {
        if ((string) $this->request->getPost('redirect_to') === 'list') {
            return '/admin/reservations';
        }

        return '/admin/reservations/' . $id . $hash;
    }

    /** Menampilkan seluruh reservasi untuk dikelola admin. */
    public function reservations(): string
    {
        $reservationModel = new \App\Models\ReservationModel();
        $reservationModel->expireOverduePayments();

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

        $pendingRescheduleCount = $db->table('reservations r')
            ->where('r.status', 'terbooking')
            ->groupStart()
                ->where('r.reschedule_status', 'pending')
                ->orWhere('r.pengajuan', 'reschedule')
            ->groupEnd()
            ->countAllResults();

        $query = $db->table('reservations r')
            ->select('r.*, u.nama AS nama_pelanggan, u.email, u.no_hp, rm.nama_ruangan, rm.harga_per_jam')
            ->join('users u', 'u.id = r.user_id')
            ->join('rooms rm', 'rm.id = r.room_id');

        if ($keyword !== '') {
            $query->groupStart()
                ->like('r.kode', $keyword)
                ->orLike('u.nama', $keyword)
                ->groupEnd();
        }
        if (in_array($status, ['menunggu', 'terbooking', 'selesai', 'dibatalkan'], true)) {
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
        } elseif ($pengajuan === 'reschedule') {
            $query->where('r.status', 'terbooking')
                ->groupStart()
                    ->where('r.reschedule_status', 'pending')
                    ->orWhere('r.pengajuan', 'reschedule')
                ->groupEnd();
        }

        $reservations = $query
            ->orderBy("CASE WHEN r.status = 'terbooking' AND (r.cancellation_status = 'pending' OR r.pengajuan = 'batal' OR r.reschedule_status = 'pending' OR r.pengajuan = 'reschedule') THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('r.tanggal', 'DESC')
            ->orderBy('r.jam_mulai', 'ASC')
            ->get()
            ->getResultArray();

        $reservationModalData = [];
        foreach ($reservations as $res) {
            $resId               = (int) $res['id'];
            $paid                = $reservationModel->calculatePaidAmount($res);
            $isPendingCancel     = $reservationModel->isCancellationPending($res) && $res['status'] === 'terbooking';
            $isPendingReschedule = $reservationModel->isReschedulePending($res) && $res['status'] === 'terbooking';

            $reschedulePreview = null;
            if (
                $isPendingReschedule
                && ! empty($res['reschedule_tanggal'])
                && ! empty($res['reschedule_jam_mulai'])
                && ! empty($res['reschedule_jam_selesai'])
            ) {
                $newDate   = (string) $res['reschedule_tanggal'];
                $newStart  = substr((string) $res['reschedule_jam_mulai'], 0, 5);
                $newEnd    = substr((string) $res['reschedule_jam_selesai'], 0, 5);
                $duration  = max(0, (strtotime('1970-01-01 ' . $newEnd) - strtotime('1970-01-01 ' . $newStart)) / 3600);
                $newTotal  = round($duration * (float) ($res['harga_per_jam'] ?? 0), 2);
                $priceDiff = round($newTotal - (float) $res['total_harga'], 2);

                $conflict = (new \App\Models\ReservationModel())
                    ->where('id !=', $resId)
                    ->where('room_id', (int) $res['room_id'])
                    ->where('tanggal', $newDate)
                    ->whereIn('status', ['terbooking', 'selesai'])
                    ->groupStart()
                        ->where('jam_mulai <', $newEnd . ':00')
                        ->where('jam_selesai >', $newStart . ':00')
                    ->groupEnd()
                    ->first();

                $reschedulePreview = [
                    'tanggal'       => $newDate,
                    'jam_mulai'     => $newStart,
                    'jam_selesai'   => $newEnd,
                    'duration'      => $duration,
                    'new_total'     => $newTotal,
                    'price_diff'    => $priceDiff,
                    'overpaid'      => max(0.0, round($paid - $newTotal, 2)),
                    'new_remaining' => max(0.0, round($newTotal - $paid, 2)),
                    'is_available'  => $conflict === null,
                    'under_24h'     => ! $reservationModel->hasHoursBeforeStart($res, 24.0),
                ];
            }

            $totalHarga      = (float) $res['total_harga'];
            $isRescheduled   = (int) ($res['jumlah_reschedule'] ?? 0) > 0 || ($res['reschedule_status'] ?? null) === 'approved';
            $dpNew30         = round($totalHarga * 0.30, 2);
            $dpCreditToSettl = ($res['opsi_bayar'] === 'dp' && $isRescheduled)
                ? max(0.0, round(min($paid, $totalHarga) - $dpNew30, 2))
                : 0.0;
            $overpaidAmount  = max(0.0, round($paid - $totalHarga, 2));

            $reservationModalData[$resId] = [
                'id'                        => $resId,
                'kode'                      => (string) $res['kode'],
                'nama_pelanggan'            => (string) $res['nama_pelanggan'],
                'email'                     => (string) ($res['email'] ?? '-'),
                'no_hp'                     => (string) ($res['no_hp'] ?? '-'),
                'nama_ruangan'              => (string) $res['nama_ruangan'],
                'keperluan'                 => trim((string) ($res['keperluan'] ?? '')) !== '' ? (string) $res['keperluan'] : '-',
                'tanggal'                   => (string) $res['tanggal'],
                'jam_mulai'                 => substr((string) $res['jam_mulai'], 0, 5),
                'jam_selesai'               => substr((string) $res['jam_selesai'], 0, 5),
                'opsi_bayar'                => (string) $res['opsi_bayar'],
                'metode_bayar'              => (string) ($res['metode_bayar'] ?? 'di_tempat'),
                'status'                    => (string) $res['status'],
                'status_bayar'              => (string) $res['status_bayar'],
                'total_harga'               => $totalHarga,
                'dp_nominal'                => (float) $res['dp_nominal'],
                'dp_new_30'                 => $dpNew30,
                'dp_credit_to_settlement'   => $dpCreditToSettl,
                'overpaid'                  => $overpaidAmount,
                'is_rescheduled'            => $isRescheduled,
                'paid'                      => $paid,
                'remaining'                 => max(0.0, $totalHarga - $paid),
                'jumlah_reschedule'         => (int) ($res['jumlah_reschedule'] ?? 0),
                'pembatalan_oleh'           => $res['pembatalan_oleh'] ?? null,
                'refund_nominal'            => (float) ($res['refund_nominal'] ?? 0),
                'catatan_admin'             => $res['catatan_admin'] ?? null,
                'cancellation_status'       => $res['cancellation_status'] ?? null,
                'cancellation_reason'       => $res['cancellation_reason'] ?? null,
                'cancellation_requested_at' => $res['cancellation_requested_at'] ?? null,
                'reschedule_status'         => $res['reschedule_status'] ?? null,
                'reschedule_reason'         => $res['reschedule_reason'] ?? null,
                'reschedule_requested_at'   => $res['reschedule_requested_at'] ?? null,
                'is_pending_cancel'         => $isPendingCancel,
                'is_pending_reschedule'     => $isPendingReschedule,
                'refund_cases'              => [
                    'pelanggan' => $reservationModel->calculateSuggestedRefund($res, $paid, 'pelanggan'),
                    'no_show'   => $reservationModel->calculateSuggestedRefund($res, $paid, 'no_show'),
                    'kolektif'  => $reservationModel->calculateSuggestedRefund($res, $paid, 'kolektif'),
                ],
                'reschedule_preview'        => $reschedulePreview,
                'cancel_approve_url'        => base_url('admin/reservations/' . $resId . '/cancel/approve'),
                'cancel_reject_url'         => base_url('admin/reservations/' . $resId . '/cancel/reject'),
                'reschedule_approve_url'    => base_url('admin/reservations/' . $resId . '/reschedule/approve'),
                'reschedule_reject_url'     => base_url('admin/reservations/' . $resId . '/reschedule/reject'),
            ];
        }

        return view('admin/reservations/index', [
            'title'                  => 'Data Reservasi - Kolektif Space',
            'reservations'           => $reservations,
            'reservationModalData'   => $reservationModalData,
            'keyword'                => $keyword,
            'status'                 => $status,
            'statusPayment'          => $statusPayment,
            'tanggal'                => $tanggal,
            'pengajuan'              => $pengajuan,
            'pendingCancelCount'     => $pendingCancelCount,
            'pendingRescheduleCount' => $pendingRescheduleCount,
        ]);
    }

    /** Menampilkan kartu detail reservasi admin. */
    public function reservationDetail(int $id): string
    {
        $reservationModel = new \App\Models\ReservationModel();
        $reservationModel->expireOverduePayments();

        $reservation = db_connect()->table('reservations r')
            ->select('r.*, u.nama AS nama_pelanggan, u.email, u.no_hp, rm.nama_ruangan, rm.harga_per_jam')
            ->join('users u', 'u.id = r.user_id')
            ->join('rooms rm', 'rm.id = r.room_id')
            ->where('r.id', $id)
            ->get()
            ->getRowArray();

        if ($reservation === null) {
            throw PageNotFoundException::forPageNotFound('Reservasi tidak ditemukan.');
        }

        $paid                = $reservationModel->calculatePaidAmount($reservation);
        $isPendingCancel     = $reservationModel->isCancellationPending($reservation) && $reservation['status'] === 'terbooking';
        $isPendingReschedule = $reservationModel->isReschedulePending($reservation) && $reservation['status'] === 'terbooking';
        $defaultCause        = $isPendingCancel ? 'pelanggan' : 'no_show';
        $refundGuide         = $reservationModel->calculateSuggestedRefund($reservation, $paid, 'pelanggan');
        $defaultRefund       = $isPendingCancel ? $refundGuide : $reservationModel->calculateSuggestedRefund($reservation, $paid, $defaultCause);

        $reschedulePreview = null;
        if (
            $isPendingReschedule
            && ! empty($reservation['reschedule_tanggal'])
            && ! empty($reservation['reschedule_jam_mulai'])
            && ! empty($reservation['reschedule_jam_selesai'])
        ) {
            $newDate   = (string) $reservation['reschedule_tanggal'];
            $newStart  = substr((string) $reservation['reschedule_jam_mulai'], 0, 5);
            $newEnd    = substr((string) $reservation['reschedule_jam_selesai'], 0, 5);
            $duration  = max(0, (strtotime('1970-01-01 ' . $newEnd) - strtotime('1970-01-01 ' . $newStart)) / 3600);
            $newTotal  = round($duration * (float) ($reservation['harga_per_jam'] ?? 0), 2);
            $priceDiff = round($newTotal - (float) $reservation['total_harga'], 2);

            $conflict = (new \App\Models\ReservationModel())
                ->where('id !=', $id)
                ->where('room_id', (int) $reservation['room_id'])
                ->where('tanggal', $newDate)
                ->whereIn('status', ['terbooking', 'selesai'])
                ->groupStart()
                    ->where('jam_mulai <', $newEnd . ':00')
                    ->where('jam_selesai >', $newStart . ':00')
                ->groupEnd()
                ->first();

            $reschedulePreview = [
                'tanggal'       => $newDate,
                'jam_mulai'     => $newStart,
                'jam_selesai'   => $newEnd,
                'duration'      => $duration,
                'new_total'     => $newTotal,
                'price_diff'    => $priceDiff,
                'overpaid'      => max(0.0, round($paid - $newTotal, 2)),
                'new_remaining' => max(0.0, round($newTotal - $paid, 2)),
                'is_available'  => $conflict === null,
                'under_24h'     => ! $reservationModel->hasHoursBeforeStart($reservation, 24.0),
            ];
        }

        return view('admin/reservations/detail', [
            'title'               => 'Detail Reservasi - Kolektif Space',
            'reservation'         => $reservation,
            'paid'                => $paid,
            'remaining'           => max(0, (float) $reservation['total_harga'] - $paid),
            'isPendingCancel'     => $isPendingCancel,
            'isPendingReschedule' => $isPendingReschedule,
            'reschedulePreview'   => $reschedulePreview,
            'refundGuide'         => $refundGuide,
            'defaultCause'        => $defaultCause,
            'defaultRefund'       => $defaultRefund,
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

        if (! in_array(($reservation['status'] ?? ''), ['menunggu', 'terbooking'], true)) {
            return redirect()->to($this->adminReservationRedirect($id))
                ->with('error', 'Hanya reservasi berstatus Menunggu Bayar atau Dibooking yang dapat dibatalkan.');
        }

        $pembatalanOleh = trim((string) $this->request->getPost('pembatalan_oleh'));
        if (! in_array($pembatalanOleh, ['pelanggan', 'no_show', 'kolektif'], true)) {
            return redirect()->to($this->adminReservationRedirect($id, '#pembatalan-reservasi'))
                ->withInput()
                ->with('error', 'Pilih penyebab pembatalan.');
        }

        if ($pembatalanOleh === 'pelanggan' && ! $reservationModel->isCancellationPending($reservation)) {
            return redirect()->to($this->adminReservationRedirect($id, '#pembatalan-reservasi'))
                ->withInput()
                ->with('error', 'Pembatalan atas permintaan pelanggan hanya dapat diproses setelah pelanggan mengajukan pembatalan.');
        }

        $paid = $reservationModel->calculatePaidAmount($reservation);
        if ((string) $this->request->getPost('auto_refund') === '1') {
            $suggested     = $reservationModel->calculateSuggestedRefund($reservation, $paid, $pembatalanOleh);
            $refundNominal = (float) $suggested['amount'];
        } else {
            $refundRaw = trim((string) $this->request->getPost('refund_nominal'));
            if ($refundRaw === '') {
                $refundNominal = 0.0;
            } elseif (! is_numeric($refundRaw)) {
                return redirect()->to($this->adminReservationRedirect($id, '#pembatalan-reservasi'))
                    ->withInput()
                    ->with('error', 'Nominal refund tidak valid atau melebihi nominal yang sudah dibayar.');
            } else {
                $refundNominal = (float) $refundRaw;
            }

            if ($refundNominal < 0 || $refundNominal > $paid) {
                return redirect()->to($this->adminReservationRedirect($id, '#pembatalan-reservasi'))
                    ->withInput()
                    ->with('error', 'Nominal refund tidak valid atau melebihi nominal yang sudah dibayar.');
            }
        }

        $catatanAdmin = trim((string) $this->request->getPost('catatan_admin'));
        if (mb_strlen($catatanAdmin) > 255) {
            return redirect()->to($this->adminReservationRedirect($id, '#pembatalan-reservasi'))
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

        return redirect()->to($this->adminReservationRedirect($id))
            ->with('success', 'Pembatalan reservasi disetujui. Status berubah menjadi Dibatalkan, refund otomatis Rp ' . number_format($refundNominal, 0, ',', '.') . ', dan jadwal ruangan telah dibuka kembali.');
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
            return redirect()->to($this->adminReservationRedirect($id))
                ->with('error', 'Tidak ada pengajuan pembatalan yang sedang menunggu untuk reservasi ini.');
        }

        $catatanAdmin = trim((string) $this->request->getPost('catatan_admin'));
        if (mb_strlen($catatanAdmin) > 255) {
            return redirect()->to($this->adminReservationRedirect($id, '#pembatalan-reservasi'))
                ->withInput()
                ->with('error', 'Catatan admin maksimal 255 karakter.');
        }

        $reservationModel->update($id, [
            'pengajuan'           => null,
            'cancellation_status' => 'rejected',
            'catatan_admin'       => $catatanAdmin !== '' ? $catatanAdmin : null,
        ]);

        return redirect()->to($this->adminReservationRedirect($id))
            ->with('success', 'Pengajuan pembatalan ditolak. Reservasi tetap berstatus Dibooking dan jadwal tetap terkunci.');
    }

    /** Menyetujui pengajuan perubahan jadwal (reschedule) pelanggan dalam transaksi database. */
    public function approveReschedule(int $id): RedirectResponse
    {
        $reservationModel = new \App\Models\ReservationModel();
        $reservation      = $reservationModel->find($id);

        if ($reservation === null) {
            return redirect()->to('/admin/reservations')
                ->with('error', 'Reservasi tidak ditemukan.');
        }

        if (($reservation['status'] ?? '') !== 'terbooking' || ! $reservationModel->isReschedulePending($reservation)) {
            return redirect()->to($this->adminReservationRedirect($id))
                ->with('error', 'Tidak ada pengajuan reschedule yang sedang menunggu untuk reservasi ini.');
        }

        if ((int) ($reservation['jumlah_reschedule'] ?? 0) >= 1) {
            return redirect()->to($this->adminReservationRedirect($id, '#reschedule-reservasi'))
                ->with('error', 'Reschedule hanya dapat dilakukan satu kali.');
        }

        $newDate  = (string) ($reservation['reschedule_tanggal'] ?? '');
        $newStart = substr((string) ($reservation['reschedule_jam_mulai'] ?? ''), 0, 5);
        $newEnd   = substr((string) ($reservation['reschedule_jam_selesai'] ?? ''), 0, 5);

        if ($newDate === '' || $newStart === '' || $newEnd === '' || $newEnd <= $newStart) {
            return redirect()->to($this->adminReservationRedirect($id, '#reschedule-reservasi'))
                ->with('error', 'Data jadwal baru reschedule tidak lengkap atau tidak valid.');
        }

        $catatanInput = trim((string) $this->request->getPost('catatan_admin'));
        if (mb_strlen($catatanInput) > 255) {
            return redirect()->to($this->adminReservationRedirect($id, '#reschedule-reservasi'))
                ->withInput()
                ->with('error', 'Catatan admin maksimal 255 karakter.');
        }

        $db = db_connect();
        $db->transStart();

        $roomRow = $db->query('SELECT * FROM rooms WHERE id = ? FOR UPDATE', [
            (int) $reservation['room_id'],
        ])->getRowArray();

        if (! $roomRow) {
            $db->transComplete();
            return redirect()->to($this->adminReservationRedirect($id, '#reschedule-reservasi'))
                ->with('error', 'Data ruangan tidak ditemukan.');
        }

        $conflict = (new \App\Models\ReservationModel())
            ->where('id !=', $id)
            ->where('room_id', (int) $reservation['room_id'])
            ->where('tanggal', $newDate)
            ->whereIn('status', ['terbooking', 'selesai'])
            ->groupStart()
                ->where('jam_mulai <', $newEnd . ':00')
                ->where('jam_selesai >', $newStart . ':00')
            ->groupEnd()
            ->first();

        if ($conflict !== null) {
            $db->transComplete();
            return redirect()->to($this->adminReservationRedirect($id, '#reschedule-reservasi'))
                ->with('error', 'Jadwal baru sudah dipesan oleh reservasi lain. Jadwal awal tetap berlaku.');
        }

        $duration    = (strtotime('1970-01-01 ' . $newEnd) - strtotime('1970-01-01 ' . $newStart)) / 3600;
        $newTotal    = round($duration * (float) $roomRow['harga_per_jam'], 2);
        $oldTotal    = (float) $reservation['total_harga'];
        $priceDiff   = round($newTotal - $oldTotal, 2);
        $paid         = $reservationModel->calculatePaidAmount($reservation);
        $overpaid     = max(0.0, round($paid - $newTotal, 2));
        $oldPayStatus = (string) $reservation['status_bayar'];
        $statusBayar  = $oldPayStatus;
        $dpNominal    = (float) $reservation['dp_nominal'];
        $isDpCase     = ($reservation['opsi_bayar'] ?? 'dp') === 'dp' && $oldPayStatus === 'dp_dibayar';

        if ($paid > 0) {
            // Simpan nominal yang sudah dibayar sebelumnya (DP maupun Lunas) agar
            // tidak hilang saat total_harga berubah pada metode bayar di tempat.
            $dpNominal = max($dpNominal, $paid);

            if ($isDpCase || $newTotal > $paid || $overpaid > 0) {
                // Pertahankan status dp_dibayar ketika ada sisa tambah atau kelebihan bayar
                // supaya admin dapat meninjaunya di popup Konfirmasi Pelunasan sebelum menandai Lunas.
                $statusBayar = 'dp_dibayar';
            } else {
                $statusBayar = 'lunas';
            }
        }

        $noteParts = [];
        if ($catatanInput !== '') {
            $noteParts[] = $catatanInput;
        }
        if ($overpaid > 0) {
            if ($isDpCase) {
                $noteParts[] = 'DP awal Rp ' . number_format($paid, 0, ',', '.') . ' dialihkan penuh ke pelunasan (kelebihan Rp ' . number_format($overpaid, 0, ',', '.') . '); silakan konfirmasi pelunasan';
            } else {
                $noteParts[] = 'Pembayaran awal Rp ' . number_format($paid, 0, ',', '.') . ' melebihi total baru sebesar Rp ' . number_format($overpaid, 0, ',', '.') . ' (tanpa refund otomatis); silakan konfirmasi pelunasan';
            }
        } elseif ($priceDiff > 0) {
            $noteParts[] = 'Selisih tambah harga reschedule: Rp ' . number_format($priceDiff, 0, ',', '.');
        } elseif ($priceDiff < 0) {
            $noteParts[] = 'Selisih turun harga reschedule: Rp ' . number_format(abs($priceDiff), 0, ',', '.');
        }
        $catatanFinal = $noteParts !== [] ? mb_substr(implode(' · ', $noteParts), 0, 255) : null;

        $reservationModel->update($id, [
            'tanggal'           => $newDate,
            'jam_mulai'         => $newStart . ':00',
            'jam_selesai'       => $newEnd . ':00',
            'total_harga'       => $newTotal,
            'status_bayar'      => $statusBayar,
            'dp_nominal'        => $dpNominal,
            'jumlah_reschedule' => (int) ($reservation['jumlah_reschedule'] ?? 0) + 1,
            'pengajuan'         => null,
            'reschedule_status' => 'approved',
            'catatan_admin'     => $catatanFinal,
        ]);

        // Batalkan otomatis pengajuan bayar di tempat yang masih 'menunggu' di jadwal baru
        $reservationModel->cancelConflictingWaitingReservations(
            (int) $reservation['room_id'],
            $newDate,
            $newStart . ':00',
            $newEnd . ':00',
            $id
        );

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to($this->adminReservationRedirect($id, '#reschedule-reservasi'))
                ->with('error', 'Gagal memproses reschedule reservasi.');
        }

        return redirect()->to($this->adminReservationRedirect($id))
            ->with('success', 'Pengajuan reschedule disetujui. Jadwal reservasi berhasil dipindahkan dan pembayaran dialihkan.');
    }

    /** Menolak pengajuan perubahan jadwal (reschedule) pelanggan (jadwal awal tetap berlaku). */
    public function rejectReschedule(int $id): RedirectResponse
    {
        $reservationModel = new \App\Models\ReservationModel();
        $reservation      = $reservationModel->find($id);

        if ($reservation === null) {
            return redirect()->to('/admin/reservations')
                ->with('error', 'Reservasi tidak ditemukan.');
        }

        if (($reservation['status'] ?? '') !== 'terbooking' || ! $reservationModel->isReschedulePending($reservation)) {
            return redirect()->to($this->adminReservationRedirect($id))
                ->with('error', 'Tidak ada pengajuan reschedule yang sedang menunggu untuk reservasi ini.');
        }

        $catatanAdmin = trim((string) $this->request->getPost('catatan_admin'));
        if (mb_strlen($catatanAdmin) > 255) {
            return redirect()->to($this->adminReservationRedirect($id, '#reschedule-reservasi'))
                ->withInput()
                ->with('error', 'Catatan admin maksimal 255 karakter.');
        }

        $reservationModel->update($id, [
            'pengajuan'         => null,
            'reschedule_status' => 'rejected',
            'catatan_admin'     => $catatanAdmin !== '' ? $catatanAdmin : null,
        ]);

        return redirect()->to($this->adminReservationRedirect($id))
            ->with('success', 'Pengajuan reschedule ditolak. Jadwal awal tetap berlaku.');
    }

    /** Menghapus reservasi beserta transaksi pembayarannya secara permanen (otomatis hilang di sisi pelanggan). */
    public function deleteReservation(int $id): RedirectResponse
    {
        $reservationModel = new \App\Models\ReservationModel();
        if ($reservationModel->find($id) === null) {
            return redirect()->to('/admin/reservations')->with('error', 'Reservasi tidak ditemukan.');
        }

        $db = db_connect();
        $db->transStart();

        // Hapus transaksi pembayaran terkait terlebih dahulu agar tidak terblokir foreign key RESTRICT
        (new \App\Models\PaymentModel())->where('reservation_id', $id)->delete();
        $reservationModel->delete($id);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/admin/reservations')->with('error', 'Gagal menghapus reservasi.');
        }

        return redirect()->to('/admin/reservations')
            ->with('success', 'Reservasi berhasil dihapus secara permanen dari sistem (termasuk dari riwayat pelanggan).');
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
