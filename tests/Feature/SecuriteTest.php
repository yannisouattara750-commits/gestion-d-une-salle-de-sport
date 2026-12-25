<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\FichePaie;
use App\Models\Paiement;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecuriteTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->role($role)->create();
    }

    private function athlete(array $plus = []): Athlete
    {
        static $n = 0;
        $n++;

        return Athlete::create($plus + ['nom' => "Nom$n", 'prenom' => 'Test', 'email' => "a$n@example.com", 'date_inscription' => '2026-01-01']);
    }

    public function test_un_visiteur_est_renvoye_a_la_connexion(): void
    {
        foreach (['/', '/athletes', '/paiements/export/csv', '/profil', '/salles/carte'] as $url) {
            $this->get($url)->assertRedirect('/connexion');
        }
        $this->get('/connexion')->assertOk()->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_inscription_cree_toujours_un_membre(): void
    {
        $this->post('/inscription', ['prenom' => 'Ana', 'nom' => 'Silva', 'email' => 'ana@example.com', 'role' => 'admin',
            'password' => 'Motdepasse2026', 'password_confirmation' => 'Motdepasse2026'])->assertRedirect('/');
        $u = User::firstWhere('email', 'ana@example.com');
        $this->assertSame('membre', $u->role);
        $this->assertAuthenticatedAs($u);
        $this->assertSame('Silva', $u->athlete->nom);
    }

    public function test_inscription_ne_prend_pas_une_fiche_existante(): void
    {
        $a = $this->athlete(['email' => 'victime@example.com']);
        $this->post('/inscription', ['prenom' => 'X', 'nom' => 'Y', 'email' => 'victime@example.com', 'password' => 'Motdepasse2026', 'password_confirmation' => 'Motdepasse2026']);
        $this->assertNull($a->fresh()->user_id);
        $this->assertNull(auth()->user()->athlete);
    }

    public function test_connexion_et_blocage_apres_cinq_echecs(): void
    {
        $u = $this->user('membre');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/connexion', ['email' => $u->email, 'password' => 'faux'])->assertSessionHasErrors('email');
        }
        $this->post('/connexion', ['email' => $u->email, 'password' => 'Motdepasse2026']);
        $this->assertGuest();
        $this->travel(2)->minutes();
        $this->post('/connexion', ['email' => $u->email, 'password' => 'Motdepasse2026'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_mot_de_passe_oublie(): void
    {
        Notification::fake();
        $u = $this->user('membre');
        $this->post('/mot-de-passe-oublie', ['email' => 'inconnu@example.com'])->assertSessionHas('succes');
        $this->post('/mot-de-passe-oublie', ['email' => $u->email])->assertSessionHas('succes');
        Notification::assertSentTo($u, ResetPassword::class, function ($n) use ($u) {
            $n->toMail($u)->render();
            $this->get('/nouveau-mot-de-passe/'.$n->token)->assertOk();
            $this->post('/nouveau-mot-de-passe', ['token' => $n->token, 'email' => $u->email, 'password' => 'Nouveau12345', 'password_confirmation' => 'Nouveau12345'])->assertRedirect('/connexion');

            return true;
        });
        $this->assertTrue(password_verify('Nouveau12345', $u->fresh()->password));
    }

    public function test_droits_par_role(): void
    {
        $attendu = [
            'admin' => ['athletes' => 200, 'equipements' => 200, 'salles' => 200, 'seances' => 200, 'paiements' => 200, 'fiches-paie' => 200, 'comptes' => 200],
            'coach' => ['athletes' => 200, 'equipements' => 200, 'salles' => 200, 'seances' => 200, 'paiements' => 403, 'fiches-paie' => 200, 'comptes' => 403],
            'membre' => ['athletes' => 200, 'equipements' => 403, 'salles' => 200, 'seances' => 200, 'paiements' => 200, 'fiches-paie' => 403, 'comptes' => 403],
        ];
        $creation = ['admin' => ['athletes', 'equipements', 'salles', 'seances', 'paiements', 'fiches-paie', 'comptes'], 'coach' => ['seances'], 'membre' => []];
        foreach ($attendu as $role => $modules) {
            $this->flushSession();
            $this->actingAs($this->user($role));
            foreach ($modules as $m => $code) {
                foreach (["/$m", "/$m/imprimer", "/$m/export/csv", "/$m/export/pdf", "/$m/export/xlsx"] as $url) {
                    $this->get($url)->assertStatus($code);
                }
                $c = in_array($m, $creation[$role]);
                $this->get("/$m/nouveau")->assertStatus($c ? 200 : 403);
                $this->get("/$m/modele")->assertStatus($c ? 200 : 403);
                $this->post("/$m", [])->assertStatus($c ? 302 : 403);
                $this->post("/$m/import", [])->assertStatus($c ? 302 : 403);
                $this->travel(2)->minutes();
            }
        }
    }

    public function test_un_membre_ne_voit_que_ses_donnees(): void
    {
        $moi = $this->user('membre');
        $mienne = $this->athlete(['user_id' => $moi->id]);
        $autre = $this->athlete(['nom' => 'Secret']);
        $p = fn ($a) => Paiement::create(['athlete_id' => $a->id, 'objet' => 'Abo', 'montant' => 10, 'mode' => 'carte', 'date_paiement' => '2026-01-01']);
        [$pm, $pa] = [$p($mienne), $p($autre)];
        $this->actingAs($moi);
        $this->get("/athletes/$mienne->id")->assertOk();
        $this->get("/athletes/$autre->id")->assertNotFound();
        $this->get("/athletes/$autre->id/document")->assertNotFound();
        $this->get('/athletes')->assertDontSee('Secret');
        $this->get("/paiements/$pm->id/document")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/paiements/$pa->id/document")->assertNotFound();
        $this->get('/paiements?q=Secret')->assertDontSee($pa->numero);
        $this->put("/athletes/$mienne->id", [])->assertForbidden();
        $this->delete("/paiements/$pm->id")->assertForbidden();
    }

    public function test_un_coach_ne_voit_que_ses_fiches_de_paie(): void
    {
        [$a, $b] = [$this->user('coach'), $this->user('coach')];
        $f = FichePaie::create(['user_id' => $b->id, 'periode' => '2026-01', 'heures' => 1, 'taux_horaire' => 10]);
        $this->actingAs($a)->get("/fiches-paie/$f->id")->assertNotFound();
        $this->actingAs($b)->get("/fiches-paie/$f->id")->assertOk();
    }

    public function test_dernier_administrateur_protege(): void
    {
        User::where('role', 'admin')->delete();
        $admin = $this->user('admin');
        $this->actingAs($admin);
        $this->put("/comptes/$admin->id", ['name' => 'A', 'email' => $admin->email, 'role' => 'membre'])->assertSessionHasErrors('role');
        $this->delete("/comptes/$admin->id")->assertForbidden();
        $this->delete('/profil', ['confirmation' => 'Motdepasse2026'])->assertSessionHasErrorsIn('suppression', 'confirmation');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_profil(): void
    {
        Storage::fake('local');
        $u = $this->user('membre');
        $this->actingAs($u);
        $this->put('/profil', ['name' => 'Nouveau', 'email' => 'autre@example.com', 'role' => 'admin'])->assertSessionHasErrors('mot_de_passe');
        $this->put('/profil', ['name' => 'Nouveau', 'email' => $u->email, 'role' => 'admin', 'taux_horaire' => 99, 'photo' => UploadedFile::fake()->image('p.jpg')])->assertSessionHasNoErrors();
        $u->refresh();
        $this->assertSame(['Nouveau', 'membre', null], [$u->name, $u->role, $u->taux_horaire]);
        $this->get('/profil/photo')->assertOk();
        $this->put('/profil', ['name' => 'N', 'email' => $u->email, 'photo' => UploadedFile::fake()->createWithContent('x.php', '<?php echo 1;')])->assertSessionHasErrors('photo');
        $this->put('/profil/mot-de-passe', ['actuel' => 'faux', 'password' => 'Autre1234567', 'password_confirmation' => 'Autre1234567'])->assertSessionHasErrorsIn('motDePasse', 'actuel');
        $this->put('/profil/mot-de-passe', ['actuel' => 'Motdepasse2026', 'password' => 'Autre1234567', 'password_confirmation' => 'Autre1234567'])->assertSessionHasNoErrors();
        $this->get('/profil')->assertOk();
        $this->delete('/profil', ['confirmation' => 'Autre1234567'])->assertRedirect('/connexion');
        $this->assertModelMissing($u);
    }
}
