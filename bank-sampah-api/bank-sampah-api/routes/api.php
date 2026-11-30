<?php

use App\Http\Controllers\MemberController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WasteItemController;
use Illuminate\Support\Facades\Route;

Route::get('/', static fn () => response()->json([
    'project' => 'Sistem Bank Sampah RESTful API (Tubes Praktikum PBO A)',
    'author' => 'Kelompok Mahasiswa PBO A',
    'version' => '1.1.0',
    'language' => 'PHP 8.4+ / Laravel 13',
    'storage' => 'SQLite Database',
    'features' => 'Full CRUD (Create, Read, Update, Delete) + Transaksi & Custom Exceptions',
    'status' => 'ONLINE',
    'endpoints' => [
        'CRUD Nasabah (Members)' => [
            'GET    /api/members' => 'Read: Mengambil seluruh daftar nasabah',
            'GET    /api/members/{id}' => 'Read: Mengambil detail profil dan saldo nasabah',
            'POST   /api/members' => 'Create: Mendaftarkan nasabah baru beserta rekening',
            'PUT    /api/members/{id}' => 'Update: Memperbarui data identitas & alamat nasabah',
            'DELETE /api/members/{id}' => 'Delete: Menghapus nasabah dari sistem',
        ],
        'CRUD Katalog Sampah (Waste Items)' => [
            'GET    /api/waste-items' => 'Read: Mengambil seluruh katalog sampah aktif',
            'GET    /api/waste-items/{id}' => 'Read: Mengambil detail jenis sampah spesifik',
            'GET    /api/waste-items/category/{category}' => 'Read: Filter sampah berdasarkan kategori',
            'POST   /api/waste-items' => 'Create: Menambahkan jenis sampah baru ke katalog',
            'PUT    /api/waste-items/{id}' => 'Update: Memperbarui harga, status, atau deskripsi sampah',
            'DELETE /api/waste-items/{id}' => 'Delete: Menghapus jenis sampah dari katalog',
        ],
        'Transaksi Keuangan Bank Sampah' => [
            'POST   /api/transactions/deposit' => 'Transaksi setoran sampah (tambah saldo nasabah)',
            'POST   /api/transactions/withdraw' => 'Transaksi penarikan saldo tunai / transfer',
            'GET    /api/transactions' => 'Mengambil seluruh riwayat transaksi',
            'GET    /api/transactions/member/{id}' => 'Mengambil riwayat transaksi spesifik per nasabah',
            'POST   /api/transactions/simulate-pricing' => 'Simulasi perbandingan kalkulator standar vs subsidi eco',
        ],
    ],
], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

Route::get('/members', [MemberController::class, 'index']);
Route::post('/members', [MemberController::class, 'store']);
Route::get('/members/{id}', [MemberController::class, 'show'])->whereNumber('id');
Route::put('/members/{id}', [MemberController::class, 'update'])->whereNumber('id');
Route::delete('/members/{id}', [MemberController::class, 'destroy'])->whereNumber('id');

Route::get('/waste-items', [WasteItemController::class, 'index']);
Route::post('/waste-items', [WasteItemController::class, 'store']);
Route::get('/waste-items/category/{category}', [WasteItemController::class, 'byCategory']);
Route::get('/waste-items/{id}', [WasteItemController::class, 'show'])->whereNumber('id');
Route::put('/waste-items/{id}', [WasteItemController::class, 'update'])->whereNumber('id');
Route::delete('/waste-items/{id}', [WasteItemController::class, 'destroy'])->whereNumber('id');

Route::post('/transactions/deposit', [TransactionController::class, 'deposit']);
Route::post('/transactions/withdraw', [TransactionController::class, 'withdraw']);
Route::get('/transactions', [TransactionController::class, 'index']);
Route::get('/transactions/member/{memberId}', [TransactionController::class, 'history'])->whereNumber('memberId');
Route::post('/transactions/simulate-pricing', [TransactionController::class, 'simulatePricing']);
