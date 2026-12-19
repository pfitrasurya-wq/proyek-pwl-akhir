<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Admin - Kolektif Space') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body>
    <?= $this->include('partials/navbar') ?>

    <div class="app-layout">
        <?= $this->include('partials/sidebar') ?>

        <main class="app-main">
            <?= $this->include('partials/flash-message') ?>
            <?= $this->renderSection('content') ?>
        </main>
    </div>

    <?= $this->include('partials/footer') ?>
</body>
</html>
