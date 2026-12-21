# PRD: Website Reservasi Ruangan Kolektif Collaboraction Space

*Product Requirements Document*

## 1. Informasi Dokumen

| Item | Keterangan |
| --- | --- |
| Nama Proyek/Aplikasi | Website Reservasi Ruangan Kolektif Collaboraction Space |
| Pengembang / Anggota Kelompok | (isi nama dan NIM anggota kelompok) |
| Mata Kuliah | (isi nama mata kuliah) |
| Dosen Pengampu | (isi nama dosen) |
| Versi Dokumen | 1.0 |
| Tanggal Pembuatan | 12 Desember 2026 |
| Status Dokumen | Draft |

## 2. Product Overview (Gambaran Produk)

### 2.1 Latar Belakang

**Kondisi saat ini.** Kolektif Coworking Space & Collaboraction (Jl. Watugede No. 58, Ngaglik, Sleman, Yogyakarta) memadukan konsep coworking space, coffee shop, dan penyewaan ruang. Pengunjung dapat datang langsung setiap hari pukul 09.00 sampai 23.00 WIB. Untuk menyewa Meeting Room, Event Space, Podcast Room, Office Space, atau Private Room, pelanggan menghubungi admin lewat WhatsApp atau kanal resmi, berkonsultasi tentang jenis ruang, kapasitas, dan durasi, lalu mengonfirmasi jadwal dan pembayaran sebelum hari H.

**Permasalahan yang ditemukan.** Alur tersebut masih bergantung pada komunikasi manual dengan admin. Pelanggan harus bertanya terlebih dahulu untuk mengetahui apakah ruangan tersedia pada tanggal dan jam yang diinginkan. Pencatatan jadwal manual berisiko membuat dua pelanggan memesan ruangan yang sama pada waktu beririsan. Data pelanggan, ruangan, jadwal, dan pembayaran juga tersimpan terpisah sehingga admin sulit memantau seluruh transaksi.

**Alasan pengembangan.** Penyewaan ruang adalah salah satu sumber pendapatan utama Kolektif, sehingga proses pemesanannya perlu cepat, akurat, dan rapi. Website reservasi memungkinkan pelanggan melihat ketersediaan dan memesan secara mandiri, mencegah jadwal bentrok secara otomatis, serta mengumpulkan data reservasi dan DP dalam satu database sehingga admin lebih mudah memantau.

### 2.2 Deskripsi Produk

Aplikasi web berbasis framework CodeIgniter 4 (PHP) dan MySQL (Laragon) yang memungkinkan pelanggan mendaftar, login, melihat daftar ruangan, memeriksa ketersediaan berdasarkan tanggal dan jam, lalu membuat reservasi dan memilih membayar DP (uang muka) atau langsung lunas. Untuk **metode online (Collabo Pay)**, reservasi langsung berstatus Terbooking dan jadwal ruangan terkunci selama batas waktu pembayaran 15 menit. Untuk **metode bayar di tempat** (baik DP 30% maupun Lunas 100%), reservasi dimulai dengan status **Menunggu Bayar** dan jadwal **belum terkunci** sampai pembayaran benar-benar diterima di kasir (siapa cepat bayar dia dapat); begitu dikonfirmasi admin, status berubah menjadi Terbooking dan pengajuan Menunggu lain yang bentrok otomatis dibatalkan. Admin berfokus pada halaman admin untuk mengelola data ruangan, mengonfirmasi pembayaran di tempat (**Terima DP / Terima Lunas**), menandai pelunasan, memproses pengajuan pembatalan dan perubahan jadwal lewat popup modal, serta memantau seluruh reservasi dari satu halaman. Sistem menolak reservasi yang waktunya beririsan dengan reservasi aktif (`Terbooking` atau `Selesai`) pada ruangan yang sama. Pembayaran online disediakan lewat halaman payment gateway simulasi (Collabo Pay) yang meniru tampilan gateway sungguhan, lengkap dengan metode pembayaran yang lazim dipakai di Indonesia dan QRIS buatan sendiri, tetapi tidak terhubung ke penyedia pembayaran mana pun dan tidak memproses uang sungguhan.

### 2.3 Visi Produk

Menjadi sistem reservasi yang praktis dan terpercaya bagi Kolektif Collaboraction Space, sehingga pelanggan dapat memesan ruangan kapan saja tanpa menunggu balasan admin, dan pengelolaan ruangan berjalan rapi serta terintegrasi.

### 2.4 Tujuan Pengembangan

1. Pelanggan dapat melihat ketersediaan ruangan secara mandiri tanpa menghubungi admin.

2. Menghilangkan risiko bentrok jadwal melalui validasi otomatis.

3. Mengintegrasikan data pelanggan, ruangan, jadwal, dan pembayaran dalam satu database.

4. Mempermudah admin memantau, mencari, dan memfilter transaksi reservasi.

### 2.5 Target Pengguna

- **Pelanggan (User):** mahasiswa, freelancer, komunitas, UMKM, startup, tim kerja, kreator konten, dan penyelenggara acara yang ingin menyewa ruangan.

- **Admin:** pengelola Kolektif Collaboraction Space.

## 3. Problem Statement (Identifikasi Masalah)

| No. | Permasalahan | Dampak |
| --- | --- | --- |
| 1 | Pelanggan sulit mengetahui ketersediaan ruangan dan harus menghubungi admin | Proses pemesanan lambat dan kurang praktis |
| 2 | Pencatatan jadwal manual berisiko membuat dua pelanggan memesan ruangan yang sama pada waktu beririsan | Jadwal bentrok, pelanggan kecewa, reputasi menurun |
| 3 | Data pelanggan, ruangan, jadwal, dan pembayaran dicatat terpisah | Admin sulit memantau transaksi dan data berisiko tidak sesuai |

## 4. Target Pengguna dan User Persona

### 4.1 Segmentasi Pengguna

| Peran | Deskripsi | Hak Akses |
| --- | --- | --- |
| Admin | Pengelola ruangan | Halaman Admin: kelola ruangan, reservasi, pelunasan, pembatalan, pengguna |
| User (Pelanggan) | Penyewa ruangan | Halaman User: lihat ruangan, cek ketersediaan, buat reservasi (langsung terbooking), lihat reservasi sendiri, dan ajukan pembatalan atau reschedule |

### 4.2 User Persona

**Persona 1: Rina, 24 tahun, kreator podcast.** Butuh Podcast Room untuk rekaman beberapa jam. Kendalanya: harus chat admin berulang kali hanya untuk tahu jam kosong. Ingin bisa melihat jadwal dan memesan sendiri.

**Persona 2: Budi, 32 tahun, koordinator komunitas.** Sering mengadakan workshop di Event Space. Kendalanya: takut tanggal acaranya bentrok dengan penyewa lain. Ingin kepastian bahwa jadwalnya aman setelah memesan.

**Persona 3: Sari, 28 tahun, admin Kolektif.** Mencatat pesanan lewat chat dan buku catatan. Kendalanya: data tercecer dan sulit menghitung transaksi. Ingin satu dashboard untuk semua reservasi dan pembayaran.

### 4.3 Kebutuhan Pengguna

| Pengguna | Kebutuhan |
| --- | --- |
| User | Membuat akun dan login; melihat daftar ruangan beserta kapasitas dan harga; mengecek ketersediaan; membuat reservasi yang langsung terbooking tanpa menunggu konfirmasi admin; melihat riwayat dan status reservasi; mengajukan pembatalan dan perubahan jadwal (reschedule) yang diproses admin; memilih bayar DP atau langsung lunas, membayar online lewat halaman pembayaran simulasi (QRIS, transfer bank, atau e-wallet), dan mengetahui status pembayaran |
| Admin | Mengelola data ruangan; melihat seluruh reservasi; mencari dan memfilter reservasi; menandai pelunasan; memproses pengajuan pembatalan, reschedule, dan pengembalian dana; mengubah status reservasi menjadi Selesai; melihat ringkasan data |

