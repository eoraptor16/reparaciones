<?php

namespace App\Models;

use CodeIgniter\Model;

class AsignacionTicketModel extends Model
{
    protected $table = 'asignaciones_incidencia';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'incidencia_id',
        'tecnico_id',
        'asignado_por_usuario',
        'asignado_por_rol',
        'fecha_asignacion',
        'fecha_fin',
        'activo',
    ];
    protected $useTimestamps = false;

    public function obtenerPorIncidencias(array $ids, bool $soloActivas = true): array
    {
        if ($ids === []) {
            return [];
        }

        $consulta = $this->select('asignaciones_incidencia.*, tecnicos_soporte.nombre_completo, tecnicos_soporte.usuario')
            ->join('tecnicos_soporte', 'tecnicos_soporte.id = asignaciones_incidencia.tecnico_id')
            ->whereIn('asignaciones_incidencia.incidencia_id', $ids);
        if ($soloActivas) {
            $consulta->where('asignaciones_incidencia.activo', 1);
        }

        return $consulta->orderBy('asignaciones_incidencia.id', 'ASC')->findAll();
    }
}
