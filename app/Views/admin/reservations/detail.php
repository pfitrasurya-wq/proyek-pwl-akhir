<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
    $statusLabels = ['terbooking' => 'Dibooking', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
    $causeLabels  = ['pelanggan' => 'Permintaan Pelanggan', 'no_show' => 'Tidak Hadir (No-Show)', 'kolektif' => 'Pihak Kolektif'];
    $paymentLabel = $reservation['status_bayar'] === 'dp_dibayar' ? 'DP Dibayar (30%)' : ucfirst(str_replace('_', ' ', $reservation['status_bayar']));
?>
<div class="reservation-detail-page">
    <div class="reservation-detail-heading">
        <h1>Detail Reservasi — <?= esc($reservation['kode']) ?></h1>
        <div>
            <a href="<?= base_url('admin/reservations') ?>" class="room-action room-action-edit">Kembali</a>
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
                    <h3><?= ! empty($isPendingCancel) ? 'Setujui Pembatalan &amp; Buka Jadwal' : 'Batalkan Reservasi' ?></h3>
                    <p class="reservation-detail-muted">Status reservasi akan berubah menjadi <strong>Dibatalkan</strong> dan slot ruangan kembali terbuka untuk pelanggan lain.</p>

                    <label class="admin-cancel-field">
                        <span>Penyebab Pembatalan</span>
                        <select name="pembatalan_oleh" id="pembatalan_oleh" class="form-input" required>
                            <option value="pelanggan" <?= old('pembatalan_oleh', 'pelanggan') === 'pelanggan' ? 'selected' : '' ?>>Permintaan Pelanggan</option>
                            <option value="no_show" <?= old('pembatalan_oleh') === 'no_show' ? 'selected' : '' ?>>Pelanggan Tidak Hadir (No-Show)</option>
                            <option value="kolektif" <?= old('pembatalan_oleh') === 'kolektif' ? 'selected' : '' ?>>Kendala Pihak Kolektif</option>
                        </select>
                    </label>

                    <label class="admin-cancel-field">
                        <span>Nominal Refund (Rp)</span>
                        <input
                            type="number"
                            name="refund_nominal"
                            id="refund_nominal"
                            class="form-input"
                            min="0"
                            max="<?= esc((string) (float) $reservation['total_harga']) ?>"
                            step="100"
                            value="<?= esc((string) old('refund_nominal', (string) (float) $refundGuide['amount'])) ?>"
                        >
                        <small>Maksimal Rp <?= esc(number_format((float) $reservation['total_harga'], 0, ',', '.')) ?> (sudah dibayar: Rp <?= esc(number_format($paid, 0, ',', '.')) ?>).</small>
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
