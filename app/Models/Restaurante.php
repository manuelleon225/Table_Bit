<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Restaurante extends Model
{
    protected $fillable = [
    'user_id',
    'nombre',
    'direccion',
    'telefono',
    'estado'
];

public function user()
{
    return $this->belongsTo(Usuario::class);
}

public function mesas()
{
    return $this->hasMany(Mesa::class);
}

public function reservas()
{
    return $this->hasMany(Reservas::class);
}

}
