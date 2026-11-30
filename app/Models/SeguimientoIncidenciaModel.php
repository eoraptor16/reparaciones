<?php

namespace App\Models;

use CodeIgniter\Model;

class SeguimientoIncidenciaModel extends Model
{
    protected $table         = 'seguimiento_incidencias';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'incidencia_id',
        'nota',
        'fecha_registro'
    ];
}