<!-- Bilah navigasi atas bersama untuk area Pelanggan dan Admin -->
<header class="app-navbar">
    <a href="<?= base_url(session()->get('role') === 'admin' ? 'admin/dashboard' : 'dashboard') ?>" class="navbar-brand">
        <img src="<?= base_url('assets/images/logo-kolektif.png') ?>" alt="Logo Kolektif Space" class="navbar-logo">
        <span class="navbar-brand-copy">
            <strong>Kolektif Collaboraction</strong>
            <small>Jl. Watu Gede No. 58, 09.00–23.00 WIB</small>
        </span>
    </a>

    <div class="navbar-right">
        <?php if (session()->get('role') !== 'admin'): ?>
            <nav class="navbar-links" aria-label="Navigasi utama">
                <a class="navbar-link <?= uri_string() === 'rooms' || str_starts_with(uri_string(), 'rooms/') ? 'active' : '' ?>" href="<?= base_url('rooms') ?>">Daftar Ruangan</a>
                <a class="navbar-link <?= uri_string() === 'availability' || uri_string() === 'availability/check' ? 'active' : '' ?>" href="<?= base_url('availability') ?>">Cek Ketersediaan</a>
                <a class="navbar-link <?= uri_string() === 'reservations/create' || uri_string() === 'reservations/policy' ? 'active' : '' ?>" href="<?= base_url('reservations/create') ?>">Buat Reservasi</a>
                <a class="navbar-link <?= uri_string() === 'reservations' ? 'active' : '' ?>" href="<?= base_url('reservations') ?>">Riwayat Reservasi</a>
            </nav>
        <?php endif; ?>
        <span class="navbar-user">
            <?= esc((string) session()->get('role') === 'pelanggan' ? 'User: ' . session()->get('nama') : session()->get('nama')) ?>
        </span>

        <form action="<?= base_url('logout') ?>" method="post" class="navbar-logout-form">
            <?= csrf_field() ?>
            <button type="submit" class="btn-logout-nav">Logout</button>
        </form>
    </div>
</header>
