<?php

namespace App\Models;

use CodeIgniter\Model;

class RepuestoIncidenciaModel extends Model
{
    protected $table         = 'repuestos_incidencias';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'incidencia_id',
        'nombre_repuesto',
        'cantidad',
        'observacion',
        'fecha_registro'
    ];
}