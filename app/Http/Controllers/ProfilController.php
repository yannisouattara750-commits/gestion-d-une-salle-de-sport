<?php

namespace App\Http\Controllers;

use App\Models\FichePaie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profil', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $donnees = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'telephone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+().\s-]+$/'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            // Changer l'e-mail donne accès au compte : on redemande le mot de passe.
            'mot_de_passe' => [Rule::requiredIf($request->input('email') !== $user->email), 'nullable', 'current_password'],
        ], [], ['name' => '« Nom complet »', 'telephone' => '« Téléphone »', 'mot_de_passe' => '« Mot de passe actuel »']);
        unset($donnees['photo'], $donnees['mot_de_passe']);
        $user->fill($donnees);
        if ($request->hasFile('photo')) {
            $ancienne = $user->photo;
            $user->photo = $request->file('photo')->store('photos', 'local');
            if ($ancienne) {
                Storage::disk('local')->delete($ancienne);
            }
        }
        $user->save();

        return back()->with('succes', 'Profil enregistré.');
    }

    public function photo(Request $request)
    {
        $photo = $request->user()->photo;
        abort_unless($photo && Storage::disk('local')->exists($photo), 404);

        return Storage::disk('local')->response($photo);
    }

    public function motDePasse(Request $request): RedirectResponse
    {
        $donnees = $request->validateWithBag('motDePasse', [
            'actuel' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], [], ['actuel' => '« Mot de passe actuel »', 'password' => '« Nouveau mot de passe »']);
        $user = $request->user();
        $user->password = $donnees['password'];
        $user->setRememberToken(Str::random(60));
        $user->save();
        Auth::login($user);
        $request->session()->regenerate();

        return back()->with('succes', 'Mot de passe modifié. Vos autres appareils sont déconnectés.');
    }

    public function supprimer(Request $request): RedirectResponse
    {
        $request->validateWithBag('suppression', ['confirmation' => ['required', 'current_password']], [], ['confirmation' => '« Mot de passe actuel »']);
        $user = $request->user();
        $raison = match (true) {
            $user->estDernierAdmin() => 'Vous êtes le dernier administrateur : nommez-en un autre avant de supprimer votre compte.',
            FichePaie::where('user_id', $user->id)->exists() => 'Des fiches de paie sont liées à votre compte. Demandez à un administrateur.',
            default => null,
        };
        if ($raison) {
            throw ValidationException::withMessages(['confirmation' => $raison])->errorBag('suppression');
        }
        Auth::logout();
        if ($user->photo) {
            Storage::disk('local')->delete($user->photo);
        }
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('succes', 'Votre compte est supprimé.');
    }
}
