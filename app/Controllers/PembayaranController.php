<?php

namespace App\Controllers;

use App\Libraries\PaymentCalculator;
use App\Models\PaymentModel;
use App\Models\ReservationModel;
use CodeIgniter\HTTP\RedirectResponse;
use DateTimeImmutable;
use DateTimeZone;

class PembayaranController extends BaseController
{
    protected ReservationModel $reservations;
    protected PaymentModel $payments;
    protected PaymentCalculator $calculator;

    public function __construct()
    {
        $this->reservations = new ReservationModel();
        $this->payments     = new PaymentModel();
        $this->calculator   = new PaymentCalculator();
    }

    public function show(int $reservationId)
    {
        $this->reservations->expireOverduePayments();

        $reservation = $this->findOwnedReservation($reservationId);
        if (! $reservation) {
            return redirect()->to('/rooms')->with('error', 'Reservasi tidak ditemukan atau bukan milik Anda.');
        }

        $history       = $this->payments->where('reservation_id', $reservationId)->orderBy('id', 'DESC')->findAll();
        $totalHarga    = (float) ($reservation['total_harga'] ?? 0);
        $jumlahDibayar = $this->sumPaidPayments($history);
        $calc          = $this->calculator->calculate($totalHarga, $jumlahDibayar);

        $tz               = new DateTimeZone('Asia/Jakarta');
        $now              = new DateTimeImmutable('now', $tz);
        $remainingSeconds = 0;
        $isExpired        = ($reservation['status'] ?? '') === 'dibatalkan';

        if (! $isExpired && ($reservation['status_bayar'] ?? '') === 'menunggu_pembayaran' && ! empty($reservation['batas_bayar'])) {
            $deadline = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $reservation['batas_bayar'], $tz);
            if ($deadline) {
                $remainingSeconds = max(0, $deadline->getTimestamp() - $now->getTimestamp());
                if ($remainingSeconds <= 0) {
                    $isExpired = true;
                }
            }
        }

        $room = (new \App\Models\RoomModel())->find((int) ($reservation['room_id'] ?? 0));
        if ($room !== null) {
            $reservation['room_name'] = (string) $room['nama_ruangan'];
        }