## 5. Scope Produk (Ruang Lingkup)

### 5.1 In Scope

- Registrasi akun, login, dan logout dengan sesi.

- Halaman User dan Halaman Admin dengan hak akses berbeda.

- CRUD ruangan (admin), CRUD reservasi (user dan admin), dan pengelolaan data pengguna (admin lihat dan hapus).

- Cek ketersediaan dan deteksi bentrok jadwal otomatis.

- Pembayaran dengan dua opsi (DP 30% atau langsung lunas) dan dua metode (online lewat payment gateway simulasi atau di tempat). Baik metode **online (Collabo Pay)** (batas waktu 15 menit) maupun **di tempat** dimulai dengan status **`Menunggu Bayar`** dan **belum mengunci jadwal** (siapa cepat bayar dia dapat); status baru berubah menjadi **`Terbooking`** setelah transaksi online diselesaikan atau setelah admin mengonfirmasi **Terima DP (30%)** / **Terima Lunas (100%)** di kasir (dan admin menandai **Pelunasan** saat sisa DP diterima). Riwayat transaksi & kwitansi dapat dibuka dari popup **Detail** pada halaman Riwayat Reservasi.

- Payment gateway simulasi Collabo Pay (lihat 6.6): halaman pembayaran bergaya gateway sungguhan dengan pilihan metode yang lazim di dunia nyata (QRIS, transfer bank, dan e-wallet). Setelah satu metode dipilih, QRIS buatan sendiri atau nomor rekening contoh langsung muncul, dan tombol Selesai dipakai seolah-olah sudah membayar. Seluruhnya berjalan di dalam aplikasi sebagai simulasi, tanpa integrasi ke penyedia pembayaran sungguhan.

- Kebijakan pembatalan, perubahan jadwal (reschedule maksimal satu kali), dan pengembalian dana: user mengajukan, admin yang memproses dan mencatat (lihat 6.5).

- Pencarian dan filter data.

- Validasi input dengan pesan error yang jelas.

- Perintah CLI (Spark CodeIgniter) sederhana untuk membantu pengelolaan data.

### 5.2 Out of Scope

- Integrasi payment gateway sungguhan (misalnya Midtrans), QRIS asli, dan pemrosesan uang sungguhan: tidak ada API key, webhook eksternal, maupun koneksi ke bank atau penyedia pembayaran. Pembayaran online hanya disimulasikan (lihat 6.6). Unggah bukti transfer juga tidak termasuk.

- Pengembalian dana otomatis lewat sistem; dana dikirim manual oleh admin, lalu nominalnya dicatat di sistem.

- Notifikasi email, WhatsApp, atau SMS.

- Kalender interaktif yang rumit dan fitur drag and drop.

- Pemesanan berulang (recurring) dan sistem diskon atau voucher.

- Aplikasi mobile native dan multi-cabang.

- Fitur ulasan, rating, dan chat, serta layanan di luar penyewaan ruangan (pemesanan menu kafe, virtual office, membership, dan layanan legalitas).

### 5.3 Batasan Sistem

- Dibangun dengan CodeIgniter 4 (PHP 8.1 ke atas) dan MySQL, dijalankan di Laragon (lokal).

- Antarmuka memakai View CodeIgniter (layout dan section) dan Bootstrap 5 dengan sedikit JavaScript.

- Jam operasional ditetapkan 09.00 sampai 23.00 WIB dan reservasi dihitung per jam.

- Satu reservasi hanya untuk satu ruangan dalam satu tanggal.

- DP ditetapkan 30% dari total harga; pembayaran online memakai payment gateway simulasi Collabo Pay (tanpa uang dan tanpa penyedia pembayaran sungguhan). Reservasi online langsung terkunci selama 15 menit tanpa menunggu konfirmasi admin; reservasi bayar di tempat baru terkunci setelah pembayaran dikonfirmasi admin (**Terima DP / Terima Lunas**). Admin juga memproses pelunasan sisa DP, pembatalan (refund otomatis), dan reschedule.

- Kode QRIS, nomor rekening, dan nomor e-wallet pada simulasi hanyalah data contoh buatan aplikasi sehingga tidak dapat dibayar lewat aplikasi e-wallet atau mobile banking asli. Pembayaran dianggap berhasil saat user menekan tombol Selesai.

- Kebijakan pembatalan dan pengembalian dana mengikuti 6.5; user hanya mengajukan pembatalan, dan seluruh pembatalan diproses admin.

- Admin dibuat lewat seeder atau perintah Spark, bukan lewat registrasi publik.

## 6. Functional Requirements (Kebutuhan Fungsional)

