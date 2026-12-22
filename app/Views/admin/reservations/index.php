<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="reservation-admin-page">
    <div class="admin-page-header">
        <div>
            <h1 class="admin-page-title">Kelola Reservasi &amp; Pembayaran</h1>
            <p class="admin-page-subtitle">Pantau pembayaran masuk dan catat pelunasan untuk reservasi yang sudah DP.</p>
        </div>
        <div class="reservation-heading-badges">
            <?php if (($pendingCancelCount ?? 0) > 0): ?>
                <a href="<?= base_url('admin/reservations?pengajuan=batal') ?>" class="reservation-pending-pill">
                    <?= esc($pendingCancelCount) ?> pengajuan batal
                </a>
            <?php endif; ?>
            <?php if (($pendingRescheduleCount ?? 0) > 0): ?>
                <a href="<?= base_url('admin/reservations?pengajuan=reschedule') ?>" class="reservation-pending-pill">
                    <?= esc($pendingRescheduleCount) ?> pengajuan reschedule
                </a>
            <?php endif; ?>
            <span class="reservation-count"><?= count($reservations) ?> reservasi</span>
        </div>
    </div>

    <form action="<?= base_url('admin/reservations') ?>" method="get" class="admin-filter-bar reservation-filter-bar">
        <label>
            <span>Cari Nama Pelanggan / Kode</span>
            <input type="search" name="q" class="form-input admin-filter-input" value="<?= esc($keyword) ?>" placeholder="Contoh: Rina atau RSV-...">
        </label>
        <label>
            <span>Status Reservasi</span>
            <select name="status" class="form-input admin-filter-select">
                <option value="">Semua Status</option>
                <option value="menunggu" <?= $status === 'menunggu' ? 'selected' : '' ?>>Menunggu Bayar</option>
                <option value="terbooking" <?= $status === 'terbooking' ? 'selected' : '' ?>>Dibooking</option>
                <option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                <option value="dibatalkan" <?= $status === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
        </label>
        <label>
            <span>Status Pembayaran</span>
            <select name="status_bayar" class="form-input admin-filter-select">
                <option value="">Semua Pembayaran</option>
                <option value="menunggu_pembayaran" <?= $statusPayment === 'menunggu_pembayaran' ? 'selected' : '' ?>>Menunggu Pembayaran</option>
                <option value="dp_dibayar" <?= $statusPayment === 'dp_dibayar' ? 'selected' : '' ?>>DP Dibayar</option>
                <option value="lunas" <?= $statusPayment === 'lunas' ? 'selected' : '' ?>>Lunas</option>
            </select>
        </label>
        <label>
            <span>Pengajuan</span>
            <select name="pengajuan" class="form-input admin-filter-select">
                <option value="">Semua</option>
                <option value="batal" <?= ($pengajuan ?? '') === 'batal' ? 'selected' : '' ?>>Menunggu Tinjauan Batal</option>
                <option value="reschedule" <?= ($pengajuan ?? '') === 'reschedule' ? 'selected' : '' ?>>Menunggu Tinjauan Reschedule</option>
            </select>
        </label>
        <label>
            <span>Filter Tanggal</span>
            <input type="date" name="tanggal" class="form-input admin-filter-input" value="<?= esc($tanggal) ?>">
        </label>
        <button type="submit" class="btn-primary">Cari</button>
        <a href="<?= base_url('admin/reservations') ?>" class="btn-secondary">Reset</a>
    </form>

    <div class="reservation-admin-table-wrap">
        <table class="reservation-admin-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Ruangan &amp; Jadwal</th>
                    <th>Total &amp; Opsi</th>
                    <th>Status Reservasi</th>
                    <th>Status Bayar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reservations)): ?>
                    <tr><td colspan="7" class="table-empty">Belum ada data reservasi.</td></tr>
                <?php else: ?>
                    <?php foreach ($reservations as $reservation): ?>
                        <?php
                            $statusLabels = ['menunggu' => 'Menunggu Bayar', 'terbooking' => 'Dibooking', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
                            $paymentLabels = ['menunggu_pembayaran' => 'Menunggu', 'dp_dibayar' => 'DP Dibayar (30%)', 'lunas' => 'Lunas'];
                            $modalItem = $reservationModalData[(int) $reservation['id']] ?? null;
                            $remaining = $modalItem !== null
                                ? (float) $modalItem['remaining']
                                : max(0, (float) $reservation['total_harga'] - (float) $reservation['dp_nominal']);
                            $isRescheduledRow = $modalItem !== null && ! empty($modalItem['is_rescheduled']);
                            $isPendingCancel = $reservation['status'] === 'terbooking'
                                && (($reservation['cancellation_status'] ?? null) === 'pending' || ($reservation['pengajuan'] ?? null) === 'batal');
                            $isPendingReschedule = $reservation['status'] === 'terbooking'
                                && (($reservation['reschedule_status'] ?? null) === 'pending' || ($reservation['pengajuan'] ?? null) === 'reschedule');
                        ?>
                        <tr class="<?= ($isPendingCancel || $isPendingReschedule) ? 'reservation-row-pending' : '' ?>">
                            <td class="reservation-code"><?= esc($reservation['kode']) ?></td>
                            <td><strong><?= esc($reservation['nama_pelanggan']) ?></strong><small><?= esc($reservation['no_hp']) ?></small></td>
                            <td><strong><?= esc($reservation['nama_ruangan']) ?></strong><small><?= esc($reservation['tanggal']) ?> &middot; <?= esc(substr($reservation['jam_mulai'], 0, 5)) ?>–<?= esc(substr($reservation['jam_selesai'], 0, 5)) ?></small></td>
                            <td><strong>Rp <?= esc(number_format((float) $reservation['total_harga'], 0, ',', '.')) ?></strong><small><?= ($reservation['metode_bayar'] ?? '') === 'di_tempat' && $reservation['status_bayar'] === 'menunggu_pembayaran' ? 'Di Tempat · ' . ($reservation['opsi_bayar'] === 'dp' ? 'DP 30%' : 'Lunas 100%') . ' (Belum bayar)' : ($reservation['opsi_bayar'] === 'dp' ? ($isRescheduledRow ? 'DP dibayar' : 'DP 30%') . ' · Sisa Rp ' . number_format($remaining, 0, ',', '.') : ($reservation['status_bayar'] === 'dp_dibayar' ? 'Sudah bayar Rp ' . number_format((float) ($modalItem['paid'] ?? $reservation['dp_nominal']), 0, ',', '.') . ' · Sisa Rp ' . number_format($remaining, 0, ',', '.') : 'Langsung Lunas')) ?></small></td>
                            <td>
                                <span class="dashboard-status status-<?= esc($reservation['status']) ?>"><?= esc($statusLabels[$reservation['status']] ?? $reservation['status']) ?></span>
                                <?php if ($isPendingCancel): ?>
                                    <span class="admin-badge admin-badge-pending-cancel">Pengajuan Batal</span>
                                    <?php if (! empty($reservation['cancellation_reason'])): ?>
                                        <small><?= esc($reservation['cancellation_reason']) ?></small>
                                    <?php endif; ?>
                                <?php elseif ($isPendingReschedule): ?>
                                    <span class="admin-badge admin-badge-pending-reschedule">Pengajuan Reschedule</span>
                                    <?php if (! empty($reservation['reschedule_tanggal'])): ?>
                                        <small>Usulan: <?= esc($reservation['reschedule_tanggal']) ?> &middot; <?= esc(substr((string) $reservation['reschedule_jam_mulai'], 0, 5)) ?>–<?= esc(substr((string) $reservation['reschedule_jam_selesai'], 0, 5)) ?></small>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td><span class="reservation-payment-status payment-<?= esc($reservation['status_bayar']) ?>"><?= esc($paymentLabels[$reservation['status_bayar']] ?? $reservation['status_bayar']) ?></span></td>
                            <td class="reservation-actions">
                                <?php if ($isPendingCancel): ?>
                                    <button type="button" class="admin-action admin-action-review" data-modal="cancel-review-modal" data-id="<?= esc($reservation['id']) ?>">Tinjau Batal</button>
                                <?php elseif ($isPendingReschedule): ?>
                                    <button type="button" class="admin-action admin-action-review" data-modal="reschedule-review-modal" data-id="<?= esc($reservation['id']) ?>">Tinjau Reschedule</button>
                                <?php endif; ?>
                                <button type="button" class="admin-action admin-action-edit" data-modal="detail-reservation-modal" data-id="<?= esc($reservation['id']) ?>">Lihat Detail</button>
                                <?php if (($reservation['metode_bayar'] ?? '') === 'di_tempat' && $reservation['status_bayar'] === 'menunggu_pembayaran' && $reservation['status'] !== 'dibatalkan'): ?>
                                    <?php if ($reservation['opsi_bayar'] === 'dp'): ?>
                                        <button type="button" class="admin-action admin-action-settle" data-modal="settle-modal" data-settle-mode="confirm_dp" data-action="<?= base_url('admin/reservations/' . $reservation['id'] . '/terima-dp') ?>" data-id="<?= esc($reservation['id']) ?>" data-code="<?= esc($reservation['kode']) ?>" data-customer="<?= esc($reservation['nama_pelanggan']) ?>" data-room="<?= esc($reservation['nama_ruangan']) ?>" data-total="Rp <?= esc(number_format((float) $reservation['total_harga'], 0, ',', '.')) ?>" data-dp="Rp 0" data-remaining="Rp <?= esc(number_format(round((float) $reservation['total_harga'] * 0.30, 2), 0, ',', '.')) ?>">Terima DP</button>
                                    <?php else: ?>
                                        <button type="button" class="admin-action admin-action-settle" data-modal="settle-modal" data-settle-mode="confirm_lunas" data-action="<?= base_url('admin/reservations/' . $reservation['id'] . '/lunasi') ?>" data-id="<?= esc($reservation['id']) ?>" data-code="<?= esc($reservation['kode']) ?>" data-customer="<?= esc($reservation['nama_pelanggan']) ?>" data-room="<?= esc($reservation['nama_ruangan']) ?>" data-total="Rp <?= esc(number_format((float) $reservation['total_harga'], 0, ',', '.')) ?>" data-dp="Rp 0" data-remaining="Rp <?= esc(number_format((float) $reservation['total_harga'], 0, ',', '.')) ?>">Terima Lunas</button>
                                    <?php endif; ?>
                                <?php elseif ($reservation['status_bayar'] === 'dp_dibayar' && $reservation['status'] !== 'dibatalkan'): ?>
                                    <button type="button" class="admin-action admin-action-settle" data-modal="settle-modal" data-settle-mode="settle" data-action="<?= base_url('admin/reservations/' . $reservation['id'] . '/lunasi') ?>" data-id="<?= esc($reservation['id']) ?>" data-code="<?= esc($reservation['kode']) ?>" data-customer="<?= esc($reservation['nama_pelanggan']) ?>" data-room="<?= esc($reservation['nama_ruangan']) ?>" data-total="Rp <?= esc(number_format((float) $reservation['total_harga'], 0, ',', '.')) ?>" data-dp="Rp <?= esc(number_format((float) $reservation['dp_nominal'], 0, ',', '.')) ?>" data-remaining="Rp <?= esc(number_format($remaining, 0, ',', '.')) ?>">Pelunasan</button>
                                <?php endif; ?>
                                <button type="button" class="admin-action admin-action-delete" data-modal="delete-reservation-modal" data-action="<?= base_url('admin/reservations/' . $reservation['id'] . '/delete') ?>" data-id="<?= esc($reservation['id']) ?>" data-code="<?= esc($reservation['kode']) ?>" data-customer="<?= esc($reservation['nama_pelanggan']) ?>" data-room="<?= esc($reservation['nama_ruangan']) ?>">Hapus</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="admin-modal" id="settle-modal" aria-hidden="true">
    <div class="admin-modal-card" role="dialog" aria-modal="true" aria-labelledby="settle-modal-title">
        <span class="modal-label modal-label-brown">TINDAKAN ADMIN</span>
        <h2 id="settle-modal-title">Konfirmasi Pelunasan</h2>
        <p id="settle-intro">Pastikan sisa pembayaran sudah diterima sebelum menandai transaksi ini lunas.</p>
        <div class="modal-summary">
            <strong id="settle-code"></strong>
            <strong id="settle-customer"></strong>
            <span>Total reservasi <b id="settle-total"></b></span>
            <span><em id="settle-dp-label" style="font-style: normal;">DP sudah dibayar (30%)</em> <b id="settle-dp"></b></span>
            <span id="settle-extra-credit-row" hidden>Tambahan pelunasan dari sisa DP awal <b id="settle-extra-credit"></b></span>
            <span id="settle-overpaid-row" hidden><em id="settle-overpaid-label" style="font-style: normal;">Kelebihan bayar di atas total baru</em> <b id="settle-overpaid"></b></span>
            <hr>
            <strong><em id="settle-remaining-label" style="font-style: normal;">Sisa pelunasan</em> <b id="settle-remaining"></b></strong>
        </div>
        <div id="settle-reschedule-note" class="admin-reschedule-warning" style="margin-bottom: 10px;" hidden></div>
        <p id="settle-help" class="modal-help">Setelah dikonfirmasi, status bayar menjadi Lunas. Status reservasi tetap Dibooking.</p>
        <div class="admin-modal-actions"><button type="button" class="btn-secondary modal-close">Kembali</button><form id="settle-form" method="post"><?= csrf_field() ?><button type="submit" id="settle-submit-btn" class="btn-primary">Konfirmasi Pelunasan</button></form></div>
    </div>
</div>

<div class="admin-modal" id="delete-reservation-modal" aria-hidden="true">
    <div class="admin-modal-card" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title">
        <span class="modal-label modal-label-red">TINDAKAN ADMIN</span>
        <h2 id="delete-modal-title">Hapus reservasi?</h2>
        <p>Reservasi ini beserta data transaksi pembayarannya akan dihapus permanen dari daftar admin dan riwayat pelanggan, serta jadwal ruangan kembali terbuka. Tindakan ini tidak dapat dibatalkan.</p>
        <div class="modal-summary"><strong id="delete-code"></strong><span id="delete-customer"></span><span id="delete-room"></span></div>
        <div class="modal-warning">Penghapusan tidak memproses pembatalan reservasi atau pengembalian dana.</div>
        <div class="admin-modal-actions"><button type="button" class="btn-secondary modal-close">Batal</button><form id="delete-reservation-form" method="post"><?= csrf_field() ?><button type="submit" class="btn-danger">Hapus Reservasi</button></form></div>
    </div>
</div>
<div class="admin-modal" id="detail-reservation-modal" aria-hidden="true">
    <div class="admin-modal-card admin-modal-card-wide" role="dialog" aria-modal="true" aria-labelledby="detail-modal-title">
        <div class="admin-modal-header-row">
            <div>
                <span class="modal-label modal-label-brown">DETAIL RESERVASI</span>
                <h2 id="detail-modal-title">Detail Reservasi — <span id="adm-detail-kode">-</span></h2>
            </div>
            <div id="adm-detail-badges"></div>
        </div>

        <div class="admin-detail-modal-grid">
            <section>
                <h3>Pelanggan &amp; Keperluan</h3>
                <p><strong id="adm-detail-customer">-</strong></p>
                <p id="adm-detail-contact" class="history-subtext">-</p>
                <p id="adm-detail-keperluan">-</p>
            </section>
            <section>
                <h3>Ruangan &amp; Jadwal</h3>
                <p><strong id="adm-detail-room">-</strong></p>
                <p id="adm-detail-schedule">-</p>
            </section>
            <section>
                <h3>Rincian Pembayaran</h3>
                <p>Total: <strong id="adm-detail-total">-</strong> (<span id="adm-detail-opsi">-</span>)</p>
                <p>Dibayar: <strong id="adm-detail-paid">-</strong> · Sisa: <strong id="adm-detail-remaining">-</strong></p>
            </section>
        </div>

        <div id="adm-detail-extra" class="modal-summary" hidden></div>

        <div class="admin-modal-actions">
            <button type="button" class="btn-secondary modal-close">Tutup</button>
            <button type="button" id="adm-detail-open-reschedule" class="admin-action admin-action-review" hidden>Tinjau Reschedule</button>
            <button type="button" id="adm-detail-open-cancel" class="btn-danger" hidden>Batalkan / Tinjau Batal</button>
        </div>
    </div>
</div>

<div class="admin-modal" id="cancel-review-modal" aria-hidden="true">
    <div class="admin-modal-card admin-modal-card-wide" role="dialog" aria-modal="true" aria-labelledby="cancel-review-title">
        <span class="modal-label modal-label-red">PEMBATALAN RESERVASI</span>
        <h2 id="cancel-review-title">Tinjau Pembatalan — <span id="adm-cancel-kode">-</span></h2>

        <div class="modal-summary">
            <strong id="adm-cancel-customer">-</strong>
            <span id="adm-cancel-room-schedule">-</span>
            <span>Sudah dibayar <b id="adm-cancel-paid">Rp 0</b></span>
        </div>

        <div id="adm-cancel-request-box" class="admin-cancel-request-box" hidden>
            <strong>Pengajuan Pembatalan dari Pelanggan (Menunggu Tinjauan)</strong>
            <p><strong>Waktu Pengajuan:</strong> <span id="adm-cancel-req-time">-</span></p>
            <p><strong>Alasan Pelanggan:</strong> <span id="adm-cancel-req-reason">-</span></p>
        </div>

        <form id="adm-cancel-approve-form" method="post" class="admin-cancel-card">
            <?= csrf_field() ?>
            <input type="hidden" name="auto_refund" value="1">
            <input type="hidden" name="redirect_to" value="list">

            <label class="admin-cancel-field">
                <span>Penyebab Pembatalan</span>
                <select name="pembatalan_oleh" id="adm-cancel-cause" class="form-input" required>
                    <option value="pelanggan">Permintaan Pelanggan</option>
                    <option value="no_show">Pelanggan Tidak Hadir (No-Show)</option>
                    <option value="kolektif">Kendala Pihak Kolektif</option>
                </select>
            </label>

            <div class="auto-refund-box">
                <span class="auto-refund-label">Nominal Refund Otomatis (sesuai kebijakan PRD)</span>
                <strong id="adm-cancel-refund-display" class="auto-refund-amount">Rp 0</strong>
                <input type="hidden" name="refund_nominal" id="adm-cancel-refund-input" value="0">
                <small id="adm-cancel-refund-note" class="auto-refund-note">-</small>
            </div>

            <label class="admin-cancel-field">
                <span>Catatan Admin (opsional)</span>
                <input type="text" name="catatan_admin" class="form-input" maxlength="255" placeholder="Contoh: DP hangus sesuai kebijakan / Refund via transfer">
            </label>

            <div class="admin-modal-actions">
                <button type="button" class="btn-secondary modal-close">Kembali</button>
                <button type="submit" id="adm-cancel-approve-btn" class="btn-danger">Setujui Pembatalan &amp; Buka Jadwal</button>
            </div>
        </form>

        <form id="adm-cancel-reject-form" method="post" class="admin-cancel-card admin-cancel-card-reject admin-modal-divider" hidden>
            <?= csrf_field() ?>
            <input type="hidden" name="redirect_to" value="list">
            <h3>Tolak Pengajuan Pembatalan</h3>
            <p class="reservation-detail-muted">Reservasi tetap berstatus <strong>Dibooking</strong> dan jadwal tetap terkunci.</p>
            <label class="admin-cancel-field">
                <span>Catatan Penolakan (opsional)</span>
                <input type="text" name="catatan_admin" class="form-input" maxlength="255" placeholder="Alasan penolakan (opsional)...">
            </label>
            <div class="admin-modal-actions">
                <button type="submit" class="btn-secondary">Tolak Pengajuan</button>
            </div>
        </form>
    </div>
</div>

<div class="admin-modal" id="reschedule-review-modal" aria-hidden="true">
    <div class="admin-modal-card admin-modal-card-wide" role="dialog" aria-modal="true" aria-labelledby="reschedule-review-title">
        <span class="modal-label modal-label-brown">PERUBAHAN JADWAL (RESCHEDULE)</span>
        <h2 id="reschedule-review-title">Tinjau Reschedule — <span id="adm-res-kode">-</span></h2>

        <div class="admin-reschedule-box">
            <p><strong>Pelanggan:</strong> <span id="adm-res-customer">-</span> · <strong id="adm-res-room">-</strong></p>
            <p><strong>Waktu Pengajuan:</strong> <span id="adm-res-req-time">-</span></p>
            <p><strong>Alasan Pelanggan:</strong> <span id="adm-res-req-reason">-</span></p>
            <p id="adm-res-under24" style="color: #78350f; font-weight: 600;" hidden>Catatan Kebijakan: Jadwal kurang dari 24 jam sebelum acara — keputusan persetujuan sepenuhnya di tangan admin.</p>

            <div class="admin-reschedule-compare">
                <div>
                    <small>Jadwal Saat Ini</small>
                    <strong id="adm-res-old-schedule">-</strong>
                    <span id="adm-res-old-total">-</span>
                </div>
                <div>
                    <small>Jadwal Baru yang Diajukan</small>
                    <strong id="adm-res-new-schedule">-</strong>
                    <span id="adm-res-new-total">-</span>
                </div>
            </div>

            <p><strong>Ketersediaan Slot Baru:</strong> <span id="adm-res-availability">-</span></p>
            <div id="adm-res-warning" class="admin-reschedule-warning" hidden></div>
        </div>

        <form id="adm-res-approve-form" method="post" class="admin-cancel-card">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect_to" value="list">
            <label class="admin-cancel-field">
                <span>Catatan Admin (opsional)</span>
                <input type="text" name="catatan_admin" class="form-input" maxlength="255" placeholder="Contoh: Selisih biaya dibayar saat check-in">
            </label>
            <div class="admin-modal-actions">
                <button type="button" class="btn-secondary modal-close">Kembali</button>
                <button type="submit" id="adm-res-approve-btn" class="btn-primary">Setujui Reschedule &amp; Pindahkan Jadwal</button>
            </div>
        </form>

        <form id="adm-res-reject-form" method="post" class="admin-cancel-card admin-cancel-card-reject admin-modal-divider">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect_to" value="list">
            <h3>Tolak Reschedule</h3>
            <p class="reservation-detail-muted">Jadwal awal tetap berlaku dan terkunci untuk pelanggan ini.</p>
            <label class="admin-cancel-field">
                <span>Catatan Penolakan (opsional)</span>
                <input type="text" name="catatan_admin" class="form-input" maxlength="255" placeholder="Alasan penolakan (opsional)...">
            </label>
            <div class="admin-modal-actions">
                <button type="submit" class="btn-secondary">Tolak Reschedule</button>
            </div>
        </form>
    </div>
</div>

<script id="admin-reservations-data" type="application/json"><?= json_encode(
    $reservationModalData ?? [],
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?></script>
<?= $this->endSection() ?>
