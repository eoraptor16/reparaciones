<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Incidencia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
        <div class="container">
            <?= view('parciales/encabezado_muni'); ?>
            <a href="<?= base_url('logout'); ?>" class="btn btn-outline-light btn-sm">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container pb-5" style="max-width: 720px;">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <?php if (session()->getFlashdata('mensaje')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('mensaje')); ?></div><?php endif; ?>
                <?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')); ?></div><?php endif; ?>
                <h4 class="mb-4">Detalle de Incidencia #<?= $incidencia['id']; ?></h4>
                <ul class="list-group list-group-flush mb-4">
                    <li class="list-group-item"><strong>Departamento:</strong> <?= esc($incidencia['nombre_departamento']); ?></li>
                    <li class="list-group-item"><strong>Asunto:</strong> <?= esc($incidencia['asunto']); ?></li>
                    <li class="list-group-item"><strong>Tipo:</strong> <?= esc($incidencia['tipo_incidencia']); ?></li>
                    <li class="list-group-item"><strong>Equipo o servicio:</strong> <?= esc($incidencia['equipo_o_recurso'] ?: 'No especificado'); ?><?php if (!empty($incidencia['equipo_inventario_id'])): ?> <span class="badge text-bg-info">Equipo de tu inventario</span><?php endif; ?></li>
                    <li class="list-group-item"><strong>Urgencia informada:</strong> <?= esc(ucfirst($incidencia['urgencia'])); ?></li>
                    <li class="list-group-item"><strong>Impacto informado:</strong> <?= esc(ucfirst(str_replace('_', ' ', $incidencia['impacto']))); ?></li>
                    <li class="list-group-item"><strong>Prioridad asignada por Informática:</strong> <?= esc(str_replace('_', ' ', ucfirst($incidencia['prioridad']))); ?></li>
                    <li class="list-group-item"><strong>Estado:</strong> <?= esc(str_replace('_', ' ', ucfirst($incidencia['estado']))); ?></li>
                    <li class="list-group-item"><strong>Asignado a:</strong>
                        <?php if (!empty($asignaciones)): ?>
                            <?= esc(implode(', ', array_column($asignaciones, 'nombre_completo'))); ?>
                        <?php elseif (!empty($historialAsignaciones)): ?>
                            <span class="text-muted">Atendido por:</span> <?= esc(implode(', ', array_unique(array_column($historialAsignaciones, 'nombre_completo')))); ?>
                        <?php else: ?>
                            <span class="text-muted">Pendiente de asignación</span>
                        <?php endif; ?>
                    </li>
                    <li class="list-group-item"><strong>Fecha y Hora de Reporte:</strong> <?= esc($incidencia['fecha_reporte']); ?></li>
                    <?php if (!empty($incidencia['fecha_resolucion'])): ?>
                        <li class="list-group-item"><strong>Fecha en que Soporte marcó el ticket como resuelto:</strong> <?= esc($incidencia['fecha_resolucion']); ?></li>
                    <?php endif; ?>
                    <?php if (!empty($incidencia['fecha_finalizacion'])): ?>
                        <li class="list-group-item"><strong>Fecha de cierre o cancelación:</strong> <?= esc($incidencia['fecha_finalizacion']); ?></li>
                    <?php endif; ?>
                    <li class="list-group-item"><strong>Descripción:</strong><br><p class="text-muted mt-1 mb-0"><?= nl2br(esc($incidencia['descripcion'])); ?></p></li>
                    <li class="list-group-item"><strong>Solución:</strong><br><p class="text-muted mt-1 mb-0"><?= !empty($incidencia['solucion']) ? nl2br(esc($incidencia['solucion'])) : 'Pendiente de atención.'; ?></p></li>
                </ul>

                <h6>Archivos adjuntos</h6>
                <ul class="list-group list-group-flush mb-4">
                    <?php if (!empty($adjuntos)): foreach ($adjuntos as $adjunto): ?>
                        <li class="list-group-item px-0"><a href="<?= base_url('departamento/adjuntos/' . $adjunto['id']); ?>"><?= esc($adjunto['nombre_original']); ?></a> <small class="text-muted">(<?= number_format($adjunto['tamano_bytes'] / 1024, 0); ?> KB)</small></li>
                    <?php endforeach; else: ?>
                        <li class="list-group-item px-0 text-muted">No hay archivos adjuntos.</li>
                    <?php endif; ?>
                </ul>

                <a href="<?= base_url('departamento/tickets'); ?>" class="btn btn-outline-secondary">Volver a Mis tickets</a>
                <a href="<?= base_url('departamento/reportar'); ?>" class="btn btn-primary">Reportar otro problema</a>
                <?php if ($incidencia['estado'] === 'resuelto'): ?>
                    <div class="alert alert-info mt-3">Este ticket no se cerrará automáticamente. Permanece resuelto hasta que confirmes que el problema quedó atendido o lo reabras indicando el motivo.</div>
                    <form action="<?= base_url('departamento/cerrar/' . $incidencia['id']); ?>" method="post" class="d-inline">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="confirmado" value="1" id="confirmar_cierre" required>
                            <label class="form-check-label" for="confirmar_cierre">Confirmo que la solución atendió el problema.</label>
                        </div>
                        <button class="btn btn-success" type="submit">Confirmar solución y cerrar</button>
                    </form>
                <?php endif; ?>
                <?php if (in_array($incidencia['estado'], ['resuelto', 'cerrado'], true)): ?>
                    <form action="<?= base_url('departamento/reabrir/' . $incidencia['id']); ?>" method="post" class="mt-3">
                        <label class="form-label" for="motivo_reapertura">Si el problema continúa o volvió, explica el motivo para reabrirlo</label>
                        <textarea class="form-control mb-2" name="motivo" id="motivo_reapertura" required></textarea>
                        <button class="btn btn-warning" type="submit">Reabrir ticket</button>
                    </form>
                <?php endif; ?>
                <?php if (!in_array($incidencia['estado'], ['cerrado', 'cancelado'], true)): ?>
                    <form action="<?= base_url('departamento/cancelar/' . $incidencia['id']); ?>" method="post" class="mt-3">
                        <label class="form-label" for="motivo_cancelacion">Motivo para cancelar o solicitar la cancelación</label>
                        <textarea class="form-control mb-2" name="motivo" id="motivo_cancelacion" required></textarea>
                        <button class="btn btn-outline-danger" type="submit">Cancelar / solicitar cancelación</button>
                    </form>
                <?php endif; ?>

                <div class="card shadow-sm mt-4">
                    <div class="card-header bg-white"><strong>Conversación con Informática</strong></div>
                    <ul class="list-group list-group-flush">
                        <?php if (!empty($mensajes)): foreach ($mensajes as $mensaje): ?>
                            <?php $etiquetasMensaje = ['comentario' => 'Comentario', 'solicitud_informacion' => 'Solicitud de información', 'respuesta' => 'Tu respuesta']; ?>
                            <li class="list-group-item <?= $mensaje['tipo'] === 'solicitud_informacion' ? 'list-group-item-warning' : ''; ?>">
                                <div class="d-flex justify-content-between gap-2">
                                    <strong><?= esc($mensaje['autor_usuario']); ?></strong>
                                    <small class="text-muted"><?= esc($mensaje['fecha_registro']); ?></small>
                                </div>
                                <span class="badge bg-<?= $mensaje['tipo'] === 'solicitud_informacion' ? 'warning text-dark' : 'primary'; ?> mb-2"><?= esc($etiquetasMensaje[$mensaje['tipo']] ?? 'Mensaje'); ?></span>
                                <div><?= nl2br(esc($mensaje['mensaje'])); ?></div>
                            </li>
                        <?php endforeach; else: ?>
                            <li class="list-group-item text-muted">Todavía no hay mensajes de seguimiento.</li>
                        <?php endif; ?>
                    </ul>
                    <?php if (in_array($incidencia['estado'], ['nuevo', 'en_revision', 'asignado', 'en_atencion', 'esperando_respuesta'], true)): ?>
                        <div class="card-body">
                            <?php if ($incidencia['estado'] === 'esperando_respuesta'): ?>
                                <div class="alert alert-warning">Informática está esperando información de tu área. Al responder, el ticket volverá a atención.</div>
                            <?php endif; ?>
                            <form action="<?= base_url('departamento/mensaje/' . $incidencia['id']); ?>" method="post">
                                <label class="form-label" for="mensaje_ticket"><?= $incidencia['estado'] === 'esperando_respuesta' ? 'Tu respuesta' : 'Agregar un comentario'; ?></label>
                                <textarea class="form-control mb-2" id="mensaje_ticket" name="mensaje" rows="3" maxlength="5000" required></textarea>
                                <button class="btn btn-primary btn-sm" type="submit"><?= $incidencia['estado'] === 'esperando_respuesta' ? 'Enviar respuesta' : 'Enviar comentario'; ?></button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

                <h6 class="mt-4">Bitácora de Seguimiento</h6>
