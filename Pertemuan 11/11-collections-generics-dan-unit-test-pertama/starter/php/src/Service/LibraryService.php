<?php
namespace Perpustakaan\Service;

use Perpustakaan\Model\Buku;
use Perpustakaan\Repository\KoleksiBuku;
use Perpustakaan\Exception\AnggotaTidakDitemukanException;
use Perpustakaan\Exception\BukuTidakDitemukanException;
use Perpustakaan\Exception\BukuSedangDipinjamException;
use Perpustakaan\Exception\BatasPinjamTerlampauiException;

final class LibraryService
{
    public const BATAS_PINJAM = 3;

    private KoleksiBuku $koleksiBuku;
    /** @var array<string,int> */
    private array $pinjaman = [];

    public function __construct()
    {
        $this->koleksiBuku = new KoleksiBuku();
    }

    public function tambahBuku(
        string $isbn,
        string $judulBuku,
        string $penulis,
        int $eksemplar
    ): void
    {
        if ($eksemplar < 0) {
            throw new \InvalidArgumentException('Jumlah eksemplar tidak boleh negatif.');
        }

        $bukuLama = $this->koleksiBuku->cariByIsbn($isbn);
        if ($bukuLama !== null) {
            for ($i = 0; $i < $eksemplar; $i++) {
                $bukuLama->tambahStok();
            }
            return;
        }

        $this->koleksiBuku->simpan(new Buku($isbn, $judulBuku, $penulis, $eksemplar));
    }

    public function daftarkanAnggota(string $idAnggota): void
    {
        $this->pinjaman[$idAnggota] ??= 0;
    }

    /**
     * @throws AnggotaTidakDitemukanException jika anggota belum terdaftar
     * @throws BukuTidakDitemukanException    jika ISBN tidak ada di katalog
     * @throws BukuSedangDipinjamException    jika tidak ada eksemplar tersisa
     * @throws BatasPinjamTerlampauiException jika anggota sudah mencapai batas
     */
    public function pinjam(string $idAnggota, string $isbn): void
    {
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

        if ($this->pinjaman[$idAnggota] >= self::BATAS_PINJAM) {
            throw new BatasPinjamTerlampauiException($idAnggota, self::BATAS_PINJAM);
        }

        $buku->kurangiStok();
        $this->pinjaman[$idAnggota]++;
    }

    public function sisaEksemplar(string $isbn): int
    {
        return $this->koleksiBuku->cariByIsbn($isbn)?->getJumlahEksemplar() ?? 0;
    }

    public function getSemuaJudul(): array
    {
        $judul = [];
        foreach ($this->koleksiBuku->semua() as $buku) {
            $judul[$buku->getNomorInduk()] = $buku->getJudul();
        }
        return $judul;
    }

    /** @return Buku[] */
    public function getBukuTersedia(): array
    {
        return $this->koleksiBuku
            ->filter(static fn(Buku $buku): bool => $buku->tersedia())
            ->semua();
    }

    public function getSemuaJudulDigabung(): string
    {
        return implode(', ', $this->koleksiBuku->map(
            static fn(Buku $buku): string => $buku->getJudul()
        ));
    }

    /** @return array<string,int> */
    public function getJumlahBukuPerPenulis(): array
    {
        $jumlah = [];
        foreach ($this->koleksiBuku->kelompokkan(
            static fn(Buku $buku): string => $buku->getPenulis()
        ) as $penulis => $buku) {
            $jumlah[$penulis] = count($buku);
        }
        return $jumlah;
    }
}
