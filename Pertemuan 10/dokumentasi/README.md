# LAPORAN PRAKTIKUM PEMROGRAMAN BERBASIS OBJEK

| Informasi Praktikan | Keterangan |
| :--- | :--- |
| **Nama** | Rangga Prataya Setiono Putro |
| **NPM** | 4525210131 |
| **Kelas** | A |
| **Mata Kuliah** | Pemrograman Berbasis Objek (PBO) |
| **Pertemuan** | 10 — Exception Handling dan Pemrograman Defensif |
| **Tanggal** | 8 November 2026 |

---

## 1. Implementasi Java

**Penjelasan Kode:**
> Implementasi Java menerapkan *exception handling* dan pemrograman defensif pada sistem perpustakaan. Sebelum refactoring, `LibraryServiceKotor.java` memakai empat tingkat `if` bersarang dan hanya mengembalikan `false` saat peminjaman gagal. Setelah refactoring, `LibraryService.java` menggunakan *guard clause* dan melempar exception domain yang membawa informasi penyebab. Kelas `PerpustakaanService` menangani masukan konsol serta menampilkan pesan yang sesuai, sedangkan `Main.java` menyediakan menu dan mengekspor laporan menggunakan *try-with-resources*.

**Ringkasan Perbedaan Before dan After (Java):**

| Aspek | Before | After |
| :--- | :--- | :--- |
| Exception domain | Exception khusus belum menyimpan semua data penyebab | Exception memiliki atribut dan getter untuk data penyebab |
| Validasi peminjaman | Empat tingkat `if`; kegagalan hanya menghasilkan `false` | *Guard clause* melempar exception spesifik |
| Perubahan data | Hasil operasi tidak menjelaskan alasan gagal | Stok dan jumlah pinjaman berubah setelah seluruh pemeriksaan berhasil |
| Penanganan masukan | Kegagalan input tidak ditampilkan secara spesifik | Service konsol memvalidasi masukan dan menampilkan pesan kesalahan |
| Program utama | Belum ada menu aplikasi | `Main.java` menyediakan menu dan ekspor laporan |

### Perbandingan kode Before dan After (Java)

**Before — `LibraryServiceKotor.java`:**

```java
if (pinjaman.containsKey(idAnggota)) {
    if (stok.containsKey(isbn)) {
        if (stok.get(isbn) > 0) {
            if (pinjaman.get(idAnggota) < BATAS_PINJAM) {
                stok.merge(isbn, -1, Integer::sum);
                pinjaman.merge(idAnggota, 1, Integer::sum);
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

**After — `LibraryService.java`:**

```java
if (!pinjaman.containsKey(idAnggota)) {
    throw new AnggotaTidakDitemukanException(idAnggota);
}
if (!stok.containsKey(isbn)) {
    throw new BukuTidakDitemukanException(isbn);
}
if (stok.get(isbn) <= 0) {
    throw new BukuSedangDipinjamException(isbn, judul.get(isbn));
}
if (pinjaman.get(idAnggota) >= BATAS_PINJAM) {
    throw new BatasPinjamTerlampauiException(idAnggota, BATAS_PINJAM);
}

stok.merge(isbn, -1, Integer::sum);
pinjaman.merge(idAnggota, 1, Integer::sum);
return true;
```

Versi After memeriksa setiap kondisi gagal terlebih dahulu. Jika seluruh validasi lolos, stok buku dan jumlah pinjaman anggota baru diperbarui.

### 1.1. File: `PerpustakaanException.java`

> **Peran:** Kelas abstrak ini menjadi induk exception domain perpustakaan dan diturunkan dari `RuntimeException`. Dengan satu tipe induk, lapisan aplikasi dapat menangani berbagai kegagalan domain melalui satu blok `catch`.

**Cuplikan kode:**

```java
public abstract class PerpustakaanException extends RuntimeException {
    protected PerpustakaanException(String pesan) {
        super(pesan);
    }

    protected PerpustakaanException(String pesan, Throwable penyebab) {
        super(pesan, penyebab);
    }
}
```

### 1.2. File: exception turunan

Empat exception turunan membawa data yang dapat dipakai kembali oleh pemanggil, bukan hanya menyusun pesan teks.

| File | Data yang disimpan | Getter |
| :--- | :--- | :--- |
| `BukuTidakDitemukanException.java` | ISBN | `getIsbn()` |
| `AnggotaTidakDitemukanException.java` | ID anggota | `getIdAnggota()` |
| `BukuSedangDipinjamException.java` | ISBN dan judul buku | `getIsbn()`, `getJudul()` |
| `BatasPinjamTerlampauiException.java` | ID anggota dan batas pinjam | `getIdAnggota()`, `getBatas()` |

**Contoh — `BukuTidakDitemukanException.java`:**

```java
private final String isbn;

