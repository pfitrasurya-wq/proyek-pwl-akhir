<?= $this->extend('layouts/user') ?>

<?= $this->section('content') ?>
<?php
$errors       = $errors ?? (session()->getFlashdata('errors') ?? []);
$currentRoom  = (int) old('room_id', (string) $roomId);
$currentDate  = (string) old('tanggal', $tanggal);
$currentStart = (string) old('jam_mulai', $jamMulai);
$currentEnd   = (string) old('jam_selesai', $jamSelesai);
?>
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
        <form id="availability-form" class="availability-form" action="<?= base_url('availability/check') ?>" method="post">
            <?= csrf_field() ?>
            <h2>Parameter Cek Jadwal</h2>

            <div class="availability-field">
                <label for="room_id">Pilih Ruangan (Aktif)</label>
                <select id="room_id" name="room_id">
                    <?php foreach ($rooms as $room): ?>
                        <option
                            value="<?= (int) $room['id'] ?>"
                            data-name="<?= esc($room['nama_ruangan']) ?>"
                            <?= $currentRoom === (int) $room['id'] ? 'selected' : '' ?>
                        >
                            <?= esc($room['nama_ruangan']) ?> (<?= esc($room['jenis']) ?>) - Rp <?= number_format((float) $room['harga_per_jam'], 0, ',', '.') ?>/jam
                        </option>
                    <?php endforeach; ?>
                </select>
                <small id="error-room_id" class="form-error" <?= isset($errors['room_id']) ? '' : 'hidden' ?>><?= esc($errors['room_id'] ?? '') ?></small>
            </div>

            <div class="availability-fields-three">
                <div class="availability-field">
                    <label for="tanggal">Tanggal</label>
                    <input id="tanggal" type="date" name="tanggal" value="<?= esc($currentDate) ?>" min="<?= date('Y-m-d') ?>">
                    <small id="error-tanggal" class="form-error" <?= isset($errors['tanggal']) ? '' : 'hidden' ?>><?= esc($errors['tanggal'] ?? '') ?></small>
                </div>
                <div class="availability-field">
                    <label for="jam_mulai">Jam Mulai</label>
                    <select id="jam_mulai" name="jam_mulai">
                        <?php for ($hour = 9; $hour <= 22; $hour++): ?>
                            <?php $time = sprintf('%02d:00', $hour); ?>
                            <option value="<?= $time ?>" <?= $currentStart === $time ? 'selected' : '' ?>><?= $time ?></option>
                        <?php endfor; ?>
                    </select>
                    <small id="error-jam_mulai" class="form-error" <?= isset($errors['jam_mulai']) ? '' : 'hidden' ?>><?= esc($errors['jam_mulai'] ?? '') ?></small>
                </div>
                <div class="availability-field">
                    <label for="jam_selesai">Jam Selesai</label>
                    <select id="jam_selesai" name="jam_selesai">
                        <?php for ($hour = 10; $hour <= 23; $hour++): ?>
                            <?php $time = sprintf('%02d:00', $hour); ?>
                            <option value="<?= $time ?>" <?= $currentEnd === $time ? 'selected' : '' ?>><?= $time ?></option>
                        <?php endfor; ?>
                    </select>
                    <small id="error-jam_selesai" class="form-error" <?= isset($errors['jam_selesai']) ? '' : 'hidden' ?>><?= esc($errors['jam_selesai'] ?? '') ?></small>
                </div>
            </div>

            <button type="submit" id="availability-submit-btn" class="availability-submit">Cek Ketersediaan Sekarang</button>

            <div id="availability-result-container">
                <?php if ($availability !== null): ?>
                    <?php if ($availability['available']): ?>
                        <div class="availability-result availability-result-success">
                            <strong>Ruangan Tersedia!</strong>
                            <span>
                                <?= esc($selectedRoom['nama_ruangan']) ?> · <?= esc($currentStart) ?>–<?= esc($currentEnd) ?>
                                · Estimasi Rp <?= number_format($availability['total'], 0, ',', '.') ?>.
                            </span>
                            <a href="<?= base_url('reservations/create?room_id=' . $currentRoom . '&tanggal=' . urlencode($currentDate) . '&jam_mulai=' . urlencode($currentStart) . '&jam_selesai=' . urlencode($currentEnd)) ?>">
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
            </div>
        </form>

        <aside class="availability-slots">
            <h2 id="booked-slots-heading">Daftar Slot Terpakai<?= $selectedRoom ? ' — ' . esc($selectedRoom['nama_ruangan']) : '' ?></h2>
            <p id="booked-slots-date">Tanggal: <?= esc($currentDate) ?></p>

            <div id="booked-slots-container">
                <?php if ($selectedRoom === null): ?>
                    <div class="availability-slot-empty">Pilih ruangan untuk melihat daftar slot terbooking.</div>
                <?php elseif ($slots === []): ?>
                    <div class="availability-slot-empty">Belum ada slot terbooking pada tanggal ini (semua jam tersedia).</div>
                <?php else: ?>
                    <div class="availability-slot-table">
                        <div class="availability-slot-header">
                            <span>Jam</span>
                            <span>Status</span>
                            <span>Kunci Jadwal</span>
                        </div>
                        <?php foreach ($slots as $slot): ?>
                            <div class="availability-slot-row">
                                <span><?= esc($slot['jam']) ?></span>
                                <span>
                                    <b class="slot-badge slot-badge-occupied">
                                        <?= esc($slot['status_label'] ?? 'Terbooking') ?>
                                    </b>
                                </span>
                                <span><?= esc($slot['kunci_jadwal'] ?? 'Terkunci') ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>

