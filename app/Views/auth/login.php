<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk ke Kolektif Space</title>
    <!-- Menghubungkan file CSS eksternal dari folder public/assets/css -->
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>

<body>
    <!-- Wadah utama untuk menempatkan kotak login di tengah layar -->
    <main class="login-container">
        <!-- Kotak/kartu login -->
        <section class="login-card">
            
            <!-- Logo Kolektif Space -->
            <div class="login-logo">
                <img src="<?= base_url('assets/images/logo-kolektif.png') ?>" alt="Logo Kolektif Space" class="login-logo-img">
            </div>

            <!-- Judul dan informasi lokasi -->
            <h1 class="login-title">Masuk ke Kolektif Space</h1>
            <p class="login-subtitle">Jl. Watu Gede No. 58, Ngaglik, Sleman - 09.00–23.00 WIB</p>

            <!-- Garis pemisah sebelum form -->
            <hr class="login-divider">

            <?php $errors = session()->getFlashdata('errors') ?? []; ?>

            <!-- Pesan sukses atau error dari proses autentikasi -->
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-error"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <!-- Form login menuju AuthController::processLogin -->
            <form action="<?= base_url('login') ?>" method="post">
                <?= csrf_field() ?>

                <!-- Input Email -->
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-input" placeholder="nama@email.com" value="<?= old('email', '') ?>">
                    <?php if (isset($errors['email'])): ?>
                        <small class="form-error"><?= esc($errors['email']) ?></small>
                    <?php endif; ?>
                </div>

                <!-- Input Password -->
                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-input" placeholder="Masukkan password">
                    <?php if (isset($errors['password'])): ?>
                        <small class="form-error"><?= esc($errors['password']) ?></small>
                    <?php endif; ?>
                </div>

                <!-- Tombol Masuk -->
                <button type="submit" class="login-button">Masuk</button>
            </form>

            <!-- Teks dan tautan pendaftaran di bagian bawah -->
            <p class="login-footer">Belum punya akun pelanggan? <a href="<?= base_url('register') ?>" class="login-link">Daftar di sini</a>.</p>
        </section>
    </main>

</body>
</html>
