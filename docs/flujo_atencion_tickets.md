# Flujo de atención de tickets

Este documento define el recorrido funcional de una solicitud de soporte en la mesa de ayuda municipal. Es una definición del proceso; todavía no implementa cambios en la aplicación ni en la base de datos.

## Estados

| Estado | Qué significa |
| --- | --- |
| **Nuevo** | El área envió el ticket y Soporte aún no lo ha revisado. |
| **En revisión** | Soporte está clasificando el pedido y determinando cómo atenderlo. |
| **Asignado** | Una o más personas de Soporte quedaron responsables de atenderlo. |
| **En atención** | Ya se está trabajando en el diagnóstico o la solución. |
| **Esperando respuesta** | Soporte necesita información o una acción del área solicitante para continuar. |
| **Resuelto** | Soporte registró una solución y espera que el área confirme que el problema quedó atendido. |
| **Cerrado** | La atención terminó y el ticket queda como antecedente consultable. |
| **Cancelado** | El pedido se retiró o se determinó que no requiere atención. Debe quedar registrado el motivo. |

## Recorrido normal

1. El área crea el ticket; comienza como **Nuevo**.
2. Soporte lo revisa y pasa a **En revisión**. Si faltan datos, lo pone **Esperando respuesta**.
3. Cuando se define quién lo atenderá, pasa a **Asignado**. Al iniciar el trabajo, pasa a **En atención**.
4. Si durante el trabajo se requiere información del área, pasa a **Esperando respuesta**. Cuando el área responde, vuelve a **En atención**.
5. Al completar el trabajo, Soporte registra la solución y marca **Resuelto**.
6. El área confirma que la solución funciona y el ticket pasa a **Cerrado**.

Cada cambio de estado debe conservar quién lo realizó, cuándo ocurrió y, cuando corresponda, una explicación. Los comentarios y avances forman parte del historial del ticket.

## Casos especiales y reglas

- **Falta de respuesta:** mientras se espera al área, el ticket permanece abierto y visible como pendiente de respuesta. Los plazos y recordatorios se definirán al diseñar las notificaciones y los tiempos de atención.
- **Reapertura:** si el problema persiste o vuelve a presentarse tras marcarlo resuelto o cerrado, el área puede reabrir el mismo ticket indicando el motivo. Vuelve a **En atención** y conserva su historial; Soporte puede reasignarlo si hace falta.
- **Cancelación:** el área puede cancelar su pedido antes de que empiece la atención, indicando el motivo. Si el trabajo ya comenzó, solicita la cancelación y Soporte la confirma para evitar cerrar por error un trabajo en curso. El ticket pasa a **Cancelado** y no se elimina.
- **Cierre:** un ticket solo se cierra después de que el área confirme la solución. Si el área indica que no se resolvió, vuelve a **En atención**. No se borra un ticket cerrado; si el mismo problema vuelve, se reabre para preservar la trazabilidad.

## Transiciones resumidas

```text
Nuevo -> En revisión -> Asignado -> En atención -> Resuelto -> Cerrado
                 ^         ^             |
                 |         |             v
                 +---------+------ Esperando respuesta

Resuelto o Cerrado -> En atención (reapertura con motivo)
Nuevo / En revisión / Asignado -> Cancelado
En atención -> Cancelado (a solicitud del área, confirmación de Soporte)
```

La asignación puede ocurrir durante la revisión o mientras el ticket está en atención; el estado **Asignado** indica que ya tiene responsables, no que el trabajo necesariamente haya comenzado.
