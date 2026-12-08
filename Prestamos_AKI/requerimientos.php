<?php
// ======================================================================
// requerimientos.php · La pantalla de requerimientos (Actividad 5).
// De aquí salen los casos de prueba.
// ======================================================================

// ===== SECCIÓN 1 · CONFIGURACIÓN =====
require 'config.php';

// ===== SECCIÓN 2 · DATOS: LOS ARREGLOS 'CLAVE' => 'VALOR' =====
// RF = requerimiento funcional: QUÉ debe hacer el sistema
$funcionales = [
    'RF-01' => 'El sistema permite registrar un préstamo con material, matrícula del alumno y fecha.',   // cambia en v1.1
    'RF-02' => 'El sistema muestra la lista de préstamos, del más reciente al más antiguo.',
    'RF-03' => 'El sistema permite buscar por material o por alumno.',
    'RF-04' => 'El sistema permite marcar un préstamo como devuelto.',
    'RF-05' => 'El sistema permite eliminar un préstamo, pidiendo confirmación.',
    'RF-06' => 'El sistema pide usuario y contraseña antes de capturar.',
    'RF-07' => 'El sistema permite registrar alumnos y buscar sus préstamos por número de matrícula.',   // nuevo en v1.1
];

// RNF = requerimiento no funcional: CÓMO debe comportarse
$no_funcionales = [
    'RNF-01' => 'Las pantallas se ven bien en celular y en computadora.',
    'RNF-02' => 'Ningún dato se guarda sin revisarse en el servidor.',
    'RNF-03' => 'La búsqueda responde en menos de 2 segundos.',
];

// Reglas de cada dato: de aquí salen los casos NEGATIVOS de la A5
$reglas = [
    'Material'  => 'Obligatorio, hasta 80 caracteres.',
    'Matrícula' => 'Obligatoria, exactamente 14 dígitos (solo números) y sin repetirse.',   // nuevo en v1.1
    'Alumno'    => 'Nombre obligatorio, hasta 80 caracteres. Se registra una sola vez, en Alumnos.',
    'Grupo'     => 'Obligatorio, hasta 10 caracteres. Es el grupo ACTUAL del alumno.',
    'Fecha'     => 'Obligatoria, una fecha válida.',
    'Estado'    => 'Al registrar queda como prestado; después puede pasar a devuelto.',
];

// ===== SECCIÓN 3 · ENCABEZADO =====
$titulo = 'Requerimientos';
require 'encabezado.php';
?>
<!-- ===== SECCIÓN 4 · CONTENIDO DE LA PÁGINA ===== -->
<h1>Requerimientos de la aplicación</h1>

<h2>Requerimientos funcionales</h2>
<table>
  <tr><th>Clave</th><th>Requerimiento</th></tr>
  <?php foreach ($funcionales as $clave => $texto) { ?>
    <tr><td><?php echo $clave; ?></td><td><?php echo $texto; ?></td></tr>
  <?php } ?>
</table>

<h2>Requerimientos no funcionales</h2>
<table>
  <tr><th>Clave</th><th>Requerimiento</th></tr>
  <?php foreach ($no_funcionales as $clave => $texto) { ?>
    <tr><td><?php echo $clave; ?></td><td><?php echo $texto; ?></td></tr>
  <?php } ?>
</table>

<h2>Reglas de los datos</h2>
<table>
  <tr><th>Dato</th><th>Regla</th></tr>
  <?php foreach ($reglas as $dato => $regla) { ?>
    <tr><td><?php echo $dato; ?></td><td><?php echo $regla; ?></td></tr>
  <?php } ?>
</table>

<!-- ===== SECCIÓN 5 · PIE ===== -->
<?php require 'pie.php'; ?>
