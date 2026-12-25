<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    public const MODES = ['especes' => 'Espèces', 'carte' => 'Carte bancaire', 'virement' => 'Virement', 'mobile' => 'Paiement mobile', 'cheque' => 'Chèque'];

    public const STATUTS = ['paye' => 'Payé', 'en_attente' => 'En attente', 'annule' => 'Annulé'];

    protected $table = 'paiements';

    protected $fillable = ['athlete_id', 'objet', 'montant', 'taux_tva', 'mode', 'statut', 'date_paiement'];

    protected function casts(): array
    {
        return ['montant' => 'decimal:2', 'taux_tva' => 'decimal:2', 'date_paiement' => 'date'];
    }

    protected static function booted(): void
    {
        static::created(function (Paiement $p) {
            $p->numero = sprintf('FAC-%s-%05d', $p->date_paiement->format('Y'), $p->id);
            $p->saveQuietly();
        });
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }

    public function getHorsTaxeAttribute(): float
    {
        return round((float) $this->montant / (1 + (float) $this->taux_tva / 100), 2);
    }
}
