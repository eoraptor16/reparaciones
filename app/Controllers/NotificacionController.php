<?php

namespace App\Controllers;

use App\Models\NotificacionTicketModel;

class NotificacionController extends BaseController
{
    private function destino(): array
    {
        if (!session()->get('logged_in')) {
            return ['', 0];
        }
        return [(string) session()->get('rol'), (int) session()->get('id')];
    }

    public function index()
    {
        [$rol, $destinatarioId] = $this->destino();
        if ($rol === '') {
            return redirect()->to('/');
        }
        return view('notificaciones/index', [
            'notificaciones' => (new NotificacionTicketModel())->porDestinatario($rol, $destinatarioId),
            'noLeidas' => (new NotificacionTicketModel())->contarNoLeidas($rol, $destinatarioId),
        ]);
    }

    public function abrir($id)
    {
        [$rol, $destinatarioId] = $this->destino();
        if ($rol === '') {
            return redirect()->to('/');
        }
        $notificacion = (new NotificacionTicketModel())->marcarLeida((int) $id, $rol, $destinatarioId);
        if (!$notificacion) {
            return redirect()->to('notificaciones');
        }
        $ruta = $rol === 'departamento' ? 'departamento/detalles/' : 'admin/detalles/';
        return redirect()->to($ruta . (int) $notificacion['incidencia_id']);
    }

    public function leerTodas()
    {
        [$rol, $destinatarioId] = $this->destino();
        if ($rol === '') {
            return redirect()->to('/');
        }
        (new NotificacionTicketModel())->marcarTodasLeidas($rol, $destinatarioId);
        return redirect()->to('notificaciones')->with('mensaje', 'Avisos marcados como leídos.');
    }
}
