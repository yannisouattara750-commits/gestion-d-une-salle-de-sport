<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\Salle;
use App\Models\Seance;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SeanceController extends ModuleController
{
    protected string $modele = Seance::class;

    protected string $route = 'seances';

    protected string $titre = 'Séances';

    protected string $singulier = 'Séance';

    protected string $ajouter = 'Planifier une séance';

    protected array $voir = ['admin', 'coach', 'membre'];

    protected array $gerer = ['admin', 'coach'];

    protected array $relations = ['salle', 'coach'];

    protected array $recherche = ['titre', 'salle.nom', 'salle.ville', 'coach.name'];

    protected string $triDefaut = 'debut';

    protected string $sensDefaut = 'desc';

    protected function requete(): Builder
    {
        return parent::requete()->withCount('athletes');
    }

    /** Un coach ne modifie que les séances qu'il anime. */
    protected function peutGerer(?Model $element = null): bool
    {
        $user = request()->user();

        return $user->aRole('admin') || ($user->aRole('coach') && ($element === null || $element->coach_id === $user->id));
    }

    public function nommer(Model $element): string
    {
        return $element->titre.' du '.$element->debut->format('d/m/Y');
    }

    protected function colonnes(): array
    {
        return [
            'titre' => ['libelle' => 'Séance', 'valeur' => fn ($s) => $s->titre, 'tri' => 'titre'],
            'debut' => ['libelle' => 'Début', 'valeur' => fn ($s) => $s->debut->format('d/m/Y H:i'), 'tri' => 'debut'],
            'duree' => ['libelle' => 'Durée', 'valeur' => fn ($s) => $s->duree.' min', 'tri' => 'duree'],
            'discipline' => ['libelle' => 'Discipline', 'valeur' => fn ($s) => Seance::DISCIPLINES[$s->discipline] ?? $s->discipline, 'tri' => 'discipline'],
            'salle' => ['libelle' => 'Salle', 'valeur' => fn ($s) => $s->salle?->nom, 'tri' => fn () => Salle::select('nom')->whereColumn('salles.id', 'seances.salle_id')],
            'coach' => ['libelle' => 'Coach', 'valeur' => fn ($s) => $s->coach?->name, 'tri' => fn () => User::select('name')->whereColumn('users.id', 'seances.coach_id')],
            'inscrits' => ['libelle' => 'Inscrits', 'valeur' => fn ($s) => $s->athletes_count.' / '.$s->capacite, 'tri' => 'athletes_count', 'vue' => 'barre'],
            'statut' => ['libelle' => 'Statut', 'valeur' => fn ($s) => Seance::STATUTS[$s->statut] ?? $s->statut, 'tri' => 'statut', 'vue' => 'etat'],
        ];
    }

    private function coachs(): array
    {
        return User::where('role', 'coach')->orderBy('name')->get(['id', 'name'])->mapWithKeys(fn ($u) => [$u->id => "$u->name (n° $u->id)"])->all();
    }

    protected function filtres(): array
    {
        return [
            'discipline' => ['libelle' => 'Discipline', 'options' => Seance::DISCIPLINES],
            'statut' => ['libelle' => 'Statut', 'options' => Seance::STATUTS],
            'salle_id' => ['libelle' => 'Salle', 'options' => Salle::orderBy('nom')->pluck('nom', 'id')->all()],
            'coach_id' => ['libelle' => 'Coach', 'options' => $this->coachs()],
        ];
    }

    protected function champs(?Model $element = null): array
    {
        $champs = [
            'titre' => ['libelle' => 'Titre', 'requis' => true],
            'discipline' => ['libelle' => 'Discipline', 'type' => 'select', 'options' => Seance::DISCIPLINES, 'requis' => true],
            'salle_id' => ['libelle' => 'Salle', 'type' => 'select', 'options' => Salle::orderBy('nom')->pluck('nom', 'id')->all(), 'requis' => true],
            'coach_id' => ['libelle' => 'Coach', 'type' => 'select', 'options' => $this->coachs()],
            'debut' => ['libelle' => 'Début', 'type' => 'datetime-local', 'requis' => true],
            'duree' => ['libelle' => 'Durée (minutes)', 'type' => 'number', 'requis' => true, 'defaut' => 60],
            'capacite' => ['libelle' => 'Places', 'type' => 'number', 'requis' => true, 'defaut' => 12],
            'statut' => ['libelle' => 'Statut', 'type' => 'select', 'options' => Seance::STATUTS, 'requis' => true, 'defaut' => 'planifiee'],
            'description' => ['libelle' => 'Description', 'type' => 'textarea'],
        ];
        // Un coach est toujours l'animateur des séances qu'il crée.
        if (request()->user()->aRole('coach') && ! request()->routeIs('seances.show', 'seances.export')) {
            unset($champs['coach_id']);
        }

        return $champs;
    }

    protected function regles(?Model $element): array
    {
        return [
            'titre' => ['required', 'string', 'max:255'],
            'discipline' => ['required', Rule::in(array_keys(Seance::DISCIPLINES))],
            'salle_id' => ['required', 'integer', 'exists:salles,id'],
            'coach_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'coach')],
            'debut' => ['required', 'date'],
            'duree' => ['required', 'integer', 'min:5', 'max:600'],
            'capacite' => ['required', 'integer', 'min:1', 'max:1000'],
            'statut' => ['required', Rule::in(array_keys(Seance::STATUTS))],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function preparer(array $donnees, ?Model $element): array
    {
        if (request()->user()->aRole('coach')) {
            $donnees['coach_id'] = request()->user()->id;
        }
        if ($element && $donnees['capacite'] < $element->athletes_count) {
            throw ValidationException::withMessages(['capacite' => "Il y a déjà $element->athletes_count inscrits : gardez au moins autant de places."]);
        }
        $this->refuserConflit($donnees, $element);

        return $donnees;
    }

    /** Un coach ne peut pas animer deux séances en même temps. */
    private function refuserConflit(array $donnees, ?Model $element): void
    {
        if (empty($donnees['coach_id']) || $donnees['statut'] === 'annulee') {
            return;
        }
        $debut = Carbon::parse($donnees['debut']);
        $fin = $debut->copy()->addMinutes((int) $donnees['duree']);
        $conflit = Seance::where('coach_id', $donnees['coach_id'])->where('statut', '!=', 'annulee')
            ->when($element, fn ($q) => $q->whereKeyNot($element->getKey()))
            ->where('debut', '<', $fin)->where('debut', '>', $debut->copy()->subMinutes(600))->get()
            ->first(fn ($s) => $s->debut->copy()->addMinutes($s->duree)->gt($debut));
        if ($conflit) {
            throw ValidationException::withMessages(['debut' => 'Ce coach anime déjà « '.$conflit->titre.' » le '.$conflit->debut->format('d/m/Y à H:i').'.']);
        }
    }

    protected function vueDetail(): string
    {
        return 'seances-detail';
    }

    public function show(string $id): View
    {
        $vue = parent::show($id);
        $seance = $vue->getData()['element'];
        $user = request()->user();
        $gere = $this->peutGerer($seance);
        $monAthlete = $user->athlete;

        return $vue->with([
            'gere' => $gere,
            'document' => $gere ? 'Feuille de présence' : null,
            'participants' => $gere ? $seance->athletes()->orderBy('nom')->get() : collect(),
            'monAthlete' => $monAthlete,
            'inscrit' => $monAthlete && $seance->athletes()->whereKey($monAthlete->id)->exists(),
            'disponibles' => $gere ? array_diff_key(Athlete::options(), $seance->athletes()->pluck('athletes.id', 'athletes.id')->all()) : [],
        ]);
    }

    public function document(string $id)
    {
        $this->exigerGestion($this->trouver($id));

        return parent::document($id);
    }

    protected function pdf(Model $element)
    {
        return Pdf::loadView('pdf.presence', ['seance' => $element, 'athletes' => $element->athletes()->orderBy('nom')->get()]);
    }

    public function inscrire(Request $request, string $id): RedirectResponse
    {
        $seance = $this->trouver($id);
        if ($this->peutGerer($seance)) {
            $athlete = Athlete::find($request->validate(['athlete_id' => ['required', 'integer', 'exists:athletes,id']], [], ['athlete_id' => '« Athlète »'])['athlete_id']);
        } else {
            $athlete = $request->user()->athlete;
            abort_unless($request->user()->aRole('membre') && $athlete, 403);
        }

        // Le verrou évite que deux inscriptions simultanées prennent la même dernière place.
        $erreur = DB::transaction(function () use ($seance, $athlete) {
            $s = Seance::lockForUpdate()->findOrFail($seance->id);
            if (! $s->estOuverte()) {
                return 'Les inscriptions à cette séance sont fermées.';
            }
            if ($athlete->statut !== 'actif') {
                return "L'adhésion de $athlete->nom_complet n'est pas active.";
            }
            if ($s->athletes()->whereKey($athlete->id)->exists()) {
                return "$athlete->nom_complet participe déjà à cette séance.";
            }
            if ($s->athletes()->count() >= $s->capacite) {
                return 'Cette séance est complète.';
            }
            $s->athletes()->attach($athlete);

            return null;
        });

        return back()->with($erreur ? 'erreur' : 'succes', $erreur ?? "$athlete->nom_complet participe à la séance.");
    }

    public function desinscrire(Request $request, string $id, string $athleteId): RedirectResponse
    {
        $seance = $this->trouver($id);
        $moi = $request->user()->athlete;
        $soiMeme = $moi && (string) $moi->id === $athleteId && $seance->estOuverte();
        abort_unless($soiMeme || $this->peutGerer($seance), 403);
        $seance->athletes()->detach($athleteId);

        return back()->with('succes', 'Inscription annulée.');
    }

    public function presences(Request $request, string $id): RedirectResponse
    {
        $seance = $this->trouver($id);
        $this->exigerGestion($seance);
        $presents = $request->validate(['presents' => ['array'], 'presents.*' => ['integer']])['presents'] ?? [];
        DB::table('inscriptions')->where('seance_id', $seance->id)->update(['present' => false]);
        DB::table('inscriptions')->where('seance_id', $seance->id)->whereIn('athlete_id', $presents)->update(['present' => true]);

        return back()->with('succes', 'Présences enregistrées.');
    }
}