public BukuTidakDitemukanException(String isbn) {
    super("Buku dengan ISBN " + isbn + " tidak ditemukan");
    this.isbn = isbn;
}

public String getIsbn() {
    return this.isbn;
}
```

### 1.3. File: `PerpustakaanService.java`

> **Peran:** Service konsol meminta data anggota, buku, dan jumlah eksemplar. Input kosong dan jumlah eksemplar yang tidak valid ditolak. Saat peminjaman gagal karena aturan domain, satu blok `catch (PerpustakaanException e)` menampilkan pesan dan memeriksa tipe exception untuk menampilkan data spesifik.

**Cuplikan penanganan kegagalan domain:**

```java
} catch (PerpustakaanException e) {
    System.out.println("[Error Domain] " + e.getMessage());

    if (e instanceof BukuTidakDitemukanException ex) {
        System.out.println("ISBN bermasalah: " + ex.getIsbn());
    } else if (e instanceof AnggotaTidakDitemukanException ex) {
        System.out.println("Id Anggota bermasalah: " + ex.getIdAnggota());
    } else if (e instanceof BukuSedangDipinjamException ex) {
        System.out.println("-> Judul Buku: " + ex.getJudul()
                + " (ISBN: " + ex.getIsbn() + ")");
    } else if (e instanceof BatasPinjamTerlampauiException ex) {
        System.out.println("-> Batas Maksimum: " + ex.getBatas() + " buku");
    }
}
```

### 1.4. File: `Main.java`

> **Peran:** `Main.java` adalah titik masuk aplikasi. Menu menyediakan pilihan untuk menambah buku, mendaftarkan anggota, meminjam buku, atau keluar. Ketika aplikasi berakhir, daftar buku diekspor ke `laporan_buku.txt`.

**Cuplikan ekspor laporan:**

```java
try (PrintWriter writer = new PrintWriter(new FileWriter(namaFile))) {
    Map<String, String> daftarJudul = service.getSemuaJudul();

    for (Map.Entry<String, String> entry : daftarJudul.entrySet()) {
        String isbn = entry.getKey();
        String judul = entry.getValue();
        int stokSisa = service.sisaEksemplar(isbn);
        String status = (stokSisa > 0) ? "Tersedia" : "Tidak Tersedia";

        writer.printf("%-12s | %-35s | %-8d | %-15s%n",
                isbn, judul, stokSisa, status);
    }
}
```

*Try-with-resources* menutup berkas secara otomatis saat blok selesai, termasuk ketika terjadi exception.

**Cara menjalankan Java:**

```powershell
cd "Pertemuan 10\starter\java"
mvn test
mvn exec:java -Dexec.mainClass=id.ac.univpancasila.perpustakaan.Main
```

**Bukti verifikasi:** `mvn test` berhasil dijalankan pada proyek Java Pertemuan 10.

---

## 2. Implementasi PHP

**Penjelasan Kode:**
> Implementasi PHP juga memiliki dua versi layanan. `LibraryServiceKotor.php` menunjukkan peminjaman dengan `if` bersarang dan hasil `false`, sedangkan `LibraryService.php` memvalidasi prasyarat secara berurutan dan melempar exception domain. Exception PHP menyimpan data menggunakan *constructor property promotion* dan properti `readonly`. `main.php` menjalankan beberapa percobaan peminjaman dan menulis laporan dengan menutup berkas di blok `finally`.

**Ringkasan Perbedaan Before dan After (PHP):**

| Aspek | Before | After |
| :--- | :--- | :--- |
| Exception khusus | Data penyebab belum tersedia sebagai properti | Exception menyimpan data `readonly` dan menyediakan getter |
| Validasi peminjaman | Empat tingkat `if` dan `false` saat gagal | Pemeriksaan berurutan dan exception domain |
| Pesan kegagalan | Pemanggil tidak mengetahui alasan kegagalan | Pesan menyebut data seperti ISBN, judul, atau ID anggota |
| Ekspor laporan | Berkas perlu dikelola manual | Berkas ditutup di blok `finally` |

### Perbandingan kode Before dan After (PHP)

**Before — `LibraryServiceKotor.php`:**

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

**After — `LibraryService.php`:**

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
    throw new BatasPinjamTerlampauiException(
        $idAnggota,
        self::BATAS_PINJAM
    );
}

$this->stok[$isbn]--;
$this->pinjaman[$idAnggota]++;
```

