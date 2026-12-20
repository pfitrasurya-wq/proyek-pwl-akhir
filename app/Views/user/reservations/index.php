<?= $this->extend('layouts/user') ?>

<?= $this->section('content') ?>
<div class="reservation-history-page">
    <div class="reservation-create-heading">
        <h1>Riwayat Reservasi</h1>
        <p>Daftar reservasi yang dibuat oleh akun Anda.</p>
    </div>

    <div class="reservation-history-card">
        <?php if ($reservations === []): ?>
            <div class="room-empty">
                Belum ada reservasi.
                <a href="<?= base_url('reservations/create') ?>" class="reservation-button-primary">Buat Reservasi</a>
            </div>
        <?php else: ?>
            <?php foreach ($reservations as $reservation): ?>
                <article class="reservation-history-row">
                    <div>
                        <strong><?= esc($reservation['kode']) ?> — <?= esc($reservation['nama_ruangan']) ?></strong>
                        <small><?= esc($reservation['tanggal']) ?> · <?= substr((string) $reservation['jam_mulai'], 0, 5) ?>–<?= substr((string) $reservation['jam_selesai'], 0, 5) ?></small>
                    </div>
                    <div>
                        <span class="reservation-status"><?= esc(ucfirst(str_replace('_', ' ', $reservation['status']))) ?></span>
                        <span class="reservation-status-pay"><?= esc(ucfirst(str_replace('_', ' ', $reservation['status_bayar']))) ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
