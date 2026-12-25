<?php

namespace App\Http\Controllers;

use App\Models\Salle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalleController extends ModuleController
{
    protected string $modele = Salle::class;

    protected string $route = 'salles';

    protected string $titre = 'Salles';

    protected string $singulier = 'Salle';

    protected string $ajouter = 'Ajouter une salle';

    protected array $voir = ['admin', 'coach', 'membre'];

    protected array $recherche = ['nom', 'adresse', 'ville'];

    protected string $triDefaut = 'nom';

    protected string $sensDefaut = 'asc';

    protected ?string $libelleDocument = 'Fiche PDF';

    public function nommer(Model $element): string
    {
        return $element->nom;
    }

    protected function colonnes(): array
    {
        return [
            'nom' => ['libelle' => 'Nom', 'valeur' => fn ($s) => $s->nom, 'tri' => 'nom'],
            'ville' => ['libelle' => 'Ville', 'valeur' => fn ($s) => $s->ville, 'tri' => 'ville'],
            'adresse' => ['libelle' => 'Adresse', 'valeur' => fn ($s) => $s->adresse],
            'telephone' => ['libelle' => 'Téléphone', 'valeur' => fn ($s) => $s->telephone],
            'capacite' => ['libelle' => 'Capacité', 'valeur' => fn ($s) => $s->capacite, 'tri' => 'capacite'],
        ];
    }

    protected function filtres(): array
    {
        return ['ville' => ['libelle' => 'Ville', 'options' => Salle::orderBy('ville')->distinct()->pluck('ville', 'ville')->all()]];
    }

    protected function champs(?Model $element = null): array
    {
        return [
            'nom' => ['libelle' => 'Nom', 'requis' => true],
            'adresse' => ['libelle' => 'Adresse', 'requis' => true],
            'ville' => ['libelle' => 'Ville', 'requis' => true],
            'telephone' => ['libelle' => 'Téléphone', 'type' => 'tel'],
            'horaires' => ['libelle' => 'Horaires', 'aide' => 'Exemple : lundi à samedi, 7 h à 22 h'],
            'capacite' => ['libelle' => 'Capacité', 'type' => 'number'],
            'latitude' => ['libelle' => 'Latitude', 'type' => 'number', 'pas' => 'any', 'requis' => true, 'aide' => 'Cliquez sur la carte pour la remplir'],
            'longitude' => ['libelle' => 'Longitude', 'type' => 'number', 'pas' => 'any', 'requis' => true],
        ];
    }

    protected function regles(?Model $element): array
    {
        return [
            'nom' => ['required', 'string', 'max:255', Rule::unique('salles')->ignore($element)],
            'adresse' => ['required', 'string', 'max:255'],
            'ville' => ['required', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+().\s-]+$/'],
            'horaires' => ['nullable', 'string', 'max:255'],
            'capacite' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    /** Carte et recherche de la salle la plus proche. */
    public function carte(): View
    {
        return view('salles.carte', [
            'salles' => Salle::orderBy('nom')->get()->map(fn ($s) => [
                ...$s->only('id', 'nom', 'adresse', 'ville', 'horaires', 'telephone', 'latitude', 'longitude'),
                'url' => route('salles.show', $s),
            ]),
        ]);
    }
}
