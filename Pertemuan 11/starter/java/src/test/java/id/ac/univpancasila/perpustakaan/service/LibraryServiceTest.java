package id.ac.univpancasila.perpustakaan.service;

import id.ac.univpancasila.perpustakaan.exception.AnggotaTidakDitemukanException;
import id.ac.univpancasila.perpustakaan.exception.BukuTidakDitemukanException;
import org.junit.jupiter.api.Test;

import static org.junit.jupiter.api.Assertions.*;

class LibraryServiceTest {
    @Test
    void pinjamBukuYangTidakAdaMelemparExceptionYangTepat() {
        LibraryService service = new LibraryService();
        service.daftarkanAnggota("A-001");

        assertThrows(BukuTidakDitemukanException.class,
                () -> service.pinjam("A-001", "ISBN-KOSONG"));
    }

    @Test
    void pinjamDenganAnggotaYangTidakTerdaftarMelemparException() {
        LibraryService service = new LibraryService();
        service.tambahBuku("978-1", "PBO", "Penulis A", 1);

        assertThrows(AnggotaTidakDitemukanException.class,
                () -> service.pinjam("A-KOSONG", "978-1"));
    }

    @Test
    void laporanFungsionalMengembalikanKoleksiYangDiharapkan() {
        LibraryService service = new LibraryService();
        service.tambahBuku("978-1", "PBO", "Penulis A", 2);
        service.tambahBuku("978-2", "Java", "Penulis A", 1);
        service.tambahBuku("978-3", "PHP", "Penulis B", 0);

        assertEquals(2, service.getBukuTersedia().size());
        assertEquals("PBO, Java, PHP", service.getSemuaJudulDigabung());
        assertEquals(2L, service.getJumlahBukuPerPenulis().get("Penulis A"));
        assertEquals(1L, service.getJumlahBukuPerPenulis().get("Penulis B"));
    }
}
