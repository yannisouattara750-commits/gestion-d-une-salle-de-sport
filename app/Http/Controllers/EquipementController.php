<?php

namespace App\Http\Controllers;

use App\Models\Equipement;
use App\Models\Salle;
use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class EquipementController extends ModuleController
{
    protected string $modele = Equipement::class;

    protected string $route = 'equipements';

    protected string $titre = 'Équipements';

    protected string $singulier = 'Équipement';

    protected string $ajouter = 'Ajouter un équipement';

    protected array $voir = ['admin', 'coach'];

    protected array $relations = ['salle'];

    protected array $recherche = ['reference', 'nom', 'marque', 'salle.nom'];

    protected string $triDefaut = 'nom';

    protected string $sensDefaut = 'asc';

    protected ?string $libelleDocument = 'Fiche PDF';

    public function nommer(Model $element): string
    {
        return "$element->nom ($element->reference)";
    }

    protected function colonnes(): array
    {
        return [
            'nom' => ['libelle' => 'Nom', 'valeur' => fn ($e) => $e->nom, 'tri' => 'nom'],
            'reference' => ['libelle' => 'Référence', 'valeur' => fn ($e) => $e->reference, 'tri' => 'reference'],
            'categorie' => ['libelle' => 'Catégorie', 'valeur' => fn ($e) => Equipement::CATEGORIES[$e->categorie] ?? $e->categorie, 'tri' => 'categorie'],
            'salle' => ['libelle' => 'Salle', 'valeur' => fn ($e) => $e->salle?->nom, 'tri' => fn () => Salle::select('nom')->whereColumn('salles.id', 'equipements.salle_id')],
            'quantite' => ['libelle' => 'Quantité', 'valeur' => fn ($e) => $e->quantite, 'tri' => 'quantite'],
            'prix' => ['libelle' => 'Prix unitaire', 'valeur' => fn ($e) => Format::argent($e->prix), 'tri' => 'prix'],
            'etat' => ['libelle' => 'État', 'valeur' => fn ($e) => Equipement::ETATS[$e->etat] ?? $e->etat, 'tri' => 'etat', 'vue' => 'etat'],
        ];
    }

    protected function filtres(): array
    {
        return [
            'categorie' => ['libelle' => 'Catégorie', 'options' => Equipement::CATEGORIES],
            'etat' => ['libelle' => 'État', 'options' => Equipement::ETATS],
            'salle_id' => ['libelle' => 'Salle', 'options' => Salle::orderBy('nom')->pluck('nom', 'id')->all()],
        ];
    }

    protected function champs(?Model $element = null): array
    {
        return [
            'reference' => ['libelle' => 'Référence', 'requis' => true],
            'nom' => ['libelle' => 'Nom', 'requis' => true],
            'categorie' => ['libelle' => 'Catégorie', 'type' => 'select', 'options' => Equipement::CATEGORIES, 'requis' => true],
            'marque' => ['libelle' => 'Marque'],
            'quantite' => ['libelle' => 'Quantité', 'type' => 'number', 'requis' => true, 'defaut' => 1],
            'etat' => ['libelle' => 'État', 'type' => 'select', 'options' => Equipement::ETATS, 'requis' => true, 'defaut' => 'bon'],
            'date_achat' => ['libelle' => "Date d'achat", 'type' => 'date'],
            'prix' => ['libelle' => 'Prix unitaire', 'type' => 'number', 'pas' => '0.01', 'argent' => true],
            'salle_id' => ['libelle' => 'Salle', 'type' => 'select', 'options' => Salle::orderBy('nom')->pluck('nom', 'id')->all()],
            'notes' => ['libelle' => 'Notes', 'type' => 'textarea'],
        ];
    }

    protected function regles(?Model $element): array
    {
        return [
            'reference' => ['required', 'string', 'max:50', Rule::unique('equipements')->ignore($element)],
            'nom' => ['required', 'string', 'max:255'],
            'categorie' => ['required', Rule::in(array_keys(Equipement::CATEGORIES))],
            'marque' => ['nullable', 'string', 'max:255'],
            'quantite' => ['required', 'integer', 'min:0', 'max:100000'],
            'etat' => ['required', Rule::in(array_keys(Equipement::ETATS))],
            'date_achat' => ['nullable', 'date', 'before_or_equal:today'],
            'prix' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'salle_id' => ['nullable', 'integer', 'exists:salles,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
