<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AsignacionesTickets extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('asignaciones_incidencia')) {
            $this->db->query("CREATE TABLE asignaciones_incidencia (
                id INT AUTO_INCREMENT PRIMARY KEY,
                incidencia_id INT NOT NULL,
                tecnico_id INT NOT NULL,
                asignado_por_usuario VARCHAR(100) NOT NULL,
                asignado_por_rol VARCHAR(30) NOT NULL,
                fecha_asignacion DATETIME NOT NULL,
                fecha_fin DATETIME NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                INDEX idx_asignaciones_ticket_activo (incidencia_id, activo),
                INDEX idx_asignaciones_tecnico_activo (tecnico_id, activo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS asignaciones_incidencia');
    }
}
