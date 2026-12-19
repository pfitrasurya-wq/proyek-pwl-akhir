<?php $currentPath = trim(uri_string(), '/'); ?>

<!-- Menu samping khusus area Admin -->
<aside class="app-sidebar">
    <nav class="sidebar-nav" aria-label="Menu Admin">
        <a href="<?= base_url('admin/dashboard') ?>" class="sidebar-link <?= $currentPath === 'admin/dashboard' ? 'active' : '' ?>">
            Dashboard
        </a>
        <a class="sidebar-link" title="Modul belum diintegrasikan"> Data Ruangan</a>


        <!-- Placeholder menu untuk modul tim lain (aktifkan saat route sudah tersedia) -->
        <!--
        <a href="<?= base_url('admin/rooms') ?>" class="sidebar-link">Data Ruangan</a>
        <a href="<?= base_url('admin/reservations') ?>" class="sidebar-link">Data Reservasi</a>
        -->
        
        <a class="sidebar-link" title="Modul belum diintegrasikan"> Data Reservasi</a>

        <a href="<?= base_url('admin/users') ?>" class="sidebar-link <?= $currentPath === 'admin/users' ? 'active' : '' ?>">
            Data user
        </a>
    </nav>
</aside>
