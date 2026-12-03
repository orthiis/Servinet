<?php
/**
 * =====================================================================
 *  SERVINET · login.php
 *  Inicio de sesión unificado (5 roles). Login REAL:
 *    - permite entrar con NOMBRE DE USUARIO **o** CORREO ELECTRÓNICO
 *    - valida la contraseña con password_verify
 *    - crea la sesión, guarda el último acceso y deja traza en bitácora
 *    - "Mantener sesión iniciada": alarga la cookie de sesión 30 días
 *  Diseño split premium (marca a la izquierda) basado en login-modelo.html,
 *  con tema claro/oscuro, mostrar/ocultar contraseña y modal de recuperación.
 * =====================================================================
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Si ya hay sesión iniciada, ir directo al dashboard.
if (esta_logueado()) {
    redirigir('dashboard.php');
}

$error    = '';
$usuario  = '';
$recordar = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = trim((string)($_POST['usuario'] ?? ''));
    $clave    = $_POST['password'] ?? '';
    $recordar = !empty($_POST['recordar']);

    if ($usuario === '' || $clave === '') {
        $error = 'Escribe tu usuario o correo y la contraseña.';
    } else {
        // Buscar el usuario activo por NOMBRE DE USUARIO o CORREO.
        $fila = db_uno(
            "SELECT u.*, r.nombre AS rol_nombre
               FROM usuarios u
               JOIN roles r ON r.id = u.rol_id
              WHERE (u.usuario = ? OR u.email = ?) AND u.estatus = 'activo'
              LIMIT 1",
            [$usuario, $usuario]
        );

        if ($fila && password_verify($clave, $fila['password_hash'])) {
            // Login correcto: iniciar sesión
            iniciar_sesion_usuario($fila);

            // "Mantener sesión iniciada": alarga la cookie de sesión 30 días.
            if ($recordar) {
                $p = session_get_cookie_params();
                @setcookie(session_name(), session_id(), [
                    'expires'  => time() + 60 * 60 * 24 * 30,
                    'path'     => $p['path'] ?: '/',
                    'domain'   => $p['domain'] ?? '',
                    'secure'   => !empty($_SERVER['HTTPS']),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }

            // Guardar el último acceso
            db_ejecutar("UPDATE usuarios SET ultimo_acceso = ? WHERE id = ?",
                [ahora(), $fila['id']]);
            // Registrar en la bitácora
            registrar_bitacora('Inició sesión', 'usuarios', 'Acceso al sistema');
            redirigir('dashboard.php');
        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Iniciar sesión · <?= e(APP_NAME) ?></title>
<script>
  (function(){ try{ if(localStorage.getItem('servinet_tema')==='dark')
    document.documentElement.setAttribute('data-theme','dark'); }catch(e){} })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
  *{box-sizing:border-box;}
  body{margin:0;}
  @keyframes svnFade{from{opacity:0;transform:translateY(14px);}to{opacity:1;transform:translateY(0);}}
  .svn-login{ min-height:100vh; display:flex; font-family:'Plus Jakarta Sans',system-ui,sans-serif; color:var(--text); background:var(--bg); }
  .svn-brand{ width:46%; flex-shrink:0; position:relative; overflow:hidden;
    background:linear-gradient(150deg,#16213E 0%,#1B2B52 55%,#0E7E6B 130%);
    display:flex; flex-direction:column; justify-content:space-between; padding:48px 52px; }
  .svn-field{ display:flex; align-items:center; gap:11px; background:var(--bg); border:1px solid var(--border); border-radius:12px; padding:13px 14px; }
  .svn-field:focus-within{ border-color:#0DCAA8; box-shadow:0 0 0 3px rgba(13,202,168,.15); }
  .svn-field input{ flex:1; border:none; background:transparent; outline:none; font-family:inherit; font-size:14px; color:var(--text); }
  .svn-toggle{ position:relative; width:42px; height:23px; border-radius:13px; border:none; cursor:pointer; background:#CBD5E1; transition:background .15s; padding:0; flex-shrink:0; }
  .svn-toggle.on{ background:#0DCAA8; }
  .svn-toggle .knob{ position:absolute; top:3px; left:3px; width:17px; height:17px; border-radius:50%; background:#fff; transition:left .15s; box-shadow:0 1px 2px rgba(0,0,0,.3); }
  .svn-toggle.on .knob{ left:22px; }
  .svn-rolbtn{ display:inline-flex; align-items:center; justify-content:center; gap:8px; background:var(--surface); border:1px solid var(--border); color:var(--text); font-weight:700; font-size:13px; padding:11px; border-radius:11px; cursor:pointer; font-family:inherit; transition:border-color .15s; }
  .svn-rolbtn:hover{ border-color:#0DCAA8; }
  @media (max-width:880px){ .svn-brand{ display:none; } .svn-formwrap{ max-width:440px !important; } }
</style>
</head>
<body>
<div class="svn-login">

  <!-- ============ IZQUIERDA · MARCA ============ -->
  <div class="svn-brand">
    <div style="position:absolute;top:-80px;right:-60px;width:300px;height:300px;border-radius:50%;background:radial-gradient(circle,rgba(13,202,168,.35),transparent 70%);"></div>
    <div style="position:absolute;bottom:-120px;left:-90px;width:360px;height:360px;border-radius:50%;background:radial-gradient(circle,rgba(59,130,246,.25),transparent 70%);"></div>

    <div style="position:relative;display:flex;align-items:center;gap:14px;">
      <div style="width:50px;height:50px;border-radius:15px;background:linear-gradient(135deg,#0DCAA8,#00B894);display:flex;align-items:center;justify-content:center;box-shadow:0 10px 24px rgba(13,202,168,.45);"><i class="bi bi-cpu-fill" style="color:#fff;font-size:26px;"></i></div>
      <div style="line-height:1.1;"><div style="color:#fff;font-weight:800;font-size:21px;letter-spacing:-.4px;">Servinet</div><div style="color:#0DCAA8;font-weight:700;font-size:11.5px;letter-spacing:2px;">ELECTRÓNICA · TALLER</div></div>
    </div>

    <div style="position:relative;">
      <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16);border-radius:30px;padding:7px 14px;margin-bottom:24px;"><span style="width:8px;height:8px;border-radius:50%;background:#0DCAA8;"></span><span style="color:#CFE9E2;font-size:12px;font-weight:700;letter-spacing:.3px;">Sistema de Facturación · DGII</span></div>
      <h1 style="margin:0 0 16px;color:#fff;font-size:38px;line-height:1.12;font-weight:800;letter-spacing:-.8px;">Bienvenido de nuevo a tu centro de control.</h1>
      <p style="margin:0;color:#AEBCD6;font-size:15.5px;line-height:1.6;max-width:420px;font-weight:500;">Gestiona ventas, reparaciones, inventario y facturación electrónica desde un solo lugar. Tu negocio, organizado y al día.</p>

      <div style="display:flex;flex-direction:column;gap:14px;margin-top:32px;">
        <div style="display:flex;align-items:center;gap:13px;"><div style="width:38px;height:38px;border-radius:11px;background:rgba(13,202,168,.18);color:#0DCAA8;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0;"><i class="bi bi-bag-check-fill"></i></div><span style="color:#DCE6F5;font-size:14px;font-weight:600;">Punto de venta y reparaciones</span></div>
        <div style="display:flex;align-items:center;gap:13px;"><div style="width:38px;height:38px;border-radius:11px;background:rgba(59,130,246,.2);color:#7DAEFF;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0;"><i class="bi bi-file-earmark-check-fill"></i></div><span style="color:#DCE6F5;font-size:14px;font-weight:600;">Comprobantes fiscales (NCF / e-CF)</span></div>
        <div style="display:flex;align-items:center;gap:13px;"><div style="width:38px;height:38px;border-radius:11px;background:rgba(139,92,246,.2);color:#B79CFF;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0;"><i class="bi bi-robot"></i></div><span style="color:#DCE6F5;font-size:14px;font-weight:600;">Asistente con IA integrada</span></div>
      </div>
    </div>

    <div style="position:relative;color:#7E8FB0;font-size:12px;font-weight:500;">&copy; <?= date('Y') ?> Servinet · República Dominicana 🇩🇴</div>
  </div>

  <!-- ============ DERECHA · FORMULARIO ============ -->
  <div style="flex:1;min-width:0;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:40px 24px;position:relative;">
    <button type="button" id="svn-theme-btn" title="Cambiar tema" style="position:absolute;top:24px;right:24px;width:42px;height:42px;border:1px solid var(--border);border-radius:12px;background:var(--surface);color:var(--text);cursor:pointer;font-size:17px;"><i class="bi bi-moon-stars" id="svn-theme-ic"></i></button>

    <div class="svn-formwrap" style="width:100%;max-width:400px;animation:svnFade .5s ease;">
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:30px;">
        <div style="width:44px;height:44px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);display:flex;align-items:center;justify-content:center;box-shadow:0 8px 18px rgba(13,202,168,.4);"><i class="bi bi-cpu-fill" style="color:#fff;font-size:22px;"></i></div>
        <div style="line-height:1.1;"><div style="color:var(--text);font-weight:800;font-size:18px;letter-spacing:-.3px;">Servinet</div><div style="color:#0DCAA8;font-weight:700;font-size:10.5px;letter-spacing:1.5px;">ELECTRÓNICA · TALLER</div></div>
      </div>

      <h2 style="margin:0 0 6px;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Iniciar sesión</h2>
      <p style="margin:0 0 26px;font-size:14px;color:var(--text2);font-weight:500;">Ingresa tus credenciales para acceder al sistema.</p>

      <?php if ($error !== ''): ?>
      <div style="display:flex;align-items:center;gap:10px;background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#EF4444;border-radius:11px;padding:11px 14px;font-size:13.5px;font-weight:600;margin-bottom:18px;">
          <i class="bi bi-exclamation-circle-fill"></i><?= e($error) ?>
      </div>
      <?php endif; ?>

      <form method="post" autocomplete="off">
        <!-- usuario o correo -->
        <label style="display:block;font-size:12.5px;font-weight:700;color:var(--text);margin-bottom:7px;">Usuario o correo electrónico</label>
        <div class="svn-field">
          <i class="bi bi-person" style="color:var(--text2);font-size:15px;"></i>
          <input type="text" name="usuario" value="<?= e($usuario) ?>" placeholder="admin  ·  admin@servinet.com.do" autofocus required>
        </div>

        <!-- contraseña -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-top:18px;margin-bottom:7px;">
          <label style="font-size:12.5px;font-weight:700;color:var(--text);">Contraseña</label>
          <span id="svn-recover-open" style="font-size:12px;font-weight:700;color:#0DCAA8;cursor:pointer;">¿Olvidaste tu contraseña?</span>
        </div>
        <div class="svn-field">
          <i class="bi bi-lock" style="color:var(--text2);font-size:15px;"></i>
          <input type="password" name="password" id="svn-pass" placeholder="••••••••" required>
          <button type="button" id="svn-pass-toggle" style="border:none;background:transparent;color:var(--text2);cursor:pointer;font-size:15px;padding:0;display:flex;"><i class="bi bi-eye"></i></button>
        </div>

        <!-- mantener sesión -->
        <div style="display:flex;align-items:center;margin-top:18px;">
          <input type="hidden" name="recordar" id="svn-recordar-inp" value="<?= $recordar ? '1' : '0' ?>">
          <button type="button" id="svn-recordar" class="svn-toggle <?= $recordar ? 'on' : '' ?>"><span class="knob"></span></button>
          <span style="font-size:13px;font-weight:600;color:var(--text);margin-left:9px;">Mantener sesión iniciada</span>
        </div>

        <!-- entrar -->
        <button type="submit" style="margin-top:24px;width:100%;display:inline-flex;align-items:center;justify-content:center;gap:9px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:15px;padding:14px;border-radius:13px;cursor:pointer;font-family:inherit;box-shadow:0 10px 22px rgba(13,202,168,.35);"><i class="bi bi-box-arrow-in-right"></i>Entrar al sistema</button>
      </form>

      <!-- divisor -->
      <div style="display:flex;align-items:center;gap:14px;margin:24px 0;">
        <div style="flex:1;height:1px;background:var(--border);"></div>
        <span style="font-size:11.5px;color:var(--text2);font-weight:600;">o continúa con</span>
        <div style="flex:1;height:1px;background:var(--border);"></div>
      </div>

      <!-- accesos rápidos -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
        <button type="button" class="svn-rolbtn" id="svn-pin"><i class="bi bi-shield-lock" style="color:#EF4444;"></i>PIN de cajero</button>
        <button type="button" class="svn-rolbtn" id="svn-huella"><i class="bi bi-fingerprint" style="color:#3B82F6;"></i>Biométrico</button>
      </div>

      <p style="margin:26px 0 0;text-align:center;font-size:12.5px;color:var(--text2);font-weight:500;">¿Problemas para acceder? <span id="svn-soporte" style="color:#0DCAA8;font-weight:700;cursor:pointer;">Contacta a soporte</span></p>
    </div>

    <div style="position:absolute;bottom:22px;font-size:11.5px;color:var(--text2);font-weight:500;">Servinet · Diseñado por Orthiis · v1.0</div>
  </div>
</div>

<!-- ===== MODAL: RECUPERAR CONTRASEÑA ===== -->
<div id="svn-recover" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;font-family:'Plus Jakarta Sans',sans-serif;">
  <div style="width:460px;max-width:100%;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
    <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);">
      <div style="display:flex;align-items:center;gap:12px;"><div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;"><i class="bi bi-key"></i></div><div><div style="font-size:18px;font-weight:800;color:var(--text);">Recuperar contraseña</div><div style="font-size:12px;color:var(--text2);">Te enviaremos un enlace de acceso</div></div></div>
      <button type="button" class="svn-recover-close" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button>
    </div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:14px;">
      <p style="margin:0;font-size:13px;color:var(--text2);font-weight:500;line-height:1.55;">Ingresa el correo asociado a tu cuenta y te enviaremos instrucciones para restablecer tu contraseña.</p>
      <div>
        <label style="display:block;font-size:12.5px;font-weight:700;color:var(--text);margin-bottom:7px;">Correo electrónico</label>
        <div class="svn-field" style="background:var(--bg);">
          <i class="bi bi-envelope" style="color:var(--text2);font-size:15px;"></i>
          <input id="svn-recover-email" type="email" placeholder="tucorreo@servinet.com.do">
        </div>
      </div>
      <div style="display:flex;align-items:center;gap:11px;background:rgba(59,130,246,.08);border:1px solid rgba(59,130,246,.25);border-radius:11px;padding:11px 14px;">
        <i class="bi bi-shield-check" style="color:#3B82F6;font-size:16px;"></i>
        <span style="font-size:12px;color:var(--text2);font-weight:500;">El enlace de recuperación expira en 30 minutos por seguridad.</span>
      </div>
    </div>
    <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);">
      <button type="button" class="svn-recover-close" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button>
      <button type="button" id="svn-recover-send" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-send"></i>Enviar enlace</button>
    </div>
  </div>
</div>

<script>
(function(){
  function $(id){ return document.getElementById(id); }
  var verde = '#0DCAA8';

  // ---- Tema claro/oscuro (clave 'servinet_tema', consistente con la app) ----
  function aplicarTema(t){
    var ic = $('svn-theme-ic');
    if(t==='dark'){ document.documentElement.setAttribute('data-theme','dark'); if(ic) ic.className='bi bi-sun-fill'; }
    else { document.documentElement.removeAttribute('data-theme'); if(ic) ic.className='bi bi-moon-stars'; }
  }
  try{ aplicarTema(localStorage.getItem('servinet_tema')==='dark'?'dark':'light'); }catch(e){}
  $('svn-theme-btn').addEventListener('click', function(){
    var dark = document.documentElement.getAttribute('data-theme')==='dark';
    var nuevo = dark ? 'light' : 'dark';
    try{ localStorage.setItem('servinet_tema', nuevo); }catch(e){}
    aplicarTema(nuevo);
  });

  // ---- Mostrar / ocultar contraseña ----
  $('svn-pass-toggle').addEventListener('click', function(){
    var p = $('svn-pass'); var ver = p.type==='password';
    p.type = ver ? 'text' : 'password';
    this.querySelector('i').className = 'bi ' + (ver ? 'bi-eye-slash' : 'bi-eye');
  });

  // ---- Mantener sesión iniciada ----
  $('svn-recordar').addEventListener('click', function(){
    var on = this.classList.toggle('on');
    $('svn-recordar-inp').value = on ? '1' : '0';
  });

  // ---- Modal recuperar ----
  function abrir(){ $('svn-recover').style.display='flex'; }
  function cerrar(){ $('svn-recover').style.display='none'; }
  $('svn-recover-open').addEventListener('click', abrir);
  document.querySelectorAll('.svn-recover-close').forEach(function(b){ b.addEventListener('click', cerrar); });
  $('svn-recover').addEventListener('click', function(e){ if(e.target===this) cerrar(); });
  $('svn-recover-send').addEventListener('click', function(){
    var em = ($('svn-recover-email').value||'').trim();
    if(!em){ Swal.fire({icon:'warning',title:'Falta el correo',text:'Escribe el correo de tu cuenta.',confirmButtonColor:verde}); return; }
    cerrar();
    Swal.fire({icon:'success',title:'Enlace enviado',text:'Si el correo existe, recibirás instrucciones para restablecer tu contraseña.',confirmButtonColor:verde});
  });

  // ---- Accesos rápidos / soporte ----
  $('svn-pin').addEventListener('click', function(){ Swal.fire({icon:'info',title:'Acceso por PIN',text:'Modo de acceso rápido para cajeros. Configúralo en Usuarios.',confirmButtonColor:verde}); });
  $('svn-huella').addEventListener('click', function(){ Swal.fire({icon:'info',title:'Acceso biométrico',text:'Inicio de sesión con huella / Face ID (disponible próximamente).',confirmButtonColor:verde}); });
  $('svn-soporte').addEventListener('click', function(){ Swal.fire({icon:'question',title:'Soporte Servinet',html:'Escríbenos a <b>soporte@servinet.com.do</b><br>o llama al <b>809-555-0100</b>.',confirmButtonColor:verde}); });
})();
</script>
</body>
</html>
