<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
    $statusLabels = ['menunggu' => 'Menunggu Bayar', 'terbooking' => 'Dibooking', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
    $causeLabels  = ['pelanggan' => 'Permintaan Pelanggan', 'no_show' => 'Tidak Hadir (No-Show)', 'kolektif' => 'Pihak Kolektif'];
    $paymentLabel = $reservation['status_bayar'] === 'dp_dibayar' ? 'DP Dibayar (30%)' : ucfirst(str_replace('_', ' ', $reservation['status_bayar']));
?>
<div class="reservation-detail-page">
    <div class="reservation-detail-heading">
        <h1>Detail Reservasi — <?= esc($reservation['kode']) ?></h1>
        <div>
            <a href="<?= base_url('admin/reservations') ?>" class="admin-action admin-action-edit">Kembali</a>
            <span class="dashboard-status status-<?= esc($reservation['status']) ?>"><?= esc($statusLabels[$reservation['status']] ?? $reservation['status']) ?></span>
            <span class="reservation-payment-status payment-<?= esc($reservation['status_bayar']) ?>"><?= esc($paymentLabel) ?></span>
        </div>
    </div>
    <div class="reservation-detail-grid">
        <section><h2>Pelanggan &amp; Keperluan</h2><p><?= esc($reservation['nama_pelanggan']) ?> (<?= esc($reservation['no_hp']) ?>)</p><p><?= esc($reservation['keperluan'] ?: '-') ?></p></section>
        <section><h2>Ruangan &amp; Waktu</h2><p><?= esc($reservation['nama_ruangan']) ?></p><p><?= esc($reservation['tanggal']) ?> &middot; <?= esc(substr($reservation['jam_mulai'], 0, 5)) ?>–<?= esc(substr($reservation['jam_selesai'], 0, 5)) ?></p></section>
        <section><h2>Rincian Pembayaran</h2><p>Total: <strong>Rp <?= esc(number_format((float) $reservation['total_harga'], 0, ',', '.')) ?></strong> (<?= esc(strtoupper($reservation['opsi_bayar'])) ?>)</p><p>Sudah dibayar: <strong>Rp <?= esc(number_format($paid, 0, ',', '.')) ?></strong> · Sisa: <strong>Rp <?= esc(number_format($remaining, 0, ',', '.')) ?></strong></p></section>
    </div>
    <div class="reservation-detail-note"><strong>Pembayaran awal otomatis, pelunasan oleh admin</strong><span>Untuk reservasi Dibooking atau Dibatalkan, status bayar hanya DP Dibayar (30%) atau Lunas. Pelunasan setelah DP dicatat admin.</span></div>

    <?php if (! empty($isPendingReschedule) || in_array($reservation['reschedule_status'] ?? null, ['approved', 'rejected'], true)): ?>
        <div class="admin-cancel-panel" id="reschedule-reservasi">
            <h2 class="reservation-cancel-title">Perubahan Jadwal (Reschedule)</h2>

            <?php if (! empty($isPendingReschedule) && ! empty($reschedulePreview)): ?>
                <div class="admin-reschedule-box" role="alert">
                    <strong>Pengajuan Reschedule dari Pelanggan (Menunggu Tinjauan)</strong>
                    <p><strong>Waktu Pengajuan:</strong> <?= esc($reservation['reschedule_requested_at'] ?: '-') ?></p>
                    <p><strong>Alasan Pelanggan:</strong> <?= esc($reservation['reschedule_reason'] ?: 'Tidak mencantumkan alasan') ?></p>
                    <?php if (! empty($reschedulePreview['under_24h'])): ?>
                        <p style="color: #78350f; font-weight: 600;">Catatan Kebijakan: Jadwal kurang dari 24 jam sebelum acara — keputusan persetujuan sepenuhnya di tangan admin.</p>
                    <?php endif; ?>

                    <div class="admin-reschedule-compare">
                        <div>
                            <small>Jadwal Saat Ini</small>
                            <strong><?= esc($reservation['tanggal']) ?> &middot; <?= esc(substr($reservation['jam_mulai'], 0, 5)) ?>–<?= esc(substr($reservation['jam_selesai'], 0, 5)) ?></strong>
                            <span>Total: Rp <?= esc(number_format((float) $reservation['total_harga'], 0, ',', '.')) ?></span>
                        </div>
                        <div>
                            <small>Jadwal Baru yang Diajukan</small>
                            <strong><?= esc($reschedulePreview['tanggal']) ?> &middot; <?= esc($reschedulePreview['jam_mulai']) ?>–<?= esc($reschedulePreview['jam_selesai']) ?></strong>
                            <span>
                                Total baru: Rp <?= esc(number_format((float) $reschedulePreview['new_total'], 0, ',', '.')) ?>
                                <?php if ($reschedulePreview['price_diff'] > 0): ?>
                                    (+Rp <?= esc(number_format((float) $reschedulePreview['price_diff'], 0, ',', '.')) ?> selisih tambah)
                                <?php elseif ($reschedulePreview['price_diff'] < 0): ?>
                                    (-Rp <?= esc(number_format(abs((float) $reschedulePreview['price_diff']), 0, ',', '.')) ?> selisih turun)
                                <?php else: ?>
                                    (tanpa selisih harga)
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>

                    <p>
                        <strong>Ketersediaan Slot Baru:</strong>
                        <?php if ($reschedulePreview['is_available']): ?>
                            <span style="color: #166534; font-weight: 700;">Tersedia (tidak bentrok)</span>
                        <?php else: ?>
                            <span style="color: #b3261e; font-weight: 700;">Bentrok dengan reservasi lain — silakan tolak pengajuan ini</span>
                        <?php endif; ?>
                    </p>

                    <?php if (($reschedulePreview['overpaid'] ?? 0) > 0): ?>
                        <?php if (($reservation['opsi_bayar'] ?? 'dp') === 'dp' && ($reservation['status_bayar'] ?? '') === 'dp_dibayar'): ?>
                            <div class="admin-reschedule-warning">
                                <strong>Perhatian Kelebihan DP:</strong> DP awal yang sudah dibayar (Rp <?= esc(number_format($paid, 0, ',', '.')) ?>) melebihi total jadwal baru sebesar <strong>Rp <?= esc(number_format((float) $reschedulePreview['overpaid'], 0, ',', '.')) ?></strong>. Kelebihan DP otomatis dialokasikan sebagai tambahan pelunasan dan dapat dikonfirmasi melalui popup <strong>Konfirmasi Pelunasan</strong> (sisa pelunasan Rp 0).
                            </div>
                        <?php else: ?>
                            <div class="admin-reschedule-warning">
                                <strong>Perhatian Lebih Bayar:</strong> Pembayaran awal (Rp <?= esc(number_format($paid, 0, ',', '.')) ?>) melebihi total jadwal baru sebesar <strong>Rp <?= esc(number_format((float) $reschedulePreview['overpaid'], 0, ',', '.')) ?></strong>. Tidak ada refund otomatis sistem — rincian akan tampil di popup <strong>Konfirmasi Pelunasan</strong> (sisa pelunasan Rp 0) untuk dikonfirmasi admin.
                            </div>
                        <?php endif; ?>
                    <?php elseif (($reschedulePreview['price_diff'] ?? 0) > 0): ?>
                        <div class="admin-reschedule-warning">
                            <strong>Selisih Tambah Biaya:</strong> Pelanggan perlu membayar tambahan <strong>Rp <?= esc(number_format((float) $reschedulePreview['price_diff'], 0, ',', '.')) ?></strong> (sisa pelunasan baru: Rp <?= esc(number_format((float) ($reschedulePreview['new_remaining'] ?? 0), 0, ',', '.')) ?>).
                        </div>
                    <?php elseif (($reschedulePreview['price_diff'] ?? 0) < 0 && ($reservation['opsi_bayar'] ?? 'dp') === 'dp'): ?>
                        <div class="admin-reschedule-warning">
                            <strong>Pengurangan Durasi (Opsi DP):</strong> DP tetap dialihkan penuh (Rp <?= esc(number_format($paid, 0, ',', '.')) ?>) dan sisa pelunasan berkurang menjadi <strong>Rp <?= esc(number_format((float) ($reschedulePreview['new_remaining'] ?? 0), 0, ',', '.')) ?></strong>.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="admin-cancel-forms has-reject">
                    <form action="<?= base_url('admin/reservations/' . $reservation['id'] . '/reschedule/approve') ?>" method="post" class="admin-cancel-card">
                        <?= csrf_field() ?>
                        <h3>Setujui Reschedule &amp; Pindahkan Jadwal</h3>
                        <p class="reservation-detail-muted">Pembayaran yang sudah diterima (Rp <?= esc(number_format($paid, 0, ',', '.')) ?>) akan dialihkan ke jadwal baru. Kuota reschedule (1x) akan ditandai terpakai.</p>

                        <label class="admin-cancel-field">
                            <span>Catatan Admin (opsional)</span>
                            <input
                                type="text"
                                name="catatan_admin"
                                class="form-input"
                                maxlength="255"
                                placeholder="Contoh: Selisih biaya dibayar saat check-in"
                            >
                        </label>

                        <button type="submit" class="btn-primary" <?= ! $reschedulePreview['is_available'] ? 'disabled' : '' ?>>Setujui Reschedule &amp; Pindahkan Jadwal</button>
                    </form>

                    <form action="<?= base_url('admin/reservations/' . $reservation['id'] . '/reschedule/reject') ?>" method="post" class="admin-cancel-card admin-cancel-card-reject">
                        <?= csrf_field() ?>
                        <h3>Tolak Reschedule</h3>
                        <p class="reservation-detail-muted">Jadwal awal tetap berlaku dan terkunci untuk pelanggan ini.</p>

                        <label class="admin-cancel-field">
                            <span>Catatan Penolakan (opsional)</span>
                            <input
                                type="text"
                                name="catatan_admin"
                                class="form-input"
                                maxlength="255"
                                placeholder="Alasan penolakan (opsional)..."
                            >
                        </label>

                        <button type="submit" class="btn-secondary">Tolak Reschedule</button>
                    </form>
                </div>
            <?php elseif (($reservation['reschedule_status'] ?? null) === 'approved'): ?>
                <div class="admin-cancel-summary">
                    <p><strong>Status Reschedule:</strong> Disetujui (kuota 1x sudah digunakan)</p>
                    <p><strong>Alasan Pelanggan:</strong> <?= esc($reservation['reschedule_reason'] ?: '-') ?></p>
                    <p><strong>Catatan Admin:</strong> <?= esc($reservation['catatan_admin'] ?: '-') ?></p>
                </div>
            <?php elseif (($reservation['reschedule_status'] ?? null) === 'rejected'): ?>
                <div class="reservation-detail-note">
                    <strong>Pengajuan reschedule sebelumnya telah ditolak.</strong>
                    <?php if (! empty($reservation['catatan_admin'])): ?>
                        <span>Catatan admin: <?= esc($reservation['catatan_admin']) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="admin-cancel-panel" id="pembatalan-reservasi">
        <h2 class="reservation-cancel-title">Pembatalan Reservasi</h2>

        <?php if ($reservation['status'] === 'terbooking'): ?>
            <?php if (! empty($isPendingCancel)): ?>
                <div class="admin-cancel-request-box" role="alert">
                    <strong>Pengajuan Pembatalan dari Pelanggan (Menunggu Tinjauan)</strong>
                    <p><strong>Waktu Pengajuan:</strong> <?= esc($reservation['cancellation_requested_at'] ?: '-') ?></p>
                    <p><strong>Alasan Pelanggan:</strong> <?= esc($reservation['cancellation_reason'] ?: 'Tidak mencantumkan alasan') ?></p>
                    <p id="refund-policy-note"><strong>Referensi Kebijakan:</strong> <?= esc($refundGuide['note']) ?> (Saran refund: <strong>Rp <?= esc(number_format((float) $refundGuide['amount'], 0, ',', '.')) ?></strong>)</p>
                </div>
            <?php elseif (($reservation['cancellation_status'] ?? null) === 'rejected'): ?>
                <div class="reservation-detail-note">
                    <strong>Pengajuan pembatalan sebelumnya telah ditolak.</strong>
                    <?php if (! empty($reservation['catatan_admin'])): ?>
                        <span>Catatan admin: <?= esc($reservation['catatan_admin']) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="admin-cancel-forms <?= ! empty($isPendingCancel) ? 'has-reject' : '' ?>">
                <form action="<?= base_url('admin/reservations/' . $reservation['id'] . '/cancel/approve') ?>" method="post" class="admin-cancel-card">
                    <?= csrf_field() ?>
                    <input type="hidden" name="auto_refund" value="1">
                    <h3><?= ! empty($isPendingCancel) ? 'Setujui Pembatalan &amp; Buka Jadwal' : 'Batalkan Reservasi' ?></h3>
                    <p class="reservation-detail-muted">Status reservasi akan berubah menjadi <strong>Dibatalkan</strong> dan slot ruangan kembali terbuka untuk pelanggan lain.</p>

                    <?php
                        $selectedCause  = (string) old('pembatalan_oleh', $defaultCause ?? ($isPendingCancel ? 'pelanggan' : 'no_show'));
                        $defaultAmount  = (float) ($defaultRefund['amount'] ?? 0);
                    ?>
                    <label class="admin-cancel-field">
                        <span>Penyebab Pembatalan</span>
                        <select name="pembatalan_oleh" id="pembatalan_oleh" class="form-input" required>
                            <option value="pelanggan" <?= $selectedCause === 'pelanggan' ? 'selected' : '' ?> <?= empty($isPendingCancel) ? 'disabled' : '' ?>>
                                Permintaan Pelanggan<?= empty($isPendingCancel) ? ' (menunggu pengajuan user)' : '' ?>
                            </option>
                            <option value="no_show" <?= $selectedCause === 'no_show' ? 'selected' : '' ?>>Pelanggan Tidak Hadir (No-Show)</option>
                            <option value="kolektif" <?= $selectedCause === 'kolektif' ? 'selected' : '' ?>>Kendala Pihak Kolektif</option>
                        </select>
                    </label>

                    <label class="admin-cancel-field">
                        <span>Nominal Refund Otomatis (Rp)</span>
                        <input
                            type="number"
                            name="refund_nominal"
                            id="refund_nominal"
                            class="form-input"
                            min="0"
                            max="<?= esc((string) $paid) ?>"
                            value="<?= esc((string) $defaultAmount) ?>"
                            readonly
                        >
                        <small id="auto-refund-detail-note"><?= esc((string) ($defaultRefund['note'] ?? '')) ?> (Maksimal: Rp <?= esc(number_format($paid, 0, ',', '.')) ?>)</small>
                    </label>

                    <label class="admin-cancel-field">
                        <span>Catatan Admin (opsional)</span>
                        <input
                            type="text"
                            name="catatan_admin"
                            class="form-input"
                            maxlength="255"
                            value="<?= esc((string) old('catatan_admin', '')) ?>"
                            placeholder="Contoh: DP hangus sesuai kebijakan / Refund via transfer"
                        >
                    </label>

                    <button type="submit" class="btn-danger"><?= ! empty($isPendingCancel) ? 'Setujui Pembatalan &amp; Buka Jadwal' : 'Batalkan Reservasi' ?></button>
                </form>

                <?php if (! empty($isPendingCancel)): ?>
                    <form action="<?= base_url('admin/reservations/' . $reservation['id'] . '/cancel/reject') ?>" method="post" class="admin-cancel-card admin-cancel-card-reject">
                        <?= csrf_field() ?>
                        <h3>Tolak Pengajuan</h3>
                        <p class="reservation-detail-muted">Reservasi tetap berstatus <strong>Dibooking</strong> dan jadwal ruangan tetap terkunci.</p>

                        <label class="admin-cancel-field">
                            <span>Catatan Penolakan (opsional)</span>
                            <input
                                type="text"
                                name="catatan_admin"
                                class="form-input"
                                maxlength="255"
                                placeholder="Alasan penolakan (opsional), akan terlihat oleh pelanggan..."
                            >
                        </label>

                        <button type="submit" class="btn-secondary">Tolak Pengajuan</button>
                    </form>
                <?php endif; ?>
            </div>

            <script>
            (function () {
                const causeSelect = document.getElementById('pembatalan_oleh');
                const refundInput = document.getElementById('refund_nominal');
                const policyNote = document.getElementById('refund-policy-note');
                if (!causeSelect || !refundInput) return;

                const suggestions = {
                    pelanggan: {
                        amount: <?= json_encode((float) $refundGuide['amount']) ?>,
                        note: <?= json_encode((string) $refundGuide['note']) ?>
                    },
                    no_show: {
                        amount: 0,
                        note: 'Pelanggan tidak hadir (no-show): tidak ada pengembalian dana (0%).'
                    },
                    kolektif: {
                        amount: <?= json_encode((float) $paid) ?>,
                        note: 'Pembatalan oleh pihak Kolektif: dana dikembalikan 100% dari yang sudah dibayar.'
                    }
                };

                causeSelect.addEventListener('change', function () {
                    const item = suggestions[causeSelect.value] || suggestions.pelanggan;
                    refundInput.value = item.amount;
                    const detailNote = document.getElementById('auto-refund-detail-note');
                    if (detailNote) {
                        detailNote.textContent = item.note + ' (Otomatis: Rp ' + Math.round(item.amount).toLocaleString('id-ID') + ')';
                    }
                    if (policyNote) {
                        policyNote.textContent = 'Referensi Kebijakan: ' + item.note + ' (Saran refund: Rp ' + Math.round(item.amount).toLocaleString('id-ID') + ')';
                    }
                });
            })();
            </script>
        <?php elseif ($reservation['status'] === 'dibatalkan'): ?>
            <div class="admin-cancel-summary">
                <p><strong>Status:</strong> Dibatalkan (Jadwal ruangan telah dibuka kembali)</p>
                <p><strong>Penyebab Pembatalan:</strong> <?= esc($causeLabels[$reservation['pembatalan_oleh'] ?? ''] ?? ($reservation['pembatalan_oleh'] ?: '-')) ?></p>
                <p><strong>Alasan Pelanggan:</strong> <?= esc($reservation['cancellation_reason'] ?: '-') ?></p>
                <p><strong>Nominal Refund:</strong> Rp <?= esc(number_format((float) $reservation['refund_nominal'], 0, ',', '.')) ?></p>
                <p><strong>Catatan Admin:</strong> <?= esc($reservation['catatan_admin'] ?: '-') ?></p>
            </div>
        <?php else: ?>
            <p class="reservation-detail-muted">Reservasi telah selesai dan tidak dapat dibatalkan.</p>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
