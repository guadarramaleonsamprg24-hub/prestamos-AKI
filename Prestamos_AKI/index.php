<?php
require 'config.php';
require 'conexion.php';
$total = (int) $conexion->query('SELECT COUNT(*) FROM prestamos')->fetchColumn();
$alumnos = (int) $conexion->query('SELECT COUNT(*) FROM alumnos')->fetchColumn();
$activos = (int) $conexion->query("SELECT COUNT(*) FROM prestamos WHERE estado = 'prestado'")->fetchColumn();
$vencidos = (int) $conexion->query("SELECT COUNT(*) FROM prestamos p JOIN aki_detalles_prestamo d ON d.id_prestamo=p.id WHERE p.estado='prestado' AND d.fecha_limite < CURDATE()")->fetchColumn();
$materiales = (int) $conexion->query('SELECT COUNT(DISTINCT material) FROM prestamos')->fetchColumn();
$titulo = 'Inicio';
require 'encabezado.php';
?>
<section class="hero hero-v3">
  <div class="hero-copy">
    <div class="hero-kicker">⚔ 武士 · Tu biblioteca, bajo su protección</div>
    <h1>Bienvenido a <span>PRÉSTAMOS AKI</span></h1>
    <p>Conoce a AKI, tu guía samurái. Administra alumnos, materiales, préstamos y devoluciones desde un solo lugar.</p>
    <div class="hero-acciones">
      <a class="boton-principal" href="nuevo.php">＋ Registrar préstamo</a>
      <button class="boton-guia-abrir" type="button" onclick="document.getElementById('akiGuia').hidden=false">Conocer a AKI</button>
    </div>
    <div class="hero-frase">「 Lee con disciplina, aprende con honor 」</div>
  </div>
  <div class="hero-personaje">
    <img src="aki-guia.webp?v=3.1" alt="AKI, guía samurái de la aplicación">
    <span>AKI · TU GUÍA</span>
  </div>
</section>
<section class="metricas" aria-label="Resumen de registros">
  <article class="metrica"><span>Préstamos registrados</span><strong><?php echo $total; ?></strong><small>Registros en el sistema</small></article>
  <article class="metrica"><span>Alumnos registrados</span><strong><?php echo $alumnos; ?></strong><small>Comunidad escolar</small></article>
  <article class="metrica"><span>Préstamos pendientes</span><strong><?php echo $activos; ?></strong><small>Material por devolver</small></article>
  <article class="metrica"><span>Devoluciones vencidas</span><strong><?php echo $vencidos; ?></strong><small>Requieren seguimiento</small></article>
  <article class="metrica"><span>Materiales distintos</span><strong><?php echo $materiales; ?></strong><small>En el historial</small></article>
</section>
<section class="panel">
  <h2>⚔ Accesos rápidos</h2>
  <div class="atajos">
    <a class="atajo" href="lista.php"><strong>Consultar préstamos</strong><span>Revisa, busca o actualiza los registros.</span></a>
    <a class="atajo" href="alumnos.php"><strong>Administrar alumnos</strong><span>Consulta y registra alumnos.</span></a>
    <a class="atajo" href="catalogo.php"><strong>Catálogo de materiales</strong><span>Consulta los materiales más solicitados.</span></a>
    <a class="atajo" href="reportes.php"><strong>Reportes y estadísticas</strong><span>Revisa tendencias y exporta datos.</span></a>
    <a class="atajo" href="requerimientos.php"><strong>Ver requerimientos</strong><span>Consulta las reglas de la aplicación.</span></a>
  </div>
</section>
<?php require 'pie.php'; ?>
