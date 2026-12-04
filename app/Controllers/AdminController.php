<?php

namespace App\Controllers;

use App\Models\IncidenciaModel;
use App\Models\RepuestoIncidenciaModel;
use App\Models\SeguimientoIncidenciaModel;
use App\Models\HistorialEstadoTicketModel;
use App\Models\AdjuntoTicketModel;
use App\Models\TecnicoSoporteModel;
use App\Libraries\EstadoTicket;
use CodeIgniter\Exceptions\PageNotFoundException;

class AdminController extends BaseController
{
    private function verificarAdmin()
    {
        $rol = session()->get('rol');
        if (!session()->get('logged_in') || !in_array($rol, ['admin', 'tecnico'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($rol === 'tecnico' && !(new TecnicoSoporteModel())
            ->where('id', session()->get('id'))->where('activo', 1)->first()) {
            session()->destroy();
            throw PageNotFoundException::forPageNotFound();
        }
    }

    private function verificarAdministrador()
    {
        if (!session()->get('logged_in') || session()->get('rol') !== 'admin') {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    public function tecnicos()
    {
        $this->verificarAdministrador();
        $modelo = new TecnicoSoporteModel();
        return view('admin/tecnicos', [
            'tecnicos' => $modelo->orderBy('nombre_completo', 'ASC')->findAll(),
            'cantidadActivos' => $modelo->where('activo', 1)->countAllResults(),
        ]);
    }

    public function guardarTecnico()
    {
        $this->verificarAdministrador();
        $nombre = trim((string) $this->request->getPost('nombre_completo'));
        $usuario = strtolower(trim((string) $this->request->getPost('usuario')));
        $correo = trim((string) $this->request->getPost('correo'));
        $password = (string) $this->request->getPost('password');
        $modelo = new TecnicoSoporteModel();

        if ($nombre === '' || mb_strlen($nombre) > 120
            || !preg_match('/^[a-z0-9._-]{3,50}$/', $usuario)
            || strlen($password) < 12
            || ($correo !== '' && (mb_strlen($correo) > 150 || !filter_var($correo, FILTER_VALIDATE_EMAIL)))) {
            return redirect()->back()->withInput()->with('error', 'Revisa los datos: nombre válido, usuario de 3 a 50 caracteres, correo válido y contraseña de al menos 12 caracteres.');
        }
        if ($modelo->where('usuario', $usuario)->first()) {
            return redirect()->back()->withInput()->with('error', 'Ese nombre de usuario ya está registrado.');
        }
        if ($modelo->where('activo', 1)->countAllResults() >= 10) {
            return redirect()->back()->withInput()->with('error', 'El equipo ya tiene el máximo de 10 cuentas activas.');
        }

        $modelo->save([
            'nombre_completo' => $nombre,
            'usuario' => $usuario,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'correo' => $correo !== '' ? $correo : null,
            'activo' => 1,
            'creado_en' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('admin/tecnicos')->with('mensaje', 'Cuenta de soporte creada. Entrega la contraseña inicial por un canal privado.');
    }

    public function actualizarTecnico($id)
    {
        $this->verificarAdministrador();
        $modelo = new TecnicoSoporteModel();
        $tecnico = $modelo->find($id);
        if (!$tecnico) {
            return redirect()->to('admin/tecnicos')->with('error', 'No se encontró esa cuenta.');
        }

        $nombre = trim((string) $this->request->getPost('nombre_completo'));
        $usuario = strtolower(trim((string) $this->request->getPost('usuario')));
        $correo = trim((string) $this->request->getPost('correo'));
        $otro = $modelo->where('usuario', $usuario)->where('id !=', $id)->first();
        if ($nombre === '' || mb_strlen($nombre) > 120
            || !preg_match('/^[a-z0-9._-]{3,50}$/', $usuario)
            || ($correo !== '' && (mb_strlen($correo) > 150 || !filter_var($correo, FILTER_VALIDATE_EMAIL))) || $otro) {
            return redirect()->back()->with('error', 'El nombre, usuario o correo no es válido, o el usuario ya existe.');
        }
        $modelo->update($id, [
            'nombre_completo' => $nombre,
            'usuario' => $usuario,
            'correo' => $correo !== '' ? $correo : null,
            'actualizado_en' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('admin/tecnicos')->with('mensaje', 'Perfil actualizado.');
    }

    public function cambiarPasswordTecnico($id)
    {
        $this->verificarAdministrador();
        $modelo = new TecnicoSoporteModel();
        if (!$modelo->find($id)) {
            return redirect()->to('admin/tecnicos')->with('error', 'No se encontró esa cuenta.');
        }
        $password = (string) $this->request->getPost('password');
        if (strlen($password) < 12) {
            return redirect()->back()->with('error', 'La nueva contraseña debe tener al menos 12 caracteres.');
        }
        $modelo->update($id, [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'actualizado_en' => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('admin/tecnicos')->with('mensaje', 'Contraseña actualizada. Entrégala por un canal privado.');
    }

    public function cambiarEstadoTecnico($id)
    {
        $this->verificarAdministrador();
        $modelo = new TecnicoSoporteModel();
        $tecnico = $modelo->find($id);
        if (!$tecnico) {
            return redirect()->to('admin/tecnicos')->with('error', 'No se encontró esa cuenta.');
        }
        $nuevoEstado = (int) $tecnico['activo'] === 1 ? 0 : 1;
        if ($nuevoEstado === 1 && $modelo->where('activo', 1)->countAllResults() >= 10) {
            return redirect()->to('admin/tecnicos')->with('error', 'El equipo ya tiene 10 cuentas activas.');
        }
        $modelo->update($id, ['activo' => $nuevoEstado, 'actualizado_en' => date('Y-m-d H:i:s')]);
        return redirect()->to('admin/tecnicos')->with('mensaje', $nuevoEstado ? 'Cuenta activada.' : 'Cuenta desactivada.');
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
        $this->verificarAdmin();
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
