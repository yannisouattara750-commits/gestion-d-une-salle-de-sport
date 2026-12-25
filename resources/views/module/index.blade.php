@extends('layouts.app')
@section('titre', $titre)
@section('contenu')
@php $actifs = array_filter(request()->only(['q', ...array_keys($filtres)]), fn ($v) => is_string($v) && $v !== ''); $requete = request()->only(['q', 'tri', 'sens', ...array_keys($filtres)]); @endphp
<div class="entete">
    <h1>{{ $titre }}</h1>
    @if ($peutGerer)<a class="bouton principal" href="{{ route($route.'.create') }}">{{ $ajouter }}</a>@endif
</div>

<form class="filtres" method="get" action="{{ route($route.'.index') }}" role="search">
    <div class="champ recherche"><label for="q">Rechercher</label><input type="search" id="q" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}"></div>
    @foreach ($filtres as $cle => $filtre)
        <div class="champ"><label for="{{ $cle }}">{{ $filtre['libelle'] }}</label>
            <select id="{{ $cle }}" name="{{ $cle }}" data-envoi>
                <option value="">Tous</option>
                @foreach ($filtre['options'] as $valeur => $texte)<option value="{{ $valeur }}" @selected(request($cle) === (string) $valeur)>{{ $texte }}</option>@endforeach
            </select></div>
    @endforeach
    <input type="hidden" name="tri" value="{{ $tri }}"><input type="hidden" name="sens" value="{{ $sens }}">
    <button class="bouton">Rechercher</button>
    @if ($actifs)<a class="effacer" href="{{ route($route.'.index') }}">Effacer les filtres</a>@endif
</form>

<div class="outils">
    <p>{{ $elements->total() }} {{ $elements->total() > 1 ? 'résultats' : 'résultat' }}</p>
    <div class="actions">
        <a href="{{ route($route.'.imprimer', $requete) }}" target="_blank" rel="noopener">Imprimer</a>
        <a href="{{ route($route.'.export', ['pdf'] + $requete) }}">Exporter en PDF</a>
        <a href="{{ route($route.'.export', ['xlsx'] + $requete) }}">Exporter en Excel</a>
        <a href="{{ route($route.'.export', ['csv'] + $requete) }}">Exporter en CSV</a>
        @if ($peutGerer)<button type="button" class="lien" data-ouvre="import">Importer</button>@endif
    </div>
</div>

@if ($elements->isEmpty())
    <div class="vide">
        @if ($actifs)<p>Aucun résultat pour cette recherche.</p><a href="{{ route($route.'.index') }}">Effacer les filtres</a>
        @else<p>Rien à afficher pour le moment.</p>@if ($peutGerer)<a href="{{ route($route.'.create') }}">{{ $ajouter }}</a>@endif @endif
    </div>
@else
<table class="liste">
    <thead><tr>
        @foreach ($colonnes as $cle => $c)
            @if (isset($c['tri']))
                <th scope="col" @if ($tri === $cle) aria-sort="{{ $sens === 'asc' ? 'ascending' : 'descending' }}" @endif>
                    <a href="{{ route($route.'.index', ['tri' => $cle, 'sens' => $tri === $cle && $sens === 'asc' ? 'desc' : 'asc'] + $requete) }}">{{ $c['libelle'] }}<span class="fleche" aria-hidden="true">{{ $tri === $cle ? ($sens === 'asc' ? '▲' : '▼') : '' }}</span></a></th>
            @else<th scope="col">{{ $c['libelle'] }}</th>@endif
        @endforeach
        <th scope="col"><span class="lecteur">Actions</span></th>
    </tr></thead>
    <tbody>
    @foreach ($elements as $e)
        <tr>
            @foreach ($colonnes as $cle => $c)
                @php $texte = ($c['valeur'])($e); @endphp
                <td data-label="{{ $c['libelle'] }}" @class(['premier' => $loop->first])>
                    @if ($loop->first)<a href="{{ route($route.'.show', $e->id) }}">{{ $texte }}</a>
                    @elseif (($c['vue'] ?? '') === 'etat')<span class="etat etat-{{ $e->$cle }}">{{ $texte }}</span>
                    @elseif (($c['vue'] ?? '') === 'barre')<span class="remplissage"><x-barre :inscrits="$e->athletes_count" :capacite="$e->capacite" /><span aria-hidden="true">{{ $texte }}</span></span>
                    @else{{ $texte ?: '–' }}@endif
                </td>
            @endforeach
            <td class="ligne-actions">
                @if ($module->autorise($e))
                    <a href="{{ route($route.'.edit', $e->id) }}" aria-label="Modifier {{ $module->nommer($e) }}">Modifier</a>
                    @unless ($route === 'comptes' && $e->id === auth()->id())
                    <form method="post" action="{{ route($route.'.destroy', $e->id) }}" data-confirme="Supprimer {{ $module->nommer($e) }} ? Cette action est définitive.">@csrf @method('delete')<button class="lien danger" aria-label="Supprimer {{ $module->nommer($e) }}">Supprimer</button></form>
                    @endunless
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
{{ $elements->links() }}
@endif

@if ($peutGerer)
<dialog id="import" aria-labelledby="import-titre">
    <h2 id="import-titre">Importer des données</h2>
    <ol>
        <li><a href="{{ route($route.'.modele') }}">Téléchargez le modèle</a> et ouvrez-le dans Excel.</li>
        <li>Remplissez une ligne par enregistrement, avec les dates au format jour/mois/année.</li>
        <li>Enregistrez-le en « CSV UTF-8 », puis envoyez-le ici.</li>
    </ol>
    <p>Si une ligne contient une erreur, rien n'est importé.</p>
    @if ($route === 'comptes')<p>Les personnes importées choisiront leur mot de passe avec « Mot de passe oublié ».</p>@endif
    <form method="post" action="{{ route($route.'.import') }}" enctype="multipart/form-data">@csrf
        <div class="champ"><label for="fichier">Fichier CSV, 2 Mo maximum</label><input type="file" id="fichier" name="fichier" accept=".csv,.txt" required></div>
        <div class="boutons"><button class="bouton principal">Importer</button><button type="button" class="bouton" data-ferme>Annuler</button></div>
    </form>
</dialog>
@endif
@endsection
