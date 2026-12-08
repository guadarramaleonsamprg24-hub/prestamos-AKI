<?php
require 'config.php'; require 'conexion.php'; require 'funciones.php'; exigir_sesion(); aki_exigir_permiso('inventario');
$materiales=$conexion->query("SELECT material, COUNT(*) AS total, SUM(estado='prestado') AS activos, MAX(fecha) AS ultimo FROM prestamos GROUP BY material ORDER BY total DESC, material ASC")->fetchAll();
$titulo='Catálogo de materiales'; require 'encabezado.php';
?>
<h1>Catálogo de materiales</h1><p class="subtitulo">Vista de inventario basada en los materiales registrados en el historial de préstamos.</p>
<div class="catalogo-grid">
<?php foreach($materiales as $m){ ?>
<article class="material-card"><div class="material-icono">冊</div><span class="mini-etiqueta">MATERIAL ESCOLAR</span><h2><?php echo e($m['material']); ?></h2><div class="material-datos"><span><b><?php echo (int)$m['total']; ?></b> préstamos</span><span><b><?php echo (int)$m['activos']; ?></b> activos</span></div><small>Último registro: <?php echo e($m['ultimo']); ?></small></article>
<?php } ?>
</div>
<?php if(!$materiales){ ?><p class="nota">Todavía no hay materiales registrados. Crea el primer préstamo para comenzar el catálogo.</p><?php } ?>
<?php require 'pie.php'; ?>
