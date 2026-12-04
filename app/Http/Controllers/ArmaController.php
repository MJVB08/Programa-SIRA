<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ArmaController extends Controller
{
    private function obtenerDatosIniciales()
    {
        if (!session()->has('armas_demo')) {
            session([
                'armas_demo' => [
                    ['idArma' => 1, 'serial' => 'AB3456', 'calibre' => '32mm', 'id_Tipoarma' => 2, 'id_puesto' => 2],
                    ['idArma' => 2, 'serial' => 'CA4321', 'calibre' => '36mm', 'id_Tipoarma' => 1, 'id_puesto' => 1],
                ]
            ]);
        }

        return collect(session('armas_demo'))->map(fn($item) => (object) $item);
    }
    
       private function vista($armas, $arma = null, $error = null)
    {
        $tipos = collect([
            (object) ['idTipo_arma' => 1, 'nombre_Tipoarma' => 'Revolver'],
            (object) ['idTipo_arma' => 2, 'nombre_Tipoarma' => 'Escopeta'],
            (object) ['idTipo_arma' => 3, 'nombre_Tipoarma' => 'Pistola'],
        ]);

        $clientes = collect([
            (object) ['idCliente' => 1, 'razon_social' => 'La Lucerna S.A.S'],
            (object) ['idCliente' => 2, 'razon_social' => 'Almacén Exito Ltda.'],
        ]);

        $puestos = collect([
            (object) ['idPuesto' => 1, 'nombre_puesto' => 'Portería Principal', 'id_cliente' => 1],
            (object) ['idPuesto' => 2, 'nombre_puesto' => 'Rondero', 'id_cliente' => 2],
        ]);

        return view('arma', [
            'armas'    => $armas,
            'arma'     => $arma,
            'error'    => $error,
            'tipos'    => $tipos,
            'clientes' => $clientes,
            'puestos'  => $puestos,
        ]);
    }

    public function index()
    {
        return $this->vista(collect());
    }

    public function buscar(Request $request)
    {
        $serial = trim($request->query('serial', ''));

        if ($serial === '') {
            return $this->vista(collect(), null, 'Escribe un serial para buscar.');
        }

        $todas = $this->obtenerDatosIniciales();
        $armas = $todas->filter(fn($a) => stripos($a->serial, $serial) !== false)->values();

        if ($armas->isEmpty()) {
            return $this->vista($armas, null, 'Arma no encontrada. Puedes registrarla con Guardar.');
        }

        $arma = $armas->firstWhere('serial', $serial)
            ?? ($armas->count() === 1 ? $armas->first() : null);

        return $this->vista($armas, $arma);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'serial'      => 'required|max:8',
            'calibre'     => 'required|max:5',
            'id_Tipoarma' => 'required',
            'id_puesto'   => 'required',
        ]);

        $armas = session('armas_demo', []);
        $datos['idArma'] = count($armas) + 1;
        $armas[] = $datos;
        session(['armas_demo' => $armas]);

        return redirect()->route('arma.buscar', ['serial' => $datos['serial']])
            ->with('success', 'Arma agregada con éxito');
    }

    public function update(Request $request, $id)
    {
        $datos = $request->validate([
            'serial'      => 'required|max:8',
            'calibre'     => 'required|max:5',
            'id_Tipoarma' => 'required',
            'id_puesto'   => 'required',
        ]);

        $armas = collect(session('armas_demo', []))->map(function ($item) use ($id, $datos) {
            if ($item['idArma'] == $id) {
                return array_merge($item, $datos);
            }
            return $item;
        })->toArray();

        session(['armas_demo' => $armas]);

        return redirect()->route('arma.buscar', ['serial' => $datos['serial']])
            ->with('success', 'Arma actualizada con éxito');
    }

    public function destroy($id)
    {
        $armas = collect(session('armas_demo', []))
            ->reject(fn($item) => $item['idArma'] == $id)
            ->values()
            ->toArray();

        session(['armas_demo' => $armas]);

        return redirect()->route('arma.index')->with('success', 'Arma eliminada con éxito');
    }
}
