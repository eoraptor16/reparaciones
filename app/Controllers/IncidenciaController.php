<?php

namespace App\Controllers;

use App\Models\EquipoInventarioModel;
use App\Models\IncidenciaModel;
use App\Models\RepuestoIncidenciaModel;
use App\Models\HistorialEstadoTicketModel;
use App\Models\AdjuntoTicketModel;
use App\Models\AsignacionTicketModel;
use App\Models\MensajeTicketModel;
use App\Models\HistorialAccionTicketModel;
use App\Models\NotificacionTicketModel;
use App\Libraries\EstadoTicket;
use CodeIgniter\Exceptions\PageNotFoundException;

class IncidenciaController extends BaseController
{
    private function verificarDepartamento()
    {
        if (!session()->get('logged_in') || session()->get('rol') !== 'departamento') {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    public function index()
    {
        $this->verificarDepartamento();

        $equipoModel = new EquipoInventarioModel();
        $deptoId = session()->get('id');

        $data['nombre_departamento'] = session()->get('nombre_departamento');
        $data['categoriasTicket'] = [
            'Impresora' => 'Impresora', 'Red' => 'Red / internet', 'Software' => 'Software',
            'Hardware' => 'Hardware / equipo', 'Accesos' => 'Accesos o cuentas', 'Otro' => 'Otro servicio o problema',
        ];
        $data['urgenciasTicket'] = ['baja' => 'Baja', 'normal' => 'Normal', 'alta' => 'Alta', 'critica' => 'Crítica'];
        $data['impactosTicket'] = [
            'personal' => 'Una persona', 'area' => 'Mi área', 'varias_areas' => 'Varias áreas',
            'servicio_municipal' => 'Un servicio municipal importante',
        ];
        $data['equipos'] = $equipoModel->obtenerPorDepartamento($deptoId);

        helper('form');
        return view('departamentos/reportar', $data);
    }

    public function misTickets()
    {
        $this->verificarDepartamento();

        $estado = (string) $this->request->getGet('estado');
        $urgencia = (string) $this->request->getGet('urgencia');
        $busqueda = trim((string) $this->request->getGet('q'));
        $consulta = (new IncidenciaModel())->obtenerConDepartamento()
            ->where('incidencias.departamento_id', session()->get('id'));

        if (array_key_exists($estado, EstadoTicket::LABELS)) {
            $consulta->where('incidencias.estado', $estado);
        }
        if (in_array($urgencia, ['baja', 'normal', 'alta', 'critica'], true)) {
            $consulta->where('incidencias.urgencia', $urgencia);
        }
        if ($busqueda !== '') {
            $consulta->groupStart()
                ->like('incidencias.asunto', $busqueda)
                ->orLike('incidencias.descripcion', $busqueda)
                ->orLike('incidencias.equipo_o_recurso', $busqueda)
                ->groupEnd();
        }

        $tickets = $consulta->orderBy('incidencias.fecha_reporte', 'DESC')->findAll();
        $ids = array_column($tickets, 'id');
        $data = [
            'nombre_departamento' => session()->get('nombre_departamento'),
            'tickets' => $tickets,
            'estadosTicket' => EstadoTicket::LABELS,
            'asignacionesPorTicket' => [],
            'filtros' => ['estado' => $estado, 'urgencia' => $urgencia, 'q' => $busqueda],
        ];
        foreach ((new AsignacionTicketModel())->obtenerPorIncidencias($ids) as $asignacion) {
            $data['asignacionesPorTicket'][$asignacion['incidencia_id']][] = $asignacion;
        }

        return view('departamentos/mis_tickets', $data);
    }

    public function guardar()
    {
        $this->verificarDepartamento();

        $incidenciaModel = new IncidenciaModel();
        $reglas = [
            'asunto' => 'required|max_length[150]',
            'tipo_incidencia' => 'required|in_list[Impresora,Red,Software,Hardware,Accesos,Otro]',
            'descripcion' => 'required|min_length[10]',
            'equipo_o_recurso' => 'permit_empty|max_length[150]',
            'urgencia' => 'required|in_list[baja,normal,alta,critica]',
            'impacto' => 'required|in_list[personal,area,varias_areas,servicio_municipal]',
        ];
        if (!$this->validate($reglas)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $archivos = array_values(array_filter(
            $this->request->getFileMultiple('adjuntos') ?? [],
            static fn ($archivo) => $archivo->getError() !== UPLOAD_ERR_NO_FILE
        ));
        if (count($archivos) > 3) {
            return redirect()->back()->withInput()->with('error', 'Puedes adjuntar hasta 3 archivos por ticket.');
        }
        $extensionesMime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        foreach ($archivos as $archivo) {
            $extension = strtolower($archivo->getClientExtension());
            if (!$archivo->isValid() || $archivo->getSize() > 5 * 1024 * 1024
                || !isset($extensionesMime[$extension]) || $archivo->getMimeType() !== $extensionesMime[$extension]) {
                return redirect()->back()->withInput()->with('error', 'Cada adjunto debe ser PDF, JPG, PNG o WEBP y no superar 5 MB.');
            }
        }
        $directorioAdjuntos = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'tickets';
        if ($archivos !== [] && !is_dir($directorioAdjuntos)
            && !mkdir($directorioAdjuntos, 0750, true) && !is_dir($directorioAdjuntos)) {
            return redirect()->back()->withInput()->with('error', 'No se pudo preparar el almacenamiento de adjuntos.');
        }
        if ($archivos !== [] && !is_writable($directorioAdjuntos)) {
            return redirect()->back()->withInput()->with('error', 'El almacenamiento de adjuntos no permite guardar archivos.');
        }

        $equipoSeleccionado = trim((string) $this->request->getPost('equipo_inventario'));
        $equipoManual = trim((string) $this->request->getPost('equipo_o_recurso'));
        if ($equipoSeleccionado !== '' && $equipoManual !== '') {
            return redirect()->back()->withInput()->with('error', 'Selecciona un equipo del inventario o describe otro equipo o servicio, pero no ambos.');
        }
        $equipoInventarioId = null;
        $equipoFinal = $equipoManual;
        if ($equipoSeleccionado !== '') {
            if (!ctype_digit($equipoSeleccionado)) {
                return redirect()->back()->withInput()->with('error', 'El equipo seleccionado no es válido.');
            }
            $equipo = (new EquipoInventarioModel())
                ->where('id', (int) $equipoSeleccionado)
                ->where('departamento_id', session()->get('id'))
                ->first();
            if (!$equipo) {
                return redirect()->back()->withInput()->with('error', 'Ese equipo no pertenece al inventario de tu área.');
            }
            $equipoInventarioId = (int) $equipo['id'];
            $equipoFinal = $equipo['codigo_patrimonial'] . ' - ' . $equipo['nombre_equipo'];
        }

        $categoria = db_connect()->table('categorias_ticket')
            ->where('nombre', $this->request->getPost('tipo_incidencia'))->get()->getRowArray();
        $incidenciaModel->save([
            'departamento_id'  => session()->get('id'),
            'equipo_inventario_id' => $equipoInventarioId,
            'asunto'           => trim((string) $this->request->getPost('asunto')),
            'equipo_o_recurso' => $equipoFinal !== '' ? $equipoFinal : null,
            'categoria_id'     => $categoria['id'] ?? null,
            'tipo_incidencia'  => $this->request->getPost('tipo_incidencia'),
            'descripcion'      => $this->request->getPost('descripcion'),
            'urgencia'         => $this->request->getPost('urgencia'),
            'impacto'          => $this->request->getPost('impacto'),
            'prioridad'        => 'sin_asignar',
            'estado'           => 'nuevo',
            'solucion'         => null,
            'fecha_reporte'    => date('Y-m-d H:i:s'),
            'fecha_finalizacion' => null
        ]);

        $id = $incidenciaModel->getInsertID();
        (new HistorialAccionTicketModel())->registrar($id, 'ticket_creado', 'Ticket registrado por el área solicitante.');
        $this->registrarCambioEstado($id, null, 'nuevo', 'Ticket creado por el área solicitante.');
        (new NotificacionTicketModel())->notificarAdministradores(
            $id, 'ticket_recibido', 'Nuevo ticket recibido', 'Se recibió el ticket #' . $id . ': ' . trim((string) $this->request->getPost('asunto')) . '.'
        );

        if ($archivos !== []) {
            $modeloAdjunto = new AdjuntoTicketModel();
            foreach ($archivos as $archivo) {
                $extension = strtolower($archivo->getClientExtension());
                $nombreAlmacenado = bin2hex(random_bytes(16)) . '.' . $extension;
                $archivo->move($directorioAdjuntos, $nombreAlmacenado);
                $nombreOriginal = basename(str_replace('\\', '/', $archivo->getClientName()));
                $nombreOriginal = preg_replace('/[\x00-\x1F\x7F]/u', '_', $nombreOriginal) ?: 'adjunto.' . $extension;
                $modeloAdjunto->save([
                    'incidencia_id' => $id,
                    'nombre_original' => $nombreOriginal,
                    'ruta' => 'tickets/' . $nombreAlmacenado,
                    'tipo_mime' => $archivo->getMimeType(),
                    'tamano_bytes' => $archivo->getSize(),
                    'usuario_subida' => (string) session()->get('usuario'),
                    'fecha_subida' => date('Y-m-d H:i:s'),
                ]);
                (new HistorialAccionTicketModel())->registrar($id, 'adjunto', 'Se adjuntó ' . $nombreOriginal . '.');
            }
        }

        return redirect()->to('departamento/tickets')->with('mensaje', 'Ticket enviado. Puedes revisar aquí su avance y las respuestas de Informática.');
    }

    public function detalles($id)
    {
        $this->verificarDepartamento();

        $incidenciaModel = new IncidenciaModel();
        $repuestoModel = new RepuestoIncidenciaModel();

        $incidencia = $incidenciaModel->obtenerConDepartamento()
            ->where('incidencias.id', $id)
            ->where('incidencias.departamento_id', session()->get('id'))
            ->first();

        if (!$incidencia) {
            return redirect()->to('departamento/reportar');
        }

        $data['incidencia'] = $incidencia;
        $data['repuestos'] = $repuestoModel
            ->where('incidencia_id', $id)
            ->orderBy('id', 'ASC')
            ->findAll();
        $data['historialEstados'] = (new HistorialEstadoTicketModel())
            ->where('incidencia_id', $id)->orderBy('id', 'ASC')->findAll();
        $data['adjuntos'] = (new AdjuntoTicketModel())->where('incidencia_id', $id)->orderBy('id', 'ASC')->findAll();
        $data['asignaciones'] = (new AsignacionTicketModel())->obtenerPorIncidencias([$id]);
        $data['historialAsignaciones'] = (new AsignacionTicketModel())->obtenerPorIncidencias([$id], false);
        $data['mensajes'] = (new MensajeTicketModel())->porTicket((int) $id, true);

        return view('departamentos/detalles', $data);
    }

    public function guardarMensaje($id)
    {
        if (!session()->get('logged_in') || session()->get('rol') !== 'departamento') {
            throw PageNotFoundException::forPageNotFound();
        }
        $ticket = $this->obtenerPropia($id);
        if (!$ticket) {
            return redirect()->to('departamento/reportar');
        }
        if (!in_array($ticket['estado'], ['nuevo', 'en_revision', 'asignado', 'en_atencion', 'esperando_respuesta'], true)) {
            return redirect()->to('departamento/detalles/' . $id)->with('error', 'El ticket ya no admite nuevos mensajes. Puedes reabrirlo si el problema continúa.');
        }

        $texto = trim((string) $this->request->getPost('mensaje'));
        if ($texto === '' || mb_strlen($texto) > 5000) {
            return redirect()->to('departamento/detalles/' . $id)->with('error', 'Escribe un mensaje de hasta 5000 caracteres.');
        }

        $respondeSolicitud = $ticket['estado'] === 'esperando_respuesta';
        $db = db_connect();
        $db->transBegin();
        $resultado = (new MensajeTicketModel())->insert([
            'incidencia_id' => $id,
            'autor_id' => session()->get('id'),
            'autor_usuario' => (string) (session()->get('nombre_departamento') ?? session()->get('usuario')),
            'autor_rol' => 'departamento',
            'tipo' => $respondeSolicitud ? 'respuesta' : 'comentario',
            'visibilidad' => 'publica',
            'mensaje' => $texto,
            'fecha_registro' => date('Y-m-d H:i:s'),
        ]);
        if ($resultado === false) {
            $db->transRollback();
            return redirect()->to('departamento/detalles/' . $id)->with('error', 'No se pudo guardar tu mensaje.');
        }
        if ($respondeSolicitud) {
            (new IncidenciaModel())->update($id, ['estado' => 'en_atencion']);
            $this->registrarCambioEstado($id, 'esperando_respuesta', 'en_atencion', 'El área respondió la solicitud de información.');
        }
        (new HistorialAccionTicketModel())->registrar((int) $id, 'mensaje', $respondeSolicitud ? 'El área respondió una solicitud de información.' : 'El área agregó un comentario.');
        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to('departamento/detalles/' . $id)->with('error', 'No se pudo completar el envío del mensaje.');
        }
        $db->transCommit();
        (new NotificacionTicketModel())->notificarTecnicosAsignados(
            (int) $id,
            $respondeSolicitud ? 'respuesta_area' : 'comentario_area',
            $respondeSolicitud ? 'Respuesta del área solicitante' : 'Nuevo comentario del área solicitante',
            'El área agregó un mensaje al ticket #' . $id . '.'
        );
        return redirect()->to('departamento/detalles/' . $id)->with('mensaje', $respondeSolicitud ? 'Respuesta enviada; el ticket volvió a atención.' : 'Comentario enviado a Informática.');
    }

    public function historial()
    {
        $this->verificarDepartamento();

        $incidenciaModel = new IncidenciaModel();
        $deptoId = session()->get('id');

        $data['nombre_departamento'] = session()->get('nombre_departamento');
        $data['incidencias'] = $incidenciaModel
            ->where('departamento_id', $deptoId)
            ->whereIn('estado', ['cerrado', 'cancelado'])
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

    public function descargarAdjunto($id)
    {
        if (!session()->get('logged_in') || session()->get('rol') !== 'departamento') {
            return redirect()->to('/');
        }
        $adjunto = (new AdjuntoTicketModel())->find($id);
        if (!$adjunto || !$this->obtenerPropia($adjunto['incidencia_id'])) {
            return $this->response->setStatusCode(404);
        }
        $ruta = $this->rutaAdjuntoSegura($adjunto);
        if ($ruta === null) {
            return $this->response->setStatusCode(404);
        }
        $nombre = preg_replace('/[\x00-\x1F\x7F]/u', '_', basename((string) $adjunto['nombre_original'])) ?: 'adjunto';
        return $this->response->download($ruta, null)->setFileName($nombre);
    }

    public function cerrar($id)
    {
        $this->verificarDepartamento();
        if ($this->request->getPost('confirmado') !== '1') {
            return redirect()->to('departamento/detalles/' . $id)->with('error', 'Confirma que la solución atendió el problema para cerrar el ticket.');
        }
        return $this->cambiarEstadoPropio($id, 'cerrado', 'El área solicitante confirmó que la solución atendió el problema.');
    }

    public function reabrir($id)
    {
        $this->verificarDepartamento();
        $motivo = trim((string) $this->request->getPost('motivo'));
        if ($motivo === '') {
            return redirect()->back()->with('error', 'Indica por qué el problema continúa o volvió a presentarse.');
        }
        return $this->cambiarEstadoPropio($id, 'en_atencion', $motivo);
    }

    public function cancelar($id)
    {
        $this->verificarDepartamento();
        $incidencia = $this->obtenerPropia($id);
        if (!$incidencia) {
            return redirect()->to('departamento/reportar');
        }

        $motivo = trim((string) $this->request->getPost('motivo'));
        if ($motivo === '') {
            return redirect()->back()->with('error', 'Indica el motivo de la cancelación.');
        }

        if (in_array($incidencia['estado'], ['nuevo', 'en_revision', 'asignado'], true)) {
            return $this->guardarEstado($incidencia, 'cancelado', $motivo);
        }

        (new MensajeTicketModel())->insert([
            'incidencia_id' => $id,
            'autor_id' => session()->get('id'),
            'autor_usuario' => (string) (session()->get('nombre_departamento') ?? session()->get('usuario')),
            'autor_rol' => 'departamento',
            'tipo' => 'comentario',
            'visibilidad' => 'publica',
            'mensaje' => 'Solicitud de cancelación: ' . $motivo,
            'fecha_registro' => date('Y-m-d H:i:s'),
        ]);
        (new HistorialAccionTicketModel())->registrar((int) $id, 'mensaje', 'El área solicitó cancelar el ticket.');
        (new NotificacionTicketModel())->notificarTecnicosAsignados(
            (int) $id, 'cancelacion_solicitada', 'Solicitud de cancelación', 'El área solicitó cancelar el ticket #' . $id . '.'
        );
        return redirect()->to('departamento/detalles/' . $id)->with('mensaje', 'La solicitud de cancelación fue enviada a Informática.');
    }

    private function cambiarEstadoPropio($id, string $nuevoEstado, string $motivo)
    {
        $incidencia = $this->obtenerPropia($id);
        if (!$incidencia) {
            return redirect()->to('departamento/reportar');
        }

        $permitido = ($nuevoEstado === 'cerrado' && $incidencia['estado'] === 'resuelto')
            || ($nuevoEstado === 'en_atencion' && in_array($incidencia['estado'], ['resuelto', 'cerrado'], true));
        if (!$permitido) {
            return redirect()->back()->with('error', 'Esta acción no está disponible para el estado actual del ticket.');
        }
        if ($nuevoEstado === 'en_atencion' && $motivo === '') {
            return redirect()->back()->with('error', 'Indica por qué el problema continúa o volvió a presentarse.');
        }

        return $this->guardarEstado($incidencia, $nuevoEstado, $motivo);
    }

    private function obtenerPropia($id)
    {
        return (new IncidenciaModel())->where('id', $id)
            ->where('departamento_id', session()->get('id'))->first();
    }

    private function guardarEstado(array $incidencia, string $nuevoEstado, string $motivo)
    {
        $fechaCierre = in_array($nuevoEstado, ['cerrado', 'cancelado'], true) ? date('Y-m-d H:i:s') : null;
        $datos = [
            'estado' => $nuevoEstado,
            'fecha_finalizacion' => $fechaCierre,
        ];
        if (in_array($nuevoEstado, ['en_atencion', 'cancelado'], true)) {
            $datos['fecha_resolucion'] = null;
        }
        (new IncidenciaModel())->update($incidencia['id'], $datos);
        if (in_array($nuevoEstado, ['cerrado', 'cancelado'], true)) {
            db_connect()->table('asignaciones_incidencia')
                ->where('incidencia_id', $incidencia['id'])->where('activo', 1)
                ->update(['activo' => 0, 'fecha_fin' => date('Y-m-d H:i:s')]);
        }
        $this->registrarCambioEstado($incidencia['id'], $incidencia['estado'], $nuevoEstado, $motivo);
        if ($nuevoEstado === 'cerrado') {
            (new NotificacionTicketModel())->notificarTecnicosAsignados((int) $incidencia['id'], 'ticket_cerrado', 'Ticket confirmado y cerrado', 'El área confirmó el cierre del ticket #' . $incidencia['id'] . '.', true);
        } elseif ($nuevoEstado === 'en_atencion') {
            (new NotificacionTicketModel())->notificarTecnicosAsignados((int) $incidencia['id'], 'ticket_reabierto', 'Ticket reabierto', 'El área reabrió el ticket #' . $incidencia['id'] . ' e indicó que requiere atención.', true);
        } elseif ($nuevoEstado === 'cancelado') {
            (new NotificacionTicketModel())->notificarTecnicosAsignados((int) $incidencia['id'], 'ticket_cancelado', 'Ticket cancelado', 'El área canceló el ticket #' . $incidencia['id'] . '.', true);
        }
        return redirect()->to('departamento/detalles/' . $incidencia['id'])->with('mensaje', 'El estado del ticket fue actualizado.');
    }

    private function registrarCambioEstado($id, ?string $anterior, string $nuevo, string $motivo): void
    {
        (new HistorialEstadoTicketModel())->save([
            'incidencia_id' => $id,
            'estado_anterior' => $anterior,
            'estado_nuevo' => $nuevo,
            'usuario' => (string) (session()->get('nombre_departamento') ?? session()->get('usuario') ?? 'Sistema'),
            'rol' => (string) (session()->get('rol') ?? 'sistema'),
            'motivo' => $motivo !== '' ? $motivo : null,
            'fecha_registro' => date('Y-m-d H:i:s'),
        ]);
        (new HistorialAccionTicketModel())->registrar((int) $id, 'cambio_estado', $anterior . ' → ' . $nuevo . ($motivo !== '' ? ': ' . $motivo : ''));
    }
}
