<?php
/**
 * Entorno del Sitio - Ministerio
 * Gestión del carrusel hero y otros elementos visuales del frontend
 */
require_once __DIR__ . '/../config/config.php';

if (!$auth->requireRole(['ministerio', 'admin'], PUBLIC_URL . '/login.php')) exit;

$page_title = 'Entorno del Sitio';
$db = getDB();

// ── Procesamiento POST ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST[CSRF_TOKEN_NAME] ?? '')) {
        set_flash('error', 'Token de seguridad inválido');
        redirect(MINISTERIO_URL . '/entorno.php');
    }

    $action = $_POST['action'] ?? '';

    // ── Agregar banner ────────────────────────────────────────────────────────
    if ($action === 'add_banner') {
        $tipo     = $_POST['tipo'] === 'video' ? 'video' : 'imagen';
        $titulo   = trim($_POST['titulo'] ?? '');
        $subtitulo = trim($_POST['subtitulo'] ?? '');
        $orden    = (int)($_POST['orden'] ?? 0);
        $activo   = isset($_POST['activo']) ? 1 : 0;
        $imagen   = null;
        $video_url = null;
        $error    = null;

        if ($tipo === 'imagen') {
            if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Debe seleccionar una imagen (JPG, PNG, WEBP o GIF).';
            } else {
                $res = upload_file($_FILES['imagen'], 'banners', ALLOWED_IMAGE_TYPES);
                if ($res['success']) {
                    $imagen = $res['filename'];
                } else {
                    $error = $res['error'];
                }
            }
        } else {
            $yt_url  = trim($_POST['video_url'] ?? '');
            $has_file = isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK;

            if (!empty($yt_url)) {
                // URL de YouTube / Vimeo
                $video_url = $yt_url;
            } elseif ($has_file) {
                // Archivo de video local
                $res = upload_file($_FILES['video_file'], 'banners', ['video/mp4', 'video/webm', 'video/ogg']);
                if ($res['success']) {
                    $video_url = $res['filename'];
                } else {
                    $error = $res['error'];
                }
            } else {
                $error = 'Ingrese una URL de YouTube o suba un archivo de video.';
            }
        }

        if ($error) {
            set_flash('error', $error);
        } else {
            try {
                $stmt = $db->prepare("
                    INSERT INTO banners (titulo, subtitulo, tipo, imagen, video_url, orden, activo)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $titulo ?: null,
                    $subtitulo ?: null,
                    $tipo,
                    $imagen,
                    $video_url,
                    $orden,
                    $activo
                ]);
                log_activity('banner_creado', 'banners', $db->lastInsertId());
                set_flash('success', 'Banner agregado correctamente.');
            } catch (Exception $e) {
                set_flash('error', 'Error al guardar el banner.');
            }
        }
        redirect(MINISTERIO_URL . '/entorno.php#carrusel');
    }

    // ── Editar banner ─────────────────────────────────────────────────────────
    if ($action === 'edit_banner') {
        $id        = (int)($_POST['id'] ?? 0);
        $titulo    = trim($_POST['titulo'] ?? '');
        $subtitulo = trim($_POST['subtitulo'] ?? '');
        $orden     = (int)($_POST['orden'] ?? 0);
        $activo    = isset($_POST['activo']) ? 1 : 0;

        try {
            $stmt = $db->prepare("
                UPDATE banners SET titulo=?, subtitulo=?, orden=?, activo=?
                WHERE id=?
            ");
            $stmt->execute([$titulo ?: null, $subtitulo ?: null, $orden, $activo, $id]);
            log_activity('banner_editado', 'banners', $id);
            set_flash('success', 'Banner actualizado.');
        } catch (Exception $e) {
            set_flash('error', 'Error al actualizar el banner.');
        }
        redirect(MINISTERIO_URL . '/entorno.php#carrusel');
    }

    // ── Eliminar banner ───────────────────────────────────────────────────────
    if ($action === 'delete_banner') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $db->prepare("SELECT tipo, imagen, video_url FROM banners WHERE id = ?");
            $stmt->execute([$id]);
            $b = $stmt->fetch();

            if ($b) {
                // Borrar archivo local si corresponde
                if ($b['tipo'] === 'imagen' && $b['imagen']) {
                    $f = UPLOADS_PATH . '/banners/' . $b['imagen'];
                    if (file_exists($f)) unlink($f);
                } elseif ($b['tipo'] === 'video' && $b['video_url'] && !filter_var($b['video_url'], FILTER_VALIDATE_URL)) {
                    $f = UPLOADS_PATH . '/banners/' . $b['video_url'];
                    if (file_exists($f)) unlink($f);
                }
                $stmt = $db->prepare("DELETE FROM banners WHERE id = ?");
                $stmt->execute([$id]);
                log_activity('banner_eliminado', 'banners', $id);
                set_flash('success', 'Banner eliminado.');
            }
        } catch (Exception $e) {
            set_flash('error', 'Error al eliminar el banner.');
        }
        redirect(MINISTERIO_URL . '/entorno.php#carrusel');
    }

    // ── Activar / desactivar banner ───────────────────────────────────────────
    if ($action === 'toggle_banner') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $db->prepare("UPDATE banners SET activo = NOT activo WHERE id = ?");
            $stmt->execute([$id]);
            set_flash('success', 'Estado del banner actualizado.');
        } catch (Exception $e) {
            set_flash('error', 'Error al actualizar el estado.');
        }
        redirect(MINISTERIO_URL . '/entorno.php#carrusel');
    }

    // ── Reordenar banners ─────────────────────────────────────────────────────
    if ($action === 'reorder_banners') {
        $orders = $_POST['orden'] ?? [];
        try {
            foreach ($orders as $id => $ord) {
                $stmt = $db->prepare("UPDATE banners SET orden = ? WHERE id = ?");
                $stmt->execute([(int)$ord, (int)$id]);
            }
            set_flash('success', 'Orden actualizado.');
        } catch (Exception $e) {
            set_flash('error', 'Error al reordenar.');
        }
        redirect(MINISTERIO_URL . '/entorno.php#carrusel');
    }
}

