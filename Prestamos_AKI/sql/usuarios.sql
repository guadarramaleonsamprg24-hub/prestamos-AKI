-- ======================================================================
-- usuarios.sql · Paso 9 · Tabla de usuarios que pueden entrar (RF-06).
-- Se importa en phpMyAdmin DENTRO de la base prestamos (pestaña Importar).
-- ======================================================================
USE prestamos;

CREATE TABLE IF NOT EXISTS usuarios (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(30)  NOT NULL UNIQUE,    -- UNIQUE: no se repite
    clave   VARCHAR(255) NOT NULL            -- resumen cifrado, NO la contraseña
);

-- Usuario: admin   Contraseña: admin123
-- La clave se guarda «resumida» con password_hash(); nadie puede leerla.
INSERT INTO usuarios (usuario, clave) VALUES
('admin', '$2y$10$manoNoPq8asFGaG5QFPst.HM5BcJHV88OtvgQsrW6i8ivXIA.c/EO');
