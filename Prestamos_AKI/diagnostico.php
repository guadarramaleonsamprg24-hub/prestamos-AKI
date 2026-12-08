<?php
// ======================================================================
// diagnostico.php · Revisa que el entorno esté listo (Actividad 4).
// ======================================================================

// ===== SECCIÓN 1 · CONFIGURACIÓN =====
require 'config.php';

// ===== SECCIÓN 2 · DATOS: LAS REVISIONES (un arreglo) =====
// Arreglo vacío. Cada renglón: 'qué se revisa' => sí (true) o no (false)
$revisiones = [];

// ¿La versión de PHP es 8.0 o más nueva?
$revisiones['PHP ' . PHP_VERSION . ' (se pide 8.0 o superior)'] =
    version_compare(PHP_VERSION, '8.0', '>=');
// ¿Está instalada la extensión que usa PDO para hablar con MySQL?
$revisiones['Extensión pdo_mysql instalada'] = extension_loaded('pdo_mysql');
// ¿Está encendido el registro de errores del paso 2?
$revisiones['Registro de errores activo'] = ini_get('log_errors') == '1';
// ¿PHP puede escribir dentro de la carpeta logs?
$revisiones['La carpeta logs permite escribir'] = is_writable(__DIR__ . '/logs');

// En producción los errores deben estar ocultos (solo se revisa ahí)
if (APP_ENTORNO == 'produccion') {
    $revisiones['Errores ocultos al usuario'] = ini_get('display_errors') == '0';
}
// ¿Responde la base de datos? Se INTENTA conectar sin detener la página
try {
    new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NOMBRE, DB_USUARIO, DB_CLAVE);
    $revisiones['Conexión con la base de datos ' . DB_NOMBRE] = true;    // sí conectó
} catch (PDOException $e) {
    $revisiones['Conexión con la base de datos ' . DB_NOMBRE] = false;   // falló
}

// ===== SECCIÓN 3 · ENCABEZADO =====
$titulo = 'Diagnóstico';
require 'encabezado.php';
?>
<!-- ===== SECCIÓN 4 · CONTENIDO DE LA PÁGINA ===== -->
<h1>Diagnóstico del entorno</h1>
<p>Entorno: <strong><?php echo APP_ENTORNO; ?></strong></p>

<table>
  <tr><th>Revisión</th><th>Resultado</th></tr>
  <?php foreach ($revisiones as $revision => $cumple) { ?>
    <tr>
      <td><?php echo $revision; ?></td>
      <?php if ($cumple) { ?>
        <td class="si">✔ Sí</td>      <!-- true: verde -->
      <?php } else { ?>
        <td class="no">✘ No</td>      <!-- false: rojo -->
      <?php } ?>
    </tr>
  <?php } ?>   <!-- aquí termina el foreach -->
</table>

<!-- ===== SECCIÓN 5 · PIE ===== -->
<?php require 'pie.php'; ?>
