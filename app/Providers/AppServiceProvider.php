<?php

namespace App\Providers;

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\IssuedDocument;
use App\Policies\ApplicationDocumentPolicy;
use App\Policies\ApplicationPolicy;
use App\Policies\IssuedDocumentPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL; // Tambahan: facade untuk memaksa skema URL HTTPS
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Biarkan kosong jika belum ada binding service tambahan
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Tambahan: paksa seluruh URL (@vite, asset, route) memakai https:// saat production
        // Di lokal (APP_ENV=local) kondisi ini tidak aktif, jadi WAMP tetap aman pakai http://
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Policy otorisasi untuk model lamaran dan dokumen (tetap sama seperti semula)
        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::policy(ApplicationDocument::class, ApplicationDocumentPolicy::class);
        Gate::policy(IssuedDocument::class, IssuedDocumentPolicy::class);

        // Rate limiter OTP reset password: maks 3 kali per 15 menit per kombinasi email + IP
        RateLimiter::for('password-otp', function (Request $request): Limit {
            // HMAC memakai APP_KEY agar email tidak tersimpan mentah sebagai key cache
            $key = hash_hmac(
                'sha256',
                mb_strtolower((string) $request->input('email')).'|'.$request->ip(),
                (string) config('app.key'),
            );

            return Limit::perMinutes(15, 3)->by($key);
        });

        // Rate limiter endpoint OTP publik: maks 10 kali per menit per IP asli pengunjung
        RateLimiter::for('otp-public', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip() ?? 'unknown');
        });
    }
}