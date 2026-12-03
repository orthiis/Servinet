<?php
/**
 * =====================================================================
 *  SERVINET · includes/auth.php
 *  Control de sesión, autenticación y permisos por rol
 * ---------------------------------------------------------------------
 *  Este archivo es el "portero" del sistema. Se incluye al inicio de
 *  CADA página protegida (dashboard.php, clientes.php, etc.) y de cada
 *  endpoint AJAX. Hace tres cosas:
 *    1. Arranca la sesión de forma segura.
 *    2. Verifica que haya un usuario con sesión iniciada (si no, manda
 *       al login).
 *    3. Ofrece funciones para preguntar "¿este usuario puede ver/crear/
 *       editar/eliminar en tal módulo?" leyendo la tabla `permisos`.
 *
 *  Uso al inicio de una página protegida:
 *      require_once __DIR__ . '/config/config.php';
 *      require_once __DIR__ . '/config/conexion.php';
 *      require_once __DIR__ . '/includes/functions.php';
 *      require_once __DIR__ . '/includes/auth.php';
 *      requerir_login();                 // exige sesión iniciada
 *      requerir_permiso('clientes','ver');// exige permiso de ver el módulo
 * =====================================================================
 */

if (!defined('MONEDA')) {
    require_once dirname(__DIR__) . '/config/config.php';
}
if (!class_exists('Conexion')) {
    require_once dirname(__DIR__) . '/config/conexion.php';
}
if (!function_exists('redirigir')) {
    require_once __DIR__ . '/functions.php';
}

/* =====================================================================
 *  1) ARRANQUE SEGURO DE LA SESIÓN
 * ===================================================================== */