### 2.1. File: `PerpustakaanException.php`

> **Peran:** Exception induk PHP diturunkan dari `RuntimeException`. PHP tidak membedakan checked dan unchecked exception seperti Java, sehingga dokumentasi `@throws` membantu pembaca memahami kegagalan yang mungkin terjadi.

```php
abstract class PerpustakaanException extends RuntimeException
{
}
```

### 2.2. File: exception turunan

Exception turunan berada di `src/Exception/`, mengikuti kapitalisasi namespace `Perpustakaan\Exception`.

| File | Data yang disimpan | Getter |
| :--- | :--- | :--- |
| `BukuTidakDitemukanException.php` | ISBN | `getIsbn()` |
| `AnggotaTidakDitemukanException.php` | ID anggota | `getIdAnggota()` |
| `BukuSedangDipinjamException.php` | ISBN dan judul buku | `getIsbn()`, `getJudul()` |
| `BatasPinjamTerlampauiException.php` | ID anggota dan batas pinjam | `getIdAnggota()`, `getBatas()` |

**Contoh — `BukuTidakDitemukanException.php`:**

```php
public function __construct(private readonly string $isbn)
{
    parent::__construct("Buku dengan ISBN {$isbn} tidak ditemukan.");
}

public function getIsbn(): string
{
    return $this->isbn;
}
```

### 2.3. File: `LibraryService.php`

> **Peran:** Service memvalidasi anggota, ISBN, ketersediaan eksemplar, dan batas pinjam. Kegagalan dilempar sebagai exception khusus. Nilai stok dan pinjaman diperbarui setelah seluruh pemeriksaan berhasil.

### 2.4. File: `main.php`

> **Peran:** Program membuat data contoh, mendaftarkan anggota, lalu menjalankan tujuh percobaan: peminjaman berhasil, stok buku habis, ISBN tidak ditemukan, anggota tidak terdaftar, beberapa peminjaman berhasil, dan batas pinjam tercapai. Kegagalan domain ditangani dengan `catch (PerpustakaanException $e)`.

**Cara menjalankan PHP:**

```powershell
cd "Pertemuan 10\starter\php"
composer install
php main.php
```

**Cuplikan keluaran teks:**

```text
Anggota A-001 meminjam ISBN '111' ...
[BERHASIL]
Anggota A-002 meminjam ISBN '111' ...
[GAGAL] Buku "Laskar Pelangi" (ISBN 111) sedang dipinjam.
Anggota A-002 meminjam ISBN '999' ...
[GAGAL] Buku dengan ISBN 999 tidak ditemukan.
```

Pada saat ekspor laporan, `main.php` menggunakan `try-catch-finally`; blok `finally` menutup file jika handle masih berupa resource.

**Verifikasi PHP:** Seluruh file PHP pada `src/` dan `main.php` lulus `php -l`. Autoload Composer juga berhasil memuat `BukuTidakDitemukanException` dari namespace `Perpustakaan\Exception`.

---

## 3. File: `skenario-uji.md`

> Berkas ini dimaksudkan sebagai daftar minimal sepuluh skenario kegagalan yang sudah dicoba. Kondisi saat README ini disusun, baru skenario pertama terisi sebagian; baris 2–10 dan dua pertanyaan refleksi masih perlu dilengkapi. Jawaban pilihan `RuntimeException` untuk pertanyaan kedua sudah tersedia.

| Status | Isi |
| :--- | :--- |
| Skenario pertama | ISBN tidak terdaftar; jenis exception sudah dicatat |
| Skenario 2–10 | Belum dilengkapi |
| Pertanyaan 1 | Belum dijawab |
| Pertanyaan 2 | Sudah dijawab: exception domain memakai `RuntimeException` |
| Pertanyaan 3 | Belum dijawab |

Lihat [skenario-uji.md](../skenario-uji.md) untuk melanjutkan daftar dan refleksi.

---

## 4. Kesimpulan

> Praktikum Pertemuan 10 menunjukkan manfaat exception domain yang membawa data dan penggunaan *guard clause* untuk membuat alur validasi lebih mudah dibaca. Dibandingkan versi *before* yang mengembalikan `false` tanpa alasan, versi *after* menyampaikan penyebab kegagalan secara spesifik dan baru mengubah stok setelah seluruh validasi lolos. Java menangani penutupan file dengan *try-with-resources*, sedangkan PHP menggunakan blok `finally`. Implementasi kode telah tersedia pada kedua bahasa, tetapi dokumen `skenario-uji.md` masih perlu dilengkapi dengan skenario dan refleksi yang diminta.
