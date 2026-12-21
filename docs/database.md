# Database Kolektif Collaboraction Space

Database aplikasi dibuat memakai **migration** dan **seeder** CodeIgniter 4, bukan dengan menulis tabel manual di phpMyAdmin.

## 1. Buat database MySQL di Laragon

Buka HeidiSQL/phpMyAdmin dari Laragon, lalu jalankan:

```sql
CREATE DATABASE kolektif_space
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
```

## 2. Atur koneksi `.env`

Buka file `.env` di root proyek, lalu sesuaikan bagian berikut dengan MySQL lokal:

```ini
database.default.hostname = localhost
database.default.database = kolektif_space
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3306
```

Jika MySQL memakai username/password lain, gunakan nilai tersebut.

## 3. Jalankan migration

Dari root proyek:

```bash
php spark migrate
```

Perintah ini membuat tabel `users`, `rooms`, `reservations`, dan `payments` beserta foreign key-nya. Untuk melihat status migration:

```bash
php spark migrate:status
```

## 4. Isi data awal

```bash
php spark db:seed DatabaseSeeder
```

`DatabaseSeeder` juga menjalankan `RoomImageSeeder`. Seeder ini mengisi foto demo berdasarkan jenis ruangan, tetapi tidak menimpa foto yang sudah diunggah admin.

Seeder membuat akun dan ruangan contoh:

- Admin: `admin@kolektif.com` / `admin123`
- Pelanggan: `rina@email.com` / `password123`

Ganti password contoh tersebut sebelum aplikasi dipakai sungguhan.

## 5. Membatalkan migration terakhir

Jika sedang mengembangkan dan perlu menghapus tabel hasil migration terakhir:

```bash
php spark migrate:rollback
```

Jangan menjalankan rollback pada database yang sudah berisi data penting.