| ID | Fitur | Deskripsi | Prioritas |
| --- | --- | --- | --- |
| FR-01 | Registrasi Akun | Calon pelanggan membuat akun dengan nama, email, no. HP, dan password. Role otomatis "user". | High |
| FR-02 | Login dan Logout | Pengguna masuk dengan email dan password, diarahkan ke halaman sesuai role, dan dapat keluar. | High |
| FR-03 | Daftar Ruangan | User melihat daftar ruangan: nama, jenis, kapasitas, harga per jam. | High |
| FR-04 | Cek Ketersediaan | User memilih ruangan, tanggal, dan jam; sistem menampilkan tersedia atau bentrok. | High |
| FR-05 | Buat Reservasi (Create) | User mengisi form reservasi, memilih opsi bayar (DP 30% atau langsung lunas) dan metode bayar (online lewat Collabo Pay atau di tempat). Sistem menghitung total harga dan nominal bayar, lalu menolak jika jadwal bentrok dengan reservasi `Terbooking`/`Selesai`. Sebelum reservasi disimpan, sistem menampilkan ringkasan kebijakan pembatalan (lihat 6.5). Jika jadwal aman: untuk metode **online**, reservasi langsung tersimpan berstatus `Terbooking` (jadwal terkunci 15 menit, antrean `Menunggu` yang bentrok dibatalkan otomatis) dan user diarahkan ke halaman pembayaran (FR-16); untuk metode **di tempat** (DP maupun Lunas), reservasi tersimpan berstatus `Menunggu Bayar` dan **belum mengunci jadwal** sampai pembayaran diterima di kasir (siapa cepat bayar dia dapat). | High |
| FR-06 | Riwayat dan Ajukan Pembatalan Reservasi | User melihat reservasinya beserta status, dan mengajukan pembatalan untuk reservasi yang `Terbooking`. Saat memilih alasan *"Perubahan jadwal"* pada modal Ajukan Batal, muncul form pindah jadwal (pindah jam di hari yang sama atau di hari lain) lengkap dengan pengecekan slot anti-bentrok dan estimasi biaya. User tidak dapat membatalkan atau memindahkan jadwal secara langsung; pengajuan menunggu konfirmasi admin sesuai kebijakan 6.5. | High |
| FR-07 | CRUD Ruangan | Admin menambah, melihat, mengubah, dan menghapus data ruangan. | High |
| FR-08 | Kelola Reservasi | Admin melihat semua reservasi (termasuk filter `Menunggu Bayar`, `Dibooking`, `Selesai`, `Dibatalkan`), meninjau **Lihat Detail**, **Tinjau Batal**, **Tinjau Reschedule**, **Konfirmasi Pelunasan**, dan **Hapus** lewat popup modal. Menghapus reservasi menghapus data beserta transaksi `payments` terkait dari daftar admin maupun riwayat pelanggan dan membuka kembali jadwal. | High |
| FR-09 | Konfirmasi Bayar di Tempat & Pelunasan | Admin mengonfirmasi **Terima DP (30%)** atau **Terima Lunas (100%)** di kasir untuk reservasi bayar di tempat (mengunci jadwal menjadi `Terbooking` dan membatalkan antrean `Menunggu` lain yang bentrok), serta menandai **Pelunasan** sisa DP maupun selisih/kelebihan bayar hasil reschedule (DP maupun Lunas). | High |
| FR-10 | Search dan Filter | Cari ruangan berdasarkan nama dan filter berdasarkan jenis; admin mencari reservasi berdasarkan nama pelanggan dan memfilter berdasarkan status dan tanggal. | Medium |
| FR-11 | Dashboard Admin | Ringkasan: jumlah ruangan, jumlah user, reservasi hari ini, reservasi yang belum lunas, dan pengajuan pembatalan atau reschedule yang menunggu diproses. | Medium |
| FR-12 | Validasi Input | Semua form divalidasi dan menampilkan pesan error di bawah field (lihat 6.2). | High |
| FR-13 | CLI (Spark) | Perintah php spark reservasi:buat-admin dan reservasi:hari-ini (lihat 6.3). | Low |
| FR-14 | Pengajuan Reschedule | User mengajukan perubahan jadwal melalui modal **Ajukan Batal → Perubahan jadwal** (pindah jam di hari yang sama atau di hari lain) untuk reservasi yang `Terbooking`: maksimal satu kali, dengan cek ketersediaan slot real-time anti-bentrok dan estimasi selisih biaya. Pengajuan kurang dari 24 jam tetap diteruskan dengan catatan kebijakan untuk keputusan admin. Admin memeriksa ketersediaan, lalu pembayaran dialihkan ke jadwal baru (lihat 6.5). | High |
| FR-15 | Pembatalan dan Pengembalian Dana | Admin memproses pengajuan pembatalan dari user melalui popup: menentukan penyebab (`pelanggan`, `no_show`, atau `kolektif`), **nominal refund dihitung otomatis oleh sistem** sesuai 6.5 (Rp0 jika belum dibayar), mengubah status menjadi `Dibatalkan`, dan mencatatnya. | High |
| FR-16 | Halaman Pembayaran Simulasi (Collabo Pay) | Untuk metode online, user melihat halaman pembayaran bergaya payment gateway: ringkasan pesanan, nominal yang harus dibayar, hitung mundur batas waktu 15 menit, dan pilihan metode (QRIS, transfer bank, e-wallet). Begitu user memilih satu metode, detailnya langsung muncul di halaman yang sama: kode QRIS jika memilih QRIS, atau nomor rekening (data contoh) jika memilih bank seperti BCA, disertai tombol Selesai (lihat 6.6). | High |
| FR-17 | QRIS Simulasi Buatan Sendiri | Untuk metode QRIS, sistem membuat sendiri gambar kode QR dalam kartu bergaya QRIS dengan nama merchant, nominal, kode transaksi, dan hitung mundur, berlabel QRIS SIMULASI. Karena tidak ada payment gateway sungguhan yang mendeteksi pemindaian, tombol Selesai dipakai agar seolah-olah pembayaran sudah dilakukan. | High |
| FR-18 | Konfirmasi Selesai dan Status Transaksi | Saat user menekan tombol Selesai, transaksi menjadi Berhasil, status bayar reservasi diperbarui, dan bukti pembayaran ditampilkan. Status transaksi: Menunggu Pembayaran, Berhasil, atau Kedaluwarsa. Transaksi pembayaran awal yang kedaluwarsa membatalkan reservasi otomatis dan membuka kembali jadwal. User dapat membayar sisa DP lewat halaman yang sama, dan admin melihat daftar transaksi beserta metode dan statusnya. | High |

### 6.1 Aturan Bentrok Jadwal

Dua reservasi pada ruangan dan tanggal yang sama dianggap bentrok jika:

jam_mulai_baru < jam_selesai_lama **dan** jam_selesai_baru > jam_mulai_lama

Reservasi berstatus **Terbooking** dan **Selesai** dihitung sehingga jadwalnya terkunci; reservasi berstatus **Menunggu Bayar** (bayar di tempat yang belum dibayar di kasir) dan **Dibatalkan** **tidak** dihitung dan tidak mengunci jadwal. Begitu ada pelanggan yang lebih dulu membayar (online maupun dikonfirmasi di kasir), reservasi `Menunggu Bayar` lain yang beririsan dibatalkan otomatis. Pengecekan bentrok dan penguncian jadwal dijalankan dalam satu transaksi database (`transStart()` dan `transComplete()` CodeIgniter) dengan penguncian baris (`SELECT ... FOR UPDATE`) agar dua pelanggan tidak dapat lolos pada saat bersamaan. Jika reservasi lama selesai pukul 10.00 dan reservasi baru mulai pukul 10.00, itu **tidak** bentrok.

### 6.2 Validasi dan Tipe Data

| Field | Tipe Data (MySQL) | Aturan Validasi | Contoh Pesan Error |
| --- | --- | --- | --- |
| nama | VARCHAR(100) | Wajib, 3 sampai 100 karakter | "Nama minimal 3 karakter." |
| email | VARCHAR(100), UNIQUE | Wajib, format email valid, belum terdaftar | "Format email tidak valid." / "Email sudah terdaftar." |
| no_hp | VARCHAR(15) | Wajib, hanya angka, 10 sampai 15 digit | "No. HP harus 10-15 digit angka." |
| password | VARCHAR(255) (hash) | Wajib, minimal 8 karakter; konfirmasi harus sama | "Konfirmasi password tidak cocok." |
| kapasitas | INT | Wajib, angka bulat lebih dari 0 | "Kapasitas harus angka lebih dari 0." |
| harga_per_jam | DECIMAL(10,2) | Wajib, angka tidak negatif | "Harga harus berupa angka." |
| tanggal | DATE | Wajib, tidak boleh tanggal yang sudah lewat | "Tanggal tidak boleh di masa lalu." |
| jam_mulai, jam_selesai | TIME | Wajib, dalam 09.00-23.00, jam selesai lebih besar dari jam mulai | "Jam selesai harus setelah jam mulai." |
| jadwal | - | Tidak boleh beririsan dengan reservasi aktif | "Ruangan sudah dipesan pada jam tersebut." |
| reschedule | - | Maksimal 1 kali per reservasi, diajukan minimal 24 jam sebelum jadwal, jadwal baru tidak bentrok | "Reschedule hanya dapat dilakukan satu kali." / "Reschedule minimal 24 jam sebelum jadwal." |

Seluruh aturan ditulis pada Validation CodeIgniter 4 (aturan di Controller atau app/Config/Validation.php, dengan pesan error kustom berbahasa Indonesia) sehingga pesan error tampil di bawah field melalui validation_show_error(). Opsi bayar (DP atau lunas) dan metode bayar (online atau di tempat) wajib dipilih; jika kosong tampil "Pilih opsi pembayaran." atau "Pilih metode pembayaran." Pada halaman pembayaran, metode pembayaran wajib dipilih (pesan “Pilih metode pembayaran.”) sebelum tombol Selesai dapat ditekan.

### 6.3 Perintah CLI (Spark)

| Perintah | Fungsi |
| --- | --- |
| php spark reservasi:buat-admin | Membuat akun admin lewat input prompt di terminal |
| php spark reservasi:hari-ini | Menampilkan daftar reservasi hari ini di terminal |

### 6.4 Aturan Pembayaran dan Penguncian Jadwal

- Pelanggan memilih salah satu opsi bayar: DP 30% dari total harga, atau langsung lunas 100% tanpa DP.

- Metode bayar ada dua: online (lewat payment gateway simulasi Collabo Pay, lihat 6.6) atau di tempat (tunai atau kartu di kasir), dan berlaku untuk DP, pelunasan, maupun bayar lunas langsung.

