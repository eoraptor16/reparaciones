<?php

namespace App\Models;

use CodeIgniter\Model;

class RolSistemaModel extends Model
{
    protected $table = 'roles_sistema';
    protected $primaryKey = 'id';
    protected $allowedFields = ['codigo', 'nombre'];
    protected $useTimestamps = false;
}
