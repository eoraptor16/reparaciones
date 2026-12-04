<?php

namespace App\Models;

use CodeIgniter\Model;

class HistorialEstadoTicketModel extends Model
{
    protected $table = 'historial_estados_incidencia';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'incidencia_id',
        'estado_anterior',
        'estado_nuevo',
        'usuario',
        'rol',
        'motivo',
        'fecha_registro',
    ];
}
