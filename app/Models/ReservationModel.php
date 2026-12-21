<?php

namespace App\Models;

use CodeIgniter\Model;

class ReservationModel extends Model
{
    protected $table         = 'reservations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'kode', 'user_id', 'room_id', 'tanggal', 'jam_mulai', 'jam_selesai',
        'total_harga', 'opsi_bayar', 'metode_bayar', 'dp_nominal', 'keperluan',
        'status', 'status_bayar', 'batas_bayar', 'jumlah_reschedule', 'pengajuan',
        'cancellation_status', 'cancellation_reason', 'cancellation_requested_at',
        'pembatalan_oleh', 'refund_nominal', 'catatan_admin',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    /**
     * Mengambil hanya daftar slot/reservasi yang benar-benar terbooking (mengunci jadwal)
     * untuk ruangan dan tanggal tertentu. Mengembalikan [] jika tidak ada reservasi aktif.
     *
     * @return list<array<string, mixed>>
     */
    public function getBookedSlotsByRoomAndDate(int $roomId, string $tanggal): array
    {
        if ($roomId <= 0 || $tanggal === '') {
            return [];
        }

        $reservations = $this->select('jam_mulai, jam_selesai, status')
            ->where('room_id', $roomId)
            ->where('tanggal', $tanggal)
            ->whereIn('status', ['terbooking', 'selesai'])
            ->orderBy('jam_mulai', 'ASC')
            ->findAll();

        $slots = [];
        foreach ($reservations as $reservation) {
            $start     = substr((string) $reservation['jam_mulai'], 0, 5);
            $end       = substr((string) $reservation['jam_selesai'], 0, 5);
            $statusRaw = (string) $reservation['status'];

            $slots[] = [
                'jam_mulai'    => $start,
                'jam_selesai'  => $end,
                'jam'          => $start . '–' . $end,
                'status'       => $statusRaw,
                'status_label' => $statusRaw === 'selesai' ? 'Selesai' : 'Terbooking',
                'kunci_jadwal' => 'Terkunci',
                'occupied'     => true,
            ];
        }

        return $slots;
    }

    /**
     * Mengambil seluruh reservasi milik pengguna beserta informasi ruangan.
     *
     * @return list<array<string, mixed>>
     */
    public function getUserReservationsWithRoom(int $userId): array
    {
        return $this->select('reservations.*, rooms.nama_ruangan, rooms.jenis')
            ->join('rooms', 'rooms.id = reservations.room_id')
            ->where('reservations.user_id', $userId)
            ->orderBy('reservations.created_at', 'DESC')
            ->orderBy('reservations.id', 'DESC')
            ->findAll();
    }

    /**
     * Mengambil satu reservasi milik pengguna beserta informasi ruangan.
     *
     * @return array<string, mixed>|null
     */
    public function findUserReservationWithRoom(int $reservationId, int $userId): ?array
    {
        $row = $this->select('reservations.*, rooms.nama_ruangan, rooms.jenis')
            ->join('rooms', 'rooms.id = reservations.room_id')
            ->where('reservations.id', $reservationId)
            ->where('reservations.user_id', $userId)
            ->first();

        return is_array($row) ? $row : null;
    }

    /**
     * Mengecek apakah pengajuan pembatalan untuk reservasi sedang menunggu tinjauan admin.
     *
     * @param array<string, mixed> $reservation
     */
    public function isCancellationPending(array $reservation): bool
    {
        return ($reservation['cancellation_status'] ?? null) === 'pending'
            || ($reservation['pengajuan'] ?? null) === 'batal';
    }

