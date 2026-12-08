<?php
require 'config.php'; require 'conexion.php'; require 'funciones.php'; exigir_sesion();
$tab=trim($_GET['tab']??'inventario');
$permisos=['inventario'=>'inventario','mantenimiento'=>'mantenimiento','usuarios'=>'usuarios','reportes'=>'reportes','qr'=>'alumnos'];
if(isset($permisos[$tab])) aki_exigir_permiso($permisos[$tab]);
if($tab==='usuarios') aki_exigir_admin_principal();
$mensaje=''; $error='';
try {
 if($_SERVER['REQUEST_METHOD']==='POST'){
  $accion=$_POST['accion']??'';
  if($accion==='material'){
   aki_respaldo($conexion,'alta-material');
   $nombre=trim($_POST['nombre']??'');$cantidad=max(0,(int)($_POST['existencias']??0));$minimo=max(0,(int)($_POST['minimo']??3));
   if($nombre==='') throw new RuntimeException('Escribe el nombre del material.');
   $q=$conexion->prepare('INSERT INTO aki_inventario(nombre,existencias,minimo) VALUES(?,?,?) ON DUPLICATE KEY UPDATE existencias=existencias+VALUES(existencias), minimo=VALUES(minimo)');
   $q->execute([$nombre,$cantidad,$minimo]); aki_movimiento($conexion,'Inventario actualizado',"$nombre · +$cantidad unidades");$mensaje='Material agregado o actualizado.';
  } elseif($accion==='condicion'){
   aki_cambio_seguro($conexion,'Condición actualizada','Material #'.(int)$_POST['id'].' · '.$_POST['condicion']);
   $q=$conexion->prepare('UPDATE aki_inventario SET condicion=? WHERE id=?');$q->execute([$_POST['condicion'],(int)$_POST['id']]);$mensaje='Condición actualizada.';
  } elseif($accion==='mantenimiento'){
   aki_respaldo($conexion,'mantenimiento');$q=$conexion->prepare("INSERT INTO aki_mantenimiento(material_id,descripcion) VALUES(?,?)");$q->execute([(int)$_POST['material_id'],trim($_POST['descripcion']??'')]);aki_movimiento($conexion,'Mantenimiento abierto','Orden #'.$conexion->lastInsertId());$mensaje='Orden de mantenimiento creada.';
  } elseif($accion==='cerrar_mantenimiento'){
   aki_respaldo($conexion,'cerrar-mantenimiento');$q=$conexion->prepare("UPDATE aki_mantenimiento SET estado='cerrado',cerrado_en=NOW() WHERE id=? AND estado='abierto'");$q->execute([(int)$_POST['id']]);aki_movimiento($conexion,'Mantenimiento cerrado','Orden #'.(int)$_POST['id']);$mensaje='Orden cerrada.';
  } elseif($accion==='usuario'){
   aki_exigir_admin_principal();$usuario=trim($_POST['usuario']??'');$clave=$_POST['clave']??'';$nombre=trim($_POST['nombre']??'');$perms=$_POST['permisos']??[];
   if(!preg_match('/^[a-zA-Z0-9._-]{3,30}$/',$usuario)||strlen($clave)<8||$nombre==='') throw new RuntimeException('Completa nombre, usuario válido y contraseña de al menos 8 caracteres.');
   $permitidos=['prestamos','inventario','reportes','mantenimiento','usuarios'];$perms=array_values(array_intersect($permitidos,$perms));
   aki_respaldo($conexion,'crear-usuario');$q=$conexion->prepare('INSERT INTO usuarios(usuario,clave) VALUES(?,?)');$q->execute([$usuario,password_hash($clave,PASSWORD_DEFAULT)]);$uid=(int)$conexion->lastInsertId();
   $q=$conexion->prepare('INSERT INTO aki_usuarios_permisos(usuario_id,permisos,activo) VALUES(?,?,1)');$q->execute([$uid,json_encode($perms)]);aki_movimiento($conexion,'Usuario creado',$usuario);$mensaje='Usuario creado con permisos personalizados.';
  } elseif($accion==='permisos'){
   aki_exigir_admin_principal();$id=(int)$_POST['id'];$perms=$_POST['permisos']??[];$permitidos=['prestamos','inventario','reportes','mantenimiento','usuarios'];$perms=array_values(array_intersect($permitidos,$perms));
   aki_respaldo($conexion,'actualizar-permisos');$q=$conexion->prepare('INSERT INTO aki_usuarios_permisos(usuario_id,permisos,activo) VALUES(?,?,?) ON DUPLICATE KEY UPDATE permisos=VALUES(permisos),activo=VALUES(activo)');$q->execute([$id,json_encode($perms),(int)($_POST['activo']??1)]);aki_movimiento($conexion,'Permisos actualizados','Usuario #'.$id);$mensaje='Permisos actualizados.';
  }
 }
} catch(Throwable $e){$error=$e->getMessage();}
$inventario=$conexion->query("SELECT i.*,(SELECT COUNT(*) FROM aki_detalles_material dm JOIN prestamos p ON p.id=dm.id_prestamo WHERE dm.material_id=i.id AND p.estado='prestado') prestados,(SELECT COUNT(*) FROM aki_mantenimiento m WHERE m.material_id=i.id AND m.estado='abierto') mantenimiento FROM aki_inventario i ORDER BY i.nombre")->fetchAll();
$ordenes=$conexion->query('SELECT m.*,i.nombre material FROM aki_mantenimiento m JOIN aki_inventario i ON i.id=m.material_id ORDER BY m.id DESC')->fetchAll();
$usuarios=$conexion->query('SELECT u.id,u.usuario,up.permisos,up.activo FROM usuarios u LEFT JOIN aki_usuarios_permisos up ON up.usuario_id=u.id ORDER BY u.usuario')->fetchAll();
$alumnos=$conexion->query('SELECT matricula,nombre,grupo FROM alumnos ORDER BY nombre')->fetchAll();
$movimientos=$conexion->query('SELECT * FROM aki_movimientos ORDER BY id DESC LIMIT 100')->fetchAll();
$respaldos=$conexion->query('SELECT * FROM aki_respaldos ORDER BY id DESC LIMIT 20')->fetchAll();
$semestres=$conexion->query("SELECT YEAR(p.fecha) anio,IF(MONTH(p.fecha)>=8,'Ago - Dic','Feb - Jul') semestre,COUNT(*) total FROM prestamos p GROUP BY anio,semestre ORDER BY anio DESC,semestre")->fetchAll();
$titulo='Módulos PRESDRAGON';require 'encabezado.php';
?>
<h1>Módulos PRESDRAGON en AKI</h1><p class="subtitulo">Herramientas integradas sin reemplazar la estructura visual de PRESTAMOS AKI.</p>
<?php if($mensaje){?><p class="ok"><?php echo e($mensaje);?></p><?php } if($error){?><p class="error"><?php echo e($error);?></p><?php }?>
<div class="modulos-tabs">
<?php foreach(['inventario'=>'Inventario','mantenimiento'=>'Mantenimiento','qr'=>'Credenciales QR','reportes'=>'Bitácora y respaldos','logros'=>'Logros','usuarios'=>'Usuarios'] as $k=>$v){if($k==='usuarios'&&!in_array('usuarios',$_SESSION['permisos']??['*'])&&!in_array('*',$_SESSION['permisos']??[]))continue;if($k==='mantenimiento'&&!in_array('mantenimiento',$_SESSION['permisos']??['*'])&&!in_array('*',$_SESSION['permisos']??[]))continue;if($k==='reportes'&&!in_array('reportes',$_SESSION['permisos']??['*'])&&!in_array('*',$_SESSION['permisos']??[]))continue;if($k==='inventario'&&!in_array('inventario',$_SESSION['permisos']??['*'])&&!in_array('*',$_SESSION['permisos']??[]))continue;?>
<a class="<?php echo $tab===$k?'activo':'';?>" href="gestion.php?tab=<?php echo $k;?>"><?php echo $v;?></a><?php }?>
</div>
<?php if($tab==='inventario'){?>
<section class="panel"><h2>Agregar material o registrar entrada</h2><form method="post" class="formulario"><input type="hidden" name="accion" value="material"><label>Nombre del material<input name="nombre" required maxlength="120"></label><label>Existencias que ingresan<input type="number" name="existencias" min="0" value="1" required></label><label>Alerta cuando queden<input type="number" name="minimo" min="0" value="3"></label><button>Guardar inventario</button></form></section>
<section class="panel"><h2>Existencias y condición</h2><div class="tabla"><table><tr><th>Material</th><th>Existencias</th><th>Prestados</th><th>Disponibles</th><th>Condición</th><th>Alerta</th><th>Actualizar condición</th></tr>
<?php foreach($inventario as $i){$disp=max(0,(int)$i['existencias']-(int)$i['prestados']);?><tr><td><?php echo e($i['nombre']);?></td><td><?php echo (int)$i['existencias'];?></td><td><?php echo (int)$i['prestados'];?></td><td><?php echo $disp;?></td><td><?php echo e($i['condicion']);?></td><td><?php echo ($disp<=(int)$i['minimo']?'Existencia baja':'Normal');?></td><td><form method="post"><input type="hidden" name="accion" value="condicion"><input type="hidden" name="id" value="<?php echo (int)$i['id'];?>"><select name="condicion"><?php foreach(['Bueno','Regular','Dañado','Incompleto'] as $c){?><option <?php echo $i['condicion']===$c?'selected':'';?>><?php echo $c;?></option><?php }?></select><button>Aplicar</button></form></td></tr><?php }?></table></div></section>
<?php } elseif($tab==='mantenimiento'){?>
<section class="panel"><h2>Abrir orden de mantenimiento</h2><form method="post" class="formulario"><input type="hidden" name="accion" value="mantenimiento"><label>Material<select name="material_id" required><?php foreach($inventario as $i){?><option value="<?php echo (int)$i['id'];?>"><?php echo e($i['nombre']);?></option><?php }?></select></label><label>Descripción del problema<textarea name="descripcion" required></textarea></label><button>Crear orden</button></form></section>
<section class="panel"><h2>Órdenes registradas</h2><?php foreach($ordenes as $o){?><article class="fila-modulo"><div><b><?php echo e($o['material']);?></b><p><?php echo e($o['descripcion']);?> · <?php echo e($o['estado']);?></p></div><?php if($o['estado']==='abierto'){?><form method="post"><input type="hidden" name="accion" value="cerrar_mantenimiento"><input type="hidden" name="id" value="<?php echo (int)$o['id'];?>"><button>Cerrar orden</button></form><?php }?></article><?php }?></section>
<?php } elseif($tab==='qr'){?>
<p class="nota">El QR contiene un token aleatorio, no la matrícula directamente. El navegador requiere Internet para cargar la librería QRCode.js.</p><div class="catalogo-grid"><?php foreach($alumnos as $a){$q=$conexion->prepare('SELECT token FROM aki_credenciales WHERE matricula=?');$q->execute([$a['matricula']]);$token=$q->fetchColumn();if(!$token)continue;$url='http'.(!empty($_SERVER['HTTPS'])?'s':'').'://'.$_SERVER['HTTP_HOST'].rtrim(dirname($_SERVER['PHP_SELF']),'/').'/credencial.php?t='.$token;?><article class="material-card"><h3><?php echo e($a['nombre']);?></h3><p><?php echo e($a['matricula']);?> · <?php echo e($a['grupo']);?></p><div class="qr-code" data-url="<?php echo e($url);?>"></div><a target="_blank" rel="noopener" href="<?php echo e('credencial.php?t='.$token);?>">Abrir credencial</a></article><?php }?></div><script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script><script>document.querySelectorAll('.qr-code').forEach(x=>{if(window.QRCode)new QRCode(x,{text:x.dataset.url,width:140,height:140});});</script>
<?php } elseif($tab==='reportes'){?>
<section class="panel"><h2>Respaldos automáticos</h2><p>Se genera una copia SQL antes de cada cambio importante. Para recuperar, importa el archivo desde phpMyAdmin.</p><?php foreach($respaldos as $r){?><p>✓ <?php echo e($r['archivo']);?> · <?php echo e($r['motivo']);?> · <?php echo e($r['creado_en']);?></p><?php }?><p><a href="descargar_respaldo.php">Descargar el respaldo más reciente</a></p></section>
<section class="panel"><h2>Bitácora de movimientos</h2><div class="tabla"><table><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Detalle</th></tr><?php foreach($movimientos as $m){?><tr><td><?php echo e($m['creado_en']);?></td><td><?php echo e($m['usuario']);?></td><td><?php echo e($m['accion']);?></td><td><?php echo e($m['detalle']);?></td></tr><?php }?></table></div></section>
<section class="panel"><h2>Estadísticas por semestre</h2><?php foreach($semestres as $s){?><p><b><?php echo e($s['semestre'].' '.$s['anio']);?></b> · <?php echo (int)$s['total'];?> préstamos</p><?php }?></section>
<section class="panel"><h2>Logros de PRESTAMOS AKI</h2><?php $totalLogros=(int)$conexion->query('SELECT COUNT(*) FROM prestamos')->fetchColumn();foreach([['Primer préstamo',1],['Diez préstamos',10],['Cien préstamos',100],['Quinientos préstamos',500]] as $logro){$ok=$totalLogros>=$logro[1];?><p><?php echo $ok?'🏅':'🔒';?> <b><?php echo e($logro[0]);?></b> · <?php echo $ok?'Desbloqueado':'Meta: '.$logro[1].' préstamos';?></p><?php }?></section>
<?php } elseif($tab==='logros'){?>
<section class="panel"><h2>🏆 Logros de PRESTAMOS AKI</h2><p>Los logros se calculan con el total de préstamos registrados en la plataforma. Pulsa una medalla desbloqueada para descubrir tu premio.</p><div class="aki-logros-grid">
<?php $totalLogros=(int)$conexion->query('SELECT COUNT(*) FROM prestamos')->fetchColumn();foreach([['Primer préstamo',1,'Registra tu primer préstamo'],['Diez préstamos',10,'Registra 10 préstamos'],['Cien préstamos',100,'Registra 100 préstamos'],['Quinientos préstamos',500,'Registra 500 préstamos']] as $idx=>$logro){$ok=$totalLogros>=$logro[1];?>
<article class="aki-logro"><button type="button" class="aki-medalla <?php echo $ok?'desbloqueada':'bloqueada';?>" <?php echo $ok?'data-logro-desbloqueado="1"':'disabled';?> aria-label="<?php echo e($logro[0]);?>: <?php echo $ok?'desbloqueado':'bloqueado';?>"><span><?php echo $ok?'🏅':'🔒';?></span></button><h3><?php echo e($logro[0]);?></h3><p><?php echo $ok?'¡Desbloqueado!':e($logro[2]);?></p><small>Meta: <?php echo (int)$logro[1];?> préstamos</small></article>
<?php }?></div><p class="aki-progreso-logros">Progreso actual: <strong><?php echo $totalLogros;?></strong> préstamos registrados.</p></section>
<div class="aki-modal" id="akiLogroModal" hidden role="dialog" aria-modal="true" aria-labelledby="akiLogroTitulo"><section class="aki-modal-contenido aki-premio"><button class="aki-modal-cerrar" type="button" id="akiCerrarLogro" aria-label="Cerrar">×</button><h2 id="akiLogroTitulo">Te has ganado...</h2><img src="img/broma-logro.jpg" alt="Meme Estaa"></section></div>
<script>document.querySelectorAll('[data-logro-desbloqueado]').forEach(b=>b.addEventListener('click',()=>{document.getElementById('akiLogroModal').hidden=false;}));document.getElementById('akiCerrarLogro')?.addEventListener('click',()=>{document.getElementById('akiLogroModal').hidden=true;});document.getElementById('akiLogroModal')?.addEventListener('click',e=>{if(e.target.id==='akiLogroModal')e.currentTarget.hidden=true;});</script>
<?php } elseif($tab==='usuarios'){?>
<section class="panel"><h2>Crear usuario con permisos</h2><form method="post" class="formulario"><input type="hidden" name="accion" value="usuario"><label>Nombre completo<input name="nombre" required></label><label>Usuario<input name="usuario" required pattern="[A-Za-z0-9._-]{3,30}"></label><label>Contraseña (mínimo 8 caracteres)<input type="password" name="clave" minlength="8" required></label><fieldset><legend>Permisos</legend><?php foreach(['prestamos'=>'Préstamos','inventario'=>'Inventario','reportes'=>'Reportes','mantenimiento'=>'Mantenimiento','usuarios'=>'Usuarios'] as $k=>$v){?><label class="permiso"><input type="checkbox" name="permisos[]" value="<?php echo $k;?>"><?php echo $v;?></label><?php }?></fieldset><button>Crear cuenta</button></form></section>
<section class="panel"><h2>Cuentas existentes</h2><?php foreach($usuarios as $u){$ps=json_decode($u['permisos']??'[]',true)?:[];?><details class="fila-modulo"><summary><?php echo e($u['usuario']);?> · <?php echo ((int)($u['activo']??1)?'Activa':'Desactivada');?></summary><?php if(in_array('*',$ps,true)){?><p>Administrador principal · acceso total protegido.</p><?php }else{?><form method="post"><input type="hidden" name="accion" value="permisos"><input type="hidden" name="id" value="<?php echo (int)$u['id'];?>"><?php foreach(['prestamos','inventario','reportes','mantenimiento','usuarios'] as $k){?><label class="permiso"><input type="checkbox" name="permisos[]" value="<?php echo $k;?>" <?php echo in_array($k,$ps,true)?'checked':'';?>><?php echo ucfirst($k);?></label><?php }?><input type="hidden" name="activo" value="0"><label class="permiso"><input type="checkbox" name="activo" value="1" <?php echo (int)($u['activo']??1)?'checked':'';?>>Cuenta activa</label><button>Guardar permisos</button></form><?php }?></details><?php }?>
</section>
<?php }?>
<?php require 'pie.php';?>
