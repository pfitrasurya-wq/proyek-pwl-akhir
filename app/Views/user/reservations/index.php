<?= $this->extend('layouts/user') ?>

<?= $this->section('content') ?>
<?php
$statusBadgeClass = static fn (string $status): string => match ($status) {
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
                            <?php $isSelected = $selectedReservation !== null && $selectedReservation['id'] === $r['id']; ?>
                            <tr class="history-row <?= $isSelected ? 'is-selected' : '' ?>" data-reservation-id="<?= (int) $r['id'] ?>">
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
                                            class="btn-history-detail <?= $isSelected ? 'is-active' : '' ?>"
                                            data-detail-url="<?= base_url('reservations/' . (int) $r['id']) ?>"
                                            data-reservation-id="<?= (int) $r['id'] ?>"
                                        >Detail</button>

                                        <?php if ($r['can_request_cancellation']): ?>
                                            <button
                                                type="button"
                                                class="btn-history-cancel"
                                                data-cancel-open
                                                data-cancel-url="<?= base_url('reservations/' . (int) $r['id'] . '/cancel') ?>"
                                                data-kode="<?= esc($r['kode']) ?>"
                                                data-room="<?= esc($r['nama_ruangan']) ?>"
                                                data-schedule="<?= esc($r['modal_schedule_label']) ?>"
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
        <section class="history-detail-card" id="selected-reservation-panel" aria-live="polite">
            <div class="history-detail-header">
                <h2>Detail Reservasi Terpilih: <span id="detail-kode"><?= esc($selectedReservation['kode']) ?></span></h2>
                <span class="history-detail-created">Dibuat: <span id="detail-created-at"><?= esc($selectedReservation['created_at_label']) ?></span></span>
            </div>
            <div class="history-detail-grid">
                <div class="history-detail-col">
                    <p><strong>Ruangan:</strong> <span id="detail-room"><?= esc($selectedReservation['nama_ruangan']) ?></span></p>
                    <p><strong>Jadwal:</strong> <span id="detail-schedule"><?= esc($selectedReservation['jadwal_label']) ?></span></p>
                </div>
                <div class="history-detail-col">
                    <p><strong>Keperluan:</strong> <span id="detail-keperluan"><?= esc($selectedReservation['keperluan']) ?></span></p>
                    <p><strong>Opsi bayar:</strong> <span id="detail-opsi-bayar"><?= esc($selectedReservation['opsi_bayar_label']) ?></span></p>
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
                    ?>
                    <p id="detail-cancel-note" <?= $cancelNoteText !== '' ? '' : 'hidden' ?>>
                        <strong>Pembatalan:</strong>
                        <span id="detail-cancel-note-text"><?= esc($cancelNoteText) ?></span>
                    </p>
                </div>
                <div class="history-detail-col history-detail-status">
                    <strong>Status:</strong>
                    <span id="detail-status-badge" class="history-badge <?= esc($statusBadgeClass($selectedReservation['status'])) ?>">
                        <?= esc($selectedReservation['status_label']) ?>
                    </span>
                    <span id="detail-payment-badge" class="history-pay-badge <?= esc($paymentBadgeClass($selectedReservation['status_bayar'])) ?>">
                        <?= esc($selectedReservation['status_bayar_label']) ?>
                    </span>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>

<!-- Modal Ajukan Pembatalan -->
<div class="cancel-modal-backdrop" id="cancel-reservation-modal" aria-hidden="true" hidden>
    <div class="cancel-modal-card" role="dialog" aria-modal="true" aria-labelledby="cancel-modal-title">
        <h2 id="cancel-modal-title" class="cancel-modal-title">Ajukan Pembatalan</h2>
        <p class="cancel-modal-subtitle">
            Pengajuan akan ditinjau oleh admin. Reservasi dan jadwal tetap berlaku sampai pembatalan disetujui.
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

            <fieldset class="cancel-reason-group">
                <legend class="cancel-reason-legend">Alasan pembatalan (opsional)</legend>

                <label class="cancel-reason-option">
                    <input type="radio" name="cancellation_reason_choice" value="Perubahan jadwal">
                    <span>Perubahan jadwal</span>
                </label>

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
                <button type="submit" class="btn-modal-submit">Kirim Pengajuan</button>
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
        terbooking: 'badge-status-dibooking',
        selesai: 'badge-status-selesai',
        dibatalkan: 'badge-status-dibatalkan'
    };

    const paymentClassMap = {
        dp_dibayar: 'badge-pay-dp',
        lunas: 'badge-pay-lunas',
        menunggu_pembayaran: 'badge-pay-menunggu'
    };

    const panel = document.getElementById('selected-reservation-panel');
    const modal = document.getElementById('cancel-reservation-modal');
    const cancelForm = document.getElementById('cancel-reservation-form');
    const modalRoom = document.getElementById('modal-cancel-room');
    const modalSchedule = document.getElementById('modal-cancel-schedule');
    const modalKode = document.getElementById('modal-cancel-kode');
    const closeBtn = document.getElementById('cancel-modal-close');
    const otherWrap = document.getElementById('cancel-reason-other-wrap');
    const otherInput = document.getElementById('cancellation_reason_other');
    const reasonRadios = modal ? modal.querySelectorAll('input[name="cancellation_reason_choice"]') : [];

    function updateDetailPanel(data) {
        if (!panel || !data) {
            return;
        }

        document.getElementById('detail-kode').textContent = data.kode || '-';
        document.getElementById('detail-created-at').textContent = data.created_at_label || '-';
        document.getElementById('detail-room').textContent = data.nama_ruangan || '-';
        document.getElementById('detail-schedule').textContent = data.jadwal_label || '-';
        document.getElementById('detail-keperluan').textContent = data.keperluan || '-';
        document.getElementById('detail-opsi-bayar').textContent = data.opsi_bayar_label || '-';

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
            const refundFormatted = 'Rp ' + Math.round(Number(data.refund_nominal) || 0).toLocaleString('id-ID');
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

        document.querySelectorAll('.history-row').forEach(function (row) {
            row.classList.toggle('is-selected', String(row.dataset.reservationId) === String(data.id));
        });
        document.querySelectorAll('.btn-history-detail').forEach(function (btn) {
            btn.classList.toggle('is-active', String(btn.dataset.reservationId) === String(data.id));
        });
    }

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
                        updateDetailPanel(payload.reservation);
                        return;
                    }
                }
            } catch (err) {
                // Fallback ke data yang sudah tersedia di halaman
            }

            if (reservationsMap[id]) {
                updateDetailPanel(reservationsMap[id]);
            }
        });
    });

    function openCancelModal(trigger) {
        if (!modal || !cancelForm) {
            return;
        }

        cancelForm.action = trigger.dataset.cancelUrl || '';
        modalRoom.textContent = trigger.dataset.room || '-';
        modalSchedule.textContent = trigger.dataset.schedule || '-';
        modalKode.textContent = trigger.dataset.kode || '-';

        reasonRadios.forEach(function (radio) {
            radio.checked = false;
        });
        if (otherInput) {
            otherInput.value = '';
        }
        if (otherWrap) {
            otherWrap.hidden = true;
        }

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

    reasonRadios.forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (!otherWrap) {
                return;
            }
            const showOther = radio.value === 'Alasan lain' && radio.checked;
            otherWrap.hidden = !showOther;
            if (showOther && otherInput) {
                otherInput.focus();
            }
        });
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
