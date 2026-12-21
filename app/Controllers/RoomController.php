<?php

namespace App\Controllers;

use App\Models\RoomModel;
use App\Models\ReservationModel;

class RoomController extends BaseController
{
    public function index()
    {
        $roomModel = new RoomModel();
        $search = trim((string) $this->request->getGet('q'));
        $jenis = trim((string) $this->request->getGet('jenis'));

        $roomModel->where('status', 'aktif');

        if ($search !== '') {
            $roomModel->groupStart()
                ->like('nama_ruangan', $search)
                ->orLike('deskripsi', $search)
                ->groupEnd();
        }

        if ($jenis !== '') {
            $roomModel->where('jenis', $jenis);
        }

        $rooms = $roomModel->orderBy('id', 'ASC')->findAll();

        return view('user/rooms/index', [
            'title' => 'Daftar Ruangan',
            'rooms' => $rooms,
            'search' => $search,
            'jenis' => $jenis,
            'roomTypes' => [
                'Meeting Room',
                'Event Space',
                'Podcast Room',
                'Office Space',
                'Private Room',
            ],
        ]);
    }

    public function detail(int $id)
    {
        $roomModel = new RoomModel();
        $room = $roomModel->where('status', 'aktif')->find($id);

        if ($room === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('user/rooms/detail', [
            'title' => $room['nama_ruangan'],
            'room' => $room,
        ]);
    }

    public function availability()
    {
        (new ReservationModel())->expireOverduePayments();

        $roomModel       = new RoomModel();
        $rooms           = $roomModel->where('status', 'aktif')->orderBy('id', 'ASC')->findAll();
        $requestedRoomId = (int) ($this->request->getGet('room_id') ?: 0);

        if ($requestedRoomId > 0) {
            $room = $roomModel->where('status', 'aktif')->find($requestedRoomId);
            if ($room === null) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            }
            $roomId = $requestedRoomId;
        } else {
            $room   = $rooms[0] ?? null;
            $roomId = $room !== null ? (int) $room['id'] : 0;
        }

        $tanggal = (string) ($this->request->getGet('tanggal') ?: date('Y-m-d'));

        return view('user/rooms/availability', [
            'title'        => 'Cek Ketersediaan Ruangan',
            'rooms'        => $rooms,
            'selectedRoom' => $room,
            'roomId'       => $roomId,
            'tanggal'      => $tanggal,
            'jamMulai'     => (string) ($this->request->getGet('jam_mulai') ?: '12:00'),
            'jamSelesai'   => (string) ($this->request->getGet('jam_selesai') ?: '14:00'),
            'availability' => null,
            'slots'        => $this->getAvailabilitySlots($room, $tanggal),
        ]);
    }

