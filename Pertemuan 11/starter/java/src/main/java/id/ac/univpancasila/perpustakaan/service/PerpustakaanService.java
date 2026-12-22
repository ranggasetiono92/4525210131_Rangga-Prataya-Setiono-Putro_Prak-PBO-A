package id.ac.univpancasila.perpustakaan.service;

import id.ac.univpancasila.perpustakaan.exception.AnggotaTidakDitemukanException;
import id.ac.univpancasila.perpustakaan.exception.BatasPinjamTerlampauiException;
import id.ac.univpancasila.perpustakaan.exception.BukuSedangDipinjamException;
import id.ac.univpancasila.perpustakaan.exception.BukuTidakDitemukanException;
import id.ac.univpancasila.perpustakaan.exception.PerpustakaanException;
import id.ac.univpancasila.perpustakaan.model.Buku;

import java.util.Scanner;

public class PerpustakaanService {
    public static void tambahAnggota(LibraryService service, Scanner scanner) {
        System.out.print("Masukkan ID Anggota: ");
        String idAnggota = scanner.nextLine().trim();
        if (idAnggota.isEmpty()) {
            System.out.println("[Gagal] ID anggota tidak boleh kosong.");
            return;
        }

        service.daftarkanAnggota(idAnggota);
        System.out.println(">> BERHASIL: Anggota '" + idAnggota + "' telah terdaftar.");
    }

    public static void tambahBuku(LibraryService service, Scanner scanner) {
        System.out.print("Masukkan ISBN Buku: ");
        String isbn = scanner.nextLine().trim();
        if (isbn.isEmpty()) {
            System.out.println("[Gagal] ISBN tidak boleh kosong.");
            return;
        }

        System.out.print("Masukkan Judul Buku: ");
        String judul = scanner.nextLine().trim();
        if (judul.isEmpty()) {
            System.out.println("[Gagal] Judul buku tidak boleh kosong.");
            return;
        }

        System.out.print("Masukkan Penulis Buku: ");
        String penulis = scanner.nextLine().trim();
        if (penulis.isEmpty()) {
            penulis = "Tidak Diketahui";
        }

        System.out.print("Masukkan Jumlah Eksemplar: ");
        try {
            int eksemplar = Integer.parseInt(scanner.nextLine().trim());
            if (eksemplar <= 0) {
                System.out.println("[Gagal] Jumlah eksemplar harus lebih dari 0.");
                return;
            }

            service.tambahBuku(isbn, judul, penulis, eksemplar);
            System.out.println(">> BERHASIL: Buku '" + judul + "' ditambahkan.");
        } catch (NumberFormatException e) {
            System.out.println("[Error Input] Jumlah eksemplar harus berupa angka.");
        }
    }

    public static void pinjamBuku(LibraryService service, Scanner scanner) {
        while (true) {
            System.out.print("Masukkan ID Anggota (ketik 'exit' untuk kembali): ");
            String idAnggota = scanner.nextLine().trim();
            if (idAnggota.equalsIgnoreCase("exit")) {
                return;
            }
            if (idAnggota.isEmpty()) {
                System.out.println("[Peringatan] ID anggota tidak boleh kosong.");
                continue;
            }

            System.out.print("Masukkan ISBN Buku: ");
            String isbn = scanner.nextLine().trim();
            try {
                service.pinjam(idAnggota, isbn);
                System.out.println("Peminjaman berhasil.");
            } catch (PerpustakaanException e) {
                System.out.println("[Error Domain] " + e.getMessage());
                if (e instanceof BukuTidakDitemukanException ex) {
                    System.out.println("ISBN bermasalah: " + ex.getIsbn());
                } else if (e instanceof AnggotaTidakDitemukanException ex) {
                    System.out.println("ID anggota bermasalah: " + ex.getIdAnggota());
                } else if (e instanceof BukuSedangDipinjamException ex) {
                    System.out.println("Judul buku: " + ex.getJudul()
                            + " (ISBN: " + ex.getIsbn() + ")");
                } else if (e instanceof BatasPinjamTerlampauiException ex) {
                    System.out.println("Batas maksimum: " + ex.getBatas() + " buku");
                }
            }
        }
    }

    public static void tampilkanLaporanFungsional(LibraryService service) {
        System.out.println("\n=== LAPORAN FUNGSIONAL (PERTEMUAN 11) ===");
        System.out.println("\n1. Daftar Buku Tersedia:");
        if (service.getBukuTersedia().isEmpty()) {
            System.out.println(" (Tidak ada buku yang tersedia saat ini)");
        } else {
            service.getBukuTersedia().forEach((Buku buku) -> System.out.println(" - " + buku));
        }

        System.out.println("\n2. Gabungan Semua Judul Buku:");
        String judulGabungan = service.getSemuaJudulDigabung();
        System.out.println(judulGabungan.isEmpty() ? " (Belum ada judul buku)"
                : " " + judulGabungan);

        System.out.println("\n3. Jumlah Buku per Penulis:");
        if (service.getJumlahBukuPerPenulis().isEmpty()) {
            System.out.println(" (Data penulis kosong)");
        } else {
            service.getJumlahBukuPerPenulis()
                    .forEach((penulis, jumlah) ->
                            System.out.println(" - " + penulis + ": " + jumlah + " judul buku"));
        }
        System.out.println("==========================================");
    }
}
