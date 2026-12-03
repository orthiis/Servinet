<?php
/**
 * =====================================================================
 *  SERVINET · index.php
 *  Puerta de entrada: si hay sesión, va al dashboard; si no, al login.
 * =====================================================================
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

redirigir(esta_logueado() ? 'dashboard.php' : 'login.php');
