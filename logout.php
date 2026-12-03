<?php
/**
 * =====================================================================
 *  SERVINET · logout.php
 *  Cierra la sesión del usuario y lo manda al login.
 * =====================================================================
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Dejar traza antes de cerrar (si había sesión)
if (esta_logueado()) {
    registrar_bitacora('Cerró sesión', 'usuarios', 'Salida del sistema');
}

cerrar_sesion_usuario();
redirigir('login.php');
