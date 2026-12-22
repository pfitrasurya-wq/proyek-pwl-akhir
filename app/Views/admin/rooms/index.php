<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="room-admin-page">
    <div class="admin-page-header">
        <div>
            <h1 class="admin-page-title">Kelola Data Ruangan</h1>
            <p class="admin-page-subtitle">Tambah, ubah, nonaktifkan, atau hapus ruangan.</p>
        </div>
        <a href="<?= base_url('admin/rooms/new') ?>" class="btn-primary">+ Tambah Ruangan</a>
    </div>

    <form action="<?= base_url('admin/rooms') ?>" method="get" class="admin-filter-bar room-filter-bar">
        <label>
            <span>Cari Nama Ruangan</span>
            <input type="search" name="q" class="form-input admin-filter-input" placeholder="Cari ruangan..." value="<?= esc($keyword) ?>">
        </label>
        <label>
            <span>Jenis Ruangan</span>
            <select name="jenis" class="form-input admin-filter-select">
                <option value="">Semua Jenis</option>
                <?php foreach ($roomTypes as $roomType): ?>
                    <option value="<?= esc($roomType) ?>" <?= $jenis === $roomType ? 'selected' : '' ?>><?= esc($roomType) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <span>Status</span>
            <select name="status" class="form-input admin-filter-select">
                <option value="">Semua Status</option>
                <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </label>
        <button type="submit" class="btn-primary">Cari</button>
        <a href="<?= base_url('admin/rooms') ?>" class="btn-secondary">Reset</a>
    </form>

    <div class="room-admin-table-wrap">
        <table class="room-admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama Ruangan</th>
                    <th>Jenis</th>
                    <th>Kapasitas</th>
                    <th>Harga / Jam</th>
                    <th>Status</th>
                    <th>Reservasi Aktif</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rooms)): ?>
                    <tr><td colspan="8" class="table-empty">Belum ada data ruangan.</td></tr>
                <?php else: ?>
                    <?php foreach ($rooms as $index => $room): ?>
                        <?php $activeReservations = (int) $room['reservasi_aktif']; ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td class="room-name-cell">
                                <?php if (! empty($room['foto'])): ?>
                                    <img src="<?= esc(room_photo_url($room['foto'])) ?>" alt="<?= esc($room['nama_ruangan']) ?>">
                                <?php endif; ?>
                                <div>
                                    <strong><?= esc($room['nama_ruangan']) ?></strong>
                                    <small><?= esc($room['deskripsi'] ?: 'Tidak ada deskripsi.') ?></small>
                                </div>
                            </td>
                            <td><?= esc($room['jenis']) ?></td>
                            <td><?= esc($room['kapasitas']) ?> orang</td>
                            <td>Rp <?= esc(number_format((float) $room['harga_per_jam'], 0, ',', '.')) ?></td>
                            <td><span class="room-status room-status-<?= esc($room['status']) ?>"><?= $room['status'] === 'aktif' ? 'Aktif' : 'Nonaktif' ?></span></td>
                            <td><?= esc($activeReservations) ?></td>
                            <td class="admin-actions">
                                <a href="<?= base_url('admin/rooms/' . $room['id'] . '/edit') ?>" class="admin-action admin-action-edit">Edit</a>
                                <form action="<?= base_url('admin/rooms/' . $room['id'] . '/toggle-status') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="admin-action admin-action-toggle"><?= $room['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                </form>
                                <form action="<?= base_url('admin/rooms/' . $room['id'] . '/delete') ?>" method="post" onsubmit="return confirm('Yakin ingin menghapus ruangan <?= esc($room['nama_ruangan'], 'js') ?>? Data yang sudah dihapus tidak dapat dikembalikan.');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="admin-action admin-action-delete" <?= $activeReservations > 0 ? 'disabled title="Masih memiliki reservasi aktif"' : '' ?>>Hapus</button>
                                </form>
                                <?php if ($activeReservations > 0): ?>
                                    <small class="admin-action-note">Ada reservasi aktif (BR-13)</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
