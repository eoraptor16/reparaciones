<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class NotificacionesTicket extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS notificaciones_ticket (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            incidencia_id INT NOT NULL,
            destinatario_rol VARCHAR(30) NOT NULL,
            destinatario_id INT NOT NULL,
            destinatario_usuario VARCHAR(50) NOT NULL,
            tipo VARCHAR(40) NOT NULL,
            titulo VARCHAR(150) NOT NULL,
            mensaje VARCHAR(500) NOT NULL,
            fecha_registro DATETIME NOT NULL,
            fecha_leida DATETIME NULL,
            INDEX idx_notificaciones_destino (destinatario_rol, destinatario_id, fecha_leida, fecha_registro),
            INDEX idx_notificaciones_ticket (incidencia_id, fecha_registro)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS notificaciones_ticket');
    }
}
