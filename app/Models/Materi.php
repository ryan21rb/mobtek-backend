<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Materi extends Model
{
    use HasFactory;

    // Tambahkan baris fillable ini
    protected $fillable = [
        'title',
        'description',
        'image',
    ];
}