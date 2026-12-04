<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EquipoSoporte extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('tecnicos_soporte')) {
            $this->db->query("CREATE TABLE tecnicos_soporte (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre_completo VARCHAR(120) NOT NULL,
                usuario VARCHAR(50) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                correo VARCHAR(150) NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                creado_en DATETIME NOT NULL,
                actualizado_en DATETIME NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS tecnicos_soporte');
    }
}
