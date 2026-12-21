<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="reservation-admin-page">
    <div class="room-admin-heading">
        <div>
            <h1 class="page-title">Kelola Reservasi &amp; Pembayaran</h1>
            <p class="page-subtitle">Pantau pembayaran masuk dan catat pelunasan untuk reservasi yang sudah DP.</p>
        </div>
        <div class="reservation-heading-badges">
            <?php if (($pendingCancelCount ?? 0) > 0): ?>
                <a href="<?= base_url('admin/reservations?pengajuan=batal') ?>" class="reservation-pending-pill">
                    <?= esc($pendingCancelCount) ?> pengajuan batal
                </a>
            <?php endif; ?>
            <span class="reservation-count"><?= count($reservations) ?> reservasi</span>
        </div>
    </div>

    <form action="<?= base_url('admin/reservations') ?>" method="get" class="reservation-filter-bar">
        <label>
            <span>Cari Nama Pelanggan / Kode</span>
            <input type="search" name="q" class="form-input" value="<?= esc($keyword) ?>" placeholder="Contoh: Rina atau RSV-...">
        </label>
        <label>
            <span>Status Reservasi</span>
            <select name="status" class="form-input">
                <option value="">Semua Status</option>
                <option value="terbooking" <?= $status === 'terbooking' ? 'selected' : '' ?>>Dibooking</option>
                <option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                <option value="dibatalkan" <?= $status === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
        </label>
        <label>
            <span>Status Pembayaran</span>
            <select name="status_bayar" class="form-input">
                <option value="">Semua Pembayaran</option>
                <option value="menunggu_pembayaran" <?= $statusPayment === 'menunggu_pembayaran' ? 'selected' : '' ?>>Menunggu Pembayaran</option>
                <option value="dp_dibayar" <?= $statusPayment === 'dp_dibayar' ? 'selected' : '' ?>>DP Dibayar</option>
                <option value="lunas" <?= $statusPayment === 'lunas' ? 'selected' : '' ?>>Lunas</option>
            </select>
        </label>
        <label>
            <span>Pengajuan</span>
            <select name="pengajuan" class="form-input">
                <option value="">Semua</option>
                <option value="batal" <?= ($pengajuan ?? '') === 'batal' ? 'selected' : '' ?>>Menunggu Tinjauan Batal</option>
            </select>
        </label>
        <label>
            <span>Filter Tanggal</span>
            <input type="date" name="tanggal" class="form-input" value="<?= esc($tanggal) ?>">
        </label>
        <button type="submit" class="btn-secondary">Cari</button>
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
                            $statusLabels = ['terbooking' => 'Dibooking', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
                            $paymentLabels = ['menunggu_pembayaran' => 'Menunggu', 'dp_dibayar' => 'DP Dibayar (30%)', 'lunas' => 'Lunas'];
                            $remaining = max(0, (float) $reservation['total_harga'] - (float) $reservation['dp_nominal']);
                            $isPendingCancel = $reservation['status'] === 'terbooking'
                                && (($reservation['cancellation_status'] ?? null) === 'pending' || ($reservation['pengajuan'] ?? null) === 'batal');
                        ?>
                        <tr class="<?= $isPendingCancel ? 'reservation-row-pending' : '' ?>">
                            <td class="reservation-code"><?= esc($reservation['kode']) ?></td>
                            <td><strong><?= esc($reservation['nama_pelanggan']) ?></strong><small><?= esc($reservation['no_hp']) ?></small></td>
                            <td><strong><?= esc($reservation['nama_ruangan']) ?></strong><small><?= esc($reservation['tanggal']) ?> &middot; <?= esc(substr($reservation['jam_mulai'], 0, 5)) ?>–<?= esc(substr($reservation['jam_selesai'], 0, 5)) ?></small></td>
                            <td><strong>Rp <?= esc(number_format((float) $reservation['total_harga'], 0, ',', '.')) ?></strong><small><?= $reservation['opsi_bayar'] === 'dp' ? 'DP 30% · Sisa Rp ' . number_format($remaining, 0, ',', '.') : 'Langsung Lunas' ?></small></td>
                            <td>
                                <span class="dashboard-status status-<?= esc($reservation['status']) ?>"><?= esc($statusLabels[$reservation['status']] ?? $reservation['status']) ?></span>
                                <?php if ($isPendingCancel): ?>
                                    <span class="badge-admin-pending-cancel">Pengajuan Batal</span>
                                    <?php if (! empty($reservation['cancellation_reason'])): ?>
                                        <small><?= esc($reservation['cancellation_reason']) ?></small>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td><span class="reservation-payment-status payment-<?= esc($reservation['status_bayar']) ?>"><?= esc($paymentLabels[$reservation['status_bayar']] ?? $reservation['status_bayar']) ?></span></td>
                            <td class="reservation-actions">
                                <?php if ($isPendingCancel): ?>
                                    <a href="<?= base_url('admin/reservations/' . $reservation['id'] . '#pembatalan-reservasi') ?>" class="room-action room-action-review">Tinjau Batal</a>
                                <?php endif; ?>
                                <a href="<?= base_url('admin/reservations/' . $reservation['id']) ?>" class="room-action room-action-edit">Lihat Detail</a>
                                <?php if ($reservation['status_bayar'] === 'dp_dibayar' && $reservation['status'] !== 'dibatalkan'): ?>
                                    <button type="button" class="room-action room-action-settle" data-modal="settle-modal" data-action="<?= base_url('admin/reservations/' . $reservation['id'] . '/lunasi') ?>" data-id="<?= esc($reservation['id']) ?>" data-code="<?= esc($reservation['kode']) ?>" data-customer="<?= esc($reservation['nama_pelanggan']) ?>" data-room="<?= esc($reservation['nama_ruangan']) ?>" data-total="Rp <?= esc(number_format((float) $reservation['total_harga'], 0, ',', '.')) ?>" data-dp="Rp <?= esc(number_format((float) $reservation['dp_nominal'], 0, ',', '.')) ?>" data-remaining="Rp <?= esc(number_format($remaining, 0, ',', '.')) ?>">Pelunasan</button>
                                <?php endif; ?>
                                <button type="button" class="room-action room-action-delete" data-modal="delete-reservation-modal" data-action="<?= base_url('admin/reservations/' . $reservation['id'] . '/delete') ?>" data-id="<?= esc($reservation['id']) ?>" data-code="<?= esc($reservation['kode']) ?>" data-customer="<?= esc($reservation['nama_pelanggan']) ?>" data-room="<?= esc($reservation['nama_ruangan']) ?>">Hapus</button>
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
        <p>Pastikan sisa pembayaran sudah diterima sebelum menandai transaksi ini lunas.</p>
        <div class="modal-summary"><strong id="settle-code"></strong><strong id="settle-customer"></strong><span>Total reservasi <b id="settle-total"></b></span><span>DP sudah dibayar (30%) <b id="settle-dp"></b></span><hr><strong>Sisa pelunasan <b id="settle-remaining"></b></strong></div>
        <p class="modal-help">Setelah dikonfirmasi, status bayar menjadi Lunas. Status reservasi tetap Dibooking.</p>
        <div class="admin-modal-actions"><button type="button" class="btn-secondary modal-close">Kembali</button><form id="settle-form" method="post"><?= csrf_field() ?><button type="submit" class="btn-primary">Konfirmasi Pelunasan</button></form></div>
    </div>
</div>

<div class="admin-modal" id="delete-reservation-modal" aria-hidden="true">
    <div class="admin-modal-card" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title">
        <span class="modal-label modal-label-red">TINDAKAN ADMIN</span>
        <h2 id="delete-modal-title">Hapus reservasi?</h2>
        <p>Reservasi ini akan dihapus dari daftar admin. Tindakan ini tidak dapat dibatalkan.</p>
        <div class="modal-summary"><strong id="delete-code"></strong><span id="delete-customer"></span><span id="delete-room"></span></div>
        <div class="modal-warning">Penghapusan tidak memproses pembatalan reservasi atau pengembalian dana.</div>
        <div class="admin-modal-actions"><button type="button" class="btn-secondary modal-close">Batal</button><form id="delete-reservation-form" method="post"><?= csrf_field() ?><button type="submit" class="btn-danger">Hapus Reservasi</button></form></div>
    </div>
</div>
<?= $this->endSection() ?>
