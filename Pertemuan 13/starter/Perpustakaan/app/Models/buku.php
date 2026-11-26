<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class buku extends Model
{
    protected $table = 'buku';

    protected $fillable = [
        'isbn',
        'nama_penulis',
        'title',
        'jumlah_eksemplar',
    ];

    
    Protected $casts = [
        'jumlah_eksemplar' => 'integer',
    ];
}
