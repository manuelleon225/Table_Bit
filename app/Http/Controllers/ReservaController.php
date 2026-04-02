<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Reservas;
use App\Models\Mesa;
use App\Models\Restaurante;
use App\Models\Usuario;
use App\Services\ReservaService;

class ReservaController extends Controller
{
    protected $reservaService;

    public function __construct(ReservaService $reservaService)
    {
        $this->reservaService = $reservaService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $reservas = Reservas::with(['cliente', 'mesa', 'restaurante'])->get();
        return response()->json($reservas);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'cliente_id' => 'required|exists:usuarios,id',
            'restaurante_id' => 'required|exists:restaurantes,id',
            'mesa_id' => 'required|exists:mesas,id',
            'fecha' => 'required|date',
            'hora' => 'required',
            'duracion' => 'required|integer',
            'cantidad_personas' => 'required|integer'
        ]);

        // Verificar disponibilidad
        $reservaExistente = Reservas::where('mesa_id', $request->mesa_id)
            ->where('fecha', $request->fecha)
            ->where('hora', $request->hora)
            ->where('estado', '!=', 'cancelada')
            ->first();

        if ($reservaExistente) {
            return response()->json([
                'message' => 'La mesa ya está reservada para esa fecha y hora'
            ], 400);
        }

        // Crear reserva
        $reserva = Reservas::create([
            'cliente_id' => $request->cliente_id,
            'restaurante_id' => $request->restaurante_id,
            'mesa_id' => $request->mesa_id,
            'fecha' => $request->fecha,
            'hora' => $request->hora,
            'duracion' => $request->duracion,
            'cantidad_personas' => $request->cantidad_personas,
            'tipo_evento' => $request->tipo_evento,
            'notas' => $request->notas,
            'estado' => 'pendiente_confirmacion'
        ]);

        return response()->json([
            'message' => 'Reserva creada correctamente',
            'reserva' => $reserva
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $reserva = Reservas::with(['cliente', 'mesa', 'restaurante'])->findOrFail($id);
        return response()->json($reserva);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $reserva = Reservas::findOrFail($id);
        $reserva->update($request->all());

        return response()->json([
            'message' => 'Reserva actualizada',
            'reserva' => $reserva
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $reserva = Reservas::findOrFail($id);

        $reserva->estado = 'inactivo';
        $reserva->save();

        return response()->json([
            'message' => 'Reserva cancelada'
        ]);
    }

    public function disponibilidad(Request $request)
    {
        $request->validate([
            'restaurante_id' => 'required|exists:restaurantes,id',
            'fecha' => 'required|date',
            'hora' => 'required',
            'duracion' => 'required|integer',
            'personas' => 'required|integer'
        ]);

        $horaInicio = $request->hora;

        $horaFin = date(
            'H:i:s',
            strtotime($horaInicio) + ($request->duracion * 60)
        );

        // Buscar mesas del restaurante con capacidad suficiente
        $mesas = Mesa::where('restaurante_id', $request->restaurante_id)
            ->where('capacidad', '>=', $request->personas)
            ->get();

        $mesasDisponibles = [];

        foreach ($mesas as $mesa) {

            $reservaExistente = Reservas::where('mesa_id', $mesa->id)
                ->where('fecha', $request->fecha)
                ->where('estado', '!=', 'cancelada')
                ->where(function ($query) use ($horaInicio, $horaFin) {

                    $query->where('hora', '<', $horaFin)
                        ->whereRaw(
                            "ADDTIME(hora, SEC_TO_TIME(duracion*60)) > ?",
                            [$horaInicio]
                        );
                })
                ->exists();

            if (!$reservaExistente) {
                $mesasDisponibles[] = $mesa;
            }
        }

        return response()->json([
            'mesas_disponibles' => $mesasDisponibles
        ]);
    }

    private function seleccionarMesaIdeal($mesas, $personas)
    {
        $mesaIdeal = null;
        $diferenciaMinima = PHP_INT_MAX;

        foreach ($mesas as $mesa) {

            $diferencia = $mesa->capacidad - $personas;

            if ($diferencia >= 0 && $diferencia < $diferenciaMinima) {
                $diferenciaMinima = $diferencia;
                $mesaIdeal = $mesa;
            }
        }

        return $mesaIdeal;
    }

    public function reservaAutomatica(Request $request)
    {
        $validated = $request->validate([
            'cliente_id'        => 'required|exists:usuarios,id',
            'restaurante_id'    => 'required|exists:restaurantes,id',
            'fecha'             => 'required|date',
            'hora'              => 'required|date_format:H:i',
            'duracion'          => 'required|integer|min:30',
            'cantidad_personas' => 'required|integer|min:1',
            'tipo_evento'       => 'nullable|string|max:100',
            'notas'             => 'nullable|string|max:500',
        ]);

        // Llamada al servicio con todos los datos validados
        $reserva = $this->reservaService->crearReservaAutomatica(
            $validated['cliente_id'],
            $validated['restaurante_id'],
            $validated['fecha'],
            $validated['hora'],
            $validated['cantidad_personas'],
            $validated['duracion']     ?? 120,          // valor por defecto si no viene
            $validated['tipo_evento']  ?? null,
            $validated['notas']        ?? null
        );

        if (!$reserva) {
            return response()->json([
                'message' => 'No hay mesas disponibles para los datos solicitados'
            ], 400);
        }

        return response()->json([
            'message' => 'Reserva creada automáticamente con éxito',
            'reserva' => $reserva
        ], 201);
    }


    public function calendarioRestaurante(Request $request, $restaurante_id)
    {
        $request->validate([
            'fecha' => 'required|date'
        ]);

        $fecha = $request->fecha;

        // Obtener mesas del restaurante
        $mesas = Mesa::where('restaurante_id', $restaurante_id)->get();

        $calendario = [];

        foreach ($mesas as $mesa) {

            $reservas = Reservas::where('mesa_id', $mesa->id)
                ->where('fecha', $fecha)
                ->where('estado', '!=', 'cancelada')
                ->orderBy('hora', 'asc')
                ->get();

            $calendario[] = [
                'mesa_id' => $mesa->id,
                'numero' => $mesa->numero,
                'capacidad' => $mesa->capacidad,
                'reservas' => $reservas
            ];
        }

        return response()->json([
            'fecha' => $fecha,
            'restaurante_id' => $restaurante_id,
            'mesas' => $calendario
        ]);
    }

    public function dashboardRestaurante($restaurante_id)
    {
        $fechaHoy = date('Y-m-d');

        // Total mesas
        $totalMesas = Mesa::where('restaurante_id', $restaurante_id)->count();

        // Reservas del día
        $reservasHoy = Reservas::where('restaurante_id', $restaurante_id)
            ->where('fecha', $fechaHoy)
            ->where('estado', '!=', 'cancelada')
            ->count();

        // Mesas ocupadas hoy
        $mesasOcupadas = Reservas::where('restaurante_id', $restaurante_id)
            ->where('fecha', $fechaHoy)
            ->where('estado', '!=', 'cancelada')
            ->distinct('mesa_id')
            ->count('mesa_id');

        // Mesas libres
        $mesasLibres = $totalMesas - $mesasOcupadas;

        // Porcentaje ocupación
        $ocupacion = 0;

        if ($totalMesas > 0) {
            $ocupacion = ($mesasOcupadas / $totalMesas) * 100;
        }

        return response()->json([
            'restaurante_id' => $restaurante_id,
            'fecha' => $fechaHoy,
            'total_mesas' => $totalMesas,
            'mesas_ocupadas' => $mesasOcupadas,
            'mesas_libres' => $mesasLibres,
            'reservas_hoy' => $reservasHoy,
            'ocupacion_porcentaje' => round($ocupacion, 2)
        ]);
    }

    public function misReservas(Request $request)
    {
        $request->validate([
            'cliente_id' => 'required|exists:usuarios,id'
        ]);

        $reservas = Reservas::with(['mesa', 'restaurante'])
            ->where('cliente_id', $request->cliente_id)
            ->orderBy('fecha', 'desc')
            ->get();

        return response()->json($reservas);
    }

    public function cancelar($id)
    {
        $reserva = Reservas::findOrFail($id);

        if ($reserva->estado === 'cancelada') {
            return response()->json([
                'message' => 'La reserva ya está cancelada'
            ], 400);
        }

        $reserva->estado = 'cancelada';
        $reserva->save();

        return response()->json([
            'message' => 'Reserva cancelada correctamente',
            'reserva' => $reserva
        ]);
    }
}
