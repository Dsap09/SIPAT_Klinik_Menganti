<?php

namespace App\Providers;

use App\Models\Pengguna;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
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
        Carbon::setLocale(config('app.locale'));

        if (filled($trustedProxies = config('sipat.trusted_proxies'))) {
            TrustProxies::at(array_map('trim', explode(',', (string) $trustedProxies)));
        }

        Paginator::useBootstrapFive();

        if (app()->environment('local') && ! env('SIPAT_DEV_VITE')) {
            DevCommands::except('vite');
        }

        RateLimiter::for('pendaftaran', fn (Request $request) => Limit::perMinute(
            (int) config('sipat.throttle.pendaftaran')
        )->by($request->ip()));

        RateLimiter::for('status-antrean', fn (Request $request) => Limit::perMinute(
            (int) config('sipat.throttle.status')
        )->by($request->ip()));

        RateLimiter::for('status-halaman', fn (Request $request) => Limit::perMinute(
            (int) config('sipat.throttle.status_halaman')
        )->by($request->ip()));

        RateLimiter::for('pasien-login', function (Request $request) {
            $ip = (string) $request->ip();

            return [
                Limit::perMinute((int) config('sipat.throttle.login_ip'))->by('login-ip:'.$ip),
                Limit::perMinute((int) config('sipat.throttle.login'))
                    ->by('login-data:'.$ip.'|'.$request->input('No_RM').'|'.$request->input('No_Telepon')),
            ];
        });

        RateLimiter::for('booking', fn (Request $request) => Limit::perMinute(
            (int) config('sipat.throttle.booking')
        )->by('booking:'.($request->user('pasien')?->getAuthIdentifier() ?? 'tamu').'|'.$request->ip()));

        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard !== 'web' || ! $event->user instanceof Pengguna) {
                return;
            }

            app(AuditLogger::class)->catat(
                'Akun',
                "Login staf: {$event->user->Username}",
                $event->user->ID_Pengguna,
            );
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->guard !== 'web' || ! $event->user instanceof Pengguna) {
                return;
            }

            app(AuditLogger::class)->catat(
                'Akun',
                "Logout staf: {$event->user->Username}",
                $event->user->ID_Pengguna,
            );
        });

        Event::listen(Failed::class, function (Failed $event): void {
            if ($event->guard !== 'web') {
                return;
            }

            $username = (string) ($event->credentials['Username'] ?? $event->credentials['username'] ?? 'tidak diketahui');

            app(AuditLogger::class)->catat('Akun', "Login staf gagal: {$username}");
        });
    }
}
