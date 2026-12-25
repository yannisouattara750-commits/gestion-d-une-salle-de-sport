<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::defaultView('components.pagination');
        Password::defaults(fn () => Password::min(10)->letters()->numbers());
        RateLimiter::for('comptes', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));
        RateLimiter::for('fichiers', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));

        ResetPassword::toMailUsing(fn ($user, string $jeton) => (new MailMessage)
            ->subject('Réinitialisez votre mot de passe')
            ->greeting("Bonjour $user->name,")
            ->line('Vous avez demandé un nouveau mot de passe.')
            ->action('Choisir un mot de passe', route('password.reset', ['token' => $jeton, 'email' => $user->email]))
            ->line('Ce lien est valable 60 minutes. Si vous n\'avez rien demandé, ignorez ce message.')
            ->salutation(config('salle.nom')));
    }
}
