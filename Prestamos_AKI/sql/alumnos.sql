-- ======================================================================
-- alumnos.sql · Mantenimiento v1.1 · La tabla de alumnos (RF-07).
-- Cada alumno se registra UNA sola vez, con su matrícula de 14 dígitos.
-- Se importa en phpMyAdmin DENTRO de la base prestamos (pestaña Importar).
-- Las matrículas de este archivo son FICTICIAS, solo para las prácticas.
-- ======================================================================
USE prestamos;

CREATE TABLE IF NOT EXISTS alumnos (
    matricula CHAR(14)    NOT NULL PRIMARY KEY,  -- PRIMARY KEY: no se repite y tiene índice
    nombre    VARCHAR(80) NOT NULL,
    grupo     VARCHAR(10) NOT NULL               -- el grupo ACTUAL; cambia cada semestre
);
-- ¿Por qué CHAR(14) y no INT? Una matrícula puede empezar con 0, no se suma
-- ni se resta, y 14 dígitos no caben en un INT. Es un TEXTO hecho de números.

INSERT INTO alumnos (matricula, nombre, grupo) VALUES
('24313061200101', 'Ana Martínez',    '5AM PRG'),
('24313061200102', 'Luis Hernández',  '5AM PRG'),
('24313061200103', 'Rosa Domínguez',  '5AM PRG'),
('24313061200104', 'Diego Ramírez',   '5AM PRG'),
('24313061200105', 'Mariana López',   '5AM PRG'),
('24313061200106', 'Itzel Hernández', '5AM PRG'),
('24313061200107', 'Karla Sánchez',   '5AM PRG'),
('24313061200108', 'Paola Cruz',      '5AM PRG');
