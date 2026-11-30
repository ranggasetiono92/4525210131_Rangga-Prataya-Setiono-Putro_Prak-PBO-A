# API Perpustakaan - Laravel

## Identitas

| Keterangan | Detail |
|---|---|
| Nama | Rangga Prataya Setiono Putro |
| NPM | 4525210131 |
| Kelas | PBO-A |

## Deskripsi

Proyek ini adalah API sederhana untuk data buku menggunakan Laravel 13 dan SQLite. Route API yang terdaftar saat ini adalah melihat seluruh buku dan menambahkan buku.

## Persyaratan

- PHP 8.3 atau lebih baru
- Composer
- SQLite
- Thunder Client (ekstensi Visual Studio Code) untuk mencoba endpoint

## Instalasi

Buka terminal pada folder proyek ini (`Pertemuan 13/starter/Perpustakaan`), lalu jalankan:

```powershell
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
if (!(Test-Path database\database.sqlite)) {
    New-Item -ItemType File database\database.sqlite | Out-Null
}
php artisan migrate --seed
```

Pastikan konfigurasi `.env` menggunakan SQLite:

```dotenv
DB_CONNECTION=sqlite
```

Seeder bawaan hanya membuat pengguna uji, bukan data buku. Karena itu, daftar buku pada database baru akan kosong.

## Menjalankan Laravel

Jalankan server pengembangan dari folder proyek:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Server berjalan di `http://127.0.0.1:8000`. Biarkan terminal server tetap terbuka selama pengujian.

## Route API

Berikut isi route yang terdaftar pada [`routes/api.php`](routes/api.php):

```php
use App\Http\Controllers\BukuController;
use Illuminate\Support\Facades\Route;

Route::get('/buku/get-all', [BukuController::class, 'index']);
Route::post('/buku/create', [BukuController::class, 'store']);
```

> Untuk memenuhi permintaan bukti visual tugas, ambil tangkapan layar isi `routes/api.php` di editor dan lampirkan pada pengumpulan.

## Pengujian endpoint di Thunder Client

Di Visual Studio Code, buka Thunder Client, buat request baru, lalu masukkan metode dan URL berikut. Hasil di bawah ini merupakan hasil uji HTTP aktual pada API lokal; ulangi request di Thunder Client untuk mendapatkan tangkapan layar hasil pengujian.

### 1. Mengambil semua buku

- **Method:** `GET`
- **URL:** `http://127.0.0.1:8000/api/buku/get-all`
- **Body:** tidak ada

Hasil pengujian: **HTTP 200 OK**.

```json
{
  "status": true,
  "data": []
}
```

Daftar kosong sesuai kondisi database saat pengujian.

### 2. Menambahkan buku

- **Method:** `POST`
- **URL:** `http://127.0.0.1:8000/api/buku/create`
- **Header:** `Content-Type: application/json`
- **Body (JSON):**

```json
{
  "isbn": "978-TEST-README-001",
  "nama_penulis": "Penulis Uji",
  "title": "Buku Uji README",
  "jumlah_eksamplar": 2
}
```

Hasil pengujian aktual: **HTTP 500 Internal Server Error**. Pesan respons menunjukkan bahwa tabel `buku` tidak memiliki kolom `nama_penulis`. Percobaan ini tidak menambahkan data; GET setelahnya tetap mengembalikan daftar kosong.

## Catatan hasil pengujian

Ada ketidaksesuaian antara controller, model, dan migrasi yang menyebabkan POST gagal:

- Controller memvalidasi serta menyimpan `nama_penulis`, tetapi kolom tersebut tidak dibuat pada migrasi `create_buku_table`.
- Controller menggunakan nama `jumlah_eksamplar`, sementara model dan migrasi menggunakan `jumlah_eksemplar`.

Route yang dapat dicoba sesuai konfigurasi saat ini hanya `GET /api/buku/get-all` dan `POST /api/buku/create`. Method `show`, `update`, dan `destroy` memang ada pada controller, tetapi belum didaftarkan sebagai route di `routes/api.php`.
