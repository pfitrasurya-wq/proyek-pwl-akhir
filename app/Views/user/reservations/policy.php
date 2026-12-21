<?= $this->extend('layouts/user') ?>

<?= $this->section('content') ?>
<main class="policy-page">
    <header class="policy-header">
        <div class="policy-breadcrumb">RESERVASI / KEBIJAKAN</div>
        <a class="policy-back-link" href="<?= esc($backUrl) ?>">&larr; Kembali ke Reservasi</a>
        <h1>Kebijakan &amp; Ketentuan</h1>
        <h2>Pembatalan, perubahan jadwal, dan pengembalian dana</h2>
        <p>
            Ketentuan ini berlaku untuk reservasi yang sudah dibayar, baik DP maupun lunas.
            Reservasi langsung Terbooking tanpa konfirmasi admin. Pelanggan mengajukan
            pembatalan atau perubahan jadwal melalui sistem, dan admin yang memprosesnya.
        </p>
    </header>

    <div class="policy-grid">
        <section class="policy-card">
            <h2><span>01</span> Reservasi dengan DP</h2>
            <div class="policy-table-wrap">
                <table class="policy-table">
                    <thead>
                        <tr><th>Kondisi</th><th>Kebijakan DP</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>Salah memilih tanggal/jam</td><td>Dapat pindah jadwal; DP tetap berlaku.</td></tr>
                        <tr><td>Ingin mengganti jadwal</td><td>DP dialihkan ke jadwal baru.</td></tr>
                        <tr><td>Batal karena alasan pribadi</td><td>DP hangus.</td></tr>
                        <tr><td>Tidak hadir (no-show)</td><td>DP hangus.</td></tr>
                        <tr><td>Dibatalkan oleh Kolektif</td><td>DP dikembalikan 100%.</td></tr>
                        <tr><td>Jadwal diubah oleh Kolektif</td><td>DP tetap berlaku untuk jadwal baru atau dikembalikan.</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="policy-note">
                <strong>Mengapa DP bisa hangus?</strong>
                <p>
                    Jika pembatalan berasal dari pelanggan karena alasan pribadi, DP hangus.
                    Ruangan sudah dialokasikan dan pengelola berpotensi kehilangan pelanggan
                    lain; DP menjadi komitmen pemesanan.
                </p>
            </div>
            <div class="policy-note">
                <strong>Contoh pindah jadwal</strong>
                <p>
                    Pelanggan salah memilih 20 Desember dan ingin pindah ke 22 Desember.
                    Bila ruangan tersedia, admin mengalihkan DP Rp150.000 ke jadwal baru.
                </p>
            </div>
        </section>

        <section class="policy-card">
            <h2><span>02</span> Reservasi yang Sudah Dibayar Lunas</h2>
            <div class="policy-table-wrap">
                <table class="policy-table policy-refund-table">
                    <thead>
                        <tr><th>Waktu pembatalan</th><th>Dana dikembalikan</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>Lebih dari 7 hari sebelum acara</td><td>100%</td></tr>
                        <tr><td>3 sampai 7 hari sebelum acara</td><td>75%</td></tr>
                        <tr><td>24 jam hingga kurang dari 3 hari</td><td>50%</td></tr>
                        <tr><td>Kurang dari 24 jam sebelum acara</td><td>0%</td></tr>
                        <tr><td>Tidak hadir (no-show)</td><td>0%</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="policy-note">
                <strong>Dasar perhitungan refund</strong>
                <p>
                    Persentase dihitung dari total pembayaran yang sudah diterima. Waktu
                    dihitung sejak pengajuan pembatalan sampai jam mulai reservasi.
                </p>
            </div>
        </section>

        <section class="policy-card">
            <h2><span>03</span> Perubahan Jadwal (Reschedule)</h2>
            <ul class="policy-list">
                <li>Maksimal satu kali per reservasi dan diajukan minimal 24 jam sebelum jadwal reservasi.</li>
                <li>Jadwal baru bergantung pada ketersediaan. Jika tidak tersedia, jadwal awal tetap berlaku.</li>
                <li>Tanpa biaya pembatalan: DP atau pembayaran lunas dialihkan ke jadwal baru.</li>
                <li>Jika jadwal baru lebih mahal (misalnya durasi ditambah), pelanggan membayar selisihnya.</li>
                <li>Jika jadwal baru lebih murah (misalnya durasi dikurangi): pada <strong>opsi DP</strong>, kelebihan DP awal otomatis dialokasikan sebagai tambahan pelunasan sehingga sisa pelunasan berkurang (ditampilkan pada popup Konfirmasi Pelunasan admin, tanpa pengembalian DP); pada <strong>opsi Lunas</strong>, selisih lebih bayar tidak di-refund otomatis dan mengikuti kebijakan atau kesepakatan dengan pengelola.</li>
            </ul>
        </section>

        <section class="policy-card">
            <h2><span>04</span> Pembatalan atau Perubahan oleh Kolektif</h2>
            <ul class="policy-list">
                <li>Reservasi DP: DP dikembalikan 100% atau tetap berlaku untuk jadwal baru sesuai persetujuan pelanggan.</li>
                <li>Reservasi lunas: pengembalian dana 100% atau pemindahan jadwal sesuai persetujuan pelanggan.</li>
            </ul>
            <div class="policy-note">
                <strong>Berlaku kapan pun</strong>
                <p>
                    Ketentuan ini berlaku jika acara batal karena kesalahan atau kendala dari
                    pihak Kolektif, berapa pun waktu pembatalannya.
                </p>
            </div>
        </section>

        <section class="policy-card policy-card-wide">
            <h2><span>05</span> Pemrosesan oleh Admin</h2>
            <ul class="policy-list">
                <li>Pelanggan mengajukan pembatalan; hanya admin yang dapat memprosesnya.</li>
                <li>Admin mengubah status menjadi Dibatalkan, mencatat penyebab dan nominal DP hangus atau refund, lalu membuka kembali jadwal.</li>
                <li>Admin mengirim pengembalian dana secara manual dan mencatatnya di sistem.</li>
            </ul>
        </section>
    </div>
</main>
<?= $this->endSection() ?>
