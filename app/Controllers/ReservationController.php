<?php

namespace App\Controllers;

use App\Models\ReservationModel;
use App\Models\RoomModel;
use App\Models\PaymentModel;
use CodeIgniter\HTTP\RedirectResponse;
use DateTimeImmutable;
use DateTimeZone;

class ReservationController extends BaseController
{
    public function index()
    {
        $userId           = (int) session()->get('user_id');
        $reservationModel = new ReservationModel();
        $reservationModel->expireOverduePayments();
        $rows             = $reservationModel->getUserReservationsWithRoom($userId);

        $paymentModel   = new PaymentModel();
        $paymentsByRes  = [];
        $reservationIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        if ($reservationIds !== []) {
            $paymentRows = $paymentModel
                ->whereIn('reservation_id', $reservationIds)
                ->orderBy('id', 'DESC')
                ->findAll();
            foreach ($paymentRows as $p) {
                $paymentsByRes[(int) $p['reservation_id']][] = $p;
            }
        }

        $reservations = array_map(
            static function (array $row) use ($reservationModel, $paymentsByRes): array {
                $formatted             = $reservationModel->formatReservationForDisplay($row);
                $formatted['payments'] = $paymentsByRes[(int) $row['id']] ?? [];
                return $formatted;
            },
            $rows
        );

        $selectedId          = (int) $this->request->getGet('selected');
        $selectedReservation = null;
        if ($selectedId > 0) {
            foreach ($reservations as $item) {
                if ($item['id'] === $selectedId) {
                    $selectedReservation = $item;
                    break;
                }
            }
        }
        $selectedReservation = $selectedReservation ?? ($reservations[0] ?? null);

        return view('user/reservations/index', [
            'title'               => 'Riwayat Reservasi',
            'reservations'        => $reservations,
            'selectedReservation' => $selectedReservation,
            'userName'            => (string) session()->get('nama'),
        ]);
    }

    public function detail(int $id)
    {
        $userId           = (int) session()->get('user_id');
        $reservationModel = new ReservationModel();
        $reservationModel->expireOverduePayments();
        $reservation      = $reservationModel->findUserReservationWithRoom($id, $userId);
        $isJson           = $this->wantsJson();

        if ($reservation === null) {
            if ($isJson) {
                return $this->response->setStatusCode(404)->setJSON([
                    'success' => false,
                    'message' => 'Data reservasi tidak ditemukan.',
                ]);
            }

            return redirect()->to('/reservations')
                ->with('error', 'Data reservasi tidak ditemukan.');
        }

        $formatted             = $reservationModel->formatReservationForDisplay($reservation);
        $formatted['payments'] = (new PaymentModel())
            ->where('reservation_id', $id)
            ->orderBy('id', 'DESC')
            ->findAll();

        if ($isJson) {
            return $this->response->setJSON([
                'success'     => true,
                'reservation' => $formatted,
            ]);
        }

        return redirect()->to('/reservations?selected=' . $id);
    }

