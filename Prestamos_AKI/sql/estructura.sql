-- ======================================================================
-- estructura.sql · Crea la base de datos y la tabla de préstamos.
-- Se ejecuta una vez en phpMyAdmin: pestaña Importar, o se pega en la pestaña SQL.
-- En SQL los comentarios empiezan con dos guiones.
-- ======================================================================

SET NAMES utf8mb4;   -- los acentos se guardan bien

-- Crea la base "prestamos" (si ya existe, no hace nada)
CREATE DATABASE IF NOT EXISTS prestamos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE prestamos;       -- a partir de aquí se trabaja dentro de esa base

-- Una TABLA es como una hoja de cálculo: columnas fijas, una fila por préstamo
CREATE TABLE IF NOT EXISTS prestamos (
    id       INT AUTO_INCREMENT PRIMARY KEY,         -- número único; MySQL lo pone solo
    material VARCHAR(80) NOT NULL,                   -- texto de hasta 80 letras, obligatorio
    alumno   VARCHAR(80) NOT NULL,
    grupo    VARCHAR(10) NOT NULL,
    fecha    DATE        NOT NULL,                   -- formato AAAA-MM-DD
    estado   VARCHAR(10) NOT NULL DEFAULT 'prestado' -- si no se indica, queda 'prestado'
);

-- Cinco préstamos de ejemplo, para que la aplicación tenga algo que mostrar
INSERT INTO prestamos (material, alumno, grupo, fecha, estado) VALUES
('Proyector Epson',  'Ana Martínez',   '5AM PRG', '2026-09-07', 'devuelto'),
('Cable HDMI',       'Luis Hernández', '5AM PRG', '2026-09-08', 'prestado'),
('Laptop Dell 03',   'Rosa Domínguez', '5AM PRG', '2026-09-10', 'prestado'),
('Bocina Bluetooth', 'Ana Martínez',   '5AM PRG', '2026-09-11', 'prestado'),
('Proyector BenQ',   'Diego Ramírez',  '5AM PRG', '2026-09-14', 'prestado');