<ul class="list-group list-group-flush mb-3">
    <?php if (!empty($seguimientos)): ?>
        <?php foreach ($seguimientos as $seg): ?>
            <li class="list-group-item px-0">
                <small class="text-muted d-block"><?= esc($seg['fecha_registro']); ?></small>
                <span><?= nl2br(esc($seg['nota'])); ?></span>
            </li>
        <?php endforeach; ?>
    <?php else: ?>
        <li class="list-group-item px-0 text-muted">Sin avances registrados aún.</li>
    <?php endif; ?>
</ul>

<h6 class="mt-3">Historial de estados</h6>
<ul class="list-group list-group-flush mb-3">
    <?php foreach ($historialEstados as $cambio): ?>
        <li class="list-group-item px-0">
            <small class="text-muted"><?= esc($cambio['fecha_registro']); ?> · <?= esc($cambio['usuario']); ?></small><br>
            <?= esc(ucfirst(str_replace('_', ' ', $cambio['estado_anterior'] ?? 'Creado'))); ?> → <strong><?= esc(ucfirst(str_replace('_', ' ', $cambio['estado_nuevo']))); ?></strong>
            <?php if (!empty($cambio['motivo'])): ?><div><?= esc($cambio['motivo']); ?></div><?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>

<h6 class="mt-3">Repuestos Utilizados</h6>
<ul class="list-group list-group-flush mb-4">
    <?php if (!empty($repuestos)): ?>
        <?php foreach ($repuestos as $rep): ?>
            <li class="list-group-item px-0">
                <strong><?= esc($rep['nombre_repuesto']); ?></strong> (Cantidad: <?= (int) $rep['cantidad']; ?>)
                <?php if (!empty($rep['observacion'])): ?>
                    <small class="text-muted d-block"><?= esc($rep['observacion']); ?></small>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    <?php else: ?>
        <li class="list-group-item px-0 text-muted">Sin repuestos registrados.</li>
    <?php endif; ?>
</ul>
            </div>
        </div>
    </div>
</body>
</html>