- Opsi DP: pada metode **online**, reservasi langsung `Terbooking` (jadwal terkunci 15 menit) dan status bayar `Menunggu Pembayaran` sampai transaksi simulasi berhasil lalu menjadi `DP Dibayar`. Pada metode **di tempat** (tanpa batas 15 menit), reservasi berstatus **`Menunggu Bayar`** dan **belum mengunci jadwal** sampai pembayaran diterima di kasir (siapa cepat bayar dia dapat); saat admin menekan **Terima DP (30%)**, status reservasi berubah menjadi `Terbooking`, jadwal terkunci, antrean `Menunggu Bayar` lain yang bentrok dibatalkan otomatis, dan status bayar menjadi `DP Dibayar`. Sisa 70% dilunasi di tempat (admin menandai `Lunas`) atau online lewat halaman pembayaran yang sama sebelum ruangan dipakai.

- Opsi lunas langsung: pada metode **online**, reservasi langsung `Terbooking` (jadwal terkunci 15 menit) dan status bayar `Menunggu Pembayaran` sampai transaksi simulasi berhasil lalu menjadi `Lunas`. Pada metode **di tempat** (tanpa batas 15 menit), reservasi berstatus **`Menunggu Bayar`** dan **belum mengunci jadwal** sampai pembayaran diterima di kasir (siapa cepat bayar dia dapat); saat admin menekan **Terima Lunas (100%)**, status reservasi berubah menjadi `Terbooking`, jadwal terkunci, antrean `Menunggu Bayar` lain yang bentrok dibatalkan otomatis, dan status bayar menjadi `Lunas`. Jika reservasi dibatalkan sebelum pembayaran dikonfirmasi (`Menunggu Pembayaran`), nominal refund otomatis adalah Rp0.

- Batas waktu pembayaran online: 15 menit sejak reservasi dibuat. Jika pembayaran awal online tidak berhasil dalam waktu tersebut, transaksi berstatus Kedaluwarsa, reservasi dibatalkan otomatis oleh sistem, dan jadwal terbuka kembali.

- Penguncian jadwal: hanya reservasi **`Terbooking`** dan **`Selesai`** yang mengunci jadwal (termasuk reservasi online yang masih `Menunggu Pembayaran` selama batas 15 menit belum habis). Reservasi **`Menunggu Bayar`** (metode bayar di tempat) **tidak** mengunci jadwal sampai benar-benar dibayar dan dikonfirmasi di kasir.

| Tahap | Opsi DP 30% (Bayar di Tempat) | Opsi Lunas 100% (Bayar di Tempat) |
| --- | --- | --- |
| User buat reservasi | `Menunggu Bayar` · `Menunggu Pembayaran` (jadwal **belum** terkunci) | `Menunggu Bayar` · `Menunggu Pembayaran` (jadwal **belum** terkunci) |
| Jika pelanggan lain bayar duluan | Otomatis berubah menjadi `Dibatalkan` | Otomatis berubah menjadi `Dibatalkan` |
| Bayar tahap 1 di kasir | Admin klik **Terima DP (30%)** → `Terbooking` · `DP Dibayar` (jadwal terkunci) | Admin klik **Terima Lunas (100%)** → `Terbooking` · `Lunas` (jadwal terkunci) |
| Pelunasan sisa 70% | Admin klik **Pelunasan** → `Lunas` | *(sudah lunas)* |
| Batal sebelum bayar | Refund otomatis **Rp0** | Refund otomatis **Rp0** |
| Batal sesudah bayar | DP hangus (`0%`), kecuali pihak Kolektif (`100%`) | Ikut tabel refund Lunas (`100/75/50/0%`) |

- Pembatalan harus menunggu konfirmasi, sehingga user hanya mengajukan dan admin yang memprosesnya sesuai kebijakan pada 6.5; setiap pembatalan serta pengembalian dana dicatat oleh admin.

### 6.5 Kebijakan Pembatalan, Perubahan Jadwal, dan Pengembalian Dana

Kebijakan ini disampaikan kepada pelanggan pada form reservasi sebelum reservasi disimpan. Karena reservasi langsung Terbooking tanpa konfirmasi admin, seluruh pembatalan dan perubahan jadwal diajukan oleh user dan diproses oleh admin; user tidak dapat membatalkan langsung. Ketentuan di bawah berlaku untuk reservasi yang sudah dibayar (DP atau lunas).

**A. Reservasi dengan DP**

| Kondisi | Kebijakan DP |
| --- | --- |
| Salah memilih tanggal/jam | Dapat pindah jadwal (reschedule), DP tetap berlaku |
| Ingin mengganti jadwal | DP dialihkan ke jadwal baru |
| Membatalkan karena alasan pribadi | DP hangus |
| Tidak hadir (no-show) | DP hangus |
| Pembatalan dari pihak Kolektif | DP dikembalikan 100% |
| Perubahan jadwal karena pihak Kolektif | DP tetap berlaku untuk jadwal baru atau dikembalikan |

DP hangus apabila pembatalan berasal dari pelanggan dan bukan karena kesalahan sistem atau pihak pengelola, dengan alasan berikut:

- Ruangan sudah dialokasikan untuk pelanggan tersebut.

- Pengelola berpotensi kehilangan pelanggan lain.

- DP berfungsi sebagai komitmen pemesanan.

Contoh reschedule: pelanggan memesan tanggal 20 Desember dan membayar DP Rp150.000, lalu salah memilih tanggal dan ingin pindah ke 22 Desember. Admin memeriksa ketersediaan ruangan; jika tersedia, DP Rp150.000 dialihkan ke reservasi baru sehingga pelanggan tidak dirugikan hanya karena salah memilih jadwal.

**B. Reservasi yang Sudah Dibayar Lunas**

| Waktu pembatalan | Dana dikembalikan |
| --- | --- |
| Lebih dari 7 hari sebelum acara | 100% |
| 3 sampai 7 hari sebelum acara | 75% |
| 1 sampai 2 hari sebelum acara (24 jam hingga kurang dari 3 hari) | 50% |
| Kurang dari 24 jam sebelum acara | 0% |
| Tidak hadir (no-show) | 0% |

Persentase dihitung dari total pembayaran yang sudah diterima. Waktu dihitung dari saat pembatalan diajukan sampai jam mulai reservasi.

**C. Perubahan Jadwal (Reschedule)**

1. Reschedule diperbolehkan maksimal satu kali per reservasi.

2. Permintaan diajukan minimal 24 jam sebelum jadwal reservasi.

3. Reschedule bergantung pada ketersediaan ruangan; jika jadwal baru tidak tersedia, jadwal awal tetap berlaku.

4. Tidak dikenakan biaya pembatalan; DP atau pembayaran lunas dialihkan ke jadwal baru.

5. Jika harga jadwal baru lebih mahal (misalnya karena durasi jam ditambah), pelanggan membayar selisihnya.

6. Jika harga jadwal baru lebih murah (misalnya karena durasi jam dikurangi), berlaku ketentuan berikut:
   - **Opsi DP 30%:** total harga disesuaikan dan seluruh DP awal otomatis dialokasikan sebagai tambahan pelunasan sehingga sisa pelunasan berkurang (ditampilkan pada popup **Konfirmasi Pelunasan** admin), tanpa pengembalian DP. Jika DP awal melebihi total harga baru, sisa pelunasan menjadi Rp0 dan admin dapat langsung mengonfirmasi pelunasan untuk menandai **Lunas**.
   - **Opsi Lunas:** selisih lebih bayar tidak di-refund otomatis oleh sistem dan hanya diselesaikan manual apabila disepakati oleh pengelola.