if (session_status() === PHP_SESSION_NONE) {
    // Cookie de sesión con opciones de seguridad razonables.
    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') == 443);

    session_name(defined('SESSION_NAME') ? SESSION_NAME : 'SERVINET_SESS');
    session_set_cookie_params([
        'lifetime' => defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 0,
        'path'     => '/',
        'httponly' => true,      // la cookie no es accesible por JavaScript
        'secure'   => $esHttps,  // solo por HTTPS cuando esté disponible
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* =====================================================================
 *  2) FUNCIONES DE AUTENTICACIÓN
 * ===================================================================== */

if (!function_exists('esta_logueado')) {
    /** ¿Hay un usuario con sesión iniciada? */
    function esta_logueado(): bool
    {
        return !empty($_SESSION['usuario']['id']);
    }
}

if (!function_exists('usuario_actual')) {
    /**
     * Devuelve el arreglo del usuario en sesión (o null).
     * Contiene: id, nombre, usuario, email, rol_id, rol_nombre, foto.
     */
    function usuario_actual(): ?array
    {
        return $_SESSION['usuario'] ?? null;
    }
}

if (!function_exists('usuario_id')) {
    /** ID del usuario en sesión (o 0). */
    function usuario_id(): int
    {
        return (int) ($_SESSION['usuario']['id'] ?? 0);
    }
}

if (!function_exists('rol_id')) {
    /** ID del rol del usuario en sesión (o 0). */
    function rol_id(): int
    {
        return (int) ($_SESSION['usuario']['rol_id'] ?? 0);
    }
}

if (!function_exists('es_admin')) {
    /** ¿El usuario es Administrador (rol 1)? Tiene acceso total. */
    function es_admin(): bool
    {
        return rol_id() === 1;
    }
}

if (!function_exists('iniciar_sesion_usuario')) {
    /**
     * Guarda en la sesión los datos del usuario tras un login válido.
     * Lo usará login.php (Fase 1). Aquí lo dejamos listo.
     * @param array $usuario  Fila de la tabla usuarios (con rol_nombre)
     */
    function iniciar_sesion_usuario(array $usuario): void
    {
        // Regenerar el ID de sesión evita el robo de sesión (fijación).
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id'         => (int) $usuario['id'],
            'nombre'     => $usuario['nombre']      ?? '',
            'usuario'    => $usuario['usuario']     ?? '',
            'email'      => $usuario['email']       ?? '',
            'rol_id'     => (int) ($usuario['rol_id'] ?? 0),
            'rol_nombre' => $usuario['rol_nombre']  ?? '',
            'foto'       => $usuario['foto']        ?? null,
        ];
        $_SESSION['inicio'] = time();
        // Cargar y cachear los permisos del rol en la sesión.
        cargar_permisos_en_sesion();
    }
}

if (!function_exists('cerrar_sesion_usuario')) {
    /** Cierra la sesión por completo (lo usará logout.php). */
    function cerrar_sesion_usuario(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}

if (!function_exists('requerir_login')) {
    /**
     * Exige que haya sesión iniciada. Si no, redirige al login
     * (o responde 401 en JSON si es una petición AJAX).
     */
    function requerir_login(): void
    {
        if (esta_logueado()) {
            return;
        }
        if (es_peticion_ajax()) {
            json_error('Tu sesión expiró. Vuelve a iniciar sesión.', 401);
        }
        redirigir('login.php');
    }
}

/* =====================================================================
 *  3) PERMISOS POR ROL (tabla `permisos` × `modulos`)
 * ===================================================================== */

if (!function_exists('cargar_permisos_en_sesion')) {
    /**
     * Lee de la BD todos los permisos del rol del usuario y los guarda
     * en $_SESSION['permisos'] como:
     *   [ 'clientes' => ['ver'=>1,'crear'=>1,'editar'=>1,'eliminar'=>0], ... ]
     * Así no consultamos la BD en cada verificación.
     */
    function cargar_permisos_en_sesion(): void
    {
        $_SESSION['permisos'] = [];
        $rol = rol_id();
        if ($rol === 0) {
            return;
        }
        try {
            $filas = db_todo(
                "SELECT m.clave, p.ver, p.crear, p.editar, p.eliminar
                   FROM permisos p
                   JOIN modulos m ON m.id = p.modulo_id
                  WHERE p.rol_id = ?",
                [$rol]
            );
            foreach ($filas as $f) {
                $_SESSION['permisos'][$f['clave']] = [
                    'ver'      => (int) $f['ver'],
                    'crear'    => (int) $f['crear'],
                    'editar'   => (int) $f['editar'],
                    'eliminar' => (int) $f['eliminar'],
                ];
            }
        } catch (Throwable $e) {
            $_SESSION['permisos'] = [];
        }
    }
}

if (!function_exists('puede')) {
    /**
     * Pregunta si el usuario actual tiene un permiso sobre un módulo.
     *      if (puede('clientes', 'crear')) { ... }
     * El Administrador (rol 1) siempre puede todo.
     *
     * @param string $modulo  Clave del módulo: 'clientes', 'pos', etc.
     * @param string $accion  'ver' | 'crear' | 'editar' | 'eliminar'
     */
    function puede(string $modulo, string $accion = 'ver'): bool
    {
        if (es_admin()) {
            return true;
        }
        // Si los permisos no están en sesión, intentar cargarlos.
        if (!isset($_SESSION['permisos'])) {
            cargar_permisos_en_sesion();
        }
        $accion = strtolower($accion);
        return !empty($_SESSION['permisos'][$modulo][$accion]);
    }
}

if (!function_exists('requerir_permiso')) {
    /**
     * Exige un permiso concreto para continuar. Si no lo tiene:
     *   - en una página normal: muestra "Acceso denegado" y corta;
     *   - en un AJAX: responde 403 en JSON.
     */
    function requerir_permiso(string $modulo, string $accion = 'ver'): void
    {
        requerir_login();
        if (puede($modulo, $accion)) {
            return;
        }
        if (es_peticion_ajax()) {
            json_error('No tienes permiso para esta acción.', 403);
        }
        http_response_code(403);
        $titulo = 'Acceso denegado';
        $msg = 'No tienes permiso para acceder a este módulo. '
             . 'Si crees que es un error, contacta al administrador.';
        // Página mínima de bloqueo (las páginas con diseño llegan en Fase 1).
        echo "<!doctype html><html lang='es'><head><meta charset='utf-8'>"
           . "<meta name='viewport' content='width=device-width, initial-scale=1'>"
           . "<title>$titulo · Servinet</title>"
           . "<style>body{font-family:system-ui,Segoe UI,Arial,sans-serif;background:#0F1729;"
           . "color:#E5E7EB;display:flex;min-height:100vh;align-items:center;justify-content:center;"
           . "margin:0;text-align:center;padding:24px}.c{max-width:420px}h1{color:#EF4444;font-size:22px}"
           . "a{color:#14B8A6;text-decoration:none;font-weight:600}</style></head><body><div class='c'>"
           . "<h1>$titulo</h1><p>$msg</p>"
           . "<p><a href='" . url('dashboard.php') . "'>Volver al inicio</a></p>"
           . "</div></body></html>";
        exit;
    }
}

if (!function_exists('es_peticion_ajax')) {
    /** Detecta si la petición actual es AJAX/fetch o va a /ajax/. */
    function es_peticion_ajax(): bool
    {
        $xrw = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        if ($xrw === 'xmlhttprequest') {
            return true;
        }
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        return strpos($uri, '/ajax/') !== false
            || strpos($uri, '/ai/')   !== false;
    }
}
