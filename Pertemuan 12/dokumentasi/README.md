# LAPORAN PRAKTIKUM PEMROGRAMAN BERBASIS OBJEK

| Informasi Praktikan | Keterangan |
| :--- | :--- |
| **Nama** | Rangga Prataya Setiono Putro |
| **NPM** | 4525210131 |
| **Kelas** | A |
| **Mata Kuliah** | Pemrograman Berbasis Objek (PBO) |
| **Pertemuan** | 12 — Refactoring dengan SOLID dan Repository Pattern |
| **Tanggal** | 26 November 2026 |

---

## 1. Implementasi Java

**Penjelasan Kode:**
> Implementasi Java memisahkan penyimpanan buku dari aturan bisnis melalui **Repository Pattern**. `LibraryService` menerima `BookRepository` dan `AturanDenda` melalui constructor, sedangkan `Main` menjadi tempat untuk membuat dan merangkai dependensi tersebut. Perhitungan denda dibagi ke beberapa implementasi Strategy dan dipilih melalui `AturanDendaFactory`. Struktur ini membuat service tidak bergantung langsung pada penyimpanan konkret dan aturan denda dapat ditambahkan tanpa mengubah isi `LibraryService`.

**Ringkasan Perubahan Konsep (Java):**

| Aspek | Pola Sebelum Refactoring | Implementasi yang Ada |
| :--- | :--- | :--- |
| Penyimpanan | Logika layanan mengelola penyimpanan secara langsung | `LibraryService` bergantung pada interface `BookRepository` |
| Implementasi penyimpanan | Belum dipisahkan dari aturan bisnis | `InMemoryBookRepository` menangani penyimpanan berbasis memori |
| Aturan denda | Aturan dapat bercampur dengan logika layanan | `AturanDenda` memiliki implementasi Strategy dan factory |
| Perakitan objek | Dependensi berpotensi dibuat di dalam layanan | `Main` membuat repository dan aturan, lalu mengirimkannya melalui constructor |
| Pengujian | Layanan sulit diuji terpisah dari penyimpanan | Test dapat menggunakan repository memori atau repository palsu |

### Perbandingan kode Before dan After (Java)

**Before — service mengelola penyimpanan secara langsung:**

```java
private final Map<String, Integer> stok = new HashMap<>();
private final Map<String, String> judul = new HashMap<>();
private final Map<String, Integer> pinjaman = new HashMap<>();

// Data buku dan stok dimodifikasi langsung oleh LibraryService.
stok.merge(isbn, -1, Integer::sum);
```

**After — service menggunakan abstraksi repository yang diberikan dari luar:**

```java
private final BookRepository repo;
private final AturanDenda aturanDenda;

public LibraryService(BookRepository repo, AturanDenda aturanDenda) {
    this.repo = repo;
    this.aturanDenda = aturanDenda;
}

Buku buku = repo.cariByIsbn(isbn)
        .orElseThrow(() -> new BukuTidakDitemukanException(isbn));
repo.kurangiStok(buku);
```

Perubahan ini memindahkan tanggung jawab penyimpanan dari service ke implementasi repository dan memungkinkan dependensi diganti tanpa mengubah aturan peminjaman.

### 1.1. File: `BookRepository.java`

> **Peran:** Interface ini menetapkan operasi yang dibutuhkan layanan tanpa menentukan bagaimana data disimpan. Dengan kontrak ini, implementasi repository dapat diganti tanpa mengubah pemanggilnya.

**Cuplikan kode:**

```java
public interface BookRepository {
    void simpan(Buku buku);
    Optional<Buku> cariByIsbn(String isbn);
    List<Buku> cariSemua();
    void kurangiStok(Buku buku);
}
```

### 1.2. File: `InMemoryBookRepository.java`

> **Peran:** Kelas ini mengimplementasikan `BookRepository` menggunakan `LinkedHashMap`. Hasil `cariSemua()` dikembalikan sebagai list yang tidak dapat diubah dari luar. Implementasi ini digunakan untuk kebutuhan program dan sebagai dependency saat menguji `LibraryService`.

**Cuplikan kode:**

```java
private final Map<String, Buku> data = new LinkedHashMap<>();

@Override
public Optional<Buku> cariByIsbn(String isbn) {
    if (isbn == null) {
        return Optional.empty();
    }
    return Optional.ofNullable(data.get(isbn));
}
```