Contoh perubahan durasi: pelanggan memesan 4 jam seharga Rp600.000 (opsi DP 30% = Rp180.000) lalu mengajukan pengurangan menjadi 2 jam (Rp300.000). Jika disetujui admin, DP Rp180.000 tetap dialihkan dan sisa pelunasan berkurang dari Rp420.000 menjadi Rp120.000. Apabila pelanggan sudah membayar lunas Rp600.000 lalu mengurangi menjadi 2 jam (Rp300.000), sistem mencatat kelebihan bayar Rp300.000 di `catatan_admin` tanpa refund otomatis. Sebaliknya, jika durasi ditambah dari 2 jam (Rp300.000) menjadi 4 jam (Rp600.000), pelanggan membayar selisih tambah Rp300.000.

**D. Pembatalan atau Perubahan dari Pihak Kolektif**

- Reservasi DP: DP dikembalikan 100%, atau tetap berlaku untuk jadwal baru sesuai persetujuan pelanggan.

- Reservasi lunas: pelanggan berhak atas pengembalian dana 100% atau pemindahan jadwal sesuai persetujuan pelanggan.

- Ketentuan ini berlaku jika acara batal karena kesalahan atau kendala dari pihak pengelola, berapa pun waktu pembatalannya.

**E. Pemrosesan oleh Admin**

- Pembatalan hanya dapat diproses oleh admin setelah user mengajukannya.

- Admin mengubah status reservasi menjadi Dibatalkan, mencatat penyebab pembatalan serta nominal DP hangus atau refund, dan jadwal terbuka kembali.

- Pengembalian dana dikirim manual oleh admin dan dicatat di sistem (lihat kolom pembatalan_oleh dan refund_nominal pada 10.2).

### 6.6 Simulasi Payment Gateway (Collabo Pay)

Fitur ini meniru pengalaman memakai payment gateway sungguhan sepenuhnya di dalam aplikasi. Tidak ada API key, koneksi ke penyedia pembayaran, webhook eksternal, maupun uang yang berpindah. Seluruh halaman pembayaran diberi label MODE SIMULASI agar tidak disalahartikan sebagai pembayaran asli.

**A. Metode Pembayaran**

| Kelompok | Pilihan | Yang muncul setelah dipilih |
| --- | --- | --- |
| QRIS | QRIS (semua e-wallet dan mobile banking) | Kode QRIS buatan sendiri beserta nominal dan hitung mundur, lalu tombol Selesai. |
| Transfer Bank | BCA, BNI, BRI, Mandiri | Nomor rekening contoh (dummy) atas nama Kolektif Collaboraction Space, nominal, dan petunjuk singkat transfer, lalu tombol Selesai. |
| E-wallet | GoPay, OVO, DANA, ShopeePay | Nomor e-wallet tujuan contoh (dummy), nominal, dan petunjuk singkat, lalu tombol Selesai. |
| Di Tempat | Tunai atau kartu di kasir | Tidak melewati Collabo Pay; dimulai dengan status `Menunggu Bayar` (jadwal belum terkunci, siapa cepat bayar dia dapat) tanpa batas 15 menit online, lalu dikonfirmasi admin di kasir (**Terima DP / Terima Lunas**) dan **Pelunasan** sisa DP. |

**B. Status Transaksi**

| Status transaksi | Arti | Dampak pada reservasi |
| --- | --- | --- |
| Menunggu Pembayaran | Transaksi dibuat, user belum membayar. | Jadwal tetap terkunci selama batas waktu 15 menit; status bayar Menunggu Pembayaran. |
| Berhasil | Pembayaran simulasi sukses. | Status bayar menjadi DP Dibayar atau Lunas; pelunasan sisa DP menjadi Lunas. |
| Kedaluwarsa | Batas waktu 15 menit terlewati. | Pembayaran awal: reservasi Dibatalkan otomatis dan jadwal terbuka. Pelunasan sisa DP: reservasi tetap berlaku dan user dapat membuat transaksi baru. |

**C. QRIS Simulasi Buatan Sendiri**

- Gambar kode QR dibuat oleh server memakai library PHP pembuat QR (misalnya endroid/qr-code atau chillerlan/php-qrcode lewat Composer), bukan diambil dari layanan luar.

- Kartu QRIS meniru tampilan dunia nyata: tulisan QRIS, nama merchant Kolektif Collaboraction Space, ID merchant fiktif, nominal, kode transaksi, hitung mundur, dan label QRIS SIMULASI yang menegaskan bahwa kode tidak dapat dibayar lewat aplikasi asli.

- Karena tidak ada payment gateway sungguhan yang dapat mendeteksi pembayaran, tombol Selesai menggantikan proses pemindaian: saat ditekan, transaksi langsung Berhasil dan layar berganti menjadi bukti pembayaran. Pemindaian kode QR dengan HP tidak diperlukan.

- Setelah batas waktu habis, kode QR ditampilkan pudar dan tombol Selesai dinonaktifkan.

**D. Rancangan Layar Pembayaran**

- Bagian ringkasan: nama ruangan, tanggal, jam, total harga, nominal yang dibayar sekarang (DP, sisa, atau lunas), dan hitung mundur batas waktu.

- Bagian metode: daftar pilihan QRIS, transfer bank (BCA, BNI, BRI, Mandiri), dan e-wallet (GoPay, OVO, DANA, ShopeePay). Begitu satu pilihan diklik, detailnya langsung muncul di bawahnya: kode QRIS jika memilih QRIS, atau nomor rekening dan nama pemilik jika memilih bank, lengkap dengan nominal dan tombol Selesai.

- Layar sukses: kode transaksi, metode, waktu bayar, nominal, dan tombol menuju Riwayat Reservasi. Layar kedaluwarsa menyediakan tombol untuk kembali ke Riwayat Reservasi.

**E. Batasan dan Keamanan Simulasi**

- Tombol Selesai hanya tampil jika konfigurasi PAYMENT_SIMULATION bernilai true di file .env, dan semua halaman berlabel MODE SIMULASI.

- Nominal transaksi dihitung sistem dari data reservasi, bukan dari input user. Status transaksi hanya diubah lewat PaymentController dengan filter login dan CSRF, dan user hanya dapat mengakses transaksi miliknya.

- Nomor rekening dan nomor e-wallet yang tampil adalah data contoh (dummy) yang diatur di file konfigurasi, bukan rekening asli.

## 7. Non-Functional Requirements (Kebutuhan Nonfungsional)

| ID | Kategori | Kebutuhan |
| --- | --- | --- |
| NFR-01 | Security | Password disimpan dengan hashing bawaan PHP (password_hash()). |
| NFR-02 | Security | Memakai Model dan Query Builder CodeIgniter dengan query binding (mencegah SQL Injection), fungsi esc() pada View (mencegah XSS), dan filter CSRF bawaan CodeIgniter pada setiap form. |
| NFR-03 | Security | Halaman dilindungi Filter CodeIgniter (AuthFilter dan AdminFilter); user tidak dapat membuka halaman admin atau mengubah reservasi milik orang lain. |
| NFR-04 | Performance | Halaman dimuat kurang dari 3 detik pada lingkungan lokal. |
| NFR-05 | Usability | Antarmuka sederhana dan konsisten dengan pesan error dan sukses yang jelas. |
| NFR-06 | Compatibility | Dapat diakses melalui browser modern dan responsif lewat Bootstrap. |
| NFR-07 | Maintainability | Mengikuti struktur MVC CodeIgniter 4; skema database dikelola lewat migration dan seeder. |
| NFR-08 | Security | Halaman pembayaran berlabel MODE SIMULASI, status transaksi hanya diubah oleh PaymentController, dan user hanya dapat mengakses transaksi miliknya. |

## 8. User Flow dan Use Case

### 8.1 User Flow

user flow reservasi · 9 langkah, 1 keputusan

