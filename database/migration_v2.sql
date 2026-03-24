-- =====================================================
-- MIGRACIÓN V2 - Parque Industrial Catamarca
-- Instrucciones: Abrir phpMyAdmin > parque_industrial > SQL > pegar y ejecutar
-- =====================================================

USE parque_industrial;

-- 1. Imágenes de empresa para carrusel en perfil público
CREATE TABLE IF NOT EXISTS imagenes_empresa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT NOT NULL,
    nombre_archivo VARCHAR(255) NOT NULL,
    titulo VARCHAR(255) NULL,
    orden INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
    INDEX idx_empresa_orden (empresa_id, orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Likes de publicaciones (tracking por IP, sin login)
CREATE TABLE IF NOT EXISTS likes_publicaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    publicacion_id INT NOT NULL,
    ip VARCHAR(45) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (publicacion_id) REFERENCES publicaciones(id) ON DELETE CASCADE,
    UNIQUE KEY uk_like (publicacion_id, ip),
    INDEX idx_publicacion (publicacion_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Solicitudes de proyecto (desde página Nosotros)
CREATE TABLE IF NOT EXISTS solicitudes_proyecto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_empresa       VARCHAR(255) NOT NULL,
    nombre_contacto      VARCHAR(255) NOT NULL,
    email                VARCHAR(255) NOT NULL,
    telefono             VARCHAR(50)  NULL,
    rubro                VARCHAR(100) NULL,
    descripcion_proyecto TEXT NOT NULL,
    superficie_requerida VARCHAR(100) NULL,
    empleados_estimados  INT NULL,
    solicita_reunion     TINYINT(1) DEFAULT 1,
    fecha_preferida_reunion DATE NULL,
    estado ENUM('pendiente','revisando','citado','aprobado','rechazado') DEFAULT 'pendiente',
    notas_ministerio     TEXT NULL,
    ip_origen            VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Nuevas claves de configuración
INSERT IGNORE INTO configuracion_sitio (clave, valor, tipo, grupo, descripcion) VALUES
-- Estadísticas públicas configurables por ministerio
('stats_visible_empresas',    '1', 'boolean', 'estadisticas', 'Mostrar total de empresas activas'),
('stats_visible_empleados',   '1', 'boolean', 'estadisticas', 'Mostrar total de empleados'),
('stats_visible_rubros',      '1', 'boolean', 'estadisticas', 'Mostrar gráfico por rubro'),
('stats_visible_ubicaciones', '1', 'boolean', 'estadisticas', 'Mostrar distribución por zona'),
('stats_visible_exportacion', '0', 'boolean', 'estadisticas', 'Mostrar datos de exportación'),
('stats_visible_energia',     '0', 'boolean', 'estadisticas', 'Mostrar consumo de energía'),
('stats_visible_carbono',     '0', 'boolean', 'estadisticas', 'Mostrar huella de carbono'),
-- Contenido editable de la página Nosotros
('nosotros_titulo',    'Parque Industrial de Catamarca', 'text', 'contenido', 'Título página Nosotros'),
('nosotros_subtitulo', 'Impulsando el desarrollo productivo de la provincia', 'text', 'contenido', 'Subtítulo página Nosotros'),
('nosotros_texto1',    'El Parque Industrial de Catamarca es un polo productivo estratégico que reúne a empresas de diversos rubros, brindando infraestructura, servicios y un entorno favorable para el crecimiento industrial de la provincia.', 'textarea', 'contenido', 'Párrafo 1 - descripción'),
('nosotros_texto2',    'Gestionado por el Ministerio de Industria, Comercio y Empleo, el parque ofrece a las empresas radicadas acceso a servicios esenciales como red eléctrica, gas natural, agua potable, conectividad y seguridad.', 'textarea', 'contenido', 'Párrafo 2 - descripción'),
('nosotros_mision',    'Nuestra misión es promover la inversión productiva, generar empleo genuino y contribuir al desarrollo sustentable de Catamarca.', 'textarea', 'contenido', 'Misión del parque'),
('contacto_inst_email',     'parqueindustrial@catamarca.gob.ar', 'text', 'contacto', 'Email institucional (Nosotros)'),
('contacto_inst_telefono',  '(0383) 4-XXXXXX', 'text', 'contacto', 'Teléfono institucional (Nosotros)'),
('contacto_inst_direccion', 'San Fernando del Valle de Catamarca, Argentina', 'text', 'contacto', 'Dirección institucional (Nosotros)'),
-- GeoJSON del perímetro del parque para el mapa de inicio
('parque_poligono_geojson', '{"type":"Polygon","coordinates":[[[-65.7882,-28.4645],[-65.7760,-28.4645],[-65.7760,-28.4760],[-65.7882,-28.4760],[-65.7882,-28.4645]]]}', 'json', 'mapa', 'GeoJSON perímetro del parque industrial');

-- 5. Banners de ejemplo (las imágenes se suben desde ministerio/banners.php)
INSERT IGNORE INTO banners (id, titulo, subtitulo, imagen, orden, activo) VALUES
(1, 'Portal Estratégico de Parques Industriales', 'Información del desarrollo industrial de la provincia de Catamarca', 'banner-default.jpg', 1, 1),
(2, 'Empresas del Parque Industrial', 'Conocé las industrias que impulsan el desarrollo de Catamarca', 'banner-default.jpg', 2, 1);
