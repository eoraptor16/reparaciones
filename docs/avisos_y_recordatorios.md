# Avisos y recordatorios

## Canal

Los avisos se muestran dentro de la aplicación, en el acceso **Avisos** y en la bandeja personal. Se guardan por cuenta y rol, pueden marcarse como leídos y llevan al detalle del ticket. No se envía correo ni mensaje externo: el entorno todavía no define SMTP, remitente ni credenciales de correo.

## Eventos y destinatarios

| Evento | Destinatario | Aviso |
| --- | --- | --- |
| Ticket recibido | Administradores de Informática | Nuevo ticket y número de referencia |
| Asignación o reasignación | Área solicitante y técnicos seleccionados | Responsable asignado |
| Solicitud pública de información | Área solicitante | Informática solicita respuesta |
| Comentario/respuesta del área | Técnicos asignados; administradores si aún no hay técnico asignado | Nuevo mensaje del área |
| Comentario público de soporte | Área solicitante | Nuevo mensaje de Informática |
| Nota interna de soporte | Nadie fuera de soporte | No genera aviso al área |
| Ticket resuelto | Área solicitante | Revisar la solución y confirmar cierre o reabrir |
| Ticket cerrado, cancelado o reabierto por el área | Técnicos asignados; administradores si no hay asignación | Cambio de estado |
| Ticket cancelado por Informática | Área solicitante | Cambio de estado |

## Recordatorios de antigüedad

La bandeja de soporte resalta los tickets de atención abiertos por más de 72 horas, como quedó acordado en la pantalla de trabajo. Esta alerta es una referencia visual provisional y no un SLA. No se generan avisos repetidos por antigüedad en segundo plano: para eso se necesitaría definir los plazos de servicio y configurar un proceso programado (cron). Los estados **Esperando respuesta** y **Resuelto** no cuentan en esa alerta.

## Datos

La migración `2026-12-04-000009_NotificacionesTicket` crea el almacenamiento persistente. Cada aviso se asocia al ticket y al destinatario mediante la combinación de rol e ID de cuenta; el nombre se conserva como referencia visible. Aplicar la migración pendiente con `php spark migrate`.
