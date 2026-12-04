<?php

namespace App\Libraries;

class EstadoTicket
{
    public const LABELS = [
        'nuevo' => 'Nuevo',
        'en_revision' => 'En revisión',
        'asignado' => 'Asignado',
        'en_atencion' => 'En atención',
        'esperando_respuesta' => 'Esperando respuesta',
        'resuelto' => 'Resuelto',
        'cerrado' => 'Cerrado',
        'cancelado' => 'Cancelado',
    ];

    private const ADMIN_TRANSITIONS = [
        'nuevo' => ['en_revision', 'cancelado'],
        'en_revision' => ['asignado', 'en_atencion', 'esperando_respuesta', 'cancelado'],
        'asignado' => ['en_revision', 'en_atencion', 'esperando_respuesta', 'cancelado'],
        'en_atencion' => ['asignado', 'esperando_respuesta', 'resuelto', 'cancelado'],
        'esperando_respuesta' => ['en_atencion', 'cancelado'],
        'resuelto' => ['en_atencion'],
        'cerrado' => ['en_atencion'],
        'cancelado' => [],
    ];

    public static function puedeCambiarSoporte(string $actual, string $nuevo): bool
    {
        return in_array($nuevo, self::ADMIN_TRANSITIONS[$actual] ?? [], true);
    }

    public static function activos(): array
    {
        return ['nuevo', 'en_revision', 'asignado', 'en_atencion', 'esperando_respuesta', 'resuelto'];
    }
}