Reservasi hanya dapat disimpan jika jadwalnya tidak bentrok dengan reservasi aktif (`Terbooking`/`Selesai`). Untuk metode **online**, reservasi langsung berstatus `Terbooking` dan jadwal terkunci selama batas waktu pembayaran 15 menit di halaman simulasi Collabo Pay (lihat 6.6); jika batas waktu habis, reservasi dibatalkan otomatis. Untuk metode **bayar di tempat** (DP maupun Lunas), reservasi berstatus **`Menunggu Bayar`** dan **belum mengunci jadwal** sampai pembayaran diterima dan dikonfirmasi oleh admin di kasir (**Terima DP** / **Terima Lunas**), dengan prinsip siapa cepat bayar dia dapat.

### 8.2 Use Case Diagram

use case diagram · 2 aktor, 10 use case

User (pelanggan) membuat reservasi dan mengajukan pembatalan, sedangkan Admin mengelola ruangan, menandai pelunasan, dan memproses pembatalan.

### 8.3 Use Case Description

**UC-01 Registrasi dan Login**

| Item | Keterangan |
| --- | --- |
| Aktor | User |
| Prasyarat | Belum punya akun (registrasi) atau sudah punya akun (login). |
| Alur utama | 1) User membuka halaman registrasi. 2) Mengisi nama, email, no. HP, password, dan konfirmasi password. 3) Sistem memvalidasi data. 4) Akun disimpan dengan password ter-hash. 5) User login dengan email dan password. 6) Sistem mengarahkan ke halaman User. |
| Alur alternatif | Data tidak valid atau email sudah terdaftar: sistem menampilkan pesan error di bawah field. Email atau password salah saat login: tampil pesan "Email atau password salah." |
| Hasil | User masuk ke sistem dan dapat memesan ruangan. |

**UC-02 Reservasi Ruangan**

| Item | Keterangan |
| --- | --- |
| Aktor | User |
| Prasyarat | User sudah login dan ruangan berstatus aktif. |
| Alur utama | 1) User membuka daftar ruangan, lalu mencari atau memfilter berdasarkan jenis. 2) Memilih ruangan, tanggal, jam mulai, dan jam selesai. 3) Sistem memvalidasi input dan memeriksa bentrok terhadap reservasi aktif (`Terbooking`/`Selesai`). 4) Sistem menghitung total harga dan nominal DP 30%. 5) User mengisi keperluan, memilih opsi bayar (DP atau lunas) dan metode bayar (online atau di tempat), lalu menyimpan; ringkasan kebijakan pembatalan ditampilkan sebelum reservasi disimpan. 6) Untuk metode **online**, reservasi langsung tersimpan berstatus `Terbooking` (jadwal terkunci 15 menit, antrean `Menunggu Bayar` yang bentrok dibatalkan otomatis) dan user diarahkan ke halaman pembayaran (UC-05). Untuk metode **di tempat** (DP maupun Lunas), reservasi tersimpan berstatus **`Menunggu Bayar`** dan **belum mengunci jadwal** sampai dibayar di kasir (siapa cepat bayar dia dapat). |
| Alur alternatif | Input tidak valid: tampil pesan error. Jadwal bentrok: tampil pesan "Ruangan sudah dipesan pada jam tersebut." dan user memilih jadwal lain. User ingin membatalkan: user mengajukan pembatalan dari riwayat, lalu admin memprosesnya (lihat UC-04). |
| Hasil | Reservasi tercatat dan jadwal langsung terkunci tanpa menunggu konfirmasi admin. |

**UC-03 Kelola Data Ruangan**

| Item | Keterangan |
| --- | --- |
| Aktor | Admin |
| Prasyarat | Admin sudah login. |
| Alur utama | 1) Admin membuka halaman Data Ruangan. 2) Mencari atau memfilter ruangan. 3) Menambah ruangan baru, atau mengubah dan menghapus ruangan yang ada. 4) Sistem memvalidasi lalu menyimpan. |
| Alur alternatif | Data tidak valid: tampil pesan error. Ruangan masih punya reservasi aktif: tidak dapat dihapus, hanya dapat dinonaktifkan. |
| Hasil | Data ruangan terbarui. |

**UC-04 Pelunasan dan Proses Pembatalan**

| Item | Keterangan |
| --- | --- |
| Aktor | Admin |
| Prasyarat | Ada reservasi berstatus Terbooking. |
| Alur utama | 1) Admin membuka Data Reservasi, lalu mencari atau memfilter berdasarkan status (`Menunggu Bayar`, `Dibooking`, `Selesai`, `Dibatalkan`). 2) Untuk bayar di tempat, admin menekan **Terima DP (30%)** atau **Terima Lunas (100%)** saat uang diterima di kasir (status menjadi `Terbooking`, jadwal terkunci, dan antrean `Menunggu Bayar` lain yang bentrok dibatalkan otomatis); untuk pelunasan sisa DP maupun penyesuaian hasil reschedule (DP & Lunas), admin memproses melalui popup **Konfirmasi Pelunasan**. 3) Jika ada pengajuan pembatalan atau reschedule dari user, admin meninjau melalui popup **Tinjau Batal** (nominal refund dihitung otomatis) atau **Tinjau Reschedule** (cek bentrok & selisih harga) dan mencatat hasilnya. 4) Setelah ruangan dipakai, admin mengubah status reservasi menjadi `Selesai`. |
| Alur alternatif | Pengajuan pembatalan disetujui: admin mengubah status menjadi Dibatalkan sehingga jadwal terbuka kembali. Reschedule tidak dapat dipenuhi karena jadwal baru tidak tersedia: jadwal awal tetap berlaku. |
| Hasil | Status reservasi dan pembayaran tercatat lengkap. |

**UC-05 Pembayaran Online (Simulasi Collabo Pay)**

| Item | Keterangan |
| --- | --- |
| Aktor | User |
| Prasyarat | Reservasi dibuat dengan metode online dan berstatus bayar Menunggu Pembayaran, atau user membayar sisa DP dari Riwayat Reservasi. |
| Alur utama | 1) Sistem menampilkan halaman pembayaran berisi ringkasan pesanan, nominal, dan hitung mundur 15 menit. 2) User memilih metode (QRIS, transfer bank, atau e-wallet). 3) Sistem membuat transaksi Menunggu Pembayaran dengan kode unik dan langsung menampilkan detail sesuai metode: kode QRIS buatan sendiri, atau nomor rekening/e-wallet contoh beserta nominal. 4) User menekan tombol Selesai seolah-olah sudah membayar. 5) Sistem mengubah transaksi menjadi Berhasil dan memperbarui status bayar reservasi menjadi DP Dibayar atau Lunas. 6) Halaman menampilkan bukti pembayaran. |
| Alur alternatif | Batas waktu habis pada pembayaran awal: transaksi Kedaluwarsa, reservasi Dibatalkan otomatis, dan jadwal terbuka. Batas waktu habis pada pelunasan sisa DP: reservasi tetap berlaku dan user dapat membuat transaksi baru. User ingin ganti metode: memilih metode lain pada halaman yang sama. |
| Hasil | Transaksi tercatat pada tabel payments dan status bayar reservasi terbarui tanpa uang sungguhan. |

## 9. Business Rules (Aturan Bisnis)

