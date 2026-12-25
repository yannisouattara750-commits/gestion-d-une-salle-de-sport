<?php

namespace App\Http\Controllers;

use App\Support\Format;
use App\Support\Tableur;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Base commune de tous les modules : liste, recherche, filtres, tri, ajout,
 * modification, suppression, impression, import, export et PDF.
 * Chaque module décrit seulement ses colonnes, ses champs et ses règles.
 */
abstract class ModuleController extends Controller
{
    protected const MAX_IMPORT = 1000;

    protected const MAX_PDF = 500;

    /** @var class-string<Model> */
    protected string $modele;

    protected string $route;

    protected string $titre;

    protected string $singulier;

    /** Libellé du bouton d'ajout. */
    protected string $ajouter;

    /** Rôles autorisés à consulter, puis à modifier. */
    protected array $voir = ['admin'];

    protected array $gerer = ['admin'];

    protected array $relations = [];

    /** Colonnes de recherche ; « relation.colonne » est accepté. */
    protected array $recherche = [];

    protected string $triDefaut = 'id';

    protected string $sensDefaut = 'desc';

    protected ?string $libelleDocument = null;

    /** clé => [libelle, valeur (closure), tri (colonne, closure ou null), vue] */
    abstract protected function colonnes(): array;

    /** clé => [libelle, type, options, requis, aide] */
    abstract protected function champs(?Model $element = null): array;

    abstract protected function regles(?Model $element): array;

    abstract public function nommer(Model $element): string;

    /** clé (colonne SQL) => [libelle, options] */
    protected function filtres(): array
    {
        return [];
    }

    protected function requete(): Builder
    {
        return $this->modele::query()->with($this->relations);
    }

    /** Peut modifier ce module, ou cet élément précis. */
    protected function peutGerer(?Model $element = null): bool
    {
        return request()->user()->aRole(...$this->gerer);
    }

    /** Dernière étape avant l'enregistrement : valeurs calculées, contrôles métier. */
    protected function preparer(array $donnees, ?Model $element): array
    {
        return $donnees;
    }

    protected function enregistrer(?Model $element, array $donnees): Model
    {
        $element ??= new $this->modele;
        $element->fill($donnees)->save();

        return $element;
    }

    protected function avantSuppression(Model $element): void {}

    protected function exigerVue(): void
    {
        abort_unless(request()->user()->aRole(...$this->voir), 403);
    }

    protected function exigerGestion(?Model $element = null): void
    {
        $this->exigerVue();
        abort_unless($this->peutGerer($element), 403);
    }

    protected function trouver(string $id): Model
    {
        $this->exigerVue();

        return $this->requete()->findOrFail($id);
    }

    protected function partage(): array
    {
        return [
            'module' => $this,
            'route' => $this->route,
            'titre' => $this->titre,
            'singulier' => $this->singulier,
            'ajouter' => $this->ajouter,
            'peutGerer' => $this->peutGerer(),
        ];
    }

    public function autorise(Model $element): bool
    {
        return $this->peutGerer($element);
    }

