<?php

namespace App\Controllers;

use App\Models\ReservationModel;
use App\Models\RoomModel;
use App\Models\PaymentModel;
use CodeIgniter\HTTP\RedirectResponse;

class ReservationController extends BaseController
{
    public function index()
    {
        $userId           = (int) session()->get('user_id');
        $reservationModel = new ReservationModel();
        $rows             = $reservationModel->getUserReservationsWithRoom($userId);

        $reservations = array_map(
            static fn (array $row): array => $reservationModel->formatReservationForDisplay($row),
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

        $formatted = $reservationModel->formatReservationForDisplay($reservation);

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
        $reservationModel->update($id, [
            'pengajuan'                 => 'batal',
            'cancellation_status'       => 'pending',
            'cancellation_reason'       => $reason,
            'cancellation_requested_at' => date('Y-m-d H:i:s'),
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

        $reservationModel = new ReservationModel();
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

        $duration = (strtotime('1970-01-01 ' . $data['jam_selesai']) - strtotime('1970-01-01 ' . $data['jam_mulai'])) / 3600;
        $total = round($duration * (float) $roomRow['harga_per_jam'], 2);
        $dpNominal = $data['opsi_bayar'] === 'dp' ? round($total * 0.30, 2) : 0.00;
        $now = date('Y-m-d H:i:s');

        $reservationId = $reservationModel->insert([
            'kode' => 'RSV-' . date('Ymd') . '-' . str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT),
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
            'status' => 'terbooking',
            'status_bayar' => $data['metode_bayar'] === 'online'
                ? 'menunggu_pembayaran'
                : ($data['opsi_bayar'] === 'dp' ? 'dp_dibayar' : 'lunas'),
            'batas_bayar' => $data['metode_bayar'] === 'online' ? date('Y-m-d H:i:s', strtotime('+15 minutes')) : null,
            'jumlah_reschedule' => 0,
        ], true);

        if (! $reservationId) {
            $db->transComplete();
            return redirect()->back()->withInput()->with('error', 'Reservasi gagal disimpan.');
        }

        if ($data['metode_bayar'] === 'online') {
            $paymentModel = new PaymentModel();
            $nominal = $data['opsi_bayar'] === 'dp' ? $dpNominal : $total;
            $paymentModel->insert([
                'kode_transaksi' => 'TRX-' . date('Ymd') . '-' . str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT),
                'reservation_id' => $reservationId,
                'jenis' => $data['opsi_bayar'] === 'dp' ? 'dp' : 'lunas',
                'jumlah' => $nominal,
                'metode' => 'qris',
                'channel' => null,
                'kode_bayar' => null,
                'status' => 'menunggu',
                'expired_at' => date('Y-m-d H:i:s', strtotime('+15 minutes')),
                'paid_at' => null,
                'created_at' => $now,
            ]);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Reservasi gagal disimpan.');
        }

        if ($data['metode_bayar'] === 'online') {
            return redirect()->to('/reservasi/' . $reservationId . '/bayar')
                ->with('success', 'Reservasi berhasil dibuat dan berstatus Terbooking.');
        }

        return redirect()->to('/reservations')
            ->with('success', 'Reservasi berhasil dibuat dan berstatus Terbooking.');
    }
}
