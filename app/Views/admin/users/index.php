<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
    <div class="page-header">
        <h1 class="page-title">Data Pengguna</h1>
        <p class="page-subtitle">Daftar akun pelanggan dan admin yang terdaftar di Kolektif Space.</p>
    </div>

    <!-- Form pencarian dan filter role pengguna -->
    <form action="<?= base_url('admin/users') ?>" method="get" class="filter-bar">
        <input
            type="text"
            name="q"
            class="form-input filter-input"
            placeholder="Cari nama atau email..."
            value="<?= esc($keyword ?? '') ?>"
        >

        <select name="role" class="form-input filter-select">
            <option value="">Semua Role</option>
            <option value="pelanggan" <?= ($roleFilter ?? '') === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
            <option value="admin" <?= ($roleFilter ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
        </select>

        <button type="submit" class="btn-primary">Cari</button>
        <a href="<?= base_url('admin/users') ?>" class="btn-secondary">Reset</a>
    </form>

    <!-- Tabel daftar pengguna -->
    <div class="table-wrapper">
        <table class="data-table">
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
                                <span class="badge <?= $user['role'] === 'admin' ? 'badge-admin' : 'badge-pelanggan' ?>">
                                    <?= esc($user['role']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $user['status'] === 'aktif' ? 'badge-aktif' : 'badge-nonaktif' ?>">
                                    <?= esc($user['status']) ?>
                                </span>
                            </td>
                            <td><?= esc($user['created_at'] ?? '-') ?></td>
                            <td>
                                <?php if ($user['role'] !== 'admin' && (int) $user['id'] !== (int) session()->get('user_id')): ?>
                                    <form
                                        action="<?= base_url('admin/users/delete/' . $user['id']) ?>"
                                        method="post"
                                        onsubmit="return confirm('Yakin ingin menghapus pengguna ini?');"
                                    >
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn-danger">Hapus</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">Dilindungi</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?= $this->endSection() ?>
