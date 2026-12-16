<?php

namespace App\Models\Concerns;

use App\Support\KodeGenerator;
use Illuminate\Database\Eloquent\Model;

trait MemilikiKode
{
    protected static function bootMemilikiKode(): void
    {
        static::creating(function (Model $model): void {
            $kolom = $model->kolomKode();

            if (blank($model->getAttribute($kolom))) {
                $model->setAttribute($kolom, app(KodeGenerator::class)->buat(
                    $model->prefixKode(),
                    $model->digitKode(),
                    $model->kodeHarian(),
                ));
            }
        });
    }

    abstract protected function kolomKode(): string;

    abstract protected function prefixKode(): string;

    protected function digitKode(): int
    {
        return 2;
    }

    protected function kodeHarian(): bool
    {
        return true;
    }
}
