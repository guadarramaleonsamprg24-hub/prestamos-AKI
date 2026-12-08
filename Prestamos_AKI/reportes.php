<?php
require 'config.php'; require 'conexion.php'; require 'funciones.php'; exigir_sesion(); aki_exigir_permiso('reportes');
$total=(int)$conexion->query('SELECT COUNT(*) FROM prestamos')->fetchColumn();
$activos=(int)$conexion->query("SELECT COUNT(*) FROM prestamos WHERE estado='prestado'")->fetchColumn();
$devueltos=(int)$conexion->query("SELECT COUNT(*) FROM prestamos WHERE estado='devuelto'")->fetchColumn();
$vencidos=(int)$conexion->query("SELECT COUNT(*) FROM prestamos p JOIN aki_detalles_prestamo d ON d.id_prestamo=p.id WHERE p.estado='prestado' AND d.fecha_limite<CURDATE()")->fetchColumn();
$top=$conexion->query('SELECT material,COUNT(*) total FROM prestamos GROUP BY material ORDER BY total DESC LIMIT 6')->fetchAll();
$max=1; foreach($top as $t){$max=max($max,(int)$t['total']);}
$totalTop=array_sum(array_map(fn($x)=>(int)$x['total'],$top));
$colores=['#a5222b','#c39a51','#4b7770','#6d547c','#c66b45','#54708b'];
$angulo=0;$segmentos=[];
if($totalTop>0){foreach($top as $i=>$t){$fin=$angulo+((int)$t['total']/$totalTop)*360;$segmentos[]=$colores[$i%count($colores)].' '.$angulo.'deg '.$fin.'deg';$angulo=$fin;}}
$pastel='conic-gradient('.implode(',',$segmentos).')';
$semestres=$conexion->query("SELECT YEAR(fecha) anio, IF(MONTH(fecha)>=8,'Ago - Dic','Feb - Jul') semestre, COUNT(*) total FROM prestamos GROUP BY anio,semestre ORDER BY anio DESC,semestre")->fetchAll();
$titulo='Reportes'; require 'encabezado.php';
?>
<h1>Reportes y estadísticas</h1><p><button type="button" onclick="window.print()">Imprimir / Guardar como PDF</button></p><p class="subtitulo">Resumen de actividad de la biblioteca escolar.</p>
<div class="reportes-resumen"><article><span>Total de préstamos</span><strong><?php echo $total; ?></strong></article><article><span>Activos</span><strong><?php echo $activos; ?></strong></article><article><span>Devueltos</span><strong><?php echo $devueltos; ?></strong></article><article class="alerta-card"><span>Vencidos</span><strong><?php echo $vencidos; ?></strong></article></div>
<section class="panel"><div class="panel-titulo"><h2>Materiales más solicitados</h2><a class="boton-secundario" href="exportar.php">Descargar CSV</a></div>
<?php if($top){ foreach($top as $t){$porcentaje=(int)round(((int)$t['total']/$max)*100); ?><div class="barra-reporte"><div><span><?php echo e($t['material']); ?></span><b><?php echo (int)$t['total']; ?></b></div><div class="barra-fondo"><i style="width:<?php echo $porcentaje; ?>%"></i></div></div><?php }}else{ ?><p class="nota">Aún no hay datos suficientes para generar estadísticas.</p><?php } ?>
</section>
<section class="panel"><h2>Distribución de materiales más solicitados</h2>
<?php if($totalTop>0){?><div class="grafica-pastel-wrap"><div class="grafica-pastel" style="background:<?php echo e($pastel);?>"></div><div><?php foreach($top as $i=>$t){?><p><span class="punto-pastel" style="background:<?php echo e($colores[$i%count($colores)]);?>"></span><?php echo e($t['material']);?> · <?php echo (int)$t['total'];?></p><?php }?></div></div><?php }else{?><p class="nota">Sin datos para generar la gráfica.</p><?php }?>
</section>
<section class="panel"><h2>Préstamos por semestre y año</h2>
<?php if($semestres){foreach($semestres as $s){?><div class="barra-reporte"><div><span><?php echo e($s['semestre'].' '.$s['anio']);?></span><b><?php echo (int)$s['total'];?></b></div></div><?php }}else{?><p class="nota">Aún no hay registros para agrupar.</p><?php }?>
</section>
<?php require 'pie.php'; ?>
