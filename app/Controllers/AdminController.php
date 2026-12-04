<?php

namespace App\Controllers;

use App\Models\IncidenciaModel;
use App\Models\RepuestoIncidenciaModel;
use App\Models\SeguimientoIncidenciaModel;
use App\Models\HistorialEstadoTicketModel;
use App\Models\AdjuntoTicketModel;
use App\Libraries\EstadoTicket;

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
            ->whereIn('incidencias.estado', EstadoTicket::activos())
            ->orderBy('incidencias.id', 'DESC')
            ->findAll();
        $data['estadosTicket'] = EstadoTicket::LABELS;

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
        $data['historialEstados'] = (new HistorialEstadoTicketModel())
            ->where('incidencia_id', $id)->orderBy('id', 'ASC')->findAll();
        $data['adjuntos'] = (new AdjuntoTicketModel())->where('incidencia_id', $id)->orderBy('id', 'ASC')->findAll();

        return view('admin/detalles', $data);
    }

    public function actualizar($id)
    {
        $this->verificarAdmin();

        $incidenciaModel = new IncidenciaModel();
        $actual = $incidenciaModel->find($id);
        if (!$actual) {
            return redirect()->to('admin/panel');
        }
        $estado = $this->request->getPost('estado');

        if (!array_key_exists((string) $estado, EstadoTicket::LABELS)) {
            return redirect()->back()->with('error', 'El estado seleccionado no es válido.');
        }

        if ($estado !== $actual['estado'] && !EstadoTicket::puedeCambiarSoporte($actual['estado'], (string) $estado)) {
            return redirect()->back()->with('error', 'La transición solicitada no está permitida.');
        }
        if ($estado === 'resuelto' && trim((string) $this->request->getPost('solucion')) === '') {
            return redirect()->back()->with('error', 'Registra la solución antes de marcar el ticket como resuelto.');
        }
        if ($estado === 'cancelado' && trim((string) $this->request->getPost('motivo')) === '') {
            return redirect()->back()->with('error', 'Registra el motivo antes de cancelar el ticket.');
        }

        $datos = [
            'prioridad' => $this->request->getPost('prioridad'),
            'estado'    => $estado,
            'solucion'  => trim((string) $this->request->getPost('solucion')),
        ];
        if ($estado === 'cancelado') {
            $datos['fecha_finalizacion'] = date('Y-m-d H:i:s');
        } elseif ($actual['estado'] === 'cerrado' && $estado === 'en_atencion') {
            $datos['fecha_finalizacion'] = null;
        }
        $incidenciaModel->update($id, $datos);
        if ($estado !== $actual['estado']) {
            $this->registrarCambioEstado($id, $actual['estado'], $estado, trim((string) $this->request->getPost('motivo')));
        }

        return redirect()->to('admin/panel')->with('mensaje', 'Incidencia actualizada.');
    }

    public function finalizar($id)
    {
        $this->verificarAdmin();

        $incidenciaModel = new IncidenciaModel();
        $actual = $incidenciaModel->find($id);
        if (!$actual || !EstadoTicket::puedeCambiarSoporte($actual['estado'], 'resuelto')) {
            return redirect()->back()->with('error', 'Este ticket no puede marcarse como resuelto desde su estado actual.');
        }
        $solucion = trim((string) $this->request->getPost('solucion'));
        if ($solucion === '') {
            return redirect()->back()->with('error', 'Registra la solución antes de marcar el ticket como resuelto.');
        }
        $incidenciaModel->update($id, [
            'prioridad' => $this->request->getPost('prioridad'),
            'solucion' => $solucion,
            'estado' => 'resuelto',
        ]);
        $this->registrarCambioEstado($id, $actual['estado'], 'resuelto', 'Soporte registró una solución.');
        return redirect()->to('admin/panel')->with('mensaje', 'Ticket marcado como resuelto; queda pendiente de confirmación del área.');
    }

    public function descargarAdjunto($id)
    {
        if (!session()->get('logged_in') || session()->get('rol') !== 'admin') {
            return redirect()->to('/');
        }
        $adjunto = (new AdjuntoTicketModel())->find($id);
        if (!$adjunto) {
            return $this->response->setStatusCode(404);
        }
        $ruta = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $adjunto['ruta']);
        if (!is_file($ruta)) {
            return $this->response->setStatusCode(404);
        }
        return $this->response->download($ruta, null)->setFileName($adjunto['nombre_original']);
    }

    public function historial()
    {
        $this->verificarAdmin();

        $incidenciaModel = new IncidenciaModel();
        $data['incidencias'] = $incidenciaModel->obtenerConDepartamento()
            ->whereIn('incidencias.estado', ['cerrado', 'cancelado'])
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

    private function registrarCambioEstado($id, string $anterior, string $nuevo, string $motivo): void
    {
        (new HistorialEstadoTicketModel())->save([
            'incidencia_id' => $id,
            'estado_anterior' => $anterior,
            'estado_nuevo' => $nuevo,
            'usuario' => (string) (session()->get('usuario') ?? 'Soporte'),
            'rol' => (string) (session()->get('rol') ?? 'admin'),
            'motivo' => $motivo !== '' ? $motivo : null,
            'fecha_registro' => date('Y-m-d H:i:s'),
        ]);
    }

    
    
}
