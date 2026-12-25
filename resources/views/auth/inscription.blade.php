@extends('layouts.invite')
@section('titre', 'Créer un compte')
@section('contenu')
<h1>Créer un compte</h1>
<form method="post" action="{{ route('inscription') }}">@csrf
    <x-champ nom="prenom" libelle="Prénom" requis auto="given-name" />
    <x-champ nom="nom" libelle="Nom" requis auto="family-name" />
    <x-champ nom="email" libelle="E-mail" type="email" requis auto="email" />
    <x-champ nom="password" libelle="Mot de passe" type="password" requis aide="10 caractères minimum, avec lettres et chiffres" auto="new-password" />
    <x-champ nom="password_confirmation" libelle="Confirmez le mot de passe" type="password" requis auto="new-password" />
    <button class="bouton principal plein">Créer un compte</button>
</form>
<p>Déjà inscrit ? <a href="{{ route('login') }}">Se connecter</a></p>
@endsection
