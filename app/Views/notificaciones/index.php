<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Avisos del sistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
    <div class="container">
        <?= view('parciales/encabezado_muni'); ?>
        <a href="<?= base_url(session()->get('rol') === 'departamento' ? 'departamento/tickets' : 'admin/panel'); ?>" class="btn btn-outline-light btn-sm">Volver a mis tickets</a>
    </div>
</nav>
<main class="container pb-5" style="max-width: 900px">
    <?php if (session()->getFlashdata('mensaje')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('mensaje')); ?></div><?php endif; ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="h3 mb-1">Avisos del sistema</h1><p class="text-secondary mb-0">Actualizaciones relacionadas con tus tickets.</p></div>
        <?php if ($noLeidas > 0): ?>
            <form action="<?= base_url('notificaciones/leer-todas'); ?>" method="post"><?= csrf_field(); ?><button class="btn btn-outline-secondary" type="submit">Marcar todos como leídos</button></form>
        <?php endif; ?>
    </div>
    <div class="list-group shadow-sm">
        <?php if ($notificaciones !== []): foreach ($notificaciones as $aviso): ?>
            <a href="<?= base_url('notificaciones/abrir/' . $aviso['id']); ?>" class="list-group-item list-group-item-action p-3 <?= $aviso['fecha_leida'] === null ? 'list-group-item-primary' : ''; ?>">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <strong><?= esc($aviso['titulo']); ?><?php if ($aviso['fecha_leida'] === null): ?> <span class="badge text-bg-primary">Nuevo</span><?php endif; ?></strong>
                    <small class="text-secondary"><?= esc($aviso['fecha_registro']); ?></small>
                </div>
                <div class="mt-1"><?= esc($aviso['mensaje']); ?></div>
                <small class="text-secondary">Ticket #<?= (int) $aviso['incidencia_id']; ?></small>
            </a>
        <?php endforeach; else: ?>
            <div class="list-group-item text-center text-secondary py-5">Todavía no tienes avisos.</div>
        <?php endif; ?>
    </div>
    <?php if (count($notificaciones) === 100): ?><p class="form-text mt-2">Se muestran los 100 avisos más recientes.</p><?php endif; ?>
</main>
</body>
</html>
