<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\Equipement;
use App\Models\FichePaie;
use App\Models\Paiement;
use App\Models\Salle;
use App\Models\Seance;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ModulesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = DatabaseSeeder::class;

    private const MODELES = ['salles' => Salle::class, 'equipements' => Equipement::class, 'athletes' => Athlete::class, 'seances' => Seance::class,
        'paiements' => Paiement::class, 'fiches-paie' => FichePaie::class, 'comptes' => User::class];

    private function comme(string $email): User
    {
        $u = User::firstWhere('email', $email.'@example.com');
        $this->flushSession();
        $this->actingAs($u);

        return $u;
    }

    private function donnees(string $module): array
    {
        $salle = Salle::first()->id;

        return [
            'salles' => ['nom' => 'Neuve', 'adresse' => '1 rue A', 'ville' => 'Lille', 'latitude' => 50.6, 'longitude' => 3.06],
            'equipements' => ['reference' => 'X-1', 'nom' => 'Banc', 'categorie' => 'musculation', 'quantite' => 2, 'etat' => 'bon', 'salle_id' => $salle],
            'athletes' => ['prenom' => 'Zed', 'nom' => 'Zola', 'email' => 'zed@example.com', 'abonnement' => 'annuel', 'statut' => 'actif', 'date_inscription' => '2026-01-05'],
            'seances' => ['titre' => 'Test', 'discipline' => 'boxe', 'salle_id' => $salle, 'debut' => '2031-05-01T10:00', 'duree' => 60, 'capacite' => 1, 'statut' => 'planifiee'],
            'paiements' => ['athlete_id' => Athlete::first()->id, 'objet' => 'Abo', 'montant' => 120, 'taux_tva' => 20, 'mode' => 'carte', 'statut' => 'paye', 'date_paiement' => '2026-02-01'],
            'fiches-paie' => ['user_id' => User::firstWhere('role', 'coach')->id, 'periode' => '2020-02', 'heures' => 10, 'taux_horaire' => 20, 'primes' => 50, 'retenues' => 30, 'statut' => 'a_payer'],
            'comptes' => ['name' => 'Bob', 'email' => 'bob@example.com', 'role' => 'coach', 'password' => 'Motdepasse2026'],
        ][$module];
    }

    public function test_cycle_complet_de_chaque_module(): void
    {
        $this->comme('admin');
        foreach (self::MODELES as $module => $modele) {
            $d = $this->donnees($module);
            $this->post("/$module", $d)->assertSessionHasNoErrors()->assertRedirect();
            $e = $modele::latest('id')->first();
            foreach (['', '/modifier'] as $suite) {
                $this->get("/$module/$e->id$suite")->assertOk();
            }
            $this->assertStringStartsWith('%PDF', $this->get("/$module/$e->id/document")->assertOk()->getContent());
            unset($d['password']);
            $this->put("/$module/$e->id", $d)->assertSessionHasNoErrors();
            $this->delete("/$module/$e->id")->assertRedirect("/$module");
            $this->assertModelMissing($e);
            $this->post("/$module", [])->assertSessionHasErrors();
        }
    }

    public function test_tri_recherche_et_filtres(): void
    {
        $this->comme('admin');
        foreach (array_keys(self::MODELES) as $module) {
            $html = $this->get("/$module")->assertOk()->getContent();
            preg_match_all('/tri=([a-z_]+)&amp;sens/', $html, $m);
            $this->assertNotEmpty($m[1]);
            foreach (array_unique($m[1]) as $tri) {
                $this->get("/$module?tri=$tri&sens=desc&q=a")->assertOk();
            }
            $this->get("/$module?tri=password&sens=x&q[]=1&statut[]=2")->assertOk();
            $this->get("/$module?q=".urlencode("' OR 1=1 --"))->assertOk();
        }
        $this->get('/athletes?q=awa+diallo')->assertSee('Diallo')->assertDontSee('Rossi');
        $this->get('/equipements?etat=maintenance')->assertSee('Rameur')->assertDontSee('Kettlebell');
        $this->get('/equipements?tri=prix&sens=desc')->assertSeeInOrder(['Tapis de course', 'Presse', 'Tapis de yoga']);
    }

    public function test_un_export_csv_se_reimporte_a_l_identique(): void
    {
        $this->comme('admin');
        Equipement::first()->update(['notes' => '=SOMME(A1)', 'prix' => 12.5]);
        Athlete::first()->update(['telephone' => '+33 6 00 00 00 00', 'objectif' => "Ligne 1; \"deux\"\nÉté"]);
        foreach (['fiches-paie', 'paiements', 'equipements', 'seances', 'athletes'] as $module) {
            $modele = self::MODELES[$module];
            $chemin = $this->get("/$module/export/csv")->assertOk()->baseResponse->getFile()->getPathname();
            $csv = file_get_contents($chemin);
            $this->assertStringNotContainsString(';=SOMME', $csv);
            $attributs = fn () => $modele::all()->map(fn ($e) => collect($e->getAttributes())->except(['id', 'numero', 'created_at', 'updated_at'])->map(fn ($v) => is_numeric($v) ? (float) $v : $v)->all())->sortBy(fn ($a) => json_encode($a))->values()->all();
            $avant = $attributs();
            if ($module === 'athletes') { // Les paiements dépendent des athlètes.
                Paiement::query()->delete();
            }
            $modele::query()->delete();
            $this->post("/$module/import", ['fichier' => UploadedFile::fake()->createWithContent('e.csv', $csv)])->assertSessionHas('succes');
            $this->assertEquals($avant, $attributs(), $module);
        }
    }

    public function test_import_annule_si_une_ligne_est_fausse(): void
    {
        $this->comme('admin');
        $avant = Equipement::count();
        $csv = "Référence,Nom,Catégorie,Quantité,État,Date d'achat\nA1,Banc,Cardio,1,Neuf,01/02/2026\nA2,Banc,Inconnue,1,Neuf,31/02/2026\n";
        $r = $this->post('/equipements/import', ['fichier' => UploadedFile::fake()->createWithContent('e.csv', mb_convert_encoding($csv, 'Windows-1252'))]);
        $r->assertSessionHas('erreur')->assertSessionHas('details', fn ($d) => count($d) === 1 && str_starts_with($d[0], 'Ligne 3'));
        $this->assertSame($avant, Equipement::count());
        $this->post('/equipements/import', ['fichier' => UploadedFile::fake()->createWithContent('e.csv', "a;b\n1;2")])->assertSessionHas('erreur');
        $this->post('/equipements/import', ['fichier' => UploadedFile::fake()->create('e.exe', 5)])->assertSessionHasErrors('fichier');
    }

    public function test_classeur_excel_valide(): void
    {
        $this->comme('admin');
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($this->get('/athletes/export/xlsx')->baseResponse->getFile()->getPathname()));
        $xml = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $this->assertCount(Athlete::count() + 1, $xml->sheetData->row);
    }

    public function test_reservation_d_un_membre(): void
    {
        $moi = $this->comme('membre')->athlete;
        $s = Seance::create($this->donnees('seances'));
        $this->get("/seances/$s->id")->assertSee('inscrire à la séance');
        $this->post("/seances/$s->id/inscriptions", ['athlete_id' => Athlete::find($moi->id + 1)->id])->assertSessionHas('succes');
        $this->assertSame([$moi->id], $s->athletes()->pluck('athletes.id')->all());
        $this->post("/seances/$s->id/inscriptions")->assertSessionHas('erreur');
        $this->delete("/seances/$s->id/inscriptions/".($moi->id + 1))->assertForbidden();
        $this->delete("/seances/$s->id/inscriptions/$moi->id")->assertSessionHas('succes');

        $s->athletes()->attach($moi->id + 1);
        $this->post("/seances/$s->id/inscriptions")->assertSessionHas('erreur', 'Cette séance est complète.');
        $this->get("/seances/$s->id")->assertDontSee(Athlete::find($moi->id + 1)->nom_complet);
        $this->get("/seances/$s->id/document")->assertForbidden();
        $this->put("/seances/$s->id/presences")->assertForbidden();
        $s->update(['debut' => now()->subHour(), 'capacite' => 5]);
        $this->post("/seances/$s->id/inscriptions")->assertSessionHas('erreur');
    }

    public function test_un_coach_gere_ses_seances_seulement(): void
    {
        $moi = $this->comme('coach');
        $autre = User::firstWhere('email', 'julie@example.com');
        $this->post('/seances', ['coach_id' => $autre->id] + $this->donnees('seances'))->assertSessionHasNoErrors();
        $s = Seance::latest('id')->first();
        $this->assertSame($moi->id, $s->coach_id);
        $this->post('/seances', ['debut' => '2031-05-01T10:30'] + $this->donnees('seances'))->assertSessionHasErrors('debut');
        $this->post('/seances', ['debut' => '2031-05-01T11:00'] + $this->donnees('seances'))->assertSessionHasNoErrors();
        $a = Athlete::first();
        $this->post("/seances/$s->id/inscriptions", ['athlete_id' => $a->id])->assertSessionHas('succes');
        $this->put("/seances/$s->id/presences", ['presents' => [$a->id]])->assertSessionHas('succes');
        $this->assertEquals(1, $s->athletes()->first()->pivot->present);
        $s2 = Seance::where('coach_id', $autre->id)->first();
        $this->put("/seances/$s2->id", $this->donnees('seances'))->assertForbidden();
        $this->delete("/seances/$s2->id")->assertForbidden();
        $this->post("/seances/$s2->id/inscriptions", ['athlete_id' => $a->id])->assertForbidden();
    }

    public function test_fiche_de_paie_calculee(): void
    {
        $this->comme('admin');
        $coach = User::firstWhere('email', 'coach@example.com');
        Seance::create(['coach_id' => $coach->id, 'debut' => '2021-03-31T22:00', 'duree' => 90, 'statut' => 'terminee'] + $this->donnees('seances'));
        Seance::create(['coach_id' => $coach->id, 'debut' => '2021-04-01T08:00', 'duree' => 90, 'statut' => 'terminee'] + $this->donnees('seances'));
        $d = ['user_id' => $coach->id, 'periode' => '2021-03', 'retenues' => 3, 'statut' => 'a_payer'];
        $this->post('/fiches-paie', $d)->assertSessionHasNoErrors();
        $this->assertEquals(1.5 * 22 - 3, FichePaie::firstWhere('periode', '2021-03')->net);
        $this->post('/fiches-paie', $d)->assertSessionHasErrors('periode');
        $this->post('/fiches-paie', ['periode' => '2021-04', 'retenues' => 9999] + $d)->assertSessionHasErrors('retenues');
    }

    public function test_suppression_bloquee_si_des_donnees_dependent(): void
    {
        $this->comme('admin');
        $a = Paiement::first()->athlete;
        $this->delete("/athletes/$a->id")->assertSessionHas('erreur');
        $this->delete('/salles/'.Seance::first()->salle_id)->assertSessionHas('erreur');
        $this->assertModelExists($a);
    }

    public function test_accueil_et_carte_pour_chaque_role(): void
    {
        foreach (['admin', 'coach', 'membre'] as $r) {
            $this->comme($r);
            $this->get('/')->assertOk()->assertSee('séances');
            $this->get('/salles/carte')->assertOk()->assertSee('La Fonte');
        }
    }
}
