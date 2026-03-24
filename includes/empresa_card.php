<?php
/**
 * Componente reutilizable: Tarjeta de Empresa
 *
 * Uso:
 *   $emp = $fila_de_empresa;          // array con datos
 *   $show_contact = true;             // opcional, default true
 *   $link_perfil  = true;             // opcional, default true
 *   include BASEPATH . '/includes/empresa_card.php';
 *
 * La variable $emp debe contener al menos: nombre
 * Campos opcionales: id, rubro, ubicacion, direccion, logo,
 *                    telefono, email_contacto, visitas
 */
if (!isset($show_contact)) $show_contact = true;
if (!isset($link_perfil))  $link_perfil  = true;
?>
<div class="empresa-card h-100 d-flex flex-column">

    <!-- Logo / Imagen -->
    <div class="card-img d-flex align-items-center justify-content-center"
         style="height: 130px; background: #f8f9fa; overflow: hidden; border-radius: 8px 8px 0 0;">
        <?php if (!empty($emp['logo'])): ?>
            <img src="<?= UPLOADS_URL ?>/logos/<?= e($emp['logo']) ?>"
                 alt="Logo de <?= e($emp['nombre']) ?>"
                 style="max-width: 150px; max-height: 110px; object-fit: contain; padding: 10px;">
        <?php else: ?>
            <i class="bi bi-building" style="font-size: 4rem; color: #ccc;"></i>
        <?php endif; ?>
    </div>

    <!-- Cuerpo -->
    <div class="card-body flex-grow-1">
        <?php if (!empty($emp['rubro'])): ?>
            <span class="card-rubro"><?= e($emp['rubro']) ?></span>
        <?php endif; ?>

        <h5 class="card-title mt-1 mb-2"><?= e($emp['nombre']) ?></h5>

        <?php if (!empty($emp['ubicacion'])): ?>
        <p class="card-text mb-1 small">
            <i class="bi bi-geo-alt text-primary"></i> <?= e($emp['ubicacion']) ?>
        </p>
        <?php endif; ?>

        <?php if (!empty($emp['direccion'])): ?>
        <p class="card-text mb-1 small text-muted">
            <i class="bi bi-pin-map"></i> <?= e($emp['direccion']) ?>
        </p>
        <?php endif; ?>

        <?php if ($show_contact): ?>
            <?php if (!empty($emp['telefono'])): ?>
            <p class="card-text mb-1 small">
                <i class="bi bi-telephone text-primary"></i> <?= e($emp['telefono']) ?>
            </p>
            <?php endif; ?>

            <?php if (!empty($emp['email_contacto'])): ?>
            <p class="card-text mb-0 small text-truncate">
                <i class="bi bi-envelope text-primary"></i>
                <a href="mailto:<?= e($emp['email_contacto']) ?>" class="text-decoration-none">
                    <?= e($emp['email_contacto']) ?>
                </a>
            </p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Footer de la tarjeta -->
    <?php if ($link_perfil): ?>
    <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
        <?php if (!empty($emp['id'])): ?>
        <a href="<?= PUBLIC_URL ?>/empresa.php?id=<?= intval($emp['id']) ?>"
           class="btn btn-sm btn-primary">
            <i class="bi bi-eye me-1"></i>Ver perfil
        </a>
        <?php else: ?>
        <span class="btn btn-sm btn-secondary disabled">Ver perfil</span>
        <?php endif; ?>

        <div class="d-flex gap-2 align-items-center">
            <?php if (!empty($emp['telefono'])): ?>
            <a href="tel:<?= e($emp['telefono']) ?>" class="btn btn-sm btn-outline-success" title="Llamar">
                <i class="bi bi-telephone"></i>
            </a>
            <?php endif; ?>
            <?php if (!empty($emp['visitas'])): ?>
            <small class="text-muted">
                <i class="bi bi-eye"></i> <?= format_number($emp['visitas']) ?>
            </small>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</div>
