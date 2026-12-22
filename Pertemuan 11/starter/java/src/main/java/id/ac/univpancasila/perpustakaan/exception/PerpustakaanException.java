package id.ac.univpancasila.perpustakaan.exception;

public abstract class PerpustakaanException extends RuntimeException {
    private static final long serialVersionUID = 1L;

    protected PerpustakaanException(String pesan) {
        super(pesan);
    }

    protected PerpustakaanException(String pesan, Throwable penyebab) {
        super(pesan, penyebab);
    }
}
