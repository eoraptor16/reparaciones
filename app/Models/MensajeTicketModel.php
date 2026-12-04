<?php

namespace App\Models;

use CodeIgniter\Model;

class MensajeTicketModel extends Model
{
    protected $table = 'mensajes_ticket';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'incidencia_id',
        'autor_id',
        'autor_usuario',
        'autor_rol',
        'tipo',
        'visibilidad',
        'mensaje',
        'fecha_registro',
    ];
    protected $useTimestamps = false;

    public function porTicket(int $incidenciaId, bool $soloPublicos = false): array
    {
        $consulta = $this->where('incidencia_id', $incidenciaId);
        if ($soloPublicos) {
            $consulta->where('visibilidad', 'publica');
        }
        return $consulta->orderBy('id', 'ASC')->findAll();
    }
}
