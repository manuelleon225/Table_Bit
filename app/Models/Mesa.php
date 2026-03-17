<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mesa extends Model
{
    protected $fillable = [
    'restaurante_id',
    'numero',
    'capacidad',
    'estado'
];

public function restaurante()
{
    return $this->belongsTo(Restaurante::class);
}

public function reservas()
{
    return $this->hasMany(Reservas::class);
}

}
