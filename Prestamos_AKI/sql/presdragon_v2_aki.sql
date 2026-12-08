-- PRESTAMOS AKI 4.0 · Integración de módulos PRESDRAGON V2.0
-- Ejecutar UNA SOLA VEZ en phpMyAdmin, dentro de la base prestamos.
-- No elimina préstamos, alumnos ni usuarios existentes.
USE prestamos;

ALTER TABLE alumnos MODIFY matricula VARCHAR(20) NOT NULL;
ALTER TABLE prestamos MODIFY matricula VARCHAR(20) NOT NULL;

CREATE TABLE IF NOT EXISTS aki_detalles_prestamo (
 id_prestamo INT NOT NULL PRIMARY KEY,
 fecha_limite DATE NULL,
 INDEX idx_aki_fecha_limite (fecha_limite),
 CONSTRAINT fk_aki_detalle_prestamo FOREIGN KEY (id_prestamo) REFERENCES prestamos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO aki_detalles_prestamo(id_prestamo,fecha_limite)
SELECT id,DATE_ADD(fecha,INTERVAL 7 DAY) FROM prestamos;


ALTER TABLE alumnos ADD COLUMN especialidad VARCHAR(120) NOT NULL DEFAULT '';
ALTER TABLE alumnos ADD COLUMN turno VARCHAR(20) NOT NULL DEFAULT '';
ALTER TABLE alumnos ADD COLUMN periodo VARCHAR(20) NOT NULL DEFAULT '';

CREATE TABLE IF NOT EXISTS aki_grupos (
 id INT AUTO_INCREMENT PRIMARY KEY,
 codigo VARCHAR(20) NOT NULL UNIQUE,
 especialidad VARCHAR(120) NOT NULL,
 turno VARCHAR(20) NOT NULL,
 periodo VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS aki_inventario (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(120) NOT NULL UNIQUE,
 existencias INT NOT NULL DEFAULT 0,
 minimo INT NOT NULL DEFAULT 3,
 condicion ENUM('Bueno','Regular','Dañado','Incompleto') NOT NULL DEFAULT 'Bueno',
 creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS aki_movimientos (
 id INT AUTO_INCREMENT PRIMARY KEY,
 usuario VARCHAR(80) NOT NULL,
 accion VARCHAR(100) NOT NULL,
 detalle TEXT NOT NULL,
 creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(creado_en)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS aki_respaldos (
 id INT AUTO_INCREMENT PRIMARY KEY,
 archivo VARCHAR(255) NOT NULL,
 motivo VARCHAR(120) NOT NULL,
 creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS aki_mantenimiento (
 id INT AUTO_INCREMENT PRIMARY KEY,
 material_id INT NOT NULL,
 descripcion TEXT NOT NULL,
 estado ENUM('abierto','cerrado') NOT NULL DEFAULT 'abierto',
 creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 cerrado_en DATETIME NULL,
 FOREIGN KEY(material_id) REFERENCES aki_inventario(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS aki_usuarios_permisos (
 id INT AUTO_INCREMENT PRIMARY KEY,
 usuario_id INT NOT NULL UNIQUE,
 permisos TEXT NOT NULL,
 activo TINYINT(1) NOT NULL DEFAULT 1,
 FOREIGN KEY(usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS aki_credenciales (
 matricula VARCHAR(20) PRIMARY KEY,
 token CHAR(64) NOT NULL UNIQUE,
 creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(matricula) REFERENCES alumnos(matricula) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS aki_detalles_material (
 id INT AUTO_INCREMENT PRIMARY KEY,
 id_prestamo INT NOT NULL UNIQUE,
 material_id INT NULL,
 FOREIGN KEY(id_prestamo) REFERENCES prestamos(id) ON DELETE CASCADE,
 FOREIGN KEY(material_id) REFERENCES aki_inventario(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Importa los nombres del historial al catálogo sin inventar existencias.
INSERT IGNORE INTO aki_inventario(nombre, existencias, minimo)
SELECT DISTINCT material, 0, 3 FROM prestamos;

-- Cada alumno existente obtiene un token QR aleatorio.
INSERT IGNORE INTO aki_credenciales(matricula, token)
SELECT matricula, SHA2(CONCAT(UUID(), RAND(), matricula), 256) FROM alumnos;

-- Los usuarios existentes conservan acceso total como administrador inicial.
INSERT IGNORE INTO aki_usuarios_permisos(usuario_id, permisos, activo)
SELECT id, IF(id=(SELECT MIN(id) FROM usuarios), '["*"]', '["prestamos","inventario","reportes","usuarios","mantenimiento"]'), 1 FROM usuarios;

INSERT INTO aki_movimientos(usuario, accion, detalle)
VALUES('Sistema','Migración PRESDRAGON V2','Se habilitaron inventario, QR, bitácora, respaldos, mantenimiento y permisos.');

INSERT IGNORE INTO aki_grupos(codigo,especialidad,turno,periodo) VALUES
('1AM ARH','Administración de Recursos Humanos','Matutino','Ago - Dic'),
('3AM ARH','Administración de Recursos Humanos','Matutino','Ago - Dic'),
('5AM ARH','Administración de Recursos Humanos','Matutino','Ago - Dic'),
('2AM ARH','Administración de Recursos Humanos','Matutino','Feb - Jul'),
('4AM ARH','Administración de Recursos Humanos','Matutino','Feb - Jul'),
('6AM ARH','Administración de Recursos Humanos','Matutino','Feb - Jul'),
('1AV ARH','Administración de Recursos Humanos','Vespertino','Ago - Dic'),
('3AV ARH','Administración de Recursos Humanos','Vespertino','Ago - Dic'),
('5AV ARH','Administración de Recursos Humanos','Vespertino','Ago - Dic'),
('2AV ARH','Administración de Recursos Humanos','Vespertino','Feb - Jul'),
('4AV ARH','Administración de Recursos Humanos','Vespertino','Feb - Jul'),
('6AV ARH','Administración de Recursos Humanos','Vespertino','Feb - Jul'),
('1AM CIA','Comercio Internacional y Aduanas','Matutino','Ago - Dic'),
('3AM CIA','Comercio Internacional y Aduanas','Matutino','Ago - Dic'),
('5AM CIA','Comercio Internacional y Aduanas','Matutino','Ago - Dic'),
('2AM CIA','Comercio Internacional y Aduanas','Matutino','Feb - Jul'),
('4AM CIA','Comercio Internacional y Aduanas','Matutino','Feb - Jul'),
('6AM CIA','Comercio Internacional y Aduanas','Matutino','Feb - Jul'),
('1AV CIA','Comercio Internacional y Aduanas','Vespertino','Ago - Dic'),
('3AV CIA','Comercio Internacional y Aduanas','Vespertino','Ago - Dic'),
('5AV CIA','Comercio Internacional y Aduanas','Vespertino','Ago - Dic'),
('2AV CIA','Comercio Internacional y Aduanas','Vespertino','Feb - Jul'),
('4AV CIA','Comercio Internacional y Aduanas','Vespertino','Feb - Jul'),
('6AV CIA','Comercio Internacional y Aduanas','Vespertino','Feb - Jul'),
('1AM CNT','Contabilidad','Matutino','Ago - Dic'),
('3AM CNT','Contabilidad','Matutino','Ago - Dic'),
('5AM CNT','Contabilidad','Matutino','Ago - Dic'),
('2AM CNT','Contabilidad','Matutino','Feb - Jul'),
('4AM CNT','Contabilidad','Matutino','Feb - Jul'),
('6AM CNT','Contabilidad','Matutino','Feb - Jul'),
('1AV CNT','Contabilidad','Vespertino','Ago - Dic'),
('3AV CNT','Contabilidad','Vespertino','Ago - Dic'),
('5AV CNT','Contabilidad','Vespertino','Ago - Dic'),
('2AV CNT','Contabilidad','Vespertino','Feb - Jul'),
('4AV CNT','Contabilidad','Vespertino','Feb - Jul'),
('6AV CNT','Contabilidad','Vespertino','Feb - Jul'),
('1AM ELM','Electromecánica','Matutino','Ago - Dic'),
('3AM ELM','Electromecánica','Matutino','Ago - Dic'),
('5AM ELM','Electromecánica','Matutino','Ago - Dic'),
('2AM ELM','Electromecánica','Matutino','Feb - Jul'),
('4AM ELM','Electromecánica','Matutino','Feb - Jul'),
('6AM ELM','Electromecánica','Matutino','Feb - Jul'),
('1AV ELM','Electromecánica','Vespertino','Ago - Dic'),
('3AV ELM','Electromecánica','Vespertino','Ago - Dic'),
('5AV ELM','Electromecánica','Vespertino','Ago - Dic'),
('2AV ELM','Electromecánica','Vespertino','Feb - Jul'),
('4AV ELM','Electromecánica','Vespertino','Feb - Jul'),
('6AV ELM','Electromecánica','Vespertino','Feb - Jul'),
('1AM LOG','Logística','Matutino','Ago - Dic'),
('3AM LOG','Logística','Matutino','Ago - Dic'),
('5AM LOG','Logística','Matutino','Ago - Dic'),
('2AM LOG','Logística','Matutino','Feb - Jul'),
('4AM LOG','Logística','Matutino','Feb - Jul'),
('6AM LOG','Logística','Matutino','Feb - Jul'),
('1AV LOG','Logística','Vespertino','Ago - Dic'),
('3AV LOG','Logística','Vespertino','Ago - Dic'),
('5AV LOG','Logística','Vespertino','Ago - Dic'),
('2AV LOG','Logística','Vespertino','Feb - Jul'),
('4AV LOG','Logística','Vespertino','Feb - Jul'),
('6AV LOG','Logística','Vespertino','Feb - Jul'),
('1AM OFI','Ofimática','Matutino','Ago - Dic'),
('3AM OFI','Ofimática','Matutino','Ago - Dic'),
('5AM OFI','Ofimática','Matutino','Ago - Dic'),
('2AM OFI','Ofimática','Matutino','Feb - Jul'),
('4AM OFI','Ofimática','Matutino','Feb - Jul'),
('6AM OFI','Ofimática','Matutino','Feb - Jul'),
('1AV OFI','Ofimática','Vespertino','Ago - Dic'),
('3AV OFI','Ofimática','Vespertino','Ago - Dic'),
('5AV OFI','Ofimática','Vespertino','Ago - Dic'),
('2AV OFI','Ofimática','Vespertino','Feb - Jul'),
('4AV OFI','Ofimática','Vespertino','Feb - Jul'),
('6AV OFI','Ofimática','Vespertino','Feb - Jul'),
('1AM PRI','Producción Industrial','Matutino','Ago - Dic'),
('3AM PRI','Producción Industrial','Matutino','Ago - Dic'),
('5AM PRI','Producción Industrial','Matutino','Ago - Dic'),
('2AM PRI','Producción Industrial','Matutino','Feb - Jul'),
('4AM PRI','Producción Industrial','Matutino','Feb - Jul'),
('6AM PRI','Producción Industrial','Matutino','Feb - Jul'),
('1AV PRI','Producción Industrial','Vespertino','Ago - Dic'),
('3AV PRI','Producción Industrial','Vespertino','Ago - Dic'),
('5AV PRI','Producción Industrial','Vespertino','Ago - Dic'),
('2AV PRI','Producción Industrial','Vespertino','Feb - Jul'),
('4AV PRI','Producción Industrial','Vespertino','Feb - Jul'),
('6AV PRI','Producción Industrial','Vespertino','Feb - Jul'),
('1AM PRG','Programación','Matutino','Ago - Dic'),
('3AM PRG','Programación','Matutino','Ago - Dic'),
('5AM PRG','Programación','Matutino','Ago - Dic'),
('2AM PRG','Programación','Matutino','Feb - Jul'),
('4AM PRG','Programación','Matutino','Feb - Jul'),
('6AM PRG','Programación','Matutino','Feb - Jul'),
('1AV PRG','Programación','Vespertino','Ago - Dic'),
('3AV PRG','Programación','Vespertino','Ago - Dic'),
('5AV PRG','Programación','Vespertino','Ago - Dic'),
('2AV PRG','Programación','Vespertino','Feb - Jul'),
('4AV PRG','Programación','Vespertino','Feb - Jul'),
('6AV PRG','Programación','Vespertino','Feb - Jul');
