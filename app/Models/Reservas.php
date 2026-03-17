<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservas extends Model
{
   protected $fillable = [
    'cliente_id',
    'restaurante_id',
    'mesa_id',
    'fecha',
    'hora',
    'duracion',
    'cantidad_personas',
    'tipo_evento',
    'notas',
    'estado'
];

public function cliente()
{
    return $this->belongsTo(Usuario::class, 'cliente_id');
}

public function restaurante()
{
    return $this->belongsTo(Restaurante::class);
}

public function mesa()
{
    return $this->belongsTo(Mesa::class);
}

}
