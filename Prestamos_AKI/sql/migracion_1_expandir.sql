-- ======================================================================
-- migracion_1_expandir.sql · Mantenimiento v1.1 · Primera parte.
-- ANTES de importarlo: RESPALDA la base (phpMyAdmin → prestamos → Exportar).
-- No borra nada: agrega la columna matricula y la llena. La versión 1.0
-- de producción sigue funcionando mientras terminamos los cambios.
-- ======================================================================
USE prestamos;

-- 1. Columna nueva, vacía por ahora (NULL), justo después de material
ALTER TABLE prestamos ADD COLUMN matricula CHAR(14) NULL AFTER material;

-- 2. Llenarla: a cada préstamo se le busca su alumno POR NOMBRE.
--    JOIN une las dos tablas donde el nombre es igual.
UPDATE prestamos p
JOIN alumnos a ON a.nombre = p.alumno
SET p.matricula = a.matricula;

-- 3. alumno y grupo dejan de ser obligatorios: se retiran en la segunda parte
ALTER TABLE prestamos MODIFY alumno VARCHAR(80) NULL, MODIFY grupo VARCHAR(10) NULL;
