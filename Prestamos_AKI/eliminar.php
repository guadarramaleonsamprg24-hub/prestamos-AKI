<?php
// ======================================================================
// eliminar.php · RF-05: eliminar un préstamo, PIDIENDO CONFIRMACIÓN.
// 1.ª vez (GET, desde el enlace): solo muestra el préstamo y pregunta.
// 2.ª vez (POST, botón «Sí, eliminar»): ahora sí lo borra.
// ======================================================================

// ===== SECCIÓN 1 · CONFIGURACIÓN Y CONEXIÓN =====
require 'config.php';
require 'conexion.php';
require 'funciones.php';
exigir_sesion(); aki_exigir_permiso('prestamos');           // sin sesión no se borra nada

// ===== SECCIÓN 2 · DATOS: BUSCAR O BORRAR =====
// El id llega en la dirección (GET) o en el botón de confirmar (POST)
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    aki_respaldo($conexion, 'eliminar-prestamo');
    aki_movimiento($conexion, 'Préstamo eliminado', 'Se eliminó el préstamo #'.$id);
    // Se confirmó: DELETE borra la fila con ese id
    $sql = $conexion->prepare('DELETE FROM prestamos WHERE id = ?');
    $sql->execute([$id]);
    // rowCount() dice cuántas filas se borraron: si fue 0, no existía
    if ($sql->rowCount() > 0) {
        header('Location: lista.php?aviso=eliminado');
    } else {
        header('Location: lista.php?aviso=noexiste');
    }
    exit;
}

// Todavía no se confirma: buscar el préstamo para mostrarlo
// v1.1: JOIN para mostrar el nombre, que ahora vive en la tabla alumnos
$sql = $conexion->prepare('SELECT p.*, a.nombre FROM prestamos p
                           JOIN alumnos a ON a.matricula = p.matricula WHERE p.id = ?');
$sql->execute([$id]);
$prestamo = $sql->fetch();   // la fila, o false si no existe
if (!$prestamo) {
    header('Location: lista.php?aviso=noexiste');
    exit;
}

// ===== SECCIÓN 3 · ENCABEZADO =====
$titulo = 'Eliminar préstamo';
require 'encabezado.php';
?>
<!-- ===== SECCIÓN 4 · CONTENIDO DE LA PÁGINA ===== -->
<h1>¿Eliminar este préstamo?</h1>
<p class="error">Esta acción no se puede deshacer.</p>
<ul>
  <li><strong>#:</strong> <?php echo e($prestamo['id']); ?></li>
  <li><strong>Material:</strong> <?php echo e($prestamo['material']); ?></li>
  <li><strong>Matrícula:</strong> <?php echo e($prestamo['matricula']); ?></li>
  <li><strong>Alumno:</strong> <?php echo e($prestamo['nombre']); ?></li>
  <li><strong>Fecha:</strong> <?php echo e($prestamo['fecha']); ?></li>
</ul>

<!-- Solo este botón borra (POST). Cancelar regresa sin tocar nada -->
<form method="post" action="eliminar.php">
  <input type="hidden" name="id" value="<?php echo e($prestamo['id']); ?>">
  <button type="submit" class="peligro">Sí, eliminar</button>
  <a href="lista.php">Cancelar</a>
</form>

<!-- ===== SECCIÓN 5 · PIE ===== -->
<?php require 'pie.php'; ?>
