<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\MemilikiKode;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['nama', 'email', 'password', 'nomor_telepon', 'aktif'])]
#[Hidden(['password', 'token_ingat'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, MemilikiKode, Notifiable, SoftDeletes;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'aktif' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function getRememberTokenName(): string
    {
        return 'token_ingat';
    }

    public function pemesanan(): HasMany
    {
        return $this->hasMany(Pemesanan::class, 'pengguna_id');
    }

    protected function kolomKode(): string
    {
        return 'kode_pengguna';
    }

    protected function prefixKode(): string
    {
        return 'USR';
    }

    protected function digitKode(): int
    {
        return 3;
    }
}
