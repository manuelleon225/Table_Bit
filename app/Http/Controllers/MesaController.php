<?php

namespace App\Http\Controllers;

use App\Models\Mesa;
use App\Models\Restaurante;
use Illuminate\Http\Request;

class MesaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $mesas = Mesa::with('restaurante')->get();

        return response()->json($mesas);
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
            'restaurante_id' => 'required|exists:restaurantes,id',
            'numero' => 'required|integer',
            'capacidad' => 'required|integer',
            'estado' => 'required'
        ]);

        $mesa = Mesa::create([
            'restaurante_id' => $request->restaurante_id,
            'numero' => $request->numero,
            'capacidad' => $request->capacidad,
            'estado' => $request->estado
        ]);

        return response()->json([
            'message' => 'Mesa creada correctamente',
            'mesa' => $mesa
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $mesa = Mesa::with(['restaurante', 'reservas'])->findOrFail($id);

        return response()->json($mesa);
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
        $mesa = Mesa::findOrFail($id);

        $mesa->update($request->all());

        return response()->json([
            'message' => 'Mesa actualizada',
            'mesa' => $mesa
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $mesa = Mesa::findOrFail($id);
        $mesa->estado = 'inactivo';
        $mesa->save();
        return response()->json([
            'message' => 'Mesa desactivada'
        ]);
    }
}
