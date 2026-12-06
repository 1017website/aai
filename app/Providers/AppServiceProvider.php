<?php

namespace App\Providers;

use App\Mail\AccountEmail;
use App\Models\User;
use App\Services\SiteContent;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(SiteContent::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('developer', fn (User $user): bool => $user->staff && $user->hasVerifiedEmail()
            && mb_strtolower($user->email) === User::DEVELOPER_EMAIL);

        VerifyEmail::toMailUsing(fn (User $user, string $url) => AccountEmail::verification($url)->to($user->getEmailForVerification()));

        ResetPassword::toMailUsing(function (User $user, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], false));

            return AccountEmail::passwordReset($url)->to($user->getEmailForPasswordReset());
        });
    }
}
