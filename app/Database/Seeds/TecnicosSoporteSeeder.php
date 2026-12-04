<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TecnicosSoporteSeeder extends Seeder
{
    public function run(): void
    {
        $builder = $this->db->table('tecnicos_soporte');
        $nombresDemo = [
            'Ana Demo Quispe', 'Luis Demo Huamán', 'Carla Demo Flores', 'Diego Demo Condori',
            'Elena Demo Paredes', 'Bruno Demo Salas', 'Gabriela Demo Núñez', 'Hugo Demo Vargas',
            'Irene Demo Cárdenas', 'Javier Demo Rojas',
        ];
        foreach ($nombresDemo as $indice => $nombre) {
            $numero = $indice + 1;
            $usuario = sprintf('soporte%02d', $numero);
            if ($builder->where('usuario', $usuario)->countAllResults() > 0) {
                continue;
            }
            if ($this->db->table('tecnicos_soporte')->where('activo', 1)->countAllResults() >= 10) {
                break;
            }

            $builder->insert([
                'nombre_completo' => $nombre,
                'usuario' => $usuario,
                'password_hash' => password_hash(sprintf('DemoSoporte%02d!2026', $numero), PASSWORD_DEFAULT),
                'correo' => null,
                'activo' => 1,
                'creado_en' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
