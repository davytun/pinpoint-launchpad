<?php

namespace App\Providers;

use App\Models\Founder;
use App\Models\Investor;
use App\Models\PartnerUser;
use App\Models\Payment;
use App\Observers\PaymentObserver;
use App\Services\BoldSignService;
use App\Services\DocumentService;
use App\Services\MessageService;
use App\Services\ScoringService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();
        config([
            'fortify.features' => [
                Features::twoFactorAuthentication(['confirm' => true]),
            ],
        ]);

        $this->app->singleton(ScoringService::class);
        $this->app->singleton(BoldSignService::class);
        $this->app->singleton(DocumentService::class);
        $this->app->singleton(MessageService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Payment::observe(PaymentObserver::class);

        Schema::defaultStringLength(191);

        if (str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Resolve password reset URL conflict between different auth guards
        ResetPassword::createUrlUsing(function ($notifiable, string $token) {
            if ($notifiable instanceof Founder) {
                return route('founder.password.reset', [
                    'token' => $token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ]);
            }

            if ($notifiable instanceof Investor) {
                return route('investor.password.reset', [
                    'token' => $token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ]);
            }

            if ($notifiable instanceof PartnerUser) {
                return route('partner.password.reset', [
                    'token' => $token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ]);
            }

            return route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
        });
    }
}
