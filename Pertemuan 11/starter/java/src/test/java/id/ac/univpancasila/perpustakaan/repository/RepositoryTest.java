package id.ac.univpancasila.perpustakaan.repository;

import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.DisplayName;
import org.junit.jupiter.api.Test;

import java.util.List;
import java.util.Optional;

import static org.junit.jupiter.api.Assertions.*;

class RepositoryTest {
    record TestItem(String id, String judul) {}

    private Repository<TestItem> repository;

    @BeforeEach
    void setUp() {
        repository = new Repository<>(TestItem::id);
    }

    @Test
    @DisplayName("Item yang disimpan dapat ditemukan kembali")
    void simpanLaluTemukan() {
        repository.simpan(new TestItem("978-1", "PBO"));

        Optional<TestItem> result = repository.cariById("978-1");
        assertTrue(result.isPresent());
        assertEquals("PBO", result.get().judul());
    }

    @Test
    @DisplayName("Pencarian ID yang tidak ada menghasilkan Optional kosong")
    void cariYangTidakAda() {
        assertTrue(repository.cariById("tidak-ada").isEmpty());
    }

    @Test
    @DisplayName("Item yang dihapus tidak dapat ditemukan lagi")
    void hapusItem() {
        repository.simpan(new TestItem("978-2", "Struktur Data"));

        assertTrue(repository.hapus("978-2"));
        assertTrue(repository.cariById("978-2").isEmpty());
    }

    @Test
    @DisplayName("Menghapus ID yang tidak ada menghasilkan false")
    void hapusItemTidakAda() {
        assertFalse(repository.hapus("tidak-ada"));
    }

    @Test
    @DisplayName("Repository baru tidak memiliki item")
    void repositoryKosong() {
        assertEquals(0, repository.jumlah());
        assertTrue(repository.cariSemua().isEmpty());
    }

    @Test
    @DisplayName("Daftar hasil pencarian tidak dapat mengubah koleksi internal")
    void koleksiTidakBocor() {
        repository.simpan(new TestItem("978-1", "PBO"));
        List<TestItem> result = repository.cariSemua();

        assertThrows(UnsupportedOperationException.class,
                () -> result.add(new TestItem("978-2", "Java")));
    }

    @Test
    @DisplayName("Kunci yang sama menimpa item sebelumnya")
    void simpanKunciSamaMenimpaData() {
        repository.simpan(new TestItem("978-3", "Versi lama"));
        repository.simpan(new TestItem("978-3", "Versi baru"));

        assertEquals(1, repository.jumlah());
        assertEquals("Versi baru", repository.cariById("978-3").orElseThrow().judul());
    }
}
