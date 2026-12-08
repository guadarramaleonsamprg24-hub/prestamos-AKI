<?php
// ======================================================================
// devolver.php · RF-04: marcar un préstamo como devuelto.
// No tiene pantalla propia: hace el cambio y regresa a la lista.
// ======================================================================

// ===== SECCIÓN 1 · CONFIGURACIÓN Y CONEXIÓN =====
require 'config.php';
require 'conexion.php';
require 'funciones.php';
exigir_sesion(); aki_exigir_permiso('prestamos');          // paso 9: sin sesión no se cambia nada

// ===== SECCIÓN 2 · DATOS: CAMBIAR EL ESTADO =====
// El id llega oculto desde el botón Devolver. (int) lo convierte en número
$id = (int) ($_POST['id'] ?? 0);

// UPDATE cambia un dato de una fila que YA existe.
// «AND estado = 'prestado'» impide devolver dos veces el mismo préstamo
aki_cambio_seguro($conexion, 'Devolución', 'Préstamo #'.$id.' marcado como devuelto');
$sql = $conexion->prepare(
    "UPDATE prestamos SET estado = 'devuelto' WHERE id = ? AND estado = 'prestado'"
);
$sql->execute([$id]);

// Regresar a la lista con el aviso
header('Location: lista.php?aviso=devuelto');
exit;
