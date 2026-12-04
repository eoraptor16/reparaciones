<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class MensajesTicket extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('mensajes_ticket')) {
            $this->db->query("CREATE TABLE mensajes_ticket (
                id INT AUTO_INCREMENT PRIMARY KEY,
                incidencia_id INT NOT NULL,
                autor_id INT NULL,
                autor_usuario VARCHAR(100) NOT NULL,
                autor_rol VARCHAR(30) NOT NULL,
                tipo ENUM('comentario','solicitud_informacion','respuesta','nota_interna') NOT NULL,
                visibilidad ENUM('publica','interna') NOT NULL DEFAULT 'publica',
                mensaje TEXT NOT NULL,
                fecha_registro DATETIME NOT NULL,
                INDEX idx_mensajes_ticket_fecha (incidencia_id, fecha_registro)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS mensajes_ticket');
    }
}
