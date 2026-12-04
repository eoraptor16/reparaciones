<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reportar un problema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
    <div class="container">
        <?= view('parciales/encabezado_muni'); ?>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge text-bg-info"><?= esc($nombre_departamento); ?></span>
            <a href="<?= base_url('departamento/tickets'); ?>" class="btn btn-outline-light btn-sm">Mis tickets</a>
            <a href="<?= base_url('departamento/inventario'); ?>" class="btn btn-outline-warning btn-sm">Inventario</a>
            <a href="<?= base_url('logout'); ?>" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </div>
</nav>

<main class="container pb-5" style="max-width: 900px">
    <?php if (session()->getFlashdata('mensaje')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('mensaje')); ?></div><?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')); ?></div><?php endif; ?>

    <div class="mb-4">
        <h1 class="h3 mb-1">Reportar un problema</h1>
        <p class="text-secondary mb-0">Cuéntanos qué ocurre. Informática revisará el caso y podrás seguirlo desde “Mis tickets”.</p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <form action="<?= base_url('departamento/guardar'); ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field(); ?>
                <div class="mb-4">
                    <label for="asunto" class="form-label fw-semibold">1. Resume el problema</label>
                    <input type="text" class="form-control" id="asunto" name="asunto" maxlength="150" value="<?= esc(old('asunto')); ?>" placeholder="Ej.: No puedo imprimir desde mi oficina" required>
                    <div class="form-text">Escribe un título corto que ayude a identificarlo.</div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="tipo_incidencia" class="form-label fw-semibold">2. ¿Qué tipo de problema es?</label>
                        <select class="form-select" id="tipo_incidencia" name="tipo_incidencia" required>
                            <option value="">Selecciona una categoría...</option>
                            <?php foreach ($categoriasTicket as $valor => $etiqueta): ?>
                                <option value="<?= esc($valor); ?>" <?= old('tipo_incidencia') === $valor ? 'selected' : ''; ?>><?= esc($etiqueta); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="equipo_inventario" class="form-label fw-semibold">Equipo afectado (opcional)</label>
                        <select class="form-select" id="equipo_inventario" name="equipo_inventario">
                            <option value="">No es un equipo del inventario</option>
                            <?php foreach ($equipos as $equipo): ?>
                                <?php $etiqueta = $equipo['codigo_patrimonial'] . ' - ' . $equipo['nombre_equipo']; ?>
                                <option value="<?= (int) $equipo['id']; ?>" <?= old('equipo_inventario') === (string) $equipo['id'] ? 'selected' : ''; ?>><?= esc($etiqueta); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="equipo_o_recurso" class="form-label">Servicio o recurso afectado (si no elegiste un equipo)</label>
                        <input type="text" class="form-control" id="equipo_o_recurso" name="equipo_o_recurso" maxlength="150" value="<?= esc(old('equipo_o_recurso')); ?>" placeholder="Ej.: correo institucional o sistema de rentas">
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="urgencia" class="form-label fw-semibold">3. ¿Cuándo necesitas atención?</label>
                        <select class="form-select" id="urgencia" name="urgencia" required>
                            <option value="baja" <?= old('urgencia', 'normal') === 'baja' ? 'selected' : ''; ?>>Baja</option>
                            <option value="normal" <?= old('urgencia', 'normal') === 'normal' ? 'selected' : ''; ?>>Normal</option>
                            <option value="alta" <?= old('urgencia', 'normal') === 'alta' ? 'selected' : ''; ?>>Alta</option>
                            <option value="critica" <?= old('urgencia', 'normal') === 'critica' ? 'selected' : ''; ?>>Crítica: servicio detenido</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="impacto" class="form-label fw-semibold">¿A quiénes afecta?</label>
                        <select class="form-select" id="impacto" name="impacto" required>
                            <option value="personal" <?= old('impacto', 'area') === 'personal' ? 'selected' : ''; ?>>A una persona</option>
                            <option value="area" <?= old('impacto', 'area') === 'area' ? 'selected' : ''; ?>>A mi área</option>
                            <option value="varias_areas" <?= old('impacto', 'area') === 'varias_areas' ? 'selected' : ''; ?>>A varias áreas</option>
                            <option value="servicio_municipal" <?= old('impacto', 'area') === 'servicio_municipal' ? 'selected' : ''; ?>>A un servicio municipal importante</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="descripcion" class="form-label fw-semibold">4. Describe lo que ocurre</label>
                    <textarea class="form-control" id="descripcion" name="descripcion" rows="5" minlength="10" placeholder="¿Qué estabas haciendo? ¿Qué esperabas que ocurriera? ¿Qué pasó?" required><?= esc(old('descripcion')); ?></textarea>
                </div>
                <div class="mb-4">
                    <label for="adjuntos" class="form-label fw-semibold">5. Adjunta evidencia (opcional)</label>
                    <input type="file" class="form-control" id="adjuntos" name="adjuntos[]" accept=".pdf,.jpg,.jpeg,.png,.webp" multiple>
                    <div class="form-text">Hasta 3 archivos PDF o imágenes; máximo 5 MB cada uno.</div>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <a href="<?= base_url('departamento/tickets'); ?>" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary px-4">Enviar ticket</button>
                </div>
            </form>
        </div>
    </div>
</main>
</body>
</html>
