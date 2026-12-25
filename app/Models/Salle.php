<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salle extends Model
{
    protected $table = 'salles';

    protected $fillable = ['nom', 'adresse', 'ville', 'telephone', 'horaires', 'capacite', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float', 'capacite' => 'integer'];
    }

    public function seances(): HasMany
    {
        return $this->hasMany(Seance::class);
    }
}
