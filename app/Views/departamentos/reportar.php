<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportar Incidencia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
        <div class="container">
            <?= view('parciales/encabezado_muni'); ?>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-info text-dark fs-6"><?= esc($nombre_departamento); ?></span>
                <a href="<?= base_url('logout'); ?>" class="btn btn-outline-light btn-sm">Cerrar Sesión</a>
                <a href="<?= base_url('departamento/historial'); ?>" class="btn btn-outline-info btn-sm">Historial</a>
                <a href="<?= base_url('departamento/inventario'); ?>" class="btn btn-outline-warning btn-sm">Inventario</a>
                
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        <?php if (session()->getFlashdata('mensaje')): ?>
            <div class="alert alert-success" role="alert">
                <?= session()->getFlashdata('mensaje'); ?>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger" role="alert"><?= esc(session()->getFlashdata('error')); ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <strong>Nueva Incidencia - <?= esc($nombre_departamento); ?></strong>
                    </div>
                    <div class="card-body">
                        <form action="<?= base_url('departamento/guardar'); ?>" method="post" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="asunto" class="form-label">Asunto del ticket</label>
                                <input type="text" class="form-control" id="asunto" name="asunto" maxlength="150" value="<?= esc(old('asunto')); ?>" placeholder="Ej.: No puedo imprimir desde mi oficina" required>
                            </div>
                            <div class="mb-3">
                                <label for="tipo_incidencia" class="form-label">Tipo de Problema</label>
                                <select class="form-select" id="tipo_incidencia" name="tipo_incidencia" required>
                                    <option value="">Selecciona una categoría...</option>
                                    <?php foreach ($categoriasTicket as $valor => $etiqueta): ?>
                                        <option value="<?= esc($valor); ?>" <?= old('tipo_incidencia') === $valor ? 'selected' : ''; ?>><?= esc($etiqueta); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6 mb-3">
                                    <label for="urgencia" class="form-label">¿Qué tan pronto necesita atención?</label>
                                    <select class="form-select" id="urgencia" name="urgencia" required>
                                        <option value="baja" <?= old('urgencia', 'normal') === 'baja' ? 'selected' : ''; ?>>Baja</option>
                                        <option value="normal" <?= old('urgencia', 'normal') === 'normal' ? 'selected' : ''; ?>>Normal</option>
                                        <option value="alta" <?= old('urgencia', 'normal') === 'alta' ? 'selected' : ''; ?>>Alta</option>
                                        <option value="critica" <?= old('urgencia', 'normal') === 'critica' ? 'selected' : ''; ?>>Crítica</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="impacto" class="form-label">¿A quiénes afecta?</label>
                                    <select class="form-select" id="impacto" name="impacto" required>
                                        <option value="personal" <?= old('impacto', 'area') === 'personal' ? 'selected' : ''; ?>>Una persona</option>
                                        <option value="area" <?= old('impacto', 'area') === 'area' ? 'selected' : ''; ?>>Mi área</option>
                                        <option value="varias_areas" <?= old('impacto', 'area') === 'varias_areas' ? 'selected' : ''; ?>>Varias áreas</option>
                                        <option value="servicio_municipal" <?= old('impacto', 'area') === 'servicio_municipal' ? 'selected' : ''; ?>>Un servicio municipal importante</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
    <label for="equipo_inventario" class="form-label">Equipo del inventario (opcional)</label>
    <select class="form-select" id="equipo_inventario" name="equipo_inventario">
        <option value="">Elegir equipo</option>
        <?php if (!empty($equipos)): ?>
            <?php foreach ($equipos as $eq): ?>
                <?php $etiqueta = $eq['codigo_patrimonial'] . ' - ' . $eq['nombre_equipo']; ?>
                <option value="<?= (int) $eq['id']; ?>" <?= old('equipo_inventario') === (string) $eq['id'] ? 'selected' : ''; ?>><?= esc($etiqueta); ?></option>
            <?php endforeach; ?>
        <?php endif; ?>
    </select>
</div>

<div class="mb-3">
    <label for="equipo_o_recurso" class="form-label">Equipo o servicio afectado (si no aparece en el inventario)</label>
    <input type="text" class="form-control" id="equipo_o_recurso" name="equipo_o_recurso" maxlength="150" value="<?= esc(old('equipo_o_recurso')); ?>" placeholder="Ej.: correo institucional, acceso al sistema de rentas">
</div>

                            <div class="mb-3">
                                <label for="descripcion" class="form-label">Describe lo que ocurre</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="4" minlength="10" placeholder="Indica qué estabas haciendo, qué esperabas que ocurriera y qué pasó..." required><?= esc(old('descripcion')); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="adjuntos" class="form-label">Archivos de apoyo (opcional)</label>
                                <input type="file" class="form-control" id="adjuntos" name="adjuntos[]" accept=".pdf,.jpg,.jpeg,.png,.webp" multiple>
                                <div class="form-text">Hasta 3 archivos PDF o imágenes JPG, PNG y WEBP; máximo 5 MB cada uno.</div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-success">Enviar Reporte</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <strong>Reportes Enviados por <?= esc($nombre_departamento); ?></strong>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Tipo / Equipo</th>
                                        <th>Estado</th>
                                        <th>Fecha y Hora</th>
                                        <th>Desarrollo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($incidencias)): ?>
                                        <?php foreach ($incidencias as $inc): ?>
                                            <tr>
                                                <td><?= $inc['id']; ?></td>
                                                <td>
                                                    <strong><?= esc($inc['asunto']); ?></strong><br>
                                                    <small class="text-muted"><?= esc($inc['tipo_incidencia']); ?> · <?= esc($inc['equipo_o_recurso'] ?: 'Sin equipo asociado'); ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $inc['estado'] === 'resuelto' ? 'success' : (in_array($inc['estado'], ['en_atencion', 'esperando_respuesta'], true) ? 'warning text-dark' : 'secondary'); ?>">
                                                        <?= esc(str_replace('_', ' ', ucfirst($inc['estado']))); ?>
                                                    </span>
                                                    <?php $asignadosTicket = $asignacionesPorTicket[$inc['id']] ?? []; ?>
                                                    <?php if (!empty($asignadosTicket)): ?>
                                                        <small class="d-block mt-1"><?= esc(implode(', ', array_column($asignadosTicket, 'nombre_completo'))); ?></small>
                                                    <?php else: ?>
                                                        <small class="d-block mt-1 text-muted">Aún sin responsable</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><small><?= esc($inc['fecha_reporte']); ?></small></td>
                                                <td>
                                                    <a href="<?= base_url('departamento/detalles/' . $inc['id']); ?>" class="btn btn-sm btn-outline-info">Detalles</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">Aún no ha enviado reportes este departamento.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
