<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bitácora de Seguimiento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
        <div class="container">
            <?= view('parciales/encabezado_muni'); ?>
            <div class="d-flex gap-2">
                <a href="<?= base_url('admin/panel'); ?>" class="btn btn-outline-light btn-sm">Panel de Control</a>
                <a href="<?= base_url('logout'); ?>" class="btn btn-outline-light btn-sm">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container pb-5" style="max-width: 750px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4>Bitácora de Seguimiento — Incidencia #<?= $incidencia['id']; ?></h4>
            <!--<a href="<?= base_url('admin/panel'); ?>" class="btn btn-secondary btn-sm">Volver al Panel</a>-->
        </div>

        <?php if (session()->getFlashdata('mensaje')): ?>
            <div class="alert alert-success" role="alert">
                <?= session()->getFlashdata('mensaje'); ?>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')); ?></div><?php endif; ?>

        <!-- Resumen rápido de la incidencia -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div><strong><?= esc($incidencia['nombre_departamento']); ?></strong><br><span><?= esc($incidencia['asunto']); ?></span></div>
                    <span class="badge bg-primary"><?= esc($incidencia['tipo_incidencia']); ?></span>
                </div>
                <p class="mb-1"><strong>Equipo o servicio:</strong> <?= esc($incidencia['equipo_o_recurso'] ?: 'No especificado'); ?></p>
                <p class="mb-1"><strong>Urgencia:</strong> <?= esc(ucfirst($incidencia['urgencia'])); ?> · <strong>Impacto:</strong> <?= esc(ucfirst(str_replace('_', ' ', $incidencia['impacto']))); ?></p>
                <p class="text-muted mb-0"><strong>Problema reportado:</strong> <?= nl2br(esc($incidencia['descripcion'])); ?></p>
            </div>
        </div>

        <?php if (in_array($incidencia['estado'], ['nuevo', 'en_revision', 'asignado', 'en_atencion', 'esperando_respuesta'], true)): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-dark text-white"><strong>Comunicación del ticket</strong></div>
                <div class="card-body">
                    <form action="<?= base_url('admin/seguimiento/guardar/' . $incidencia['id']); ?>" method="post">
                        <?= csrf_field(); ?>
                        <div class="mb-3">
                            <label for="tipo" class="form-label">Tipo de mensaje</label>
                            <select name="tipo" id="tipo" class="form-select" required>
                                <option value="publico">Comentario visible al área</option>
                                <?php if (in_array($incidencia['estado'], ['en_revision', 'asignado', 'en_atencion', 'esperando_respuesta'], true)): ?>
                                    <option value="solicitud">Solicitar información al área</option>
                                <?php endif; ?>
                                <option value="interno">Nota interna para Soporte</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="mensaje" class="form-label">Mensaje</label>
                            <textarea name="mensaje" id="mensaje" rows="4" maxlength="5000" class="form-control" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Guardar mensaje</button>
                    </form>
                    <small class="text-muted d-block mt-2">Una solicitud de información deja el ticket esperando la respuesta del área. Las notas internas solo las ve el equipo de Soporte.</small>
                </div>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white"><strong>Conversación y notas internas</strong></div>
            <ul class="list-group list-group-flush">
                <?php if (!empty($mensajes)): foreach ($mensajes as $mensaje): ?>
                    <?php
                        $etiquetasMensaje = ['comentario' => 'Comentario público', 'solicitud_informacion' => 'Solicitud de información', 'respuesta' => 'Respuesta del área', 'nota_interna' => 'Nota interna'];
                        $esInterno = $mensaje['visibilidad'] === 'interna';
                    ?>
                    <li class="list-group-item <?= $esInterno ? 'list-group-item-warning' : ''; ?>">
                        <div class="d-flex justify-content-between gap-2">
                            <strong><?= esc($mensaje['autor_usuario']); ?></strong>
                            <small class="text-muted"><?= esc($mensaje['fecha_registro']); ?></small>
                        </div>
                        <span class="badge bg-<?= $esInterno ? 'secondary' : ($mensaje['tipo'] === 'solicitud_informacion' ? 'warning text-dark' : 'primary'); ?> mb-2"><?= esc($etiquetasMensaje[$mensaje['tipo']] ?? 'Mensaje'); ?></span>
                        <div><?= nl2br(esc($mensaje['mensaje'])); ?></div>
                    </li>
                <?php endforeach; else: ?>
                    <li class="list-group-item text-muted text-center">Aún no hay mensajes en el ticket.</li>
                <?php endif; ?>
            </ul>
        </div>


        <!-- Historial de notas de seguimiento -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <strong>Historial de Seguimiento</strong>
            </div>
            <ul class="list-group list-group-flush">
                <?php if (!empty($seguimientos)): ?>
                    <?php foreach ($seguimientos as $seg): ?>
                        <li class="list-group-item">
                            <small class="text-muted d-block mb-1"><?= esc($seg['fecha_registro']); ?></small>
                            <span><?= nl2br(esc($seg['nota'])); ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li class="list-group-item text-center text-muted py-4">Sin registros en la bitácora de incidencia.</li>
                <?php endif; ?>
            </ul>
        </div>

         <!-- Registro de Repuestos / Insumos Utilizados -->
<div class="card shadow-sm mt-4">
    <div class="card-header bg-secondary text-white">
        <strong>Repuestos / Insumos Utilizados</strong>
    </div>
    <div class="card-body">
        <form action="<?= base_url('admin/repuestos/guardar/' . $incidencia['id']); ?>" method="post" class="row g-2 mb-4">
            <?= csrf_field(); ?>
            <div class="col-md-5">
                <input type="text" name="nombre_repuesto" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <input type="number" name="cantidad" min="1" value="1" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <input type="text" name="observacion" class="form-control form-control-sm" placeholder="Observación (opcional)">
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-success btn-sm">Registrar</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Repuesto / Insumo</th>
                        <th>Cant.</th>
                        <th>Observación</th>
                        <th>Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($repuestos)): ?>
                        <?php foreach ($repuestos as $rep): ?>
                            <tr>
                                <td><?= esc($rep['nombre_repuesto']); ?></td>
                                <td><?= (int) $rep['cantidad']; ?></td>
                                <td><?= !empty($rep['observacion']) ? esc($rep['observacion']) : '—'; ?></td>
                                <td><small><?= esc($rep['fecha_registro']); ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">No se han registrado repuestos en esta incidencia.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

   
</body>
</html>
