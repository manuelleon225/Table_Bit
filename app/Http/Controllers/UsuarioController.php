<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = Usuario::where('estado', 'activo')->get();

        return response()->json($users);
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
            'name' => 'required',
            'email' => 'required|email|unique:usuarios,email',
            'password' => 'required',
            'role' => 'required'
        ]);

        $user = Usuario::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'role' => $request->role,
            'estado' => 'activo'
        ]);

        return response()->json([
            'message' => 'Usuario creado',
            'user' => $user
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $user = Usuario::findOrFail($id);

        return response()->json($user);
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
    $user = Usuario::findOrFail($id);

    $validated = $request->validate([
        'name'   => 'sometimes|string|max:255',
        'email'  => 'sometimes|email|unique:usuarios,email,' . $id,
        'role'   => 'sometimes|in:admin,restaurante,cliente',
        'estado' => 'sometimes|in:activo,inactivo',
    ]);

    //echo $request."-----".$id;

    // Actualiza directamente usando el método nativo de Eloquent
    // Esto usa $fillable automáticamente y solo guarda si hay cambios reales
    $user->update($validated);

    // Refrescamos para devolver datos actualizados
    $user->refresh();

    return response()->json([
        'message' => 'Usuario actualizado',
        'user'    => $user
    ]);
}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user = Usuario::findOrFail($id);

        $user->estado = 'inactivo';
        $user->save();

        return response()->json([
            'message' => 'Usuario desactivado'
        ]);
    }
}
