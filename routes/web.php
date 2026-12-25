<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\AthleteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EquipementController;
use App\Http\Controllers\FichePaieController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SalleController;
use App\Http\Controllers\SeanceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('connexion', 'auth.connexion')->name('login');
    Route::view('inscription', 'auth.inscription')->name('inscription');
    Route::view('mot-de-passe-oublie', 'auth.oubli')->name('password.request');
    Route::get('nouveau-mot-de-passe/{token}', fn (string $token) => view('auth.reinitialiser', ['token' => $token]))->name('password.reset');

    Route::post('connexion', [AuthController::class, 'connecter'])->middleware('throttle:20,1');
    Route::middleware('throttle:comptes')->group(function () {
        Route::post('inscription', [AuthController::class, 'inscrire']);
        Route::post('mot-de-passe-oublie', [AuthController::class, 'envoyerLien'])->name('password.email');
        Route::post('nouveau-mot-de-passe', [AuthController::class, 'reinitialiser'])->name('password.update');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/', AccueilController::class)->name('accueil');
    Route::post('deconnexion', [AuthController::class, 'deconnecter'])->name('logout');

    Route::get('profil', [ProfilController::class, 'edit'])->name('profil');
    Route::put('profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::get('profil/photo', [ProfilController::class, 'photo'])->name('profil.photo');
    Route::put('profil/mot-de-passe', [ProfilController::class, 'motDePasse'])->middleware('throttle:comptes')->name('profil.motdepasse');
    Route::delete('profil', [ProfilController::class, 'supprimer'])->middleware('throttle:comptes')->name('profil.supprimer');

    Route::get('salles/carte', [SalleController::class, 'carte'])->name('salles.carte');

    // Les autorisations par rôle sont vérifiées dans ModuleController.
    foreach ([
        'salles' => SalleController::class,
        'equipements' => EquipementController::class,
        'athletes' => AthleteController::class,
        'seances' => SeanceController::class,
        'paiements' => PaiementController::class,
        'fiches-paie' => FichePaieController::class,
        'comptes' => UserController::class,
    ] as $module => $controleur) {
        Route::controller($controleur)->prefix($module)->name($module.'.')->whereNumber('id')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('nouveau', 'create')->name('create');
            Route::get('imprimer', 'imprimer')->name('imprimer');
            Route::middleware('throttle:fichiers')->group(function () {
                Route::get('export/{format}', 'exporter')->whereIn('format', ['csv', 'xlsx', 'pdf'])->name('export');
                Route::get('modele', 'gabarit')->name('modele');
                Route::post('import', 'importer')->name('import');
                Route::get('{id}/document', 'document')->name('document');
            });
            Route::get('{id}', 'show')->name('show');
            Route::get('{id}/modifier', 'edit')->name('edit');
            Route::put('{id}', 'update')->name('update');
            Route::delete('{id}', 'destroy')->name('destroy');
        });
    }

    Route::controller(SeanceController::class)->prefix('seances/{id}')->name('seances.')->whereNumber(['id', 'athlete'])->group(function () {
        Route::post('inscriptions', 'inscrire')->name('inscrire');
        Route::delete('inscriptions/{athlete}', 'desinscrire')->name('desinscrire');
        Route::put('presences', 'presences')->name('presences');
    });
});
