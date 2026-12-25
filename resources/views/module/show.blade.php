@extends('layouts.app')
@section('titre', $module->nommer($element))
@if ($route === 'salles')
    @push('styles')<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">@endpush
    @push('scripts')<script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script><script src="{{ asset('js/carte.js') }}" defer></script>@endpush
@endif
@section('contenu')
@include('module.tete')
<dl class="details">
    @foreach ($details as $libelle => $valeur)<div><dt>{{ $libelle }}</dt><dd>{{ $valeur === null || $valeur === '' ? '–' : $valeur }}</dd></div>@endforeach
</dl>
@if ($route === 'salles')
    <div id="carte" class="carte" data-salles="{{ json_encode([$element->only('nom', 'adresse', 'ville', 'latitude', 'longitude') + ['url' => route('salles.show', $element->id)]]) }}" aria-label="Emplacement de la salle"></div>
@endif
@endsection
