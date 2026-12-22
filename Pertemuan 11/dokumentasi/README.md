# LAPORAN PRAKTIKUM PEMROGRAMAN BERBASIS OBJEK

| Informasi Praktikan | Keterangan |
| :--- | :--- |
| **Nama** | Rangga Prataya Setiono Putro |
| **NPM** | 4525210131 |
| **Kelas** | A |
| **Mata Kuliah** | Pemrograman Berbasis Objek (PBO) |
| **Pertemuan** | 11 — Collections, Generics, dan Unit Test Pertama |
| **Tanggal** | 26 November 2026 |

---

## 1. Implementasi Java

**Penjelasan Kode:**
> Implementasi Java menggunakan `Repository<T>` sebagai penyimpanan generik berbasis `LinkedHashMap`. Repository menerima fungsi untuk mengambil kunci dari setiap objek, sehingga operasi simpan, cari, hapus, dan daftar item dapat digunakan kembali. `LibraryService` menggunakan `Repository<Buku>` untuk katalog, sedangkan operasi stream digunakan untuk membuat laporan koleksi.

**Ringkasan Perubahan Konsep (Java):**

| Aspek | Pola Sebelum Refactoring | Implementasi yang Ada |
| :--- | :--- | :--- |
| Penyimpanan | Koleksi dikelola langsung oleh layanan atau dibuat khusus untuk satu jenis data | `Repository<T>` dapat menyimpan berbagai jenis objek |
| Kunci data | Pengambilan kunci ditentukan di operasi layanan | Fungsi `Function<T, String>` diberikan saat repository dibuat |
| Pencarian | Hasil kosong perlu ditangani dengan nilai khusus | `cariById()` mengembalikan `Optional<T>` |
| Daftar item | Koleksi internal berisiko dimodifikasi pemanggil | `cariSemua()` mengembalikan salinan yang tidak dapat diubah |
| Laporan | Data diperiksa satu per satu secara manual | Stream digunakan untuk filter, penggabungan, dan pengelompokan |
| Pengujian | Perilaku penyimpanan dan layanan belum diuji bersama | JUnit menguji repository generik serta alur layanan perpustakaan |

### Perbandingan kode Before dan After (Java)

**Before — penyimpanan khusus yang dikelola langsung:**

```java
Map<String, Buku> dataBuku = new HashMap<>();
dataBuku.put(buku.getNomorInduk(), buku);
Buku ditemukan = dataBuku.get(isbn);
```

**After — repository generik menerima fungsi pengambil kunci:**

```java
Repository<Buku> bukuRepository =
        new Repository<>(Buku::getNomorInduk);

bukuRepository.simpan(buku);
Optional<Buku> ditemukan = bukuRepository.cariById(isbn);
```

Dengan repository generik, operasi penyimpanan dapat digunakan kembali tanpa mengikat implementasinya pada kelas `Buku`.

### 1.1. File: `Buku.java`

> **Peran:** Model buku menyimpan nomor induk, judul, penulis, jumlah eksemplar, dan daftar bab. Jumlah eksemplar tidak boleh negatif, stok tidak dapat dikurangi ketika habis, dan `getBab()` mengembalikan salinan yang tidak dapat dimodifikasi.

**Cuplikan pengamanan stok:**

```java
public void kurangiStok() {
    if (!tersedia()) {
        throw new IllegalStateException(
                "Gagal mengurangi stok: stok eksemplar sudah 0.");
    }
    jumlahEksemplar--;
}
```

### 1.2. File: `Repository.java`

> **Peran:** Kelas generik ini menyimpan objek berdasarkan kunci string yang diambil dari fungsi `pengambilKunci`. Kunci duplikat menggantikan item sebelumnya, pencarian menggunakan `Optional`, dan daftar hasil tidak membocorkan koleksi internal.

**Cuplikan kode:**

```java
public class Repository<T> {
    private final Map<String, T> data = new LinkedHashMap<>();
    private final Function<T, String> pengambilKunci;

    public Repository(Function<T, String> pengambilKunci) {
        this.pengambilKunci = Objects.requireNonNull(pengambilKunci);
    }

    public Optional<T> cariById(String id) {
        return Optional.ofNullable(data.get(id));
    }

    public List<T> cariSemua() {
        return List.copyOf(data.values());
    }
}
```

### 1.3. File: `LibraryService.java`

> **Peran:** Layanan perpustakaan menyimpan katalog dengan `Repository<Buku>`, mendaftarkan anggota, dan menerapkan aturan peminjaman. Proses pinjam memvalidasi anggota, keberadaan buku, ketersediaan stok, dan batas pinjam sebelum mengurangi stok.

