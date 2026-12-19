<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Pelanggan - Kolektif Space</title>
    <!-- Menghubungkan file CSS eksternal yang sama dengan halaman Login -->
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body>
    <!-- Wadah utama untuk menempatkan kotak registrasi tepat di tengah halaman -->
    <main class="register-container">

        <!-- Kotak/kartu formulir registrasi -->
        <section class="register-card">

            <!-- Bagian header: judul dan subjudul -->
            <header class="register-header">
                <h1 class="register-title">Registrasi Pelanggan</h1>
                <p class="register-subtitle">Buat akun untuk cek jadwal dan pesan ruangan secara mandiri.</p>
            </header>

            <?php $errors = session()->getFlashdata('errors') ?? []; ?>

            <!-- Pesan sukses atau error dari proses registrasi -->
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-error"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <!-- Formulir registrasi menuju AuthController::processRegister -->
            <form action="<?= base_url('register') ?>" method="post" class="register-form">
                <?= csrf_field() ?>

                <!-- Input Nama Lengkap -->
                <div class="form-group">
                    <label for="nama" class="form-label">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" class="form-input" placeholder="Rina" value="<?= old('nama', '') ?>">
                    <small class="form-hint">Wajib, 3 sampai 100 karakter.</small>
                    <?php if (isset($errors['nama'])): ?>
                        <small class="form-error"><?= esc($errors['nama']) ?></small>
                    <?php endif; ?>
                </div>

                <!-- Input Email -->
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-input" placeholder="rina@email.com" value="<?= old('email', '') ?>">
                    <small class="form-hint">Wajib, format email valid.</small>
                    <?php if (isset($errors['email'])): ?>
                        <small class="form-error"><?= esc($errors['email']) ?></small>
                    <?php endif; ?>
                </div>

                <!-- Input No. HP -->
                <div class="form-group">
                    <label for="no_hp" class="form-label">No. HP (WhatsApp / Telepon)</label>
                    <input type="tel" id="no_hp" name="no_hp" class="form-input" placeholder="081234567890" value="<?= old('no_hp', '') ?>">
                    <small class="form-hint">Hanya angka, 10 sampai 15 digit.</small>
                    <?php if (isset($errors['no_hp'])): ?>
                        <small class="form-error"><?= esc($errors['no_hp']) ?></small>
                    <?php endif; ?>
                </div>

                <!-- Baris berdampingan untuk Password dan Konfirmasi Password di desktop -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-input" placeholder="••••••••">
                        <small class="form-hint">Minimal 8 karakter.</small>
                        <?php if (isset($errors['password'])): ?>
                            <small class="form-error"><?= esc($errors['password']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="konfirmasi_password" class="form-label">Konfirmasi Password</label>
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" class="form-input" placeholder="••••••••">
                        <?php if (isset($errors['konfirmasi_password'])): ?>
                            <small class="form-error"><?= esc($errors['konfirmasi_password']) ?></small>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Kotak informasi pembatasan akun pelanggan -->
                <div class="register-info">
                    Pendaftaran ini hanya untuk akun pelanggan. Akun admin tidak dapat dibuat di halaman ini.
                </div>

                <!-- Tombol Daftar Akun -->
                <button type="submit" class="register-button">Daftar Akun</button>
            </form>

            <!-- Teks navigasi ke halaman Login -->
            <p class="register-footer">Sudah punya akun? <a href="<?= base_url('login') ?>" class="login-link">Login di sini</a></p>
        </section>
    </main>
</body>
</html>
