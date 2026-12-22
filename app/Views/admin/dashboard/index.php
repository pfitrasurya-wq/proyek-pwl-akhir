<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
    <div class="admin-dashboard-header">
        <div>
            <h1 class="admin-page-title">Dashboard Admin</h1>
            <p class="admin-page-subtitle">Ringkasan operasional Kolektif Collaboraction Space &middot; Tanggal Hari Ini: <strong><?= esc($dateText) ?></strong></p>
        </div>
        <a href="<?= base_url('admin/reservations') ?>" class="dashboard-action">Kelola Semua Reservasi <span aria-hidden="true">→</span></a>
    </div>

    <?php if (($pendingCancelCount ?? 0) > 0): ?>
        <div class="admin-pending-banner" role="alert">
            <span>
                Ada <strong><?= esc($pendingCancelCount) ?></strong> pengajuan pembatalan reservasi yang menunggu tinjauan admin.
            </span>
            <a href="<?= base_url('admin/reservations?pengajuan=batal') ?>" class="admin-pending-banner-link">Tinjau Pengajuan <span aria-hidden="true">→</span></a>
        </div>
    <?php endif; ?>

    <?php if (($pendingRescheduleCount ?? 0) > 0): ?>
        <div class="admin-pending-banner" role="alert">
            <span>
                Ada <strong><?= esc($pendingRescheduleCount) ?></strong> pengajuan perubahan jadwal (reschedule) yang menunggu tinjauan admin.
            </span>
            <a href="<?= base_url('admin/reservations?pengajuan=reschedule') ?>" class="admin-pending-banner-link">Tinjau Reschedule <span aria-hidden="true">→</span></a>
        </div>
    <?php endif; ?>

    <section class="dashboard-stats" aria-label="Ringkasan statistik">
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-label">Jumlah Ruangan</span>
            <strong class="dashboard-stat-value"><?= esc($totalRooms) ?></strong>
            <span class="dashboard-stat-note"><?= esc($activeRooms) ?> aktif &middot; <?= esc($inactiveRooms) ?> nonaktif</span>
        </article>
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-label">Jumlah User</span>
            <strong class="dashboard-stat-value"><?= esc($totalUsers) ?></strong>
            <span class="dashboard-stat-note">Akun pelanggan terdaftar</span>
        </article>
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-label">Reservasi Hari Ini</span>
            <strong class="dashboard-stat-value"><?= esc($reservationsToday) ?></strong>
            <span class="dashboard-stat-note">Tanggal <?= esc($date) ?></span>
        </article>
        <article class="dashboard-stat-card dashboard-stat-card-warning">
            <span class="dashboard-stat-label">Reservasi Belum Lunas</span>
            <strong class="dashboard-stat-value"><?= esc($unpaidCount) ?></strong>
            <span class="dashboard-stat-note">Sudah DP, sisa belum lunas</span>
        </article>
    </section>

    <div class="dashboard-columns">
        <section class="dashboard-panel" id="reservasi-belum-lunas">
            <div class="dashboard-panel-header">
                <h2>Reservasi Belum Lunas</h2>
                <a href="<?= base_url('admin/reservations?status_bayar=dp_dibayar') ?>" class="dashboard-panel-link">Lihat Semua</a>
            </div>
            <div class="dashboard-table-wrap">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Pelanggan &amp; Ruang</th>
                            <th>Sisa pelunasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($unpaidReservations)): ?>
                            <tr><td colspan="3" class="dashboard-empty">Tidak ada reservasi yang menunggu pelunasan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($unpaidReservations as $reservation): ?>
                                <?php
                                    $isWaitingCash = $reservation['status_bayar'] === 'menunggu_pembayaran';
                                    $remaining = $isWaitingCash
                                        ? (float) $reservation['total_harga']
                                        : max(0, (float) $reservation['total_harga'] - (float) $reservation['dp_nominal']);
                                ?>
                                <tr>
                                    <td><?= esc($reservation['kode']) ?></td>
                                    <td>
                                        <strong><?= esc($reservation['nama_pelanggan']) ?></strong>
                                        <small><?= esc($reservation['nama_ruangan']) ?></small>
                                    </td>
                                    <td>
                                        <strong>Rp <?= esc(number_format($remaining, 0, ',', '.')) ?></strong>
                                        <small class="dashboard-payment-note"><?= $isWaitingCash ? 'Menunggu Bayar di Kasir' : 'DP Dibayar' ?></small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="dashboard-note-box">
                <strong>Menunggu bayar di kasir atau sisa DP</strong>
                <span>Admin mengonfirmasi penerimaan DP/Lunas di tempat serta pelunasan sisa DP.</span>
            </div>
        </section>

        <section class="dashboard-panel" id="reservasi-hari-ini">
            <div class="dashboard-panel-header">
                <h2>Jadwal Reservasi Hari Ini (<?= esc($date) ?>)</h2>
            </div>
            <div class="dashboard-table-wrap">
                <table class="dashboard-table schedule-table">
                    <thead>
                        <tr>
                            <th>Jam</th>
                            <th>Ruangan</th>
                            <th>Pelanggan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($scheduleToday)): ?>
                            <tr><td colspan="4" class="dashboard-empty">Belum ada reservasi hari ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($scheduleToday as $reservation): ?>
                                <?php
                                    $statusLabels = [
                                        'menunggu'   => 'Menunggu Bayar',
                                        'terbooking' => 'Dibooking',
                                        'selesai'    => 'Selesai',
                                        'dibatalkan' => 'Dibatalkan',
                                    ];
                                    $statusClass = 'status-' . $reservation['status'];
                                ?>
                                <tr>
                                    <td><?= esc(substr($reservation['jam_mulai'], 0, 5)) ?>–<?= esc(substr($reservation['jam_selesai'], 0, 5)) ?></td>
                                    <td><?= esc($reservation['nama_ruangan']) ?></td>
                                    <td><?= esc($reservation['nama_pelanggan']) ?></td>
                                    <td><span class="dashboard-status <?= esc($statusClass) ?>"><?= esc($statusLabels[$reservation['status']] ?? $reservation['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
<?= $this->endSection() ?>
