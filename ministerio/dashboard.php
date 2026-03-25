<?php
/**
 * Dashboard Ministerio - Parque Industrial de Catamarca
 */
require_once __DIR__ . '/../config/config.php';

if (!$auth->requireRole(['ministerio', 'admin'], PUBLIC_URL . '/login.php')) exit;

$page_title = 'Dashboard Ministerio';

// Datos de ejemplo
$stats = [
    'empresas_activas' => 78,
    'empresas_pendientes' => 5,
    'formularios_pendientes' => 12,
    'publicaciones_revision' => 3,
    'total_empleados' => 1250,
    'visitas_mes' => 4520
];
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
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <span class="text-white fw-bold"><i class="bi bi-building me-2"></i>Ministerio</span>
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="empresas.php"><i class="bi bi-buildings"></i> Empresas</a>
            <a href="nueva-empresa.php"><i class="bi bi-plus-circle"></i> Nueva Empresa</a>
            <a href="formularios.php"><i class="bi bi-file-earmark-text"></i> Formularios</a>
            <a href="graficos.php"><i class="bi bi-graph-up"></i> Gráficos y Datos</a>
            <a href="mapa.php"><i class="bi bi-map"></i> Mapa</a>
            <a href="publicaciones.php"><i class="bi bi-megaphone"></i> Publicaciones</a>
            <a href="entorno.php"><i class="bi bi-palette"></i> Entorno del Sitio</a>
            <a href="notificaciones.php"><i class="bi bi-bell"></i> Notificaciones <span class="badge bg-danger">3</span></a>
            <hr class="my-3 border-secondary">
            <a href="<?= PUBLIC_URL ?>/" target="_blank"><i class="bi bi-globe"></i> Ver sitio</a>
            <a href="<?= PUBLIC_URL ?>/logout.php"><i class="bi bi-box-arrow-left"></i> Cerrar sesión</a>
        </nav>
    </aside>
    
    <main class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Dashboard del Ministerio</h1>
                <p class="text-muted mb-0">Panel de control del Parque Industrial</p>
            </div>
            <div>
                <a href="nueva-empresa.php" class="btn btn-primary"><i class="bi bi-plus-lg me-2"></i>Nueva Empresa</a>
            </div>
        </div>
        
        <!-- Stats principales -->
        <div class="row g-4 mb-4">
            <div class="col-md-4 col-lg-2">
                <div class="dashboard-card text-center">
                    <i class="bi bi-building fs-2 text-primary"></i>
                    <div class="card-value"><?= $stats['empresas_activas'] ?></div>
                    <div class="card-label">Empresas Activas</div>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="dashboard-card warning text-center">
                    <i class="bi bi-hourglass-split fs-2 text-warning"></i>
                    <div class="card-value"><?= $stats['empresas_pendientes'] ?></div>
                    <div class="card-label">Pendientes</div>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="dashboard-card danger text-center">
                    <i class="bi bi-file-earmark-text fs-2 text-danger"></i>
                    <div class="card-value"><?= $stats['formularios_pendientes'] ?></div>
                    <div class="card-label">Formularios</div>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="dashboard-card text-center">
                    <i class="bi bi-people fs-2 text-info"></i>
                    <div class="card-value"><?= number_format($stats['total_empleados']) ?></div>
                    <div class="card-label">Empleados</div>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="dashboard-card success text-center">
                    <i class="bi bi-eye fs-2 text-success"></i>
                    <div class="card-value"><?= number_format($stats['visitas_mes']) ?></div>
                    <div class="card-label">Visitas/mes</div>
                </div>
            </div>
            <div class="col-md-4 col-lg-2">
                <div class="dashboard-card text-center">
                    <i class="bi bi-newspaper fs-2 text-secondary"></i>
                    <div class="card-value"><?= $stats['publicaciones_revision'] ?></div>
                    <div class="card-label">Por revisar</div>
                </div>
            </div>
        </div>
        
        <div class="row g-4">
            <!-- Acciones rápidas -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-white"><h5 class="mb-0">Acciones Rápidas</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <a href="empresas.php" class="btn btn-outline-primary w-100 py-3">
                                    <i class="bi bi-buildings d-block fs-3 mb-2"></i>
                                    Gestionar Empresas
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="formularios.php" class="btn btn-outline-warning w-100 py-3">
                                    <i class="bi bi-file-earmark-check d-block fs-3 mb-2"></i>
                                    Revisar Formularios
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="graficos.php" class="btn btn-outline-success w-100 py-3">
                                    <i class="bi bi-bar-chart d-block fs-3 mb-2"></i>
                                    Ver Gráficos
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="exportar.php" class="btn btn-outline-info w-100 py-3">
                                    <i class="bi bi-download d-block fs-3 mb-2"></i>
                                    Exportar Datos
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Gráfico -->
                <div class="card mt-4">
                    <div class="card-header bg-white d-flex justify-content-between">
                        <h5 class="mb-0">Empresas por Rubro</h5>
                        <a href="graficos.php" class="btn btn-sm btn-outline-primary">Ver más</a>
                    </div>
                    <div class="card-body">
                        <canvas id="chartRubros" height="200"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Actividad reciente -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header bg-white"><h5 class="mb-0">Actividad Reciente</h5></div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <div class="list-group-item">
                                <div class="d-flex gap-3">
                                    <i class="bi bi-building text-primary"></i>
                                    <div>
                                        <p class="mb-0 small"><strong>Nueva empresa registrada</strong></p>
                                        <small class="text-muted">Textiles Norte S.R.L. - Hace 2 horas</small>
                                    </div>
                                </div>
                            </div>
                            <div class="list-group-item">
                                <div class="d-flex gap-3">
                                    <i class="bi bi-file-earmark-text text-success"></i>
                                    <div>
                                        <p class="mb-0 small"><strong>Formulario enviado</strong></p>
                                        <small class="text-muted">Block S.R.L. - Hace 4 horas</small>
                                    </div>
                                </div>
                            </div>
                            <div class="list-group-item">
                                <div class="d-flex gap-3">
                                    <i class="bi bi-pencil text-warning"></i>
                                    <div>
                                        <p class="mb-0 small"><strong>Perfil actualizado</strong></p>
                                        <small class="text-muted">Algodonera del Valle - Hace 6 horas</small>
                                    </div>
                                </div>
                            </div>
                            <div class="list-group-item">
                                <div class="d-flex gap-3">
                                    <i class="bi bi-megaphone text-info"></i>
                                    <div>
                                        <p class="mb-0 small"><strong>Publicación pendiente</strong></p>
                                        <small class="text-muted">INGES S.R.L. - Hace 1 día</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Mapa miniatura -->
                <div class="card mt-4">
                    <div class="card-header bg-white d-flex justify-content-between">
                        <h5 class="mb-0">Mapa del Parque</h5>
                        <a href="mapa.php" class="btn btn-sm btn-outline-primary">Ampliar</a>
                    </div>
                    <div class="card-body p-0">
                        <div id="miniMap" style="height: 200px;"></div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script>
        // Gráfico de rubros
        new Chart(document.getElementById('chartRubros'), {
            type: 'bar',
            data: {
                labels: ['Textil', 'Construcción', 'Metalúrgica', 'Alimentos', 'Transporte', 'Otros'],
                datasets: [{
                    label: 'Empresas',
                    data: [14, 14, 5, 5, 5, 35],
                    backgroundColor: ['#3498db', '#e74c3c', '#95a5a6', '#27ae60', '#f39c12', '#bdc3c7']
                }]
            },
            options: { 
                responsive: true, 
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
        
        // Mini mapa
        const map = L.map('miniMap').setView([-28.4696, -65.7795], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
        L.marker([-28.4696, -65.7795]).addTo(map).bindPopup('Parque Industrial');
    </script>
</body>
</html>
