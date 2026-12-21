<?= $this->extend('layouts/user') ?>
<?= $this->section('content') ?>
<?php
$statusBayar = (string) ($reservation['status_bayar'] ?? 'menunggu_pembayaran');
$badgeText   = match ($statusBayar) {
    'lunas'      => 'Lunas',
    'dp_dibayar' => 'DP Dibayar (30%)',
    default      => 'Belum Bayar',
};
$statusRsv = match ((string) ($reservation['status'] ?? 'terbooking')) {
    'selesai'    => 'Selesai',
    'dibatalkan' => 'Dibatalkan',
    default      => 'Dibooking',
};
$latestPayment = $payments[0] ?? null;
$totalHarga    = (float) ($reservation['total_harga'] ?? 0);
$jumlahDibayar = (float) ($calc['jumlah_dibayar'] ?? 0);
$sisaBayar     = (float) ($calc['sisa_bayar'] ?? max(0, $totalHarga - $jumlahDibayar));
$roomName      = $reservation['room_name'] ?? ('Ruangan #' . ($reservation['room_id'] ?? '-'));
$tanggalLabel  = $reservation['tanggal'] ?? '-';
$jamLabel      = substr((string) ($reservation['jam_mulai'] ?? ''), 0, 5) . '–' . substr((string) ($reservation['jam_selesai'] ?? ''), 0, 5) . ' WIB';
?>

