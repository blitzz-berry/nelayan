<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AktivitasLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'aktivitas',
        'modul',
        'data_id',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Helper untuk mencatat aktivitas create/update/delete/verifikasi.
     */
    public static function catat(string $aktivitas, string $modul, ?int $dataId = null): void
    {
        static::create([
            'user_id'    => Auth::id(),
            'aktivitas'  => $aktivitas,
            'modul'      => $modul,
            'data_id'    => $dataId,
            'ip_address' => Request::ip(),
        ]);
    }
}
