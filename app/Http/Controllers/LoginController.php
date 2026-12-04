<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function index()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'clave' => 'required',
        ]);

        // Usuario demo
        $valido = ($request->email === 'admin@sira.com' && $request->clave === '123456');
        $usuarioId = 1;

        // Usuarios creados en la sesión
        if (!$valido) {
            $usuariosSesion = collect(session('usuarios_demo', []));
            $usuario = $usuariosSesion->firstWhere('email', $request->email);

            if ($usuario && isset($usuario['clave'])) {
                $valido = Hash::check($request->clave, $usuario['clave']);
                $usuarioId = $usuario['idUsuario'] ?? 1;
            }
        }

        if ($valido) {
            $request->session()->regenerate();
            session(['usuario_id' => $usuarioId]);
            return redirect()->route('menu.index');
        }

        return back()->with('error', 'Correo o clave incorrectos')->withInput($request->only('email'));
    }

    public function logout(Request $request)
    {
        $request->session()->forget('usuario_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('inicio.index');
    }
}
