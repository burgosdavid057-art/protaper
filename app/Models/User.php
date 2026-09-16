<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * El evaluado "activo": el más reciente. Una persona puede aplicar a varios
     * procesos (links) con la misma cuenta, así que tiene varios Evaluado; el flujo
     * de evaluación opera siempre sobre el último registrado.
     */
    public function evaluado()
    {
        return $this->hasOne(Evaluado::class)->latestOfMany();
    }

    /** Todos los registros (uno por proceso/link al que se ha aplicado). */
    public function evaluados()
    {
        return $this->hasMany(Evaluado::class);
    }
}
