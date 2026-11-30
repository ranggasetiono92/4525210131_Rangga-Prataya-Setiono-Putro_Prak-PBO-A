package id.ac.univpancasila.perpustakaan;

import id.ac.univpancasila.perpustakaan.service.LibraryService;
import id.ac.univpancasila.perpustakaan.service.PerpustakaanService;

import java.io.FileWriter;
import java.io.IOException;
import java.io.PrintWriter;
import java.util.Map;
import java.util.Scanner;

public class Main {
    public static void main(String[] args) {
        LibraryService service = new LibraryService();
        try (Scanner scanner = new Scanner(System.in)) {
            boolean berjalan = true;
            while (berjalan) {
                System.out.println("\n=== SISTEM PERPUSTAKAAN ===");
                System.out.println("1. Tambah Buku");
                System.out.println("2. Tambah Anggota");
                System.out.println("3. Pinjam Buku");
                System.out.println("4. Lihat Laporan Fungsional");
                System.out.println("0. Keluar");
                System.out.print("Pilih menu (0-4): ");

                switch (scanner.nextLine().trim()) {
                    case "1" -> PerpustakaanService.tambahBuku(service, scanner);
                    case "2" -> PerpustakaanService.tambahAnggota(service, scanner);
                    case "3" -> PerpustakaanService.pinjamBuku(service, scanner);
                    case "4" -> PerpustakaanService.tampilkanLaporanFungsional(service);
                    case "0" -> {
                        System.out.println("Terima kasih telah menggunakan sistem perpustakaan.");
                        berjalan = false;
                    }
                    default -> System.out.println(
                            "[Peringatan] Pilihan menu tidak valid. Masukkan angka 0-4.");
                }
            }
        }
        eksporLaporan(service);
    }

    private static void eksporLaporan(LibraryService service) {
        String namaFile = "laporan_buku.txt";
        try (PrintWriter writer = new PrintWriter(new FileWriter(namaFile))) {
            writer.println("==========================================================================");
            writer.println("                    LAPORAN DAFTAR BUKU PERPUSTAKAAN");
            writer.println("==========================================================================");
            writer.printf("%-12s | %-35s | %-8s | %-15s%n",
                    "ISBN", "JUDUL BUKU", "STOK", "STATUS");
            writer.println("--------------------------------------------------------------------------");

            Map<String, String> daftarJudul = service.getSemuaJudul();
            if (daftarJudul.isEmpty()) {
                writer.println("Belum ada data buku dalam sistem.");
            } else {
                for (Map.Entry<String, String> entry : daftarJudul.entrySet()) {
                    int stok = service.sisaEksemplar(entry.getKey());
                    String status = stok > 0 ? "Tersedia" : "Tidak Tersedia";
                    writer.printf("%-12s | %-35s | %-8d | %-15s%n",
                            entry.getKey(), entry.getValue(), stok, status);
                }
            }
            writer.println("==========================================================================");
            System.out.println("Laporan disimpan ke berkas '" + namaFile + "'.");
        } catch (IOException e) {
            System.out.println("[ERROR FILE] Gagal menulis laporan: " + e.getMessage());
        }
    }
}
