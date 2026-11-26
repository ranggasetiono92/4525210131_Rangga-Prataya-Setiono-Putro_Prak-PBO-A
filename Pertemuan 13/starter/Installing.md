# Langkah-Langkah Install Laravel
Alat dan bahan
- PHP ^8.3 atau lebih
- compser
- MySql/sqlite (Jika pakai Mysql selalu aktifkan terlebih dahulu pada Laragon atau xampp)
- Laravel 13
## 1. Penginstalan Laravel dari projek KOSONG
### 1.1 Penginstalan Laravel installer secara global
```bash
composer global require laravel/installer
```
Catatan: Jalankan hanya satukali saja, karena sifatnya untuk menginstal dependency laravel ke dalam device jadi tidak perlu di install berulang kali.

### 1. 2 Pembuatan project laravel
```bash
laravel new PerpustakaanUnivPancasilaApp
```

catatan: <br>
1. starterkit: none
2. Testing framework PHPUnit


### 1.3 Menjalankan projek Laravel
```bash
cd PerpustakaanUnivPancasilaApp
```
Pada tahap ini sesuaikan file konfigurasi pada file .env dengan konfigurasi anda masing-masing. Perubahan yang harus dilakukan mencangkup:
1. APP_NAME
2. APP_URL
3. DB_CONNECTION (disesuaikan dengan database yg kalian pakai)
4. DB_### (DIhapus tanda # pada file .env dan disesuaikan dengan konfigurasi database kalian)
```bash
php artisan migrate
php artisan serve
```

## 2. Penginstalan Laravel dari projek yang sudah ada
### 2.1 Langkah-langkah
```bash
cd Perpustakaan
composer install
```
### 2.2 Penyesuaian Konfigurasi .env
```bash
cp .env.example .env
php artisan key:generate
```
Catatan: Lakukan konfigurasi ulang pada .env seperti pada subbab <b>1.2</b>
### 2.3 Jalankan Aplikasi laravel
```bash
php artisan migrate
php artisan serve
```
## 3. Hal-hal yang perlu diperhatikan
- file <b>.env</b> tidak boleh di push ke github, konfigurasi ini hanya boleh berada pada device anda masing-masing
- folder <b>vendor</b> tidak boleh dipush ke github karena berisi file-file dependency yang diperlukan oleh laravel sehingga size filenya akan berukuran sangat besar
- Jika memakai dependency node js, folder <b>node_modules</b> juga tidak boleh di push ke github.