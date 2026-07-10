<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_wilayah',
        'nama_wilayah',
        'provinsi',
        'kabupaten_kota',
        'status',
    ];

    public function pelauts(): HasMany
    {
        return $this->hasMany(Pelaut::class);
    }
}
