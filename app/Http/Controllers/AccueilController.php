<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\Equipement;
use App\Models\Paiement;
use App\Models\Seance;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccueilController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $seances = Seance::with('salle', 'coach')->withCount('athletes')
            ->where('statut', 'planifiee')->where('debut', '>=', now())
            ->when($user->aRole('coach'), fn ($q) => $q->where('coach_id', $user->id))
            ->orderBy('debut')->limit(6)->get();

        $aTraiter = [];
        if ($user->aRole('admin')) {
            $echues = Athlete::where('statut', 'actif')->whereNotNull('date_fin')->whereDate('date_fin', '<', today())->count();
            $attente = Paiement::where('statut', 'en_attente')->count();
            $aTraiter[] = [$echues, 'adhésion active dont la date de fin est passée|adhésions actives dont la date de fin est passée', route('athletes.index', ['statut' => 'actif', 'tri' => 'date_fin'])];
            $aTraiter[] = [$attente, 'paiement en attente|paiements en attente', route('paiements.index', ['statut' => 'en_attente'])];
        }
        if ($user->aRole('admin', 'coach')) {
            $aTraiter[] = [Equipement::where('etat', 'maintenance')->count(), 'équipement en maintenance|équipements en maintenance', route('equipements.index', ['etat' => 'maintenance'])];
            $passees = Seance::where('statut', 'planifiee')->where('debut', '<', now()->subHours(3))
                ->when($user->aRole('coach'), fn ($q) => $q->where('coach_id', $user->id))->count();
            $aTraiter[] = [$passees, 'séance passée à marquer comme terminée|séances passées à marquer comme terminées', route('seances.index', ['statut' => 'planifiee', 'tri' => 'debut', 'sens' => 'asc'])];
        }

        return view('accueil', [
            'seances' => $seances,
            'aTraiter' => array_filter($aTraiter, fn ($l) => $l[0] > 0),
            'athlete' => $user->athlete?->load(['seances' => fn ($q) => $q->with('salle')->where('statut', 'planifiee')->where('debut', '>=', now())->orderBy('debut')]),
        ]);
    }
}
