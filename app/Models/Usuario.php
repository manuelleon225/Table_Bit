<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use App\Models\Restaurante;
use App\Models\Reservas;

use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    protected $table = 'usuarios';
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Campos que se pueden asignar masivamente
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'estado'
    ];

    /**
     * Campos que se ocultan al serializar
     */
    protected $hidden = [
        'password'
    ];

    /**
     * Conversión de tipos
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * Un usuario administrador tiene un restaurante
     */
    public function restaurante()
    {
        return $this->hasOne(Restaurante::class);
    }

    /**
     * Un usuario cliente puede tener muchas reservas
     */
    public function reservas()
    {
        return $this->hasMany(Reservas::class, 'cliente_id');
    }

}