**Cuplikan pencarian dan validasi:**

```java
Buku buku = bukuRepository.cariById(isbn)
        .orElseThrow(() -> new BukuTidakDitemukanException(isbn));

if (!buku.tersedia()) {
    throw new BukuSedangDipinjamException(isbn, buku.getJudul());
}
if (pinjaman.get(idAnggota) >= BATAS_PINJAM) {
    throw new BatasPinjamTerlampauiException(idAnggota, BATAS_PINJAM);
}

buku.kurangiStok();
pinjaman.merge(idAnggota, 1, Integer::sum);
```

### 1.4. Operasi laporan fungsional

`LibraryService` menggunakan Stream API untuk mendapatkan buku yang tersedia, menggabungkan seluruh judul, dan menghitung jumlah judul per penulis.

```java
public List<Buku> getBukuTersedia() {
    return bukuRepository.cariSemua().stream()
            .filter(Buku::tersedia)
            .collect(Collectors.toList());
}

public Map<String, Long> getJumlahBukuPerPenulis() {
    return bukuRepository.cariSemua().stream()
            .collect(Collectors.groupingBy(
                    Buku::getPenulis, Collectors.counting()));
}
```

### 1.5. File: exception dan `PerpustakaanService.java`

Exception domain memisahkan penyebab kegagalan peminjaman: anggota tidak ditemukan, buku tidak ditemukan, stok habis, dan batas pinjam tercapai. `PerpustakaanService` menangani interaksi menu serta menampilkan laporan fungsional.

### 1.6. File: `Main.java`

> **Peran:** `Main` menjalankan menu terminal untuk menambah buku, mendaftarkan anggota, meminjam buku, dan melihat laporan. Saat pengguna memilih keluar, data katalog diekspor ke `laporan_buku.txt`.

**Cara menjalankan pengujian Java:**

```powershell
cd "Pertemuan 11\11-collections-generics-dan-unit-test-pertama\starter\java"
mvn test
```

`pom.xml` mengatur target Java 25. Pastikan JDK dan Maven yang sesuai sudah tersedia.

### 1.7. Pengujian Java

`RepositoryTest.java` menguji simpan dan cari, hasil pencarian kosong, penghapusan, repository kosong, koleksi yang tidak dapat dimodifikasi, serta perilaku kunci duplikat. `LibraryServiceTest.java` menguji exception untuk ISBN yang tidak ditemukan dan anggota yang belum terdaftar, serta hasil laporan fungsional.

**Hasil pemeriksaan saat laporan dibuat:**

```text
mvn test
BUILD SUCCESS
```

---

## 2. Implementasi PHP

**Penjelasan Kode:**
> Implementasi PHP memisahkan koleksi buku ke dalam `KoleksiBuku` dan menggunakan koleksi tersebut dari `LibraryService`. Operasi filter, map, penjumlahan, dan pengelompokan tersedia pada koleksi. `LibraryServiceKotor.php` dipertahankan sebagai contoh sebelum refactoring, sedangkan `LibraryService.php` memakai exception domain untuk menjelaskan kegagalan peminjaman.

**Ringkasan Perubahan Konsep (PHP):**

| Aspek | Sebelum (`LibraryServiceKotor.php`) | Implementasi yang Ada |
| :--- | :--- | :--- |
| Penyimpanan | Stok, judul, dan pinjaman disimpan dalam array langsung di layanan | Katalog buku dikelola melalui `KoleksiBuku` |
| Peminjaman gagal | Mengembalikan `false` tanpa menjelaskan penyebab | Melempar exception domain yang sesuai |
| Operasi koleksi | Data diperiksa atau diolah langsung | Koleksi menyediakan `filter`, `map`, `jumlahkan`, dan `kelompokkan` |
| Laporan | Belum ada laporan koleksi fungsional | Layanan menampilkan buku tersedia, gabungan judul, dan jumlah per penulis |
| Pengujian | Belum ada test koleksi | PHPUnit menguji operasi koleksi dan kasus ISBN yang tidak ditemukan |

### Perbandingan kode Before dan After (PHP)

**Before — kondisi bersarang dan hasil `false`:**

```php
if (array_key_exists($idAnggota, $this->pinjaman)) {
    if (array_key_exists($isbn, $this->stok)) {
        if ($this->stok[$isbn] > 0) {
            // Proses pinjam
            return true;
        }
        return false;
    }
    return false;
}
return false;
```

**After — validasi eksplisit dan exception domain:**

```php
if (!array_key_exists($idAnggota, $this->pinjaman)) {
    throw new AnggotaTidakDitemukanException($idAnggota);
}

$buku = $this->koleksiBuku->cariByIsbn($isbn);
if ($buku === null) {
    throw new BukuTidakDitemukanException($isbn);
}

if (!$buku->tersedia()) {
    throw new BukuSedangDipinjamException($isbn, $buku->getJudul());
}
```

