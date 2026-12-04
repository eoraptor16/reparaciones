<?php

namespace App\Models;

use CodeIgniter\Model;

class TecnicoSoporteModel extends Model
{
    protected $table = 'tecnicos_soporte';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'nombre_completo',
        'usuario',
        'password_hash',
        'correo',
        'activo',
        'creado_en',
        'actualizado_en',
    ];
    protected $useTimestamps = false;
}
