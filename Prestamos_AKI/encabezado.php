<?php
require_once 'funciones.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#09090d">
  <title><?php echo e($titulo); ?> · <?php echo APP_NOMBRE; ?></title>
  <link rel="stylesheet" href="estilos.css?v=4.1.1">
</head>
<body>
<nav class="barra">
  <a class="marca" href="index.php"><img class="marca-guia" src="aki-guia.webp?v=4.0" alt="Samurái AKI"><span><strong>PRÉSTAMOS AKI</strong><small>GUÍA SAMURÁI · BIBLIOTECA</small></span></a>
  <div class="enlaces">
    <a href="index.php">Inicio</a>
    <a href="lista.php">Préstamos</a>
    <a href="nuevo.php">Nuevo préstamo</a>
    <a href="alumnos.php">Alumnos</a>
    <a href="catalogo.php">Catálogo</a>
    <a href="reportes.php">Reportes</a>
    <a href="gestion.php">Módulos V2</a>
    <a href="gestion.php?tab=logros">Logros</a>
    <a href="requerimientos.php">Requerimientos</a>
    <a href="diagnostico.php">Diagnóstico</a>
  </div>
  <button class="tema-btn" type="button" id="temaBtn" aria-label="Cambiar tema">☼ Tema</button>
  <div class="sesion">
  <?php if (isset($_SESSION['usuario'])) { ?>
    <span class="usuario">⚔ <?php echo e($_SESSION['usuario']); ?></span><a class="salir" href="salir.php">Salir</a>
  <?php } else { ?><a class="salir" href="login.php">Entrar</a><?php } ?>
  </div>
</nav>
<main>
