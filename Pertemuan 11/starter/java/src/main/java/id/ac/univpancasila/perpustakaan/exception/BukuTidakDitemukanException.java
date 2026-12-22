package id.ac.univpancasila.perpustakaan.exception;

public class BukuTidakDitemukanException extends PerpustakaanException {
    private static final long serialVersionUID = 1L;
    private final String isbn;

    public BukuTidakDitemukanException(String isbn) {
        super("Buku dengan ISBN " + isbn + " tidak ditemukan");
        this.isbn = isbn;
    }

    public String getIsbn() {
        return isbn;
    }
}