<style>
    .kc-rec-page { max-width: 1040px; margin: 32px auto; padding: 0 16px 48px; color: #2f241d; }
    .kc-crumb { font-size: 12px; letter-spacing: .08em; text-transform: uppercase; color: #7c5c3b; font-weight: 700; margin-bottom: 6px; }
    .kc-rec-title { margin: 0; font-size: 32px; font-weight: 700; }
    .kc-rec-sub { margin: 6px 0 18px; color: #6e5e51; font-size: 15px; }
    .kc-banner { display: flex; justify-content: space-between; align-items: center; gap: 12px; background: #eef6ef; border: 1px solid #b7dec0; border-radius: 14px; padding: 14px 18px; margin-bottom: 20px; color: #1f5c31; }
    .kc-grid-2 { display: grid; grid-template-columns: 1.35fr 1fr; gap: 18px; margin-bottom: 20px; }
    .kc-card { background: #fbf7f0; border: 1px solid #e6dccb; border-radius: 18px; padding: 22px; }
    .kc-card-head { display: flex; justify-content: space-between; align-items: center; padding-bottom: 12px; margin-bottom: 12px; border-bottom: 1px solid #e6dccb; }
    .kc-card-title { margin: 0; font-size: 20px; font-weight: 700; }
    .kc-tag { background: #efe4d2; color: #5c4028; font-size: 11px; font-weight: 700; letter-spacing: .06em; padding: 4px 10px; border-radius: 999px; text-transform: uppercase; }
    .kc-row { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; font-size: 15px; }
    .kc-row-label { color: #6e5e51; }
    .kc-divider { border-top: 1px solid #e6dccb; margin: 6px 0; }
    .kc-table-wrap { overflow-x: auto; }
    table.kc-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    table.kc-table th { text-align: left; padding: 10px; color: #6e5e51; border-bottom: 1px solid #e6dccb; white-space: nowrap; }
    table.kc-table td { padding: 10px; border-bottom: 1px solid #efe7da; white-space: nowrap; }
    .kc-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px; }
    .kc-btn { display: inline-block; padding: 11px 16px; border-radius: 11px; text-decoration: none; font-weight: 600; font-size: 14px; }
    .kc-btn-primary { background: #5c4028; color: #fff; }
    .kc-btn-secondary { background: #efe4d2; color: #2f241d; border: 1px solid #d9c8b2; }
    @media (max-width: 820px) { .kc-grid-2 { grid-template-columns: 1fr; } }
</style>

<div class="kc-rec-page">
    <div class="kc-crumb">Reservasi / Bukti Pembayaran</div>
    <h1 class="kc-rec-title">Pembayaran Berhasil</h1>
    <p class="kc-rec-sub">Pembayaran simulasi tercatat untuk reservasi <?= esc($roomName) ?>.</p>

    <div class="kc-banner">
        <div>
            <strong>&#10003; Pembayaran berhasil disimulasikan</strong>
            <div style="font-size: 13px; margin-top: 2px;">Bukti di bawah ini bukan bukti transfer bank atau transaksi nyata.</div>
        </div>
        <strong style="font-size: 14px;"><?= esc($badgeText) ?></strong>
    </div>

    <div class="kc-grid-2">
        <div class="kc-card">
            <div class="kc-card-head">
                <h2 class="kc-card-title">Bukti Pembayaran</h2>
                <span class="kc-tag">Simulasi</span>
            </div>
            <div class="kc-row"><span class="kc-row-label">Kode reservasi</span><strong><?= esc($reservation['kode']) ?></strong></div>
            <div class="kc-row"><span class="kc-row-label">Pelanggan</span><strong><?= esc(session()->get('nama') ?? session()->get('name') ?? 'Pelanggan') ?></strong></div>
            <div class="kc-row"><span class="kc-row-label">Status pembayaran</span><strong style="color: #166534;"><?= esc($badgeText) ?></strong></div>
            <div class="kc-row"><span class="kc-row-label">Metode pembayaran</span><strong><?= esc(strtoupper((string) ($latestPayment['metode'] ?? '-'))) ?></strong></div>
            <div class="kc-divider"></div>
            <div class="kc-row"><span class="kc-row-label">Total reservasi</span><strong>Rp <?= number_format($totalHarga, 0, ',', '.') ?></strong></div>
            <div class="kc-row"><span class="kc-row-label">Jumlah dibayar</span><strong>Rp <?= number_format($jumlahDibayar, 0, ',', '.') ?></strong></div>
            <div class="kc-row"><span class="kc-row-label">Sisa pelunasan</span><strong>Rp <?= number_format($sisaBayar, 0, ',', '.') ?></strong></div>
        </div>

        <div class="kc-card">
            <div class="kc-card-head">
                <h2 class="kc-card-title">Detail Reservasi</h2>
            </div>
            <div class="kc-row"><span class="kc-row-label">Ruangan</span><strong><?= esc($roomName) ?></strong></div>
            <div class="kc-row"><span class="kc-row-label">Tanggal</span><strong><?= esc($tanggalLabel) ?></strong></div>
            <div class="kc-row"><span class="kc-row-label">Jam</span><strong><?= esc($jamLabel) ?></strong></div>
            <div class="kc-row"><span class="kc-row-label">Status reservasi</span><strong style="color: #166534;"><?= esc($statusRsv) ?></strong></div>
            <p class="kc-rec-sub" style="margin: 14px 0 0; font-size: 14px;">Jadwal sudah terkunci untuk reservasi ini.</p>
        </div>
    </div>

    <div class="kc-card">
        <div class="kc-card-head">
            <h2 class="kc-card-title">Riwayat Transaksi</h2>
            <span class="kc-tag"><?= count($payments ?? []) ?> Tercatat</span>
        </div>
        <div class="kc-table-wrap">
            <table class="kc-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Metode</th>
                        <th>Channel</th>
                        <th>Kode Bayar</th>
                        <th>Status</th>
                        <th>Waktu Bayar</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (! empty($payments)): ?>
                    <?php foreach ($payments as $row): ?>
                        <tr>
                            <td><?= esc($row['kode_transaksi']) ?></td>
                            <td><?= esc($row['jenis']) ?></td>
                            <td>Rp <?= number_format((float) $row['jumlah'], 0, ',', '.') ?></td>
                            <td><?= esc($row['metode']) ?></td>
                            <td><?= esc($row['channel'] ?? '-') ?></td>
                            <td><?= esc($row['kode_bayar'] ?? '-') ?></td>
                            <td><?= esc($row['status']) ?></td>
                            <td><?= esc($row['paid_at'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8">Belum ada transaksi pembayaran.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="kc-actions">
        <?php if ($sisaBayar > 0): ?>
            <a class="kc-btn kc-btn-primary" href="<?= site_url('reservasi/' . $reservation['id'] . '/bayar') ?>">Bayar Sisa Pelunasan</a>
        <?php endif; ?>
        <a class="kc-btn kc-btn-secondary" href="<?= site_url('rooms') ?>">Kembali ke Daftar Ruangan</a>
    </div>
</div>
<?= $this->endSection() ?>