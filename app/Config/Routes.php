<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
//$routes->get('/', 'Home::index');


$routes->get('/', 'AuthController::index');
$routes->post('login', 'AuthController::autenticar');
$routes->get('logout', 'AuthController::logout');
$routes->get('notificaciones', 'NotificacionController::index');
$routes->get('notificaciones/abrir/(:num)', 'NotificacionController::abrir/$1');
$routes->post('notificaciones/leer-todas', 'NotificacionController::leerTodas');

$routes->get('departamento/reportar', 'IncidenciaController::index');
$routes->get('departamento/tickets', 'IncidenciaController::misTickets');
$routes->post('departamento/guardar', 'IncidenciaController::guardar');
$routes->get('departamento/detalles/(:num)', 'IncidenciaController::detalles/$1');
$routes->post('departamento/mensaje/(:num)', 'IncidenciaController::guardarMensaje/$1');
$routes->post('departamento/cerrar/(:num)', 'IncidenciaController::cerrar/$1');
$routes->post('departamento/reabrir/(:num)', 'IncidenciaController::reabrir/$1');
$routes->post('departamento/cancelar/(:num)', 'IncidenciaController::cancelar/$1');
$routes->get('departamento/adjuntos/(:num)', 'IncidenciaController::descargarAdjunto/$1');

$routes->get('admin/panel', 'AdminController::index');
$routes->get('admin/tecnicos', 'AdminController::tecnicos');
$routes->post('admin/asignar/(:num)', 'AdminController::asignarTecnicos/$1');
$routes->post('admin/tomar/(:num)', 'AdminController::tomarTicket/$1');
$routes->post('admin/tecnicos/guardar', 'AdminController::guardarTecnico');
$routes->post('admin/tecnicos/actualizar/(:num)', 'AdminController::actualizarTecnico/$1');
$routes->post('admin/tecnicos/password/(:num)', 'AdminController::cambiarPasswordTecnico/$1');
$routes->post('admin/tecnicos/estado/(:num)', 'AdminController::cambiarEstadoTecnico/$1');
$routes->get('admin/detalles/(:num)', 'AdminController::detalles/$1');
$routes->get('admin/adjuntos/(:num)', 'AdminController::descargarAdjunto/$1');
$routes->post('admin/actualizar/(:num)', 'AdminController::actualizar/$1');
$routes->post('admin/finalizar/(:num)', 'AdminController::finalizar/$1');
$routes->get('admin/historial', 'AdminController::historial');
$routes->get('departamento/historial', 'IncidenciaController::historial');


$routes->post('admin/seguimiento/guardar/(:num)', 'AdminController::guardarSeguimiento/$1');


$routes->get('departamento/inventario', 'IncidenciaController::inventario');
$routes->post('departamento/inventario/guardar', 'IncidenciaController::guardarEquipo');

$routes->post('admin/repuestos/guardar/(:num)', 'AdminController::guardarRepuesto/$1');

// Bitácora de seguimiento (Informática)
$routes->get('admin/seguimiento/(:num)', 'AdminController::seguimiento/$1');
$routes->post('admin/seguimiento/guardar/(:num)', 'AdminController::guardarSeguimiento/$1');
