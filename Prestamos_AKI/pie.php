<?php
?>
</main>
<footer><strong>PRÉSTAMOS AKI</strong> · Versión <?php echo APP_VERSION; ?> · «Lee con disciplina, aprende con honor»</footer>
<aside class="aki-guia" id="akiGuia" aria-live="polite" hidden>
  <img src="img/snoopy-asistente.jpg" alt="Snoopy samurái, asistente de ayuda">
  <div class="aki-mensaje"><button class="cerrar-guia" type="button" aria-label="Cerrar guía" onclick="document.getElementById('akiGuia').hidden=true;document.getElementById('akiAbrirGuia').setAttribute('aria-expanded','false')">×</button><strong>¡Soy AKI, tu guía!</strong><p id="akiTexto">Bienvenido. Soy AKI, tu guía. Puedo ayudarte a registrar préstamos, consultar alumnos y revisar devoluciones.</p><div class="aki-ayudas"><a href="index.php">Inicio</a><a href="nuevo.php">Registrar préstamo</a><a href="lista.php">Ver préstamos</a><a href="alumnos.php">Alumnos</a><a href="gestion.php">Inventario y módulos</a></div>
  <form id="akiPreguntaForm" class="aki-chat-form"><label for="akiPregunta">Pregúntame algo</label><div><input id="akiPregunta" type="text" placeholder="Ej. ¿Cómo registro una devolución?" autocomplete="off"><button type="submit">Enviar</button></div></form>
  <p id="akiRespuesta" class="aki-respuesta" aria-live="polite">Puedes preguntarme cómo registrar préstamos, alumnos, devoluciones, inventario, QR, reportes o usuarios.</p></div>
