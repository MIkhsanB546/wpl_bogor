<?php

namespace App\Models;

use Database\Factories\FasilitasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['nama', 'deskripsi', 'aktif', 'urutan'])]
class Fasilitas extends Model
{
    /** @use HasFactory<FasilitasFactory> */
    use HasFactory;

    protected $table = 'fasilitas';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Fasilitas $fasilitas): void {
            $dasar = Str::slug($fasilitas->nama) ?: 'fasilitas';
            $slug = $dasar;
            $nomor = 2;

            while (static::query()
                ->where('slug', $slug)
                ->when($fasilitas->exists, fn ($query) => $query->whereKeyNot($fasilitas->getKey()))
                ->exists()) {
                $slug = $dasar.'-'.$nomor++;
            }

            $fasilitas->slug = $slug;
        });
    }

    public function tarif(): HasMany
    {
        return $this->hasMany(TarifFasilitas::class);
    }

    public function tarifAktif(): HasMany
    {
        return $this->tarif()->where('aktif', true);
    }
}
