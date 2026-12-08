<?php
// ======================================================================
// config.php · La configuración de la aplicación en UN solo lugar.
// Paso 3 · 10/09 · Actividad 4
// Cambia: la versión sube a 0.3 y se agregan los datos de conexión
// a la base de datos (sección 4).
// ======================================================================

// ---------- 1. CONSTANTES DE LA APLICACIÓN ----------
define('APP_NOMBRE',  'PRÉSTAMOS AKI');
define('APP_VERSION', '4.1.1');                   // antes 1.0 · mantenimiento: matrícula
define('APP_ENTORNO', 'desarrollo');            // carpeta prestamos-dev; en prestamos: 'produccion'

// ---------- 2. REGISTRO DE ERRORES (igual que en el paso 2) ----------
// En producción el usuario NO ve los errores;
// se guardan en logs/errores.log para que el equipo los revise.
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/logs/errores.log');

// ---------- 3. MOSTRAR U OCULTAR ERRORES ----------
if (APP_ENTORNO == 'produccion') {
    ini_set('display_errors', '0');
} else {
    ini_set('display_errors', '1');
}

// ---------- 4. PARÁMETROS DE CONEXIÓN (NUEVO) ----------
// Son los de XAMPP recién instalado. En un servidor real cambian,
// y por eso viven aquí: solo se corrigen en ESTE archivo.
define('DB_HOST',    '127.0.0.1');   // dónde está MySQL (esta misma PC)
define('DB_NOMBRE',  'prestamos');   // la base que crea sql/estructura.sql
define('DB_USUARIO', 'root');        // usuario de MySQL en XAMPP
define('DB_CLAVE',   '');            // en XAMPP root no tiene contraseña

// ---------- 5. SESIÓN (paso 9) ----------
// La sesión permite que el servidor RECUERDE quién entró, de una página a otra.
// Debe iniciarse antes de que la página escriba cualquier cosa.
session_start();
