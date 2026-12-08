<?php
require 'config.php'; require 'conexion.php'; require 'funciones.php';
$token=trim($_GET['t']??'');
$q=$conexion->prepare('SELECT a.nombre,a.matricula,a.grupo FROM aki_credenciales c JOIN alumnos a ON a.matricula=c.matricula WHERE c.token=?');
$q->execute([$token]);$a=$q->fetch();
if(!$a){http_response_code(404);exit('Credencial no encontrada.');}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Credencial digital AKI</title><link rel="stylesheet" href="estilos.css?v=4.0"></head><body><main class="credencial-publica"><p>PRÉSTAMOS AKI · CREDENCIAL DIGITAL</p><h1><?php echo e($a['nombre']);?></h1><p><b>Matrícula</b><br><?php echo e($a['matricula']);?></p><p><b>Grupo</b><br><?php echo e($a['grupo']);?></p><small>Este enlace funciona como identificador privado. No lo compartas con personas no autorizadas.</small></main></body></html>