    /**
     * Endpoint AJAX/JSON untuk mengambil daftar slot yang benar-benar terbooking
     * berdasarkan room_id dan tanggal. Mengembalikan [] jika tidak ada reservasi aktif.
     */
    public function slots()
    {
        (new ReservationModel())->expireOverduePayments();

        $roomId  = (int) ($this->request->getGet('room_id') ?: 0);
        $tanggal = trim((string) ($this->request->getGet('tanggal') ?: date('Y-m-d')));

        $roomModel = new RoomModel();
        $room      = $roomId > 0 ? $roomModel->where('status', 'aktif')->find($roomId) : null;

        if ($room === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Ruangan tidak ditemukan atau tidak aktif.',
                'slots'   => [],
            ]);
        }

        if (! $this->isValidDate($tanggal)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Format tanggal tidak valid.',
                'slots'   => [],
            ]);
        }

        $excludeIdRaw = (int) ($this->request->getGet('exclude_reservation_id') ?: 0);
        $excludeId    = null;
        if ($excludeIdRaw > 0) {
            $targetReservation = (new ReservationModel())->find($excludeIdRaw);
            $currentUserId     = (int) session()->get('user_id');
            $currentRole       = (string) session()->get('role');
            if (
                $targetReservation !== null
                && ($currentRole === 'admin' || (int) $targetReservation['user_id'] === $currentUserId)
            ) {
                $excludeId = $excludeIdRaw;
            }
        }

        return $this->response->setJSON([
            'success' => true,
            'room'    => [
                'id'            => (int) $room['id'],
                'nama_ruangan'  => (string) $room['nama_ruangan'],
                'jenis'         => (string) $room['jenis'],
                'harga_per_jam' => (float) $room['harga_per_jam'],
            ],
            'tanggal' => $tanggal,
            'slots'   => $this->getAvailabilitySlots($room, $tanggal, $excludeId),
        ]);
    }

    public function checkAvailability()
    {
        (new ReservationModel())->expireOverduePayments();

        $isJsonRequest = $this->wantsJson();

        $rules = [
            'room_id'     => 'required',
            'tanggal'     => 'required',
            'jam_mulai'   => 'required',
            'jam_selesai' => 'required',
        ];
        $messages = [
            'room_id'     => ['required' => 'Pilih ruangan terlebih dahulu.'],
            'tanggal'     => ['required' => 'Tanggal wajib diisi.'],
            'jam_mulai'   => ['required' => 'Jam mulai wajib diisi.'],
            'jam_selesai' => ['required' => 'Jam selesai wajib diisi.'],
        ];

        if (! $this->validate($rules, $messages)) {
            if ($isJsonRequest) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success'    => false,
                    'errors'     => $this->validator->getErrors(),
                    'slots'      => [],
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash(),
                ]);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $roomId     = (int) $this->request->getPost('room_id');
        $tanggal    = trim((string) $this->request->getPost('tanggal'));
        $jamMulai   = substr(trim((string) $this->request->getPost('jam_mulai')), 0, 5);
        $jamSelesai = substr(trim((string) $this->request->getPost('jam_selesai')), 0, 5);

        $roomModel = new RoomModel();
        $room      = $roomModel->where('status', 'aktif')->find($roomId);
        if ($room === null) {
            if ($isJsonRequest) {
                return $this->response->setStatusCode(404)->setJSON([
                    'success'    => false,
                    'errors'     => ['room_id' => 'Ruangan tidak ditemukan atau tidak aktif.'],
                    'slots'      => [],
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash(),
                ]);
            }

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $errors = [];
        if (! $this->isValidDate($tanggal)) {
            $errors['tanggal'] = 'Format tanggal tidak valid.';
        } elseif ($tanggal < date('Y-m-d')) {
            $errors['tanggal'] = 'Tanggal tidak boleh di masa lalu.';
        }

        if ($jamMulai < '09:00' || $jamSelesai > '23:00' || $jamSelesai <= $jamMulai) {
            $errors['jam_selesai'] = 'Jam selesai harus setelah jam mulai dan berada pada 09.00–23.00.';
        }

        $slots        = $this->isValidDate($tanggal) ? $this->getAvailabilitySlots($room, $tanggal) : [];
        $availability = null;

        if ($errors === []) {
            $reservationModel = new ReservationModel();
            $conflict         = $reservationModel
                ->where('room_id', $roomId)
                ->where('tanggal', $tanggal)
                ->whereIn('status', ['terbooking', 'selesai'])
                ->groupStart()
                    ->where('jam_mulai <', $jamSelesai . ':00')
                    ->where('jam_selesai >', $jamMulai . ':00')
                ->groupEnd()
                ->first();

            $duration     = (strtotime('1970-01-01 ' . $jamSelesai) - strtotime('1970-01-01 ' . $jamMulai)) / 3600;
            $availability = [
                'available' => $conflict === null,
                'duration'  => $duration,
                'total'     => $duration * (float) $room['harga_per_jam'],
            ];
        }

        if ($isJsonRequest) {
            if ($errors !== []) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success'    => false,
                    'errors'     => $errors,
                    'room'       => [
                        'id'            => (int) $room['id'],
                        'nama_ruangan'  => (string) $room['nama_ruangan'],
                        'jenis'         => (string) $room['jenis'],
                        'harga_per_jam' => (float) $room['harga_per_jam'],
                    ],
                    'tanggal'    => $tanggal,
                    'slots'      => $slots,
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash(),
                ]);
            }

            return $this->response->setJSON([
                'success'     => true,
                'available'   => $availability['available'],
                'duration'    => $availability['duration'],
                'total'       => $availability['total'],
                'room'        => [
                    'id'            => (int) $room['id'],
                    'nama_ruangan'  => (string) $room['nama_ruangan'],
                    'jenis'         => (string) $room['jenis'],
                    'harga_per_jam' => (float) $room['harga_per_jam'],
                ],
                'tanggal'     => $tanggal,
                'jam_mulai'   => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'slots'       => $slots,
                'message'     => $availability['available']
                    ? 'Ruangan Tersedia!'
                    : 'Ruangan sudah dipesan pada jam tersebut.',
                'reserve_url' => base_url('reservations/create?' . http_build_query([
                    'room_id'     => $roomId,
                    'tanggal'     => $tanggal,
                    'jam_mulai'   => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                ])),
                'csrf_token'  => csrf_token(),
                'csrf_hash'   => csrf_hash(),
            ]);
        }

        $rooms = $roomModel->where('status', 'aktif')->orderBy('id', 'ASC')->findAll();

        return view('user/rooms/availability', [
            'title'        => 'Cek Ketersediaan Ruangan',
            'rooms'        => $rooms,
            'selectedRoom' => $room,
            'roomId'       => $roomId,
            'tanggal'      => $tanggal,
            'jamMulai'     => $jamMulai,
            'jamSelesai'   => $jamSelesai,
            'availability' => $availability,
            'slots'        => $slots,
            'errors'       => $errors,
        ]);
    }

    /**
     * Mengambil hanya slot yang benar-benar terbooking (status Terbooking / Selesai)
     * untuk ruangan dan tanggal yang dipilih.
     *
     * @return list<array<string, mixed>>
     */
    private function getAvailabilitySlots(?array $room, string $tanggal, ?int $excludeReservationId = null): array
    {
        if ($room === null || ! $this->isValidDate($tanggal)) {
            return [];
        }

        return (new ReservationModel())->getBookedSlotsByRoomAndDate((int) $room['id'], $tanggal, $excludeReservationId);
    }

    private function isValidDate(string $date): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));

        return checkdate($month, $day, $year);
    }

    private function wantsJson(): bool
    {
        return $this->request->isAJAX()
            || str_contains(strtolower($this->request->getHeaderLine('Accept')), 'application/json');
    }
}