    /**
     * Menyiapkan data tampilan reservasi secara konsisten untuk view HTML dan respons JSON.
     *
     * @param array<string, mixed> $reservation
     *
     * @return array<string, mixed>
     */
    public function formatReservationForDisplay(array $reservation): array
    {
        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $tanggal     = (string) ($reservation['tanggal'] ?? '');
        $tanggalIndo = $tanggal;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $m)) {
            $tanggalIndo = (int) $m[3] . ' ' . ($monthNames[(int) $m[2]] ?? $m[2]) . ' ' . $m[1];
        }

        $jamMulai   = substr((string) ($reservation['jam_mulai'] ?? ''), 0, 5);
        $jamSelesai = substr((string) ($reservation['jam_selesai'] ?? ''), 0, 5);

        $createdAtRaw   = (string) ($reservation['created_at'] ?? '');
        $createdAtLabel = $createdAtRaw !== '' ? date('Y-m-d H:i', strtotime($createdAtRaw)) : '-';

        $totalHarga  = (float) ($reservation['total_harga'] ?? 0);
        $dpNominal   = (float) ($reservation['dp_nominal'] ?? 0);
        $opsiBayar   = (string) ($reservation['opsi_bayar'] ?? 'dp');
        $status      = (string) ($reservation['status'] ?? 'terbooking');
        $statusBayar = (string) ($reservation['status_bayar'] ?? 'menunggu_pembayaran');
        $sisaNominal = ($opsiBayar === 'dp' && $statusBayar !== 'lunas') ? max(0.0, $totalHarga - $dpNominal) : 0.0;

        $statusLabels = [
            'terbooking' => 'Dibooking',
            'selesai'    => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];
        $statusBayarLabels = [
            'dp_dibayar'          => 'DP Dibayar (30%)',
            'lunas'               => 'Lunas',
            'menunggu_pembayaran' => 'Menunggu Pembayaran',
        ];

        $cancellationPending    = $this->isCancellationPending($reservation);
        $canRequestCancellation = $status === 'terbooking' && ! $cancellationPending;

        return [
            'id'                       => (int) ($reservation['id'] ?? 0),
            'kode'                     => (string) ($reservation['kode'] ?? ''),
            'nama_ruangan'             => (string) ($reservation['nama_ruangan'] ?? '-'),
            'jenis'                    => (string) ($reservation['jenis'] ?? '-'),
            'tanggal'                  => $tanggal,
            'tanggal_indo'             => $tanggalIndo,
            'jam_mulai'                => $jamMulai,
            'jam_selesai'              => $jamSelesai,
            'jadwal_label'             => $tanggal . ' · ' . $jamMulai . '–' . $jamSelesai,
            'modal_schedule_label'     => $tanggalIndo . ' · ' . $jamMulai . '–' . $jamSelesai . ' WIB',
            'created_at_label'         => $createdAtLabel,
            'keperluan'                => trim((string) ($reservation['keperluan'] ?? '')) !== '' ? (string) $reservation['keperluan'] : '-',
            'total_harga'              => $totalHarga,
            'dp_nominal'               => $dpNominal,
            'sisa_nominal'             => $sisaNominal,
            'opsi_bayar'               => $opsiBayar,
            'opsi_bayar_label'         => $opsiBayar === 'dp' ? 'DP 30%' : 'Lunas 100%',
            'status'                   => $status,
            'status_label'             => $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)),
            'status_bayar'             => $statusBayar,
            'status_bayar_label'       => $statusBayarLabels[$statusBayar] ?? ucfirst(str_replace('_', ' ', $statusBayar)),
            'cancellation_pending'      => $cancellationPending,
            'cancellation_status'       => $reservation['cancellation_status'] ?? null,
            'cancellation_reason'       => $reservation['cancellation_reason'] ?? null,
            'cancellation_requested_at' => $reservation['cancellation_requested_at'] ?? null,
            'pembatalan_oleh'           => $reservation['pembatalan_oleh'] ?? null,
            'refund_nominal'            => (float) ($reservation['refund_nominal'] ?? 0),
            'catatan_admin'             => $reservation['catatan_admin'] ?? null,
            'can_request_cancellation'  => $canRequestCancellation,
        ];
    }

    /**
     * Menghitung rekomendasi nominal refund sesuai kebijakan pembatalan (PRD 6.5).
     *
     * @param array<string, mixed> $reservation
     *
     * @return array{percent: int, amount: float, note: string}
     */
    public function calculateSuggestedRefund(array $reservation, float $paidAmount, string $pembatalanOleh = 'pelanggan'): array
    {
        $paidAmount = max(0.0, $paidAmount);

        if ($pembatalanOleh === 'kolektif') {
            return [
                'percent' => 100,
                'amount'  => round($paidAmount, 2),
                'note'    => 'Pembatalan oleh pihak Kolektif: dana dikembalikan 100% dari yang sudah dibayar.',
            ];
        }

        if ($pembatalanOleh === 'no_show') {
            return [
                'percent' => 0,
                'amount'  => 0.0,
                'note'    => 'Pelanggan tidak hadir (no-show): tidak ada pengembalian dana (0%).',
            ];
        }

        $statusBayar = (string) ($reservation['status_bayar'] ?? 'menunggu_pembayaran');
        if ($statusBayar === 'dp_dibayar') {
            return [
                'percent' => 0,
                'amount'  => 0.0,
                'note'    => 'Reservasi opsi DP dibatalkan pelanggan: DP hangus (0%).',
            ];
        }

        if ($statusBayar === 'lunas') {
            $refTimeStr   = (string) ($reservation['cancellation_requested_at'] ?? '') ?: 'now';
            $eventTimeStr = trim((string) ($reservation['tanggal'] ?? '') . ' ' . substr((string) ($reservation['jam_mulai'] ?? '00:00:00'), 0, 5) . ':00');
            $refTime      = strtotime($refTimeStr) ?: time();
            $eventTime    = strtotime($eventTimeStr) ?: $refTime;
            $hoursBefore  = ($eventTime - $refTime) / 3600;

            if ($hoursBefore > 168) {
                $percent = 100;
                $note    = 'Reservasi lunas dibatalkan > 7 hari sebelum jadwal: refund 100%.';
            } elseif ($hoursBefore >= 72) {
                $percent = 75;
                $note    = 'Reservasi lunas dibatalkan 3–7 hari sebelum jadwal: refund 75%.';
            } elseif ($hoursBefore >= 24) {
                $percent = 50;
                $note    = 'Reservasi lunas dibatalkan 1–2 hari (24–72 jam) sebelum jadwal: refund 50%.';
            } else {
                $percent = 0;
                $note    = 'Reservasi lunas dibatalkan < 24 jam sebelum jadwal: tidak ada refund (0%).';
            }

            return [
                'percent' => $percent,
                'amount'  => round($paidAmount * ($percent / 100), 2),
                'note'    => $note,
            ];
        }

        return [
            'percent' => 0,
            'amount'  => 0.0,
            'note'    => 'Belum ada pembayaran terverifikasi (refund 0%).',
        ];
    }
}
