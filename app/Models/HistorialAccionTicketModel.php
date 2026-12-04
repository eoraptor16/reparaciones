<?php

namespace App\Models;

use CodeIgniter\Model;

class HistorialAccionTicketModel extends Model
{
    protected $table = 'historial_acciones_ticket';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'incidencia_id', 'actor_id', 'actor_usuario', 'actor_rol',
        'accion', 'detalle', 'fecha_registro',
    ];
    protected $useTimestamps = false;

    public function registrar(int $ticketId, string $accion, ?string $detalle = null): bool
    {
        return $this->insert([
            'incidencia_id' => $ticketId,
            'actor_id' => session()->get('id'),
            'actor_usuario' => (string) (session()->get('nombre_tecnico')
                ?? session()->get('nombre_departamento')
                ?? session()->get('usuario')
                ?? 'Sistema'),
            'actor_rol' => (string) (session()->get('rol') ?? 'sistema'),
            'accion' => $accion,
            'detalle' => $detalle,
            'fecha_registro' => date('Y-m-d H:i:s'),
        ]) !== false;
    }
}
