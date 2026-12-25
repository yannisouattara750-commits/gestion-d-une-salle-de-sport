<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\Paiement;
use App\Support\Format;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class PaiementController extends ModuleController
{
    protected string $modele = Paiement::class;

    protected string $route = 'paiements';

    protected string $titre = 'Paiements';

    protected string $singulier = 'Facture';

    protected string $ajouter = 'Enregistrer un paiement';

    protected array $voir = ['admin', 'membre'];

    protected array $relations = ['athlete'];

    protected array $recherche = ['numero', 'objet', 'athlete.nom', 'athlete.prenom'];

    protected string $triDefaut = 'date_paiement';

    protected ?string $libelleDocument = 'Facture PDF';

    /** Un membre ne voit que ses propres factures. */
    protected function requete(): Builder
    {
        $user = request()->user();

        return parent::requete()->when($user->aRole('membre'), fn ($q) => $q->whereRelation('athlete', 'user_id', $user->id));
    }

    public function nommer(Model $element): string
    {
        return $element->numero;
    }

    protected function colonnes(): array
    {
        return [
            'numero' => ['libelle' => 'Numéro', 'valeur' => fn ($p) => $p->numero, 'tri' => 'numero'],
            'date_paiement' => ['libelle' => 'Date', 'valeur' => fn ($p) => $p->date_paiement->format('d/m/Y'), 'tri' => 'date_paiement'],
            'athlete' => ['libelle' => 'Athlète', 'valeur' => fn ($p) => $p->athlete->nom_complet, 'tri' => fn () => Athlete::select('nom')->whereColumn('athletes.id', 'paiements.athlete_id')],
            'objet' => ['libelle' => 'Objet', 'valeur' => fn ($p) => $p->objet, 'tri' => 'objet'],
            'mode' => ['libelle' => 'Mode', 'valeur' => fn ($p) => Paiement::MODES[$p->mode] ?? $p->mode, 'tri' => 'mode'],
            'montant' => ['libelle' => 'Montant TTC', 'valeur' => fn ($p) => Format::argent($p->montant), 'tri' => 'montant'],
            'statut' => ['libelle' => 'Statut', 'valeur' => fn ($p) => Paiement::STATUTS[$p->statut] ?? $p->statut, 'tri' => 'statut', 'vue' => 'etat'],
        ];
    }

    protected function filtres(): array
    {
        return [
            'statut' => ['libelle' => 'Statut', 'options' => Paiement::STATUTS],
            'mode' => ['libelle' => 'Mode', 'options' => Paiement::MODES],
        ];
    }

    protected function champs(?Model $element = null): array
    {
        $user = request()->user();

        return [
            'athlete_id' => ['libelle' => 'Athlète', 'type' => 'select', 'requis' => true,
                'options' => $user->aRole('admin') ? Athlete::options() : array_filter([$user->athlete?->id => $user->athlete?->nom_complet])],
            'objet' => ['libelle' => 'Objet', 'requis' => true, 'aide' => 'Exemple : abonnement mensuel, janvier 2027'],
            'montant' => ['libelle' => 'Montant TTC', 'type' => 'number', 'pas' => '0.01', 'requis' => true, 'argent' => true],
            'taux_tva' => ['libelle' => 'TVA (%)', 'type' => 'number', 'pas' => '0.01', 'requis' => true, 'defaut' => 0],
            'mode' => ['libelle' => 'Mode de paiement', 'type' => 'select', 'options' => Paiement::MODES, 'requis' => true],
            'statut' => ['libelle' => 'Statut', 'type' => 'select', 'options' => Paiement::STATUTS, 'requis' => true, 'defaut' => 'paye'],
            'date_paiement' => ['libelle' => 'Date', 'type' => 'date', 'requis' => true, 'defaut' => now()->format('Y-m-d')],
        ];
    }

    protected function regles(?Model $element): array
    {
        return [
            'athlete_id' => ['required', 'integer', 'exists:athletes,id'],
            'objet' => ['required', 'string', 'max:255'],
            'montant' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'taux_tva' => ['required', 'numeric', 'between:0,100'],
            'mode' => ['required', Rule::in(array_keys(Paiement::MODES))],
            'statut' => ['required', Rule::in(array_keys(Paiement::STATUTS))],
            'date_paiement' => ['required', 'date'],
        ];
    }

    protected function pdf(Model $element)
    {
        return Pdf::loadView('pdf.facture', ['paiement' => $element]);
    }
}
