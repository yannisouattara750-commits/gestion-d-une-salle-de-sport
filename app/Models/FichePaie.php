<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FichePaie extends Model
{
    public const STATUTS = ['a_payer' => 'À payer', 'payee' => 'Payée'];

    protected $table = 'fiches_paie';

    protected $fillable = ['user_id', 'periode', 'heures', 'taux_horaire', 'primes', 'retenues', 'statut', 'date_versement'];

    protected function casts(): array
    {
        return ['heures' => 'decimal:2', 'taux_horaire' => 'decimal:2', 'primes' => 'decimal:2', 'retenues' => 'decimal:2', 'net' => 'decimal:2', 'date_versement' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(fn (FichePaie $f) => $f->net = $f->brut - (float) $f->retenues);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getBrutAttribute(): float
    {
        return round((float) $this->heures * (float) $this->taux_horaire + (float) $this->primes, 2);
    }

    /** Heures des séances terminées animées par le coach pendant le mois « AAAA-MM ». */
    public static function heuresAnimees(int $userId, string $periode): float
    {
        $debut = Carbon::createFromFormat('!Y-m', $periode);

        return round(Seance::where('coach_id', $userId)->where('statut', 'terminee')
            ->where('debut', '>=', $debut)->where('debut', '<', $debut->copy()->addMonth())
            ->sum('duree') / 60, 2);
    }
}
