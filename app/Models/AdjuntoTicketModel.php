<?php

namespace App\Models;

use CodeIgniter\Model;

class AdjuntoTicketModel extends Model
{
    protected $table = 'adjuntos_tickets';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'incidencia_id',
        'nombre_original',
        'ruta',
        'tipo_mime',
        'tamano_bytes',
        'usuario_subida',
        'fecha_subida',
    ];
}
