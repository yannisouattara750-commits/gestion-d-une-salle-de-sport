<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre') – {{ config('salle.nom') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body class="invite">
<div class="affiche">
    <p class="marque">{{ config('salle.nom') }}</p>
    <x-barre :inscrits="10" :capacite="10" decor />
    <p class="affiche-texte">Réservez une séance, suivez votre adhésion et trouvez la salle la plus proche.</p>
</div>
<main id="contenu">
    <div class="boite">
        @include('components.messages')
        @yield('contenu')
    </div>
</main>
</body>
</html>