// ── Obtener banners ───────────────────────────────────────────────────────────
$banners = [];
try {
    $stmt = $db->query("SELECT * FROM banners ORDER BY orden ASC, id ASC");
    $banners = $stmt->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> - Parque Industrial</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= PUBLIC_URL ?>/css/styles.css" rel="stylesheet">
    <style>
        .banner-preview {
            width: 120px;
            height: 70px;
            object-fit: cover;
            border-radius: 6px;
            background: #dee2e6;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }
        .banner-preview img { width: 100%; height: 100%; object-fit: cover; }
        .banner-preview .video-icon { font-size: 2rem; color: #6c757d; }
        .banner-row { transition: background 0.2s; }
        .banner-row:hover { background: #f8f9fa; }
        .section-block {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            margin-bottom: 30px;
            overflow: hidden;
        }
        .section-block-header {
            background: var(--primary);
            color: #fff;
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .section-block-header h5 { margin: 0; color: #fff; font-size: 1rem; }
        .section-block-body { padding: 24px; }
        .tipo-badge-imagen { background: #d1ecf1; color: #0c5460; }
        .tipo-badge-video  { background: #d4edda; color: #155724; }
        /* Tabs estilo entorno */
        .entorno-tabs .nav-link { color: rgba(255,255,255,0.75); border: none; border-bottom: 3px solid transparent; border-radius: 0; padding: 12px 20px; }
        .entorno-tabs .nav-link.active,
        .entorno-tabs .nav-link:hover { color: #fff; background: rgba(255,255,255,0.1); border-bottom-color: #27ae60; }
        .entorno-tabs-bar { background: var(--primary-dark); padding: 0 20px; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <span class="text-white fw-bold"><i class="bi bi-building me-2"></i>Ministerio</span>
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="empresas.php"><i class="bi bi-buildings"></i> Empresas</a>
            <a href="nueva-empresa.php"><i class="bi bi-plus-circle"></i> Nueva Empresa</a>
            <a href="formularios.php"><i class="bi bi-file-earmark-text"></i> Formularios</a>
            <a href="graficos.php"><i class="bi bi-graph-up"></i> Gráficos y Datos</a>
            <a href="entorno.php" class="active"><i class="bi bi-palette"></i> Entorno del Sitio</a>
            <hr class="my-3 border-secondary">
            <a href="<?= PUBLIC_URL ?>/" target="_blank"><i class="bi bi-globe"></i> Ver sitio</a>
            <a href="<?= PUBLIC_URL ?>/logout.php"><i class="bi bi-box-arrow-left"></i> Cerrar sesión</a>
        </nav>
    </aside>

    <main class="main-content">
        <!-- Encabezado -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Entorno del Sitio</h1>
                <p class="text-muted mb-0">Editá el aspecto visual y el contenido del sitio público</p>
            </div>
            <a href="<?= PUBLIC_URL ?>/" target="_blank" class="btn btn-outline-primary">
                <i class="bi bi-eye me-1"></i> Ver sitio
            </a>
        </div>

        <?php $flash = get_flash(); if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> alert-dismissible fade show">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- ══════════════════════════════════════════════════════════════════ -->
        <!-- SECCIÓN: CARRUSEL HERO                                            -->
        <!-- ══════════════════════════════════════════════════════════════════ -->
        <div class="section-block" id="carrusel">
            <div class="section-block-header">
                <h5><i class="bi bi-images me-2"></i>Carrusel / Hero</h5>
                <button class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#formNuevoBanner">
                    <i class="bi bi-plus-lg me-1"></i>Agregar slide
                </button>
            </div>

            <!-- Formulario agregar nuevo banner -->
            <div class="collapse <?= (isset($_GET['new']) || isset($error)) ? 'show' : '' ?>" id="formNuevoBanner">
                <div class="p-4 border-bottom bg-light">
                    <h6 class="mb-3 text-primary">Nuevo slide del carrusel</h6>
                    <form method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_banner">

                        <div class="row g-3">
                            <!-- Tipo -->
                            <div class="col-md-3">
                                <label class="form-label">Tipo de slide</label>
                                <select name="tipo" id="selectTipo" class="form-select" onchange="toggleTipoFields()">
                                    <option value="imagen">Imagen</option>
                                    <option value="video">Video</option>
                                </select>
                            </div>

                            <!-- Título -->
                            <div class="col-md-5">
                                <label class="form-label">Título <small class="text-muted">(opcional)</small></label>
                                <input type="text" name="titulo" class="form-control" placeholder="Portal Estratégico de Parques Industriales">
                            </div>

                            <!-- Subtítulo -->
                            <div class="col-md-4">
                                <label class="form-label">Subtítulo <small class="text-muted">(opcional)</small></label>
                                <input type="text" name="subtitulo" class="form-control" placeholder="Catamarca, Argentina">
                            </div>

                            <!-- Campo imagen -->
                            <div class="col-md-6" id="fieldImagen">
                                <label class="form-label">Imagen <small class="text-muted">(JPG, PNG, WEBP — máx. 10MB)</small></label>
                                <input type="file" name="imagen" class="form-control" accept="image/*">
                            </div>

                            <!-- Campos video (ocultos por defecto) -->
                            <div class="col-md-6 d-none" id="fieldVideoUrl">
                                <label class="form-label">URL de YouTube <small class="text-muted">(ej: https://youtu.be/abc123)</small></label>
                                <input type="url" name="video_url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
                            </div>
                            <div class="col-md-6 d-none" id="fieldVideoFile">
                                <label class="form-label">O subir archivo de video <small class="text-muted">(MP4, WEBM — máx. 10MB)</small></label>
                                <input type="file" name="video_file" class="form-control" accept="video/mp4,video/webm,video/ogg">
                            </div>

                            <!-- Orden / Activo -->
                            <div class="col-md-2">
                                <label class="form-label">Orden</label>
                                <input type="number" name="orden" class="form-control" value="<?= count($banners) ?>" min="0">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input type="checkbox" name="activo" id="chkActivo" class="form-check-input" value="1" checked>
                                    <label class="form-check-label" for="chkActivo">Publicar inmediatamente</label>
                                </div>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-plus-lg me-1"></i>Agregar slide
                                </button>
                                <button type="button" class="btn btn-outline-secondary ms-2"
                                    data-bs-toggle="collapse" data-bs-target="#formNuevoBanner">
                                    Cancelar
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Lista de banners -->
            <div class="section-block-body">
                <?php if (empty($banners)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-images fs-1 d-block mb-3 opacity-25"></i>
                    No hay slides aún. Hacé clic en <strong>Agregar slide</strong> para crear el primero.
                </div>
                <?php else: ?>

                <!-- Formulario de reorden -->
                <form method="POST" id="formReorden">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reorder_banners">

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:130px">Vista previa</th>
                                <th>Título / Subtítulo</th>
                                <th style="width:80px">Tipo</th>
                                <th style="width:80px">Orden</th>
                                <th style="width:90px">Estado</th>
                                <th style="width:140px">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($banners as $b): ?>
                        <tr class="banner-row">
                            <!-- Preview -->
                            <td>
                                <div class="banner-preview">
                                    <?php if ($b['tipo'] === 'imagen' && $b['imagen']): ?>
                                        <img src="<?= UPLOADS_URL ?>/banners/<?= e($b['imagen']) ?>"
                                             alt="<?= e($b['titulo'] ?? '') ?>"
                                             onerror="this.parentElement.innerHTML='<i class=\'bi bi-image video-icon\'></i>'">
                                    <?php elseif ($b['tipo'] === 'video'): ?>
                                        <?php if (is_youtube_url($b['video_url'] ?? '')): ?>
                                            <?php
                                            preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]+)/', $b['video_url'], $ym);
                                            $ytid = $ym[1] ?? '';
                                            ?>
                                            <?php if ($ytid): ?>
                                            <img src="https://img.youtube.com/vi/<?= e($ytid) ?>/mqdefault.jpg"
                                                 alt="YouTube" style="width:100%;height:100%;object-fit:cover;">
                                            <?php else: ?>
                                            <i class="bi bi-youtube video-icon text-danger"></i>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <i class="bi bi-play-circle-fill video-icon text-primary"></i>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <i class="bi bi-image video-icon"></i>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <!-- Título / subtítulo -->
                            <td>
                                <div class="fw-semibold"><?= e($b['titulo'] ?? '—') ?></div>
                                <?php if ($b['subtitulo']): ?>
                                <small class="text-muted"><?= e($b['subtitulo']) ?></small>
                                <?php endif; ?>
                            </td>

                            <!-- Tipo -->
                            <td>
                                <span class="badge tipo-badge-<?= $b['tipo'] ?>">
                                    <i class="bi bi-<?= $b['tipo'] === 'video' ? 'play-circle' : 'image' ?> me-1"></i>
                                    <?= ucfirst($b['tipo']) ?>
                                </span>
                            </td>

                            <!-- Orden (editable) -->
                            <td>
                                <input type="number" name="orden[<?= $b['id'] ?>]"
                                       value="<?= $b['orden'] ?>"
                                       class="form-control form-control-sm text-center"
                                       style="width:60px" min="0">
                            </td>

                            <!-- Estado -->
                            <td>
                                <?php if ($b['activo']): ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><i class="bi bi-pause-circle me-1"></i>Inactivo</span>
                                <?php endif; ?>
                            </td>

                            <!-- Acciones -->
                            <td>
                                <div class="d-flex gap-1">
                                    <!-- Editar -->
                                    <button class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditBanner"
                                            data-id="<?= $b['id'] ?>"
                                            data-titulo="<?= e($b['titulo'] ?? '') ?>"
                                            data-subtitulo="<?= e($b['subtitulo'] ?? '') ?>"
                                            data-orden="<?= $b['orden'] ?>"
                                            data-activo="<?= $b['activo'] ?>"
                                            title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    <!-- Toggle activo -->
                                    <form method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_banner">
                                        <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-<?= $b['activo'] ? 'warning' : 'success' ?>"
                                                title="<?= $b['activo'] ? 'Desactivar' : 'Activar' ?>">
                                            <i class="bi bi-<?= $b['activo'] ? 'pause' : 'play' ?>"></i>
                                        </button>
                                    </form>

                                    <!-- Eliminar -->
                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('¿Eliminar este slide? Esta acción no se puede deshacer.')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_banner">
                                        <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-arrow-down-up me-1"></i>Guardar orden
                    </button>
                </div>
                </form>

                <?php endif; ?>
            </div><!-- /section-block-body -->
        </div><!-- /section-block #carrusel -->

        <!-- ══════════════════════════════════════════════════════════════════ -->
        <!-- PRÓXIMAS SECCIONES (placeholder)                                  -->
        <!-- ══════════════════════════════════════════════════════════════════ -->
        <div class="section-block opacity-50">
            <div class="section-block-header">
                <h5><i class="bi bi-layout-text-window me-2"></i>Textos de la página principal</h5>
                <span class="badge bg-light text-dark">Próximamente</span>
            </div>
        </div>
        <div class="section-block opacity-50">
            <div class="section-block-header">
                <h5><i class="bi bi-share me-2"></i>Redes sociales y contacto</h5>
                <span class="badge bg-light text-dark">Próximamente</span>
            </div>
        </div>

    </main>

    <!-- Modal editar banner -->
    <div class="modal fade" id="modalEditBanner" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="edit_banner">
                    <input type="hidden" name="id" id="editId">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar slide</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Título</label>
                            <input type="text" name="titulo" id="editTitulo" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subtítulo</label>
                            <input type="text" name="subtitulo" id="editSubtitulo" class="form-control">
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label">Orden</label>
                                <input type="number" name="orden" id="editOrden" class="form-control" min="0">
                            </div>
                            <div class="col-6 d-flex align-items-end">
                                <div class="form-check mb-2">
                                    <input type="checkbox" name="activo" id="editActivo" class="form-check-input" value="1">
                                    <label class="form-check-label" for="editActivo">Activo</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Toggle campos imagen/video en el formulario de agregar
    function toggleTipoFields() {
        const tipo = document.getElementById('selectTipo').value;
        document.getElementById('fieldImagen').classList.toggle('d-none', tipo !== 'imagen');
        document.getElementById('fieldVideoUrl').classList.toggle('d-none', tipo !== 'video');
        document.getElementById('fieldVideoFile').classList.toggle('d-none', tipo !== 'video');
    }

    // Rellenar modal de edición
    document.getElementById('modalEditBanner').addEventListener('show.bs.modal', function(e) {
        const btn = e.relatedTarget;
        document.getElementById('editId').value       = btn.dataset.id;
        document.getElementById('editTitulo').value   = btn.dataset.titulo;
        document.getElementById('editSubtitulo').value = btn.dataset.subtitulo;
        document.getElementById('editOrden').value    = btn.dataset.orden;
        document.getElementById('editActivo').checked = btn.dataset.activo === '1';
    });
    </script>
</body>
</html>
