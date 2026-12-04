<div class="d-flex align-items-center gap-3">
    <img src="<?= base_url('img/logo-muni.png'); ?>" alt="Logo Municipalidad" style="height: 48px; width: auto;" onerror="this.style.display='none';">
    <div>
        <span class="fw-bold fs-5 d-block text-white-50">Municipalidad Provincial de Melgar</span>
        <small class="text-white-50">Sistema de Reporte de Incidencias Técnicas</small>
    </div>
</div>
<?php if (session()->get('logged_in')): ?>
    <?php $avisosSinLeer = (new \App\Models\NotificacionTicketModel())->contarNoLeidas((string) session()->get('rol'), (int) session()->get('id')); ?>
    <a href="<?= base_url('notificaciones'); ?>" class="btn btn-outline-light btn-sm position-relative">
        Avisos
        <?php if ($avisosSinLeer > 0): ?><span class="badge text-bg-danger ms-1"><?= $avisosSinLeer > 99 ? '99+' : $avisosSinLeer; ?></span><?php endif; ?>
    </a>
<?php endif; ?>
