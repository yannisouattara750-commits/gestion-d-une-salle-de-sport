@extends('layouts.app')
@section('titre', $module->nommer($element))
@section('contenu')
@include('module.tete')
<div class="remplissage grand"><x-barre :inscrits="$element->athletes_count" :capacite="$element->capacite" />
    <p><strong>{{ $element->athletes_count }}</strong> inscrits sur {{ $element->capacite }} places</p></div>

@if ($monAthlete && auth()->user()->aRole('membre'))
    @if ($inscrit)
        <div class="message succes"><p>Vous participez à cette séance.</p>
        @if ($element->estOuverte())<form method="post" action="{{ route('seances.desinscrire', [$element->id, $monAthlete->id]) }}" data-confirme="Annuler votre inscription à cette séance ?">@csrf @method('delete')<button class="bouton">Annuler mon inscription</button></form>@endif</div>
    @elseif ($element->estOuverte() && $element->athletes_count < $element->capacite)
        <form method="post" action="{{ route('seances.inscrire', $element->id) }}">@csrf<button class="bouton principal">M'inscrire à la séance</button></form>
    @else<p>{{ $element->estOuverte() ? 'Cette séance est complète.' : 'Les inscriptions sont fermées.' }}</p>@endif
@elseif (auth()->user()->aRole('membre') && $element->estOuverte())
    <p class="message erreur">Votre compte n'est pas encore lié à une fiche d'athlète. Demandez à l'accueil de votre salle de le faire pour réserver.</p>
@endif

<dl class="details">
    @foreach ($details as $libelle => $valeur)<div><dt>{{ $libelle }}</dt><dd>{{ $valeur === null || $valeur === '' ? '–' : $valeur }}</dd></div>@endforeach
</dl>

@if ($gere)
<section>
    <h2>Participants</h2>
    @if ($element->estOuverte() && $element->athletes_count < $element->capacite)
    <form class="filtres" method="post" action="{{ route('seances.inscrire', $element->id) }}">@csrf
        <div class="champ"><label for="athlete_id">Athlète</label><select id="athlete_id" name="athlete_id" required><option value="">Choisir</option>@foreach ($disponibles as $id => $nom)<option value="{{ $id }}">{{ $nom }}</option>@endforeach</select></div>
        <button class="bouton">Inscrire</button>
    </form>
    @endif
    @if ($participants->isEmpty())<p>Personne n'est encore inscrit.</p>
    @else
    <form id="presences" method="post" action="{{ route('seances.presences', $element->id) }}">@csrf @method('put')</form>
    <ul class="participants">
        @foreach ($participants as $p)
        <li><label><input type="checkbox" form="presences" name="presents[]" value="{{ $p->id }}" @checked($p->pivot->present)> {{ $p->nom_complet }}</label>
            <form method="post" action="{{ route('seances.desinscrire', [$element->id, $p->id]) }}" data-confirme="Retirer {{ $p->nom_complet }} de la séance ?">@csrf @method('delete')<button class="lien danger" aria-label="Retirer {{ $p->nom_complet }}">Retirer</button></form></li>
        @endforeach
    </ul>
    <p class="aide">Cochez les personnes présentes.</p>
    <button class="bouton principal" form="presences">Enregistrer les présences</button>
    @endif
</section>
@endif
@endsection
