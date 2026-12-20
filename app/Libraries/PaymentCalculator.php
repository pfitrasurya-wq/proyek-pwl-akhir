<?php

namespace App\Libraries;

class PaymentCalculator
{
    public const DP_RATE = 0.30;

    public function calculate(float $totalHarga, float $jumlahDibayar = 0.0): array
    {
        $totalHarga    = max(0.0, round($totalHarga, 2));
        $jumlahDibayar = max(0.0, round($jumlahDibayar, 2));
        $dpAmount      = round($totalHarga * self::DP_RATE, 2);
        $sisaBayar     = max(0.0, round($totalHarga - $jumlahDibayar, 2));

        return [
            'total_harga'    => $totalHarga,
            'dp_amount'      => $dpAmount,
            'jumlah_dibayar' => $jumlahDibayar,
            'sisa_bayar'     => $sisaBayar,
            'is_dp_met'      => $jumlahDibayar >= $dpAmount && $dpAmount > 0,
            'is_fully_paid'  => $sisaBayar <= 0.0 && $totalHarga > 0,
        ];
    }

    public function payableAmount(string $opsiBayar, float $totalHarga, float $jumlahDibayar): float
    {
        $calc = $this->calculate($totalHarga, $jumlahDibayar);

        if ($opsiBayar === 'dp' && $jumlahDibayar <= 0) {
            return $calc['dp_amount'];
        }

        return $calc['sisa_bayar'];
    }
}
