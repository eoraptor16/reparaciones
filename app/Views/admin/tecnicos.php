<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipo de soporte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
        <div class="container">
            <?= view('parciales/encabezado_muni'); ?>
            <div class="d-flex gap-2">
                <a href="<?= base_url('admin/panel'); ?>" class="btn btn-outline-light btn-sm">Panel de tickets</a>
                <a href="<?= base_url('logout'); ?>" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <main class="container pb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>Cuentas del equipo de Informática</h3>
            <span class="badge bg-primary fs-6"><?= (int) $cantidadActivos; ?> / 10 activas</span>
        </div>

        <?php if (session()->getFlashdata('mensaje')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('mensaje')); ?></div><?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')); ?></div><?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white"><strong>Crear cuenta de técnico</strong></div>
            <div class="card-body">
                <form action="<?= base_url('admin/tecnicos/guardar'); ?>" method="post" class="row g-3">
                    <?= csrf_field(); ?>
                    <div class="col-md-3"><label class="form-label" for="nombre_completo">Nombre completo</label><input class="form-control" id="nombre_completo" name="nombre_completo" maxlength="120" required></div>
                    <div class="col-md-2"><label class="form-label" for="usuario">Usuario</label><input class="form-control" id="usuario" name="usuario" minlength="3" maxlength="50" pattern="[a-zA-Z0-9._-]+" required></div>
                    <div class="col-md-3"><label class="form-label" for="correo">Correo (opcional)</label><input class="form-control" type="email" id="correo" name="correo" maxlength="150"></div>
                    <div class="col-md-3"><label class="form-label" for="password">Contraseña inicial</label><input class="form-control" type="password" id="password" name="password" minlength="12" autocomplete="new-password" required></div>
                    <div class="col-md-1 d-flex align-items-end"><button class="btn btn-success w-100" type="submit">Crear</button></div>
                    <div class="col-12"><small class="text-muted">Máximo 10 cuentas activas. La contraseña se almacena cifrada; compártela con la persona por un canal privado.</small></div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white"><strong>Integrantes registrados</strong></div>
            <div class="card-body">
                <?php if (!empty($tecnicos)): ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead class="table-dark"><tr><th>Perfil y acceso</th><th>Contraseña</th><th>Estado</th></tr></thead>
                            <tbody>
                            <?php foreach ($tecnicos as $tecnico): ?>
                                <tr>
                                    <td>
                                        <form action="<?= base_url('admin/tecnicos/actualizar/' . $tecnico['id']); ?>" method="post" class="row g-2">
                                            <?= csrf_field(); ?>
                                            <div class="col-md-4"><label class="form-label small">Nombre</label><input class="form-control form-control-sm" name="nombre_completo" maxlength="120" value="<?= esc($tecnico['nombre_completo']); ?>" required></div>
                                            <div class="col-md-3"><label class="form-label small">Usuario</label><input class="form-control form-control-sm" name="usuario" pattern="[a-zA-Z0-9._-]+" minlength="3" maxlength="50" value="<?= esc($tecnico['usuario']); ?>" required></div>
                                            <div class="col-md-3"><label class="form-label small">Correo</label><input class="form-control form-control-sm" type="email" name="correo" maxlength="150" value="<?= esc($tecnico['correo'] ?? ''); ?>"></div>
                                            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-outline-primary btn-sm w-100" type="submit">Guardar perfil</button></div>
                                        </form>
                                        <small class="text-muted">Cuenta creada: <?= esc($tecnico['creado_en']); ?></small>
                                    </td>
                                    <td>
                                        <form action="<?= base_url('admin/tecnicos/password/' . $tecnico['id']); ?>" method="post" class="d-flex gap-2">
                                            <?= csrf_field(); ?>
                                            <input class="form-control form-control-sm" type="password" name="password" minlength="12" autocomplete="new-password" placeholder="Nueva contraseña" required>
                                            <button class="btn btn-outline-secondary btn-sm" type="submit">Cambiar</button>
                                        </form>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= (int) $tecnico['activo'] === 1 ? 'success' : 'secondary'; ?> mb-2"><?= (int) $tecnico['activo'] === 1 ? 'Activa' : 'Desactivada'; ?></span>
                                        <form action="<?= base_url('admin/tecnicos/estado/' . $tecnico['id']); ?>" method="post">
                                            <?= csrf_field(); ?>
                                            <button class="btn btn-sm btn-outline-<?= (int) $tecnico['activo'] === 1 ? 'danger' : 'success'; ?>" type="submit"><?= (int) $tecnico['activo'] === 1 ? 'Desactivar' : 'Activar'; ?></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">Aún no hay cuentas técnicas. Puedes crear hasta diez desde el formulario.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
