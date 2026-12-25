<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Athlete extends Model
{
    public const SEXES = ['femme' => 'Femme', 'homme' => 'Homme', 'autre' => 'Autre'];

    public const ABONNEMENTS = ['aucun' => 'Aucun', 'mensuel' => 'Mensuel', 'trimestriel' => 'Trimestriel', 'annuel' => 'Annuel'];

    public const STATUTS = ['actif' => 'Actif', 'suspendu' => 'Suspendu', 'expire' => 'Expiré'];

    protected $table = 'athletes';

    protected $fillable = ['user_id', 'salle_id', 'nom', 'prenom', 'email', 'telephone', 'sexe', 'date_naissance', 'abonnement', 'statut', 'date_inscription', 'date_fin', 'objectif'];

    protected function casts(): array
    {
        return ['date_naissance' => 'date', 'date_inscription' => 'date', 'date_fin' => 'date'];
    }

    public function getNomCompletAttribute(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class);
    }

    public function seances(): BelongsToMany
    {
        return $this->belongsToMany(Seance::class, 'inscriptions')->withPivot('present')->withTimestamps();
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    /** Liste « id => libellé » ; l'identifiant lève l'ambiguïté entre homonymes à l'import. */
    public static function options(): array
    {
        return static::orderBy('nom')->orderBy('prenom')->get(['id', 'nom', 'prenom'])
            ->mapWithKeys(fn ($a) => [$a->id => "$a->nom $a->prenom (n° $a->id)"])->all();
    }
}
