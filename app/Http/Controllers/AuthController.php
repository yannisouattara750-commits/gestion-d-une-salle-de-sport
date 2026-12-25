<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as RegleMotDePasse;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function connecter(Request $request): RedirectResponse
    {
        $identifiants = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $cle = Str::lower($identifiants['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($cle, 5)) {
            throw ValidationException::withMessages(['email' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($cle).' secondes.']);
        }
        if (! Auth::attempt($identifiants, $request->boolean('remember'))) {
            RateLimiter::hit($cle);
            throw ValidationException::withMessages(['email' => 'E-mail ou mot de passe incorrect.']);
        }
        RateLimiter::clear($cle);
        $request->session()->regenerate();

        return redirect()->intended(route('accueil'));
    }

    public function inscrire(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'prenom' => ['required', 'string', 'max:120'],
            'nom' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'confirmed', RegleMotDePasse::defaults()],
        ]);
        $user = DB::transaction(function () use ($donnees) {
            // Toute inscription publique crée un simple membre ; seul un administrateur change les rôles.
            $user = User::create(['name' => $donnees['prenom'].' '.$donnees['nom'], 'email' => $donnees['email'], 'password' => $donnees['password']]);
            // Si une fiche porte déjà cet e-mail, elle n'est pas liée automatiquement : l'adresse n'est pas vérifiée.
            if (! Athlete::where('email', $donnees['email'])->exists()) {
                Athlete::create(['user_id' => $user->id, 'nom' => $donnees['nom'], 'prenom' => $donnees['prenom'], 'email' => $donnees['email'], 'date_inscription' => today()]);
            }

            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('accueil')->with('succes', 'Votre compte est créé. Choisissez une séance pour commencer.');
    }

    public function deconnecter(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function envoyerLien(Request $request): RedirectResponse
    {
        Password::sendResetLink($request->validate(['email' => ['required', 'email']]));

        // Même réponse que le compte existe ou non.
        return back()->with('succes', 'Si un compte existe pour cette adresse, un lien vient d\'y être envoyé.');
    }

    public function reinitialiser(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', RegleMotDePasse::defaults()],
        ]);
        $statut = Password::reset($donnees, function (User $user, string $motDePasse) {
            $user->forceFill(['password' => $motDePasse, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });
        if ($statut !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Ce lien n\'est plus valable. Demandez-en un nouveau.']);
        }

        return redirect()->route('login')->with('succes', 'Mot de passe modifié. Connectez-vous.');
    }
}
