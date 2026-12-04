<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificacionTicketModel extends Model
{
    protected $table = 'notificaciones_ticket';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'incidencia_id', 'destinatario_rol', 'destinatario_id', 'destinatario_usuario', 'tipo',
        'titulo', 'mensaje', 'fecha_registro', 'fecha_leida',
    ];
    protected $useTimestamps = false;

    public function crear(int $ticketId, string $rol, int $destinatarioId, string $usuario, string $tipo, string $titulo, string $mensaje): void
    {
        if ($usuario === '') {
            return;
        }
        $this->insert([
            'incidencia_id' => $ticketId,
            'destinatario_rol' => $rol,
            'destinatario_id' => $destinatarioId,
            'destinatario_usuario' => $usuario,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'fecha_registro' => date('Y-m-d H:i:s'),
            'fecha_leida' => null,
        ]);
    }

    public function notificarDepartamento(int $ticketId, string $tipo, string $titulo, string $mensaje): void
    {
        $ticket = db_connect()->table('incidencias i')
            ->select('d.id, d.usuario')
            ->join('departamentos d', 'd.id = i.departamento_id')
            ->where('i.id', $ticketId)->get()->getRowArray();
        if ($ticket) {
            $this->crear($ticketId, 'departamento', (int) $ticket['id'], $ticket['usuario'], $tipo, $titulo, $mensaje);
        }
    }

    public function notificarAdministradores(int $ticketId, string $tipo, string $titulo, string $mensaje): void
    {
        foreach (db_connect()->table('administradores')->select('id, usuario')->get()->getResultArray() as $admin) {
            $this->crear($ticketId, 'admin', (int) $admin['id'], $admin['usuario'], $tipo, $titulo, $mensaje);
        }
    }

    public function notificarTecnicosAsignados(int $ticketId, string $tipo, string $titulo, string $mensaje, bool $incluirHistorial = false): void
    {
        $consulta = db_connect()->table('asignaciones_incidencia a')
            ->distinct()->select('t.id, t.usuario')
            ->join('tecnicos_soporte t', 't.id = a.tecnico_id')
            ->where('a.incidencia_id', $ticketId)->where('t.activo', 1);
        if (!$incluirHistorial) {
            $consulta->where('a.activo', 1);
        }
        $tecnicos = $consulta->get()->getResultArray();
        if ($tecnicos === []) {
            $this->notificarAdministradores($ticketId, $tipo, $titulo, $mensaje);
            return;
        }
        foreach ($tecnicos as $tecnico) {
            $this->crear($ticketId, 'tecnico', (int) $tecnico['id'], $tecnico['usuario'], $tipo, $titulo, $mensaje);
        }
    }

    public function notificarTecnicosIds(int $ticketId, array $tecnicoIds, string $tipo, string $titulo, string $mensaje): void
    {
        if ($tecnicoIds === []) {
            return;
        }
        $tecnicos = db_connect()->table('tecnicos_soporte')->select('id, usuario')
            ->where('activo', 1)->whereIn('id', $tecnicoIds)->get()->getResultArray();
        foreach ($tecnicos as $tecnico) {
            $this->crear($ticketId, 'tecnico', (int) $tecnico['id'], $tecnico['usuario'], $tipo, $titulo, $mensaje);
        }
    }

    public function porDestinatario(string $rol, int $destinatarioId): array
    {
        return $this->where('destinatario_rol', $rol)
            ->where('destinatario_id', $destinatarioId)
            ->orderBy('fecha_registro', 'DESC')->findAll(100);
    }

    public function contarNoLeidas(string $rol, int $destinatarioId): int
    {
        return $this->where('destinatario_rol', $rol)
            ->where('destinatario_id', $destinatarioId)
            ->where('fecha_leida', null)->countAllResults();
    }

    public function marcarLeida(int $id, string $rol, int $destinatarioId): ?array
    {
        $notificacion = $this->where('id', $id)
            ->where('destinatario_rol', $rol)
            ->where('destinatario_id', $destinatarioId)->first();
        if (!$notificacion) {
            return null;
        }
        if ($notificacion['fecha_leida'] === null) {
            $this->update($id, ['fecha_leida' => date('Y-m-d H:i:s')]);
        }
        return $notificacion;
    }

    public function marcarTodasLeidas(string $rol, int $destinatarioId): void
    {
        $this->where('destinatario_rol', $rol)->where('destinatario_id', $destinatarioId)
            ->where('fecha_leida', null)->set(['fecha_leida' => date('Y-m-d H:i:s')])->update();
    }
}
