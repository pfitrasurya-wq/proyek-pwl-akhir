<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
    $statusLabels = ['terbooking' => 'Dibooking', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
    $paymentLabel = $reservation['status_bayar'] === 'dp_dibayar' ? 'DP Dibayar (30%)' : ucfirst(str_replace('_', ' ', $reservation['status_bayar']));
?>
<div class="reservation-detail-page">
    <div class="reservation-detail-heading">
        <h1>Detail Reservasi — <?= esc($reservation['kode']) ?></h1>
        <div><a href="<?= base_url('admin/reservations') ?>" class="room-action room-action-edit">kembali</a><span class="reservation-payment-status payment-<?= esc($reservation['status_bayar']) ?>"><?= esc($paymentLabel) ?></span></div>
    </div>
    <div class="reservation-detail-grid">
        <section><h2>Pelanggan &amp; Keperluan</h2><p><?= esc($reservation['nama_pelanggan']) ?> (<?= esc($reservation['no_hp']) ?>)</p><p><?= esc($reservation['keperluan'] ?: '-') ?></p></section>
        <section><h2>Ruangan &amp; Waktu</h2><p><?= esc($reservation['nama_ruangan']) ?></p><p><?= esc($reservation['tanggal']) ?> &middot; <?= esc(substr($reservation['jam_mulai'], 0, 5)) ?>–<?= esc(substr($reservation['jam_selesai'], 0, 5)) ?></p></section>
        <section><h2>Rincian Pembayaran</h2><p>Total: <strong>Rp <?= esc(number_format((float) $reservation['total_harga'], 0, ',', '.')) ?></strong> (<?= esc(strtoupper($reservation['opsi_bayar'])) ?>)</p><p>Sudah dibayar: <strong>Rp <?= esc(number_format($paid, 0, ',', '.')) ?></strong> · Sisa: <strong>Rp <?= esc(number_format($remaining, 0, ',', '.')) ?></strong></p></section>
    </div>
    <div class="reservation-detail-note"><strong>Pembayaran awal otomatis, pelunasan oleh admin</strong><span>Untuk reservasi Dibooking atau Dibatalkan, status bayar hanya DP Dibayar (30%) atau Lunas. Pelunasan setelah DP dicatat admin.</span></div>
    <h2 class="reservation-cancel-title">Pembatalan Reservasi</h2>
    <p class="reservation-detail-muted">Pilih reservasi berstatus Dibooking untuk meninjau atau membatalkannya.</p>
</div>
<?= $this->endSection() ?>