### 1.3. File: `LibraryService.java`

> **Peran:** `LibraryService` berisi aturan peminjaman, batas pinjam, dan operasi katalog. Repository dan aturan denda divalidasi lalu disimpan dari parameter constructor. Proses `pinjam()` memeriksa anggota, ketersediaan buku, dan batas pinjam sebelum mengurangi stok.

**Cuplikan dependency injection:**

```java
public LibraryService(BookRepository repo, AturanDenda aturanDenda) {
    if (repo == null) {
        throw new IllegalArgumentException("BookRepository tidak boleh null.");
    }
    if (aturanDenda == null) {
        throw new IllegalArgumentException("AturanDenda tidak boleh null.");
    }
    this.repo = repo;
    this.aturanDenda = aturanDenda;
}
```

**Cuplikan validasi peminjaman:**

```java
if (!pinjaman.containsKey(idAnggota)) {
    throw new AnggotaTidakDitemukanException(idAnggota);
}

Buku bukuDiPinjam = repo.cariByIsbn(isbn)
        .orElseThrow(() -> new BukuTidakDitemukanException(isbn));

if (!bukuDiPinjam.tersedia()) {
    throw new BukuSedangDipinjamException(isbn, bukuDiPinjam.getJudul());
}

if (pinjaman.get(idAnggota) >= BATAS_PINJAM) {
    throw new BatasPinjamTerlampauiException(idAnggota, BATAS_PINJAM);
}

repo.kurangiStok(bukuDiPinjam);
```

### 1.4. File: Strategy aturan denda

`AturanDenda.java` mendefinisikan operasi `hitung()` dan `nama()`. Kelas-kelas berikut memberikan variasi perhitungan:

| Implementasi | Aturan |
| :--- | :--- |
| `DendaMahasiswa.java` | Rp1.000 per hari |
| `DendaDosen.java` | Rp500 per hari |
| `DendaBebas.java` | Tidak dikenakan denda |
| `DendaAlumni.java` | Rp750 per hari |

Setiap aturan menghitung hari negatif sebagai nol, kecuali `DendaBebas` yang selalu mengembalikan nol.

### 1.5. File: `AturanDendaFactory.java`

> **Peran:** Factory memusatkan pemilihan implementasi denda berdasarkan jenis anggota. Jenis yang belum dikenal ditolak dengan `IllegalArgumentException`. Aturan alumni ditambahkan ke factory tanpa mengubah `LibraryService`.

**Cuplikan kode:**

```java
switch (jenisAnggota.trim().toLowerCase()) {
    case "mahasiswa":
        return new DendaMahasiswa();
    case "dosen":
        return new DendaDosen();
    case "kehormatan":
    case "bebas":
        return new DendaBebas();
    case "alumni":
        return new DendaAlumni();
    default:
        throw new IllegalArgumentException(
                "Jenis anggota tidak dikenal: " + jenisAnggota);
}
```

### 1.6. File: `Main.java`

> **Peran:** `Main` menjadi *composition root*: membuat repository, memilih strategi denda, dan menyuntikkan keduanya ke layanan. Program menyediakan menu untuk menambah buku, mendaftarkan anggota, meminjam buku, melihat laporan, dan keluar. Ketika program selesai, daftar buku ditulis ke `laporan_buku.txt`.

**Cuplikan perakitan objek:**

```java
BookRepository repo = new InMemoryBookRepository();
AturanDenda aturanDenda = AturanDendaFactory.untuk("mahasiswa");
LibraryService libService = new LibraryService(repo, aturanDenda);
```

### 1.7. Pengujian Java

`LibraryServiceTest.java` memeriksa peminjaman dengan repository memori, nilai denda untuk beberapa strategi, pemilihan strategi alumni, jenis anggota tidak dikenal, dan kegagalan dari repository palsu. `RepositoryTest.java` juga berisi pengujian repository generik dari sesi sebelumnya.

**Cara menjalankan pengujian:**

```powershell
cd "Pertemuan 12\starter\java"
mvn test
```

**Hasil pemeriksaan saat laporan dibuat:**

```text
COMPILATION ERROR
RepositoryTest.java membuat LibraryService tanpa argumen,
sedangkan constructor saat ini memerlukan BookRepository dan AturanDenda.
```

Jadi, test belum dapat dijalankan sampai pemanggilan constructor lama pada `RepositoryTest.java` disesuaikan.

