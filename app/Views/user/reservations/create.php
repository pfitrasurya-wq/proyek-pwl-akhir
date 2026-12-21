<?= $this->extend('layouts/user') ?>

<?= $this->section('content') ?>
<?php
$errors = session()->getFlashdata('errors') ?? [];
$oldRoomId = (int) old('room_id', $oldData['room_id']);
$selectedRoomId = $oldRoomId;
foreach ($rooms as $room) {
    if ((int) $room['id'] === $selectedRoomId) {
        $selectedRoom = $room;
        break;
    }
}
$selectedRoom = $selectedRoom ?? ($rooms[0] ?? null);
$selectedRoomId = $selectedRoom ? (int) $selectedRoom['id'] : 0;
$tanggal = old('tanggal', $oldData['tanggal']);
$jamMulai = old('jam_mulai', $oldData['jam_mulai']);
$jamSelesai = old('jam_selesai', $oldData['jam_selesai']);
$keperluan = old('keperluan', $oldData['keperluan']);
$opsiBayar = old('opsi_bayar', $oldData['opsi_bayar']);
$metodeBayar = old('metode_bayar', $oldData['metode_bayar']);
?>

<div class="reservation-create-page">
    <div class="reservation-create-heading">
        <h1>Form Buat Reservasi Ruangan</h1>
        <p>Isi jadwal, keperluan, dan opsi pembayaran (DP 30% atau lunas). Sistem menolak otomatis jika jadwal bentrok.</p>
    </div>

    <?php if (isset($errors['jadwal'])): ?>
        <div class="alert alert-error"><?= esc($errors['jadwal']) ?></div>
    <?php endif; ?>

    <form class="reservation-create-grid" action="<?= base_url('reservations') ?>" method="post">
        <?= csrf_field() ?>

        <section class="reservation-form-card">
            <h2>Data Pemesanan</h2>

            <div class="reservation-field">
                <label for="room_id">Ruangan</label>
                <select id="room_id" name="room_id">
                    <?php foreach ($rooms as $room): ?>
                        <option
                            value="<?= (int) $room['id'] ?>"
                            data-name="<?= esc($room['nama_ruangan']) ?>"
                            data-type="<?= esc($room['jenis']) ?>"
                            data-price="<?= (float) $room['harga_per_jam'] ?>"
                            <?= (int) $room['id'] === $selectedRoomId ? 'selected' : '' ?>
                        >
                            <?= esc($room['nama_ruangan']) ?> — <?= esc($room['jenis']) ?> (Rp <?= number_format((float) $room['harga_per_jam'], 0, ',', '.') ?>/jam)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['room_id'])): ?><small class="form-error"><?= esc($errors['room_id']) ?></small><?php endif; ?>
            </div>

            <div class="reservation-fields-three">
                <div class="reservation-field">
                    <label for="tanggal">Tanggal</label>
                    <input id="tanggal" type="date" name="tanggal" value="<?= esc($tanggal) ?>" min="<?= date('Y-m-d') ?>">
                    <?php if (isset($errors['tanggal'])): ?><small class="form-error"><?= esc($errors['tanggal']) ?></small><?php endif; ?>
                </div>
                <div class="reservation-field">
                    <label for="jam_mulai">Jam Mulai (09.00–23.00)</label>
                    <select id="jam_mulai" name="jam_mulai">
                        <?php for ($hour = 9; $hour <= 22; $hour++): ?>
                            <?php $time = sprintf('%02d:00', $hour); ?>
                            <option value="<?= $time ?>" <?= $jamMulai === $time ? 'selected' : '' ?>><?= $time ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="reservation-field">
                    <label for="jam_selesai">Jam Selesai</label>
                    <select id="jam_selesai" name="jam_selesai">
                        <?php for ($hour = 10; $hour <= 23; $hour++): ?>
                            <?php $time = sprintf('%02d:00', $hour); ?>
                            <option value="<?= $time ?>" <?= $jamSelesai === $time ? 'selected' : '' ?>><?= $time ?></option>
                        <?php endfor; ?>
                    </select>
                    <?php if (isset($errors['jam_selesai'])): ?><small class="form-error"><?= esc($errors['jam_selesai']) ?></small><?php endif; ?>
                </div>
            </div>

            <div class="reservation-field">
                <label for="keperluan">Keperluan / Deskripsi Kegiatan</label>
                <input id="keperluan" type="text" name="keperluan" value="<?= esc($keperluan) ?>" placeholder="Rekaman Episode Podcast Mingguan">
                <?php if (isset($errors['keperluan'])): ?><small class="form-error"><?= esc($errors['keperluan']) ?></small><?php endif; ?>
            </div>

            <fieldset class="reservation-option-group">
                <legend>Opsi Pembayaran</legend>
                <div class="reservation-option-grid">
                    <label class="reservation-option <?= $opsiBayar === 'dp' ? 'is-selected' : '' ?>">
                        <input type="radio" name="opsi_bayar" value="dp" <?= $opsiBayar === 'dp' ? 'checked' : '' ?>>
                        <span>
                            <strong>Bayar DP 30%</strong>
                            <small>Bayar 30% dahulu, sisa 70% sebelum ruangan dipakai</small>
                        </span>
                    </label>
                    <label class="reservation-option <?= $opsiBayar === 'lunas' ? 'is-selected' : '' ?>">
                        <input type="radio" name="opsi_bayar" value="lunas" <?= $opsiBayar === 'lunas' ? 'checked' : '' ?>>
                        <span>
                            <strong>Langsung Lunas 100%</strong>
                            <small>Bayar penuh tanpa cicilan DP</small>
                        </span>
                    </label>
                </div>
                <?php if (isset($errors['opsi_bayar'])): ?><small class="form-error"><?= esc($errors['opsi_bayar']) ?></small><?php endif; ?>
            </fieldset>

            <fieldset class="reservation-option-group">
                <legend>Metode Pembayaran</legend>
                <label class="reservation-method">
                    <input type="radio" name="metode_bayar" value="online" <?= $metodeBayar === 'online' ? 'checked' : '' ?>>
                    <span>
                        <strong>Online melalui Collabo Pay</strong>
                        <small>QRIS, transfer bank, dan e-wallet simulasi</small>
                    </span>
                </label>
                <label class="reservation-method">
                    <input type="radio" name="metode_bayar" value="di_tempat" <?= $metodeBayar === 'di_tempat' ? 'checked' : '' ?>>
                    <span>
                        <strong>Bayar di Tempat</strong>
                        <small>Tunai atau kartu di kasir Kolektif (status Menunggu Bayar; jadwal belum terkunci sampai dibayar — siapa cepat bayar dia dapat)</small>
                    </span>
                </label>
                <?php if (isset($errors['metode_bayar'])): ?><small class="form-error"><?= esc($errors['metode_bayar']) ?></small><?php endif; ?>
            </fieldset>

            <div class="reservation-form-actions">
                <button type="submit" class="reservation-button-primary">Bayar</button>
                <a href="<?= base_url('availability?room_id=' . $selectedRoomId) ?>" class="reservation-button-secondary">Cek Jadwal Ulang</a>
            </div>
        </section>

        <aside class="reservation-summary-card">
            <h2>Ringkasan Biaya &amp; Aturan Penguncian</h2>
            <div class="reservation-summary-row">
                <span>Ruangan</span>
                <strong id="summary-room"><?= esc($selectedRoom['nama_ruangan'] ?? '-') ?></strong>
            </div>
            <div class="reservation-summary-row">
                <span>Tanggal</span>
                <strong id="summary-date"><?= esc($tanggal) ?></strong>
            </div>
            <div class="reservation-summary-row">
                <span>Jam &amp; Durasi</span>
                <strong id="summary-time"><?= esc($jamMulai) ?>–<?= esc($jamSelesai) ?> (2 jam)</strong>
            </div>
            <div class="reservation-summary-row">
                <span>Tarif / Jam</span>
                <strong id="summary-rate">Rp <?= number_format((float) ($selectedRoom['harga_per_jam'] ?? 0), 0, ',', '.') ?></strong>
            </div>

            <hr>

            <div class="reservation-summary-row reservation-summary-total">
                <span>Total Harga</span>
                <strong id="summary-total">Rp 0</strong>
            </div>
            <div class="reservation-summary-row">
                <span>Opsi Bayar</span>
                <strong id="summary-option">DP 30%</strong>
            </div>
            <div class="reservation-summary-row">
                <span>Metode Bayar</span>
                <strong id="summary-method">Pilih metode pembayaran</strong>
            </div>

            <div class="reservation-pay-now">
                <span>Nominal Bayar Sekarang</span>
                <strong id="summary-pay-now">Rp 0</strong>
            </div>
            <div class="reservation-summary-row">
                <span>Sisa Pelunasan</span>
                <strong id="summary-remaining">Rp 0</strong>
            </div>

            <div class="reservation-policy">
                <strong>Ringkasan Kebijakan Pembatalan &amp; Reservasi:</strong>
                <ul>
                    <li><strong>Online (Collabo Pay):</strong> dimulai dari <em>Menunggu Bayar</em> (batas waktu <strong>15 menit</strong>) dan baru berstatus <strong>Terbooking</strong> (mengunci jadwal) setelah tombol <em>Selesai</em> ditekan.</li>
                    <li><strong>Bayar di Tempat (DP maupun Lunas):</strong> berstatus <em>Menunggu Bayar</em> dan <strong>belum mengunci jadwal</strong> sampai pembayaran diterima di kasir (siapa cepat bayar dia dapat).</li>
                    <li><strong>Opsi DP 30%:</strong> DP hangus jika dibatalkan alasan pribadi / no-show; refund 100% jika dibatalkan pihak Kolektif.</li>
                    <li><strong>Opsi Lunas:</strong> refund 100% (&gt;7 hari), 75% (3–7 hari), 50% (1–2 hari), dan 0% (&lt;24 jam / no-show); pihak Kolektif 100%.</li>
                    <li><strong>Reschedule:</strong> maksimal 1 kali, minimal 24 jam sebelum jadwal, bergantung ketersediaan ruangan.</li>
                    <li>Pelanggan hanya mengajukan pembatalan/reschedule; admin yang memprosesnya.</li>
                </ul>
            </div>

            <a href="<?= base_url('reservations/policy?' . http_build_query([
                'room_id' => $selectedRoomId,
                'tanggal' => $tanggal,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
            ])) ?>" class="reservation-policy-button">Baca Kebijakan &amp; Ketentuan</a>
        </aside>
    </form>
