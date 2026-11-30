<?php

namespace App\Controllers;

use App\Models\IncidenciaModel;
use App\Models\RepuestoIncidenciaModel;
use App\Models\SeguimientoIncidenciaModel;

class AdminController extends BaseController
{
    private function verificarAdmin()
    {
        if (!session()->get('logged_in') || session()->get('rol') !== 'admin') {
            return redirect()->to('/')->send();
        }
    }

    public function index()
    {
        $this->verificarAdmin();

        $incidenciaModel = new IncidenciaModel();
        $data['incidencias'] = $incidenciaModel->obtenerConDepartamento()
            ->whereIn('incidencias.estado', ['pendiente', 'en_proceso'])
            ->orderBy('incidencias.id', 'DESC')
            ->findAll();

        return view('admin/panel', $data);
    }

    public function detalles($id)
    {
        $this->verificarAdmin();

        $incidenciaModel = new IncidenciaModel();
        $seguimientoModel = new SeguimientoIncidenciaModel();
        $repuestoModel = new RepuestoIncidenciaModel();

        $incidencia = $incidenciaModel->obtenerConDepartamento()
            ->where('incidencias.id', $id)
            ->first();

        if (!$incidencia) {
            return redirect()->to('admin/panel');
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

        return view('admin/detalles', $data);
    }

    public function actualizar($id)
    {
        $this->verificarAdmin();

        $incidenciaModel = new IncidenciaModel();
        $estado = $this->request->getPost('estado');

        if (!in_array($estado, ['pendiente', 'en_proceso'])) {
            $estado = 'en_proceso';
        }

        $incidenciaModel->update($id, [
            'prioridad' => $this->request->getPost('prioridad'),
            'estado'    => $estado,
            'solucion'  => $this->request->getPost('solucion')
        ]);

        return redirect()->to('admin/panel')->with('mensaje', 'Incidencia actualizada.');
    }

    public function finalizar($id)
    {
        $this->verificarAdmin();

        $incidenciaModel = new IncidenciaModel();

        $incidenciaModel->update($id, [
            'prioridad'          => $this->request->getPost('prioridad'),
            'solucion'           => $this->request->getPost('solucion'),
            'estado'             => 'finalizada',
            'fecha_finalizacion' => date('Y-m-d H:i:s')
        ]);

        return redirect()->to('admin/panel')->with('mensaje', 'Incidencia finalizada y enviada al historial.');
    }

    public function historial()
    {
        $this->verificarAdmin();

        $incidenciaModel = new IncidenciaModel();
        $data['incidencias'] = $incidenciaModel->obtenerConDepartamento()
            ->where('incidencias.estado', 'finalizada')
            ->orderBy('incidencias.fecha_finalizacion', 'DESC')
            ->findAll();

        return view('admin/historial', $data);
    }

    public function seguimiento($id)
{
    $this->verificarAdmin();

    $incidenciaModel = new IncidenciaModel();
    $seguimientoModel = new SeguimientoIncidenciaModel();
    $repuestoModel = new RepuestoIncidenciaModel();

    $incidencia = $incidenciaModel->obtenerConDepartamento()
        ->where('incidencias.id', $id)
        ->first();

    if (!$incidencia) {
        return redirect()->to('admin/panel');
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

    return view('admin/seguimiento', $data);
}

public function guardarSeguimiento($id)
{
    $this->verificarAdmin();

    $nota = trim((string) $this->request->getPost('nota'));
    if ($nota !== '') {
        $seguimientoModel = new SeguimientoIncidenciaModel();
        $seguimientoModel->save([
            'incidencia_id'  => $id,
            'nota'           => $nota,
            'fecha_registro' => date('Y-m-d H:i:s')
        ]);
    }

    return redirect()->to('admin/seguimiento/' . $id)->with('mensaje', 'Nota agregada a la bitácora de seguimiento.');
}

    public function guardarRepuesto($id)
    {
        $this->verificarAdmin();

        $nombreRepuesto = trim((string) $this->request->getPost('nombre_repuesto'));
        $cantidad = (int) $this->request->getPost('cantidad');

        if ($nombreRepuesto !== '' && $cantidad > 0) {
            $repuestoModel = new RepuestoIncidenciaModel();
            $repuestoModel->save([
                'incidencia_id'   => $id,
                'nombre_repuesto' => $nombreRepuesto,
                'cantidad'        => $cantidad,
                'observacion'     => trim((string) $this->request->getPost('observacion')),
                'fecha_registro'  => date('Y-m-d H:i:s')
            ]);
        }

        return redirect()->to('admin/seguimiento/' . $id)->with('mensaje', 'Repuesto registrado en la incidencia.');
    }

    
    
}