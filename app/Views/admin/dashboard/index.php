<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
    <div class="page-header">
        <h1 class="page-title">Dashboard Admin</h1>
        <p class="page-subtitle">Kolektif Collaboration Space &mdash; Panel Pengelola</p>
    </div>

        <a href="<?= base_url('admin/users') ?>" class="btn-primary">Kelola Data Pengguna</a>
    </div>
<?= $this->endSection() ?>
