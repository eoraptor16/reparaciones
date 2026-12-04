<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario de Equipos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
        <div class="container">
            <?= view('parciales/encabezado_muni'); ?>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-info text-dark fs-6"><?= esc($nombre_departamento); ?></span>
                <a href="<?= base_url('departamento/reportar'); ?>" class="btn btn-outline-light btn-sm">Reportar Incidencia</a>
                <a href="<?= base_url('departamento/historial'); ?>" class="btn btn-outline-info btn-sm">Mi Historial</a>
                <a href="<?= base_url('logout'); ?>" class="btn btn-outline-light btn-sm">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>Inventario de Equipos — <?= esc($nombre_departamento); ?></h3>
            <a href="<?= base_url('departamento/reportar'); ?>" class="btn btn-primary btn-sm">Volver a Reportes</a>
        </div>

        <?php if (session()->getFlashdata('mensaje')): ?>
            <div class="alert alert-success" role="alert">
                <?= session()->getFlashdata('mensaje'); ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Formulario para registrar equipo -->
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <strong>Registrar Equipo del Área</strong>
                    </div>
                    <div class="card-body">
                        <form action="<?= base_url('departamento/inventario/guardar'); ?>" method="post">
                            <?= csrf_field(); ?>
                            <div class="mb-3">
                                <label for="codigo_patrimonial" class="form-label">Código</label>
                                <input type="text" class="form-control" id="codigo_patrimonial" name="codigo_patrimonial" required>
                            </div>

                            <div class="mb-3">
                                <label for="nombre_equipo" class="form-label">Nombre / Modelo del Equipo</label>
                                <input type="text" class="form-control" id="nombre_equipo" name="nombre_equipo" required>
                            </div>

                            <div class="mb-3">
                                <label for="tipo_equipo" class="form-label">Tipo de Equipo</label>
                                <select class="form-select" id="tipo_equipo" name="tipo_equipo" required>
                                    <option value="">Selecciona un tipo...</option>
                                    <option value="Computadora / PC">Computadora / PC</option>
                                    <option value="Laptop">Laptop</option>
                                    <option value="Impresora">Impresora</option>
                                    <option value="Escáner">Escáner</option>
                                    <option value="Red / Switch">Red / Switch</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="estado_equipo" class="form-label">Estado Inicial</label>
                                <select class="form-select" id="estado_equipo" name="estado_equipo">
                                    <option value="operativo" selected>Operativo</option>
                                    <option value="en_reparacion">En reparación</option>
                                    <option value="fuera_de_servicio">Fuera de servicio</option>
                                </select>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-success">Guardar Equipo</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tabla de equipos del departamento -->
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <strong>Equipos Registrados en <?= esc($nombre_departamento); ?></strong>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Código</th>
                                        <th>Equipo</th>
                                        <th>Tipo</th>
                                        <th>Estado</th>
                                        <th>Registro</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($equipos)): ?>
                                        <?php foreach ($equipos as $eq): ?>
                                            <tr>
                                                <td><strong><?= esc($eq['codigo_patrimonial']); ?></strong></td>
                                                <td><?= esc($eq['nombre_equipo']); ?></td>
                                                <td><?= esc($eq['tipo_equipo']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?= $eq['estado_equipo'] === 'operativo' ? 'success' : ($eq['estado_equipo'] === 'en_reparacion' ? 'warning text-dark' : 'danger'); ?>">
                                                        <?= esc(str_replace('_', ' ', ucfirst($eq['estado_equipo']))); ?>
                                                    </span>
                                                </td>
                                                <td><small><?= esc($eq['fecha_registro']); ?></small></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">Aún no hay equipos registrados en el inventario de este departamento.</td>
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
