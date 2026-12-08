<?php
// ======================================================================
// conexion.php · Abre la conexión con la base de datos.
// Las páginas que usan datos lo cargan con: require 'conexion.php';
// Conceptos nuevos: PDO y try / catch.
// ======================================================================

// require_once carga config.php solo si NO se cargó antes.
// (index.php ya lo cargó; sin _once se definirían dos veces las constantes).
require_once 'config.php';

// try / catch: "INTENTA esto; si algo sale mal, ATRAPA el error".
// Sin try/catch, un fallo de conexión mostraría un mensaje feo
// con el usuario y la ruta del servidor.
try {
    // PDO es la herramienta de PHP para hablar con bases de datos.
    // new PDO(dsn, usuario, clave) abre la conexión y la guarda en $conexion.
    // El dsn dice: tipo de base (mysql), servidor, nombre de la base
    // y juego de caracteres (utf8mb4 = acentos y ñ correctos).
    $conexion = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NOMBRE . ';charset=utf8mb4',
        DB_USUARIO,
        DB_CLAVE
    );

    // Si una consulta falla, que avise con un error (excepción)
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Cada fila llega como arreglo con el nombre de la columna: $fila['material']
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Llegamos aquí SOLO si falló la conexión. $e trae el detalle.
    // 1) El detalle técnico va al registro (logs/errores.log)...
    error_log('Sin conexión a la base de datos: ' . $e->getMessage());
    // 2) ...y al usuario solo le damos un aviso claro. exit detiene la página.
    exit('No se pudo conectar con la base de datos. Revisa los parámetros de config.php.');
}
