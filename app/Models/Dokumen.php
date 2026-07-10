<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Dokumen extends Model
{
    use HasFactory;

    protected $fillable = [
        'documentable_id',
        'documentable_type',
        'jenis_dokumen',
        'nama_file',
        'path_file',
        'status_dokumen',
    ];

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }
}
