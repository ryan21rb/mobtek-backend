<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Peminjaman extends Model
{
    use HasFactory;

    // Menentukan nama tabel secara eksplisit
    protected $table = 'peminjamans';

    // Kolom yang boleh diisi lewat API
    protected $fillable = [
        'user_id',
        'materi_id',
        'tanggal_pinjam',
        'status',
    ];
}