    protected function requeteFiltree(Request $request): Builder
    {
        $requete = $this->requete();
        $texte = is_string($request->query('q')) ? $request->query('q') : '';
        // Chaque mot doit être trouvé dans au moins une colonne.
        foreach (array_slice(preg_split('/\s+/', $texte, -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $mot) {
            $requete->where(function (Builder $q) use ($mot) {
                foreach ($this->recherche as $colonne) {
                    if (str_contains($colonne, '.')) {
                        [$relation, $champ] = explode('.', $colonne);
                        $q->orWhereRelation($relation, $champ, 'like', "%$mot%");
                    } else {
                        $q->orWhere($q->qualifyColumn($colonne), 'like', "%$mot%");
                    }
                }
            });
        }
        foreach ($this->filtres() as $cle => $filtre) {
            $valeur = $request->query($cle);
            if (is_string($valeur) && array_key_exists($valeur, $filtre['options'])) {
                $requete->where($cle, $valeur);
            }
        }
        [$tri, $sens] = $this->tri($request);
        $colonne = $this->colonnes()[$tri]['tri'] ?? $tri;
        $requete->orderBy($colonne instanceof \Closure ? $colonne() : $colonne, $sens);

        return $requete->orderBy('id', $sens);
    }

    /** N'accepte que les colonnes déclarées triables. */
    protected function tri(Request $request): array
    {
        $tri = $request->query('tri');
        $sens = $request->query('sens') === 'desc' ? 'desc' : 'asc';
        if (is_string($tri) && isset($this->colonnes()[$tri]['tri'])) {
            return [$tri, $sens];
        }

        return [$this->triDefaut, $this->sensDefaut];
    }

    public function index(Request $request): View
    {
        $this->exigerVue();
        [$tri, $sens] = $this->tri($request);

        return view('module.index', $this->partage() + [
            'elements' => $this->requeteFiltree($request)->paginate(15)->withQueryString(),
            'colonnes' => $this->colonnes(),
            'filtres' => $this->filtres(),
            'tri' => $tri,
            'sens' => $sens,
        ]);
    }

    public function create(): View
    {
        $this->exigerGestion();

        return view('module.form', $this->partage() + ['element' => null, 'champs' => $this->champs()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->exigerGestion();
        $element = $this->enregistrer(null, $this->preparer($request->validate($this->regles(null), [], $this->attributs()), null));

        return redirect()->route($this->route.'.show', $element)->with('succes', 'Enregistré : '.$this->nommer($element).'.');
    }

    public function show(string $id): View
    {
        $element = $this->trouver($id);

        return view($this->vueDetail(), $this->partage() + [
            'element' => $element,
            'details' => $this->details($element),
            'document' => $this->libelleDocument,
        ]);
    }

    protected function vueDetail(): string
    {
        return 'module.show';
    }

    public function edit(string $id): View
    {
        $element = $this->trouver($id);
        $this->exigerGestion($element);

        return view('module.form', $this->partage() + ['element' => $element, 'champs' => $this->champs($element)]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $element = $this->trouver($id);
        $this->exigerGestion($element);
        $donnees = $this->preparer($request->validate($this->regles($element), [], $this->attributs()), $element);
        $this->enregistrer($element, $donnees);

        return redirect()->route($this->route.'.show', $element)->with('succes', 'Modifications enregistrées.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $element = $this->trouver($id);
        $this->exigerGestion($element);
        $this->avantSuppression($element);
        $nom = $this->nommer($element);
        try {
            $element->delete();
        } catch (QueryException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }

            return back()->with('erreur', "$nom ne peut pas être supprimé : d'autres enregistrements en dépendent (séances, paiements ou fiches de paie).");
        }

        return redirect()->route($this->route.'.index')->with('succes', "Supprimé : $nom.");
    }

    public function imprimer(Request $request): View
    {
        $this->exigerVue();

        return view('module.imprimer', $this->partage() + [
            'elements' => $this->requeteFiltree($request)->limit(2000)->get(),
            'colonnes' => $this->colonnes(),
        ]);
    }

    public function exporter(Request $request, string $format)
    {
        $this->exigerVue();
        $fichier = Str::slug($this->titre).'-'.now()->format('Y-m-d').'.'.$format;
        $requete = $this->requeteFiltree($request);

        if ($format === 'pdf') {
            if ((clone $requete)->count() > static::MAX_PDF) {
                return back()->with('erreur', 'Le PDF est limité à '.static::MAX_PDF.' lignes. Filtrez la liste, ou exportez-la en Excel.');
            }

            return Pdf::loadView('pdf.liste', $this->partage() + ['elements' => $requete->get(), 'colonnes' => $this->colonnes()])
                ->setPaper('a4', 'landscape')->download($fichier);
        }

        $champs = $this->champsTableur();
        $lignes = (function () use ($champs, $requete) {
            yield array_column($champs, 'libelle');
            foreach ($requete->lazy(500) as $element) {
                yield array_map(fn ($cle) => $this->valeurTableur($element, $cle, $champs[$cle]), array_keys($champs));
            }
        })();

        return response()->download(Tableur::ecrire($format, $lignes), $fichier)->deleteFileAfterSend();
    }

    /** Fichier vide avec les bons en-têtes, à remplir avant l'import. */
    public function gabarit()
    {
        $this->exigerGestion();

        return response()->download(
            Tableur::ecrire('csv', [array_column($this->champsTableur(), 'libelle')]),
            'modele-'.Str::slug($this->titre).'.csv'
        )->deleteFileAfterSend();
    }

    public function importer(Request $request): RedirectResponse
    {
        $this->exigerGestion();
        $request->validate(['fichier' => ['required', 'file', 'max:2048', 'extensions:csv,txt']]);
        $fichier = $request->file('fichier');
        $retour = redirect()->route($this->route.'.index');
        try {
            $lignes = Tableur::lire($fichier->getRealPath(), static::MAX_IMPORT);
        } catch (Throwable) {
            return $retour->with('erreur', "Ce fichier n'a pas pu être lu. Depuis Excel, choisissez « Enregistrer sous », puis « CSV UTF-8 ».");
        }
        if (count($lignes) > static::MAX_IMPORT) {
            return $retour->with('erreur', 'Import limité à '.(static::MAX_IMPORT - 1).' lignes par fichier. Découpez le fichier.');
        }

        $champs = $this->champsTableur();
        $entete = array_map(fn ($t) => mb_strtolower(trim((string) $t)), array_shift($lignes) ?? []);
        $positions = [];
        $manquants = [];
        foreach ($champs as $cle => $champ) {
            $position = array_search(mb_strtolower($champ['libelle']), $entete, true);
            if ($position !== false) {
                $positions[$cle] = $position;
            } elseif ($champ['requis'] ?? false) {
                $manquants[] = $champ['libelle'];
            }
        }
        if ($manquants) {
            return $retour->with('erreur', 'Colonnes manquantes : '.implode(', ', $manquants).'. Rien n\'a été importé.');
        }

        $erreurs = [];
        $total = 0;
        DB::beginTransaction();
        try {
            $numero = 1;
            foreach ($lignes as $ligne) {
                $numero++;
                if (! array_filter($ligne, fn ($v) => $v !== null && $v !== '')) {
                    continue;
                }
                $donnees = [];
                foreach ($positions as $cle => $position) {
                    $valeur = Tableur::convertir($ligne[$position] ?? null, $champs[$cle]);
                    $donnees[$cle] = is_int($valeur) || is_float($valeur) ? (string) $valeur : $valeur;
                }
                try {
                    $valides = Validator::make($donnees, $this->reglesImport(), [], $this->attributs())->validate();
                    $this->enregistrer(null, $this->preparer($valides, null));
                    $total++;
                } catch (ValidationException $e) {
                    $erreurs[] = "Ligne $numero : ".implode(' ', $e->validator->errors()->all());
                }
            }
            $erreurs || $total === 0 ? DB::rollBack() : DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        if ($erreurs) {
            return $retour->with('erreur', 'Rien n\'a été importé. Corrigez ces lignes, puis réimportez le fichier.')
                ->with('details', array_slice($erreurs, 0, 20));
        }

        return $total ? $retour->with('succes', "Import terminé : $total ligne(s) ajoutée(s).")
            : $retour->with('erreur', 'Le fichier ne contient aucune ligne à importer.');
    }

    public function document(string $id)
    {
        $element = $this->trouver($id);

        return $this->pdf($element)->download(Str::slug($this->singulier.' '.$this->nommer($element)).'.pdf');
    }

    protected function pdf(Model $element)
    {
        return Pdf::loadView('pdf.fiche', $this->partage() + ['element' => $element, 'details' => $this->details($element)]);
    }

    protected function reglesImport(): array
    {
        return $this->regles(null);
    }

    /** Les champs échangés avec un tableur : jamais de mot de passe. */
    protected function champsTableur(): array
    {
        return array_filter($this->champs(), fn ($c) => ($c['type'] ?? '') !== 'password');
    }

    protected function valeurTableur(Model $element, string $cle, array $champ): mixed
    {
        $valeur = $element->$cle;

        return match (true) {
            $valeur === null => null,
            ($champ['type'] ?? '') === 'select' => (string) ($champ['options'][$valeur] ?? ''),
            ($champ['type'] ?? '') === 'date' => $valeur->format('d/m/Y'),
            ($champ['type'] ?? '') === 'datetime-local' => $valeur->format('d/m/Y H:i'),
            ($champ['type'] ?? '') === 'number' => (float) $valeur,
            default => (string) $valeur,
        };
    }

    /** libellé => valeur affichée, pour la fiche et son PDF. */
    protected function details(Model $element): array
    {
        $details = [];
        foreach ($this->champsTableur() as $cle => $champ) {
            $valeur = $this->valeurTableur($element, $cle, $champ);
            if (($champ['argent'] ?? false) && $valeur !== null) {
                $valeur = Format::argent($valeur);
            } elseif (is_float($valeur)) {
                $valeur = str_replace('.', ',', (string) $valeur);
            }
            $details[$champ['libelle']] = $valeur;
        }

        return $details;
    }

    protected function attributs(): array
    {
        return array_map(fn ($c) => '« '.$c['libelle'].' »', $this->champs());
    }
}
