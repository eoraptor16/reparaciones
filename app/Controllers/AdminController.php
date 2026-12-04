<?php

namespace App\Controllers;

use App\Models\IncidenciaModel;
use App\Models\RepuestoIncidenciaModel;
use App\Models\SeguimientoIncidenciaModel;
use App\Models\HistorialEstadoTicketModel;
use App\Models\AdjuntoTicketModel;
use App\Models\TecnicoSoporteModel;
use App\Models\AsignacionTicketModel;
use App\Models\MensajeTicketModel;
use App\Models\HistorialAccionTicketModel;
use App\Models\NotificacionTicketModel;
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
        $db = db_connect();
        $db->transBegin();
        $tecnico = $db->query('SELECT * FROM tecnicos_soporte WHERE id = ? FOR UPDATE', [$id])->getRowArray();
        if (!$tecnico) {
            $db->transRollback();
            return redirect()->to('admin/tecnicos')->with('error', 'No se encontró esa cuenta.');
        }
        $nuevoEstado = (int) $tecnico['activo'] === 1 ? 0 : 1;
        if ($nuevoEstado === 0 && (new AsignacionTicketModel())->where('tecnico_id', $id)->where('activo', 1)->countAllResults() > 0) {
            $db->transRollback();
            return redirect()->to('admin/tecnicos')->with('error', 'Reasigna primero los tickets activos de esta persona.');
        }
        if ($nuevoEstado === 1 && $modelo->where('activo', 1)->countAllResults() >= 10) {
            $db->transRollback();
            return redirect()->to('admin/tecnicos')->with('error', 'El equipo ya tiene 10 cuentas activas.');
        }
        $modelo->update($id, ['activo' => $nuevoEstado, 'actualizado_en' => date('Y-m-d H:i:s')]);
        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to('admin/tecnicos')->with('error', 'No se pudo actualizar el estado de la cuenta.');
        }
        $db->transCommit();
        return redirect()->to('admin/tecnicos')->with('mensaje', $nuevoEstado ? 'Cuenta activada.' : 'Cuenta desactivada.');
    }

    public function index()
    {
        $this->verificarAdmin();

        $busqueda = trim((string) $this->request->getGet('q'));
        $estado = (string) $this->request->getGet('estado');
        $prioridad = (string) $this->request->getGet('prioridad');
        $urgencia = (string) $this->request->getGet('urgencia');
        $asignacion = (string) $this->request->getGet('asignacion');
        $atrasados = $this->request->getGet('atrasados') === '1';
        $estadosActivos = array_intersect_key(EstadoTicket::LABELS, array_flip(EstadoTicket::activos()));
        $incidenciaModel = new IncidenciaModel();
        $consulta = $incidenciaModel->obtenerConDepartamento()
            ->whereIn('incidencias.estado', EstadoTicket::activos());
        if (isset($estadosActivos[$estado])) {
            $consulta->where('incidencias.estado', $estado);
        }
        if (in_array($prioridad, ['sin_asignar', 'baja', 'media', 'alta', 'critica'], true)) {
            $consulta->where('incidencias.prioridad', $prioridad);
        }
        if (in_array($urgencia, ['baja', 'normal', 'alta', 'critica'], true)) {
            $consulta->where('incidencias.urgencia', $urgencia);
        }
        if ($busqueda !== '') {
            $consulta->groupStart()
                ->like('incidencias.asunto', $busqueda)
                ->orLike('incidencias.descripcion', $busqueda)
                ->orLike('incidencias.equipo_o_recurso', $busqueda)
                ->orLike('departamentos.nombre_departamento', $busqueda)
                ->orLike('departamentos.usuario', $busqueda)
                ->orLike('incidencias.id', ctype_digit($busqueda) ? $busqueda : '-1')
                ->groupEnd();
        }
        if ($asignacion === 'sin_asignar' || $asignacion === 'asignado') {
            $idsAsignados = array_column(db_connect()->table('asignaciones_incidencia')
                ->select('incidencia_id')->where('activo', 1)->get()->getResultArray(), 'incidencia_id');
            if ($asignacion === 'sin_asignar') {
                if ($idsAsignados === []) {
                    // No hay tickets asignados: la cola completa cumple este filtro.
                } else {
                    $consulta->whereNotIn('incidencias.id', $idsAsignados);
                }
            } elseif ($idsAsignados === []) {
                $consulta->where('incidencias.id', 0);
            } else {
                $consulta->whereIn('incidencias.id', $idsAsignados);
            }
        }
        $limiteAntiguedad = date('Y-m-d H:i:s', time() - 72 * 3600);
        if ($atrasados) {
            $consulta->where('incidencias.fecha_reporte <=', $limiteAntiguedad)
                ->whereNotIn('incidencias.estado', ['resuelto', 'esperando_respuesta']);
        }
        $data['incidencias'] = $consulta->orderBy('incidencias.urgencia', 'DESC')
            ->orderBy('incidencias.fecha_reporte', 'ASC')->findAll();
        $data['estadosTicket'] = $estadosActivos;
        $data['filtros'] = compact('busqueda', 'estado', 'prioridad', 'urgencia', 'asignacion', 'atrasados');
        $data['limiteAntiguedad'] = $limiteAntiguedad;
        $data['tecnicosActivos'] = (new TecnicoSoporteModel())->where('activo', 1)->orderBy('nombre_completo', 'ASC')->findAll();
        $ids = array_column($data['incidencias'], 'id');
        $data['asignacionesPorTicket'] = $this->agruparAsignaciones((new AsignacionTicketModel())->obtenerPorIncidencias($ids));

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
        $data['historialAsignaciones'] = (new AsignacionTicketModel())->obtenerPorIncidencias([$id], false);
        $data['mensajes'] = (new MensajeTicketModel())->porTicket((int) $id);

        return view('admin/detalles', $data);
    }

    public function asignarTecnicos($id)
    {
        $this->verificarAdministrador();
        $ticketModel = new IncidenciaModel();
        $ticket = $ticketModel->find($id);
        $seleccion = $this->request->getPost('tecnicos');
        if (!$ticket || !in_array($ticket['estado'], ['nuevo', 'en_revision', 'asignado', 'en_atencion', 'esperando_respuesta'], true)) {
            return redirect()->back()->with('error', 'Solo se puede asignar un ticket que todavía requiere atención.');
        }
        if (!is_array($seleccion) || $seleccion === []) {
            return redirect()->back()->with('error', 'Selecciona al menos un técnico.');
        }
        foreach ($seleccion as $tecnicoSeleccionado) {
            if (!is_scalar($tecnicoSeleccionado) || !ctype_digit((string) $tecnicoSeleccionado)) {
                return redirect()->back()->with('error', 'La selección de técnicos no es válida.');
            }
        }
        $idsTecnicos = array_values(array_unique(array_map('intval', $seleccion)));
        if (count($idsTecnicos) !== count($seleccion)) {
            return redirect()->back()->with('error', 'La selección de técnicos no es válida.');
        }
        $activos = (new TecnicoSoporteModel())->where('activo', 1)->whereIn('id', $idsTecnicos)->findAll();
        if (count($activos) !== count($idsTecnicos)) {
            return redirect()->back()->with('error', 'Uno o más técnicos seleccionados no están activos.');
        }

        $asignacionModel = new AsignacionTicketModel();
        $db = db_connect();
        $db->transBegin();
        $db->query('SELECT id FROM incidencias WHERE id = ? FOR UPDATE', [$id]);
        $ticket = $ticketModel->find($id);
        if (!$ticket || !in_array($ticket['estado'], ['nuevo', 'en_revision', 'asignado', 'en_atencion', 'esperando_respuesta'], true)) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Solo se puede asignar un ticket que todavía requiere atención.');
        }
        $placeholders = implode(',', array_fill(0, count($idsTecnicos), '?'));
        $tecnicosBloqueados = $db->query(
            "SELECT id FROM tecnicos_soporte WHERE activo = 1 AND id IN ({$placeholders}) FOR UPDATE",
            $idsTecnicos
        )->getResultArray();
        if (count($tecnicosBloqueados) !== count($idsTecnicos)) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Uno o más técnicos seleccionados ya no están activos.');
        }
        $actuales = $asignacionModel->select('tecnico_id')->where('incidencia_id', $id)->where('activo', 1)->findAll();
        $idsActuales = array_map('intval', array_column($actuales, 'tecnico_id'));
        sort($idsActuales);
        $idsComparar = $idsTecnicos;
        sort($idsComparar);
        if ($idsActuales === $idsComparar) {
            $db->transRollback();
            return redirect()->to('admin/panel')->with('mensaje', 'La asignación ya coincide con la selección.');
        }

        $db->table('asignaciones_incidencia')->where('incidencia_id', $id)->where('activo', 1)
            ->update(['activo' => 0, 'fecha_fin' => date('Y-m-d H:i:s')]);
        foreach ($idsTecnicos as $tecnicoId) {
            $asignacionModel->insert([
                'incidencia_id' => $id,
                'tecnico_id' => $tecnicoId,
                'asignado_por_usuario' => (string) session()->get('usuario'),
                'asignado_por_rol' => 'admin',
                'fecha_asignacion' => date('Y-m-d H:i:s'),
                'activo' => 1,
            ]);
        }
        (new HistorialAccionTicketModel())->registrar((int) $id, 'asignacion', 'Informática actualizó la asignación de técnicos.');
        if (in_array($ticket['estado'], ['nuevo', 'en_revision'], true)) {
            $ticketModel->update($id, ['estado' => 'asignado']);
            $this->registrarCambioEstado($id, $ticket['estado'], 'asignado', 'Ticket asignado por Informática.');
        }
        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('error', 'No se pudo guardar la asignación. Inténtalo nuevamente.');
        }
        $db->transCommit();
        $notificaciones = new NotificacionTicketModel();
        $notificaciones->notificarDepartamento((int) $id, 'ticket_asignado', 'Responsable asignado', 'Informática asignó personal de soporte al ticket #' . $id . '.');
        $notificaciones->notificarTecnicosIds((int) $id, $idsTecnicos, 'ticket_asignado', 'Nuevo ticket asignado', 'Se te asignó el ticket #' . $id . ' para su atención.');
        return redirect()->to('admin/panel')->with('mensaje', 'Técnico(s) asignado(s) correctamente.');
    }

    public function tomarTicket($id)
    {
        $this->verificarAdmin();
        if (session()->get('rol') !== 'tecnico') {
            throw PageNotFoundException::forPageNotFound();
        }

        $ticketModel = new IncidenciaModel();
        $asignacionModel = new AsignacionTicketModel();
        $db = db_connect();
        $db->transBegin();
        $db->query('SELECT id FROM incidencias WHERE id = ? FOR UPDATE', [$id]);
        $ticket = $ticketModel->find($id);
        if (!$ticket || !in_array($ticket['estado'], ['nuevo', 'en_revision', 'asignado', 'en_atencion', 'esperando_respuesta'], true)) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Este ticket ya no está disponible para tomarse.');
        }
        $asignados = $asignacionModel->where('incidencia_id', $id)->where('activo', 1)->countAllResults();
        if ($asignados > 0) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Otro integrante ya está asignado a este ticket. Solicita la reasignación al administrador.');
        }

        $asignacionModel->insert([
            'incidencia_id' => $id,
            'tecnico_id' => session()->get('id'),
            'asignado_por_usuario' => (string) session()->get('usuario'),
            'asignado_por_rol' => 'tecnico',
            'fecha_asignacion' => date('Y-m-d H:i:s'),
            'activo' => 1,
        ]);
        (new HistorialAccionTicketModel())->registrar((int) $id, 'asignacion', 'Un técnico tomó el ticket para atenderlo.');
        if (in_array($ticket['estado'], ['nuevo', 'en_revision'], true)) {
            $ticketModel->update($id, ['estado' => 'asignado']);
            $this->registrarCambioEstado($id, $ticket['estado'], 'asignado', 'Ticket tomado por ' . session()->get('nombre_tecnico') . '.');
        }
        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->with('error', 'No se pudo tomar el ticket. Inténtalo nuevamente.');
        }
        $db->transCommit();
        (new NotificacionTicketModel())->notificarDepartamento((int) $id, 'ticket_asignado', 'Responsable asignado', 'Un técnico de soporte tomó el ticket #' . $id . '.');
        return redirect()->to('admin/panel')->with('mensaje', 'Tomaste este ticket para atenderlo.');
    }

    private function agruparAsignaciones(array $asignaciones): array
    {
        $porTicket = [];
        foreach ($asignaciones as $asignacion) {
            $porTicket[$asignacion['incidencia_id']][] = $asignacion;
        }
        return $porTicket;
    }

    private function cerrarAsignaciones($id): void
    {
        db_connect()->table('asignaciones_incidencia')
            ->where('incidencia_id', $id)->where('activo', 1)
            ->update(['activo' => 0, 'fecha_fin' => date('Y-m-d H:i:s')]);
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
            $datos['fecha_resolucion'] = null;
        } elseif ($estado === 'en_atencion' && in_array($actual['estado'], ['resuelto', 'cerrado'], true)) {
            $datos['fecha_finalizacion'] = null;
            $datos['fecha_resolucion'] = null;
        } elseif ($estado === 'resuelto' && $actual['estado'] !== 'resuelto') {
            $datos['fecha_resolucion'] = date('Y-m-d H:i:s');
        }
        $incidenciaModel->update($id, $datos);
        if ($datos['prioridad'] !== $actual['prioridad']) {
            (new HistorialAccionTicketModel())->registrar((int) $id, 'prioridad', 'Prioridad: ' . $actual['prioridad'] . ' → ' . $datos['prioridad'] . '.');
        }
        if ($estado === 'cancelado') {
            $this->cerrarAsignaciones($id);
        }
        if ($estado !== $actual['estado']) {
            $this->registrarCambioEstado($id, $actual['estado'], $estado, trim((string) $this->request->getPost('motivo')));
            if ($estado === 'resuelto') {
                (new NotificacionTicketModel())->notificarDepartamento((int) $id, 'ticket_resuelto', 'Solución registrada', 'Informática marcó como resuelto el ticket #' . $id . '. Revisa la solución y confirma el cierre o reabre el caso.');
            } elseif ($estado === 'cancelado') {
                (new NotificacionTicketModel())->notificarDepartamento((int) $id, 'ticket_cancelado', 'Ticket cancelado', 'Informática canceló el ticket #' . $id . '.');
            }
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
            'fecha_resolucion' => date('Y-m-d H:i:s'),
            'fecha_finalizacion' => null,
        ]);
        $this->registrarCambioEstado($id, $actual['estado'], 'resuelto', 'Soporte registró una solución.');
        (new NotificacionTicketModel())->notificarDepartamento((int) $id, 'ticket_resuelto', 'Solución registrada', 'Informática marcó como resuelto el ticket #' . $id . '. Revisa la solución y confirma el cierre o reabre el caso.');
        return redirect()->to('admin/panel')->with('mensaje', 'Ticket marcado como resuelto; queda pendiente de confirmación del área.');
    }

    public function descargarAdjunto($id)
    {
        $this->verificarAdmin();
        $adjunto = (new AdjuntoTicketModel())->find($id);
        if (!$adjunto) {
            return $this->response->setStatusCode(404);
        }
        $ruta = $this->rutaAdjuntoSegura($adjunto);
        if ($ruta === null) {
            return $this->response->setStatusCode(404);
        }
        $nombre = preg_replace('/[\x00-\x1F\x7F]/u', '_', basename((string) $adjunto['nombre_original'])) ?: 'adjunto';
        return $this->response->download($ruta, null)->setFileName($nombre);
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
    $data['mensajes'] = (new MensajeTicketModel())->porTicket((int) $id);

    return view('admin/seguimiento', $data);
}

