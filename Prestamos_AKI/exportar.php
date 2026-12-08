<?php
require 'config.php'; require 'conexion.php'; require 'funciones.php'; exigir_sesion(); aki_exigir_permiso('reportes');
$filas=$conexion->query('SELECT p.id,p.material,p.matricula,a.nombre,a.grupo,p.fecha,d.fecha_limite,p.estado FROM prestamos p JOIN alumnos a ON a.matricula=p.matricula LEFT JOIN aki_detalles_prestamo d ON d.id_prestamo=p.id ORDER BY p.id DESC')->fetchAll();
header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="reporte_prestamos_aki.csv"');
$salida=fopen('php://output','w'); fwrite($salida,"\xEF\xBB\xBF"); fputcsv($salida,['ID','Material','Matrícula','Alumno','Grupo','Fecha préstamo','Fecha límite','Estado']);
foreach($filas as $f){fputcsv($salida,$f);} fclose($salida); exit;
