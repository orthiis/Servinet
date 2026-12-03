<?php
/**
 * =====================================================================
 *  SERVINET · includes/header.php
 *  Cabecera compartida: <head> + apertura del shell + barra superior.
 * ---------------------------------------------------------------------
 *  Cada módulo (dashboard.php, clientes.php, etc.) hace al inicio:
 *
 *      $titulo_pagina = 'Dashboard';      // opcional, para el <title>
 *      $modulo_actual = 'dashboard';      // clave del módulo (permisos)
 *      require_once __DIR__ . '/includes/header.php';
 *
 *  ...luego escribe su contenido, y al final incluye footer.php.
 *
 *  Este archivo ya carga config, conexión, funciones y auth, y EXIGE
 *  sesión iniciada (requerir_login). Si se define $modulo_actual,
 *  también verifica el permiso de "ver" ese módulo.
 * =====================================================================
 */

// --- Dependencias base (rutas relativas a /includes) ---
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

// --- Seguridad: exigir sesión y, si aplica, permiso del módulo ---
requerir_login();
if (!empty($modulo_actual)) {
    requerir_permiso($modulo_actual, 'ver');
}

// --- Datos del usuario en sesión para la barra superior ---
$svn_user   = usuario_actual() ?? [];
$svn_nombre = $svn_user['nombre']     ?? 'Usuario';
$svn_rol    = $svn_user['rol_nombre'] ?? '';
// Iniciales para el avatar (ej: "Admin Servinet" -> "AS")
$svn_partes = preg_split('/\s+/', trim($svn_nombre));
$svn_inic   = strtoupper(mb_substr($svn_partes[0] ?? 'U', 0, 1));
if (count($svn_partes) > 1) {
    $svn_inic .= strtoupper(mb_substr(end($svn_partes), 0, 1));
}

$svn_titulo = isset($titulo_pagina) ? ($titulo_pagina . ' · ' . APP_NAME) : APP_NAME;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($svn_titulo) ?></title>

<!-- Aplicar el tema guardado ANTES de pintar, para evitar parpadeo -->
<script>
  (function(){
    try{
      if(localStorage.getItem('servinet_tema')==='dark'){
        document.documentElement.setAttribute('data-theme','dark');
      }
    }catch(e){}
  })();
</script>

<!-- Tipografía y librerías (CDN, igual que las maquetas) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.1/dist/apexcharts.min.js"></script>

<!-- Estilos propios (tokens de color y tema claro/oscuro) -->
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>

<!-- ============ SHELL: SIDEBAR + COLUMNA PRINCIPAL ============ -->
<div class="svn-shell">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <!-- ============ COLUMNA PRINCIPAL ============ -->
    <div class="svn-main">

        <!-- ============ BARRA SUPERIOR ============ -->
        <header class="svn-topbar">
            <!-- botón hamburguesa (solo móvil) -->
            <button class="svn-icon-btn svn-burger" data-action="sidebar" title="Menú">
                <i class="bi bi-list"></i>
            </button>

            <!-- búsqueda global -->
            <div class="svn-search svn-dropwrap" style="width:340px;max-width:34vw;">
                <div style="display:flex;align-items:center;gap:10px;background:var(--hover);border:1px solid var(--border);border-radius:11px;padding:9px 14px;">
                    <i class="bi bi-search" style="color:var(--text2);font-size:15px;"></i>
                    <input id="svn-busqueda-global"
                           placeholder="Buscar productos, clientes, reparaciones…"
                           autocomplete="off"
                           style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13.5px;color:var(--text);" />
                </div>
                <div class="svn-dropdown" id="svn-buscar-result" style="min-width:340px;max-height:380px;overflow-y:auto;"></div>
            </div>

            <div style="flex:1;"></div>

            <!-- botón Nueva Venta -->
            <?php if (puede('pos', 'ver')): ?>
            <a href="<?= url('pos.php') ?>" class="svn-hide-sm"
               style="display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;text-decoration:none;font-weight:700;font-size:13.5px;padding:10px 16px;border-radius:11px;box-shadow:0 8px 16px rgba(13,202,168,.32);">
                <i class="bi bi-bag-check-fill"></i>Nueva Venta
            </a>
            <?php endif; ?>

            <!-- notificaciones -->
            <div class="svn-dropwrap">
                <button class="svn-icon-btn" data-drop="svn-notif" title="Notificaciones"
                        style="position:relative;">
                    <i class="bi bi-bell"></i>
                    <span id="svn-notif-badge" style="display:none;position:absolute;top:6px;right:6px;min-width:16px;height:16px;padding:0 4px;border-radius:9px;background:#EF4444;color:#fff;font-size:10px;font-weight:700;align-items:center;justify-content:center;">0</span>
                </button>
                <div class="svn-dropdown" id="svn-notif" style="min-width:300px;">
                    <div class="svn-drop-head" style="display:flex;justify-content:space-between;align-items:center;">
                        <strong style="font-size:14px;">Notificaciones</strong>
                    </div>
                    <div id="svn-notif-list"><div style="padding:14px;text-align:center;color:var(--text2);font-size:12.5px;">Cargando…</div></div>
                </div>
            </div>

            <!-- tema claro/oscuro -->
            <button class="svn-icon-btn" data-action="tema" title="Cambiar tema">
                <i class="bi bi-moon-stars" data-theme-icon></i>
            </button>

            <!-- pantalla completa -->
            <button class="svn-icon-btn svn-hide-sm" data-action="fullscreen" title="Pantalla completa"
                    style="font-size:16px;">
                <i class="bi bi-arrows-fullscreen"></i>
            </button>

            <div style="width:1px;height:30px;background:var(--border);"></div>

            <!-- avatar + menú de usuario -->
            <div class="svn-dropwrap">
                <div data-drop="svn-usermenu" style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                    <div style="width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;"><?= e($svn_inic) ?></div>
                    <div class="svn-hide-sm" style="line-height:1.2;">
                        <div style="font-weight:700;font-size:13.5px;color:var(--text);"><?= e($svn_nombre) ?></div>
                        <div style="font-size:11.5px;color:var(--text2);"><?= e($svn_rol) ?></div>
                    </div>
                    <i class="bi bi-chevron-down svn-hide-sm" style="color:var(--text2);font-size:12px;"></i>
                </div>
                <div class="svn-dropdown" id="svn-usermenu">
                    <div class="svn-drop-head">
                        <div style="font-weight:700;font-size:13.5px;"><?= e($svn_nombre) ?></div>
                        <div style="font-size:11.5px;color:var(--text2);"><?= e($svn_user['email'] ?? '') ?></div>
                    </div>
                    <a href="<?= url('usuarios.php') ?>"><i class="bi bi-person"></i> Mi Perfil</a>
                    <a href="<?= url('configuracion.php') ?>"><i class="bi bi-gear"></i> Configuración</a>
                    <a href="<?= url('logout.php') ?>" class="danger"><i class="bi bi-box-arrow-right"></i> Cerrar Sesión</a>
                </div>
            </div>
        </header>

        <!-- ============ CONTENIDO DE LA PÁGINA ============ -->
        <main class="svn-content">
