<?php $currentPath = trim(uri_string(), '/'); ?>

<aside class="app-sidebar">
    <div class="admin-sidebar-brand">
        <img src="<?= base_url('assets/images/logo-kolektif.png') ?>" alt="Logo Kolektif" class="admin-sidebar-logo">
        <div>
            <strong>Admin Kolektif</strong>
            <small>Role: admin</small>
        </div>
    </div>

    <nav class="sidebar-nav" aria-label="Menu Admin">
        <a href="<?= base_url('admin/dashboard') ?>" class="sidebar-link <?= $currentPath === 'admin/dashboard' ? 'active' : '' ?>">
            Dashboard
        </a>
        <a href="<?= base_url('admin/rooms') ?>" class="sidebar-link <?= $currentPath === 'admin/rooms' || str_starts_with($currentPath, 'admin/rooms/') ? 'active' : '' ?>">Data Ruangan</a>
        <a href="<?= base_url('admin/reservations') ?>" class="sidebar-link <?= $currentPath === 'admin/reservations' || str_starts_with($currentPath, 'admin/reservations/') ? 'active' : '' ?>">Data Reservasi</a>

        <a href="<?= base_url('admin/users') ?>" class="sidebar-link <?= $currentPath === 'admin/users' ? 'active' : '' ?>">
            Data User
        </a>
    </nav>

    <div class="admin-sidebar-footer">
        <strong><?= esc((string) (session()->get('nama') ?: 'Admin')) ?> (Admin)</strong>
        <form action="<?= base_url('logout') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="sidebar-logout">Logout</button>
        </form>
    </div>
</aside>