---

## 2. Implementasi PHP

**Penjelasan Kode:**
> Berkas PHP di folder ini memperlihatkan dua kondisi. `LibraryServiceKotor.php` menjadi contoh sebelum refactoring: peminjaman menggunakan `if` bersarang dan hanya mengembalikan `false` jika gagal. `LibraryService.php` sudah memakai validasi berurutan dan exception domain. Interface Repository serta Strategy denda juga tersedia, tetapi keduanya belum digunakan oleh `LibraryService.php` maupun `main.php`. Dengan demikian, penerapan Repository Pattern dan dependency injection pada PHP belum terhubung end-to-end.

**Ringkasan Perbedaan Sebelum dan Implementasi Saat Ini (PHP):**

| Aspek | Sebelum (`LibraryServiceKotor.php`) | Implementasi yang Ada |
| :--- | :--- | :--- |
| Validasi peminjaman | Empat tingkat `if` bersarang | Pemeriksaan berurutan pada `LibraryService.php` |
| Kegagalan peminjaman | Mengembalikan `false` tanpa penyebab | Melempar exception domain yang sesuai |
| Penyimpanan | Array dikelola langsung oleh service | Interface dan repository memori tersedia, tetapi belum dipakai service |
| Aturan denda | Belum menjadi dependency layanan | Strategy dan factory tersedia, tetapi belum dirangkai dari `main.php` |
| Program utama | Belum menggunakan dependency injection | `main.php` masih membuat `LibraryService` tanpa argumen |

### Perbandingan kode Before dan After (PHP)

**Before — `LibraryServiceKotor.php` menggunakan kondisi bersarang dan hasil `false`:**

```php
if (array_key_exists($idAnggota, $this->pinjaman)) {
    if (array_key_exists($isbn, $this->stok)) {
        if ($this->stok[$isbn] > 0) {
            if ($this->pinjaman[$idAnggota] < self::BATAS_PINJAM) {
                $this->stok[$isbn]--;
                $this->pinjaman[$idAnggota]++;
                return true;
            }
            return false;
        }
        return false;
    }
    return false;
}
return false;
```

**After — `LibraryService.php` memeriksa kegagalan dan melempar exception domain:**

```php
if (!array_key_exists($idAnggota, $this->pinjaman)) {
    throw new AnggotaTidakDitemukanException($idAnggota);
}
if (!array_key_exists($isbn, $this->stok)) {
    throw new BukuTidakDitemukanException($isbn);
}
if ($this->stok[$isbn] <= 0) {
    throw new BukuSedangDipinjamException($isbn, $this->judul[$isbn]);
}
if ($this->pinjaman[$idAnggota] >= self::BATAS_PINJAM) {
    throw new BatasPinjamTerlampauiException($idAnggota, self::BATAS_PINJAM);
}

$this->stok[$isbn]--;
$this->pinjaman[$idAnggota]++;
```

Perubahan di atas memperjelas alasan kegagalan dan meratakan alur validasi. **Namun, ini belum merupakan After untuk Repository Pattern:** versi PHP saat ini masih mengelola data di array, dan repository serta strategi denda belum disuntikkan ke service.

### 2.1. File: `LibraryServiceKotor.php` *(sebelum refactoring)*

> **Peran:** File ini menunjukkan masalah yang menjadi bahan refactoring. Pemanggil hanya menerima nilai `false`, sehingga tidak dapat mengetahui apakah anggota tidak terdaftar, ISBN tidak ditemukan, stok habis, atau batas pinjam tercapai.

**Cuplikan kode:**

```php
if (array_key_exists($idAnggota, $this->pinjaman)) {
    if (array_key_exists($isbn, $this->stok)) {
        if ($this->stok[$isbn] > 0) {
            if ($this->pinjaman[$idAnggota] < self::BATAS_PINJAM) {
                $this->stok[$isbn]--;
                $this->pinjaman[$idAnggota]++;
                return true;
            } else {
                return false;
            }
        } else {
            return false;
        }
    } else {
        return false;
    }
} else {
    return false;
}
```

### 2.2. File: `LibraryService.php` *(versi saat ini)*

> **Perbedaan:** Versi ini memeriksa kondisi gagal satu per satu dan melempar exception yang menjelaskan penyebabnya. Namun, stok, judul, dan pinjaman masih disimpan langsung dalam array internal. Constructor belum menerima `BookRepository` atau `AturanDenda`.

