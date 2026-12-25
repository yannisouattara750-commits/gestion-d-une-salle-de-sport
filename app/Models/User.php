<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['admin' => 'Administrateur', 'coach' => 'Coach', 'membre' => 'Membre'];

    // « role » est volontairement absent : il ne se modifie que dans UserController.
    protected $fillable = ['name', 'email', 'password', 'telephone', 'taux_horaire'];

    protected $attributes = ['role' => 'membre'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'taux_horaire' => 'decimal:2'];
    }

    public function athlete(): HasOne
    {
        return $this->hasOne(Athlete::class);
    }

    public function seances(): HasMany
    {
        return $this->hasMany(Seance::class, 'coach_id');
    }

    public function aRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function estDernierAdmin(): bool
    {
        return $this->getOriginal('role') === 'admin' && static::where('role', 'admin')->count() <= 1;
    }
}