</aside>
<button class="aki-boton" type="button" id="akiAbrirGuia" aria-controls="akiGuia" aria-expanded="false"><img src="img/snoopy-asistente.jpg" alt=""> <span>Ayuda AKI</span></button>
<?php if(isset($_SESSION['usuario'])){ ?>
<div class="aki-inactivo" id="akiInactivo" hidden><section><img src="img/kirby-inactividad.jpg" alt="Kirby serio"><h2>¿Sigues ahí?</h2><p>Han pasado 3 minutos sin actividad. Confirma si deseas reanudar tu sesión.</p><button type="button" id="akiContinuar">Reanudar sesión</button> <a href="salir.php">Cerrar sesión</a></section></div>
<?php } ?>
<script>
(function(){
 const btn=document.getElementById('temaBtn');
 const saved=localStorage.getItem('aki-theme');
 if(saved==='light') document.body.classList.add('tema-claro');
 if(btn) btn.addEventListener('click',()=>{document.body.classList.toggle('tema-claro');localStorage.setItem('aki-theme',document.body.classList.contains('tema-claro')?'light':'dark');});
 const guia=document.getElementById('akiGuia'), abrirGuia=document.getElementById('akiAbrirGuia');
 if(abrirGuia&&guia){abrirGuia.addEventListener('click',()=>{guia.hidden=!guia.hidden;abrirGuia.setAttribute('aria-expanded',String(!guia.hidden));});document.addEventListener('keydown',ev=>{if(ev.key==='Escape'&&!guia.hidden){guia.hidden=true;abrirGuia.setAttribute('aria-expanded','false');}});}
 const text=document.getElementById('akiTexto');
 const path=location.pathname.toLowerCase();
 const tips=[['nuevo.php','Completa el material, la matrícula y las fechas. La fecha límite sirve para detectar devoluciones pendientes.'],['alumnos.php','Registra cada alumno con su matrícula de 14 dígitos. Después podrás asociarlo a un préstamo.'],['lista.php','Busca por material, alumno o matrícula. Los avisos rojos indican préstamos vencidos.'],['catalogo.php','Aquí puedes revisar qué materiales se prestan con mayor frecuencia.'],['reportes.php','Consulta estadísticas y descarga un reporte CSV para abrirlo en Excel.']];
 for(const t of tips){if(path.endsWith(t[0])&&text){text.textContent=t[1];break;}}

 const inactivo=document.getElementById('akiInactivo');let relojInactivo=null;
 // El aviso no debe desaparecer por un movimiento/clic accidental: solo se cierra
 // mediante el botón explícito de reanudación. El conteo comienza al cargar la página.
 function reiniciarInactividad(){
   if(!inactivo || !inactivo.hidden) return;
   clearTimeout(relojInactivo);
   relojInactivo=setTimeout(()=>{inactivo.hidden=false;document.getElementById('akiContinuar')?.focus();},180000);
 }
 if(inactivo){
   ['click','keydown','mousemove','pointerdown','touchstart','touchmove','wheel','scroll'].forEach(ev=>document.addEventListener(ev,reiniciarInactividad,{passive:true}));
   document.getElementById('akiContinuar')?.addEventListener('click',()=>{
     inactivo.hidden=true;
     clearTimeout(relojInactivo);
     reiniciarInactividad();
   });
   reiniciarInactividad();
 }
 const form=document.getElementById('akiPreguntaForm'), input=document.getElementById('akiPregunta'), answer=document.getElementById('akiRespuesta');
 const respuestas=[
  {k:['prestamo','prestar','nuevo'],r:'Para registrar un préstamo, entra a “Nuevo préstamo”, escribe el material, captura una matrícula existente o, si es su primer préstamo, deja ese campo vacío y escribe su nombre y grupo para que AKI genere una matrícula automáticamente. Después define la fecha del préstamo y su fecha límite. Pulsa Guardar. El sistema lo registra automáticamente si es la primera vez que solicita material.'},
  {k:['alumno','registr','matricula','matrícula'],r:'En “Nuevo préstamo”, si el alumno viene por primera vez, deja matrícula vacía y captura su nombre y grupo. AKI genera una matrícula única PRS-AAAA-0001 y crea su credencial QR. Si ya tiene matrícula escolar registrada, úsala normalmente.'},
  {k:['devol','regresar','entregar'],r:'Abre “Préstamos”, localiza el registro y utiliza la acción “Devolver”. El estado cambia a devuelto y el material vuelve a contarse como disponible en el inventario.'},
  {k:['buscar','historial','filtro'],r:'En “Préstamos” puedes buscar por material, nombre del alumno o matrícula y filtrar por estado. Desde ahí también puedes revisar y eliminar registros.'},
  {k:['inventario','existencia','stock','material'],r:'Abre “Módulos V2” y elige “Inventario”. Agrega el material y registra la cantidad real que tienes. AKI calcula disponibilidad restando las unidades prestadas y muestra alertas cuando llega al mínimo.'},
  {k:['dañado','danado','condicion','condición','incompleto'],r:'En Módulos V2 → Inventario puedes marcar un material como Bueno, Regular, Dañado o Incompleto. Los materiales Dañados o Incompletos no se pueden prestar.'},
  {k:['mantenimiento','reparar','reparacion','reparación'],r:'En Módulos V2 → Mantenimiento abre una orden, selecciona el material y describe el problema. Mientras la orden esté abierta, ese material queda bloqueado para nuevos préstamos.'},
  {k:['qr','credencial','codigo','código'],r:'En Módulos V2 → Credenciales QR encontrarás un código por alumno. El QR usa un token aleatorio y abre una credencial digital con sus datos escolares básicos.'},
  {k:['reporte','excel','csv','pdf','estadistica','estadística','semestre'],r:'En “Reportes” puedes consultar los indicadores y descargar CSV para Excel. En Módulos V2 → Bitácora y respaldos encontrarás los movimientos, respaldos y resumen por semestre. Para imprimir a PDF usa la opción de impresión del navegador cuando esté disponible.'},
  {k:['respaldo','copia','backup'],r:'AKI crea respaldos SQL antes de operaciones importantes. En Módulos V2 → Bitácora y respaldos puedes consultar la lista y descargar el respaldo más reciente. Guárdalo en un lugar seguro.'},
  {k:['usuario','permiso','cuenta','contraseña','contrasena'],r:'En Módulos V2 → Usuarios, una cuenta administradora puede crear usuarios y asignar permisos por módulo. Las contraseñas se guardan con password_hash de PHP.'},
  {k:['tema','oscuro','claro','color'],r:'Usa el botón “Tema” de la barra superior para alternar entre tema claro y oscuro. La preferencia se guarda en este navegador.'},
  {k:['hola','buenos dias','buenas','ayuda'],r:'¡Hola! Soy AKI, tu guía samurái. Puedo orientarte sobre préstamos, alumnos, devoluciones, inventario, mantenimiento, credenciales QR, reportes, respaldos y usuarios. ¿Qué necesitas saber?'}
 ];
 if(form) form.addEventListener('submit',ev=>{ev.preventDefault();const q=(input.value||'').toLocaleLowerCase('es-MX').normalize('NFD').replace(/[\u0300-\u036f]/g,'');if(!q.trim())return;let best=null,score=0;for(const item of respuestas){let n=0;for(const word of item.k){const w=word.normalize('NFD').replace(/[\u0300-\u036f]/g,'');if(q.includes(w))n++;}if(n>score){score=n;best=item;}}answer.textContent=best?best.r:'Todavía no tengo una respuesta específica para esa pregunta. Intenta mencionar el módulo (préstamos, alumnos, inventario, QR, mantenimiento, reportes o usuarios) o formula la duda de otra manera.';input.value='';});

})();
</script>
</body>
</html>
