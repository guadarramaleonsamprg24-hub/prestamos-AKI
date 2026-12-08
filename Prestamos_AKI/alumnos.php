<?php
// ======================================================================
// alumnos.php · RF-07: registrar alumnos con su matrícula (v1.1).
// Cada alumno se da de alta UNA vez; después sus préstamos solo llevan
// la matrícula y el nombre se toma de aquí.
// ======================================================================

// ===== SECCIÓN 1 · CONFIGURACIÓN Y CONEXIÓN =====
require 'config.php';
require 'conexion.php';
require 'funciones.php';   // e(), exigir_sesion() y matricula_valida()
exigir_sesion(); aki_exigir_permiso('prestamos');

// ===== SECCIÓN 2 · DATOS: REGISTRAR Y LISTAR =====
$matricula = '';
$nombre    = '';
$grupo     = '';
$errores   = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $matricula = trim($_POST['matricula'] ?? '');
    $nombre    = trim($_POST['nombre'] ?? '');
    $grupo     = trim($_POST['grupo'] ?? '');

    // Reglas de la pantalla Requerimientos
    if ($matricula == '') {
        $errores[] = 'La matrícula es obligatoria.';
    } elseif (!matricula_valida($matricula)) {
        $errores[] = 'La matrícula debe tener exactamente 14 dígitos.';
    } else {
        // ¿Ya existe? COUNT(*) dice cuántos alumnos tienen esa matrícula
        $sql = $conexion->prepare('SELECT COUNT(*) FROM alumnos WHERE matricula = ?');
        $sql->execute([$matricula]);
        if ($sql->fetchColumn() > 0) {
            $errores[] = 'Ya existe un alumno con esa matrícula.';
        }
    }
    if ($nombre == '') {
        $errores[] = 'El nombre es obligatorio.';
    } elseif (mb_strlen($nombre) > 80) {
        $errores[] = 'El nombre no debe pasar de 80 caracteres.';
    }
    if ($grupo == '') {
        $errores[] = 'El grupo es obligatorio.';
    } elseif (mb_strlen($grupo) > 10) {
        $errores[] = 'El grupo no debe pasar de 10 caracteres.';
    }

    if (count($errores) == 0) {
        aki_respaldo($conexion, 'alta-alumno');
        $sql = $conexion->prepare('INSERT INTO alumnos (matricula, nombre, grupo) VALUES (?, ?, ?)');
        $sql->execute([$matricula, $nombre, $grupo]);
        $token=bin2hex(random_bytes(32));
        $qr=$conexion->prepare('INSERT IGNORE INTO aki_credenciales(matricula,token) VALUES(?,?)');$qr->execute([$matricula,$token]);
        aki_movimiento($conexion,'Alumno registrado',"$nombre · $grupo · $matricula");
        header('Location: alumnos.php?aviso=registrado');
        exit;
    }
}

// La lista: cada alumno con cuántos préstamos tiene.
// LEFT JOIN conserva también a los alumnos que todavía no tienen préstamos (0).
$alumnos = $conexion->query(
    'SELECT a.matricula, a.nombre, a.grupo, COUNT(p.id) AS total
     FROM alumnos a LEFT JOIN prestamos p ON p.matricula = a.matricula
     GROUP BY a.matricula, a.nombre, a.grupo
     ORDER BY a.nombre'
)->fetchAll();
$aviso = $_GET['aviso'] ?? '';

// ===== SECCIÓN 3 · ENCABEZADO =====
$titulo = 'Alumnos';
require 'encabezado.php';
?>
<!-- ===== SECCIÓN 4 · CONTENIDO DE LA PÁGINA ===== -->
<h1>Alumnos</h1>

<?php if ($aviso == 'registrado') { ?>
  <p class="ok">Alumno registrado.</p>
<?php } ?>

<?php if (count($errores) > 0) { ?>
  <div class="error">
    <p>No se guardó. Revisa lo siguiente:</p>
    <ul>
      <?php foreach ($errores as $error) { ?>
        <li><?php echo e($error); ?></li>
      <?php } ?>
    </ul>
  </div>
<?php } ?>

<h2>Registrar alumno</h2>
<form method="post" action="alumnos.php" class="formulario">
  <label>Matrícula (14 dígitos)
    <input type="text" name="matricula" inputmode="numeric" value="<?php echo e($matricula); ?>">
  </label>
  <label>Nombre
    <input type="text" name="nombre" value="<?php echo e($nombre); ?>">
  </label>
  <label>Grupo
    <input type="text" name="grupo" value="<?php echo e($grupo); ?>">
  </label>
  <button type="submit">Registrar alumno</button>
</form>

<h2>Alumnos registrados</h2>
<p><?php echo count($alumnos); ?> alumno(s).</p>
<div class="tabla">
<table>
  <tr><th>Matrícula</th><th>Nombre</th><th>Grupo</th><th>Préstamos</th></tr>
  <?php foreach ($alumnos as $a) { ?>
  <tr>
    <td><?php echo e($a['matricula']); ?></td>
    <td><?php echo e($a['nombre']); ?></td>
    <td><?php echo e($a['grupo']); ?></td>
    <!-- El enlace busca en la lista por matrícula (búsqueda exacta) -->
    <td><a href="lista.php?busca=<?php echo e($a['matricula']); ?>"><?php echo e($a['total']); ?> · ver</a></td>
  </tr>
  <?php } ?>
</table>
</div>

<!-- ===== SECCIÓN 5 · PIE ===== -->
<?php require 'pie.php'; ?>
