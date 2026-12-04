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

    <div class="container pb-5" style="max-width: 750px;">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="mb-4">Ficha Completa de Incidencia #<?= $incidencia['id']; ?></h4>
                <ul class="list-group list-group-flush mb-4">
                    <li class="list-group-item"><strong>Departamento:</strong> <?= esc($incidencia['nombre_departamento']); ?> (<?= esc($incidencia['usuario_departamento']); ?>)</li>
                    <li class="list-group-item"><strong>Asunto:</strong> <?= esc($incidencia['asunto']); ?></li>
                    <li class="list-group-item"><strong>Tipo de Incidencia:</strong> <?= esc($incidencia['tipo_incidencia']); ?></li>
                    <li class="list-group-item"><strong>Equipo o servicio:</strong> <?= esc($incidencia['equipo_o_recurso'] ?: 'No especificado'); ?><?php if (!empty($incidencia['equipo_inventario_id'])): ?> <span class="badge text-bg-info">Inventario del área</span><?php endif; ?></li>
                    <li class="list-group-item"><strong>Urgencia informada:</strong> <?= esc(ucfirst($incidencia['urgencia'])); ?></li>
                    <li class="list-group-item"><strong>Impacto informado:</strong> <?= esc(ucfirst(str_replace('_', ' ', $incidencia['impacto']))); ?></li>
                    <li class="list-group-item"><strong>Asignado a:</strong>
                        <?php
                            $asignadosActuales = array_values(array_filter($historialAsignaciones, static fn ($asignacion) => (int) $asignacion['activo'] === 1));
                        ?>
                        <?php if (!empty($asignadosActuales)): ?>
                            <?= esc(implode(', ', array_column($asignadosActuales, 'nombre_completo'))); ?>
                        <?php else: ?>
                            <span class="text-muted">Sin asignar</span>
                        <?php endif; ?>
                    </li>
                    <li class="list-group-item"><strong>Prioridad asignada por Informática:</strong> <?= esc(str_replace('_', ' ', ucfirst($incidencia['prioridad']))); ?></li>
                    <li class="list-group-item"><strong>Estado:</strong> <?= esc(str_replace('_', ' ', ucfirst($incidencia['estado']))); ?></li>
                    <li class="list-group-item"><strong>Fecha y Hora de Reporte:</strong> <?= esc($incidencia['fecha_reporte']); ?></li>
                    <?php if (!empty($incidencia['fecha_resolucion'])): ?>
                        <li class="list-group-item"><strong>Fecha en que Soporte marcó como resuelto:</strong> <?= esc($incidencia['fecha_resolucion']); ?></li>
                    <?php endif; ?>
                    <?php if (!empty($incidencia['fecha_finalizacion'])): ?>
                        <li class="list-group-item"><strong>Fecha de cierre o cancelación:</strong> <?= esc($incidencia['fecha_finalizacion']); ?></li>
                    <?php endif; ?>
                    <li class="list-group-item"><strong>Problema Reportado:</strong><br><p class="text-muted mt-1 mb-0"><?= nl2br(esc($incidencia['descripcion'])); ?></p></li>
                    <li class="list-group-item"><strong>Solución Registrada:</strong><br><p class="text-muted mt-1 mb-0"><?= !empty($incidencia['solucion']) ? nl2br(esc($incidencia['solucion'])) : 'Sin solución registrada.'; ?></p></li>
                </ul>

                <h5>Conversación del ticket</h5>
                <ul class="list-group list-group-flush mb-4">
                    <?php if (!empty($mensajes)): foreach ($mensajes as $mensaje): ?>
                        <?php
                            $etiquetasMensaje = ['comentario' => 'Comentario público', 'solicitud_informacion' => 'Solicitud de información', 'respuesta' => 'Respuesta del área', 'nota_interna' => 'Nota interna'];
                            $esInterno = $mensaje['visibilidad'] === 'interna';
                        ?>
                        <li class="list-group-item <?= $esInterno ? 'list-group-item-warning' : ''; ?>">
                            <strong><?= esc($mensaje['autor_usuario']); ?></strong> · <small class="text-muted"><?= esc($mensaje['fecha_registro']); ?></small><br>
                            <span class="badge bg-<?= $esInterno ? 'secondary' : 'primary'; ?> mb-2"><?= esc($etiquetasMensaje[$mensaje['tipo']] ?? 'Mensaje'); ?></span>
                            <div><?= nl2br(esc($mensaje['mensaje'])); ?></div>
                        </li>
                    <?php endforeach; else: ?>
                        <li class="list-group-item text-muted">Aún no hay mensajes en el ticket.</li>
                    <?php endif; ?>
                </ul>

                <h5>Historial de asignaciones</h5>
                <ul class="list-group list-group-flush mb-4">
                    <?php if (!empty($historialAsignaciones)): foreach ($historialAsignaciones as $asignacion): ?>
                        <li class="list-group-item">
                            <strong><?= esc($asignacion['nombre_completo']); ?></strong>
                            <span class="badge bg-<?= (int) $asignacion['activo'] === 1 ? 'success' : 'secondary'; ?>"><?= (int) $asignacion['activo'] === 1 ? 'Responsable actual' : 'Asignación anterior'; ?></span><br>
                            <small class="text-muted">Asignado <?= esc($asignacion['fecha_asignacion']); ?> por <?= esc($asignacion['asignado_por_usuario']); ?><?= !empty($asignacion['fecha_fin']) ? ' · Retirado ' . esc($asignacion['fecha_fin']) : ''; ?></small>
                        </li>
                    <?php endforeach; else: ?>
                        <li class="list-group-item text-muted">Este ticket aún no ha sido asignado.</li>
                    <?php endif; ?>
                </ul>

                <h5>Archivos adjuntos</h5>
                <ul class="list-group list-group-flush mb-4">
                    <?php if (!empty($adjuntos)): foreach ($adjuntos as $adjunto): ?>
                        <li class="list-group-item"><a href="<?= base_url('admin/adjuntos/' . $adjunto['id']); ?>"><?= esc($adjunto['nombre_original']); ?></a> <small class="text-muted">(<?= number_format($adjunto['tamano_bytes'] / 1024, 0); ?> KB)</small></li>
                    <?php endforeach; else: ?>
                        <li class="list-group-item text-muted">No hay archivos adjuntos.</li>
                    <?php endif; ?>
                </ul>

                <h5>Historial de estados</h5>
                <ul class="list-group list-group-flush mb-4">
                    <?php foreach ($historialEstados as $cambio): ?>
                        <li class="list-group-item">
                            <small class="text-muted"><?= esc($cambio['fecha_registro']); ?> · <?= esc($cambio['usuario']); ?></small><br>
                            <?= esc(ucfirst(str_replace('_', ' ', $cambio['estado_anterior'] ?? 'Creado'))); ?> → <strong><?= esc(ucfirst(str_replace('_', ' ', $cambio['estado_nuevo']))); ?></strong>
                            <?php if (!empty($cambio['motivo'])): ?><div><?= esc($cambio['motivo']); ?></div><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="d-flex justify-content-between">
                    <a href="<?= base_url('admin/panel'); ?>" class="btn btn-secondary">Volver al Panel</a>
                    <a href="<?= base_url('admin/historial'); ?>" class="btn btn-outline-info">Ir al Historial</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
