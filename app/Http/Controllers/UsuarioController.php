<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UsuarioController extends Controller
{
    private function obtenerUsuariosIniciales()
    {
        if (!session()->has('usuarios_demo')) {
            session([
                'usuarios_demo' => [
                    [
                        'idUsuario' => 1,
                        'cedula'    => '1234567890',
                        'nombres'   => 'Maria Victoria',
                        'apellido'  => 'Moreno Bautista',
                        'email'     => 'mavimoba@sira.com',
                        'celular'   => '3187704381',
                        'id_rol'    => 1,
                    ],
                    [
                        'idUsuario' => 2,
                        'cedula'    => '9876543210',
                        'nombres'   => 'María Juliana',
                        'apellido'  => 'Vallejo Bravo',
                        'email'     => 'mjvallejo@sira.com',
                        'celular'   => '3508894390',
                        'id_rol'    => 2,
                    ],
                ]
            ]);
        }

        return collect(session('usuarios_demo'))->map(fn($item) => (object) $item);
    }

        private function vista($usuario = null, $error = null)
    {
        $rol1 = new Rol();
        $rol1->id_rol = 1;
        $rol1->tipo_rol = 'Administrador';

        $rol2 = new Rol();
        $rol2->id_rol = 2;
        $rol2->tipo_rol = 'Encargado de Logística';

        $rol3 = new Rol();
        $rol3->id_rol = 3;
        $rol3->tipo_rol = 'Supervisor';

        $roles = collect([$rol1, $rol2, $rol3]);

        return view('usuario', [
            'usuario' => $usuario,
            'error'   => $error,
            'roles'   => $roles,
        ]);
    }

    public function index()
    {
        return $this->vista();
    }

    public function buscar(Request $request)
    {
        $cedula = trim($request->query('cedula', ''));

        if ($cedula === '') {
            return $this->vista(null, 'Escribe un número de identificación para consultar.');
        }

        $usuario = $this->obtenerUsuariosIniciales()->firstWhere('cedula', $cedula);

        if (!$usuario) {
            return $this->vista(null, 'Usuario no encontrado. Puedes registrarlo con Guardar.');
        }

        return $this->vista($usuario);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'cedula'   => 'required|max:15',
            'apellido' => 'required',
            'nombres'  => 'required',
            'email'    => 'required|email',
            'celular'  => 'required',
            'id_rol'   => 'required',
            'clave'    => 'required|min:6',
        ]);

        $datos['clave'] = Hash::make($datos['clave']);

        $usuarios = session('usuarios_demo', []);
        $datos['idUsuario'] = count($usuarios) + 1;
        $usuarios[] = $datos;
        session(['usuarios_demo' => $usuarios]);

        return redirect()->route('usuario.buscar', ['cedula' => $datos['cedula']])
            ->with('success', 'Usuario agregado con éxito');
    }

    public function update(Request $request, $id)
    {
        $datos = $request->validate([
            'cedula'   => 'required|max:15',
            'apellido' => 'required',
            'nombres'  => 'required',
            'email'    => 'required|email',
            'celular'  => 'required',
            'id_rol'   => 'required',
            'clave'    => 'nullable|min:6',
        ]);

        if (!empty($datos['clave'])) {
            $datos['clave'] = Hash::make($datos['clave']);
        } else {
            unset($datos['clave']);
        }

        $usuarios = collect(session('usuarios_demo', []))->map(function ($item) use ($id, $datos) {
            if ($item['idUsuario'] == $id) {
                return array_merge($item, $datos);
            }
            return $item;
        })->toArray();

        session(['usuarios_demo' => $usuarios]);

        return redirect()->route('usuario.buscar', ['cedula' => $datos['cedula']])
            ->with('success', 'Usuario actualizado con éxito');
    }

    public function destroy($id)
    {
        $usuarios = collect(session('usuarios_demo', []))
            ->reject(fn($item) => $item['idUsuario'] == $id)
            ->values()
            ->toArray();

        session(['usuarios_demo' => $usuarios]);

        return redirect()->route('usuario.index')->with('success', 'Usuario eliminado con éxito');
    }
}

