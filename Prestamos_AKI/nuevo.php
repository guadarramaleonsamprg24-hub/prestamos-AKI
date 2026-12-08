<?php
// ======================================================================
// nuevo.php · RF-01: registrar un préstamo.
// v1.1: el alumno se identifica con su MATRÍCULA (ya registrada en Alumnos).
// Un formulario envía los datos con POST; PHP los revisa y los guarda.
// ======================================================================

// ===== SECCIÓN 1 · CONFIGURACIÓN Y CONEXIÓN =====
require 'config.php';
require 'conexion.php';    // crea $conexion
require 'funciones.php';   // e() y matricula_valida()
exigir_sesion(); aki_exigir_permiso('prestamos');           // paso 9: sin sesión no se captura

// ===== SECCIÓN 2 · DATOS: RECIBIR, REVISAR Y GUARDAR =====
// Al abrir la página por primera vez los campos están vacíos
$material  = '';
$matricula = '';   // Matrícula existente o generada al primer préstamo
$nombreAlumno = ''; $grupoAlumno = ''; $nuevoAlumno = false;
$fecha     = '';
$fecha_limite = date('Y-m-d', strtotime('+7 days'));
$errores  = [];   // aquí se juntan los mensajes de lo que esté mal
$gruposDisponibles=$conexion->query('SELECT codigo,especialidad,turno,periodo FROM aki_grupos ORDER BY especialidad,turno,codigo')->fetchAll();

