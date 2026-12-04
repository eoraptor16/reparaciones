<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Informática</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
        <div class="container">
            <?= view('parciales/encabezado_muni'); ?>
            <div class="d-flex gap-2">
                <span class="badge bg-secondary align-self-center"><?= esc(session()->get('nombre_tecnico') ?? session()->get('nombre_area') ?? session()->get('usuario')); ?></span>
                <?php if (session()->get('rol') === 'admin'): ?>
                    <a href="<?= base_url('admin/tecnicos'); ?>" class="btn btn-outline-info btn-sm">Equipo de soporte</a>
                <?php endif; ?>
                <!--<a href="<?= base_url('admin/historial'); ?>" class="btn btn-outline-info btn-sm">Historial</a>-->
                <a href="<?= base_url('logout'); ?>" class="btn btn-outline-light btn-sm">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div><h1 class="h3 mb-1">Bandeja de trabajo</h1><p class="text-secondary mb-0">Revisa, prioriza y asigna las solicitudes pendientes de Informática.</p></div>
                <a href="<?= base_url('admin/historial'); ?>" class="btn btn-secondary btn-sm">Historial</a>
        </div>

        <?php if (session()->getFlashdata('mensaje')): ?>
            <div class="alert alert-success" role="alert">
                <?= session()->getFlashdata('mensaje'); ?>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger" role="alert"><?= esc(session()->getFlashdata('error')); ?></div>
        <?php endif; ?>

        <form method="get" action="<?= base_url('admin/panel'); ?>" class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-2 align-items-end">
                    <div class="col-lg-4">
                        <label for="q" class="form-label">Buscar ticket o departamento</label>
                        <input class="form-control" id="q" name="q" value="<?= esc($filtros['busqueda']); ?>" placeholder="Número, asunto, equipo o área">
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <label for="estado" class="form-label">Estado</label>
                        <select class="form-select" id="estado" name="estado"><option value="">Todos</option>
                            <?php foreach ($estadosTicket as $valor => $etiqueta): ?><option value="<?= esc($valor); ?>" <?= $filtros['estado'] === $valor ? 'selected' : ''; ?>><?= esc($etiqueta); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <label for="urgencia" class="form-label">Urgencia reportada</label>
                        <select class="form-select" id="urgencia" name="urgencia"><option value="">Todas</option>
                            <?php foreach (['critica' => 'Crítica', 'alta' => 'Alta', 'normal' => 'Normal', 'baja' => 'Baja'] as $valor => $etiqueta): ?><option value="<?= esc($valor); ?>" <?= $filtros['urgencia'] === $valor ? 'selected' : ''; ?>><?= esc($etiqueta); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <label for="prioridad" class="form-label">Prioridad asignada</label>
                        <select class="form-select" id="prioridad" name="prioridad"><option value="">Todas</option>
                            <?php foreach (['critica' => 'Crítica', 'alta' => 'Alta', 'media' => 'Media', 'baja' => 'Baja', 'sin_asignar' => 'Sin asignar'] as $valor => $etiqueta): ?><option value="<?= esc($valor); ?>" <?= $filtros['prioridad'] === $valor ? 'selected' : ''; ?>><?= esc($etiqueta); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <label for="asignacion" class="form-label">Asignación</label>
                        <select class="form-select" id="asignacion" name="asignacion"><option value="">Cualquiera</option><option value="sin_asignar" <?= $filtros['asignacion'] === 'sin_asignar' ? 'selected' : ''; ?>>Sin asignar</option><option value="asignado" <?= $filtros['asignacion'] === 'asignado' ? 'selected' : ''; ?>>Con responsable</option></select>
                    </div>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="atrasados" value="1" id="atrasados" <?= $filtros['atrasados'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="atrasados">Solo abiertos hace más de 72 horas</label>
                    </div>
                    <div class="d-flex gap-2"><a href="<?= base_url('admin/panel'); ?>" class="btn btn-outline-secondary">Limpiar filtros</a><button class="btn btn-dark" type="submit">Buscar tickets</button></div>
                </div>
                <div class="form-text mt-2">La alerta de 72 horas señala antigüedad; es una referencia operativa y no un SLA municipal formal.</div>
            </div>
        </form>

        <?php if (!empty($incidencias)): ?>
            <?php foreach ($incidencias as $inc): ?>
                <?php $formId = 'form-inc-' . $inc['id']; ?>
                <?php $asignadosTicket = $asignacionesPorTicket[$inc['id']] ?? []; ?>
                <?php $atrasado = !in_array($inc['estado'], ['resuelto', 'esperando_respuesta'], true) && strtotime($inc['fecha_reporte']) < time() - 72 * 3600; ?>
                <?php $urgenciaColor = ['critica' => 'danger', 'alta' => 'warning text-dark', 'normal' => 'primary', 'baja' => 'secondary'][$inc['urgencia']] ?? 'secondary'; ?>
                <div class="card shadow-sm mb-4 <?= $atrasado ? 'border-warning border-2' : ''; ?>">
                    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <strong>#<?= $inc['id']; ?> — <?= esc($inc['nombre_departamento']); ?></strong>
                            <span class="badge bg-primary ms-2"><?= esc($inc['tipo_incidencia']); ?></span>
                            <span class="badge text-bg-<?= $urgenciaColor; ?> ms-1">Urgencia <?= esc(ucfirst($inc['urgencia'])); ?></span>
                            <?php if ($inc['prioridad'] === 'critica'): ?><span class="badge text-bg-danger ms-1">Prioridad crítica</span><?php endif; ?>
                            <?php if ($atrasado): ?><span class="badge text-bg-warning ms-1">Abierto hace más de 72 h</span><?php endif; ?>
                            <span class="badge bg-<?= in_array($inc['estado'], ['en_atencion', 'esperando_respuesta'] , true) ? 'warning text-dark' : 'secondary'; ?> ms-1">
                                Estado: <?= esc($estadosTicket[$inc['estado']] ?? $inc['estado']); ?>
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <small class="text-muted">Reportado: <?= esc($inc['fecha_reporte']); ?></small>
                            <a href="<?= base_url('admin/detalles/' . $inc['id']); ?>" class="btn btn-sm btn-info text-white">Detalles</a>
                            <a href="<?= base_url('admin/seguimiento/' . $inc['id']); ?>" class="btn btn-sm btn-outline-dark">Conversación</a>
                        </div>
                    </div>

                    <div class="card-body">
                        <h5><?= esc($inc['asunto']); ?></h5>
                        <p class="mb-1"><strong>Equipo o servicio:</strong> <?= esc($inc['equipo_o_recurso'] ?: 'No especificado'); ?></p>
                        <p class="mb-1"><strong>Urgencia:</strong> <?= esc(ucfirst($inc['urgencia'])); ?> · <strong>Impacto:</strong> <?= esc(ucfirst(str_replace('_', ' ', $inc['impacto']))); ?></p>
                        <p class="mb-3"><strong>Descripción:</strong> <?= nl2br(esc($inc['descripcion'])); ?></p>

                        <div class="border rounded p-3 mb-3">
                            <strong>Responsables:</strong>
                            <?php if (!empty($asignadosTicket)): ?>
                                <?= esc(implode(', ', array_column($asignadosTicket, 'nombre_completo'))); ?>
                            <?php else: ?>
                                <span class="text-muted">Sin asignar</span>
                            <?php endif; ?>

                            <?php if (session()->get('rol') === 'admin' && !in_array($inc['estado'], ['resuelto', 'cerrado', 'cancelado'], true)): ?>
                                <form action="<?= base_url('admin/asignar/' . $inc['id']); ?>" method="post" class="row g-2 align-items-end mt-2">
                                    <?= csrf_field(); ?>
                                    <div class="col-md-9">
                                        <label class="form-label small">Asignar uno o varios técnicos (mantén Ctrl para seleccionar varios)</label>
                                        <select class="form-select form-select-sm" name="tecnicos[]" multiple size="3" required>
                                            <?php foreach ($tecnicosActivos as $tecnico): ?>
                                                <option value="<?= (int) $tecnico['id']; ?>" <?= in_array((int) $tecnico['id'], array_map('intval', array_column($asignadosTicket, 'tecnico_id')), true) ? 'selected' : ''; ?>><?= esc($tecnico['nombre_completo']); ?> (<?= esc($tecnico['usuario']); ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3 d-grid"><button type="submit" class="btn btn-outline-primary btn-sm">Asignar / reasignar</button></div>
                                </form>
                            <?php elseif (session()->get('rol') === 'tecnico' && empty($asignadosTicket) && !in_array($inc['estado'], ['resuelto', 'cerrado', 'cancelado'], true)): ?>
                                <form action="<?= base_url('admin/tomar/' . $inc['id']); ?>" method="post" class="mt-2">
                                    <?= csrf_field(); ?>
                                    <button type="submit" class="btn btn-outline-success btn-sm">Tomar este ticket</button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <form id="<?= $formId; ?>" action="<?= base_url('admin/actualizar/' . $inc['id']); ?>" method="post">
                            <?= csrf_field(); ?>
                            <div class="row g-3 mb-3">
                                <div class="col-md-3">
                                    <label class="form-label"><strong>Prioridad de atención</strong></label>
                                    <select name="prioridad" class="form-select form-select-sm">
                                        <option value="sin_asignar" <?= $inc['prioridad'] === 'sin_asignar' ? 'selected' : ''; ?>>Sin asignar</option>
                                        <option value="baja" <?= $inc['prioridad'] === 'baja' ? 'selected' : ''; ?>>Baja</option>
                                        <option value="media" <?= $inc['prioridad'] === 'media' ? 'selected' : ''; ?>>Media</option>
                                        <option value="alta" <?= $inc['prioridad'] === 'alta' ? 'selected' : ''; ?>>Alta</option>
                                        <option value="critica" <?= $inc['prioridad'] === 'critica' ? 'selected' : ''; ?>>Crítica</option>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label"><strong>Estado</strong></label>
                                    <select name="estado" class="form-select form-select-sm">
                                        <?php foreach ($estadosTicket as $estado => $etiqueta): if ($estado === 'cerrado') continue; ?>
                                            <option value="<?= esc($estado); ?>" <?= $inc['estado'] === $estado ? 'selected' : ''; ?>><?= esc($etiqueta); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label"><strong>Solución Técnica</strong></label>
                                    <textarea name="solucion" class="form-control form-control-sm" rows="2" placeholder="Solución aplicada..."><?= esc($inc['solucion'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label"><strong>Motivo del cambio de estado</strong></label>
                                <input type="text" name="motivo" class="form-control form-control-sm" placeholder="Obligatorio para cancelar">
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <button type="submit" class="btn btn-primary btn-sm">Actualizar Cambios</button>
                                <?php if ($inc['estado'] !== 'resuelto'): ?><button type="submit"
                                        formaction="<?= base_url('admin/finalizar/' . $inc['id']); ?>"
                                        class="btn btn-success btn-sm"
                                        onclick="return confirm('¿Marcar el ticket como resuelto? El área solicitante deberá confirmar el cierre.');">
                                    Marcar resuelto
                                </button><?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="card shadow-sm">
                <div class="card-body text-center text-muted py-5">
                    No hay incidencias activas en este momento.
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
