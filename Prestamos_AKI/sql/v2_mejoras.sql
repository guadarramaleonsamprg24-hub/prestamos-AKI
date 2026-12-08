-- PRÉSTAMOS AKI 2.0: ejecutar UNA SOLA VEZ en phpMyAdmin dentro de la base prestamos.
-- No elimina ni modifica las tablas originales. Crea una tabla complementaria para fechas límite.
USE prestamos;
CREATE TABLE IF NOT EXISTS aki_detalles_prestamo (
  id_prestamo INT NOT NULL PRIMARY KEY,
  fecha_limite DATE NULL,
  INDEX idx_aki_fecha_limite (fecha_limite),
  CONSTRAINT fk_aki_detalle_prestamo FOREIGN KEY (id_prestamo) REFERENCES prestamos(id) ON DELETE CASCADE
);
-- A los préstamos existentes se les asigna una fecha límite de 7 días después de la fecha de registro.
INSERT IGNORE INTO aki_detalles_prestamo (id_prestamo, fecha_limite)
SELECT id, DATE_ADD(fecha, INTERVAL 7 DAY) FROM prestamos;
