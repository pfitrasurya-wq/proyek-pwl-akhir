# Struktur Folder Proyek

**Website Reservasi Ruangan – Kolektif Collaboraction Space**
Stack: CodeIgniter 4 + MySQL

## 1. Struktur Folder

```text
reservasi-ruangan/
├── app/
│   ├── Config/
│   │   ├── Routes.php
│   │   ├── Filters.php
│   │   └── Validation.php
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── RoomController.php
│   │   ├── ReservationController.php
│   │   └── AdminController.php
│   ├── Models/
│   │   ├── UserModel.php
│   │   ├── RoomModel.php
│   │   └── ReservationModel.php
│   ├── Filters/
│   │   ├── AuthFilter.php
│   │   └── AdminFilter.php
│   ├── Database/
│   │   ├── Migrations/
│   │   │   ├── 2026-12-17-000001_CreateUsersTable.php
│   │   │   ├── 2026-12-17-000002_CreateRoomsTable.php
│   │   │   └── 2026-12-17-000003_CreateReservationsTable.php
│   │   └── Seeds/
│   │       ├── DatabaseSeeder.php
│   │       ├── UserSeeder.php
│   │       └── RoomSeeder.php
│   ├── Commands/
│   │   ├── BuatAdmin.php
│   │   └── ReservasiHariIni.php
│   └── Views/
│       ├── layouts/
│       │   ├── main.php
│       │   ├── admin.php
│       │   └── user.php
│       ├── partials/
│       │   ├── navbar.php
│       │   ├── sidebar.php
│       │   ├── footer.php
│       │   └── flash-message.php
│       ├── auth/
│       │   ├── login.php
│       │   └── register.php
│       ├── user/
│       │   ├── rooms/
│       │   │   ├── index.php
│       │   │   └── detail.php
│       │   └── reservations/
│       │       ├── index.php
│       │       ├── create.php
│       │       └── detail.php
│       └── admin/
│           ├── dashboard/index.php
│           ├── rooms/index.php
│           ├── rooms/form.php
│           ├── reservations/index.php
│           ├── reservations/detail.php
│           └── users/index.php
├── public/
│   └── assets/
│       ├── css/style.css
│       ├── js/script.js
│       └── images/
├── writable/
├── tests/
├── .env
├── .gitignore
├── composer.json
└── spark
```

## 2. Keterangan Folder

| Folder / File | Keterangan |
| --- | --- |
| `app/` | Folder utama berisi semua kode aplikasi menggunakan pola MVC. |
| `Config/` | Pengaturan dasar seperti routing, filter, dan validasi. |
| `Controllers/` | Mengatur alur proses. |
| `Models/` | Berinteraksi dengan database. |
| `Filters/` | Membatasi akses. |
| `Database/` | **Migration:** membuat struktur tabel. **Seed:** mengisi data awal. |
| `Views/` | Semua tampilan halaman (UI) sesuai modul (login, ruangan, pemesanan, dll). |
| `public/` | File statis seperti CSS, JS, dan gambar. |
| `writable/` | Folder otomatis untuk cache, log, dan session. |
| `tests/` | Untuk pengujian aplikasi. |

### File penting di root

| File | Keterangan |
| --- | --- |
| `.env` | Konfigurasi lingkungan (DB, API key, dll). |
| `composer.json` | Dependency project. |
| `spark` | CLI tools CodeIgniter. |

## 3. Aturan Penamaan

| No. | Objek | Aturan | Contoh |
| --- | --- | --- | --- |
| 1 | Folder | Huruf kecil | `controllers`, `models`, `auth` |
| 2 | File Controller | PascalCase + `Controller` | `AuthController.php` |
| 3 | File Model | PascalCase + `Model` | `RoomModel.php` |
| 4 | Method / Fungsi | camelCase | `createReservation()` |
| 5 | Variabel | camelCase | `$roomId` |
| 6 | Konstanta | UPPER_SNAKE_CASE | `MAX_RESCHEDULE` |
| 7 | Tabel Database | snake_case, plural | `reservations` |
| 8 | Kolom Database | snake_case | `jam_mulai` |
| 9 | File View | Huruf kecil | `login.php` |
| 10 | CSS Class | kebab-case | `.room-card` |
| 11 | JavaScript Function | camelCase | `checkAvailability()` |
| 12 | URL/Route | Huruf kecil | `/reservations/create` |

## 4. Contoh Struktur MVC

```text
View (login.php) → Controller (AuthController) → Model (UserModel) → Database (users)
```

## 5. Contoh Penamaan Kode

```php
class ReservationController extends BaseController
{
    public function createReservation()
    {
        // Proses pemesanan
    }
}
```

## 6. Kesimpulan

- Struktur folder rapi dan sesuai standar CI 4
- Aturan penamaan seragam
- Memudahkan kerja tim dan integrasi proyek
