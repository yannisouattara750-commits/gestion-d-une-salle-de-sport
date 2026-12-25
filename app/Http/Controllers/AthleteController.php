<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\Salle;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class AthleteController extends ModuleController
{
    protected string $modele = Athlete::class;

    protected string $route = 'athletes';

    protected string $titre = 'Athlètes';

    protected string $singulier = 'Athlète';

    protected string $ajouter = 'Ajouter un athlète';

    protected array $voir = ['admin', 'coach', 'membre'];

    protected array $relations = ['salle'];

    protected array $recherche = ['nom', 'prenom', 'email', 'telephone'];

    protected string $triDefaut = 'nom';

    protected string $sensDefaut = 'asc';

    protected ?string $libelleDocument = "Attestation d'inscription";

    /** Un membre ne voit que sa propre fiche. */
    protected function requete(): Builder
    {
        $user = request()->user();

        return parent::requete()->when($user->aRole('membre'), fn ($q) => $q->where('user_id', $user->id));
    }

    public function nommer(Model $element): string
    {
        return $element->nom_complet;
    }

    protected function colonnes(): array
    {
        return [
            'nom' => ['libelle' => 'Nom', 'valeur' => fn ($a) => $a->nom, 'tri' => 'nom'],
            'prenom' => ['libelle' => 'Prénom', 'valeur' => fn ($a) => $a->prenom, 'tri' => 'prenom'],
            'email' => ['libelle' => 'E-mail', 'valeur' => fn ($a) => $a->email, 'tri' => 'email'],
            'salle' => ['libelle' => 'Salle', 'valeur' => fn ($a) => $a->salle?->nom, 'tri' => fn () => Salle::select('nom')->whereColumn('salles.id', 'athletes.salle_id')],
            'abonnement' => ['libelle' => 'Abonnement', 'valeur' => fn ($a) => Athlete::ABONNEMENTS[$a->abonnement] ?? $a->abonnement, 'tri' => 'abonnement'],
            'date_fin' => ['libelle' => 'Fin', 'valeur' => fn ($a) => $a->date_fin?->format('d/m/Y'), 'tri' => 'date_fin'],
            'statut' => ['libelle' => 'Statut', 'valeur' => fn ($a) => Athlete::STATUTS[$a->statut] ?? $a->statut, 'tri' => 'statut', 'vue' => 'etat'],
        ];
    }

    protected function filtres(): array
    {
        return [
            'abonnement' => ['libelle' => 'Abonnement', 'options' => Athlete::ABONNEMENTS],
            'statut' => ['libelle' => 'Statut', 'options' => Athlete::STATUTS],
            'salle_id' => ['libelle' => 'Salle', 'options' => Salle::orderBy('nom')->pluck('nom', 'id')->all()],
        ];
    }

    protected function champs(?Model $element = null): array
    {
        $champs = [
            'prenom' => ['libelle' => 'Prénom', 'requis' => true],
            'nom' => ['libelle' => 'Nom', 'requis' => true],
            'email' => ['libelle' => 'E-mail', 'type' => 'email', 'requis' => true],
            'telephone' => ['libelle' => 'Téléphone', 'type' => 'tel'],
            'sexe' => ['libelle' => 'Sexe', 'type' => 'select', 'options' => Athlete::SEXES],
            'date_naissance' => ['libelle' => 'Date de naissance', 'type' => 'date'],
            'salle_id' => ['libelle' => 'Salle', 'type' => 'select', 'options' => Salle::orderBy('nom')->pluck('nom', 'id')->all()],
            'abonnement' => ['libelle' => 'Abonnement', 'type' => 'select', 'options' => Athlete::ABONNEMENTS, 'requis' => true, 'defaut' => 'mensuel'],
            'statut' => ['libelle' => 'Statut', 'type' => 'select', 'options' => Athlete::STATUTS, 'requis' => true, 'defaut' => 'actif'],
            'date_inscription' => ['libelle' => "Date d'inscription", 'type' => 'date', 'requis' => true, 'defaut' => now()->format('Y-m-d')],
            'date_fin' => ['libelle' => "Fin de l'abonnement", 'type' => 'date'],
            'objectif' => ['libelle' => 'Objectif', 'type' => 'textarea'],
        ];
        if (request()->user()->aRole('admin')) {
            $champs['user_id'] = [
                'libelle' => 'Compte lié', 'type' => 'select', 'aide' => 'Permet au membre de voir sa fiche et ses factures. Vérifiez son identité avant de lier un compte.',
                'options' => User::where('role', 'membre')->orderBy('name')->get()->mapWithKeys(fn ($u) => [$u->id => "$u->name ($u->email)"])->all(),
            ];
        }

        return $champs;
    }

    protected function regles(?Model $element): array
    {
        return [
            'prenom' => ['required', 'string', 'max:255'],
            'nom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('athletes')->ignore($element)],
            'telephone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+().\s-]+$/'],
            'sexe' => ['nullable', Rule::in(array_keys(Athlete::SEXES))],
            'date_naissance' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'salle_id' => ['nullable', 'integer', 'exists:salles,id'],
            'abonnement' => ['required', Rule::in(array_keys(Athlete::ABONNEMENTS))],
            'statut' => ['required', Rule::in(array_keys(Athlete::STATUTS))],
            'date_inscription' => ['required', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_inscription'],
            'objectif' => ['nullable', 'string', 'max:2000'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'membre'), Rule::unique('athletes')->ignore($element)],
        ];
    }

    protected function pdf(Model $element)
    {
        return Pdf::loadView('pdf.attestation', ['athlete' => $element]);
    }
}
