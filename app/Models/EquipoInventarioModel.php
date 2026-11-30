<?php

namespace App\Models;

use CodeIgniter\Model;

class EquipoInventarioModel extends Model
{
    protected $table         = 'equipos_inventario';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'departamento_id',
        'codigo_patrimonial',
        'nombre_equipo',
        'tipo_equipo',
        'estado_equipo',
        'fecha_registro'
    ];

    public function obtenerPorDepartamento($departamentoId)
    {
        return $this->where('departamento_id', $departamentoId)
                    ->orderBy('id', 'DESC')
                    ->findAll();
    }
}