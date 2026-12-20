<?= $this->extend('layouts/user') ?>

<?= $this->section('content') ?>
<div class="room-list-page">
    <div class="room-page-heading">
        <div>
            <h1>Daftar Ruangan Kolektif</h1>
            <p>Pilih ruangan aktif untuk mengecek ketersediaan atau langsung membuat reservasi (09.00–23.00 WIB).</p>
        </div>
        <span class="room-count"><?= count($rooms) ?> ruangan aktif ditampilkan</span>
    </div>

    <form class="room-filter" action="<?= base_url('rooms') ?>" method="get">
        <div class="room-filter-fields">
            <div class="room-filter-field">
                <label for="q">Cari Nama Ruangan</label>
                <input id="q" type="search" name="q" value="<?= esc($search) ?>" placeholder="Contoh: Studio Suara, Meeting...">
            </div>
            <div class="room-filter-field">
                <label for="jenis">Filter Jenis Ruangan</label>
                <select id="jenis" name="jenis">
                    <option value="">Semua Jenis (5 Kategori)</option>
                    <?php foreach ($roomTypes as $roomType): ?>
                        <option value="<?= esc($roomType) ?>" <?= $jenis === $roomType ? 'selected' : '' ?>>
                            <?= esc($roomType) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="room-filter-actions">
            <button type="submit" class="room-filter-submit">Cari</button>
            <a href="<?= base_url('rooms') ?>" class="room-filter-reset">Reset Filter</a>
        </div>
    </form>

    <?php if ($rooms === []): ?>
        <div class="room-empty">Ruangan tidak ditemukan.</div>
    <?php else: ?>
        <div class="room-card-grid">
            <?php foreach ($rooms as $room): ?>
                <?php
                    $roomImages = [
                        'Meeting Room' => 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=900&q=80',
                        'Event Space' => 'https://images.unsplash.com/photo-1517502884422-41eaead166d4?auto=format&fit=crop&w=900&q=80',
                        'Podcast Room' => 'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?auto=format&fit=crop&w=900&q=80',
                        'Office Space' => 'https://images.unsplash.com/photo-1497366811353-6870744d04b2?auto=format&fit=crop&w=900&q=80',
                        'Private Room' => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=900&q=80',
                    ];
                    $imageUrl = $roomImages[$room['jenis']] ?? $roomImages['Meeting Room'];
                ?>
                <article class="room-card">
                    <div class="room-card-image">
                        <img src="<?= esc($imageUrl) ?>" alt="<?= esc($room['nama_ruangan']) ?>">
                        <span class="room-type-badge"><?= esc($room['jenis']) ?></span>
                        <span class="room-status-badge">Aktif</span>
                    </div>
                    <div class="room-card-body">
                        <h2><?= esc($room['nama_ruangan']) ?></h2>
                        <p class="room-meta"><strong>Kapasitas:</strong> <?= (int) $room['kapasitas'] ?> orang</p>
                        <p class="room-meta"><strong>Harga:</strong> Rp <?= number_format((float) $room['harga_per_jam'], 0, ',', '.') ?> / jam</p>
                        <p class="room-description"><?= esc($room['deskripsi'] ?? '-') ?></p>
                        <div class="room-card-actions">
                            <a class="room-button room-button-secondary" href="<?= base_url('availability?room_id=' . $room['id']) ?>">Cek Ketersediaan</a>
                            <a class="room-button room-button-primary" href="<?= base_url('reservations/create?room_id=' . $room['id']) ?>">Pesan Ruangan</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
