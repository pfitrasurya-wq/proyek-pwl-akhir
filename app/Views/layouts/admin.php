<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Admin - Kolektif Space') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <script src="<?= base_url('assets/js/admin-room-form.js') ?>" defer></script>
    <script src="<?= base_url('assets/js/admin-room-list.js') ?>" defer></script>
    <script src="<?= base_url('assets/js/admin-user-list.js') ?>" defer></script>
    <script src="<?= base_url('assets/js/admin-reservations.js') ?>" defer></script>
</head>
<body class="admin-body">
    <div class="app-layout admin-layout">
        <?= $this->include('partials/sidebar') ?>

        <main class="app-main admin-main">
            <?= $this->include('partials/flash-message') ?>
            <?= $this->renderSection('content') ?>
        </main>
    </div>
</body>
</html>