| ID | Aturan |
| --- | --- |
| BR-01 | Pengguna harus login sebelum mengakses fitur reservasi dan halaman admin. |
| BR-02 | Setiap data memiliki identitas unik: id pada setiap tabel, email pengguna, dan kode reservasi. |
| BR-03 | Pengguna hanya dapat mengakses fitur sesuai hak aksesnya: user hanya melihat dan mengubah reservasi miliknya, admin mengelola seluruh data. |
| BR-04 | Data wajib tidak boleh kosong dan harus sesuai tipe data serta aturan validasi (lihat 6.2). |
| BR-05 | Registrasi publik hanya membuat akun dengan role user; akun admin dibuat lewat seeder atau perintah Spark. |
| BR-06 | Reservasi hanya boleh dalam jam operasional 09.00 sampai 23.00 WIB, per jam, pada satu tanggal, dan jam selesai harus setelah jam mulai. |
| BR-07 | Tanggal reservasi tidak boleh di masa lalu. |
| BR-08 | Hanya ruangan berstatus aktif yang dapat dipesan. |
| BR-09 | Dua reservasi aktif (`Terbooking`/`Selesai`) pada ruangan dan tanggal yang sama tidak boleh beririsan jam; reservasi `Menunggu Bayar` (belum dibayar di tempat) dan `Dibatalkan` tidak dihitung (lihat 6.1). |
| BR-10 | Total harga = durasi (jam) x harga per jam. Pelanggan memilih bayar DP (30% dari total harga) atau langsung lunas, secara online (payment gateway simulasi) atau di tempat. |
| BR-11 | User tidak dapat membatalkan reservasi secara langsung; user hanya mengajukan pembatalan dan admin yang memprosesnya setelah konfirmasi. |
| BR-12 | Reservasi **online** otomatis berstatus `Terbooking` dan mengunci jadwal selama 15 menit (batal otomatis jika lewat batas waktu, BR-22). Reservasi **bayar di tempat** (DP maupun Lunas) berstatus awal `Menunggu Bayar` dan **belum mengunci jadwal** sampai admin mengonfirmasi **Terima DP (30%)** atau **Terima Lunas (100%)** di kasir (siapa cepat bayar dia dapat; antrean `Menunggu Bayar` lain yang beririsan dibatalkan otomatis). Perubahan menjadi `Lunas`, `Selesai`, atau `Dibatalkan` dilakukan oleh admin (kecuali status `DP Dibayar`/`Lunas` pada pembayaran online). |
| BR-13 | Ruangan yang masih punya reservasi aktif tidak boleh dihapus, hanya dinonaktifkan. |
| BR-14 | Kebijakan pembatalan dan pengembalian dana ditampilkan kepada pelanggan sebelum reservasi disimpan (lihat 6.5). |
| BR-15 | Seluruh pembatalan hanya dapat diproses oleh admin, dan setiap pembatalan serta pengembalian dana dicatat oleh admin. |
| BR-16 | Reservasi DP: DP hangus jika dibatalkan pelanggan karena alasan pribadi atau pelanggan tidak hadir (no-show). |
| BR-17 | Reservasi lunas: refund 100% jika dibatalkan lebih dari 7 hari sebelum acara, 75% pada 3 sampai 7 hari, 50% pada 1 sampai 2 hari, dan 0% jika kurang dari 24 jam atau no-show. Persentase dihitung dari total pembayaran yang sudah diterima. |
| BR-18 | Reschedule maksimal satu kali per reservasi (diajukan melalui modal Ajukan Batal → Perubahan jadwal untuk pindah jam di hari yang sama atau di hari lain), hanya jika jadwal baru tidak bentrok. Pengajuan kurang dari 24 jam tetap diteruskan dengan catatan kebijakan untuk keputusan admin. Tidak dikenakan biaya pembatalan; DP atau pembayaran lunas dialihkan ke jadwal baru. |
| BR-19 | Jika harga jadwal baru lebih mahal (misalnya durasi ditambah), pelanggan membayar selisihnya. Jika lebih murah (misalnya durasi dikurangi): pada opsi DP, sisa pelunasan berkurang dan DP tidak dikembalikan (bila DP ≥ total baru, status langsung Lunas); pada opsi Lunas, selisih lebih bayar tidak di-refund otomatis dan mengikuti kebijakan atau kesepakatan dengan pengelola. |
| BR-20 | Jika pembatalan atau perubahan jadwal berasal dari pihak Kolektif, DP atau pembayaran lunas dikembalikan 100%, atau pelanggan dapat memilih pindah jadwal. |
| BR-21 | Pembayaran online hanya berupa simulasi: tidak ada uang sungguhan maupun integrasi penyedia pembayaran, nomor rekening dan e-wallet hanyalah data contoh, pembayaran dianggap berhasil saat user menekan tombol Selesai, dan halaman berlabel MODE SIMULASI. |
| BR-22 | Pembayaran awal harus berhasil dalam 15 menit sejak reservasi dibuat; jika tidak, transaksi Kedaluwarsa, reservasi dibatalkan otomatis, dan jadwal terbuka kembali. |
| BR-23 | Nominal transaksi dihitung sistem dari data reservasi (DP 30%, sisa 70%, atau total), bukan dari input user. |
| BR-24 | Setiap transaksi memiliki kode unik (contoh TRX-20261215-001), dan satu reservasi hanya boleh punya satu transaksi berstatus Menunggu Pembayaran pada satu waktu. |

## 10. Desain Sistem Sederhana

### 10.1 Teknologi

CodeIgniter 4 (PHP 8.1 ke atas) dengan pola MVC, View, Model dan Query Builder, Filter, Validation, migration dan seeder, CLI Spark, MySQL (Laragon), Bootstrap 5, dan JavaScript dasar. Modul simulasi payment gateway (Collabo Pay) dibuat sendiri, dengan library PHP pembuat kode QR lewat Composer.

### 10.2 Struktur Database (4 Tabel)

Desain sengaja diringkas. Data DP dan pelunasan digabung ke tabel reservasi agar tidak terlalu kompleks, tetapi tetap terintegrasi dengan data pelanggan, ruangan, dan jadwal. Tabel dibuat lewat migration CodeIgniter. Kolom created_at diisi otomatis oleh Model (useTimestamps); updatedField dinonaktifkan agar sesuai skema. Satu tabel tambahan, payments, mencatat transaksi pada simulasi payment gateway.

**Tabel ****users**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK, AUTO_INCREMENT |  |
| nama | VARCHAR(100) |  |
| email | VARCHAR(100), UNIQUE |  |
| no_hp | VARCHAR(15) |  |
| password | VARCHAR(255) | Hash |
| role | ENUM('admin','user') | Default 'user' |
| created_at | TIMESTAMP |  |

**Tabel ****rooms**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK, AUTO_INCREMENT |  |
| nama_ruangan | VARCHAR(100) |  |
| jenis | ENUM('Meeting Room','Event Space','Podcast Room','Office Space','Private Room') |  |
| kapasitas | INT |  |
| harga_per_jam | DECIMAL(10,2) |  |
| deskripsi | TEXT |  |
| status | ENUM('aktif','nonaktif') | Default 'aktif' |

**Tabel ****reservations**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK, AUTO_INCREMENT |  |
| kode | VARCHAR(20), UNIQUE | Contoh: RSV-20261212-001 |
| user_id | INT, FK ke users.id |  |
| room_id | INT, FK ke rooms.id |  |
| tanggal | DATE |  |
| jam_mulai | TIME |  |
| jam_selesai | TIME |  |
| total_harga | DECIMAL(12,2) | Durasi x harga per jam |
| opsi_bayar | ENUM('dp','lunas') | Pilihan pelanggan |
| metode_bayar | ENUM('online','di_tempat') | Online (Collabo Pay) atau bayar di tempat |
| dp_nominal | DECIMAL(12,2) | 30% dari total harga; 0 jika opsi lunas |
| keperluan | VARCHAR(255) |  |
| status | ENUM('menunggu','terbooking','selesai','dibatalkan') | `menunggu` untuk bayar di tempat sebelum dibayar di kasir (belum mengunci jadwal); `terbooking` setelah online dibuat atau setelah bayar di tempat dikonfirmasi |
| status_bayar | ENUM('menunggu_pembayaran','dp_dibayar','lunas') | Diisi sistem `menunggu_pembayaran` saat reservasi dibuat (baik online maupun di tempat). Berubah otomatis setelah transaksi online berhasil, atau oleh admin saat konfirmasi **Terima DP**, **Terima Lunas**, maupun **Pelunasan** di kasir |
| batas_bayar | DATETIME, NULL | created_at + 15 menit untuk metode online; NULL untuk metode di tempat |
| jumlah_reschedule | TINYINT | Default 0; maksimal 1 |
| pengajuan | ENUM('batal','reschedule'), NULL | Diisi user saat mengajukan; dikosongkan admin setelah diproses |
| pembatalan_oleh | ENUM('pelanggan','no_show','kolektif'), NULL | Diisi admin saat pembatalan |
| refund_nominal | DECIMAL(12,2) | Default 0; nominal dikembalikan ke pelanggan (DP hangus = 0) |
| catatan_admin | VARCHAR(255), NULL | Catatan pembatalan, refund, atau selisih harga reschedule |
| created_at | TIMESTAMP |  |