<script>
(function () {
    const slotsEndpoint = '<?= base_url('availability/slots') ?>';
    const checkEndpoint = '<?= base_url('availability/check') ?>';
    const form = document.getElementById('availability-form');
    const roomSelect = document.getElementById('room_id');
    const dateInput = document.getElementById('tanggal');
    const startSelect = document.getElementById('jam_mulai');
    const endSelect = document.getElementById('jam_selesai');
    const submitBtn = document.getElementById('availability-submit-btn');
    const resultContainer = document.getElementById('availability-result-container');
    const headingEl = document.getElementById('booked-slots-heading');
    const dateLabelEl = document.getElementById('booked-slots-date');
    const slotsContainer = document.getElementById('booked-slots-container');

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatRupiah(value) {
        return 'Rp ' + Math.max(0, Math.round(Number(value) || 0)).toLocaleString('id-ID');
    }

    function clearFieldErrors() {
        ['room_id', 'tanggal', 'jam_mulai', 'jam_selesai'].forEach(function (field) {
            const el = document.getElementById('error-' + field);
            if (el) {
                el.textContent = '';
                el.hidden = true;
            }
        });
    }

    function showFieldErrors(errors) {
        clearFieldErrors();
        if (!errors || typeof errors !== 'object') {
            return;
        }
        Object.keys(errors).forEach(function (field) {
            const el = document.getElementById('error-' + field);
            if (el) {
                el.textContent = errors[field];
                el.hidden = false;
            }
        });
    }

    function updateBookedSlotsHeader(roomName, dateValue) {
        headingEl.textContent = 'Daftar Slot Terpakai' + (roomName ? ' — ' + roomName : '');
        dateLabelEl.textContent = 'Tanggal: ' + (dateValue || '-');
    }

    function renderBookedSlots(slots, roomName, dateValue) {
        updateBookedSlotsHeader(roomName, dateValue);

        if (!Array.isArray(slots) || slots.length === 0) {
            slotsContainer.innerHTML = '<div class="availability-slot-empty">Belum ada slot terbooking pada tanggal ini (semua jam tersedia).</div>';
            return;
        }

        const rowsHtml = slots.map(function (slot) {
            const jamText = slot.jam || ((slot.jam_mulai || '') + '–' + (slot.jam_selesai || ''));
            const statusText = slot.status_label || 'Terbooking';
            const lockText = slot.kunci_jadwal || 'Terkunci';

            return '<div class="availability-slot-row">' +
                '<span>' + escapeHtml(jamText) + '</span>' +
                '<span><b class="slot-badge slot-badge-occupied">' + escapeHtml(statusText) + '</b></span>' +
                '<span>' + escapeHtml(lockText) + '</span>' +
                '</div>';
        }).join('');

        slotsContainer.innerHTML = '<div class="availability-slot-table">' +
            '<div class="availability-slot-header">' +
            '<span>Jam</span><span>Status</span><span>Kunci Jadwal</span>' +
            '</div>' +
            rowsHtml +
            '</div>';
    }

    function getSelectedRoomName() {
        const option = roomSelect.options[roomSelect.selectedIndex];
        return option ? (option.dataset.name || option.textContent.trim()) : '';
    }

    function syncCsrfToken(data) {
        if (!data || !data.csrf_token || !data.csrf_hash) {
            return;
        }
        const csrfInput = form.querySelector('input[name="' + data.csrf_token + '"]');
        if (csrfInput) {
            csrfInput.value = data.csrf_hash;
        }
    }

    async function refreshBookedSlots() {
        const roomId = roomSelect.value;
        const tanggal = dateInput.value;
        const roomName = getSelectedRoomName();

        resultContainer.innerHTML = '';
        clearFieldErrors();

        if (!roomId || !tanggal) {
            updateBookedSlotsHeader(roomName, tanggal);
            slotsContainer.innerHTML = '<div class="availability-slot-empty">Pilih ruangan dan tanggal untuk melihat daftar slot terbooking.</div>';
            return;
        }

        const params = new URLSearchParams({ room_id: roomId, tanggal: tanggal });

        try {
            const response = await fetch(slotsEndpoint + '?' + params.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const data = await response.json();

            if (!response.ok || !data.success) {
                updateBookedSlotsHeader(roomName, tanggal);
                slotsContainer.innerHTML = '<div class="availability-slot-empty">' + escapeHtml(data.message || 'Gagal memuat daftar slot terbooking.') + '</div>';
                return;
            }

            renderBookedSlots(
                data.slots || [],
                (data.room && data.room.nama_ruangan) ? data.room.nama_ruangan : roomName,
                data.tanggal || tanggal
            );
        } catch (err) {
            updateBookedSlotsHeader(roomName, tanggal);
            slotsContainer.innerHTML = '<div class="availability-slot-empty">Gagal memuat daftar slot terbooking.</div>';
        }
    }

    document.querySelectorAll('.availability-preset').forEach(function (button) {
        button.addEventListener('click', function () {
            startSelect.value = this.dataset.start;
            endSelect.value = this.dataset.end;
        });
    });

    roomSelect.addEventListener('change', refreshBookedSlots);
    dateInput.addEventListener('change', refreshBookedSlots);

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        clearFieldErrors();

        const formData = new FormData(form);
        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Memeriksa...';

        try {
            const response = await fetch(checkEndpoint, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            });
            const data = await response.json();
            syncCsrfToken(data);

            const roomName = (data.room && data.room.nama_ruangan) ? data.room.nama_ruangan : getSelectedRoomName();
            const dateVal = data.tanggal || dateInput.value;

            if (Array.isArray(data.slots)) {
                renderBookedSlots(data.slots, roomName, dateVal);
            }

            if (!response.ok || !data.success) {
                resultContainer.innerHTML = '';
                showFieldErrors(data.errors || {});
                return;
            }

            if (data.available) {
                resultContainer.innerHTML = '<div class="availability-result availability-result-success">' +
                    '<strong>Ruangan Tersedia!</strong>' +
                    '<span>' + escapeHtml(roomName) + ' · ' + escapeHtml(data.jam_mulai) + '–' + escapeHtml(data.jam_selesai) +
                    ' · Estimasi ' + escapeHtml(formatRupiah(data.total)) + '.</span>' +
                    '<a href="' + escapeHtml(data.reserve_url) + '">Lanjut Buat Reservasi &rarr;</a>' +
                    '</div>';
            } else {
                resultContainer.innerHTML = '<div class="availability-result availability-result-error">' +
                    '<strong>Ruangan sudah dipesan pada jam tersebut.</strong>' +
                    '<span>Silakan pilih tanggal atau rentang jam lain.</span>' +
                    '</div>';
            }
        } catch (err) {
            form.submit();
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    });
})();
</script>
<?= $this->endSection() ?>
