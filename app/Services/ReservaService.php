<?php

namespace App\Services;

use App\Models\Reservas;
use App\Models\Mesa;

class ReservaService
{

    public function buscarMesaDisponible($restaurante_id, $fecha, $hora, $personas)
    {

        $mesas = Mesa::where('restaurante_id', $restaurante_id)
            ->where('capacidad', '>=', $personas)
            ->where('estado', 'disponible')
            ->orderBy('capacidad', 'asc')
            ->get();

        foreach ($mesas as $mesa) {

            $ocupada = Reservas::where('mesa_id', $mesa->id)
                ->where('fecha', $fecha)
                ->where('hora', $hora)
                ->where('estado', '!=', 'cancelada')
                ->exists();

            if (!$ocupada) {
                return $mesa;
            }
        }

        return null;
    }



    public function crearReservaAutomatica(
    $cliente_id,
    $restaurante_id,
    $fecha,
    $hora,
    $personas,
    $duracion = 90,
    $tipo_evento = null,
    $notas = null
)
{

    $mesa = $this->buscarMesaDisponible(
        $restaurante_id,
        $fecha,
        $hora,
        $personas
    );

    if (!$mesa) {
        return null;
    }

    return Reservas::create([
        'cliente_id' => $cliente_id,
        'restaurante_id' => $restaurante_id,
        'mesa_id' => $mesa->id,
        'fecha' => $fecha,
        'hora' => $hora,
        'duracion' => $duracion,
        'cantidad_personas' => $personas,
        'tipo_evento' => $tipo_evento,
        'notas' => $notas,
        'estado' => 'confirmada'
    ]);
}
}