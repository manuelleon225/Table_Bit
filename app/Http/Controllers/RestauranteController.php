<?php

namespace App\Http\Controllers;

use App\Models\Reservas;
use App\Models\Restaurante;
use App\Models\User;
use Illuminate\Http\Request;

class RestauranteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $restaurantes = Restaurante::where('estado', 'activo')->get();

        return response()->json($restaurantes);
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
            'user_id' => 'required|exists:usuarios,id',
            'nombre' => 'required',
            'direccion' => 'required',
            'telefono' => 'nullable'
        ]);

        $restaurante = Restaurante::create([
            'user_id' => $request->user_id,
            'nombre' => $request->nombre,
            'direccion' => $request->direccion,
            'telefono' => $request->telefono,
            'estado' => 'activo'
        ]);

        return response()->json([
            'message' => 'Restaurante creado',
            'restaurante' => $restaurante
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $restaurante = Restaurante::with(['mesas', 'reservas'])->findOrFail($id);

        return response()->json($restaurante);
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
        $restaurante = Restaurante::findOrFail($id);

        $restaurante->update($request->all());

        return response()->json([
            'message' => 'Restaurante actualizado',
            'restaurante' => $restaurante
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $restaurante = Restaurante::findOrFail($id);

        $restaurante->estado = 'inactivo';
        $restaurante->save();

        return response()->json([
            'message' => 'Restaurante desactivado'
        ]);
    }

    public function buscar(Request $request)
    {

        $query = Restaurante::query();

        if ($request->nombre) {
            $query->where('nombre', 'like', '%' . $request->nombre . '%');
        }

        if ($request->ciudad) {
            $query->where('ciudad', 'like', '%' . $request->ciudad . '%');
        }

        if ($request->tipo_comida) {
            $query->where('tipo_comida', 'like', '%' . $request->tipo_comida . '%');
        }

        $restaurantes = $query->where('estado', 'activo')->get();

        return response()->json($restaurantes);
    }

    public function showPublic($id)
    {
        $restaurante = Restaurante::with(['mesas'])->findOrFail($id);

        $fechaHoy = date('Y-m-d');

        $reservas = Reservas::where('restaurante_id', $id)
            ->where('fecha', $fechaHoy)
            ->where('estado', '!=', 'cancelada')
            ->get();

        return response()->json([
            'restaurante' => $restaurante,
            'reservas_hoy' => $reservas
        ]);
    }
}
