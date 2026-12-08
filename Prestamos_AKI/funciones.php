<?php
// ======================================================================
// funciones.php · Funciones propias que usan varias páginas.
// Cada página lo carga con:  require 'funciones.php';
// ======================================================================

// ===== SECCIÓN 1 · MOSTRAR TEXTO SEGURO (paso 7) =====
// e() convierte < > " ' & en texto, para que el navegador los MUESTRE
// y no los ejecute. Se usa en cada echo de un dato que escribió el usuario.
function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// ===== SECCIÓN 2 · PROTEGER PANTALLAS (paso 9) =====
// Si nadie ha iniciado sesión, manda a login.php y DETIENE la página.
function exigir_sesion()
{
    if (!isset($_SESSION['usuario'])) {
        header('Location: login.php');
        exit;
    }
}

// ===== SECCIÓN 3 · VALIDACIONES (mantenimiento v1.1) =====
// Una matrícula válida tiene EXACTAMENTE 14 caracteres y todos son dígitos.
// ctype_digit() responde true solo si TODO el texto son números del 0 al 9.
function matricula_valida($texto)
{
    return strlen($texto) == 14 && ctype_digit($texto);
}


// ===== MÓDULOS AKI 4.0 · RESPALDO, BITÁCORA Y PERMISOS =====
function aki_exigir_permiso($permiso)
{
    if (!isset($_SESSION['usuario'])) { header('Location: login.php'); exit; }
    if (($_SESSION['permisos'] ?? ['*']) === ['*'] || in_array('*', $_SESSION['permisos'] ?? [], true)) return;
    if (!in_array($permiso, $_SESSION['permisos'] ?? [], true)) {
        http_response_code(403);
        exit('Tu cuenta no tiene permiso para acceder a este módulo.');
    }
}

function aki_movimiento($conexion, $accion, $detalle)
{
    try {
        $q=$conexion->prepare('INSERT INTO aki_movimientos(usuario,accion,detalle) VALUES(?,?,?)');
        $q->execute([$_SESSION['usuario'] ?? 'Sistema',$accion,$detalle]);
    } catch (Throwable $e) { error_log('Bitácora AKI: '.$e->getMessage()); }
}

/* Respaldo lógico previo a cambios importantes. Guarda estructura y datos
   de las tablas de la base activa en un archivo SQL recuperable desde phpMyAdmin. */
function aki_respaldo($conexion, $motivo='cambio-importante')
{
    $dir=__DIR__.'/respaldos';
    if (!is_dir($dir) && !mkdir($dir,0775,true)) throw new RuntimeException('No se pudo crear la carpeta de respaldos.');
    $nombre='aki-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'-'.preg_replace('/[^a-z0-9_-]/i','_',$motivo).'.sql';
    $ruta=$dir.'/'.$nombre;
    $tablas=$conexion->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $sql="-- Respaldo PRESTAMOS AKI generado ".date('c')."\nSET FOREIGN_KEY_CHECKS=0;\n";
    foreach($tablas as $tabla){
        $tabla=str_replace('`','``',$tabla);
        $create=$conexion->query("SHOW CREATE TABLE `$tabla`")->fetch(PDO::FETCH_NUM);
        $sql.="\nDROP TABLE IF EXISTS `$tabla`;\n".$create[1].";\n";
        $filas=$conexion->query("SELECT * FROM `$tabla`")->fetchAll(PDO::FETCH_ASSOC);
        foreach($filas as $fila){
            $cols=array_map(fn($c)=>'`'.str_replace('`','``',$c).'`',array_keys($fila));
            $vals=array_map(fn($v)=>$v===null?'NULL':$conexion->quote((string)$v),array_values($fila));
            $sql.="INSERT INTO `$tabla` (".implode(',',$cols).") VALUES (".implode(',',$vals).");\n";
        }
    }
    $sql.="SET FOREIGN_KEY_CHECKS=1;\n";
    if(file_put_contents($ruta,$sql,LOCK_EX)===false) throw new RuntimeException('No se pudo escribir el respaldo. No se aplicó el cambio.');
    try{$q=$conexion->prepare('INSERT INTO aki_respaldos(archivo,motivo) VALUES(?,?)');$q->execute([$nombre,$motivo]);}catch(Throwable $e){}
    // Mantener los 20 respaldos más recientes.
    $archivos=glob($dir.'/aki-*.sql') ?: [];
    usort($archivos,fn($a,$b)=>filemtime($b)<=>filemtime($a));
    foreach(array_slice($archivos,20) as $viejo) @unlink($viejo);
    return $nombre;
}

function aki_cambio_seguro($conexion,$accion,$detalle)
{
    aki_respaldo($conexion,$accion);
    aki_movimiento($conexion,$accion,$detalle);
}


function aki_exigir_admin_principal()
{
    if (!in_array('*', $_SESSION['permisos'] ?? [], true)) {
        http_response_code(403);
        exit('Solo el administrador principal puede administrar cuentas y permisos.');
    }
}
