<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EquipoTicket extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('equipo_inventario_id', 'incidencias')) {
            $this->db->query('ALTER TABLE incidencias ADD COLUMN equipo_inventario_id INT NULL AFTER departamento_id');
            $this->db->query('CREATE INDEX idx_incidencias_equipo ON incidencias (equipo_inventario_id)');
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('equipo_inventario_id', 'incidencias')) {
            $this->db->query('DROP INDEX idx_incidencias_equipo ON incidencias');
            $this->db->query('ALTER TABLE incidencias DROP COLUMN equipo_inventario_id');
        }
    }
}
