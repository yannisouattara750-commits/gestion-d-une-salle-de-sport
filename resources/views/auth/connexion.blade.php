@extends('layouts.invite')
@section('titre', 'Connexion')
@section('contenu')
<h1>Connexion</h1>
<form method="post" action="{{ route('login') }}">@csrf
    <x-champ nom="email" libelle="E-mail" type="email" requis auto="username" />
    <x-champ nom="password" libelle="Mot de passe" type="password" requis auto="current-password" />
    <label class="case"><input type="checkbox" name="remember" value="1"> Rester connecté</label>
    <button class="bouton principal plein">Se connecter</button>
</form>
<p><a href="{{ route('password.request') }}">Mot de passe oublié</a></p>
<p>Pas encore de compte ? <a href="{{ route('inscription') }}">Créer un compte</a></p>
@endsection
