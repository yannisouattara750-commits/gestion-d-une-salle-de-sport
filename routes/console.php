<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('salle:admin', function () {
    $donnees = [
        'name' => $this->ask('Nom complet'),
        'email' => $this->ask('E-mail'),
        'password' => $this->secret('Mot de passe'),
    ];
    $validation = Validator::make($donnees, [
        'name' => ['required', 'max:255'],
        'email' => ['required', 'email', 'unique:users'],
        'password' => ['required', Password::defaults()],
    ]);
    if ($validation->fails()) {
        foreach ($validation->errors()->all() as $erreur) {
            $this->error($erreur);
        }

        return 1;
    }
    $user = new User($donnees);
    $user->role = 'admin';
    $user->save();
    $this->info('Administrateur créé.');

    return 0;
})->purpose('Crée un compte administrateur');
