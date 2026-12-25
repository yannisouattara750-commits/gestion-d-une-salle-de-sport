<?php

namespace Database\Seeders;

use App\Models\Athlete;
use App\Models\Equipement;
use App\Models\FichePaie;
use App\Models\Paiement;
use App\Models\Salle;
use App\Models\Seance;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Données de démonstration fictives. À ne jamais charger en production. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Les données de démonstration ont des mots de passe publics. En production : php artisan salle:admin');
        }

        $compte = function (string $nom, string $email, string $role, ?float $taux = null) {
            $u = new User(['name' => $nom, 'email' => $email, 'password' => 'Motdepasse2026', 'taux_horaire' => $taux]);
            $u->role = $role;
            $u->save();

            return $u;
        };
        $compte('Claire Martin', 'admin@example.com', 'admin');
        $coachs = [$compte('Karim Benali', 'coach@example.com', 'coach', 22), $compte('Julie Moreau', 'julie@example.com', 'coach', 24.5)];
        $membre = $compte('Awa Diallo', 'membre@example.com', 'membre');

        $salles = collect([
            ['Le Plateau', '12 rue de la Forge', 'Paris', 48.8686, 2.3785, 180],
            ['La Fonte', '48 quai des Docks', 'Lyon', 45.7485, 4.8230, 120],
            ['Studio Tempo', '7 place du Marché', 'Bordeaux', 44.8412, -0.5740, 60],
        ])->map(fn ($s) => Salle::create(['nom' => $s[0], 'adresse' => $s[1], 'ville' => $s[2], 'latitude' => $s[3], 'longitude' => $s[4], 'capacite' => $s[5], 'telephone' => '01 99 00 00 00', 'horaires' => 'Lundi à samedi, 7 h à 22 h']));

        foreach ([
            ['TAP-001', 'Tapis de course', 'cardio', 8, 'bon', 3200], ['VEL-001', 'Vélo de biking', 'cardio', 15, 'neuf', 890],
            ['RAM-001', 'Rameur', 'cardio', 6, 'maintenance', 1150], ['BAR-020', 'Barre olympique 20 kg', 'poids_libres', 10, 'bon', 240],
            ['DIS-025', 'Disque 25 kg', 'poids_libres', 24, 'bon', 95], ['DIS-020', 'Disque 20 kg', 'poids_libres', 24, 'bon', 78],
            ['RAC-001', 'Cage à squat', 'musculation', 5, 'bon', 1450], ['PRE-001', 'Presse à cuisses', 'musculation', 2, 'hors_service', 2700],
            ['KET-016', 'Kettlebell 16 kg', 'accessoire', 12, 'neuf', 42], ['TAPIS-Y', 'Tapis de yoga', 'accessoire', 30, 'bon', 18],
        ] as $i => $e) {
            Equipement::create(['reference' => $e[0], 'nom' => $e[1], 'categorie' => $e[2], 'quantite' => $e[3], 'etat' => $e[4], 'prix' => $e[5], 'salle_id' => $salles[$i % 3]->id, 'date_achat' => today()->subMonths($i * 3 + 1)]);
        }

        $athletes = collect([
            ['Diallo', 'Awa', 'femme'], ['Petit', 'Hugo', 'homme'], ['Rossi', 'Elena', 'femme'], ['Nguyen', 'Minh', 'homme'], ['Garnier', 'Léa', 'femme'],
            ['Traoré', 'Moussa', 'homme'], ['Lambert', 'Chloé', 'femme'], ['Costa', 'Rui', 'homme'], ['Fournier', 'Inès', 'femme'], ['Weber', 'Lukas', 'homme'],
            ['Haddad', 'Nour', 'femme'], ['Blanc', 'Théo', 'homme'], ['Mercier', 'Zoé', 'femme'], ['Keller', 'Jonas', 'homme'],
        ])->map(fn ($a, $i) => Athlete::create([
            'nom' => $a[0], 'prenom' => $a[1], 'sexe' => $a[2], 'user_id' => $i === 0 ? $membre->id : null,
            'email' => $i === 0 ? $membre->email : "athlete$i@example.com", 'telephone' => sprintf('06 39 98 %02d %02d', $i, $i * 3),
            'date_naissance' => today()->subYears(20 + $i * 2)->subDays($i * 17), 'salle_id' => $salles[$i % 3]->id,
            'abonnement' => ['mensuel', 'annuel', 'trimestriel'][$i % 3], 'statut' => $i === 11 ? 'suspendu' : 'actif',
            'date_inscription' => today()->subMonths($i + 1), 'date_fin' => $i === 5 ? today()->subDays(4) : today()->addMonths($i % 5 + 1),
        ]));

        foreach ([
            ['Technique arraché', 'halterophilie', 1, 18, 10, 8], ['Circuit cardio', 'cardio', 1, 12, 16, 11], ['Yoga du matin', 'yoga', 2, 8, 12, 3],
            ['Force bas du corps', 'musculation', 3, 19, 8, 8], ['Boxe débutant', 'boxe', 4, 18, 14, 6], ['Cross-training', 'cross_training', 6, 10, 12, 0],
            ['Circuit cardio', 'cardio', -2, 12, 16, 9], ['Technique épaulé', 'halterophilie', -5, 18, 10, 7], ['Yoga du soir', 'yoga', -9, 19, 12, 10],
        ] as $i => [$titre, $discipline, $jours, $heure, $places, $inscrits]) {
            $s = Seance::create(['titre' => $titre, 'discipline' => $discipline, 'debut' => today()->addDays($jours)->setHour($heure), 'duree' => $i % 2 ? 90 : 60, 'capacite' => $places,
                'statut' => $jours < 0 ? 'terminee' : 'planifiee', 'salle_id' => $salles[$i % 3]->id, 'coach_id' => $coachs[$i % 2]->id]);
            $s->athletes()->attach($athletes->where('statut', 'actif')->take($inscrits)->pluck('id')->mapWithKeys(fn ($id) => [$id => ['present' => $jours < 0 && $id % 4 > 0]])->all());
        }

        foreach ($athletes as $i => $a) {
            Paiement::create(['athlete_id' => $a->id, 'objet' => 'Abonnement '.$a->abonnement, 'montant' => ['mensuel' => 39, 'trimestriel' => 105, 'annuel' => 390][$a->abonnement],
                'taux_tva' => 20, 'mode' => array_keys(Paiement::MODES)[$i % 5], 'statut' => $i % 6 === 4 ? 'en_attente' : 'paye', 'date_paiement' => today()->subDays($i * 3)]);
        }
        foreach ($coachs as $i => $c) {
            FichePaie::create(['user_id' => $c->id, 'periode' => now()->subMonthNoOverflow()->format('Y-m'), 'heures' => 62 + $i * 8.5, 'taux_horaire' => $c->taux_horaire, 'primes' => 80, 'retenues' => 310 + $i * 60, 'statut' => $i ? 'a_payer' : 'payee', 'date_versement' => $i ? null : today()->subDays(3)]);
        }
    }
}
