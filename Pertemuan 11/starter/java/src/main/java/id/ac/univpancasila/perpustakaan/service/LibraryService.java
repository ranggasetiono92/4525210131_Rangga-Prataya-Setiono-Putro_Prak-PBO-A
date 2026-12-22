package id.ac.univpancasila.perpustakaan.service;

import id.ac.univpancasila.perpustakaan.exception.AnggotaTidakDitemukanException;
import id.ac.univpancasila.perpustakaan.exception.BatasPinjamTerlampauiException;
import id.ac.univpancasila.perpustakaan.exception.BukuSedangDipinjamException;
import id.ac.univpancasila.perpustakaan.exception.BukuTidakDitemukanException;
import id.ac.univpancasila.perpustakaan.model.Buku;
import id.ac.univpancasila.perpustakaan.repository.Repository;

import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Optional;
import java.util.stream.Collectors;

public class LibraryService {
    public static final int BATAS_PINJAM = 3;

    private final Repository<Buku> bukuRepository =
            new Repository<>(Buku::getNomorInduk);
    private final Map<String, Integer> pinjaman = new HashMap<>();

    public void tambahBuku(String isbn, String judulBuku, String penulis, int eksemplar) {
        if (eksemplar < 0) {
            throw new IllegalArgumentException("Jumlah eksemplar tidak boleh negatif.");
        }

        Optional<Buku> bukuOpt = bukuRepository.cariById(isbn);
        if (bukuOpt.isPresent()) {
            Buku bukuLama = bukuOpt.get();
            for (int i = 0; i < eksemplar; i++) {
                bukuLama.tambahStok();
            }
            return;
        }

        bukuRepository.simpan(new Buku(isbn, judulBuku, penulis, eksemplar));
    }

    public void daftarkanAnggota(String idAnggota) {
        pinjaman.putIfAbsent(idAnggota, 0);
    }

    public boolean pinjam(String idAnggota, String isbn) {
        if (!pinjaman.containsKey(idAnggota)) {
            throw new AnggotaTidakDitemukanException(idAnggota);
        }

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
        return true;
    }

    public int sisaEksemplar(String isbn) {
        return bukuRepository.cariById(isbn)
                .map(Buku::getJumlahEksemplar)
                .orElse(0);
    }

    public String judulDari(String isbn) {
        return bukuRepository.cariById(isbn)
                .map(Buku::getJudul)
                .orElse(null);
    }

    public Map<String, String> getSemuaJudul() {
        Map<String, String> semuaJudul = new HashMap<>();
        for (Buku buku : bukuRepository.cariSemua()) {
            semuaJudul.put(buku.getNomorInduk(), buku.getJudul());
        }
        return semuaJudul;
    }

    public List<Buku> getBukuTersedia() {
        return bukuRepository.cariSemua().stream()
                .filter(Buku::tersedia)
                .collect(Collectors.toList());
    }

    public String getSemuaJudulDigabung() {
        return bukuRepository.cariSemua().stream()
                .map(Buku::getJudul)
                .collect(Collectors.joining(", "));
    }

    public Map<String, Long> getJumlahBukuPerPenulis() {
        return bukuRepository.cariSemua().stream()
                .collect(Collectors.groupingBy(Buku::getPenulis, Collectors.counting()));
    }
}