// Solo cuando se pulsó Guardar el formulario llega con POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Recibir lo escrito. trim() quita los espacios de las orillas
    $material  = trim($_POST['material'] ?? '');
    $matricula = trim($_POST['matricula'] ?? '');
    $nombreAlumno = trim($_POST['nombre_alumno'] ?? '');
    $grupoAlumno = trim($_POST['grupo_alumno'] ?? '');
    $nuevoAlumno = ($matricula === '' && $nombreAlumno !== '' && $grupoAlumno !== '');
    $fecha     = trim($_POST['fecha'] ?? '');
    $fecha_limite = trim($_POST['fecha_limite'] ?? '');

    // 2. Revisar cada dato con sus reglas (pantalla Requerimientos)
    //    mb_strlen() cuenta las letras, aunque lleven acento
    if ($material == '') {
        $errores[] = 'El material es obligatorio.';
    } elseif (mb_strlen($material) > 80) {
        $errores[] = 'El material no debe pasar de 80 caracteres.';
    }
    // v1.1: la matrícula debe tener 14 dígitos y EXISTIR en la tabla alumnos
    if ($matricula === '') {
        if (!$nuevoAlumno) {
            $errores[] = 'Escribe una matrícula existente o completa el nombre y grupo para generar una al primer préstamo.';
        } elseif (mb_strlen($nombreAlumno)>80 || mb_strlen($grupoAlumno)>30) {
            $errores[] = 'El nombre debe tener hasta 80 caracteres y el grupo hasta 30.';
        }
    } elseif (!preg_match('/^[0-9]{14}$|^PRS-[0-9]{4}-[0-9]{4}$/', $matricula)) {
        $errores[] = 'La matrícula debe ser escolar de 14 dígitos o tener formato PRS-AAAA-0001.';
    } else {
        $sql = $conexion->prepare('SELECT COUNT(*) FROM alumnos WHERE matricula = ?');
        $sql->execute([$matricula]);
        if ($sql->fetchColumn() == 0) $errores[] = 'No existe esa matrícula. Completa nombre y grupo para registrar al alumno en su primer préstamo.';
    }
    // La fecha llega como AAAA-MM-DD. explode() la parte en 3 pedazos
    // y checkdate(mes, día, año) dice si esa fecha existe en el calendario
    $partes = explode('-', $fecha);
    if ($fecha == '') {
        $errores[] = 'La fecha es obligatoria.';
    } elseif (count($partes) != 3
              || !checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0])) {
        $errores[] = 'La fecha no es válida.';
    }

    $limitePartes = explode('-', $fecha_limite);
    if ($fecha_limite == '' || count($limitePartes) != 3 || !checkdate((int)$limitePartes[1], (int)$limitePartes[2], (int)$limitePartes[0])) {
        $errores[] = 'La fecha límite no es válida.';
    } elseif ($fecha != '' && $fecha_limite < $fecha) {
        $errores[] = 'La fecha límite no puede ser anterior a la fecha del préstamo.';
    }

    // 3. Guardar SOLO si no hubo errores (consulta preparada: los ? se
    //    llenan con execute, así el dato viaja separado de la instrucción)
    if (count($errores) == 0) {
        try {
            aki_respaldo($conexion, 'nuevo-prestamo');
            $conexion->beginTransaction();
            if($nuevoAlumno){
                $normal=$conexion->prepare('SELECT matricula FROM alumnos WHERE LOWER(nombre)=LOWER(?) AND LOWER(grupo)=LOWER(?) LIMIT 1');
                $normal->execute([$nombreAlumno,$grupoAlumno]);$existente=$normal->fetchColumn();
                if($existente){$matricula=$existente;}
                else{
                    $prefijo='PRS-'.date('Y').'-';
                    $qUlt=$conexion->prepare('SELECT matricula FROM alumnos WHERE matricula LIKE ? ORDER BY matricula DESC LIMIT 1');
                    $qUlt->execute([$prefijo.'%']);$ultimo=$qUlt->fetchColumn();
                    $consecutivo=$ultimo?(int)substr($ultimo,-4)+1:1;
                    $matricula=$prefijo.str_pad((string)$consecutivo,4,'0',STR_PAD_LEFT);
                    $qGrupo=$conexion->prepare('SELECT especialidad,turno,periodo FROM aki_grupos WHERE codigo=?');$qGrupo->execute([$grupoAlumno]);$datosGrupo=$qGrupo->fetch() ?: ['especialidad'=>'','turno'=>'','periodo'=>''];
                    $insA=$conexion->prepare('INSERT INTO alumnos(matricula,nombre,grupo,especialidad,turno,periodo) VALUES(?,?,?,?,?,?)');
                    $insA->execute([$matricula,$nombreAlumno,$grupoAlumno,$datosGrupo['especialidad'],$datosGrupo['turno'],$datosGrupo['periodo']]);
                    $token=bin2hex(random_bytes(32));$insQ=$conexion->prepare('INSERT INTO aki_credenciales(matricula,token) VALUES(?,?)');$insQ->execute([$matricula,$token]);
                    aki_movimiento($conexion,'Alumno registrado automáticamente',"$nombreAlumno · $grupoAlumno · $matricula");
                }
            }
            $qMat=$conexion->prepare('SELECT id,existencias,condicion FROM aki_inventario WHERE nombre=?');
            $qMat->execute([$material]);
            $item=$qMat->fetch();
            if($item) {
                $qUso=$conexion->prepare("SELECT COUNT(*) FROM aki_detalles_material dm JOIN prestamos p ON p.id=dm.id_prestamo WHERE dm.material_id=? AND p.estado='prestado'");
                $qUso->execute([$item['id']]);
                $disponibles=(int)$item['existencias']-(int)$qUso->fetchColumn();
                $qMant=$conexion->prepare("SELECT COUNT(*) FROM aki_mantenimiento WHERE material_id=? AND estado='abierto'");
                $qMant->execute([$item['id']]);
                if($item['condicion']==='Dañado' || $item['condicion']==='Incompleto' || $qMant->fetchColumn()>0) throw new RuntimeException('Este material no se puede prestar por su condición o mantenimiento abierto.');
                if($disponibles<1) throw new RuntimeException('No hay existencias disponibles de este material. Actualiza el inventario antes de prestarlo.');
            }
            $sql = $conexion->prepare('INSERT INTO prestamos (material, matricula, fecha) VALUES (?, ?, ?)');
            $sql->execute([$material, $matricula, $fecha]);
            $idNuevo = (int) $conexion->lastInsertId();
            $detalle = $conexion->prepare('INSERT INTO aki_detalles_prestamo (id_prestamo, fecha_limite) VALUES (?, ?)');
            $detalle->execute([$idNuevo, $fecha_limite]);
            if($item){$dm=$conexion->prepare('INSERT INTO aki_detalles_material(id_prestamo,material_id) VALUES(?,?)');$dm->execute([$idNuevo,$item['id']]);}
            $conexion->commit();
            aki_movimiento($conexion,'Préstamo registrado',"Préstamo #$idNuevo · $material · $matricula");
            header('Location: lista.php?aviso=registrado'); exit;
        } catch(Throwable $e) {
            if($conexion->inTransaction()) $conexion->rollBack();
            $errores[]=$e->getMessage();
        }
    }
}

