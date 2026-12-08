<?php
require 'config.php';require 'conexion.php';require 'funciones.php';exigir_sesion();aki_exigir_permiso('reportes');
$f=glob(__DIR__.'/respaldos/aki-*.sql')?:[];if(!$f){http_response_code(404);exit('Todavía no hay respaldos.');}
usort($f,fn($a,$b)=>filemtime($b)<=>filemtime($a));$p=$f[0];header('Content-Type: application/sql; charset=utf-8');header('Content-Disposition: attachment; filename="'.basename($p).'"');readfile($p);exit;