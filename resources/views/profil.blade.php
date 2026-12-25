@extends('layouts.app')
@section('titre', 'Mon profil')
@section('contenu')
<h1>Mon profil</h1>
<section>
    <h2>Mes informations</h2>
    <form class="formulaire" method="post" action="{{ route('profil.update') }}" enctype="multipart/form-data">@csrf @method('put')
        @if ($user->photo)<img class="photo" src="{{ route('profil.photo') }}" alt="Votre photo" width="96" height="96">@endif
        <div class="grille">
            <x-champ nom="name" libelle="Nom complet" :valeur="$user->name" requis auto="name" />
            <x-champ nom="email" libelle="E-mail" type="email" :valeur="$user->email" requis auto="email" />
            <x-champ nom="telephone" libelle="Téléphone" type="tel" :valeur="$user->telephone" auto="tel" />
            <x-champ nom="photo" libelle="Photo" type="file" aide="JPG, PNG ou WebP, 2 Mo maximum" />
            <x-champ nom="mot_de_passe" libelle="Mot de passe actuel" type="password" aide="Demandé seulement si vous changez d'e-mail" auto="current-password" />
        </div>
        <div class="boutons"><button class="bouton principal">Enregistrer</button><button type="button" class="bouton" data-imprime>Imprimer</button></div>
    </form>
</section>
<section>
    <h2>Mot de passe</h2>
    <form class="formulaire" method="post" action="{{ route('profil.motdepasse') }}">@csrf @method('put')
        <div class="grille">
            <x-champ nom="actuel" libelle="Mot de passe actuel" type="password" requis sac="motDePasse" auto="current-password" />
            <x-champ nom="password" libelle="Nouveau mot de passe" type="password" requis sac="motDePasse" aide="10 caractères minimum, avec lettres et chiffres" auto="new-password" />
            <x-champ nom="password_confirmation" libelle="Confirmez le nouveau mot de passe" type="password" requis sac="motDePasse" auto="new-password" />
        </div>
        <button class="bouton principal">Changer le mot de passe</button>
    </form>
</section>
<section>
    <h2>Supprimer mon compte</h2>
    <p>Votre accès sera supprimé définitivement. Votre fiche d'athlète et vos factures restent conservées par la salle.</p>
    <form class="formulaire" method="post" action="{{ route('profil.supprimer') }}" data-confirme="Supprimer définitivement votre compte ?">@csrf @method('delete')
        <div class="grille"><x-champ nom="confirmation" libelle="Mot de passe actuel" type="password" requis sac="suppression" auto="current-password" /></div>
        <button class="bouton danger">Supprimer mon compte</button>
    </form>
</section>
@endsection