    public function requestCancellation(int $id)
    {
        $userId           = (int) session()->get('user_id');
        $reservationModel = new ReservationModel();
        $reservation      = $reservationModel->findUserReservationWithRoom($id, $userId);
        $isJson           = $this->wantsJson();

        if ($reservation === null) {
            if ($isJson) {
                return $this->response->setStatusCode(404)->setJSON([
                    'success'    => false,
                    'message'    => 'Data reservasi tidak ditemukan.',
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash(),
                ]);
            }

            return redirect()->to('/reservations')
                ->with('error', 'Data reservasi tidak ditemukan.');
        }

        if (($reservation['status'] ?? '') !== 'terbooking') {
            $message = 'Hanya reservasi aktif berstatus Dibooking yang dapat diajukan pembatalan.';
            if ($isJson) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success'    => false,
                    'message'    => $message,
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash(),
                ]);
            }

            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', $message);
        }

        if ($reservationModel->isCancellationPending($reservation)) {
            $message = 'Pengajuan pembatalan untuk reservasi ini sudah dikirim dan sedang ditinjau oleh admin.';
            if ($isJson) {
                return $this->response->setStatusCode(409)->setJSON([
                    'success'    => false,
                    'message'    => $message,
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash(),
                ]);
            }

            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', $message);
        }

        if ($reservationModel->isReschedulePending($reservation)) {
            $message = 'Pengajuan reschedule untuk reservasi ini sedang ditinjau oleh admin.';
            if ($isJson) {
                return $this->response->setStatusCode(409)->setJSON([
                    'success'    => false,
                    'message'    => $message,
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash(),
                ]);
            }

            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', $message);
        }

        $allowedChoices = ['', 'Perubahan jadwal', 'Kegiatan dibatalkan', 'Alasan lain'];
        $choice         = trim((string) $this->request->getPost('cancellation_reason_choice'));

        if (! in_array($choice, $allowedChoices, true)) {
            $message = 'Pilihan alasan pembatalan tidak valid.';
            if ($isJson) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success'    => false,
                    'message'    => $message,
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash(),
                ]);
            }

            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', $message);
        }

        $reason = null;
        if ($choice === 'Alasan lain') {
            $other = trim((string) $this->request->getPost('cancellation_reason_other'));
            if (mb_strlen($other) > 255) {
                $message = 'Alasan pembatalan maksimal 255 karakter.';
                if ($isJson) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'success'    => false,
                        'message'    => $message,
                        'csrf_token' => csrf_token(),
                        'csrf_hash'  => csrf_hash(),
                    ]);
                }

                return redirect()->to('/reservations?selected=' . $id)
                    ->with('error', $message);
            }
            $reason = $other !== '' ? 'Alasan lain: ' . $other : 'Alasan lain';
        } elseif ($choice !== '') {
            $reason = $choice;
        }

        // Status utama reservasi TETAP 'terbooking' sampai admin menyetujui pembatalan.
        $nowWib = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
        $reservationModel->update($id, [
            'pengajuan'                 => 'batal',
            'cancellation_status'       => 'pending',
            'cancellation_reason'       => $reason,
            'cancellation_requested_at' => $nowWib,
        ]);

        $successMessage = 'Pengajuan pembatalan berhasil dikirim dan sedang ditinjau oleh admin. Reservasi dan jadwal tetap berlaku sampai disetujui.';

        if ($isJson) {
            $updated = $reservationModel->findUserReservationWithRoom($id, $userId);

            return $this->response->setJSON([
                'success'     => true,
                'message'     => $successMessage,
                'reservation' => $updated !== null ? $reservationModel->formatReservationForDisplay($updated) : null,
                'csrf_token'  => csrf_token(),
                'csrf_hash'   => csrf_hash(),
            ]);
        }

        return redirect()->to('/reservations?selected=' . $id)
            ->with('success', $successMessage);
    }

    /**
     * Mengajukan perubahan jadwal (reschedule) untuk reservasi aktif (FR-14, BR-18, PRD 6.5.C).
     */
    public function requestReschedule(int $id): RedirectResponse
    {
        $userId           = (int) session()->get('user_id');
        $reservationModel = new ReservationModel();
        $reservationModel->expireOverduePayments();
        $reservation      = $reservationModel->findUserReservationWithRoom($id, $userId);

        if ($reservation === null) {
            return redirect()->to('/reservations')
                ->with('error', 'Data reservasi tidak ditemukan.');
        }

        if (($reservation['status'] ?? '') !== 'terbooking') {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Hanya reservasi aktif berstatus Dibooking yang dapat diajukan reschedule.');
        }

        if ((int) ($reservation['jumlah_reschedule'] ?? 0) >= 1) {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Reschedule hanya dapat dilakukan satu kali.');
        }

        if ($reservationModel->isCancellationPending($reservation)) {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Pengajuan pembatalan untuk reservasi ini sedang ditinjau oleh admin.');
        }

        if ($reservationModel->isReschedulePending($reservation)) {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Pengajuan reschedule untuk reservasi ini sudah dikirim dan sedang ditinjau oleh admin.');
        }

        $mode      = trim((string) $this->request->getPost('reschedule_mode'));
        $newDate   = trim((string) $this->request->getPost('reschedule_tanggal'));
        $newStart  = substr(trim((string) $this->request->getPost('reschedule_jam_mulai')), 0, 5);
        $newEnd    = substr(trim((string) $this->request->getPost('reschedule_jam_selesai')), 0, 5);
        $newReason = trim((string) $this->request->getPost('reschedule_reason'));

        if (! in_array($mode, ['', 'same_day', 'other_day'], true)) {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Mode pemindahan jadwal tidak valid.');
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDate)) {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Format tanggal reschedule tidak valid.');
        }

        [$year, $month, $day] = array_map('intval', explode('-', $newDate));
        if (! checkdate($month, $day, $year)) {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Tanggal reschedule tidak valid.');
        }

        $tz     = new DateTimeZone('Asia/Jakarta');
        $nowObj = new DateTimeImmutable('now', $tz);
        $today  = $nowObj->format('Y-m-d');
        if ($newDate < $today) {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Tanggal tidak boleh di masa lalu.');
        }

        if ($mode === 'same_day' && $newDate !== (string) $reservation['tanggal']) {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Untuk pemindahan jam di hari yang sama, tanggal harus sama dengan jadwal reservasi.');
        }

        if ($mode === 'other_day' && $newDate === (string) $reservation['tanggal']) {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Untuk pemindahan ke hari lain, pilih tanggal yang berbeda dari jadwal saat ini.');
        }

        if (
            ! preg_match('/^\d{2}:\d{2}$/', $newStart)
            || ! preg_match('/^\d{2}:\d{2}$/', $newEnd)
            || $newStart < '09:00'
            || $newEnd > '23:00'
            || $newEnd <= $newStart
        ) {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Jam selesai harus setelah jam mulai dan berada pada 09.00–23.00.');
        }

        $oldStart = substr((string) ($reservation['jam_mulai'] ?? ''), 0, 5);
        $oldEnd   = substr((string) ($reservation['jam_selesai'] ?? ''), 0, 5);
        if ($newDate === (string) $reservation['tanggal'] && $newStart === $oldStart && $newEnd === $oldEnd) {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Jadwal baru harus berbeda dari jadwal sebelumnya.');
        }

        if (mb_strlen($newReason) > 255) {
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Alasan reschedule maksimal 255 karakter.');
        }

        $conflict = (new ReservationModel())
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
            return redirect()->to('/reservations?selected=' . $id)
                ->with('error', 'Ruangan sudah dipesan pada jam tersebut.');
        }

        $nowWib = (new DateTimeImmutable('now', $tz))->format('Y-m-d H:i:s');
        $reservationModel->update($id, [
            'pengajuan'               => 'reschedule',
            'reschedule_status'       => 'pending',
            'reschedule_tanggal'      => $newDate,
            'reschedule_jam_mulai'    => $newStart . ':00',
            'reschedule_jam_selesai'  => $newEnd . ':00',
            'reschedule_reason'       => $newReason !== '' ? $newReason : null,
            'reschedule_requested_at' => $nowWib,
        ]);

        return redirect()->to('/reservations?selected=' . $id)
            ->with('success', 'Pengajuan reschedule berhasil dikirim dan sedang ditinjau oleh admin. Jadwal awal tetap berlaku sampai disetujui.');
    }

    private function wantsJson(): bool
    {
        return $this->request->isAJAX()
            || str_contains(strtolower($this->request->getHeaderLine('Accept')), 'application/json');
    }

    public function create()
    {
        $roomModel = new RoomModel();
        $rooms = $roomModel->where('status', 'aktif')->orderBy('id', 'ASC')->findAll();

        $selectedId = (int) ($this->request->getGet('room_id') ?: ($rooms[0]['id'] ?? 0));
        $selectedRoom = null;
        foreach ($rooms as $room) {
            if ((int) $room['id'] === $selectedId) {
                $selectedRoom = $room;
                break;
            }
        }

        return view('user/reservations/create', [
            'title' => 'Form Buat Reservasi',
            'rooms' => $rooms,
            'selectedRoom' => $selectedRoom,
            'oldData' => [
                'room_id' => $selectedId,
                'tanggal' => (string) ($this->request->getGet('tanggal') ?: date('Y-m-d')),
                'jam_mulai' => (string) ($this->request->getGet('jam_mulai') ?: '12:00'),
                'jam_selesai' => (string) ($this->request->getGet('jam_selesai') ?: '14:00'),
                'keperluan' => '',
                'opsi_bayar' => 'dp',
                'metode_bayar' => '',
            ],
        ]);
    }

    public function policy(): string
    {
        $returnParams = array_filter([
            'room_id' => (int) $this->request->getGet('room_id') ?: null,
            'tanggal' => $this->request->getGet('tanggal'),
            'jam_mulai' => $this->request->getGet('jam_mulai'),
            'jam_selesai' => $this->request->getGet('jam_selesai'),
        ], static fn ($value) => $value !== null && $value !== '');

        return view('user/reservations/policy', [
            'title' => 'Kebijakan & Ketentuan Reservasi',
            'backUrl' => base_url('reservations/create' . ($returnParams === [] ? '' : '?' . http_build_query($returnParams))),
        ]);
    }

    public function store(): RedirectResponse
    {
        $rules = [
            'room_id' => 'required',
            'tanggal' => 'required',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
            'keperluan' => 'required|min_length[3]|max_length[255]',
            'opsi_bayar' => 'required|in_list[dp,lunas]',
            'metode_bayar' => 'required|in_list[online,di_tempat]',
        ];
        $messages = [
            'room_id' => ['required' => 'Pilih ruangan terlebih dahulu.'],
            'tanggal' => ['required' => 'Tanggal wajib diisi.'],
            'jam_mulai' => ['required' => 'Jam mulai wajib diisi.'],
            'jam_selesai' => ['required' => 'Jam selesai wajib diisi.'],
            'keperluan' => [
                'required' => 'Keperluan atau deskripsi kegiatan wajib diisi.',
                'min_length' => 'Keperluan minimal 3 karakter.',
                'max_length' => 'Keperluan maksimal 255 karakter.',
            ],
            'opsi_bayar' => ['required' => 'Pilih opsi pembayaran.', 'in_list' => 'Pilih opsi pembayaran.'],
            'metode_bayar' => ['required' => 'Pilih metode pembayaran.', 'in_list' => 'Pilih metode pembayaran.'],
        ];

        $data = [
            'room_id' => (int) $this->request->getPost('room_id'),
            'tanggal' => trim((string) $this->request->getPost('tanggal')),
            'jam_mulai' => substr((string) $this->request->getPost('jam_mulai'), 0, 5),
            'jam_selesai' => substr((string) $this->request->getPost('jam_selesai'), 0, 5),
            'keperluan' => trim((string) $this->request->getPost('keperluan')),
            'opsi_bayar' => (string) $this->request->getPost('opsi_bayar'),
            'metode_bayar' => (string) $this->request->getPost('metode_bayar'),
        ];

        if (! $this->validateData($data, $rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $errors = [];
        if ($data['tanggal'] < date('Y-m-d')) {
            $errors['tanggal'] = 'Tanggal tidak boleh di masa lalu.';
        }
        if ($data['jam_mulai'] < '09:00' || $data['jam_selesai'] > '23:00' || $data['jam_selesai'] <= $data['jam_mulai']) {
            $errors['jam_selesai'] = 'Jam selesai harus setelah jam mulai dan berada pada 09.00–23.00.';
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $reservationModel = new ReservationModel();
        $reservationModel->expireOverduePayments();

        $db = \Config\Database::connect();
        $db->transStart();

        $roomRow = $db->query('SELECT * FROM rooms WHERE id = ? AND status = ? FOR UPDATE', [
            $data['room_id'],
            'aktif',
        ])->getRowArray();

        if (! $roomRow) {
            $db->transComplete();
            return redirect()->back()->withInput()->with('errors', ['room_id' => 'Ruangan tidak aktif atau tidak ditemukan.']);
        }

        $conflict = $reservationModel
            ->where('room_id', $data['room_id'])
            ->where('tanggal', $data['tanggal'])
            ->whereIn('status', ['terbooking', 'selesai'])
            ->groupStart()
                ->where('jam_mulai <', $data['jam_selesai'])
                ->where('jam_selesai >', $data['jam_mulai'])
            ->groupEnd()
            ->first();

        if ($conflict) {
            $db->transComplete();
            return redirect()->back()->withInput()->with('errors', [
                'jadwal' => 'Ruangan sudah dipesan pada jam tersebut.',
            ]);
        }

        $duration   = (strtotime('1970-01-01 ' . $data['jam_selesai']) - strtotime('1970-01-01 ' . $data['jam_mulai'])) / 3600;
        $total      = round($duration * (float) $roomRow['harga_per_jam'], 2);
        $dpNominal  = $data['opsi_bayar'] === 'dp' ? round($total * 0.30, 2) : 0.00;
        $nowObj     = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $now        = $nowObj->format('Y-m-d H:i:s');
        $expiredAt  = $nowObj->modify('+15 minutes')->format('Y-m-d H:i:s');

        $isOnline = $data['metode_bayar'] === 'online';

        $reservationId = $reservationModel->insert([
            'kode' => 'RSV-' . $nowObj->format('Ymd') . '-' . str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT),
            'user_id' => (int) session()->get('user_id'),
            'room_id' => $data['room_id'],
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $data['jam_mulai'] . ':00',
            'jam_selesai' => $data['jam_selesai'] . ':00',
            'total_harga' => $total,
            'opsi_bayar' => $data['opsi_bayar'],
            'metode_bayar' => $data['metode_bayar'],
            'dp_nominal' => $dpNominal,
            'keperluan' => $data['keperluan'],
            'status' => 'menunggu',
            'status_bayar' => 'menunggu_pembayaran',
            'batas_bayar' => $isOnline ? $expiredAt : null,
            'jumlah_reschedule' => 0,
        ], true);

        if (! $reservationId) {
            $db->transComplete();
            return redirect()->back()->withInput()->with('error', 'Reservasi gagal disimpan.');
        }

        if ($isOnline) {
            $paymentModel = new PaymentModel();
            $nominal = $data['opsi_bayar'] === 'dp' ? $dpNominal : $total;
            $paymentModel->insert([
                'kode_transaksi' => 'TRX-' . $nowObj->format('Ymd') . '-' . str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT),
                'reservation_id' => $reservationId,
                'jenis' => $data['opsi_bayar'] === 'dp' ? 'dp' : 'lunas',
                'jumlah' => $nominal,
                'metode' => 'qris',
                'channel' => null,
                'kode_bayar' => null,
                'status' => 'menunggu',
                'expired_at' => $expiredAt,
                'paid_at' => null,
                'created_at' => $now,
            ]);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Reservasi gagal disimpan.');
        }

        if ($isOnline) {
            return redirect()->to('/reservasi/' . $reservationId . '/bayar');
        }

        return redirect()->to('/reservations')
            ->with('success', 'Permintaan reservasi (Bayar di Tempat) berhasil dibuat dengan status Menunggu Bayar. Jadwal belum terkunci sampai pembayaran diterima di kasir (siapa cepat bayar dia dapat).');
    }
}
