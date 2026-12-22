# LAPORAN PRAKTIKUM PEMROGRAMAN BERBASIS OBJEK

| Informasi Praktikan | Keterangan |
| :--- | :--- |
| **Nama** | Rangga Prataya Setiono Putro |
| **NPM** | 4525210131 |
| **Kelas** | A |
| **Mata Kuliah** | Pemrograman Berbasis Objek (PBO) |
| **Pertemuan** | 13 — Menelusuri dan Memodifikasi Aplikasi Laravel |

---

## 1. Identitas Praktikan

| Keterangan | Detail |
| :--- | :--- |
| Nama | Rangga Prataya Setiono Putro |
| NPM | 4525210131 |
| Kelas | PBO-A |

Proyek Laravel yang digunakan berada pada folder `Pertemuan 13/starter/Perpustakaan`.

---

## 2. Panduan Instalasi

**Persyaratan:**

- PHP 8.3 atau lebih baru
- Composer
- SQLite
- Visual Studio Code
- Ekstensi Thunder Client atau Postman

**Langkah instalasi:**

```powershell
cd "Pertemuan 13\starter\Perpustakaan"
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Force database\database.sqlite
php artisan migrate --seed
```

Pastikan konfigurasi database pada berkas `.env` menggunakan SQLite:

```dotenv
DB_CONNECTION=sqlite
```

> Seeder bawaan saat ini membuat pengguna uji, bukan data buku. Karena itu, database baru dapat memiliki daftar buku yang kosong.

---

## 3. Panduan Menjalankan Laravel

Jalankan server Laravel dari folder proyek:

```powershell
cd "Pertemuan 13\starter\Perpustakaan"
php artisan serve --host=127.0.0.1 --port=8000
```

Server dapat diakses pada alamat:

```text
http://127.0.0.1:8000
```

Untuk memeriksa route yang terdaftar, gunakan terminal kedua:

```powershell
php artisan route:list --path=buku
```

Hasil route yang terdaftar:

```text
POST api/buku/create
GET|HEAD api/buku/get-all
```

---

## 4. Tangkapan Layar Route API

Route API berada pada berkas `routes/api.php` dan berisi dua endpoint berikut:

```php
Route::get('/buku/get-all', [BukuController::class, 'index']);
Route::post('/buku/create', [BukuController::class, 'store']);
```

### Screenshot isi `routes/api.php`

```text
[Tempel tangkapan layar routes/api.php di sini]
```

**Kode sumber route yang sesuai untuk screenshot:**

```php
<?php

use App\Http\Controllers\BukuController;
use Illuminate\Support\Facades\Route;

Route::get('/buku/get-all', [BukuController::class, 'index']);
Route::post('/buku/create', [BukuController::class, 'store']);
```

Cuplikan di atas menunjukkan bahwa route `GET` diproses oleh method `index()` dan route `POST` diproses oleh method `store()` pada `BukuController`.

---

## 5. Percobaan API Per Route

Pengujian dilakukan pada server lokal `http://127.0.0.1:8000` menggunakan Thunder Client atau Postman.

### 5.1. Route GET — Mengambil Semua Buku

| Informasi | Keterangan |
| :--- | :--- |
| Method | `GET` |
| URL | `http://127.0.0.1:8000/api/buku/get-all` |
| Header | Tidak diperlukan |
| Body | Tidak ada |

**Hasil yang diharapkan:**

- Status: `200 OK`
- HTTP method: `GET`

```json
{
  "status": true,
  "data": []
}
```

Data kosong dapat muncul jika tabel `buku` belum memiliki data.

**Screenshot percobaan GET:**

```text
[Tempel tangkapan layar Thunder Client/Postman untuk GET /api/buku/get-all di sini]
```

---

### 5.2. Route POST — Menambahkan Buku

| Informasi | Keterangan |
| :--- | :--- |
| Method | `POST` |
| URL | `http://127.0.0.1:8000/api/buku/create` |
| Header | `Content-Type: application/json` |

**Body JSON yang dikirim:**

```json
{
  "isbn": "978-TEST-README-001",
  "nama_penulis": "Penulis Uji",
  "title": "Buku Uji README",
  "jumlah_eksamplar": 2
}
```

**Hasil percobaan saat konfigurasi saat ini dijalankan:**

- Status: `500 Internal Server Error`
- Request tidak berhasil menyimpan data

Terdapat ketidaksesuaian skema dan data request:

| Bagian | Nilai yang digunakan |
| :--- | :--- |
| Controller | `nama_penulis` |
| Model | `nama_penulis`, tetapi fillable menggunakan `jumlah_eksemplar` |
| Migrasi | Tidak membuat kolom `nama_penulis` |
| Migrasi | Membuat kolom `jumlah_eksemplar` |
| Request POST | Mengirim `jumlah_eksamplar` |

Akibatnya, proses penyimpanan dapat gagal karena tabel `buku` tidak memiliki kolom `nama_penulis` atau format nama jumlah eksemplar tidak sesuai.

**Screenshot percobaan POST:**

```text
[Tempel tangkapan layar Thunder Client/Postman untuk POST /api/buku/create di sini]
```

---

## 6. Catatan Ketidaksesuaian Proyek

Hasil percobaan menunjukkan bahwa route sudah terdaftar dan endpoint GET dapat diakses, tetapi endpoint POST belum konsisten antara:

1. `BukuController.php`
2. `Buku.php`
3. Migrasi tabel `buku`
4. Data JSON pada Thunder Client atau Postman

Nama field yang sebaiknya diselaraskan adalah:

```text
isbn
nama_penulis
title
jumlah_eksemplar
```

Setelah seluruh field diselaraskan dan migrasi diperbarui, jalankan kembali:

```powershell
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=8000
```
