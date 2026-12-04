<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CierreTicket extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('fecha_resolucion', 'incidencias')) {
            $this->forge->addColumn('incidencias', [
                'fecha_resolucion' => [
                    'type' => 'DATETIME',
                    'null' => true,
                    'after' => 'fecha_reporte',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('fecha_resolucion', 'incidencias')) {
            $this->forge->dropColumn('incidencias', 'fecha_resolucion');
        }
    }
}
