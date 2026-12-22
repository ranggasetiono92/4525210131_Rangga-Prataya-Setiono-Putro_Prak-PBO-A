<?php
namespace Perpustakaan\Service;

use Perpustakaan\Model\Buku;

class PerpustakaanService
{
    /** @var Buku[] */
    private array $buku = [];

    public function tambahKoleksi(Buku $buku): void
    {
        $this->buku[] = $buku;
    }

    public function cariKoleksi(string $nomorInduk): ?Buku
    {
        foreach ($this->buku as $item) {
            if ($item->getNomorInduk() === $nomorInduk) {
                return $item;
            }
        }
        return null;
    }

    public function pinjam(string $nomorAnggota, string $nomorInduk): void
    {
        echo "Anggota {$nomorAnggota} meminjam buku {$nomorInduk}\n";
    }

    public function kembalikan(string $nomorAnggota, string $nomorInduk): void
    {
        echo "Anggota: {$nomorAnggota} mengembalikan buku {$nomorInduk}\n";
    }

    public function tampilkanLaporanFungsional(LibraryService $libService): void
    {
        echo "\n=== LAPORAN FUNGSIONAL (PERTEMUAN 11) ===\n";
        echo "\n1. Daftar Buku Tersedia:\n";
        $tersedia = $libService->getBukuTersedia();
        if ($tersedia === []) {
            echo " (Tidak ada buku yang tersedia saat ini)\n";
        } else {
            foreach ($tersedia as $buku) {
                echo " - {$buku->getJudul()} oleh {$buku->getPenulis()}"
                    . " (Sisa: {$buku->getJumlahEksemplar()})\n";
            }
        }

        echo "\n2. Gabungan Semua Judul Buku:\n";
        $judul = $libService->getSemuaJudulDigabung();
        echo $judul === '' ? " (Belum ada judul buku di perpustakaan)\n" : " {$judul}\n";

        echo "\n3. Jumlah Buku per Penulis:\n";
        $perPenulis = $libService->getJumlahBukuPerPenulis();
        if ($perPenulis === []) {
            echo " (Data penulis kosong)\n";
        } else {
            foreach ($perPenulis as $penulis => $jumlah) {
                echo " - {$penulis}: {$jumlah} judul buku\n";
            }
        }
        echo "==========================================\n";
    }
}