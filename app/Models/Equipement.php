<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Equipement extends Model
{
    public const CATEGORIES = ['cardio' => 'Cardio', 'musculation' => 'Musculation', 'poids_libres' => 'Poids libres', 'accessoire' => 'Accessoire'];

    public const ETATS = ['neuf' => 'Neuf', 'bon' => 'Bon état', 'maintenance' => 'En maintenance', 'hors_service' => 'Hors service'];

    protected $table = 'equipements';

    protected $fillable = ['reference', 'nom', 'categorie', 'marque', 'quantite', 'etat', 'date_achat', 'prix', 'salle_id', 'notes'];

    protected function casts(): array
    {
        return ['date_achat' => 'date', 'prix' => 'decimal:2'];
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class);
    }
}
