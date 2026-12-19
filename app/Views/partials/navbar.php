<!-- Bilah navigasi atas bersama untuk area Pelanggan dan Admin -->
<header class="app-navbar">
    <a href="<?= base_url(session()->get('role') === 'admin' ? 'admin/dashboard' : 'dashboard') ?>" class="navbar-brand">
        <img src="<?= base_url('assets/images/logo-kolektif.png') ?>" alt="Logo Kolektif Space" class="navbar-logo">
        <span>Kolektif Space</span>
    </a>

    <div class="navbar-right">
        <span class="navbar-user">
            <?= esc((string) session()->get('nama')) ?>
            (<?= esc((string) session()->get('role')) ?>)
        </span>

        <form action="<?= base_url('logout') ?>" method="post" class="navbar-logout-form">
            <?= csrf_field() ?>
            <button type="submit" class="btn-logout-nav">Logout</button>
        </form>
    </div>
</header>
