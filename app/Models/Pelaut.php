<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pelaut extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'wilayah_id',
        'nama_lengkap',
        'nik',
        'nomor_buku_pelaut',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat',
        'keahlian',
        'status_kerja',
        'status_verifikasi',
        'catatan_verifikasi',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function dokumens(): MorphMany
    {
        return $this->morphMany(Dokumen::class, 'documentable');
    }

    /**
     * Filter list berdasarkan query parameter (keyword, wilayah, status, dsb).
     */
    public function scopeFilter($query, array $filters)
    {
        $query->when($filters['keyword'] ?? null, function ($q, $keyword) {
            $q->where(function ($sub) use ($keyword) {
                $sub->where('nama_lengkap', 'like', "%{$keyword}%")
                    ->orWhere('nik', 'like', "%{$keyword}%")
                    ->orWhere('nomor_buku_pelaut', 'like', "%{$keyword}%");
            });
        });

        $query->when($filters['wilayah_id'] ?? null, fn ($q, $v) => $q->where('wilayah_id', $v));
        $query->when($filters['status_verifikasi'] ?? null, fn ($q, $v) => $q->where('status_verifikasi', $v));
        $query->when($filters['status_kerja'] ?? null, fn ($q, $v) => $q->where('status_kerja', $v));

        return $query;
    }
}
