<?= $this->extend('layouts/user') ?>

<?= $this->section('content') ?>
<div class="availability-page">
    <div class="availability-heading">
        <h1>Cek Ketersediaan Ruangan</h1>
        <p>Periksa bentrok jadwal secara mandiri sebelum memesan ruangan (jam operasional 09.00–23.00 WIB).</p>
    </div>

    <div class="availability-presets">
        <button type="button" class="availability-preset" data-start="12:00" data-end="14:00">Preset Tersedia (12:00–14:00)</button>
        <button type="button" class="availability-preset" data-start="11:00" data-end="13:00">Preset Bentrok (11:00–13:00)</button>
        <button type="button" class="availability-preset" data-start="12:00" data-end="13:00">Preset Batas Aman (12:00–13:00)</button>
    </div>

    <div class="availability-grid">
        <form class="availability-form" action="<?= base_url('availability/check') ?>" method="post">
            <?= csrf_field() ?>
            <h2>Parameter Cek Jadwal</h2>

            <?php $errors = $errors ?? (session()->getFlashdata('errors') ?? []); ?>

            <div class="availability-field">
                <label for="room_id">Pilih Ruangan (Aktif)</label>
                <select id="room_id" name="room_id">
                    <?php foreach ($rooms as $room): ?>
                        <option value="<?= (int) $room['id'] ?>" <?= (int) $roomId === (int) $room['id'] ? 'selected' : '' ?>>
                            <?= esc($room['nama_ruangan']) ?> (<?= esc($room['jenis']) ?>) - Rp <?= number_format((float) $room['harga_per_jam'], 0, ',', '.') ?>/jam
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['room_id'])): ?>
                    <small class="form-error"><?= esc($errors['room_id']) ?></small>
                <?php endif; ?>
            </div>

            <div class="availability-fields-three">
                <div class="availability-field">
                    <label for="tanggal">Tanggal</label>
                    <input id="tanggal" type="date" name="tanggal" value="<?= esc($tanggal) ?>" min="<?= date('Y-m-d') ?>">
                    <?php if (isset($errors['tanggal'])): ?>
                        <small class="form-error"><?= esc($errors['tanggal']) ?></small>
                    <?php endif; ?>
                </div>
                <div class="availability-field">
                    <label for="jam_mulai">Jam Mulai</label>
                    <select id="jam_mulai" name="jam_mulai">
                        <?php for ($hour = 9; $hour <= 22; $hour++): ?>
                            <?php $time = sprintf('%02d:00', $hour); ?>
                            <option value="<?= $time ?>" <?= $jamMulai === $time ? 'selected' : '' ?>><?= $time ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="availability-field">
                    <label for="jam_selesai">Jam Selesai</label>
                    <select id="jam_selesai" name="jam_selesai">
                        <?php for ($hour = 10; $hour <= 23; $hour++): ?>
                            <?php $time = sprintf('%02d:00', $hour); ?>
                            <option value="<?= $time ?>" <?= $jamSelesai === $time ? 'selected' : '' ?>><?= $time ?></option>
                        <?php endfor; ?>
                    </select>
                    <?php if (isset($errors['jam_selesai'])): ?>
                        <small class="form-error"><?= esc($errors['jam_selesai']) ?></small>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="availability-submit">Cek Ketersediaan Sekarang</button>

            <?php if ($availability !== null): ?>
                <?php if ($availability['available']): ?>
                    <div class="availability-result availability-result-success">
                        <strong>Ruangan Tersedia!</strong>
                        <span>
                            <?= esc($selectedRoom['nama_ruangan']) ?> · <?= esc($jamMulai) ?>–<?= esc($jamSelesai) ?>
                            · Estimasi Rp <?= number_format($availability['total'], 0, ',', '.') ?>.
                        </span>
                        <a href="<?= base_url('reservations/create?room_id=' . $roomId . '&tanggal=' . urlencode($tanggal) . '&jam_mulai=' . urlencode($jamMulai) . '&jam_selesai=' . urlencode($jamSelesai)) ?>">
                            Lanjut Buat Reservasi &rarr;
                        </a>
                    </div>
                <?php else: ?>
                    <div class="availability-result availability-result-error">
                        <strong>Ruangan sudah dipesan pada jam tersebut.</strong>
                        <span>Silakan pilih tanggal atau rentang jam lain.</span>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </form>

        <aside class="availability-slots">
            <h2>Daftar Slot Terpakai<?= $selectedRoom ? ' — ' . esc($selectedRoom['nama_ruangan']) : '' ?></h2>
            <p>Tanggal: <?= esc($tanggal) ?></p>

            <?php if ($selectedRoom === null): ?>
                <div class="availability-slot-empty">Pilih ruangan untuk melihat daftar slot.</div>
            <?php else: ?>
                <div class="availability-slot-table">
                    <div class="availability-slot-header">
                        <span>Jam</span>
                        <span>Status</span>
                        <span>Kunci Jadwal</span>
                    </div>
                    <?php foreach ($slots as $slot): ?>
                        <div class="availability-slot-row">
                            <span><?= esc(str_replace('-', '–', $slot['jam'])) ?></span>
                            <span>
                                <b class="<?= $slot['occupied'] ? 'slot-badge slot-badge-occupied' : 'slot-badge slot-badge-free' ?>">
                                    <?= $slot['occupied'] ? 'Terpakai' : 'Dibooking' ?>
                                </b>
                            </span>
                            <span><?= $slot['occupied'] ? 'Terpakai' : 'Tersedia' ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</div>

<script>
document.querySelectorAll('.availability-preset').forEach(function (button) {
    button.addEventListener('click', function () {
        document.getElementById('jam_mulai').value = this.dataset.start;
        document.getElementById('jam_selesai').value = this.dataset.end;
    });
});
</script>
<?= $this->endSection() ?>
