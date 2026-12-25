<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Seance extends Model
{
    public const DISCIPLINES = ['musculation' => 'Musculation', 'halterophilie' => 'Haltérophilie', 'cardio' => 'Cardio', 'cross_training' => 'Cross-training', 'yoga' => 'Yoga', 'boxe' => 'Boxe', 'autre' => 'Autre'];

    public const STATUTS = ['planifiee' => 'Planifiée', 'terminee' => 'Terminée', 'annulee' => 'Annulée'];

    protected $table = 'seances';

    protected $fillable = ['titre', 'discipline', 'salle_id', 'coach_id', 'debut', 'duree', 'capacite', 'statut', 'description'];

    protected function casts(): array
    {
        return ['debut' => 'datetime', 'duree' => 'integer', 'capacite' => 'integer'];
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class);
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_id');
    }

    public function athletes(): BelongsToMany
    {
        return $this->belongsToMany(Athlete::class, 'inscriptions')->withPivot('present')->withTimestamps();
    }

    public function estOuverte(): bool
    {
        return $this->statut === 'planifiee' && $this->debut->isFuture();
    }
}