</div>

<script>
(function () {
    const roomSelect = document.getElementById('room_id');
    const dateInput = document.getElementById('tanggal');
    const startSelect = document.getElementById('jam_mulai');
    const endSelect = document.getElementById('jam_selesai');
    const optionInputs = document.querySelectorAll('input[name="opsi_bayar"]');
    const methodInputs = document.querySelectorAll('input[name="metode_bayar"]');

    function rupiah(value) {
        return 'Rp ' + Math.max(0, Math.round(value)).toLocaleString('id-ID');
    }

    function updateSummary() {
        const roomOption = roomSelect.options[roomSelect.selectedIndex];
        const price = Number(roomOption.dataset.price || 0);
        const start = Number((startSelect.value || '12:00').split(':')[0]);
        const end = Number((endSelect.value || '14:00').split(':')[0]);
        const duration = Math.max(0, end - start);
        const total = duration * price;
        const option = document.querySelector('input[name="opsi_bayar"]:checked')?.value || 'dp';
        const method = document.querySelector('input[name="metode_bayar"]:checked')?.value || '';

        document.getElementById('summary-room').textContent = roomOption.dataset.name || '-';
        document.getElementById('summary-date').textContent = dateInput.value || '-';
        document.getElementById('summary-time').textContent = startSelect.value + '–' + endSelect.value + ' (' + duration + ' jam)';
        document.getElementById('summary-rate').textContent = rupiah(price);
        document.getElementById('summary-total').textContent = rupiah(total);
        document.getElementById('summary-option').textContent = option === 'dp' ? 'DP 30%' : 'Lunas 100%';
        document.getElementById('summary-method').textContent = method === 'online' ? 'Online - Collabo Pay' : (method === 'di_tempat' ? 'Di Tempat' : 'Pilih metode pembayaran');

        const payNow = option === 'dp' ? total * 0.3 : total;
        document.getElementById('summary-pay-now').textContent = rupiah(payNow);
        document.getElementById('summary-remaining').textContent = option === 'dp' ? rupiah(total - payNow) : rupiah(0);

        document.querySelectorAll('.reservation-option').forEach(label => {
            label.classList.toggle('is-selected', label.querySelector('input').checked);
        });
    }

    [roomSelect, dateInput, startSelect, endSelect, ...optionInputs, ...methodInputs].forEach(element => {
        if (element) element.addEventListener('change', updateSummary);
    });

    updateSummary();
})();
</script>
<?= $this->endSection() ?>
