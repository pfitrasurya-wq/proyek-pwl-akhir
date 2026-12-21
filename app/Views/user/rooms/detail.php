<?= $this->extend('layouts/user') ?>

<?= $this->section('content') ?>
<div class="room-detail-page">
    <a class="room-back-link" href="<?= base_url('rooms') ?>">&larr; Kembali ke Daftar Ruangan</a>
    <article class="room-detail-card">
        <?php if (! empty($room['foto'])): ?>
            <img src="<?= esc(room_photo_url($room['foto'])) ?>" alt="<?= esc($room['nama_ruangan']) ?>" class="room-detail-image">
        <?php else: ?>
            <div class="room-detail-image room-detail-image-placeholder">Foto ruangan belum tersedia</div>
        <?php endif; ?>
        <h1><?= esc($room['nama_ruangan']) ?></h1>
        <p><strong>Jenis:</strong> <?= esc($room['jenis']) ?></p>
        <p><strong>Kapasitas:</strong> <?= (int) $room['kapasitas'] ?> orang</p>
        <p><strong>Harga:</strong> Rp <?= number_format((float) $room['harga_per_jam'], 0, ',', '.') ?> / jam</p>
        <p><?= esc($room['deskripsi'] ?? '-') ?></p>
        <a class="room-button room-button-primary" href="<?= base_url('reservations/create?room_id=' . $room['id']) ?>">Pesan Ruangan</a>
    </article>
</div>
<?= $this->endSection() ?>
