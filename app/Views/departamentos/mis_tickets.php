<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mis tickets</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
    <div class="container">
        <?= view('parciales/encabezado_muni'); ?>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge text-bg-info"><?= esc($nombre_departamento); ?></span>
            <a href="<?= base_url('departamento/reportar'); ?>" class="btn btn-primary btn-sm">Reportar un problema</a>
            <a href="<?= base_url('departamento/inventario'); ?>" class="btn btn-outline-warning btn-sm">Inventario</a>
            <a href="<?= base_url('logout'); ?>" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </div>
</nav>

<main class="container pb-5">
    <?php if (session()->getFlashdata('mensaje')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('mensaje')); ?></div><?php endif; ?>
    <div class="mb-4">
        <h1 class="h3 mb-1">Mis tickets</h1>
        <p class="text-secondary mb-0">Consulta el avance, las respuestas y quién está atendiendo cada solicitud de tu área.</p>
    </div>

    <form class="card card-body shadow-sm border-0 mb-4" method="get" action="<?= base_url('departamento/tickets'); ?>">
        <div class="row g-2 align-items-end">
            <div class="col-lg-5">
                <label for="q" class="form-label">Buscar por asunto, descripción o equipo</label>
                <input class="form-control" id="q" name="q" value="<?= esc($filtros['q']); ?>" placeholder="Palabras o detalle del ticket">
            </div>
            <div class="col-md-4 col-lg-3">
                <label for="estado" class="form-label">Estado</label>
                <select class="form-select" id="estado" name="estado">
                    <option value="">Todos los estados</option>
                    <?php foreach ($estadosTicket as $valor => $etiqueta): ?>
                        <option value="<?= esc($valor); ?>" <?= $filtros['estado'] === $valor ? 'selected' : ''; ?>><?= esc($etiqueta); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 col-lg-2">
                <label for="urgencia" class="form-label">Urgencia</label>
                <select class="form-select" id="urgencia" name="urgencia">
                    <option value="">Cualquiera</option>
                    <?php foreach (['baja' => 'Baja', 'normal' => 'Normal', 'alta' => 'Alta', 'critica' => 'Crítica'] as $valor => $etiqueta): ?>
                        <option value="<?= esc($valor); ?>" <?= $filtros['urgencia'] === $valor ? 'selected' : ''; ?>><?= esc($etiqueta); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 col-lg-2 d-flex gap-2">
                <button class="btn btn-dark flex-grow-1" type="submit">Filtrar</button>
                <a class="btn btn-outline-secondary" href="<?= base_url('departamento/tickets'); ?>">Limpiar</a>
            </div>
        </div>
    </form>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Tickets de <?= esc($nombre_departamento); ?></strong>
            <span class="badge text-bg-secondary"><?= count($tickets); ?> resultado(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Ticket</th><th>Estado</th><th>Urgencia</th><th>Responsable(s)</th><th>Reportado</th><th></th></tr></thead>
                <tbody>
                <?php if ($tickets !== []): foreach ($tickets as $ticket): ?>
                    <?php
                        $asignados = $asignacionesPorTicket[$ticket['id']] ?? [];
                        $activo = !in_array($ticket['estado'], ['cerrado', 'cancelado'], true);
                        $antiguo = $activo && !in_array($ticket['estado'], ['resuelto', 'esperando_respuesta'], true)
                            && strtotime($ticket['fecha_reporte']) < time() - 72 * 3600;
                        $colorEstado = ['resuelto' => 'success', 'cerrado' => 'dark', 'cancelado' => 'secondary', 'esperando_respuesta' => 'warning text-dark', 'en_atencion' => 'primary', 'asignado' => 'info text-dark'][$ticket['estado']] ?? 'secondary';
                        $colorUrgencia = ['critica' => 'danger', 'alta' => 'warning text-dark', 'normal' => 'primary', 'baja' => 'secondary'][$ticket['urgencia']] ?? 'secondary';
                    ?>
                    <tr class="<?= $antiguo ? 'table-warning' : ''; ?>">
                        <td><strong>#<?= (int) $ticket['id']; ?> · <?= esc($ticket['asunto']); ?></strong><br><small class="text-muted"><?= esc($ticket['tipo_incidencia']); ?> · <?= esc($ticket['equipo_o_recurso'] ?: 'Sin equipo asociado'); ?></small><?php if ($antiguo): ?><div><span class="badge text-bg-warning">Abierto hace más de 72 h</span></div><?php endif; ?></td>
                        <td><span class="badge text-bg-<?= $colorEstado; ?>"><?= esc($estadosTicket[$ticket['estado']] ?? $ticket['estado']); ?></span></td>
                        <td><span class="badge text-bg-<?= $colorUrgencia; ?>"><?= esc(ucfirst($ticket['urgencia'])); ?></span></td>
                        <td><?= $asignados !== [] ? esc(implode(', ', array_column($asignados, 'nombre_completo'))) : '<span class="text-muted">Pendiente de asignación</span>'; ?></td>
                        <td><small><?= esc($ticket['fecha_reporte']); ?></small></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="<?= base_url('departamento/detalles/' . $ticket['id']); ?>">Ver seguimiento</a></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">No encontramos tickets con esos filtros. Puedes cambiar la búsqueda o reportar un problema nuevo.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
