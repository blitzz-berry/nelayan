<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function pelauts(): HasMany
    {
        return $this->hasMany(Pelaut::class);
    }

    public function aktivitasLogs(): HasMany
    {
        return $this->hasMany(AktivitasLog::class);
    }

    public function hasRole(string|array $roles): bool
    {
        return in_array($this->role, (array) $roles, true);
    }

    /**
     * Path dashboard sesuai role, dipakai saat redirect setelah login.
     */
    public function dashboardRoute(): string
    {
        $route = match ($this->role) {
            'super_admin'     => 'admin.dashboard',
            'operator_pelaut' => 'pelaut.dashboard',
            'verifikator'     => 'verifikasi.dashboard',
            'viewer'          => 'laporan.dashboard',
            default           => 'login',
        };

        // Modul selain pelaut belum diimplementasikan; jangan sampai memicu error 500.
        return Route::has($route) ? $route : 'coming-soon';
    }
}
