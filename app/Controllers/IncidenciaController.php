<?php

namespace App\Controllers;

use App\Models\EquipoInventarioModel;
use App\Models\IncidenciaModel;
use App\Models\RepuestoIncidenciaModel;
use App\Models\SeguimientoIncidenciaModel;

class IncidenciaController extends BaseController
{
    private function verificarDepartamento()
    {
        if (!session()->get('logged_in') || session()->get('rol') !== 'departamento') {
            return redirect()->to('/')->send();
        }
    }

    public function index()
    {
        $this->verificarDepartamento();

        $incidenciaModel = new IncidenciaModel();
        $equipoModel = new EquipoInventarioModel();
        $deptoId = session()->get('id');

        $data['nombre_departamento'] = session()->get('nombre_departamento');
        $data['incidencias'] = $incidenciaModel
            ->where('departamento_id', $deptoId)
            ->whereIn('estado', ['pendiente', 'en_proceso'])
            ->orderBy('id', 'DESC')
            ->findAll();
        $data['equipos'] = $equipoModel->obtenerPorDepartamento($deptoId);

        return view('departamentos/reportar', $data);
    }

    public function guardar()
    {
        $this->verificarDepartamento();

        $incidenciaModel = new IncidenciaModel();
        $equipoSeleccionado = trim((string) $this->request->getPost('equipo_inventario'));
        $equipoManual = trim((string) $this->request->getPost('equipo_o_recurso'));
        $equipoFinal = $equipoManual !== '' ? $equipoManual : $equipoSeleccionado;

        $incidenciaModel->save([
            'departamento_id'  => session()->get('id'),
            'equipo_o_recurso' => $equipoFinal,
            'tipo_incidencia'  => $this->request->getPost('tipo_incidencia'),
            'descripcion'      => $this->request->getPost('descripcion'),
            'prioridad'        => 'sin_asignar',
            'estado'           => 'pendiente',
            'solucion'         => null,
            'fecha_reporte'    => date('Y-m-d H:i:s'),
            'fecha_finalizacion' => null
        ]);

        return redirect()->to('departamento/reportar')->with('mensaje', 'Incidencia reportada correctamente.');
    }

    public function detalles($id)
    {
        $this->verificarDepartamento();

        $incidenciaModel = new IncidenciaModel();
        $seguimientoModel = new SeguimientoIncidenciaModel();
        $repuestoModel = new RepuestoIncidenciaModel();

        $incidencia = $incidenciaModel->obtenerConDepartamento()
            ->where('incidencias.id', $id)
            ->where('incidencias.departamento_id', session()->get('id'))
            ->first();

        if (!$incidencia) {
            return redirect()->to('departamento/reportar');
        }

        $data['incidencia'] = $incidencia;
        $data['seguimientos'] = $seguimientoModel
            ->where('incidencia_id', $id)
            ->orderBy('id', 'ASC')
            ->findAll();
        $data['repuestos'] = $repuestoModel
            ->where('incidencia_id', $id)
            ->orderBy('id', 'ASC')
            ->findAll();

        return view('departamentos/detalles', $data);
    }

    public function historial()
    {
        $this->verificarDepartamento();

        $incidenciaModel = new IncidenciaModel();
        $deptoId = session()->get('id');

        $data['nombre_departamento'] = session()->get('nombre_departamento');
        $data['incidencias'] = $incidenciaModel
            ->where('departamento_id', $deptoId)
            ->where('estado', 'finalizada')
            ->orderBy('fecha_finalizacion', 'DESC')
            ->findAll();

        return view('departamentos/historial', $data);
    }

    public function inventario()
    {
        $this->verificarDepartamento();

        $equipoModel = new EquipoInventarioModel();
        $deptoId = session()->get('id');

        $data['nombre_departamento'] = session()->get('nombre_departamento');
        $data['equipos'] = $equipoModel->obtenerPorDepartamento($deptoId);

        return view('departamentos/inventario', $data);
    }

    public function guardarEquipo()
    {
        $this->verificarDepartamento();

        $equipoModel = new EquipoInventarioModel();

        $equipoModel->save([
            'departamento_id'    => session()->get('id'),
            'codigo_patrimonial' => trim((string) $this->request->getPost('codigo_patrimonial')),
            'nombre_equipo'      => trim((string) $this->request->getPost('nombre_equipo')),
            'tipo_equipo'        => trim((string) $this->request->getPost('tipo_equipo')),
            'estado_equipo'      => $this->request->getPost('estado_equipo') ?: 'operativo',
            'fecha_registro'     => date('Y-m-d H:i:s')
        ]);

        return redirect()->to('departamento/inventario')->with('mensaje', 'Equipo registrado en el inventario del departamento.');
    }
}