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
        $roomModel = new RoomModel();
        $roomId = (int) ($this->request->getGet('room_id') ?: 0);
        $room = $roomId > 0
            ? $roomModel->where('status', 'aktif')->find($roomId)
            : null;

        if ($roomId > 0 && $room === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $rooms = $roomModel->where('status', 'aktif')->orderBy('id', 'ASC')->findAll();

        return view('user/rooms/availability', [
            'title' => 'Cek Ketersediaan Ruangan',
            'rooms' => $rooms,
            'selectedRoom' => $room,
            'roomId' => $roomId,
            'tanggal' => (string) ($this->request->getGet('tanggal') ?: date('Y-m-d')),
            'jamMulai' => (string) ($this->request->getGet('jam_mulai') ?: '12:00'),
            'jamSelesai' => (string) ($this->request->getGet('jam_selesai') ?: '14:00'),
            'availability' => null,
            'slots' => $this->getAvailabilitySlots($room, (string) ($this->request->getGet('tanggal') ?: date('Y-m-d'))),
        ]);
    }

    public function checkAvailability()
    {
        $rules = [
            'room_id' => 'required',
            'tanggal' => 'required',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
        ];
        $messages = [
            'room_id' => ['required' => 'Pilih ruangan terlebih dahulu.'],
            'tanggal' => ['required' => 'Tanggal wajib diisi.'],
            'jam_mulai' => ['required' => 'Jam mulai wajib diisi.'],
            'jam_selesai' => ['required' => 'Jam selesai wajib diisi.'],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $roomId = (int) $this->request->getPost('room_id');
        $tanggal = (string) $this->request->getPost('tanggal');
        $jamMulai = (string) $this->request->getPost('jam_mulai');
        $jamSelesai = (string) $this->request->getPost('jam_selesai');

        $roomModel = new RoomModel();
        $room = $roomModel->where('status', 'aktif')->find($roomId);
        if ($room === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $errors = [];
        if ($tanggal < date('Y-m-d')) {
            $errors['tanggal'] = 'Tanggal tidak boleh di masa lalu.';
        }
        if ($jamMulai < '09:00' || $jamSelesai > '23:00' || $jamSelesai <= $jamMulai) {
            $errors['jam_selesai'] = 'Jam selesai harus setelah jam mulai dan berada pada 09.00–23.00.';
        }

        $availability = null;
        if ($errors === []) {
            $reservationModel = new ReservationModel();
            $conflict = $reservationModel
                ->where('room_id', $roomId)
                ->where('tanggal', $tanggal)
                ->whereIn('status', ['terbooking', 'selesai'])
                ->groupStart()
                    ->where('jam_mulai <', $jamSelesai)
                    ->where('jam_selesai >', $jamMulai)
                ->groupEnd()
                ->first();

            $duration = (strtotime('1970-01-01 ' . $jamSelesai) - strtotime('1970-01-01 ' . $jamMulai)) / 3600;
            $availability = [
                'available' => $conflict === null,
                'duration' => $duration,
                'total' => $duration * (float) $room['harga_per_jam'],
            ];
        }

        $rooms = $roomModel->where('status', 'aktif')->orderBy('id', 'ASC')->findAll();

        return view('user/rooms/availability', [
            'title' => 'Cek Ketersediaan Ruangan',
            'rooms' => $rooms,
            'selectedRoom' => $room,
            'roomId' => $roomId,
            'tanggal' => $tanggal,
            'jamMulai' => $jamMulai,
            'jamSelesai' => $jamSelesai,
            'availability' => $availability,
            'slots' => $this->getAvailabilitySlots($room, $tanggal),
            'errors' => $errors,
        ]);
    }

    private function getAvailabilitySlots(?array $room, string $tanggal): array
    {
        $reservationModel = new ReservationModel();
        $reservations = $reservationModel
            ->where('room_id', $room['id'] ?? 0)
            ->where('tanggal', $tanggal)
            ->whereIn('status', ['terbooking', 'selesai'])
            ->orderBy('jam_mulai', 'ASC')
            ->findAll();

        $slots = [];
        for ($hour = 9; $hour < 23; $hour++) {
            $start = sprintf('%02d:00', $hour);
            $end = sprintf('%02d:00', $hour + 1);
            $occupied = false;

            foreach ($reservations as $reservation) {
                if ($start < substr((string) $reservation['jam_selesai'], 0, 5)
                    && $end > substr((string) $reservation['jam_mulai'], 0, 5)) {
                    $occupied = true;
                    break;
                }
            }

            $slots[] = [
                'jam' => $start . '-' . $end,
                'status' => $occupied ? 'Terpakai' : 'Dibooking',
                'occupied' => $occupied,
            ];
        }

        return $slots;
    }
}
