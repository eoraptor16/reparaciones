<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class FlujoEstadosTickets extends Migration
{
    public function up()
    {
        // Conserva temporalmente los valores anteriores para migrar los registros existentes.
        $this->db->query("ALTER TABLE incidencias MODIFY estado ENUM('pendiente','en_proceso','finalizada','nuevo','en_revision','asignado','en_atencion','esperando_respuesta','resuelto','cerrado','cancelado') NOT NULL DEFAULT 'nuevo'");
        $this->db->query("UPDATE incidencias SET estado = CASE estado WHEN 'pendiente' THEN 'nuevo' WHEN 'en_proceso' THEN 'en_atencion' WHEN 'finalizada' THEN 'cerrado' ELSE estado END");
        $this->db->query("ALTER TABLE incidencias MODIFY estado ENUM('nuevo','en_revision','asignado','en_atencion','esperando_respuesta','resuelto','cerrado','cancelado') NOT NULL DEFAULT 'nuevo'");
        $this->db->query("CREATE TABLE IF NOT EXISTS historial_estados_incidencia (
            id INT AUTO_INCREMENT PRIMARY KEY,
            incidencia_id INT NOT NULL,
            estado_anterior VARCHAR(30) NULL,
            estado_nuevo VARCHAR(30) NOT NULL,
            usuario VARCHAR(100) NOT NULL,
            rol VARCHAR(30) NOT NULL,
            motivo TEXT NULL,
            fecha_registro DATETIME NOT NULL,
            INDEX idx_historial_incidencia (incidencia_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("INSERT INTO historial_estados_incidencia (incidencia_id, estado_anterior, estado_nuevo, usuario, rol, motivo, fecha_registro)
            SELECT id, NULL, estado, 'Migración inicial', 'sistema', 'Estado existente al activar el flujo de tickets', fecha_reporte FROM incidencias");
    }

    public function down()
    {
        $this->db->query("DROP TABLE IF EXISTS historial_estados_incidencia");
        $this->db->query("ALTER TABLE incidencias MODIFY estado ENUM('nuevo','en_revision','asignado','en_atencion','esperando_respuesta','resuelto','cerrado','cancelado','pendiente','en_proceso','finalizada') NOT NULL DEFAULT 'nuevo'");
        $this->db->query("UPDATE incidencias SET estado = CASE estado WHEN 'nuevo' THEN 'pendiente' WHEN 'en_revision' THEN 'pendiente' WHEN 'asignado' THEN 'en_proceso' WHEN 'en_atencion' THEN 'en_proceso' WHEN 'esperando_respuesta' THEN 'en_proceso' WHEN 'resuelto' THEN 'finalizada' WHEN 'cerrado' THEN 'finalizada' WHEN 'cancelado' THEN 'finalizada' ELSE estado END");
        $this->db->query("ALTER TABLE incidencias MODIFY estado ENUM('pendiente','en_proceso','finalizada') NOT NULL DEFAULT 'pendiente'");
    }
}