public function guardarSeguimiento($id)
{
    $this->verificarAdmin();

    $ticket = (new IncidenciaModel())->find($id);
    if (!$ticket || !in_array($ticket['estado'], ['nuevo', 'en_revision', 'asignado', 'en_atencion', 'esperando_respuesta'], true)) {
        return redirect()->back()->with('error', 'Solo se puede conversar sobre tickets que aún requieren atención.');
    }

    $texto = trim((string) $this->request->getPost('mensaje'));
    $tipoFormulario = (string) $this->request->getPost('tipo');
    if ($texto === '' || mb_strlen($texto) > 5000 || !in_array($tipoFormulario, ['publico', 'solicitud', 'interno'], true)) {
        return redirect()->back()->with('error', 'Escribe un mensaje de hasta 5000 caracteres y elige un tipo válido.');
    }
    if ($tipoFormulario === 'solicitud' && $ticket['estado'] !== 'esperando_respuesta'
        && !EstadoTicket::puedeCambiarSoporte($ticket['estado'], 'esperando_respuesta')) {
        return redirect()->back()->with('error', 'Primero pon el ticket en revisión o en atención para solicitar datos al área.');
    }

    $rol = (string) session()->get('rol');
    $usuario = (string) (session()->get('nombre_tecnico') ?? session()->get('nombre_area') ?? session()->get('usuario'));
    $tipo = $tipoFormulario === 'solicitud' ? 'solicitud_informacion' : ($tipoFormulario === 'interno' ? 'nota_interna' : 'comentario');
    $visibilidad = $tipoFormulario === 'interno' ? 'interna' : 'publica';
    $db = db_connect();
    $db->transBegin();
    $resultado = (new MensajeTicketModel())->insert([
        'incidencia_id' => $id,
        'autor_id' => session()->get('id'),
        'autor_usuario' => $usuario,
        'autor_rol' => $rol,
        'tipo' => $tipo,
        'visibilidad' => $visibilidad,
        'mensaje' => $texto,
        'fecha_registro' => date('Y-m-d H:i:s'),
    ]);
    if ($resultado === false) {
        $db->transRollback();
        return redirect()->back()->with('error', 'No se pudo guardar el mensaje.');
    }
    (new HistorialAccionTicketModel())->registrar((int) $id, 'mensaje', 'Soporte agregó ' . $tipo . '.');
    if ($tipoFormulario === 'solicitud' && $ticket['estado'] !== 'esperando_respuesta') {
        (new IncidenciaModel())->update($id, ['estado' => 'esperando_respuesta']);
        $this->registrarCambioEstado($id, $ticket['estado'], 'esperando_respuesta', 'Soporte solicitó información al área.');
    }
    if ($db->transStatus() === false) {
        $db->transRollback();
        return redirect()->back()->with('error', 'No se pudo guardar la comunicación.');
    }
    $db->transCommit();
    if ($visibilidad === 'publica') {
        (new NotificacionTicketModel())->notificarDepartamento(
            (int) $id,
            $tipoFormulario === 'solicitud' ? 'solicitud_informacion' : 'comentario_soporte',
            $tipoFormulario === 'solicitud' ? 'Informática solicita información' : 'Nuevo mensaje de Informática',
            'Informática agregó un mensaje al ticket #' . $id . '. Ingresa para leerlo y responder si corresponde.'
        );
    }
    return redirect()->to('admin/seguimiento/' . $id)->with('mensaje', 'Mensaje guardado en el ticket.');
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
            (new HistorialAccionTicketModel())->registrar((int) $id, 'repuesto', 'Se registró ' . $cantidad . ' × ' . $nombreRepuesto . '.');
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
        (new HistorialAccionTicketModel())->registrar((int) $id, 'cambio_estado', $anterior . ' → ' . $nuevo . ($motivo !== '' ? ': ' . $motivo : ''));
    }

    
    
}
