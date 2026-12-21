<?= $this->extend('layouts/user') ?>

<?= $this->section('content') ?>
<?php
$statusBadgeClass = static fn (string $status): string => match ($status) {
    'menunggu'   => 'badge-status-menunggu',
    'terbooking' => 'badge-status-dibooking',
    'selesai'    => 'badge-status-selesai',
    'dibatalkan' => 'badge-status-dibatalkan',
    default      => 'badge-status-selesai',
};

$paymentBadgeClass = static fn (string $statusBayar): string => match ($statusBayar) {
    'dp_dibayar'          => 'badge-pay-dp',
    'lunas'               => 'badge-pay-lunas',
    'menunggu_pembayaran' => 'badge-pay-menunggu',
    default               => 'badge-pay-menunggu',
};
?>
<div class="reservation-history-page">
    <div class="history-header">
        <div>
            <h1 class="history-title">Riwayat Reservasi Saya (<?= esc($userName ?: 'Pelanggan') ?>)</h1>
            <p class="history-subtitle">Pantau status reservasi dan pembayaran, atau ajukan pembatalan untuk reservasi aktif.</p>
        </div>
        <a href="<?= base_url('reservations/create') ?>" class="history-cta-btn">+ Buat Reservasi Baru</a>
    </div>

    <div class="history-info-banner" role="note">
        <strong>Pembayaran Reservasi</strong>
        <span>
            Reservasi berstatus Dibooking setelah pembayaran DP 30% atau pelunasan penuh berhasil.
            Pembayaran awal dicatat otomatis. Jika baru bayar DP, sisa pelunasan dicatat oleh admin.
        </span>
    </div>

    <div class="history-table-card">
        <?php if ($reservations === []): ?>
            <div class="history-empty">
                <p>Belum ada reservasi pada akun Anda.</p>
                <a href="<?= base_url('reservations/create') ?>" class="history-cta-btn">+ Buat Reservasi Baru</a>
            </div>
        <?php else: ?>
            <div class="history-table-wrap">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Ruangan</th>
                            <th>Tanggal &amp; Jam</th>
                            <th>Total &amp; Opsi Bayar</th>
                            <th>Status Reservasi</th>
                            <th>Status Bayar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $r): ?>
                            <tr class="history-row" data-reservation-id="<?= (int) $r['id'] ?>">
                                <td class="history-code"><?= esc($r['kode']) ?></td>
                                <td>
                                    <span class="history-room-name"><?= esc($r['nama_ruangan']) ?></span>
                                    <small class="history-subtext"><?= esc($r['jenis']) ?></small>
                                </td>
                                <td class="history-schedule">
                                    <span><?= esc($r['tanggal']) ?></span>
                                    <small class="history-subtext"><?= esc($r['jam_mulai']) ?>–<?= esc($r['jam_selesai']) ?></small>
                                </td>
                                <td>
                                    <strong class="history-total">Rp <?= number_format((float) $r['total_harga'], 0, ',', '.') ?></strong>
                                    <?php if ($r['opsi_bayar'] === 'dp'): ?>
                                        <small class="history-subtext">
                                            DP 30%: Rp <?= number_format((float) $r['dp_nominal'], 0, ',', '.') ?>
                                            &middot; Sisa: Rp <?= number_format((float) $r['sisa_nominal'], 0, ',', '.') ?>
                                        </small>
                                    <?php else: ?>
                                        <small class="history-subtext">Langsung Lunas (100%)</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="history-badge <?= esc($statusBadgeClass($r['status'])) ?>">
                                        <?= esc($r['status_label']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="history-pay-badge <?= esc($paymentBadgeClass($r['status_bayar'])) ?>">
                                        <?= esc($r['status_bayar_label']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="history-actions">
                                        <button
                                            type="button"
                                            class="btn-history-detail"
                                            data-detail-url="<?= base_url('reservations/' . (int) $r['id']) ?>"
                                            data-reservation-id="<?= (int) $r['id'] ?>"
                                        >Detail</button>

                                        <?php if (in_array($r['status'], ['menunggu', 'terbooking'], true) && ($r['metode_bayar'] ?? '') === 'online' && $r['status_bayar'] === 'menunggu_pembayaran'): ?>
                                            <a
                                                href="<?= base_url('reservasi/' . (int) $r['id'] . '/bayar') ?>"
                                                class="btn-history-reschedule"
                                            >Lanjutkan Bayar</a>
                                        <?php elseif ($r['status'] === 'menunggu' && ($r['metode_bayar'] ?? '') === 'di_tempat'): ?>
                                            <small class="history-subtext">Belum terkunci · Bayar di kasir Kolektif</small>
                                        <?php elseif ($r['status'] === 'terbooking' && ($r['metode_bayar'] ?? '') === 'di_tempat' && $r['status_bayar'] === 'menunggu_pembayaran'): ?>
                                            <small class="history-subtext">Bayar di kasir Kolektif</small>
                                        <?php endif; ?>

                                        <?php if ($r['status'] === 'terbooking' && $r['reschedule_pending']): ?>
                                            <span class="badge-reschedule-pending">Reschedule<br>sedang ditinjau</span>
                                        <?php elseif (($r['reschedule_status'] ?? null) === 'rejected' && $r['status'] === 'terbooking'): ?>
                                            <span class="badge-cancel-rejected">Reschedule ditolak</span>
                                        <?php endif; ?>

                                        <?php if ((int) ($r['jumlah_reschedule'] ?? 0) >= 1 && ! $r['reschedule_pending']): ?>
                                            <small class="history-subtext">Sudah di-reschedule (1x)</small>
                                        <?php endif; ?>

                                        <?php if ($r['can_request_cancellation']): ?>
                                            <button
                                                type="button"
                                                class="btn-history-cancel"
                                                data-cancel-open
                                                data-reservation-id="<?= (int) $r['id'] ?>"
                                                data-room-id="<?= (int) ($r['room_id'] ?? 0) ?>"
                                                data-cancel-url="<?= base_url('reservations/' . (int) $r['id'] . '/cancel') ?>"
                                                data-reschedule-url="<?= base_url('reservations/' . (int) $r['id'] . '/reschedule') ?>"
                                                data-kode="<?= esc($r['kode']) ?>"
                                                data-room="<?= esc($r['nama_ruangan']) ?>"
                                                data-schedule="<?= esc($r['modal_schedule_label']) ?>"
                                                data-tanggal="<?= esc($r['tanggal']) ?>"
                                                data-jam-mulai="<?= esc($r['jam_mulai']) ?>"
                                                data-jam-selesai="<?= esc($r['jam_selesai']) ?>"
                                                data-can-reschedule="<?= ! empty($r['can_request_reschedule']) ? '1' : '0' ?>"
                                                data-reschedule-under-24h="<?= ! empty($r['reschedule_under_24h']) ? '1' : '0' ?>"
                                                data-reschedule-block-reason="<?= esc((string) ($r['reschedule_block_reason'] ?? '')) ?>"
                                                data-harga-per-jam="<?= esc((string) ($r['harga_per_jam'] ?? 0)) ?>"
                                                data-total-harga="<?= esc((string) ($r['total_harga'] ?? 0)) ?>"
                                                data-opsi-bayar="<?= esc((string) ($r['opsi_bayar'] ?? 'dp')) ?>"
                                                data-status-bayar="<?= esc((string) ($r['status_bayar'] ?? 'menunggu_pembayaran')) ?>"
                                                data-paid-amount="<?= esc((string) ($r['paid_amount'] ?? 0)) ?>"
                                            >Ajukan Batal</button>
                                            <?php if (($r['cancellation_status'] ?? null) === 'rejected'): ?>
                                                <span class="badge-cancel-rejected">Pengajuan ditolak</span>
                                            <?php endif; ?>
                                        <?php elseif ($r['status'] === 'terbooking' && $r['cancellation_pending']): ?>
                                            <span class="badge-cancel-pending">Pembatalan<br>sedang ditinjau</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php if ($selectedReservation !== null): ?>
    <?php
        $cancelNoteText = '';
        if ($selectedReservation['cancellation_pending']) {
            $cancelNoteText = 'Sedang ditinjau admin' . (! empty($selectedReservation['cancellation_reason']) ? ' (' . $selectedReservation['cancellation_reason'] . ')' : '');
        } elseif ($selectedReservation['status'] === 'dibatalkan') {
            $refundFormatted = 'Rp ' . number_format((float) ($selectedReservation['refund_nominal'] ?? 0), 0, ',', '.');
            $cancelNoteText  = 'Disetujui admin · Refund: ' . $refundFormatted . (! empty($selectedReservation['catatan_admin']) ? ' · Catatan: ' . $selectedReservation['catatan_admin'] : '');
        } elseif (($selectedReservation['cancellation_status'] ?? null) === 'rejected' && $selectedReservation['status'] === 'terbooking') {
            $cancelNoteText = 'Pengajuan sebelumnya ditolak admin' . (! empty($selectedReservation['catatan_admin']) ? ' · Catatan: ' . $selectedReservation['catatan_admin'] : '');
        }

        $rescheduleNoteText = '';
        if (! empty($selectedReservation['reschedule_pending'])) {
            $targetLabel = trim((string) ($selectedReservation['reschedule_tanggal'] ?? '') . ' · ' . (string) ($selectedReservation['reschedule_jam_mulai'] ?? '') . '–' . (string) ($selectedReservation['reschedule_jam_selesai'] ?? ''));
            $rescheduleNoteText = 'Sedang ditinjau admin' . ($targetLabel !== ' · –' ? ' (usulan: ' . $targetLabel . ')' : '') . (! empty($selectedReservation['reschedule_reason']) ? ' · Alasan: ' . $selectedReservation['reschedule_reason'] : '');
        } elseif (($selectedReservation['reschedule_status'] ?? null) === 'approved') {
            $rescheduleNoteText = 'Disetujui admin (kuota reschedule 1x sudah digunakan)' . (! empty($selectedReservation['catatan_admin']) ? ' · Catatan: ' . $selectedReservation['catatan_admin'] : '');
        } elseif (($selectedReservation['reschedule_status'] ?? null) === 'rejected' && $selectedReservation['status'] === 'terbooking') {
            $rescheduleNoteText = 'Pengajuan sebelumnya ditolak admin' . (! empty($selectedReservation['catatan_admin']) ? ' · Catatan: ' . $selectedReservation['catatan_admin'] : '');
        }
    ?>
    <!-- Modal Detail Reservasi + Riwayat & Kwitansi -->
    <div class="cancel-modal-backdrop" id="user-detail-modal" aria-hidden="true" hidden>
        <div class="cancel-modal-card user-detail-modal-card" role="dialog" aria-modal="true" aria-labelledby="user-detail-modal-title">
            <div class="history-detail-header">
                <h2 id="user-detail-modal-title">Detail Reservasi Terpilih: <span id="detail-kode"><?= esc($selectedReservation['kode']) ?></span></h2>
                <span class="history-detail-created">Dibuat: <span id="detail-created-at"><?= esc($selectedReservation['created_at_label']) ?></span></span>
            </div>

            <div class="user-detail-grid">
                <div class="history-detail-col">
                    <p><strong>Ruangan:</strong> <span id="detail-room"><?= esc($selectedReservation['nama_ruangan']) ?></span></p>
                    <p><strong>Jadwal:</strong> <span id="detail-schedule"><?= esc($selectedReservation['jadwal_label']) ?></span></p>
                    <p><strong>Keperluan:</strong> <span id="detail-keperluan"><?= esc($selectedReservation['keperluan']) ?></span></p>
                </div>
                <div class="history-detail-col">
                    <p><strong>Opsi &amp; Metode:</strong> <span id="detail-opsi-bayar"><?= esc($selectedReservation['opsi_bayar_label']) ?></span> · <span id="detail-metode-bayar"><?= esc(($selectedReservation['metode_bayar'] ?? '') === 'online' ? 'Online (Collabo Pay)' : 'Bayar di Tempat') ?></span></p>
                    <p><strong>Total:</strong> <span id="detail-total-harga">Rp <?= number_format((float) $selectedReservation['total_harga'], 0, ',', '.') ?></span></p>
                    <p><strong>Dibayar:</strong> <span id="detail-paid-amount">Rp <?= number_format((float) ($selectedReservation['paid_amount'] ?? 0), 0, ',', '.') ?></span> · <strong>Sisa:</strong> <span id="detail-sisa-amount">Rp <?= number_format((float) ($selectedReservation['sisa_nominal'] ?? 0), 0, ',', '.') ?></span></p>
                </div>
            </div>

            <div class="history-detail-status" style="margin: 12px 0; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <strong>Status:</strong>
                <span id="detail-status-badge" class="history-badge <?= esc($statusBadgeClass($selectedReservation['status'])) ?>">
                    <?= esc($selectedReservation['status_label']) ?>
                </span>
                <span id="detail-payment-badge" class="history-pay-badge <?= esc($paymentBadgeClass($selectedReservation['status_bayar'])) ?>">
                    <?= esc($selectedReservation['status_bayar_label']) ?>
                </span>
            </div>

            <p id="detail-cancel-note" <?= $cancelNoteText !== '' ? '' : 'hidden' ?> style="font-size: 13px; margin-bottom: 6px;">
                <strong>Pembatalan:</strong>
                <span id="detail-cancel-note-text"><?= esc($cancelNoteText) ?></span>
            </p>
            <p id="detail-reschedule-note" <?= $rescheduleNoteText !== '' ? '' : 'hidden' ?> style="font-size: 13px; margin-bottom: 6px;">
                <strong>Reschedule:</strong>
                <span id="detail-reschedule-note-text"><?= esc($rescheduleNoteText) ?></span>
            </p>

            <div class="user-detail-payments">
                <h3>Riwayat Pembayaran &amp; Transaksi</h3>
                <div id="detail-payments-list">
                    <p class="history-subtext">Belum ada transaksi pembayaran.</p>
                </div>
            </div>

            <div class="cancel-modal-actions" style="margin-top: 16px;">
                <button type="button" id="user-detail-modal-close" class="btn-modal-back">Tutup</button>
                <a id="detail-pay-link" href="#" class="btn-history-reschedule" hidden>Lanjutkan Bayar</a>
                <a id="detail-receipt-link" href="#" class="btn-modal-submit" hidden>Lihat Kwitansi</a>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Ajukan Pembatalan -->
<div class="cancel-modal-backdrop" id="cancel-reservation-modal" aria-hidden="true" hidden>
    <div class="cancel-modal-card" role="dialog" aria-modal="true" aria-labelledby="cancel-modal-title">
        <h2 id="cancel-modal-title" class="cancel-modal-title">Ajukan Pembatalan</h2>
        <p class="cancel-modal-subtitle">
            Pengajuan akan ditinjau oleh admin. Reservasi dan jadwal tetap berlaku sampai pengajuan disetujui.
        </p>

        <div class="cancel-modal-summary">
            <div>
                <strong id="modal-cancel-room">-</strong>
                <span id="modal-cancel-schedule">-</span>
            </div>
            <span id="modal-cancel-kode" class="cancel-modal-code">-</span>
        </div>

        <form id="cancel-reservation-form" method="post" action="">
            <?= csrf_field() ?>

            <fieldset id="cancel-fields-wrap" class="cancel-reason-group">
                <legend class="cancel-reason-legend">Alasan pembatalan (opsional)</legend>

                <label class="cancel-reason-option">
                    <input type="radio" name="cancellation_reason_choice" value="Perubahan jadwal">
                    <span>Perubahan jadwal</span>
                </label>

                <div id="cancel-reschedule-fields-wrap" class="cancel-reschedule-panel" hidden>
                    <p id="cancel-reschedule-block-note" class="cancel-mode-block-note" hidden></p>

                    <div id="cancel-reschedule-inputs">
                        <div class="cancel-reschedule-tabs">
                            <label class="cancel-reschedule-tab">
                                <input type="radio" name="cancel_reschedule_scope" value="same_day" checked disabled>
                                <span>Pindah jam di hari yang sama</span>
                            </label>
                            <label class="cancel-reschedule-tab">
                                <input type="radio" name="cancel_reschedule_scope" value="other_day" disabled>
                                <span>Pindah ke jam lain di hari lain</span>
                            </label>
                        </div>

                        <input type="hidden" id="cancel_reschedule_mode" name="reschedule_mode" value="" disabled>

                        <div class="admin-cancel-field">
                            <label for="cancel_reschedule_tanggal">Tanggal Baru</label>
                            <input
                                type="date"
                                id="cancel_reschedule_tanggal"
                                name="reschedule_tanggal"
                                class="form-input"
                                min="<?= date('Y-m-d') ?>"
                                disabled
                            >
                            <small id="cancel-reschedule-date-hint" class="history-subtext"></small>
                        </div>

                        <div class="reschedule-time-grid">
                            <div class="admin-cancel-field">
                                <label for="cancel_reschedule_jam_mulai">Jam Mulai (09.00–23.00)</label>
                                <select id="cancel_reschedule_jam_mulai" name="reschedule_jam_mulai" class="form-input" disabled>
                                    <?php for ($hour = 9; $hour <= 22; $hour++): ?>
                                        <?php $time = sprintf('%02d:00', $hour); ?>
                                        <option value="<?= $time ?>"><?= $time ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="admin-cancel-field">
                                <label for="cancel_reschedule_jam_selesai">Jam Selesai</label>
                                <select id="cancel_reschedule_jam_selesai" name="reschedule_jam_selesai" class="form-input" disabled>
                                    <?php for ($hour = 10; $hour <= 23; $hour++): ?>
                                        <?php $time = sprintf('%02d:00', $hour); ?>
                                        <option value="<?= $time ?>"><?= $time ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>

                        <div id="cancel-slot-box" class="slot-availability-box" aria-live="polite">
                            <div id="cancel-slot-booked" class="slot-booked-summary">Memuat ketersediaan slot...</div>
                            <div id="cancel-slot-status" class="slot-status-text"></div>
                            <div id="cancel-price-impact" class="slot-price-impact" hidden></div>
                        </div>

                        <div class="admin-cancel-field">
                            <label for="cancel_reschedule_reason">Catatan / Alasan Perubahan Jadwal (opsional)</label>
                            <input
                                type="text"
                                id="cancel_reschedule_reason"
                                name="reschedule_reason"
                                class="form-input"
                                maxlength="255"
                                placeholder="Contoh: Pindah jam karena agenda tim bergeser..."
                                disabled
                            >
                        </div>
                    </div>
                </div>

                <label class="cancel-reason-option">
                    <input type="radio" name="cancellation_reason_choice" value="Kegiatan dibatalkan">
                    <span>Kegiatan dibatalkan</span>
                </label>

                <label class="cancel-reason-option">
                    <input type="radio" name="cancellation_reason_choice" value="Alasan lain">
                    <span>Alasan lain</span>
                </label>

                <div id="cancel-reason-other-wrap" class="cancel-reason-other-wrap" hidden>
                    <input
                        type="text"
                        id="cancellation_reason_other"
                        name="cancellation_reason_other"
                        class="form-input"
                        maxlength="255"
                        placeholder="Tuliskan alasan lainnya (opsional)..."
                    >
                </div>
            </fieldset>

            <div class="cancel-modal-actions">
                <button type="button" id="cancel-modal-close" class="btn-modal-back">Kembali</button>
                <button type="submit" id="cancel-modal-submit" class="btn-modal-submit">Kirim Pengajuan</button>
            </div>
        </form>
    </div>
</div>

<?php if ($reservations !== []): ?>
<script>
(function () {
    const reservationsMap = <?= json_encode(
        array_column($reservations, null, 'id'),
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    const statusClassMap = {
        menunggu: 'badge-status-menunggu',
        terbooking: 'badge-status-dibooking',
        selesai: 'badge-status-selesai',
        dibatalkan: 'badge-status-dibatalkan'
    };

    const paymentClassMap = {
        dp_dibayar: 'badge-pay-dp',
        lunas: 'badge-pay-lunas',
        menunggu_pembayaran: 'badge-pay-menunggu'
    };

    const slotsEndpoint = <?= json_encode(base_url('availability/slots')) ?>;
    const todayStr = <?= json_encode(date('Y-m-d')) ?>;

    const detailModal = document.getElementById('user-detail-modal');
    const detailModalCloseBtn = document.getElementById('user-detail-modal-close');
    const payBaseUrl = <?= json_encode(base_url('reservasi/')) ?>;
    const modal = document.getElementById('cancel-reservation-modal');
    const cancelForm = document.getElementById('cancel-reservation-form');
    const modalRoom = document.getElementById('modal-cancel-room');
    const modalSchedule = document.getElementById('modal-cancel-schedule');
    const modalKode = document.getElementById('modal-cancel-kode');
    const closeBtn = document.getElementById('cancel-modal-close');
    const cancelSubmitBtn = document.getElementById('cancel-modal-submit');
    const otherWrap = document.getElementById('cancel-reason-other-wrap');
    const otherInput = document.getElementById('cancellation_reason_other');
    const reasonRadios = modal ? modal.querySelectorAll('input[name="cancellation_reason_choice"]') : [];
    const rescheduleScopeRadios = modal ? modal.querySelectorAll('input[name="cancel_reschedule_scope"]') : [];
    const rescheduleBlockNote = document.getElementById('cancel-reschedule-block-note');
    const cancelRescheduleWrap = document.getElementById('cancel-reschedule-fields-wrap');
    const cancelRescheduleInputsWrap = document.getElementById('cancel-reschedule-inputs');
    const cancelRescheduleModeInput = document.getElementById('cancel_reschedule_mode');
    const cancelRescheduleDateInput = document.getElementById('cancel_reschedule_tanggal');
    const cancelRescheduleDateHint = document.getElementById('cancel-reschedule-date-hint');
    const cancelRescheduleStartSelect = document.getElementById('cancel_reschedule_jam_mulai');
    const cancelRescheduleEndSelect = document.getElementById('cancel_reschedule_jam_selesai');
    const cancelRescheduleReasonInput = document.getElementById('cancel_reschedule_reason');
    const cancelSlotBox = document.getElementById('cancel-slot-box');
    const cancelSlotBooked = document.getElementById('cancel-slot-booked');
    const cancelSlotStatus = document.getElementById('cancel-slot-status');
    const cancelPriceImpact = document.getElementById('cancel-price-impact');

    let activeCancelContext = null;
    const slotCache = {};

    function addOneDay(dateStr) {
        if (!dateStr) return todayStr;
        const parts = dateStr.split('-').map(Number);
        if (parts.length !== 3) return todayStr;
        const d = new Date(parts[0], parts[1] - 1, parts[2] + 1);
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + day;
    }

    async function fetchBookedSlots(roomId, tanggal, excludeId) {
        const key = roomId + '|' + tanggal + '|' + excludeId;
        if (slotCache[key]) {
            return slotCache[key];
        }
        const url = slotsEndpoint + '?room_id=' + encodeURIComponent(roomId)
            + '&tanggal=' + encodeURIComponent(tanggal)
            + '&exclude_reservation_id=' + encodeURIComponent(excludeId);
        const response = await fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
        if (!response.ok) {
            throw new Error('Gagal memuat ketersediaan slot.');
        }
        const payload = await response.json();
        const slots = Array.isArray(payload.slots) ? payload.slots : [];
        slotCache[key] = slots;
        return slots;
    }

    function renderBookedSlots(container, slots) {
        if (!container) return;
        container.innerHTML = '';
        if (!slots.length) {
            const msg = document.createElement('span');
            msg.textContent = 'Slot terpesan pada tanggal ini: tidak ada (seluruh jam 09.00–23.00 tersedia).';
            container.appendChild(msg);
            return;
        }
        const label = document.createElement('span');
        label.textContent = 'Jam yang sudah terpesan orang lain: ';
        container.appendChild(label);

        const list = document.createElement('div');
        list.className = 'slot-booked-pills';
        slots.forEach(function (slot) {
            const pill = document.createElement('span');
            pill.className = 'slot-booked-pill';
            pill.textContent = slot.jam || (slot.jam_mulai + '–' + slot.jam_selesai);
            list.appendChild(pill);
        });
        container.appendChild(list);
    }

    function formatRupiahId(val) {
        return 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
    }

    function updatePriceImpact(el, cfg, newStart, newEnd) {
        if (!el) return;
        const startHour = Number((newStart || '0:00').split(':')[0]);
        const endHour = Number((newEnd || '0:00').split(':')[0]);
        const oldStartHour = Number((cfg.oldStart || '0:00').split(':')[0]);
        const oldEndHour = Number((cfg.oldEnd || '0:00').split(':')[0]);
        const newHours = endHour - startHour;
        const oldHours = Math.max(0, oldEndHour - oldStartHour);
        const hargaPerJam = Number(cfg.hargaPerJam || 0);
        const oldTotal = Number(cfg.totalHarga || 0);
        const paidAmount = Number(cfg.paidAmount || 0);

        if (newHours <= 0 || hargaPerJam <= 0) {
            el.hidden = true;
            el.textContent = '';
            return;
        }

        const newTotal = Math.round(newHours * hargaPerJam);
        const diff = Math.round(newTotal - oldTotal);
        const overpaid = Math.max(0, Math.round(paidAmount - newTotal));
        const newRemaining = Math.max(0, Math.round(newTotal - paidAmount));
        let msg = '';

        if (diff > 0) {
            msg = 'Durasi: ' + oldHours + ' jam → ' + newHours + ' jam · Total baru: ' + formatRupiahId(newTotal)
                + ' (+' + formatRupiahId(diff) + ' selisih tambah, dibayar setelah disetujui admin).';
        } else if (diff < 0) {
            const absDiff = Math.abs(diff);
            if (cfg.opsiBayar === 'dp' && cfg.statusBayar === 'dp_dibayar') {
                if (overpaid > 0) {
                    msg = 'Durasi: ' + oldHours + ' jam → ' + newHours + ' jam · Total baru: ' + formatRupiahId(newTotal)
                        + ' (-' + formatRupiahId(absDiff) + '). DP yang sudah dibayar melebihi total baru; status langsung menjadi Lunas tanpa refund DP.';
                } else {
                    msg = 'Durasi: ' + oldHours + ' jam → ' + newHours + ' jam · Total baru: ' + formatRupiahId(newTotal)
                        + ' (-' + formatRupiahId(absDiff) + '). DP tetap dialihkan penuh dan sisa pelunasan berkurang menjadi ' + formatRupiahId(newRemaining) + '.';
                }
            } else if (overpaid > 0) {
                msg = 'Durasi: ' + oldHours + ' jam → ' + newHours + ' jam · Total baru: ' + formatRupiahId(newTotal)
                    + ' (-' + formatRupiahId(absDiff) + '). Kelebihan bayar ' + formatRupiahId(overpaid)
                    + ' tidak di-refund otomatis dan mengikuti kebijakan/kesepakatan pengelola.';
            } else {
                msg = 'Durasi: ' + oldHours + ' jam → ' + newHours + ' jam · Total baru: ' + formatRupiahId(newTotal)
                    + ' (-' + formatRupiahId(absDiff) + ', mengikuti kebijakan/kesepakatan pengelola).';
            }
        } else {
            msg = 'Durasi tetap ' + newHours + ' jam · Total tetap ' + formatRupiahId(newTotal) + ' (tanpa selisih biaya).';
        }

        el.textContent = msg;
        el.hidden = false;
    }

    async function validateRescheduleUI(cfg) {
        const {
            roomId,
            reservationId,
            oldDate,
            oldStart,
            oldEnd,
            mode,
            dateInput,
            startSelect,
            endSelect,
            slotBox,
            bookedEl,
            statusEl,
            priceEl,
            submitBtn
        } = cfg;

        if (!dateInput || !startSelect || !endSelect || !slotBox || !bookedEl || !statusEl || !submitBtn) {
            return;
        }

        const newDate = dateInput.value || '';
        const newStart = startSelect.value || '';
        const newEnd = endSelect.value || '';

        updatePriceImpact(priceEl, cfg, newStart, newEnd);

        const setStatus = function (text, ok) {
            statusEl.textContent = text;
            slotBox.classList.toggle('slot-availability-ok', ok === true);
            slotBox.classList.toggle('slot-availability-conflict', ok === false);
            submitBtn.disabled = ok === false;
        };

        if (!roomId || !newDate) {
            bookedEl.textContent = 'Pilih tanggal terlebih dahulu untuk mengecek slot.';
            setStatus('', false);
            return;
        }

        if (newDate < todayStr) {
            bookedEl.textContent = '';
            setStatus('Tanggal tidak boleh di masa lalu.', false);
            return;
        }

        if (mode === 'same_day' && newDate !== oldDate) {
            bookedEl.textContent = '';
            setStatus('Untuk pindah jam di hari yang sama, tanggal harus sama (' + oldDate + ').', false);
            return;
        }

        if (mode === 'other_day' && newDate === oldDate) {
            bookedEl.textContent = '';
            setStatus('Untuk pindah ke hari lain, pilih tanggal selain ' + oldDate + '.', false);
            return;
        }

        bookedEl.textContent = 'Mengecek ketersediaan slot...';
        statusEl.textContent = '';

        let slots = [];
        try {
            slots = await fetchBookedSlots(roomId, newDate, reservationId);
        } catch (err) {
            bookedEl.textContent = 'Tidak dapat memuat daftar slot saat ini (validasi tetap dicek server).';
            setStatus('', null);
            submitBtn.disabled = false;
            return;
        }

        renderBookedSlots(bookedEl, slots);

        if (!newStart || !newEnd || newEnd <= newStart) {
            setStatus('Jam selesai harus lebih besar dari jam mulai.', false);
            return;
        }

        if (newDate === oldDate && newStart === oldStart && newEnd === oldEnd) {
            setStatus('Pilih jam yang berbeda dari jadwal saat ini (' + oldStart + '–' + oldEnd + ').', false);
            return;
        }

        const conflict = slots.find(function (slot) {
            return newStart < slot.jam_selesai && newEnd > slot.jam_mulai;
        });

        if (conflict) {
            setStatus('Bentrok dengan reservasi lain pada jam ' + (conflict.jam || (conflict.jam_mulai + '–' + conflict.jam_selesai)) + '. Pilih jam lain.', false);
            return;
        }

        setStatus('Jadwal tersedia dan tidak bentrok. Siap diajukan ke admin.', true);
    }

    function openDetailModal(data) {
        if (!detailModal || !data) {
            return;
        }

        document.getElementById('detail-kode').textContent = data.kode || '-';
        document.getElementById('detail-created-at').textContent = data.created_at_label || '-';
        document.getElementById('detail-room').textContent = data.nama_ruangan || '-';
        document.getElementById('detail-schedule').textContent = data.jadwal_label || '-';
        document.getElementById('detail-keperluan').textContent = data.keperluan || '-';
        document.getElementById('detail-opsi-bayar').textContent = data.opsi_bayar_label || '-';
        const metodeEl = document.getElementById('detail-metode-bayar');
        if (metodeEl) {
            metodeEl.textContent = data.metode_bayar === 'online' ? 'Online (Collabo Pay)' : 'Bayar di Tempat';
        }
        const totalEl = document.getElementById('detail-total-harga');
        if (totalEl) totalEl.textContent = formatRupiahId(data.total_harga);
        const paidEl = document.getElementById('detail-paid-amount');
        if (paidEl) paidEl.textContent = formatRupiahId(data.paid_amount);
        const sisaEl = document.getElementById('detail-sisa-amount');
        if (sisaEl) sisaEl.textContent = formatRupiahId(data.sisa_nominal);

        const statusBadge = document.getElementById('detail-status-badge');
        statusBadge.textContent = data.status_label || data.status || '-';
        statusBadge.className = 'history-badge ' + (statusClassMap[data.status] || 'badge-status-selesai');

        const paymentBadge = document.getElementById('detail-payment-badge');
        paymentBadge.textContent = data.status_bayar_label || data.status_bayar || '-';
        paymentBadge.className = 'history-pay-badge ' + (paymentClassMap[data.status_bayar] || 'badge-pay-menunggu');

        const cancelNote = document.getElementById('detail-cancel-note');
        const cancelNoteText = document.getElementById('detail-cancel-note-text');
        if (data.cancellation_pending) {
            const reasonSuffix = data.cancellation_reason ? ' (' + data.cancellation_reason + ')' : '';
            cancelNoteText.textContent = 'Sedang ditinjau admin' + reasonSuffix;
            cancelNote.hidden = false;
        } else if (data.status === 'dibatalkan') {
            const refundFormatted = formatRupiahId(data.refund_nominal);
            const adminNote = data.catatan_admin ? ' · Catatan: ' + data.catatan_admin : '';
            cancelNoteText.textContent = 'Disetujui admin · Refund: ' + refundFormatted + adminNote;
            cancelNote.hidden = false;
        } else if (data.cancellation_status === 'rejected' && data.status === 'terbooking') {
            const adminNote = data.catatan_admin ? ' · Catatan: ' + data.catatan_admin : '';
            cancelNoteText.textContent = 'Pengajuan sebelumnya ditolak admin' + adminNote;
            cancelNote.hidden = false;
        } else {
            cancelNoteText.textContent = '';
            cancelNote.hidden = true;
        }

        const rescheduleNote = document.getElementById('detail-reschedule-note');
        const rescheduleNoteText = document.getElementById('detail-reschedule-note-text');
        if (rescheduleNote && rescheduleNoteText) {
            if (data.reschedule_pending) {
                const target = data.reschedule_tanggal
                    ? ' (usulan: ' + data.reschedule_tanggal + ' · ' + (data.reschedule_jam_mulai || '') + '–' + (data.reschedule_jam_selesai || '') + ')'
                    : '';
                const reasonSuffix = data.reschedule_reason ? ' · Alasan: ' + data.reschedule_reason : '';
                rescheduleNoteText.textContent = 'Sedang ditinjau admin' + target + reasonSuffix;
                rescheduleNote.hidden = false;
            } else if (data.reschedule_status === 'approved') {
                const adminNote = data.catatan_admin ? ' · Catatan: ' + data.catatan_admin : '';
                rescheduleNoteText.textContent = 'Disetujui admin (kuota reschedule 1x sudah digunakan)' + adminNote;
                rescheduleNote.hidden = false;
            } else if (data.reschedule_status === 'rejected' && data.status === 'terbooking') {
                const adminNote = data.catatan_admin ? ' · Catatan: ' + data.catatan_admin : '';
                rescheduleNoteText.textContent = 'Pengajuan sebelumnya ditolak admin' + adminNote;
                rescheduleNote.hidden = false;
            } else {
                rescheduleNoteText.textContent = '';
                rescheduleNote.hidden = true;
            }
        }

        const paymentsList = document.getElementById('detail-payments-list');
        if (paymentsList) {
            paymentsList.innerHTML = '';
            const payments = Array.isArray(data.payments) ? data.payments : [];
            if (!payments.length) {
                const empty = document.createElement('p');
                empty.className = 'history-subtext';
                empty.textContent = 'Belum ada transaksi pembayaran.';
                paymentsList.appendChild(empty);
            } else {
                payments.forEach(function (p) {
                    const row = document.createElement('div');
                    row.className = 'user-detail-payment-row';
                    const left = document.createElement('div');
                    const code = document.createElement('strong');
                    code.textContent = (p.kode_transaksi || '-') + ' · ' + String(p.jenis || '').toUpperCase();
                    const meta = document.createElement('small');
                    meta.textContent = String(p.metode || '-').toUpperCase() + (p.channel ? ' (' + p.channel + ')' : '') + ' · ' + (p.paid_at || 'Menunggu pembayaran');
                    left.append(code, meta);

                    const right = document.createElement('div');
                    right.className = 'user-detail-payment-right';
                    const amt = document.createElement('strong');
                    amt.textContent = formatRupiahId(p.jumlah);
                    const st = document.createElement('small');
                    st.textContent = p.status === 'berhasil' ? 'Berhasil' : (p.status === 'kedaluwarsa' ? 'Kedaluwarsa' : 'Menunggu');
                    right.append(amt, st);

                    row.append(left, right);
                    paymentsList.appendChild(row);
                });
            }
        }

        const payLink = document.getElementById('detail-pay-link');
        if (payLink) {
            const canPayOnline = (data.status === 'menunggu' || data.status === 'terbooking')
                && data.metode_bayar === 'online'
                && data.status_bayar === 'menunggu_pembayaran';
            payLink.hidden = !canPayOnline;
            if (canPayOnline) {
                payLink.href = payBaseUrl + encodeURIComponent(data.id) + '/bayar';
            }
        }

        const receiptLink = document.getElementById('detail-receipt-link');
        if (receiptLink) {
            const hasPayment = Number(data.paid_amount || 0) > 0 || (Array.isArray(data.payments) && data.payments.some(p => p.status === 'berhasil'));
            receiptLink.hidden = !hasPayment;
            if (hasPayment) {
                receiptLink.href = payBaseUrl + encodeURIComponent(data.id) + '/kwitansi';
            }
        }

        detailModal.hidden = false;
        detailModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    }

    function closeDetailModal() {
        if (!detailModal) return;
        detailModal.hidden = true;
        detailModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
    }

    if (detailModalCloseBtn) {
        detailModalCloseBtn.addEventListener('click', closeDetailModal);
    }
    if (detailModal) {
        detailModal.addEventListener('click', function (event) {
            if (event.target === detailModal) {
                closeDetailModal();
            }
        });
    }
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && detailModal && !detailModal.hidden) {
            closeDetailModal();
        }
    });

    document.querySelectorAll('.btn-history-detail').forEach(function (button) {
        button.addEventListener('click', async function () {
            const id = button.dataset.reservationId;
            const url = button.dataset.detailUrl;

            try {
                const response = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                if (response.ok) {
                    const payload = await response.json();
                    if (payload && payload.success && payload.reservation) {
                        openDetailModal(payload.reservation);
                        return;
                    }
                }
            } catch (err) {
                // Fallback ke data yang sudah tersedia di halaman
            }

            if (reservationsMap[id]) {
                openDetailModal(reservationsMap[id]);
            }
        });
    });

    function setRescheduleInputsEnabled(enabled) {
        rescheduleScopeRadios.forEach(function (radio) {
            radio.disabled = !enabled;
        });
        cancelRescheduleModeInput.disabled = !enabled;
        cancelRescheduleDateInput.disabled = !enabled;
        cancelRescheduleStartSelect.disabled = !enabled;
        cancelRescheduleEndSelect.disabled = !enabled;
        cancelRescheduleReasonInput.disabled = !enabled;
        cancelRescheduleDateInput.required = enabled;
        cancelRescheduleStartSelect.required = enabled;
        cancelRescheduleEndSelect.required = enabled;
    }

    function applyCancelRescheduleScope(scope) {
        if (!activeCancelContext || !cancelForm || !activeCancelContext.canReschedule) {
            return;
        }

        cancelForm.action = activeCancelContext.rescheduleUrl;
        setRescheduleInputsEnabled(true);

        if (scope === 'same_day') {
            cancelRescheduleModeInput.value = 'same_day';
            cancelRescheduleDateInput.value = activeCancelContext.oldDate;
            cancelRescheduleDateInput.readOnly = true;
            cancelRescheduleDateHint.textContent = 'Tanggal dikunci pada ' + activeCancelContext.oldDate + '. Pilih jam mulai & selesai baru.';
            cancelSubmitBtn.textContent = 'Ajukan Pindah Jam';
        } else {
            cancelRescheduleModeInput.value = 'other_day';
            cancelRescheduleDateInput.readOnly = false;
            if (!cancelRescheduleDateInput.value || cancelRescheduleDateInput.value === activeCancelContext.oldDate) {
                cancelRescheduleDateInput.value = addOneDay(activeCancelContext.oldDate);
            }
            cancelRescheduleDateHint.textContent = 'Pilih tanggal lain selain ' + activeCancelContext.oldDate + ' lalu tentukan jamnya.';
            cancelSubmitBtn.textContent = 'Ajukan Pindah Jadwal';
        }

        validateRescheduleUI({
            roomId: activeCancelContext.roomId,
            reservationId: activeCancelContext.reservationId,
            oldDate: activeCancelContext.oldDate,
            oldStart: activeCancelContext.oldStart,
            oldEnd: activeCancelContext.oldEnd,
            mode: scope === 'same_day' ? 'same_day' : 'other_day',
            dateInput: cancelRescheduleDateInput,
            startSelect: cancelRescheduleStartSelect,
            endSelect: cancelRescheduleEndSelect,
            slotBox: cancelSlotBox,
            bookedEl: cancelSlotBooked,
            statusEl: cancelSlotStatus,
            priceEl: cancelPriceImpact,
            hargaPerJam: activeCancelContext.hargaPerJam,
            totalHarga: activeCancelContext.totalHarga,
            opsiBayar: activeCancelContext.opsiBayar,
            statusBayar: activeCancelContext.statusBayar,
            paidAmount: activeCancelContext.paidAmount,
            submitBtn: cancelSubmitBtn
        });
    }

    function updateCancelReasonView() {
        if (!activeCancelContext || !cancelForm) {
            return;
        }

        const checked = modal ? modal.querySelector('input[name="cancellation_reason_choice"]:checked') : null;
        const value = checked ? checked.value : '';

        const showOther = value === 'Alasan lain';
        if (otherWrap) {
            otherWrap.hidden = !showOther;
        }
        if (otherInput) {
            otherInput.disabled = !showOther;
        }

        if (value === 'Perubahan jadwal') {
            cancelRescheduleWrap.hidden = false;

            if (activeCancelContext.canReschedule) {
                if (rescheduleBlockNote) {
                    if (activeCancelContext.under24h) {
                        rescheduleBlockNote.classList.add('is-warning');
                        rescheduleBlockNote.textContent = 'Catatan kebijakan: jadwal reservasi kurang dari 24 jam. Pengajuan pindah jadwal tetap dikirim untuk ditinjau dan dikonfirmasi oleh admin.';
                        rescheduleBlockNote.hidden = false;
                    } else {
                        rescheduleBlockNote.classList.remove('is-warning');
                        rescheduleBlockNote.hidden = true;
                        rescheduleBlockNote.textContent = '';
                    }
                }
                if (cancelRescheduleInputsWrap) {
                    cancelRescheduleInputsWrap.hidden = false;
                }
                const checkedScope = modal ? modal.querySelector('input[name="cancel_reschedule_scope"]:checked') : null;
                applyCancelRescheduleScope(checkedScope ? checkedScope.value : 'same_day');
            } else {
                if (cancelRescheduleInputsWrap) {
                    cancelRescheduleInputsWrap.hidden = true;
                }
                setRescheduleInputsEnabled(false);
                cancelRescheduleModeInput.value = '';
                if (rescheduleBlockNote) {
                    const reasonText = activeCancelContext.blockReason || 'Reschedule tidak tersedia untuk reservasi ini.';
                    rescheduleBlockNote.classList.remove('is-warning');
                    rescheduleBlockNote.textContent = reasonText + ' Anda tetap dapat mengirim pengajuan pembatalan.';
                    rescheduleBlockNote.hidden = false;
                }
                cancelForm.action = activeCancelContext.cancelUrl;
                cancelSubmitBtn.disabled = false;
                cancelSubmitBtn.textContent = 'Kirim Pengajuan';
            }
            return;
        }

        cancelRescheduleWrap.hidden = true;
        setRescheduleInputsEnabled(false);
        cancelRescheduleModeInput.value = '';
        cancelForm.action = activeCancelContext.cancelUrl;
        cancelSubmitBtn.disabled = false;
        cancelSubmitBtn.textContent = 'Kirim Pengajuan';

        if (showOther && otherInput) {
            otherInput.focus();
        }
    }

    function openCancelModal(trigger) {
        if (!modal || !cancelForm) {
            return;
        }

        activeCancelContext = {
            reservationId: trigger.dataset.reservationId || '',
            roomId: trigger.dataset.roomId || '',
            cancelUrl: trigger.dataset.cancelUrl || '',
            rescheduleUrl: trigger.dataset.rescheduleUrl || '',
            oldDate: trigger.dataset.tanggal || '',
            oldStart: trigger.dataset.jamMulai || '10:00',
            oldEnd: trigger.dataset.jamSelesai || '12:00',
            canReschedule: trigger.dataset.canReschedule === '1',
            under24h: trigger.dataset.rescheduleUnder24h === '1',
            blockReason: trigger.dataset.rescheduleBlockReason || '',
            hargaPerJam: Number(trigger.dataset.hargaPerJam || 0),
            totalHarga: Number(trigger.dataset.totalHarga || 0),
            opsiBayar: trigger.dataset.opsiBayar || 'dp',
            statusBayar: trigger.dataset.statusBayar || 'menunggu_pembayaran',
            paidAmount: Number(trigger.dataset.paidAmount || 0)
        };

        modalRoom.textContent = trigger.dataset.room || '-';
        modalSchedule.textContent = trigger.dataset.schedule || '-';
        modalKode.textContent = trigger.dataset.kode || '-';

        reasonRadios.forEach(function (radio) {
            radio.checked = false;
        });
        if (otherInput) {
            otherInput.value = '';
        }
        if (cancelRescheduleStartSelect) {
            cancelRescheduleStartSelect.value = activeCancelContext.oldStart;
        }
        if (cancelRescheduleEndSelect) {
            cancelRescheduleEndSelect.value = activeCancelContext.oldEnd;
        }
        if (cancelRescheduleDateInput) {
            cancelRescheduleDateInput.value = activeCancelContext.oldDate;
        }
        if (cancelRescheduleReasonInput) {
            cancelRescheduleReasonInput.value = '';
        }
        rescheduleScopeRadios.forEach(function (radio) {
            radio.checked = radio.value === 'same_day';
        });

        updateCancelReasonView();

        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    }

    function closeCancelModal() {
        if (!modal) {
            return;
        }
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
    }

    document.querySelectorAll('[data-cancel-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            openCancelModal(button);
        });
    });

    rescheduleScopeRadios.forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (radio.checked) {
                applyCancelRescheduleScope(radio.value);
            }
        });
    });

    [cancelRescheduleDateInput, cancelRescheduleStartSelect, cancelRescheduleEndSelect].forEach(function (el) {
        if (!el) return;
        el.addEventListener('change', function () {
            if (!activeCancelContext || cancelRescheduleWrap.hidden || !activeCancelContext.canReschedule) return;
            const currentMode = cancelRescheduleModeInput.value || '';
            validateRescheduleUI({
                roomId: activeCancelContext.roomId,
                reservationId: activeCancelContext.reservationId,
                oldDate: activeCancelContext.oldDate,
                oldStart: activeCancelContext.oldStart,
                oldEnd: activeCancelContext.oldEnd,
                mode: currentMode,
                dateInput: cancelRescheduleDateInput,
                startSelect: cancelRescheduleStartSelect,
                endSelect: cancelRescheduleEndSelect,
                slotBox: cancelSlotBox,
                bookedEl: cancelSlotBooked,
                statusEl: cancelSlotStatus,
                priceEl: cancelPriceImpact,
                hargaPerJam: activeCancelContext.hargaPerJam,
                totalHarga: activeCancelContext.totalHarga,
                opsiBayar: activeCancelContext.opsiBayar,
                statusBayar: activeCancelContext.statusBayar,
                paidAmount: activeCancelContext.paidAmount,
                submitBtn: cancelSubmitBtn
            });
        });
    });

    reasonRadios.forEach(function (radio) {
        radio.addEventListener('change', updateCancelReasonView);
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', closeCancelModal);
    }

    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeCancelModal();
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal && !modal.hidden) {
            closeCancelModal();
        }
    });
})();
</script>
<?php endif; ?>
<?= $this->endSection() ?>