// ===== SECCIÓN 3 · ENCABEZADO =====
$titulo = 'Nuevo préstamo';
require 'encabezado.php';
?>
<!-- ===== SECCIÓN 4 · CONTENIDO DE LA PÁGINA ===== -->
<h1>Nuevo préstamo</h1>

<?php // Si hubo errores, se muestran todos en un recuadro rojo
if (count($errores) > 0) { ?>
  <div class="error">
    <p>No se guardó. Revisa lo siguiente:</p>
    <ul>
      <?php foreach ($errores as $error) { ?>
        <li><?php echo e($error); ?></li>
      <?php } ?>
    </ul>
  </div>
<?php } ?>

<!-- method="post": los datos viajan ocultos, no en la dirección.
     Sin «required»: así se ve la revisión que hace el SERVIDOR (RNF-02) -->
<form method="post" action="nuevo.php" class="formulario">
  <label>Material
    <input type="text" name="material" value="<?php echo e($material); ?>">
  </label>
  <!-- v1.1: inputmode="numeric" muestra el teclado de números en el celular -->
  <label>Matrícula del alumno (si ya está registrado)
    <input type="text" name="matricula" placeholder="14 dígitos o PRS-AAAA-0001" value="<?php echo e($matricula); ?>">
  </label>
  <p class="nota">Si es su primer préstamo, deja la matrícula vacía y completa estos datos. AKI generará una matrícula PRS-AAAA-0001 automáticamente.</p>
  <label>Nombre del alumno (solo primer préstamo)
    <input type="text" name="nombre_alumno" maxlength="80" value="<?php echo e($nombreAlumno); ?>">
  </label>
  <label>Grupo (solo primer préstamo)
    <select name="grupo_alumno" id="grupoAlumnoNuevo">
      <option value="">Selecciona el grupo</option>
      <?php foreach($gruposDisponibles as $g){ ?><option value="<?php echo e($g['codigo']); ?>" data-especialidad="<?php echo e($g['especialidad']); ?>" data-turno="<?php echo e($g['turno']); ?>" data-periodo="<?php echo e($g['periodo']); ?>" <?php echo $grupoAlumno===$g['codigo']?'selected':''; ?>><?php echo e($g['codigo'].' · '.$g['especialidad'].' · '.$g['turno'].' · '.$g['periodo']); ?></option><?php } ?>
    </select>
  </label>
  <p id="datosGrupoNuevo" class="nota">Al seleccionar un grupo se identifican automáticamente especialidad, turno y periodo.</p>
  <label>Fecha del préstamo
    <input type="date" name="fecha" value="<?php echo e($fecha); ?>">
  </label>
  <label>Fecha límite de devolución
    <input type="date" name="fecha_limite" value="<?php echo e($fecha_limite); ?>">
  </label>
  <button type="submit">Guardar</button>
  <a href="lista.php">Cancelar</a>
</form>
<p class="nota">¿El alumno no aparece? Regístralo en <a href="alumnos.php">Alumnos</a>.</p>

<!-- ===== SECCIÓN 5 · PIE ===== -->
<script>
document.getElementById('grupoAlumnoNuevo')?.addEventListener('change',function(){const o=this.selectedOptions[0];const d=document.getElementById('datosGrupoNuevo');if(o&&o.value)d.textContent='Especialidad: '+o.dataset.especialidad+' · Turno: '+o.dataset.turno+' · Periodo: '+o.dataset.periodo;});
</script>
<?php require 'pie.php'; ?>
