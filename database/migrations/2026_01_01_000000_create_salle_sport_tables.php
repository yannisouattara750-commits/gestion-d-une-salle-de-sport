<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salles', function (Blueprint $table) {
            $table->id();
            $table->string('nom')->unique();
            $table->string('adresse');
            $table->string('ville')->index();
            $table->string('telephone', 30)->nullable();
            $table->string('horaires')->nullable();
            $table->unsignedInteger('capacite')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();
        });

        Schema::create('equipements', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->string('nom');
            $table->string('categorie', 30)->index();
            $table->string('marque')->nullable();
            $table->unsignedInteger('quantite')->default(1);
            $table->string('etat', 30)->default('bon')->index();
            $table->date('date_achat')->nullable();
            $table->decimal('prix', 12, 2)->nullable();
            $table->foreignId('salle_id')->nullable()->constrained('salles')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('athletes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('salle_id')->nullable()->constrained('salles')->nullOnDelete();
            $table->string('nom');
            $table->string('prenom');
            $table->string('email')->unique();
            $table->string('telephone', 30)->nullable();
            $table->string('sexe', 10)->nullable();
            $table->date('date_naissance')->nullable();
            $table->string('abonnement', 30)->default('aucun')->index();
            $table->string('statut', 30)->default('actif')->index();
            $table->date('date_inscription');
            $table->date('date_fin')->nullable();
            $table->text('objectif')->nullable();
            $table->timestamps();
            $table->index(['nom', 'prenom']);
        });

        Schema::create('seances', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            $table->string('discipline', 30)->index();
            $table->foreignId('salle_id')->constrained('salles')->restrictOnDelete();
            $table->foreignId('coach_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('debut')->index();
            $table->unsignedInteger('duree');
            $table->unsignedInteger('capacite');
            $table->string('statut', 30)->default('planifiee')->index();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seance_id')->constrained('seances')->cascadeOnDelete();
            $table->foreignId('athlete_id')->constrained('athletes')->cascadeOnDelete();
            $table->boolean('present')->default(false);
            $table->timestamps();
            $table->unique(['seance_id', 'athlete_id']);
        });

        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 30)->nullable()->unique();
            $table->foreignId('athlete_id')->constrained('athletes')->restrictOnDelete();
            $table->string('objet');
            $table->decimal('montant', 12, 2);
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->string('mode', 30);
            $table->string('statut', 30)->default('paye')->index();
            $table->date('date_paiement')->index();
            $table->timestamps();
        });

        Schema::create('fiches_paie', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->char('periode', 7)->index();
            $table->decimal('heures', 6, 2);
            $table->decimal('taux_horaire', 10, 2);
            $table->decimal('primes', 12, 2)->default(0);
            $table->decimal('retenues', 12, 2)->default(0);
            $table->decimal('net', 12, 2);
            $table->string('statut', 30)->default('a_payer')->index();
            $table->date('date_versement')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'periode']);
        });
    }

    public function down(): void
    {
        foreach (['fiches_paie', 'paiements', 'inscriptions', 'seances', 'athletes', 'equipements', 'salles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
