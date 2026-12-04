<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ModeloMesaAyuda extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS roles_sistema (
            id INT AUTO_INCREMENT PRIMARY KEY,
            codigo VARCHAR(30) NOT NULL UNIQUE,
            nombre VARCHAR(80) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("INSERT IGNORE INTO roles_sistema (codigo, nombre) VALUES
            ('admin', 'Administrador de Informática'),
            ('departamento', 'Área solicitante'),
            ('tecnico', 'Técnico de soporte'),
            ('sistema', 'Sistema')");

        $this->db->query("CREATE TABLE IF NOT EXISTS categorias_ticket (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(80) NOT NULL UNIQUE,
            activa TINYINT(1) NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->db->query("INSERT IGNORE INTO categorias_ticket (nombre) VALUES
            ('Impresora'), ('Red'), ('Software'), ('Hardware'), ('Accesos'), ('Otro')");

        // Conserva también categorías encontradas en datos previos, aunque no estén en el catálogo inicial.
        $this->db->query("INSERT IGNORE INTO categorias_ticket (nombre)
            SELECT DISTINCT TRIM(tipo_incidencia) FROM incidencias
            WHERE tipo_incidencia IS NOT NULL AND TRIM(tipo_incidencia) <> ''");

        if (!$this->db->fieldExists('categoria_id', 'incidencias')) {
            $this->db->query('ALTER TABLE incidencias ADD COLUMN categoria_id INT NULL AFTER tipo_incidencia');
            $this->db->query('CREATE INDEX idx_incidencias_categoria ON incidencias (categoria_id)');
            $this->db->query('ALTER TABLE incidencias ADD CONSTRAINT fk_incidencias_categoria FOREIGN KEY (categoria_id) REFERENCES categorias_ticket(id) ON UPDATE CASCADE ON DELETE SET NULL');
        }
        $this->db->query("UPDATE incidencias i
            INNER JOIN categorias_ticket c ON c.nombre = TRIM(i.tipo_incidencia)
            SET i.categoria_id = c.id WHERE i.categoria_id IS NULL");

        $this->db->query("CREATE TABLE IF NOT EXISTS historial_acciones_ticket (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Unifica en una línea de tiempo auditable los datos históricos disponibles.
        $this->db->query("INSERT INTO historial_acciones_ticket
            (incidencia_id, actor_usuario, actor_rol, accion, detalle, fecha_registro)
            SELECT i.id, d.usuario, 'departamento', 'ticket_creado', 'Ticket registrado originalmente por el área.', i.fecha_reporte
            FROM incidencias i INNER JOIN departamentos d ON d.id = i.departamento_id");
        $this->db->query("INSERT INTO historial_acciones_ticket
            (incidencia_id, actor_usuario, actor_rol, accion, detalle, fecha_registro)
            SELECT incidencia_id, usuario, rol, 'cambio_estado', CONCAT(COALESCE(estado_anterior, 'sin estado'), ' → ', estado_nuevo, IF(motivo IS NULL OR motivo = '', '', CONCAT(': ', motivo))), fecha_registro
            FROM historial_estados_incidencia");
        $this->db->query("INSERT INTO historial_acciones_ticket
            (incidencia_id, actor_usuario, actor_rol, accion, detalle, fecha_registro)
            SELECT incidencia_id, asignado_por_usuario, asignado_por_rol, 'asignacion', CONCAT('Técnico ID ', tecnico_id, IF(activo = 1, ' asignado', ' (asignación anterior)')), fecha_asignacion
            FROM asignaciones_incidencia");
        $this->db->query("INSERT INTO historial_acciones_ticket
            (incidencia_id, actor_id, actor_usuario, actor_rol, accion, detalle, fecha_registro)
            SELECT incidencia_id, autor_id, autor_usuario, autor_rol, 'mensaje', CONCAT(tipo, ': ', LEFT(mensaje, 500)), fecha_registro
            FROM mensajes_ticket");
        $this->db->query("INSERT INTO historial_acciones_ticket
            (incidencia_id, actor_usuario, actor_rol, accion, detalle, fecha_registro)
            SELECT incidencia_id, usuario_subida, 'legacy', 'adjunto', CONCAT('Se adjuntó ', nombre_original), fecha_subida
            FROM adjuntos_tickets");
        $this->db->query("INSERT INTO historial_acciones_ticket
            (incidencia_id, actor_usuario, actor_rol, accion, detalle, fecha_registro)
            SELECT incidencia_id, 'No registrado', 'legacy', 'repuesto', CONCAT('Repuesto: ', nombre_repuesto, ' (', cantidad, ')'), fecha_registro
            FROM repuestos_incidencias");
        $this->db->query("INSERT INTO historial_acciones_ticket
            (incidencia_id, actor_usuario, actor_rol, accion, detalle, fecha_registro)
            SELECT incidencia_id, 'No registrado', 'legacy', 'seguimiento', LEFT(nota, 500), fecha_registro
            FROM seguimiento_incidencias");
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS historial_acciones_ticket');
        if ($this->db->fieldExists('categoria_id', 'incidencias')) {
            $this->db->query('ALTER TABLE incidencias DROP FOREIGN KEY fk_incidencias_categoria');
            $this->db->query('DROP INDEX idx_incidencias_categoria ON incidencias');
            $this->db->query('ALTER TABLE incidencias DROP COLUMN categoria_id');
        }
        $this->db->query('DROP TABLE IF EXISTS categorias_ticket');
        $this->db->query('DROP TABLE IF EXISTS roles_sistema');
    }
}
