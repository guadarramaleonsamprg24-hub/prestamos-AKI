<?php
// ======================================================================
// salir.php · Cierra la sesión y regresa a la pantalla de acceso.
// ======================================================================

// ===== SECCIÓN 1 · CONFIGURACIÓN =====
require 'config.php';      // inicia la sesión para poder cerrarla

// ===== SECCIÓN 2 · DATOS: CERRAR LA SESIÓN =====
session_destroy();         // el servidor «olvida» quién había entrado
header('Location: login.php');
exit;