**Cuplikan kode:**

```php
if (!array_key_exists($idAnggota, $this->pinjaman)) {
    throw new AnggotaTidakDitemukanException($idAnggota);
}

if (!array_key_exists($isbn, $this->stok)) {
    throw new BukuTidakDitemukanException($isbn);
}

if ($this->stok[$isbn] <= 0) {
    throw new BukuSedangDipinjamException($isbn, $this->judul[$isbn]);
}
```

### 2.3. File: `BookRepository.php` dan `InMemoryBookRepository.php`

`BookRepository.php` menetapkan kontrak `simpan`, `cariByIsbn`, `cariSemua`, dan `kurangiStok`. `InMemoryBookRepository.php` menyimpan objek `Buku` dalam array berdasarkan nomor induk. Keduanya menyiapkan lapisan penyimpanan, tetapi belum disuntikkan ke `LibraryService.php`.

**Cuplikan kontrak:**

```php
interface BookRepository
{
    public function simpan(Buku $buku): void;
    public function cariByIsbn(string $isbn): ?Buku;
    public function cariSemua(): array;
    public function kurangiStok(Buku $buku): void;
}
```

### 2.4. File: Strategy aturan denda PHP

`AturanDenda.php` mendefinisikan `hitung()` dan `nama()`. `DendaMahasiswa`, `DendaDosen`, `DendaBebas`, dan `DendaAlumni` mengimplementasikan variasi aturan tersebut. `AturanDendaFactory.php` memilih implementasi berdasarkan jenis anggota dan menolak jenis yang tidak dikenal.

> **Catatan integrasi:** `main.php` saat ini belum membuat strategi melalui factory dan belum mengirimkannya ke `LibraryService`. Nama namespace menggunakan `Perpustakaan\Denda`, sedangkan folder pada disk bernama `src/denda`; samakan kapitalisasi folder dan namespace bila proyek dijalankan pada sistem berkas yang peka huruf besar-kecil.

### 2.5. File: `main.php`

> **Peran saat ini:** Program memuat autoloader Composer dan menjalankan demo koleksi sesi sebelumnya. Demo melakukan simulasi peminjaman, menunjukkan buku tersedia, menggabungkan judul, menghitung jumlah buku per penulis, dan menulis `laporan_buku.txt`. File ini belum berfungsi sebagai composition root untuk Repository Pattern dan Strategy Pattern sesi 12.

**Cara menjalankan:**

```powershell
cd "Pertemuan 12\starter\php"
composer install
php main.php
```

Pada pemeriksaan di lingkungan ini, `composer install` sempat gagal saat
membuat autoloader PHPUnit karena direktori dependensi pengembangan tidak
lengkap. Setelah dependensi runtime dipulihkan, `php main.php` dapat berjalan.

**Cuplikan keluaran teks:**

```text
DEMO COLLECTIONS - PERTEMUAN 11
[OK] Peminjaman berhasil.
[!] Gagal: Buku "Laskar Pelangi" (ISBN 111) sedang dipinjam.

LAPORAN FUNGSIONAL KOLEKSI
1) Buku tersedia : Laskar Pelangi, Bumi Manusia
2) Judul digabung : Laskar Pelangi | Bumi Manusia

>> BERHASIL: Laporan buku beserta statusnya disimpan ke berkas 'laporan_buku.txt'.
```

Keluaran tersebut membuktikan demo yang ada dapat berjalan, tetapi belum membuktikan bahwa repository dan aturan denda sesi 12 telah dipakai oleh layanan.

---

## 3. Kesimpulan

> Praktikum Pertemuan 12 berfokus pada penerapan SOLID, Repository Pattern, Strategy Pattern, dan dependency injection manual. Pada Java, `LibraryService` sudah bergantung pada interface repository dan aturan denda, sementara `Main` merangkai implementasi konkretnya. Pengujian Java perlu diperbarui karena `RepositoryTest` masih menggunakan constructor lama. Pada PHP, refactoring exception sudah terlihat pada `LibraryService.php`, dan berkas repository serta strategi denda sudah tersedia; namun, service dan program utama belum menggunakannya. Integrasi PHP dan perbaikan test Java masih diperlukan agar kedua implementasi memenuhi tujuan praktikum secara konsisten.
