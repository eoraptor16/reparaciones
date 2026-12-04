<?php

namespace App\Controllers;

use App\Models\AdministradorModel;
use App\Models\DepartamentoModel;
use App\Models\TecnicoSoporteModel;

class AuthController extends BaseController
{
    private function claveValida(string $clave, ?string $guardada): bool
    {
        if ($guardada === null || $guardada === '') {
            return false;
        }
        return password_verify($clave, $guardada);
    }

    public function index()
    {
        if (session()->get('logged_in')) {
            if (in_array(session()->get('rol'), ['admin', 'tecnico'], true)) {
                return redirect()->to('admin/panel');
            }
            if (session()->get('rol') === 'departamento') {
                return redirect()->to('departamento/reportar');
            }
        }

        return view('auth/login');
    }

    public function autenticar()
    {
        $session = session();
        $usuario = trim((string) $this->request->getPost('usuario'));
        $password = (string) $this->request->getPost('password');

        $adminModel = new AdministradorModel();
        $datosAdmin = $adminModel->where('usuario', $usuario)->first();

        if ($datosAdmin && $this->claveValida($password, $datosAdmin['password'])) {
            $session->regenerate(true);
            $session->set([
                'id'          => $datosAdmin['id'],
                'usuario'     => $datosAdmin['usuario'],
                'nombre_area' => $datosAdmin['nombre_area'],
                'rol'         => 'admin',
                'logged_in'   => true
            ]);

            return redirect()->to('admin/panel');
        }

        $tecnico = (new TecnicoSoporteModel())->where('usuario', $usuario)->where('activo', 1)->first();
        if ($tecnico && $this->claveValida($password, $tecnico['password_hash'])) {
            $session->regenerate(true);
            $session->set([
                'id' => $tecnico['id'],
                'usuario' => $tecnico['usuario'],
                'nombre_tecnico' => $tecnico['nombre_completo'],
                'rol' => 'tecnico',
                'logged_in' => true,
            ]);
            return redirect()->to('admin/panel');
        }

        $departamentoModel = new DepartamentoModel();
        $datosDepto = $departamentoModel->where('usuario', $usuario)->first();

        if ($datosDepto && $this->claveValida($password, $datosDepto['password'])) {
            $session->regenerate(true);
            $session->set([
                'id'                  => $datosDepto['id'],
                'usuario'             => $datosDepto['usuario'],
                'nombre_departamento' => $datosDepto['nombre_departamento'],
                'rol'                 => 'departamento',
                'logged_in'           => true
            ]);

            return redirect()->to('departamento/reportar');
        }

        return redirect()->back()->with('error', 'Credenciales inválidas');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/');
    }
}
