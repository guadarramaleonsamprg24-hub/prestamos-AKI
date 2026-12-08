<?php
// ======================================================================
// login.php · RF-06: pedir usuario y contraseña antes de capturar.
// Si son correctos, el servidor guarda el usuario en la SESIÓN.
// ======================================================================

// ===== SECCIÓN 1 · CONFIGURACIÓN Y CONEXIÓN =====
require 'config.php';      // aquí se inicia la sesión (session_start)
require 'conexion.php';
require 'funciones.php';

// ===== SECCIÓN 2 · DATOS: REVISAR USUARIO Y CONTRASEÑA =====
$usuario = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $clave   = $_POST['clave'] ?? '';

    // Se busca al usuario por su nombre (consulta preparada)
    $sql = $conexion->prepare('SELECT * FROM usuarios WHERE usuario = ?');
    $sql->execute([$usuario]);
    $fila = $sql->fetch();   // la fila del usuario, o false si no existe

    // La contraseña NO se guarda tal cual: se guarda un «resumen» cifrado.
    // password_verify() compara lo que se escribió con ese resumen.
    if ($fila && password_verify($clave, $fila['clave'])) {
        $_SESSION['usuario'] = $fila['usuario'];   // el servidor ya «recuerda» quién es
        $_SESSION['usuario_id'] = (int)$fila['id'];
        $_SESSION['permisos'] = [];
        try {
            $qp=$conexion->prepare('SELECT permisos, activo FROM aki_usuarios_permisos WHERE usuario_id=?');
            $qp->execute([(int)$fila['id']]);
            $perm=$qp->fetch();
            if($perm && !(int)$perm['activo']) { session_destroy(); header('Location: login.php?error=desactivado'); exit; }
            if($perm) $_SESSION['permisos']=json_decode($perm['permisos'],true) ?: [];
        } catch(Throwable $e) { $_SESSION['permisos']=['*']; }
        header('Location: lista.php');
        exit;
    }
    $error = 'Usuario o contraseña incorrectos.';
}

// ===== SECCIÓN 3 · ENCABEZADO =====
$titulo = 'Acceso';
require 'encabezado.php';
?>
<!-- ===== SECCIÓN 4 · CONTENIDO DE LA PÁGINA ===== -->
<h1>Acceso</h1>

<?php if ($error != '') { ?>
  <div class="aki-modal" id="akiErrorModal" role="alertdialog" aria-modal="true" aria-labelledby="akiErrorTitulo">
    <section class="aki-modal-contenido aki-error-contenido">
      <button class="aki-modal-cerrar" type="button" aria-label="Cerrar" onclick="document.getElementById('akiErrorModal').remove()">×</button>
      <img src="img/perro-error.jpg" alt="Perro chihuahua: Que ases">
      <h2 id="akiErrorTitulo">No se pudo iniciar sesión</h2>
      <p><?php echo e($error); ?></p>
      <button type="button" onclick="document.getElementById('akiErrorModal').remove();document.getElementById('claveAcceso').focus()">Intentar de nuevo</button>
    </section>
  </div>
<?php } ?>

<form method="post" action="login.php" class="formulario">
  <label>Usuario
    <input type="text" name="usuario" value="<?php echo e($usuario); ?>">
  </label>
  <label>Contraseña
    <div class="campo-clave"><input id="claveAcceso" type="password" name="clave"><button type="button" id="verClave" aria-label="Mostrar contraseña">Mostrar</button></div>
  </label>
  <button type="submit">Entrar</button>
</form>

<!-- ===== SECCIÓN 5 · PIE ===== -->
<script>
document.getElementById('verClave')?.addEventListener('click',function(){const c=document.getElementById('claveAcceso');const ver=c.type==='password';c.type=ver?'text':'password';this.textContent=ver?'Ocultar':'Mostrar';this.setAttribute('aria-label',ver?'Ocultar contraseña':'Mostrar contraseña');});
</script>
<?php require 'pie.php'; ?>