**Tabel payments**

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| id | INT, PK, AUTO_INCREMENT |  |
| kode_transaksi | VARCHAR(25), UNIQUE | Contoh: TRX-20261215-001 |
| reservation_id | INT, FK ke reservations.id |  |
| jenis | ENUM('dp','pelunasan','lunas') | DP 30%, pelunasan sisa 70%, atau bayar lunas langsung |
| jumlah | DECIMAL(12,2) | Dihitung sistem dari data reservasi |
| metode | ENUM('qris','transfer','ewallet') | Kelompok metode pembayaran |
| channel | VARCHAR(30), NULL | Nama bank atau e-wallet; contoh BCA, BNI, GoPay, DANA |
| kode_bayar | VARCHAR(50), NULL | Nomor rekening atau nomor e-wallet contoh yang ditampilkan, atau token QRIS |
| status | ENUM('menunggu','berhasil','kedaluwarsa') | Default 'menunggu'; berubah menjadi 'berhasil' saat user menekan Selesai |
| expired_at | DATETIME | Batas waktu transaksi |
| paid_at | DATETIME, NULL | Diisi saat transaksi berhasil |
| created_at | TIMESTAMP |  |

**Relasi:** satu user memiliki banyak reservasi (1:N); satu ruangan memiliki banyak reservasi (1:N); satu reservasi memiliki banyak transaksi pembayaran (1:N), misalnya DP lalu pelunasan.

### 10.3 Daftar Halaman

| Area | Halaman |
| --- | --- |
| Publik | Login, Registrasi |
| User | Daftar Ruangan (search + filter jenis), Cek Ketersediaan, Form Reservasi, Riwayat Reservasi (termasuk ajukan pembatalan, ajukan reschedule, dan info kebijakan) Halaman Pembayaran Collabo Pay (pilih metode, instruksi atau QRIS, status, dan bukti pembayaran). |
| Admin | Dashboard, Data Ruangan (CRUD, search, filter), Data Reservasi (search, filter, tandai pelunasan, proses pengajuan reschedule dan pembatalan, serta pengembalian dana), Data User, Data Transaksi Pembayaran |

### 10.4 Struktur Folder

reservasi-ruangan/ (project CodeIgniter 4)
├── app/
│   ├── Config/ (Routes.php, Filters.php, Validation.php)
│   ├── Controllers/ (AuthController, RoomController, ReservationController, PaymentController, AdminController)
│   ├── Filters/ (AuthFilter, AdminFilter)
│   ├── Models/ (UserModel, RoomModel, ReservationModel, PaymentModel)
│   ├── Libraries/ (PaymentSimulator, QrisGenerator)
│   ├── Commands/ (BuatAdmin, ReservasiHariIni)
│   ├── Database/ (Migrations, Seeds)
│   └── Views/ (layouts, auth, user, admin, payment)
├── public/ (index.php, CSS, JS)
└── spark

### 10.5 Alur Utama Pemesanan

1. User registrasi, lalu login.

2. User memilih ruangan, tanggal, dan jam.

3. Sistem memeriksa bentrok. Jika bentrok, tampil pesan error; jika aman, user memilih opsi bayar (DP 30% atau lunas) dan metode bayar (online atau di tempat), kebijakan pembatalan ditampilkan, lalu reservasi disimpan.

4. Untuk metode **online**, sistem langsung menetapkan status `Terbooking` (jadwal terkunci 15 menit) dan membatalkan antrean `Menunggu Bayar` yang bentrok. Untuk metode **bayar di tempat** (DP maupun Lunas, tanpa batas 15 menit), sistem menetapkan status **`Menunggu Bayar`** (**belum** mengunci jadwal — siapa cepat bayar dia dapat) sampai admin mengonfirmasi **Terima DP (30%)** atau **Terima Lunas (100%)** di kasir.

5. Untuk metode online, user diarahkan ke halaman pembayaran simulasi Collabo Pay dengan batas waktu 15 menit, memilih metode (QRIS, transfer bank, atau e-wallet) sehingga muncul QRIS atau nomor rekening contoh, lalu menekan tombol Selesai seolah-olah sudah membayar; status bayar menjadi DP Dibayar atau Lunas. Jika batas waktu habis, reservasi dibatalkan otomatis dan jadwal terbuka kembali.

6. Untuk opsi DP, sisa pembayaran dilunasi di tempat (admin menandai Lunas) atau online lewat halaman pembayaran yang sama (otomatis Lunas) sebelum ruangan dipakai.

7. Admin mengubah status menjadi Selesai setelah ruangan digunakan.

8. Jika pelanggan mengajukan reschedule (maksimal satu kali, minimal 24 jam sebelum jadwal), admin memeriksa ketersediaan; jika tersedia, pembayaran dialihkan ke jadwal baru dan selisih harga diselesaikan.

9. Jika pelanggan mengajukan pembatalan, admin memprosesnya sesuai 6.5 (DP hangus atau refund sesuai persentase; refund 100% jika berasal dari pihak Kolektif), mengubah status menjadi Dibatalkan, dan mencatatnya.

## 11. Kriteria Keberhasilan

- Dua reservasi pada ruangan dan jam yang beririsan tidak dapat tersimpan.

- User dapat menyelesaikan alur registrasi sampai reservasi tanpa menghubungi admin dan tanpa menunggu konfirmasi admin; reservasi langsung berstatus Terbooking.

- Admin dapat melihat, mencari, dan memfilter seluruh reservasi beserta status DP dan pelunasannya.

- Admin dapat menandai pelunasan serta memproses pengajuan reschedule, pembatalan, dan pengembalian dana sesuai kebijakan 6.5, dan hasilnya tercatat di data reservasi.

- Seluruh form menampilkan pesan error validasi yang sesuai.

- Password tersimpan dalam bentuk hash dan halaman admin tidak dapat diakses oleh user biasa.

- User dapat memilih metode pembayaran online, melihat QRIS buatan sendiri beserta hitung mundur, menyelesaikan pembayaran simulasi, dan status bayar reservasi berubah otomatis tanpa koneksi ke payment gateway sungguhan.

- Transaksi pembayaran awal yang melewati batas waktu menjadi Kedaluwarsa dan jadwal ruangan terbuka kembali.

## 12. Rencana Pengembangan

| Tahap | Kegiatan |
| --- | --- |
| 1 | Instalasi CodeIgniter 4 (via Composer) di Laragon, konfigurasi MySQL, migration, dan model |
| 2 | Registrasi, login, logout, dan Filter role (admin dan user) |
| 3 | CRUD ruangan (admin), daftar ruangan, search, dan filter |
| 4 | Reservasi: validasi, cek bentrok, hitung DP, status Terbooking otomatis, dan riwayat |
| 5 | Modul pembayaran simulasi Collabo Pay: halaman pembayaran, daftar metode, QRIS buatan sendiri, status transaksi, dan batas waktu pembayaran |
| 6 | Halaman admin (pelunasan, proses pengajuan pembatalan dan reschedule), dashboard, perintah Spark, dan pengujian |
