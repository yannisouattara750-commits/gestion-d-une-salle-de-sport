@extends('layouts.app')
@section('titre', $element ? 'Modifier '.$module->nommer($element) : $ajouter)
@if ($route === 'salles')
    @push('styles')<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">@endpush
    @push('scripts')<script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script><script src="{{ asset('js/carte.js') }}" defer></script>@endpush
@endif
@section('contenu')
<p class="retour"><a href="{{ $element ? route($route.'.show', $element->id) : route($route.'.index') }}">Retour</a></p>
<h1>{{ $element ? 'Modifier '.$module->nommer($element) : $ajouter }}</h1>
@if ($errors->any())<p class="message erreur" role="alert">Le formulaire contient {{ $errors->count() > 1 ? $errors->count().' erreurs' : 'une erreur' }}. Corrigez les champs signalés.</p>@endif
<form class="formulaire" method="post" action="{{ $element ? route($route.'.update', $element->id) : route($route.'.store') }}">
    @csrf @if ($element) @method('put') @endif
    <div class="grille">
    @foreach ($champs as $cle => $c)
        @php
            $type = $c['type'] ?? 'text';
            $valeur = $element ? $element->$cle : ($c['defaut'] ?? null);
            if ($valeur instanceof \DateTimeInterface) $valeur = $valeur->format($type === 'date' ? 'Y-m-d' : 'Y-m-d\TH:i');
        @endphp
        <x-champ :nom="$cle" :libelle="$c['libelle'].(($c['argent'] ?? false) ? ' ('.config('salle.devise').')' : '')" :type="$type" :valeur="$valeur" :options="$c['options'] ?? []" :requis="$c['requis'] ?? false" :aide="$c['aide'] ?? null" :pas="$c['pas'] ?? null" :auto="$type === 'password' ? 'new-password' : null" />
    @endforeach
    </div>
    @if ($route === 'salles')<div id="carte" class="carte petite" data-choix aria-label="Carte pour placer la salle"></div>@endif
    <div class="boutons"><button class="bouton principal">Enregistrer</button><a class="bouton" href="{{ $element ? route($route.'.show', $element->id) : route($route.'.index') }}">Annuler</a></div>
</form>
@endsection
