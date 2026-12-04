CREATE DATABASE municipalidad_incidencias_db;

USE municipalidad_incidencias_db;

CREATE TABLE roles_sistema (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL UNIQUE,
    nombre VARCHAR(80) NOT NULL
);

INSERT INTO roles_sistema (codigo, nombre) VALUES
('admin', 'Administrador de Informática'),
('departamento', 'Área solicitante'),
('tecnico', 'Técnico de soporte'),
('sistema', 'Sistema');

CREATE TABLE categorias_ticket (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE,
    activa TINYINT(1) NOT NULL DEFAULT 1
);

INSERT INTO categorias_ticket (nombre) VALUES
('Impresora'), ('Red'), ('Software'), ('Hardware'), ('Accesos'), ('Otro');

CREATE TABLE administradores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    nombre_area VARCHAR(100) NOT NULL
);

INSERT INTO administradores (usuario, password, nombre_area) VALUES
('informatica', '12345', 'Departamento de Informática');

CREATE TABLE tecnicos_soporte (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(120) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    correo VARCHAR(150) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en DATETIME NOT NULL,
    actualizado_en DATETIME NULL
);

CREATE TABLE departamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    nombre_departamento VARCHAR(100) NOT NULL
);

INSERT INTO departamentos (usuario, password, nombre_departamento) VALUES
('rentas', 'ren101', 'Gerencia de Rentas'),
('obras', 'obr202', 'Gerencia de Obras Públicas'),
('registro_civil', 'rc303', 'Registro Civil'),
('tesoreria', 'tes404', 'Tesorería'),
('contabilidad', 'con505', 'Contabilidad'),
('logistica', 'log606', 'Logística y Abastecimiento'),
('seguridad_ciudadana', 'seg707', 'Seguridad Ciudadana'),
('desarrollo_social', 'des808', 'Desarrollo Social'),
('medio_ambiente', 'med909', 'Medio Ambiente'),
('secretaria_general', 'sec010', 'Secretaría General');

CREATE TABLE incidencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    departamento_id INT NOT NULL,
    equipo_inventario_id INT NULL,
    asunto VARCHAR(150) NOT NULL,
    equipo_o_recurso VARCHAR(150) NULL,
    tipo_incidencia VARCHAR(50) NOT NULL,
    categoria_id INT NULL,
    descripcion TEXT NOT NULL,
    urgencia ENUM('baja', 'normal', 'alta', 'critica') NOT NULL DEFAULT 'normal',
    impacto ENUM('personal', 'area', 'varias_areas', 'servicio_municipal') NOT NULL DEFAULT 'area',
    prioridad ENUM('sin_asignar', 'baja', 'media', 'alta', 'critica') DEFAULT 'sin_asignar',
    estado ENUM('nuevo', 'en_revision', 'asignado', 'en_atencion', 'esperando_respuesta', 'resuelto', 'cerrado', 'cancelado') DEFAULT 'nuevo',
    solucion TEXT,
    fecha_reporte DATETIME NOT NULL,
    fecha_resolucion DATETIME NULL,
    fecha_finalizacion DATETIME,
    INDEX idx_incidencias_categoria (categoria_id),
    INDEX idx_incidencias_equipo (equipo_inventario_id),
    CONSTRAINT fk_incidencias_categoria FOREIGN KEY (categoria_id) REFERENCES categorias_ticket(id) ON UPDATE CASCADE ON DELETE SET NULL
);

CREATE TABLE adjuntos_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incidencia_id INT NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    ruta VARCHAR(255) NOT NULL,
    tipo_mime VARCHAR(100) NOT NULL,
    tamano_bytes BIGINT UNSIGNED NOT NULL,
    usuario_subida VARCHAR(100) NOT NULL,
    fecha_subida DATETIME NOT NULL,
    INDEX idx_adjuntos_incidencia (incidencia_id)
);

CREATE TABLE asignaciones_incidencia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incidencia_id INT NOT NULL,
    tecnico_id INT NOT NULL,
    asignado_por_usuario VARCHAR(100) NOT NULL,
    asignado_por_rol VARCHAR(30) NOT NULL,
    fecha_asignacion DATETIME NOT NULL,
    fecha_fin DATETIME NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_asignaciones_ticket_activo (incidencia_id, activo),
    INDEX idx_asignaciones_tecnico_activo (tecnico_id, activo)
);

CREATE TABLE historial_estados_incidencia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incidencia_id INT NOT NULL,
    estado_anterior VARCHAR(30),
    estado_nuevo VARCHAR(30) NOT NULL,
    usuario VARCHAR(100) NOT NULL,
    rol VARCHAR(30) NOT NULL,
    motivo TEXT,
    fecha_registro DATETIME NOT NULL,
    INDEX idx_historial_incidencia (incidencia_id)
);


CREATE TABLE seguimiento_incidencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incidencia_id INT NOT NULL,
    nota TEXT NOT NULL,
    fecha_registro DATETIME NOT NULL
);

CREATE TABLE mensajes_ticket (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incidencia_id INT NOT NULL,
    autor_id INT NULL,
    autor_usuario VARCHAR(100) NOT NULL,
    autor_rol VARCHAR(30) NOT NULL,
    tipo ENUM('comentario', 'solicitud_informacion', 'respuesta', 'nota_interna') NOT NULL,
    visibilidad ENUM('publica', 'interna') NOT NULL DEFAULT 'publica',
    mensaje TEXT NOT NULL,
    fecha_registro DATETIME NOT NULL,
    INDEX idx_mensajes_ticket_fecha (incidencia_id, fecha_registro)
);

CREATE TABLE historial_acciones_ticket (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    incidencia_id INT NOT NULL,
    actor_id INT NULL,
    actor_usuario VARCHAR(120) NOT NULL,
    actor_rol VARCHAR(30) NOT NULL,
    accion VARCHAR(40) NOT NULL,
    detalle TEXT NULL,
    fecha_registro DATETIME NOT NULL,
    INDEX idx_acciones_ticket_fecha (incidencia_id, fecha_registro),
    INDEX idx_acciones_actor (actor_rol, actor_usuario)
);

CREATE TABLE notificaciones_ticket (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    incidencia_id INT NOT NULL,
    destinatario_rol VARCHAR(30) NOT NULL,
    destinatario_id INT NOT NULL,
    destinatario_usuario VARCHAR(50) NOT NULL,
    tipo VARCHAR(40) NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    mensaje VARCHAR(500) NOT NULL,
    fecha_registro DATETIME NOT NULL,
    fecha_leida DATETIME NULL,
    INDEX idx_notificaciones_destino (destinatario_rol, destinatario_id, fecha_leida, fecha_registro),
    INDEX idx_notificaciones_ticket (incidencia_id, fecha_registro)
);

CREATE TABLE equipos_inventario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    departamento_id INT NOT NULL,
    codigo_patrimonial VARCHAR(50) NOT NULL,
    nombre_equipo VARCHAR(100) NOT NULL,
    tipo_equipo VARCHAR(50) NOT NULL,
    estado_equipo ENUM('operativo', 'en_reparacion', 'fuera_de_servicio') DEFAULT 'operativo',
    fecha_registro DATETIME NOT NULL
);

CREATE TABLE repuestos_incidencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incidencia_id INT NOT NULL,
    nombre_repuesto VARCHAR(100) NOT NULL,
    cantidad INT NOT NULL,
    observacion TEXT,
    fecha_registro DATETIME NOT NULL
);
