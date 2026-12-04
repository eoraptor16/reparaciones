# Módulos existentes en la mesa de ayuda

Este documento define qué papel conservan los módulos que ya existían al adaptar la aplicación a una atención por tickets.

## Inventario

Se conserva como inventario de equipos asignados a cada departamento. Al crear un ticket, el departamento puede elegir un equipo registrado; el ticket guarda la referencia al registro del inventario y muestra su código patrimonial y nombre. La aplicación valida que el equipo seleccionado pertenezca al departamento que reporta.

Los tickets también admiten describir un servicio o recurso que no esté inventariado, como correo institucional o un sistema municipal. Un mismo reporte no puede seleccionar un equipo inventariado y describir simultáneamente otro recurso.

Los tickets anteriores mantienen la descripción que ya tenían y no necesitan una referencia de inventario. El estado del equipo no cambia automáticamente al cambiar el estado del ticket: el estado patrimonial del equipo se gestiona por separado, ya que puede haber varios tickets para un mismo equipo.

## Categorías

Se conservan las categorías fijas actuales: impresora, red, software, hardware, accesos y otro. Permiten clasificar y filtrar el trabajo de soporte sin introducir por ahora un catálogo administrable adicional.

## Historial y conversación

Se conserva el historial de cambios de estado y asignaciones para que el departamento y soporte puedan reconstruir la atención. La conversación del ticket es el canal de intercambio con el área solicitante; las notas internas siguen siendo visibles solo para el personal de Informática.

## Seguimiento y repuestos

Se conserva el seguimiento de tickets como parte de la atención y el registro de repuestos usados asociado al ticket. Estos datos complementan la resolución del problema; no sustituyen el historial de estado, la conversación ni la confirmación de cierre por el departamento.