        return view('pembayaran/show', [
            'reservation'      => $reservation,
            'calc'             => $calc,
            'isExpired'        => $isExpired,
            'remainingSeconds' => $remainingSeconds,
        ]);
    }

    public function simulate(int $reservationId): RedirectResponse
    {
        $this->reservations->expireOverduePayments();

        $reservation = $this->findOwnedReservation($reservationId);
        if (! $reservation) {
            return redirect()->to('/rooms')->with('error', 'Reservasi tidak ditemukan.');
        }

        if (($reservation['status'] ?? '') === 'dibatalkan') {
            return redirect()->to("/reservasi/{$reservationId}/bayar")
                ->with('error', 'Batas waktu pembayaran 15 menit telah habis. Reservasi dibatalkan otomatis oleh sistem.');
        }

        $history       = $this->payments->where('reservation_id', $reservationId)->findAll();
        $totalHarga    = (float) ($reservation['total_harga'] ?? 0);
        $jumlahDibayar = $this->sumPaidPayments($history);

        $opsiBayar = (string) ($this->request->getPost('opsi_bayar') ?: ($reservation['opsi_bayar'] ?? 'dp'));
        $metode    = (string) ($this->request->getPost('metode') ?: 'qris');
        if (! in_array($metode, ['qris', 'transfer', 'ewallet'], true)) {
            $metode = 'qris';
        }
        $channel = (string) ($this->request->getPost('channel') ?: 'COLLABO_SIM');

        $nominalBayar = $this->calculator->payableAmount($opsiBayar, $totalHarga, $jumlahDibayar);
        if ($nominalBayar <= 0) {
            return redirect()->to("/reservasi/{$reservationId}/bayar")->with('info', 'Reservasi sudah lunas.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $db->query('SELECT * FROM rooms WHERE id = ? FOR UPDATE', [(int) $reservation['room_id']]);

        $oldStatus = (string) ($reservation['status'] ?? '');
        if ($oldStatus === 'menunggu') {
            $conflict = $this->reservations
                ->where('id !=', $reservationId)
                ->where('room_id', (int) $reservation['room_id'])
                ->where('tanggal', (string) $reservation['tanggal'])
                ->whereIn('status', ['terbooking', 'selesai'])
                ->groupStart()
                    ->where('jam_mulai <', (string) $reservation['jam_selesai'])
                    ->where('jam_selesai >', (string) $reservation['jam_mulai'])
                ->groupEnd()
                ->first();

            if ($conflict !== null) {
                $db->transComplete();
                return redirect()->to("/reservasi/{$reservationId}/bayar")
                    ->with('error', 'Jadwal ruangan pada jam tersebut sudah lebih dulu terbooking oleh pelanggan lain.');
            }
        }

        $nowObj        = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $now           = $nowObj->format('Y-m-d H:i:s');
        $expiredAt     = $nowObj->modify('+24 hours')->format('Y-m-d H:i:s');
        $jenis         = $opsiBayar === 'lunas'
            ? 'lunas'
            : (($jumlahDibayar <= 0) ? 'dp' : 'pelunasan');

        // Gunakan kembali transaksi berstatus 'menunggu' bila sudah dibuat saat reservasi (BR-24)
        $pendingPayment = $this->payments
            ->where('reservation_id', $reservationId)
            ->where('status', 'menunggu')
            ->orderBy('id', 'DESC')
            ->first();

        if ($pendingPayment !== null) {
            $this->payments->update((int) $pendingPayment['id'], [
                'jenis'      => $jenis,
                'jumlah'     => $nominalBayar,
                'metode'     => $metode,
                'channel'    => substr($channel, 0, 30),
                'kode_bayar' => 'SIM-' . strtoupper(bin2hex(random_bytes(4))),
                'status'     => 'berhasil',
                'paid_at'    => $now,
            ]);
        } else {
            $kodeTransaksi = substr('CLP' . $nowObj->format('ymdHis') . $reservationId, 0, 25);
            $this->payments->insert([
                'kode_transaksi' => $kodeTransaksi,
                'reservation_id' => $reservationId,
                'jenis'          => $jenis,
                'jumlah'         => $nominalBayar,
                'metode'         => $metode,
                'channel'        => substr($channel, 0, 30),
                'kode_bayar'     => 'SIM-' . strtoupper(bin2hex(random_bytes(4))),
                'status'         => 'berhasil',
                'expired_at'     => $expiredAt,
                'paid_at'        => $now,
            ]);
        }

        $newPaid      = round($jumlahDibayar + $nominalBayar, 2);
        $newRemaining = max(0.0, round($totalHarga - $newPaid, 2));
        $statusBayar  = $newRemaining <= 0 ? 'lunas' : 'dp_dibayar';
        $dpNominal    = (float) ($reservation['dp_nominal'] ?? 0) > 0
            ? (float) $reservation['dp_nominal']
            : $this->calculator->calculate($totalHarga)['dp_amount'];

        $updateData = [
            'status'       => $oldStatus === 'menunggu' ? 'terbooking' : $oldStatus,
            'dp_nominal'   => $dpNominal,
            'status_bayar' => $statusBayar,
        ];
        $this->reservations->update($reservationId, $updateData);

        if ($oldStatus === 'menunggu') {
            $this->reservations->cancelConflictingWaitingReservations(
                (int) $reservation['room_id'],
                (string) $reservation['tanggal'],
                (string) $reservation['jam_mulai'],
                (string) $reservation['jam_selesai'],
                $reservationId
            );
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to("/reservasi/{$reservationId}/bayar")->with('error', 'Simulasi pembayaran gagal.');
        }

        return redirect()->to("/reservasi/{$reservationId}/kwitansi")->with('success', 'Pembayaran berhasil! Reservasi Anda kini berstatus Terbooking.');
    }

    public function receipt(int $reservationId)
    {
        $this->reservations->expireOverduePayments();

        $reservation = $this->findOwnedReservation($reservationId);
        if (! $reservation) {
            return redirect()->to('/rooms')->with('error', 'Kwitansi tidak tersedia.');
        }

        $history       = $this->payments->where('reservation_id', $reservationId)->orderBy('id', 'DESC')->findAll();
        $totalHarga    = (float) ($reservation['total_harga'] ?? 0);
        $jumlahDibayar = $this->sumPaidPayments($history);
        $calc          = $this->calculator->calculate($totalHarga, $jumlahDibayar);

        $room = (new \App\Models\RoomModel())->find((int) ($reservation['room_id'] ?? 0));
        if ($room !== null) {
            $reservation['room_name'] = (string) $room['nama_ruangan'];
        }

        return view('pembayaran/receipt', [
            'reservation' => $reservation,
            'calc'        => $calc,
            'payments'    => $history,
        ]);
    }

    /**
     * Mengonfirmasi penerimaan DP 30% di kasir untuk metode bayar di tempat.
     * Jika status sebelumnya 'menunggu', sistem mengecek bentrok (siapa cepat bayar dia dapat),
     * mengunci jadwal menjadi 'terbooking', dan membatalkan antrean 'menunggu' lain yang beririsan.
     */
    public function confirmDp(int $reservationId): RedirectResponse
    {
        $reservation = $this->reservations->find($reservationId);
        if (! $reservation) {
            return redirect()->to('/admin/reservations')->with('error', 'Reservasi tidak ditemukan.');
        }

        if (! in_array(($reservation['status'] ?? ''), ['menunggu', 'terbooking'], true)) {
            return redirect()->back()->with('error', 'Hanya reservasi berstatus Menunggu Bayar atau Dibooking yang dapat dikonfirmasi DP.');
        }

        if (($reservation['opsi_bayar'] ?? '') !== 'dp' || ($reservation['status_bayar'] ?? '') !== 'menunggu_pembayaran') {
            return redirect()->back()->with('error', 'Reservasi ini tidak dalam status menunggu pembayaran DP.');
        }

        $totalHarga = (float) ($reservation['total_harga'] ?? 0);
        $dpNominal  = (float) ($reservation['dp_nominal'] ?? 0) > 0
            ? (float) $reservation['dp_nominal']
            : $this->calculator->calculate($totalHarga)['dp_amount'];

        $nowObj = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $now    = $nowObj->format('Y-m-d H:i:s');

        $db = \Config\Database::connect();
        $db->transStart();

        $db->query('SELECT * FROM rooms WHERE id = ? FOR UPDATE', [(int) $reservation['room_id']]);

        if (($reservation['status'] ?? '') === 'menunggu') {
            $conflict = $this->reservations
                ->where('id !=', $reservationId)
                ->where('room_id', (int) $reservation['room_id'])
                ->where('tanggal', (string) $reservation['tanggal'])
                ->whereIn('status', ['terbooking', 'selesai'])
                ->groupStart()
                    ->where('jam_mulai <', (string) $reservation['jam_selesai'])
                    ->where('jam_selesai >', (string) $reservation['jam_mulai'])
                ->groupEnd()
                ->first();

            if ($conflict !== null) {
                $db->transComplete();
                return redirect()->back()->with('error', 'Jadwal ruangan pada jam tersebut sudah lebih dulu terbooking oleh pelanggan lain.');
            }
        }

        $this->payments->insert([
            'kode_transaksi' => substr('ADMDP' . $nowObj->format('ymdHis') . $reservationId, 0, 25),
            'reservation_id' => $reservationId,
            'jenis'          => 'dp',
            'jumlah'         => $dpNominal,
            'metode'         => 'transfer',
            'channel'        => 'KASIR_DP',
            'kode_bayar'     => 'DP-' . strtoupper(bin2hex(random_bytes(4))),
            'status'         => 'berhasil',
            'expired_at'     => $now,
            'paid_at'        => $now,
        ]);

        $this->reservations->update($reservationId, [
            'status'       => 'terbooking',
            'dp_nominal'   => $dpNominal,
            'status_bayar' => 'dp_dibayar',
        ]);

        $this->reservations->cancelConflictingWaitingReservations(
            (int) $reservation['room_id'],
            (string) $reservation['tanggal'],
            (string) $reservation['jam_mulai'],
            (string) $reservation['jam_selesai'],
            $reservationId
        );

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'Konfirmasi penerimaan DP gagal diproses.');
        }

        return redirect()->back()->with('success', 'DP 30% di tempat berhasil dikonfirmasi. Reservasi kini berstatus Dibooking dan jadwal ruangan terkunci.');
    }

    public function settle(int $reservationId): RedirectResponse
    {
        $reservation = $this->reservations->find($reservationId);
        if (! $reservation) {
            return redirect()->to('/admin/dashboard')->with('error', 'Reservasi tidak ditemukan.');
        }

        if (($reservation['status'] ?? '') === 'dibatalkan') {
            return redirect()->back()->with('error', 'Reservasi yang sudah dibatalkan tidak dapat dilunasi.');
        }

        $oldStatus     = (string) ($reservation['status'] ?? '');
        $oldPayStatus  = (string) ($reservation['status_bayar'] ?? '');
        $history       = $this->payments->where('reservation_id', $reservationId)->findAll();
        $totalHarga    = (float) ($reservation['total_harga'] ?? 0);
        $jumlahDibayar = $this->sumPaidPayments($history);
        if ($oldPayStatus === 'dp_dibayar') {
            $jumlahDibayar = max($jumlahDibayar, (float) ($reservation['dp_nominal'] ?? 0));
        }
        $sisaBayar = max(0.0, round($totalHarga - $jumlahDibayar, 2));
        $nowObj    = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $now       = $nowObj->format('Y-m-d H:i:s');

        $db = \Config\Database::connect();
        $db->transStart();

        $db->query('SELECT * FROM rooms WHERE id = ? FOR UPDATE', [(int) $reservation['room_id']]);

        if ($oldStatus === 'menunggu') {
            $conflict = $this->reservations
                ->where('id !=', $reservationId)
                ->where('room_id', (int) $reservation['room_id'])
                ->where('tanggal', (string) $reservation['tanggal'])
                ->whereIn('status', ['terbooking', 'selesai'])
                ->groupStart()
                    ->where('jam_mulai <', (string) $reservation['jam_selesai'])
                    ->where('jam_selesai >', (string) $reservation['jam_mulai'])
                ->groupEnd()
                ->first();

            if ($conflict !== null) {
                $db->transComplete();
                return redirect()->back()->with('error', 'Jadwal ruangan pada jam tersebut sudah lebih dulu terbooking oleh pelanggan lain.');
            }
        }

        if ($sisaBayar > 0) {
            $jenis = $jumlahDibayar > 0 ? 'pelunasan' : 'lunas';
            $this->payments->insert([
                'kode_transaksi' => substr('ADM' . $nowObj->format('ymdHis') . $reservationId, 0, 25),
                'reservation_id' => $reservationId,
                'jenis'          => $jenis,
                'jumlah'         => $sisaBayar,
                'metode'         => 'transfer',
                'channel'        => 'ADMIN_SETTLEMENT',
                'kode_bayar'     => 'ADM-' . strtoupper(bin2hex(random_bytes(4))),
                'status'         => 'berhasil',
                'expired_at'     => $now,
                'paid_at'        => $now,
            ]);
        }

        $this->reservations->update($reservationId, [
            'status'       => $oldStatus === 'menunggu' ? 'terbooking' : $oldStatus,
            'status_bayar' => 'lunas',
        ]);

        if ($oldStatus === 'menunggu') {
            $this->reservations->cancelConflictingWaitingReservations(
                (int) $reservation['room_id'],
                (string) $reservation['tanggal'],
                (string) $reservation['jam_mulai'],
                (string) $reservation['jam_selesai'],
                $reservationId
            );
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'Pelunasan admin gagal diproses.');
        }

        if ($oldPayStatus === 'menunggu_pembayaran' && ($reservation['opsi_bayar'] ?? '') === 'lunas') {
            return redirect()->back()->with('success', 'Pembayaran lunas di tempat berhasil dikonfirmasi. Reservasi kini berstatus Dibooking dan jadwal ruangan terkunci.');
        }

        return redirect()->back()->with('success', 'Reservasi berhasil dilunasi oleh admin.');
    }

    private function sumPaidPayments(array $payments): float
    {
        $sum = 0.0;
        foreach ($payments as $row) {
            if (($row['status'] ?? '') === 'berhasil') {
                $sum += (float) ($row['jumlah'] ?? 0);
            }
        }

        return round($sum, 2);
    }

    private function findOwnedReservation(int $reservationId): ?array
    {
        $reservation = $this->reservations->find($reservationId);
        if (! $reservation) {
            return null;
        }

        $userId = session()->get('user_id');
        $role   = session()->get('role');

        if ($role === 'admin') {
            return $reservation;
        }

        if (! $userId || (int) $reservation['user_id'] !== (int) $userId) {
            return null;
        }

        return $reservation;
    }
}
