<?php

namespace App\Enums;

/**
 * Enum StatusTransaksi (TransactionStatus)
 * 
 * Mengelola status siklus transaksi bank sampah dengan perilaku status.
 */
enum TransactionStatus: string
{
    case PENDING = 'pending';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';
    case REJECTED = 'rejected';

    /**
     * Memeriksa apakah status transaksi sudah final (tidak dapat diubah lagi).
     */
    public function isFinal(): bool
    {
        return match ($this) {
            self::COMPLETED, self::CANCELLED, self::REJECTED => true,
            self::PENDING => false,
        };
    }

    /**
     * Memeriksa apakah transaksi masih bisa dibatalkan.
     */
    public function canBeCancelled(): bool
    {
        return $this === self::PENDING;
    }

    /**
     * Label dalam Bahasa Indonesia.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::PENDING => 'Menunggu Konfirmasi',
            self::COMPLETED => 'Selesai / Berhasil',
            self::CANCELLED => 'Dibatalkan',
            self::REJECTED => 'Ditolak',
        };
    }
}
