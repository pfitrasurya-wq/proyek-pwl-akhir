<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php $isEdit = $room !== null; ?>
<div class="room-form-page">
    <div class="admin-page-header">
        <div>
            <h1 class="admin-page-title"><?= $isEdit ? 'Edit Data Ruangan' : 'Tambah Ruangan Baru' ?></h1>
        </div>
        <a href="<?= base_url('admin/rooms') ?>" class="btn-secondary">← Kembali ke Data Ruangan</a>
    </div>

    <form action="<?= base_url($isEdit ? 'admin/rooms/' . $room['id'] : 'admin/rooms') ?>" method="post" enctype="multipart/form-data" class="room-form-card">
        <?= csrf_field() ?>
        <?php $errors = session()->getFlashdata('errors') ?? []; ?>

        <div class="room-form-field room-form-field-full">
            <label for="nama_ruangan">Nama Ruangan</label>
            <input id="nama_ruangan" type="text" name="nama_ruangan" class="form-input" value="<?= esc(old('nama_ruangan', $room['nama_ruangan'] ?? '')) ?>" required>
            <?php if (isset($errors['nama_ruangan'])): ?><small class="form-error"><?= esc($errors['nama_ruangan']) ?></small><?php endif; ?>
        </div>

        <div class="room-form-grid">
            <div class="room-form-field">
                <label for="jenis">Jenis Ruangan (ENUM)</label>
                <select id="jenis" name="jenis" class="form-input" required>
                    <?php foreach ($roomTypes as $roomType): ?>
                        <option value="<?= esc($roomType) ?>" <?= old('jenis', $room['jenis'] ?? '') === $roomType ? 'selected' : '' ?>><?= esc($roomType) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['jenis'])): ?><small class="form-error"><?= esc($errors['jenis']) ?></small><?php endif; ?>
            </div>
            <div class="room-form-field">
                <label for="status">Status Ruangan</label>
                <select id="status" name="status" class="form-input" required>
                    <option value="aktif" <?= old('status', $room['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= old('status', $room['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
                <?php if (isset($errors['status'])): ?><small class="form-error"><?= esc($errors['status']) ?></small><?php endif; ?>
            </div>
            <div class="room-form-field">
                <label for="kapasitas">Kapasitas (Orang)</label>
                <input id="kapasitas" type="number" name="kapasitas" min="1" class="form-input" value="<?= esc(old('kapasitas', $room['kapasitas'] ?? '')) ?>" required>
                <?php if (isset($errors['kapasitas'])): ?><small class="form-error"><?= esc($errors['kapasitas']) ?></small><?php endif; ?>
            </div>
            <div class="room-form-field">
                <label for="harga_per_jam">Harga per Jam (Rp)</label>
                <input id="harga_per_jam" type="number" name="harga_per_jam" min="0" step="0.01" class="form-input" value="<?= esc(old('harga_per_jam', $room['harga_per_jam'] ?? '')) ?>" required>
                <?php if (isset($errors['harga_per_jam'])): ?><small class="form-error"><?= esc($errors['harga_per_jam']) ?></small><?php endif; ?>
            </div>
        </div>

        <div class="room-form-field room-form-field-full">
            <label for="deskripsi">Deskripsi Fasilitas Ruangan</label>
            <textarea id="deskripsi" name="deskripsi" class="form-input" rows="3"><?= esc(old('deskripsi', $room['deskripsi'] ?? '')) ?></textarea>
        </div>

        <div class="room-form-field room-form-field-full">
            <label for="foto">Foto Ruangan</label>
            <div class="room-photo-upload" id="room-photo-upload">
                <?php if (! empty($room['foto'])): ?>
                    <img id="room-photo-preview" src="<?= esc(room_photo_url($room['foto'])) ?>" alt="Foto <?= esc($room['nama_ruangan']) ?>" class="room-photo-preview">
                    <div id="room-photo-placeholder" class="room-photo-placeholder is-hidden" aria-hidden="true">▧</div>
                    <div class="room-photo-copy"><strong id="room-photo-title">Foto saat ini</strong><span id="room-photo-feedback">Foto ini tampil di Daftar Ruangan.</span><span>JPG atau PNG &middot; Disarankan foto lanskap</span></div>
                <?php else: ?>
                    <img id="room-photo-preview" src="" alt="Preview foto ruangan" class="room-photo-preview is-hidden">
                    <div id="room-photo-placeholder" class="room-photo-placeholder" aria-hidden="true">▧</div>
                    <div class="room-photo-copy"><strong id="room-photo-title">Unggah foto ruangan</strong><span id="room-photo-feedback">Foto akan ditampilkan pada kartu di Daftar Ruangan.</span><span>JPG atau PNG &middot; Disarankan foto lanskap</span></div>
                <?php endif; ?>
                <label for="foto" class="btn-secondary room-photo-button"><?= $isEdit ? 'Ganti gambar' : 'Pilih gambar' ?></label>
                <input id="foto" type="file" name="foto" accept="image/jpeg,image/png" class="room-photo-input">
            </div>
        </div>

        <div class="room-form-actions">
            <button type="submit" class="btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Ruangan Baru' ?></button>
            <a href="<?= base_url('admin/rooms') ?>" class="btn-secondary">Batal</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
