<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use App\Mail\Transports\BrevoApiTransport;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Vite::createAssetPathsUsing(fn (string $path, ?bool $secure = null) => '/'.$path);

        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            try {
                $num = \App\Models\Setting::get('support_whatsapp_number', env('SUPPORT_WHATSAPP_NUMBER', '2348000000000'));
            } catch (\Throwable $e) {
                $num = '2348000000000';
            }
            $clean = preg_replace('/[^0-9]/', '', (string) $num);
            $view->with('supportWhatsappNumber', $num ?: '2348000000000');
            $view->with('supportWhatsappUrl', 'https://wa.me/' . ($clean ?: '2348000000000'));
        });

        Mail::extend('brevo-api', function () {
            return new BrevoApiTransport((string) config('services.brevo.key'));
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip());
        });

        RateLimiter::for('password', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('payment', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('webhook', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        RateLimiter::for('general', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });
    }
}
