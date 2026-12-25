@extends('layouts.invite')
@section('titre', 'Mot de passe oublié')
@section('contenu')
<h1>Mot de passe oublié</h1>
<p>Indiquez votre e-mail pour recevoir un lien de réinitialisation.</p>
<form method="post" action="{{ route('password.email') }}">@csrf
    <x-champ nom="email" libelle="E-mail" type="email" requis auto="email" />
    <button class="bouton principal plein">Envoyer le lien</button>
</form>
<p><a href="{{ route('login') }}">Retour à la connexion</a></p>
@endsection
