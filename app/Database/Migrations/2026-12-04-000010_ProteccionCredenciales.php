<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ProteccionCredenciales extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE administradores MODIFY password VARCHAR(255) NOT NULL');
        $this->db->query('ALTER TABLE departamentos MODIFY password VARCHAR(255) NOT NULL');

        foreach (['administradores', 'departamentos'] as $tabla) {
            foreach ($this->db->table($tabla)->select('id, password')->get()->getResultArray() as $cuenta) {
                $clave = (string) $cuenta['password'];
                $info = password_get_info($clave);
                if (($info['algo'] ?? null) !== null && ($info['algo'] ?? 0) !== 0) {
                    continue;
                }
                $this->db->table($tabla)->where('id', $cuenta['id'])
                    ->update(['password' => password_hash($clave, PASSWORD_DEFAULT)]);
            }
        }
    }

    public function down()
    {
        // Las contraseñas hash no pueden convertirse de forma segura a su texto original.
    }
}
