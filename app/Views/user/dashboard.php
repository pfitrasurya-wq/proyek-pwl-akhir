<?= $this->extend('layouts/user') ?>

<?= $this->section('content') ?>
    <div class="dashboard-card user-dashboard-card">
        <span class="dashboard-badge">Pelanggan</span>
        <h1 class="login-title">Selamat Datang, <?= esc((string) session()->get('nama')) ?></h1>
        <p class="login-subtitle">Kolektif Collaboration Space &mdash; Area Pelanggan</p>

        <!-- Informasi akun yang sedang aktif dari session -->
        <div class="dashboard-info">
            <p><strong>Nama:</strong> <?= esc((string) session()->get('nama')) ?></p>
            <p><strong>Email:</strong> <?= esc((string) session()->get('email')) ?></p>
            <p><strong>Role:</strong> <?= esc((string) session()->get('role')) ?></p>
        </div>

        <p class="user-placeholder-note">
            Menu daftar ruangan dan reservasi akan tampil di sini setelah modul tersebut diintegrasikan.
        </p>
    </div>
<?= $this->endSection() ?>
