<?php
/**
 * =====================================================================
 *  SERVINET · config/config.php
 *  Constantes globales del sistema y carga del archivo .env
 * ---------------------------------------------------------------------
 *  Aquí vive TODO lo configurable del sistema:
 *    - Lectura del .env (llaves y credenciales fuera del código)
 *    - Datos de conexión a la base de datos
 *    - Constantes de la empresa, fiscales (ITBIS/NCF) y de rutas
 *  No imprime nada: solo define valores. Se incluye al principio de
 *  cada página con:  require_once __DIR__ . '/config/config.php';
 * =====================================================================
 */

// ---------------------------------------------------------------------
// 0) Errores: en local los mostramos; en producción los ocultamos.
// ---------------------------------------------------------------------
error_reporting(E_ALL);

// ---------------------------------------------------------------------
// 1) Cargar el archivo .env
//    Si está instalado phpdotenv (vlucas/phpdotenv vía Composer) lo
//    usamos; si no, usamos un mini-lector propio para no depender de
//    Composer en este punto. Ambos llenan getenv()/$_ENV.
// ---------------------------------------------------------------------
$rutaRaiz = dirname(__DIR__);                 // .../php
$rutaEnv  = $rutaRaiz . '/.env';

$autoloadComposer = $rutaRaiz . '/vendor/autoload.php';
if (is_file($autoloadComposer)) {
    require_once $autoloadComposer;
}

if (class_exists('Dotenv\\Dotenv')) {
    // Versión oficial de phpdotenv
    $dotenv = Dotenv\Dotenv::createImmutable($rutaRaiz);
    $dotenv->safeLoad();
} elseif (is_file($rutaEnv)) {
    // Mini-lector propio (suficiente para arrancar sin Composer)
    foreach (file($rutaEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);
        if ($linea === '' || $linea[0] === '#') {
            continue;                          // saltar comentarios y vacíos
        }
        if (strpos($linea, '=') === false) {
            continue;
        }
        list($clave, $valor) = explode('=', $linea, 2);
        $clave = trim($clave);
        $valor = trim($valor);
        // Quitar comillas envolventes si las hay
        if (strlen($valor) >= 2 &&
            (($valor[0] === '"' && substr($valor, -1) === '"') ||
             ($valor[0] === "'" && substr($valor, -1) === "'"))) {
            $valor = substr($valor, 1, -1);
        }
        if (getenv($clave) === false) {
            putenv("$clave=$valor");
            $_ENV[$clave]    = $valor;
            $_SERVER[$clave] = $valor;
        }
    }
}

/**
 * Helper corto para leer una variable de entorno con valor por defecto.
 * Devuelve el $defecto si la variable no existe o viene vacía.
 */
if (!function_exists('env')) {
    function env(string $clave, $defecto = null) {
        $valor = getenv($clave);
        if ($valor === false || $valor === '') {
            return $defecto;
        }
        // Normalizar booleanos y nulos escritos como texto
        switch (strtolower($valor)) {
            case 'true':  return true;
            case 'false': return false;
            case 'null':  return null;
        }
        return $valor;
    }
}

// ---------------------------------------------------------------------
// 2) Entorno y depuración
// ---------------------------------------------------------------------
define('APP_ENV',   env('APP_ENV', 'local'));
define('APP_DEBUG', (bool) env('APP_DEBUG', true));
define('APP_NAME',  env('APP_NAME', 'Servinet'));
define('APP_URL',   rtrim((string) env('APP_URL', ''), '/'));

ini_set('display_errors', APP_DEBUG ? '1' : '0');

// Zona horaria de República Dominicana
date_default_timezone_set((string) env('APP_TIMEZONE', 'America/Santo_Domingo'));

// ---------------------------------------------------------------------
// 3) Conexión a la base de datos (las usa config/conexion.php)
// ---------------------------------------------------------------------
define('DB_HOST',    env('DB_HOST', 'localhost'));
define('DB_NAME',    env('DB_NAME', 'servinet'));
// Las credenciales reales SOLO van en el archivo .env (nunca en el código).
// Defaults pensados para XAMPP local: usuario root sin contraseña.
define('DB_USER',    env('DB_USER', 'root'));
define('DB_PASS',    env('DB_PASS', ''));
define('DB_PORT',    (int) env('DB_PORT', 3306));
define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));

// ---------------------------------------------------------------------
// 4) Inteligencia Artificial · Groq (groq.com) — NO Grok de xAI
// ---------------------------------------------------------------------
define('GROQ_API_KEY',  env('GROQ_API_KEY', ''));
define('GROQ_BASE_URL', env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'));
define('GROQ_MODEL',    env('GROQ_MODEL', 'llama-3.3-70b-versatile'));

// ---------------------------------------------------------------------
// 5) Datos de la empresa y parámetros fiscales (valores por defecto).
//    Los valores "en vivo" se leen luego de la tabla `empresa` /
//    `configuracion`; estos son el respaldo si la BD no responde.
// ---------------------------------------------------------------------
define('EMPRESA_NOMBRE',  'Servinet');
define('EMPRESA_ESLOGAN', 'Electrónica · Taller');
define('EMPRESA_RNC',     '1-31-99999-1');
define('EMPRESA_TEL',     '809-555-0100');
define('EMPRESA_EMAIL',   'info@servinet.do');

define('MONEDA',        'RD$');   // Símbolo de moneda
define('ITBIS',         18.00);   // Porcentaje de ITBIS
define('DECIMALES',     2);       // Decimales en montos
define('FORMATO_FECHA', 'd/m/Y'); // Formato de fecha dominicano

// ---------------------------------------------------------------------
// 6) Rutas del proyecto (sistema de archivos y URL pública)
// ---------------------------------------------------------------------
define('RUTA_RAIZ',     $rutaRaiz);                     // .../php
define('RUTA_INCLUDES', $rutaRaiz . '/includes');
define('RUTA_AJAX',     $rutaRaiz . '/ajax');
define('RUTA_ASSETS',   $rutaRaiz . '/assets');
define('RUTA_UPLOADS',  $rutaRaiz . '/assets/uploads');
define('RUTA_AI',       $rutaRaiz . '/ai');

// URL base pública (para enlaces y assets). Si APP_URL viene vacío,
// se calcula automáticamente desde la petición actual.
if (APP_URL !== '') {
    define('BASE_URL', APP_URL);
} else {
    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $protocolo = $esHttps ? 'https' : 'http';
    $host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script    = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $script    = rtrim($script, '/');
    define('BASE_URL', "$protocolo://$host$script");
}

// ---------------------------------------------------------------------
// 7) Sesión: nombre y parámetros de la cookie (seguridad básica)
// ---------------------------------------------------------------------
define('SESSION_NAME', 'SERVINET_SESS');
define('SESSION_LIFETIME', 60 * 60 * 8); // 8 horas
