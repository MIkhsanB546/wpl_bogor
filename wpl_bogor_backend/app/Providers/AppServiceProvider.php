<?php

namespace App\Providers;

use App\Support\KontakPublik;
use App\Support\Scramble\ApiExceptionResponseExtension;
use App\Support\Scramble\DeleteRequestBodyTransformer;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\Tag;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('publik.*', function ($view): void {
            $view->with('kontak', KontakPublik::ambil());
        });

        if (class_exists(Scramble::class)) {
            Scramble::registerExtension(ApiExceptionResponseExtension::class);

            Scramble::configure()
                ->withOperationTransformers(DeleteRequestBodyTransformer::class)
                ->withTags([
                    new Tag('Auth', 'Registrasi, login, dan logout pengunjung aplikasi mobile.'),
                    new Tag('Profil', 'Profil pengunjung yang sedang login.'),
                    new Tag('Fasilitas', 'Master fasilitas aktif beserta tarifnya.'),
                    new Tag('Pengaturan', 'Pengaturan publik seperti kontak dan harga snack.'),
                    new Tag('Pemesanan', 'Pemesanan kunjungan, alternatif jadwal, dan pembatalan.'),
                ]);
        }
    }
}
