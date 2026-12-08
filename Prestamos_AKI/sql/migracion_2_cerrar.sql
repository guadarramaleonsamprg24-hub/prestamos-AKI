-- ======================================================================
-- migracion_2_cerrar.sql · Mantenimiento v1.1 · Segunda parte (la última).
-- Solo se importa cuando:
--   a) la revisión  SELECT … WHERE matricula IS NULL  sale VACÍA, y
--   b) desarrollo Y producción ya tienen la versión 1.1 de las páginas.
-- ======================================================================
USE prestamos;

-- 1. La matrícula ya es obligatoria en cada préstamo
ALTER TABLE prestamos MODIFY matricula CHAR(14) NOT NULL;

-- 2. Llave foránea: solo se aceptan matrículas que EXISTAN en alumnos.
--    MySQL crea además un ÍNDICE: buscar por matrícula es rápido aunque haya miles.
ALTER TABLE prestamos
  ADD CONSTRAINT fk_prestamo_alumno FOREIGN KEY (matricula) REFERENCES alumnos (matricula);

-- 3. El nombre y el grupo ya viven en alumnos: se retiran de prestamos
ALTER TABLE prestamos DROP COLUMN alumno, DROP COLUMN grupo;
