<?php
// ======================================================================
// lista.php · RF-02 la lista, RF-03 búsqueda, RF-04 Devolver, RF-05 Eliminar.
// v1.1 · RF-07: cada préstamo se une con su alumno (JOIN) y se busca por matrícula.
// ======================================================================

// ===== SECCIÓN 1 · CONFIGURACIÓN Y CONEXIÓN =====
require 'config.php';
require 'conexion.php';   // crea $conexion
require 'funciones.php';  // e() y exigir_sesion()
exigir_sesion(); aki_exigir_permiso('prestamos');          // paso 9: sin sesión, a la pantalla de acceso

// ===== SECCIÓN 2 · DATOS: LA CONSULTA =====
// Paso 8: lo que se escribe en el buscador llega en la dirección (GET)
$busca = trim($_GET['busca'] ?? '');
$filtro = trim($_GET['estado'] ?? '');
$grupoFiltro = trim($_GET['grupo'] ?? '');
// v1.1: JOIN une cada préstamo (p) con su alumno (a) donde la matrícula es igual.
//       El nombre y el grupo ahora vienen de la tabla alumnos.
$sql = 'SELECT p.*, a.nombre, a.grupo, d.fecha_limite
        FROM prestamos p JOIN alumnos a ON a.matricula = p.matricula
        LEFT JOIN aki_detalles_prestamo d ON d.id_prestamo = p.id';
$where = [];
$params = [];
if ($busca !== '') {
    if (matricula_valida($busca)) {
        $where[] = 'p.matricula = ?'; $params[] = $busca;
    } else {
        $where[] = '(p.material LIKE ? OR a.nombre LIKE ? OR p.matricula LIKE ?)';
        $params[] = '%' . $busca . '%'; $params[] = '%' . $busca . '%'; $params[] = '%' . $busca . '%';
    }
}
if ($grupoFiltro !== '') { $where[] = 'a.grupo = ?'; $params[] = $grupoFiltro; }
if ($filtro === 'prestado' || $filtro === 'devuelto') { $where[] = 'p.estado = ?'; $params[] = $filtro; }
if ($filtro === 'vencido') { $where[] = "p.estado = 'prestado' AND d.fecha_limite < CURDATE()"; }
$sqlFinal = $sql . (count($where) ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.id DESC';
$consulta = $conexion->prepare($sqlFinal);
$consulta->execute($params);
$prestamos = $consulta->fetchAll();
$gruposFiltro = $conexion->query('SELECT DISTINCT grupo FROM alumnos ORDER BY grupo')->fetchAll(PDO::FETCH_COLUMN);

// Paso 8: cuántos préstamos lleva cada alumno, en UNA sola consulta agrupada.
// v1.1: se agrupa por MATRÍCULA (dos alumnos pueden llamarse igual).
// Queda un arreglo clave => valor:  '24313061200101' => 2, ...
$por_alumno = [];
$resumen = $conexion->query('SELECT matricula, COUNT(*) AS total FROM prestamos GROUP BY matricula');
foreach ($resumen as $fila) {
    $por_alumno[$fila['matricula']] = $fila['total'];
}

// Paso 7: avisos que llegan en la dirección (?aviso=...).
// Solo se muestra un aviso si su clave está en ESTE arreglo.
$avisos = [
    'registrado' => 'Préstamo registrado.',
    'devuelto'   => 'Préstamo marcado como devuelto.',   // paso 8
    'eliminado'  => 'Préstamo eliminado.',              // paso 9
    'noexiste'   => 'Ese préstamo no existe.',          // paso 9
];
$aviso = $_GET['aviso'] ?? '';

// ===== SECCIÓN 3 · ENCABEZADO =====
$titulo = 'Préstamos';
require 'encabezado.php';
?>
<!-- ===== SECCIÓN 4 · CONTENIDO DE LA PÁGINA ===== -->
<h1>Préstamos</h1>

<?php if (isset($avisos[$aviso])) { ?>
  <p class="ok"><?php echo $avisos[$aviso]; ?></p>
<?php } ?>

<!-- Paso 8: buscador. method="get" pone lo escrito en la dirección -->
<form method="get" action="lista.php" class="buscador">
  <input type="search" name="busca" placeholder="Material, alumno o matrícula" value="<?php echo e($busca); ?>">
  <select name="grupo"><option value="">Todos los grupos</option><?php foreach($gruposFiltro as $g){?><option value="<?php echo e($g);?>" <?php echo $grupoFiltro===$g?'selected':'';?>><?php echo e($g);?></option><?php }?></select>
  <select name="estado"><option value="">Todos los estados</option><option value="prestado" <?php echo $filtro==='prestado'?'selected':''; ?>>Prestados</option><option value="devuelto" <?php echo $filtro==='devuelto'?'selected':''; ?>>Devueltos</option><option value="vencido" <?php echo $filtro==='vencido'?'selected':''; ?>>Vencidos</option></select>
  <button type="submit">Buscar</button>
</form>

<!-- count() cuenta cuántos elementos tiene el arreglo -->
<p><?php echo count($prestamos); ?> resultado(s).</p>

<?php if (count($prestamos) == 0) { ?>
  <p class="nota">No hay préstamos que mostrar.</p>
<?php } else { ?>
<div class="tabla">   <!-- caja que se desliza en el celular -->
<table>
  <tr>
    <th>#</th><th>Material</th><th>Matrícula</th><th>Alumno</th><th>Préstamos del alumno</th>
    <th>Grupo</th><th>Fecha</th><th>Fecha límite</th><th>Estado</th><th>Acciones</th>
  </tr>
  <?php foreach ($prestamos as $p) { ?>   <!-- una vuelta por préstamo -->
  <tr>
    <td><?php echo e($p['id']); ?></td>
    <td><?php echo e($p['material']); ?></td>
    <td><?php echo e($p['matricula']); ?></td>
    <td><?php echo e($p['nombre']); ?></td>
    <td><?php echo e($por_alumno[$p['matricula']]); ?></td>
    <td><?php echo e($p['grupo']); ?></td>
    <td><?php echo e($p['fecha']); ?></td>
    <td><?php echo e($p['fecha_limite'] ?? '—'); ?><?php if ($p['estado']=='prestado' && !empty($p['fecha_limite']) && $p['fecha_limite'] < date('Y-m-d')) { ?><span class="etiqueta-vencido">VENCIDO</span><?php } ?></td>
    <td class="<?php echo e($p['estado']); ?>"><?php echo e($p['estado']); ?></td>
    <td class="acciones">
      <a href="comprobante.php?id=<?php echo e($p['id']); ?>" target="_blank">Comprobante</a>
      <?php // Paso 8: solo los préstamos que siguen prestados se pueden devolver
      if ($p['estado'] == 'prestado') { ?>
        <form method="post" action="devolver.php">
          <input type="hidden" name="id" value="<?php echo e($p['id']); ?>">
          <button type="submit">Devolver</button>
        </form>
      <?php } ?>
      <!-- Paso 9: Eliminar lleva a una pantalla que PREGUNTA antes de borrar -->
      <a href="eliminar.php?id=<?php echo e($p['id']); ?>">Eliminar</a>
    </td>
  </tr>
  <?php } ?>
</table>
</div>
<?php } ?>

<!-- ===== SECCIÓN 5 · PIE ===== -->
<?php require 'pie.php'; ?>
