# Bank Sampah REST API

Backend API pengelolaan nasabah, katalog sampah, setoran, dan penarikan saldo. Aplikasi menggunakan **Laravel 13**, PHP 8.4+, dan MySQL/MariaDB. phpMyAdmin digunakan untuk membuat serta melihat database MySQL; aplikasinya terhubung langsung ke server MySQL.

Struktur domain OOP, repository, dan service tetap digunakan. Laravel menangani routing HTTP, dependency injection, bootstrap, migrasi skema, dan perintah CLI.

## Struktur proyek

```text
app/
├── Console/                 # Menu CRUD terminal
├── Contracts/               # Kontrak repository dan kalkulator
├── Enums/                   # Enum kategori sampah dan status transaksi
├── Exceptions/              # Custom exception domain
├── Http/Controllers/        # Controller HTTP API Laravel
├── Models/                   # Model domain dan relasi OOP
├── Providers/                # Binding dependency injection
├── Repositories/             # Persistensi database
├── Services/                 # Aturan bisnis dan kalkulator harga
└── Storage/                  # Koneksi, skema, dan seeder
bootstrap/                    # Bootstrap Laravel
config/                       # Konfigurasi aplikasi
database/
├── migrations/               # Migrasi skema
└── seeders/                  # Impor data dan data awal
docs/                         # Materi presentasi dan diagram UML
public/                       # Front controller Laravel
routes/
├── api.php                   # Endpoint REST API
└── console.php               # Perintah Artisan proyek
storage/
└── database/bank_sampah.sqlite  # Sumber data lama untuk impor sekali
tests/                        # Unit test domain dan repository
artisan                       # CLI Laravel
```

## Menyiapkan koneksi phpMyAdmin (XAMPP)

Pastikan layanan **MySQL** di XAMPP aktif dan ekstensi PHP `pdo_mysql` tersedia.

1. Buka `http://localhost/phpmyadmin`, lalu buat database bernama `bank_sampah` dengan collation `utf8mb4_unicode_ci`.
2. Dari folder proyek, salin konfigurasi contoh dan buat application key:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. Periksa `.env`. Nilai default XAMPP: host `127.0.0.1`, port `3306`, database `bank_sampah`, username `root`, dan password kosong. Jika MySQL Anda memakai password, isi `DB_PASSWORD` di `.env` saja—jangan commit file tersebut.
4. Pasang dependensi, buat tabel, dan jalankan server:

   ```powershell
   composer install
   php artisan migrate --seed
   php artisan serve
   ```

Seeder akan menyalin data dari `storage/database/bank_sampah.sqlite` ke MySQL saat tabel tujuan masih kosong. Jika file SQLite tidak tersedia, seeder membuat data contoh. Database SQLite sumber tidak dihapus. Tabel hasil migrasi dapat dilihat di phpMyAdmin pada database `bank_sampah`.

Server API berjalan di `http://localhost:8000`; daftar endpoint tersedia di `http://localhost:8000/api`.

## Perintah tambahan

```powershell
composer test
php artisan bank-sampah:routes
php artisan bank-sampah:crud
```

## Endpoint utama

| Method | Path | Keterangan |
|---|---|---|
| GET | `/api/members` | Daftar nasabah |
| GET, PUT, DELETE | `/api/members/{id}` | Lihat, ubah, atau hapus nasabah |
| POST | `/api/members` | Daftarkan nasabah |
| GET | `/api/waste-items` | Katalog sampah aktif |
| GET | `/api/waste-items/{id}` | Detail jenis sampah |
| GET | `/api/waste-items/category/{category}` | Filter kategori |
| POST | `/api/waste-items` | Tambah jenis sampah |
| PUT, DELETE | `/api/waste-items/{id}` | Ubah atau hapus jenis sampah |
| GET | `/api/transactions` | Riwayat seluruh transaksi |
| GET | `/api/transactions/member/{id}` | Riwayat transaksi nasabah |
| POST | `/api/transactions/deposit` | Proses setoran sampah |
| POST | `/api/transactions/withdraw` | Proses penarikan saldo |
| POST | `/api/transactions/simulate-pricing` | Bandingkan kalkulasi harga |

Respons API tetap menggunakan envelope JSON `success`, `message`, `timestamp`, dan `data` atau `error`.

## Pengujian

Jalankan `composer test` untuk menjalankan 55 assertion domain, repository, service, dan operasi CRUD.
