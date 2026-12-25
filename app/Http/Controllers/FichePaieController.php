<?php

namespace App\Http\Controllers;

use App\Models\FichePaie;
use App\Models\User;
use App\Support\Format;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FichePaieController extends ModuleController
{
    protected string $modele = FichePaie::class;

    protected string $route = 'fiches-paie';

    protected string $titre = 'Fiches de paie';

    protected string $singulier = 'Fiche de paie';

    protected string $ajouter = 'Créer une fiche de paie';

    protected array $voir = ['admin', 'coach'];

    protected array $relations = ['user'];

    protected array $recherche = ['periode', 'user.name'];

    protected string $triDefaut = 'periode';

    protected ?string $libelleDocument = 'Fiche de paie PDF';

    /** Un coach ne voit que ses propres fiches. */
    protected function requete(): Builder
    {
        $user = request()->user();

        return parent::requete()->when($user->aRole('coach'), fn ($q) => $q->where('user_id', $user->id));
    }

    public function nommer(Model $element): string
    {
        return $element->user->name.' '.$element->periode;
    }

    protected function colonnes(): array
    {
        return [
            'user' => ['libelle' => 'Coach', 'valeur' => fn ($f) => $f->user->name, 'tri' => fn () => User::select('name')->whereColumn('users.id', 'fiches_paie.user_id')],
            'periode' => ['libelle' => 'Mois', 'valeur' => fn ($f) => $f->periode, 'tri' => 'periode'],
            'heures' => ['libelle' => 'Heures', 'valeur' => fn ($f) => Format::nombre($f->heures), 'tri' => 'heures'],
            'taux_horaire' => ['libelle' => 'Taux horaire', 'valeur' => fn ($f) => Format::argent($f->taux_horaire), 'tri' => 'taux_horaire'],
            'net' => ['libelle' => 'Net à payer', 'valeur' => fn ($f) => Format::argent($f->net), 'tri' => 'net'],
            'statut' => ['libelle' => 'Statut', 'valeur' => fn ($f) => FichePaie::STATUTS[$f->statut] ?? $f->statut, 'tri' => 'statut', 'vue' => 'etat'],
        ];
    }

    protected function filtres(): array
    {
        return ['statut' => ['libelle' => 'Statut', 'options' => FichePaie::STATUTS]];
    }

    protected function champs(?Model $element = null): array
    {
        $user = request()->user();
        $salaries = $user->aRole('admin') ? User::where('role', 'coach')->when($element, fn ($q) => $q->orWhere('id', $element->user_id))->orderBy('name')->get() : collect([$user]);

        return [
            'user_id' => ['libelle' => 'Coach', 'type' => 'select', 'options' => $salaries->mapWithKeys(fn ($u) => [$u->id => "$u->name (n° $u->id)"])->all(), 'requis' => true],
            'periode' => ['libelle' => 'Mois', 'type' => 'month', 'requis' => true, 'defaut' => now()->format('Y-m'), 'aide' => 'Au format AAAA-MM'],
            'heures' => ['libelle' => 'Heures', 'type' => 'number', 'pas' => '0.01', 'aide' => 'Vide : total des séances terminées du mois'],
            'taux_horaire' => ['libelle' => 'Taux horaire', 'type' => 'number', 'pas' => '0.01', 'argent' => true, 'aide' => 'Vide : taux enregistré sur le compte du coach'],
            'primes' => ['libelle' => 'Primes', 'type' => 'number', 'pas' => '0.01', 'defaut' => 0, 'argent' => true],
            'retenues' => ['libelle' => 'Retenues', 'type' => 'number', 'pas' => '0.01', 'defaut' => 0, 'argent' => true, 'aide' => 'Cotisations et autres retenues, à saisir vous-même'],
            'statut' => ['libelle' => 'Statut', 'type' => 'select', 'options' => FichePaie::STATUTS, 'requis' => true, 'defaut' => 'a_payer'],
            'date_versement' => ['libelle' => 'Date de versement', 'type' => 'date'],
        ];
    }

    protected function regles(?Model $element): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'coach')->when($element, fn ($q) => $q->orWhere('id', $element->user_id)))],
            'periode' => ['required', 'date_format:Y-m'],
            'heures' => ['nullable', 'numeric', 'between:0,744'],
            'taux_horaire' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'primes' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'retenues' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'statut' => ['required', Rule::in(array_keys(FichePaie::STATUTS))],
            'date_versement' => ['nullable', 'date'],
        ];
    }

    protected function preparer(array $donnees, ?Model $element): array
    {
        $donnees['heures'] ??= FichePaie::heuresAnimees((int) $donnees['user_id'], $donnees['periode']);
        $donnees['taux_horaire'] ??= User::find($donnees['user_id'])->taux_horaire;
        $donnees['primes'] ??= 0;
        $donnees['retenues'] ??= 0;
        $doublon = FichePaie::where('user_id', $donnees['user_id'])->where('periode', $donnees['periode'])
            ->when($element, fn ($q) => $q->whereKeyNot($element->getKey()))->exists();
        $erreurs = array_filter([
            'periode' => $doublon ? 'Ce coach a déjà une fiche de paie pour ce mois.' : null,
            'taux_horaire' => $donnees['taux_horaire'] === null ? "Indiquez un taux horaire : le compte du coach n'en a pas." : null,
            'retenues' => $donnees['retenues'] > $donnees['heures'] * $donnees['taux_horaire'] + $donnees['primes'] ? 'Les retenues dépassent le brut.' : null,
        ]);
        if ($erreurs) {
            throw ValidationException::withMessages($erreurs);
        }

        return $donnees;
    }

    protected function details(Model $element): array
    {
        return parent::details($element) + ['Brut' => Format::argent($element->brut), 'Net à payer' => Format::argent($element->net)];
    }

    protected function pdf(Model $element)
    {
        return Pdf::loadView('pdf.paie', ['fiche' => $element]);
    }
}
