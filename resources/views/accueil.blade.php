@extends('layouts.app')
@section('titre', 'Accueil')
@section('contenu')
@php $membre = auth()->user()->aRole('membre'); @endphp
<h1>Bonjour {{ auth()->user()->name }}</h1>
@if ($membre && $athlete)
    <p>Votre adhésion est <span class="etat etat-{{ $athlete->statut }}">{{ mb_strtolower(\App\Models\Athlete::STATUTS[$athlete->statut]) }}</span>@if ($athlete->date_fin) jusqu'au {{ $athlete->date_fin->format('d/m/Y') }}@endif.</p>
    @if ($athlete->seances->isNotEmpty())
    <section><h2>Vos réservations</h2><ul class="a-traiter">@foreach ($athlete->seances as $s)<li><a href="{{ route('seances.show', $s->id) }}">{{ $s->titre }}</a>, {{ $s->debut->translatedFormat('l j F à H:i') }}, {{ $s->salle->nom }}</li>@endforeach</ul></section>
    @endif
@endif
@if ($aTraiter)
<section><h2>À traiter</h2><ul class="a-traiter">
    @foreach ($aTraiter as [$nombre, $texte, $lien])<li><a href="{{ $lien }}"><strong>{{ $nombre }}</strong> {{ trans_choice($texte, $nombre) }}</a></li>@endforeach
</ul></section>
@endif
<section>
    <h2>{{ auth()->user()->aRole('coach') ? 'Vos prochaines séances' : 'Prochaines séances' }}</h2>
    @if ($seances->isEmpty())<div class="vide"><p>Aucune séance planifiée.</p>@unless ($membre)<a href="{{ route('seances.create') }}">Planifier une séance</a>@endunless</div>
    @else
    <ul class="planning">
        @foreach ($seances as $s)
        <li>
            <div class="quand"><strong>{{ $s->debut->translatedFormat('D j M') }}</strong><span>{{ $s->debut->format('H:i') }}</span></div>
            <div class="quoi"><a href="{{ route('seances.show', $s->id) }}">{{ $s->titre }}</a><span>{{ $s->salle->nom }}@if ($s->coach), avec {{ $s->coach->name }}@endif</span></div>
            <div class="remplissage"><x-barre :inscrits="$s->athletes_count" :capacite="$s->capacite" /><span aria-hidden="true">{{ $s->athletes_count >= $s->capacite ? 'Complet' : $s->athletes_count.' / '.$s->capacite }}</span></div>
        </li>
        @endforeach
    </ul>
    <p><a href="{{ route('seances.index') }}">Voir toutes les séances</a></p>
    @endif
</section>
@endsection
