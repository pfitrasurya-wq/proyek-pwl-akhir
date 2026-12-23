<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="admin-users-page">
    <div class="admin-page-header">
        <div>
            <h1 class="admin-page-title">Data Pengguna</h1>
            <p class="admin-page-subtitle">Daftar akun pelanggan dan admin yang terdaftar di Kolektif Space.</p>
        </div>
    </div>

    <!-- Form pencarian dan filter role pengguna -->
    <form action="<?= base_url('admin/users') ?>" method="get" class="admin-filter-bar user-filter-bar">
        <label>
            <span>Cari Nama atau Email</span>
            <input
                type="text"
                name="q"
                class="form-input admin-filter-input"
                placeholder="Cari nama atau email..."
                value="<?= esc($keyword ?? '') ?>"
            >
        </label>

        <label>
            <span>Role Pengguna</span>
            <select name="role" class="form-input admin-filter-select">
                <option value="">Semua Role</option>
                <option value="pelanggan" <?= ($roleFilter ?? '') === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
                <option value="admin" <?= ($roleFilter ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
        </label>

        <button type="submit" class="btn-primary">Cari</button>
        <a href="<?= base_url('admin/users') ?>" class="btn-secondary">Reset</a>
    </form>

    <!-- Tabel daftar pengguna -->
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Lengkap</th>
                    <th>Email</th>
                    <th>No. HP</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Tanggal Daftar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="8" class="table-empty">Belum ada data pengguna.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $index => $user): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= esc($user['nama']) ?></td>
                            <td><?= esc($user['email']) ?></td>
                            <td><?= esc($user['no_hp']) ?></td>
                            <td>
                                <span class="admin-badge <?= $user['role'] === 'admin' ? 'admin-badge-admin' : 'admin-badge-customer' ?>">
                                    <?= esc($user['role']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="admin-badge <?= $user['status'] === 'aktif' ? 'admin-badge-active' : 'admin-badge-inactive' ?>">
                                    <?= esc($user['status']) ?>
                                </span>
                            </td>
                            <td><?= esc($user['created_at'] ?? '-') ?></td>
                            <td>
                                <?php if ($user['role'] !== 'admin' && (int) $user['id'] !== (int) session()->get('user_id')): ?>
                                    <form
                                        action="<?= base_url('admin/users/delete/' . $user['id']) ?>"
                                        method="post"
                                    >
                                        <?= csrf_field() ?>
                                        <button type="button" class="admin-action admin-action-delete user-delete-trigger" data-modal="user-delete-modal" data-action="<?= base_url('admin/users/delete/' . $user['id']) ?>" data-user-name="<?= esc($user['nama']) ?>" data-user-email="<?= esc($user['email']) ?>">Hapus</button>
                                    </form>
                                <?php else: ?>
                                    <span class="admin-text-muted">Dilindungi</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    </div>

<div class="admin-modal" id="user-delete-modal" aria-hidden="true">
    <div class="admin-modal-card" role="dialog" aria-modal="true" aria-labelledby="user-delete-modal-title">
        <span class="modal-label modal-label-red">TINDAKAN ADMIN</span>
        <h2 id="user-delete-modal-title">Hapus pengguna?</h2>
        <p>Pengguna ini akan dihapus dari daftar akun. Tindakan ini tidak dapat dibatalkan.</p>
        <div class="modal-summary">
            <strong id="user-delete-name">-</strong>
            <span id="user-delete-email">-</span>
        </div>
        <div class="modal-warning">Pastikan pengguna yang dipilih sudah benar sebelum melanjutkan penghapusan.</div>
        <div class="admin-modal-actions">
            <button type="button" class="btn-secondary modal-close">Batal</button>
            <form id="user-delete-form" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn-danger">Hapus Pengguna</button>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
