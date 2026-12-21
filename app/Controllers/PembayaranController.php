<?php

namespace App\Controllers;

use App\Libraries\PaymentCalculator;
use App\Models\PaymentModel;
use App\Models\ReservationModel;
use CodeIgniter\HTTP\RedirectResponse;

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
        $reservation = $this->findOwnedReservation($reservationId);
        if (! $reservation) {
            return redirect()->to('/dashboard')->with('error', 'Reservasi tidak ditemukan atau bukan milik Anda.');
        }

        $history       = $this->payments->where('reservation_id', $reservationId)->orderBy('id', 'DESC')->findAll();
        $totalHarga    = (float) ($reservation['total_harga'] ?? 0);
        $jumlahDibayar = $this->sumPaidPayments($history);
        $calc          = $this->calculator->calculate($totalHarga, $jumlahDibayar);

        return view('pembayaran/show', [
            'reservation' => $reservation,
            'calc'        => $calc,
            'payments'    => $history,
        ]);
    }

    public function simulate(int $reservationId): RedirectResponse
    {
        $reservation = $this->findOwnedReservation($reservationId);
        if (! $reservation) {
            return redirect()->to('/dashboard')->with('error', 'Reservasi tidak ditemukan.');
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

        $now           = date('Y-m-d H:i:s');
        $kodeTransaksi = substr('CLP' . date('ymdHis') . $reservationId, 0, 25);
        $jenis         = $opsiBayar === 'lunas'
            ? 'lunas'
            : (($jumlahDibayar <= 0) ? 'dp' : 'pelunasan');

        $this->payments->insert([
            'kode_transaksi' => $kodeTransaksi,
            'reservation_id' => $reservationId,
            'jenis'          => $jenis,
            'jumlah'         => $nominalBayar,
            'metode'         => $metode,
            'channel'        => substr($channel, 0, 30),
            'kode_bayar'     => 'SIM-' . strtoupper(bin2hex(random_bytes(4))),
            'status'         => 'berhasil',
            'expired_at'     => date('Y-m-d H:i:s', strtotime('+24 hours')),
            'paid_at'        => $now,
        ]);

        $newPaid      = round($jumlahDibayar + $nominalBayar, 2);
        $newRemaining = max(0.0, round($totalHarga - $newPaid, 2));
        $statusBayar  = $newRemaining <= 0 ? 'lunas' : 'dp_dibayar';
        $dpNominal    = (float) ($reservation['dp_nominal'] ?? 0) > 0
            ? (float) $reservation['dp_nominal']
            : $this->calculator->calculate($totalHarga)['dp_amount'];

        $updateData = [
            'dp_nominal'   => $dpNominal,
            'status_bayar' => $statusBayar,
        ];
        $this->reservations->update($reservationId, $updateData);
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to("/reservasi/{$reservationId}/bayar")->with('error', 'Simulasi pembayaran gagal.');
        }

        return redirect()->to("/reservasi/{$reservationId}/kwitansi")->with('success', 'Pembayaran Collabo Pay berhasil disimulasikan.');
    }

    public function receipt(int $reservationId)
    {
        $reservation = $this->findOwnedReservation($reservationId);
        if (! $reservation) {
            return redirect()->to('/dashboard')->with('error', 'Kwitansi tidak tersedia.');
        }

        $history       = $this->payments->where('reservation_id', $reservationId)->orderBy('id', 'DESC')->findAll();
        $totalHarga    = (float) ($reservation['total_harga'] ?? 0);
        $jumlahDibayar = $this->sumPaidPayments($history);
        $calc          = $this->calculator->calculate($totalHarga, $jumlahDibayar);

        return view('pembayaran/receipt', [
            'reservation' => $reservation,
            'calc'        => $calc,
            'payments'    => $history,
        ]);
    }

    public function settle(int $reservationId): RedirectResponse
    {
        $reservation = $this->reservations->find($reservationId);
        if (! $reservation) {
            return redirect()->to('/admin/dashboard')->with('error', 'Reservasi tidak ditemukan.');
        }

        $history       = $this->payments->where('reservation_id', $reservationId)->findAll();
        $totalHarga    = (float) ($reservation['total_harga'] ?? 0);
        $jumlahDibayar = $this->sumPaidPayments($history);
        if (($reservation['status_bayar'] ?? '') === 'dp_dibayar') {
            $jumlahDibayar = max($jumlahDibayar, (float) ($reservation['dp_nominal'] ?? 0));
        }
        $sisaBayar     = max(0.0, round($totalHarga - $jumlahDibayar, 2));
        $now           = date('Y-m-d H:i:s');

        $db = \Config\Database::connect();
        $db->transStart();

        if ($sisaBayar > 0) {
            $jenis = $jumlahDibayar > 0 ? 'pelunasan' : 'lunas';
            $this->payments->insert([
                'kode_transaksi' => substr('ADM' . date('ymdHis') . $reservationId, 0, 25),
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
            'status_bayar' => 'lunas',
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'Pelunasan admin gagal diproses.');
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