Alur yang lebih datar membuat alasan kegagalan dapat ditangani secara spesifik dan koleksi katalog dapat digunakan untuk operasi laporan.

### 2.1. File: `LibraryServiceKotor.php` *(sebelum refactoring)*

> **Peran:** File contoh ini menunjukkan pengelolaan array dan kondisi `if` bersarang. Pemanggil hanya menerima `true` atau `false`, sehingga tidak dapat membedakan anggota yang tidak terdaftar, ISBN yang tidak ditemukan, stok habis, atau batas pinjam.

### 2.2. File: `KoleksiBuku.php`

> **Peran:** Kelas repository PHP menyimpan objek buku berdasarkan nomor induk, menyediakan pencarian dan daftar item, serta mendukung operasi koleksi. Implementasinya berada di namespace `Perpustakaan\Repository`.

| Operasi | Kegunaan |
| :--- | :--- |
| `simpan()` | Menyimpan atau mengganti buku berdasarkan nomor induk |
| `cariByIsbn()` | Mencari buku dan mengembalikan `null` bila tidak ditemukan |
| `filter()` | Membentuk koleksi baru berdasarkan predikat |
| `map()` | Mengubah koleksi menjadi daftar hasil |
| `jumlahkan()` | Menjumlahkan nilai dari setiap buku |
| `kelompokkan()` | Mengelompokkan buku berdasarkan kunci |

### 2.3. File: `LibraryService.php`

> **Peran:** Layanan mengatur katalog dan peminjaman melalui `KoleksiBuku`. Saat penambahan ISBN yang sama, stok buku ditambah. Layanan juga menyediakan data untuk laporan fungsional dan menjaga agar stok tidak berkurang di bawah nol.

### 2.4. File: `Buku.php` dan exception domain

`Buku.php` menyimpan nomor induk, judul, penulis, stok, dan daftar bab. Nilai stok negatif ditolak dan `kurangiStok()` melempar `LogicException` jika stok sudah habis. Exception peminjaman ditempatkan pada `src/Exception` agar sesuai dengan namespace PSR-4 `Perpustakaan\Exception`.

### 2.5. File: `PerpustakaanService.php` dan `main.php`

`PerpustakaanService.php` menampilkan tiga laporan: buku yang tersedia, gabungan judul, dan jumlah judul per penulis. `main.php` menjalankan demonstrasi peminjaman untuk kondisi berhasil maupun gagal, menampilkan laporan, lalu mengekspor status stok buku ke `laporan_buku.txt`.

**Cara menjalankan program dan pengujian PHP:**

```powershell
cd "Pertemuan 11\11-collections-generics-dan-unit-test-pertama\starter\php"
composer install
php main.php
.\vendor\bin\phpunit tests
```

Composer memerlukan PHP `^8.2.4`; `composer.json` juga mencantumkan Carbon dan PHPUnit sebagai dependensi.

> **Catatan kompatibilitas:** `LibraryServiceKotor.php` menggunakan typed class constant yang memerlukan PHP 8.3 atau lebih baru. Untuk memeriksa seluruh file PHP, gunakan PHP 8.3+ atau sesuaikan sintaks pada file contoh tersebut.

### 2.6. Pengujian PHP

`KoleksiBukuTest.php` menguji pencarian buku, koleksi kosong, filter, map, penjumlahan, penggantian data dengan ISBN yang sama, dan exception saat meminjam ISBN yang tidak ditemukan.

**Hasil pemeriksaan saat laporan dibuat:**

```text
PHP syntax checks: passed (18 files)
Runtime smoke checks: passed
PHPUnit: belum dijalankan; composer install gagal mengekstrak arsip
```

Saat dependensi Composer tersedia, jalankan kembali `composer install` lalu PHPUnit dengan perintah di atas.

---

## 3. Kesimpulan

> Praktikum Pertemuan 11 memperkenalkan Collections, Generics, operasi fungsional, dan unit test. Pada Java, `Repository<T>` menyediakan penyimpanan generik dengan kunci yang dapat ditentukan, sementara Stream API membantu membentuk laporan. Pada PHP, `KoleksiBuku` mengelola koleksi buku dan menyediakan operasi filter, map, penjumlahan, serta pengelompokan. Kedua implementasi menjaga aturan stok dan melaporkan kegagalan peminjaman menggunakan exception domain. Pengujian Java berhasil dijalankan; PHPUnit PHP perlu dijalankan setelah instalasi dependensi berhasil.
