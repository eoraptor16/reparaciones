<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class DatosTicket extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('asunto', 'incidencias')) {
            $this->db->query("ALTER TABLE incidencias
                ADD COLUMN asunto VARCHAR(150) NULL AFTER departamento_id,
                ADD COLUMN urgencia ENUM('baja','normal','alta','critica') NOT NULL DEFAULT 'normal' AFTER descripcion,
                ADD COLUMN impacto ENUM('personal','area','varias_areas','servicio_municipal') NOT NULL DEFAULT 'area' AFTER urgencia,
                MODIFY COLUMN equipo_o_recurso VARCHAR(150) NULL");
            $this->db->query("UPDATE incidencias SET asunto = CONCAT('Solicitud de soporte #', id) WHERE asunto IS NULL OR asunto = ''");
            $this->db->query("ALTER TABLE incidencias MODIFY COLUMN asunto VARCHAR(150) NOT NULL");
        }

        if (!$this->db->tableExists('adjuntos_tickets')) {
            $this->db->query("CREATE TABLE adjuntos_tickets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            incidencia_id INT NOT NULL,
            nombre_original VARCHAR(255) NOT NULL,
            ruta VARCHAR(255) NOT NULL,
            tipo_mime VARCHAR(100) NOT NULL,
            tamano_bytes BIGINT UNSIGNED NOT NULL,
            usuario_subida VARCHAR(100) NOT NULL,
            fecha_subida DATETIME NOT NULL,
            INDEX idx_adjuntos_incidencia (incidencia_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS adjuntos_tickets');
        if ($this->db->fieldExists('asunto', 'incidencias')) {
            $this->db->query("ALTER TABLE incidencias
                DROP COLUMN asunto,
                DROP COLUMN urgencia,
                DROP COLUMN impacto,
                MODIFY COLUMN equipo_o_recurso VARCHAR(100) NOT NULL");
        }
    }
}
