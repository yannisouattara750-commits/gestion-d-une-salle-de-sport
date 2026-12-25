<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre') – {{ config('salle.nom') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('scripts')
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
@php
    $moi = auth()->user();
    $menu = [
        ['accueil', 'Accueil', 'accueil', true],
        ['seances.index', 'Séances', 'seances.*', true],
        ['athletes.index', $moi->aRole('membre') ? 'Mon adhésion' : 'Athlètes', 'athletes.*', true],
        ['equipements.index', 'Équipements', 'equipements.*', $moi->aRole('admin', 'coach')],
        ['salles.carte', 'Trouver une salle', 'salles.carte', true],
        ['salles.index', 'Salles', 'salles.*', true],
        ['paiements.index', $moi->aRole('membre') ? 'Mes factures' : 'Paiements', 'paiements.*', $moi->aRole('admin', 'membre')],
        ['fiches-paie.index', 'Fiches de paie', 'fiches-paie.*', $moi->aRole('admin', 'coach')],
        ['comptes.index', 'Comptes', 'comptes.*', $moi->aRole('admin')],
    ];
@endphp
<a class="evitement" href="#contenu">Aller au contenu</a>
<header class="cote">
    <div class="cote-tete">
        <a class="marque" href="{{ route('accueil') }}">{{ config('salle.nom') }}</a>
        <button type="button" class="menu-bouton" aria-expanded="false" aria-controls="menu">Menu</button>
    </div>
    <div class="cote-corps" id="menu">
        <nav aria-label="Navigation principale">
            @foreach ($menu as [$route, $libelle, $motif, $visible])
                @if ($visible)
                    @php $actif = request()->routeIs($motif) && ! ($route === 'salles.index' && request()->routeIs('salles.carte')); @endphp
                    <a href="{{ route($route) }}" @if ($actif) aria-current="page" @endif>{{ $libelle }}</a>
                @endif
            @endforeach
        </nav>
        <div class="moi">
            <a href="{{ route('profil') }}" @if (request()->routeIs('profil')) aria-current="page" @endif>
                @if ($moi->photo)<img src="{{ route('profil.photo') }}" alt="" width="36" height="36">@endif
                <span><strong>{{ $moi->name }}</strong><br>{{ \App\Models\User::ROLES[$moi->role] }}</span>
            </a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="lien-clair">Se déconnecter</button></form>
        </div>
    </div>
</header>
<main id="contenu">
    @include('components.messages')
    @yield('contenu')
</main>
</body>
</html>
