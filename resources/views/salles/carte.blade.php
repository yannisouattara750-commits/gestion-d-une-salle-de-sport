@extends('layouts.app')
@section('titre', 'Trouver une salle')
@push('styles')<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">@endpush
@push('scripts')<script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script><script src="{{ asset('js/carte.js') }}" defer></script>@endpush
@section('contenu')
<div class="entete"><h1>Trouver une salle</h1><button type="button" class="bouton principal" id="localiser">Utiliser ma position</button></div>
<p id="etat-position" role="status">Votre position sert à classer les salles par distance. Elle reste dans votre navigateur.</p>
@if ($salles->isEmpty())<div class="vide"><p>Aucune salle n'est encore enregistrée.</p></div>
@else
<div class="carte-grille">
    <ol id="salles-liste" class="salles-liste">
        @foreach ($salles as $i => $s)
        <li data-index="{{ $i }}"><h2><a href="{{ $s['url'] }}">{{ $s['nom'] }}</a></h2><p>{{ $s['adresse'] }}, {{ $s['ville'] }}</p>
            @if ($s['horaires'])<p>{{ $s['horaires'] }}</p>@endif
            <p class="distance" hidden></p>
            <p class="salle-actions"><button type="button" class="lien" data-montre="{{ $i }}">Voir sur la carte</button>
            <a href="https://www.openstreetmap.org/directions?to={{ $s['latitude'] }}%2C{{ $s['longitude'] }}" target="_blank" rel="noopener" data-itineraire>Itinéraire</a></p></li>
        @endforeach
    </ol>
    <div id="carte" class="carte haute" data-salles="{{ json_encode($salles) }}" aria-label="Carte des salles"></div>
</div>
@endif
@endsection
