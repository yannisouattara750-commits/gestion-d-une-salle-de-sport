<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends ModuleController
{
    protected string $modele = User::class;

    protected string $route = 'comptes';

    protected string $titre = 'Comptes';

    protected string $singulier = 'Compte';

    protected string $ajouter = 'Créer un compte';

    protected array $recherche = ['name', 'email', 'telephone'];

    protected string $triDefaut = 'name';

    protected string $sensDefaut = 'asc';

    protected ?string $libelleDocument = 'Fiche PDF';

    public function nommer(Model $element): string
    {
        return $element->name;
    }

    protected function colonnes(): array
    {
        return [
            'name' => ['libelle' => 'Nom', 'valeur' => fn ($u) => $u->name, 'tri' => 'name'],
            'email' => ['libelle' => 'E-mail', 'valeur' => fn ($u) => $u->email, 'tri' => 'email'],
            'telephone' => ['libelle' => 'Téléphone', 'valeur' => fn ($u) => $u->telephone],
            'role' => ['libelle' => 'Rôle', 'valeur' => fn ($u) => User::ROLES[$u->role] ?? $u->role, 'tri' => 'role'],
            'created_at' => ['libelle' => 'Créé le', 'valeur' => fn ($u) => $u->created_at?->format('d/m/Y'), 'tri' => 'created_at'],
        ];
    }

    protected function filtres(): array
    {
        return ['role' => ['libelle' => 'Rôle', 'options' => User::ROLES]];
    }

    protected function champs(?Model $element = null): array
    {
        return [
            'name' => ['libelle' => 'Nom complet', 'requis' => true],
            'email' => ['libelle' => 'E-mail', 'type' => 'email', 'requis' => true],
            'telephone' => ['libelle' => 'Téléphone', 'type' => 'tel'],
            'role' => ['libelle' => 'Rôle', 'type' => 'select', 'options' => User::ROLES, 'requis' => true, 'defaut' => 'membre'],
            'taux_horaire' => ['libelle' => 'Taux horaire', 'type' => 'number', 'pas' => '0.01', 'argent' => true, 'aide' => 'Pour les coachs : repris dans les fiches de paie'],
            'password' => ['libelle' => 'Mot de passe', 'type' => 'password', 'requis' => $element === null, 'aide' => $element ? 'Laissez vide pour ne pas le changer' : '10 caractères minimum, avec lettres et chiffres'],
        ];
    }

    protected function regles(?Model $element): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($element)],
            'telephone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+().\s-]+$/'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'taux_horaire' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'password' => [$element ? 'nullable' : 'required', 'string', Password::defaults()],
        ];
    }

    /** Les comptes importés reçoivent un mot de passe aléatoire, à redéfinir par « Mot de passe oublié ». */
    protected function reglesImport(): array
    {
        $regles = $this->regles(null);
        unset($regles['password']);

        return $regles;
    }

    protected function enregistrer(?Model $element, array $donnees): Model
    {
        if (empty($donnees['password'])) {
            unset($donnees['password']);
            if (! $element) {
                $donnees['password'] = Str::random(40);
            }
        }
        if ($element && $donnees['role'] !== 'admin' && $element->estDernierAdmin()) {
            throw ValidationException::withMessages(['role' => "C'est le dernier administrateur : nommez-en un autre avant de changer son rôle."]);
        }
        $element ??= new User;
        $element->fill($donnees);
        $element->role = $donnees['role'];
        $element->save();

        return $element;
    }

    protected function avantSuppression(Model $element): void
    {
        abort_if($element->is(request()->user()), 403, 'Supprimez votre propre compte depuis votre profil.');
    }
}
