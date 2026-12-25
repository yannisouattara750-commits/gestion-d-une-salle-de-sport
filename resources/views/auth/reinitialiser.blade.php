@extends('layouts.invite')
@section('titre', 'Nouveau mot de passe')
@section('contenu')
<h1>Nouveau mot de passe</h1>
<form method="post" action="{{ route('password.update') }}">@csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-champ nom="email" libelle="E-mail" type="email" :valeur="request('email')" requis auto="email" />
    <x-champ nom="password" libelle="Nouveau mot de passe" type="password" requis aide="10 caractères minimum, avec lettres et chiffres" auto="new-password" />
    <x-champ nom="password_confirmation" libelle="Confirmez le mot de passe" type="password" requis auto="new-password" />
    <button class="bouton principal plein">Changer le mot de passe</button>
</form>
@endsection
