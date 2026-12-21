<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTimeImmutable;
use DateTimeZone;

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
        'reschedule_status', 'reschedule_tanggal', 'reschedule_jam_mulai',
        'reschedule_jam_selesai', 'reschedule_reason', 'reschedule_requested_at',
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
    public function getBookedSlotsByRoomAndDate(int $roomId, string $tanggal, ?int $excludeReservationId = null): array
    {
        if ($roomId <= 0 || $tanggal === '') {
            return [];
        }

        $builder = $this->select('jam_mulai, jam_selesai, status')
            ->where('room_id', $roomId)
            ->where('tanggal', $tanggal)
            ->whereIn('status', ['terbooking', 'selesai']);

        if ($excludeReservationId !== null && $excludeReservationId > 0) {
            $builder->where('id !=', $excludeReservationId);
        }

        $reservations = $builder->orderBy('jam_mulai', 'ASC')->findAll();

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
        return $this->select('reservations.*, rooms.nama_ruangan, rooms.jenis, rooms.harga_per_jam')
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
        $row = $this->select('reservations.*, rooms.nama_ruangan, rooms.jenis, rooms.harga_per_jam')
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
     * Mengecek apakah pengajuan perubahan jadwal (reschedule) sedang menunggu tinjauan admin.
     *
     * @param array<string, mixed> $reservation
     */
    public function isReschedulePending(array $reservation): bool
    {
        return ($reservation['reschedule_status'] ?? null) === 'pending'
            || ($reservation['pengajuan'] ?? null) === 'reschedule';
    }

    /**
     * Menghitung nominal pembayaran yang benar-benar sudah diterima untuk suatu reservasi.
     *
     * @param array<string, mixed> $reservation
     */
    public function calculatePaidAmount(array $reservation): float
    {
        $reservationId = (int) ($reservation['id'] ?? 0);
        $paid          = 0.0;

        if ($reservationId > 0) {
            $payments = (new PaymentModel())
                ->where('reservation_id', $reservationId)
                ->where('status', 'berhasil')
                ->findAll();

            foreach ($payments as $payment) {
                $paid += (float) ($payment['jumlah'] ?? 0);
            }
        }

        $statusBayar = (string) ($reservation['status_bayar'] ?? 'menunggu_pembayaran');
        if ($statusBayar === 'lunas') {
            $paid = max($paid, (float) ($reservation['total_harga'] ?? 0), (float) ($reservation['dp_nominal'] ?? 0));
        } elseif ($statusBayar === 'dp_dibayar') {
            $paid = max($paid, (float) ($reservation['dp_nominal'] ?? 0));
        }

        return round(max(0.0, $paid), 2);
    }

    /**
     * Mengecek apakah waktu saat ini (WIB) masih minimal $minHours jam sebelum jadwal mulai.
     *
     * @param array<string, mixed> $reservation
     */
    public function hasHoursBeforeStart(array $reservation, float $minHours = 24.0): bool
    {
        $tz           = new DateTimeZone('Asia/Jakarta');
        $tanggal      = trim((string) ($reservation['tanggal'] ?? ''));
        $jamMulai     = substr(trim((string) ($reservation['jam_mulai'] ?? '00:00:00')), 0, 5);
        $eventTimeStr = $tanggal . ' ' . $jamMulai . ':00';

        $eventTime = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $eventTimeStr, $tz);
        if (! $eventTime) {
            return false;
        }

        $now         = new DateTimeImmutable('now', $tz);
        $hoursBefore = ($eventTime->getTimestamp() - $now->getTimestamp()) / 3600;

        return $hoursBefore >= $minHours;
    }

    /**
     * Mengecek apakah reservasi memenuhi syarat untuk diajukan reschedule (PRD 6.5.C & BR-18).
     *
     * @param array<string, mixed> $reservation
     */
    public function canRequestReschedule(array $reservation): bool
    {
        return ($reservation['status'] ?? '') === 'terbooking'
            && (int) ($reservation['jumlah_reschedule'] ?? 0) < 1
            && ! $this->isCancellationPending($reservation)
            && ! $this->isReschedulePending($reservation);
    }

    /**
     * Membatalkan otomatis reservasi online yang pembayaran awalnya melewati batas 15 menit (FR-18, BR-22)
     * dan menandai transaksi menunggu yang kedaluwarsa tanpa membatalkan reservasi pelunasan sisa DP.
     */
    public function expireOverduePayments(): int
    {
        $tz  = new DateTimeZone('Asia/Jakarta');
        $now = (new DateTimeImmutable('now', $tz))->format('Y-m-d H:i:s');

        $paymentModel = new PaymentModel();

        $overdueReservations = $this->whereIn('status', ['menunggu', 'terbooking'])
            ->where('metode_bayar', 'online')
            ->where('status_bayar', 'menunggu_pembayaran')
            ->where('batas_bayar IS NOT NULL', null, false)
            ->where('batas_bayar <', $now)
            ->findAll();

        $expiredCount = 0;

        foreach ($overdueReservations as $reservation) {
            $reservationId = (int) $reservation['id'];

            $hasSuccessPayment = $paymentModel
                ->where('reservation_id', $reservationId)
                ->where('status', 'berhasil')
                ->countAllResults() > 0;

            if ($hasSuccessPayment) {
                continue;
            }

            $paymentModel
                ->where('reservation_id', $reservationId)
                ->where('status', 'menunggu')
                ->set(['status' => 'kedaluwarsa'])
                ->update();

            $this->update($reservationId, [
                'status'        => 'dibatalkan',
                'pengajuan'     => null,
                'catatan_admin' => 'Dibatalkan otomatis oleh sistem karena batas waktu pembayaran 15 menit telah habis.',
            ]);

            $expiredCount++;
        }

        // Transaksi pelunasan sisa DP yang melewati batas waktu hanya menjadi kedaluwarsa
        // tanpa membatalkan reservasi aktif (PRD 6.6.B).
        $paymentModel
            ->where('status', 'menunggu')
            ->where('expired_at IS NOT NULL', null, false)
            ->where('expired_at <', $now)
            ->set(['status' => 'kedaluwarsa'])
            ->update();

        return $expiredCount;
    }

    /**
     * Membatalkan otomatis reservasi Bayar di Tempat yang masih berstatus 'menunggu'
     * bila slotnya sudah lebih dulu terbooking oleh pelanggan lain (siapa cepat bayar dia dapat).
     */
    public function cancelConflictingWaitingReservations(
        int $roomId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        int $excludeReservationId = 0
    ): int {
        $start = strlen($jamMulai) === 5 ? $jamMulai . ':00' : $jamMulai;
        $end   = strlen($jamSelesai) === 5 ? $jamSelesai . ':00' : $jamSelesai;

        $builder = $this->where('room_id', $roomId)
            ->where('tanggal', $tanggal)
            ->where('status', 'menunggu')
            ->groupStart()
                ->where('jam_mulai <', $end)
                ->where('jam_selesai >', $start)
            ->groupEnd();

        if ($excludeReservationId > 0) {
            $builder->where('id !=', $excludeReservationId);
        }

        $waitingList = $builder->findAll();
        foreach ($waitingList as $row) {
            $this->update((int) $row['id'], [
                'status'        => 'dibatalkan',
                'pengajuan'     => null,
                'catatan_admin' => 'Dibatalkan otomatis karena slot ruangan sudah lebih dulu terbooking oleh pelanggan lain.',
            ]);
        }

        return count($waitingList);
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
        $paidAmount  = $this->calculatePaidAmount($reservation);
        $sisaNominal = ($statusBayar !== 'lunas') ? max(0.0, $totalHarga - $paidAmount) : 0.0;

        $durationHours = max(0.0, (strtotime('1970-01-01 ' . $jamSelesai) - strtotime('1970-01-01 ' . $jamMulai)) / 3600);
        $hargaPerJam   = (float) ($reservation['harga_per_jam'] ?? 0);
        if ($hargaPerJam <= 0 && $durationHours > 0) {
            $hargaPerJam = round($totalHarga / $durationHours, 2);
        }

        $statusLabels = [
            'menunggu'   => 'Menunggu Bayar',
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
        $reschedulePending      = $this->isReschedulePending($reservation);
        $canRequestCancellation = $status === 'terbooking' && ! $cancellationPending && ! $reschedulePending;
        $canRequestReschedule   = $this->canRequestReschedule($reservation);

        $rescheduleUnder24h    = $status === 'terbooking' && ! $this->hasHoursBeforeStart($reservation, 24.0);
        $rescheduleBlockReason = null;
        if (! $canRequestReschedule) {
            if ((int) ($reservation['jumlah_reschedule'] ?? 0) >= 1) {
                $rescheduleBlockReason = 'Kuota reschedule (maksimal 1 kali) sudah digunakan.';
            } elseif ($cancellationPending || $reschedulePending) {
                $rescheduleBlockReason = 'Pengajuan sebelumnya masih sedang ditinjau oleh admin.';
            }
        }

        return [
            'id'                       => (int) ($reservation['id'] ?? 0),
            'room_id'                  => (int) ($reservation['room_id'] ?? 0),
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
            'harga_per_jam'            => $hargaPerJam,
            'paid_amount'              => $paidAmount,
            'total_harga'              => $totalHarga,
            'dp_nominal'               => $dpNominal,
            'sisa_nominal'             => $sisaNominal,
            'opsi_bayar'               => $opsiBayar,
            'opsi_bayar_label'         => $opsiBayar === 'dp' ? 'DP 30%' : 'Lunas 100%',
            'metode_bayar'             => (string) ($reservation['metode_bayar'] ?? 'di_tempat'),
            'batas_bayar'              => $reservation['batas_bayar'] ?? null,
            'status'                   => $status,
            'status_label'             => $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)),
            'status_bayar'             => $statusBayar,
            'status_bayar_label'       => $statusBayarLabels[$statusBayar] ?? ucfirst(str_replace('_', ' ', $statusBayar)),
            'jumlah_reschedule'         => (int) ($reservation['jumlah_reschedule'] ?? 0),
            'cancellation_pending'      => $cancellationPending,
            'cancellation_status'       => $reservation['cancellation_status'] ?? null,
            'cancellation_reason'       => $reservation['cancellation_reason'] ?? null,
            'cancellation_requested_at' => $reservation['cancellation_requested_at'] ?? null,
            'reschedule_pending'        => $reschedulePending,
            'reschedule_status'         => $reservation['reschedule_status'] ?? null,
            'reschedule_tanggal'        => $reservation['reschedule_tanggal'] ?? null,
            'reschedule_jam_mulai'      => ! empty($reservation['reschedule_jam_mulai']) ? substr((string) $reservation['reschedule_jam_mulai'], 0, 5) : null,
            'reschedule_jam_selesai'    => ! empty($reservation['reschedule_jam_selesai']) ? substr((string) $reservation['reschedule_jam_selesai'], 0, 5) : null,
            'reschedule_reason'         => $reservation['reschedule_reason'] ?? null,
            'reschedule_requested_at'   => $reservation['reschedule_requested_at'] ?? null,
            'pembatalan_oleh'           => $reservation['pembatalan_oleh'] ?? null,
            'refund_nominal'            => (float) ($reservation['refund_nominal'] ?? 0),
            'catatan_admin'             => $reservation['catatan_admin'] ?? null,
            'can_request_cancellation'  => $canRequestCancellation,
            'can_request_reschedule'    => $canRequestReschedule,
            'reschedule_under_24h'      => $rescheduleUnder24h,
            'reschedule_block_reason'   => $rescheduleBlockReason,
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
            $tz           = new DateTimeZone('Asia/Jakarta');
            $refTimeStr   = trim((string) ($reservation['cancellation_requested_at'] ?? ''));
            $eventTimeStr = trim((string) ($reservation['tanggal'] ?? '') . ' ' . substr((string) ($reservation['jam_mulai'] ?? '00:00:00'), 0, 5) . ':00');

            $refTime = $refTimeStr !== ''
                ? (DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $refTimeStr, $tz) ?: new DateTimeImmutable($refTimeStr, $tz))
                : new DateTimeImmutable('now', $tz);
            $eventTime = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $eventTimeStr, $tz) ?: $refTime;

            $hoursBefore = ($eventTime->getTimestamp() - $refTime->getTimestamp()) / 3600;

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
