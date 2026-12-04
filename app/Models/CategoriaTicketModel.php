<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoriaTicketModel extends Model
{
    protected $table = 'categorias_ticket';
    protected $primaryKey = 'id';
    protected $allowedFields = ['nombre', 'activa'];
    protected $useTimestamps = false;
}
