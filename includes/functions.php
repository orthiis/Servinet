<?php
/**
 * =====================================================================
 *  SERVINET · includes/functions.php
 *  Funciones globales (helpers) que usa toda la web
 * ---------------------------------------------------------------------
 *  Aquí están las herramientas pequeñas y repetidas: formatear dinero
 *  en RD$, dar formato a fechas, armar el NCF dominicano, limpiar datos
 *  que llegan del usuario, responder en JSON desde los AJAX, registrar
 *  en la bitácora, etc.
 *
 *  Se incluye así:
 *      require_once __DIR__ . '/config/config.php';
 *      require_once __DIR__ . '/config/conexion.php';
 *      require_once __DIR__ . '/includes/functions.php';
 * =====================================================================
 */

if (!defined('MONEDA')) {
    require_once dirname(__DIR__) . '/config/config.php';
}
// La conexión la necesitan algunas funciones (bitácora, NCF, etc.)
if (!class_exists('Conexion')) {
    require_once dirname(__DIR__) . '/config/conexion.php';
}

/* =====================================================================
 *  1) SEGURIDAD Y LIMPIEZA DE DATOS
 * ===================================================================== */

if (!function_exists('e')) {
    /**
     * Escapa texto para imprimirlo en HTML sin riesgo (anti-XSS).
     * Úsalo SIEMPRE que muestres algo que vino del usuario o la BD:
     *      echo e($cliente['nombre']);
     */
    function e($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('limpiar')) {
    /**
     * Limpia una cadena: quita espacios sobrantes y caracteres de control.
     * No reemplaza al uso de consultas preparadas; es solo aseo básico.
     */
    function limpiar($valor): string
    {
        $valor = is_array($valor) ? '' : (string) $valor;
        $valor = trim($valor);
        // Quitar caracteres de control invisibles
        $valor = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $valor);
        return $valor;
    }
}

if (!function_exists('post')) {
    /** Lee un campo de $_POST ya limpio, con valor por defecto. */
    function post(string $clave, $defecto = '')
    {
        return isset($_POST[$clave]) ? limpiar($_POST[$clave]) : $defecto;
    }
}

if (!function_exists('get')) {
    /** Lee un campo de $_GET ya limpio, con valor por defecto. */
    function get(string $clave, $defecto = '')
    {
        return isset($_GET[$clave]) ? limpiar($_GET[$clave]) : $defecto;
    }
}

if (!function_exists('a_numero')) {
    /**
     * Convierte un texto a número decimal de forma segura.
     * Acepta "RD$ 1,250.50" o "1250,50" y devuelve 1250.50 (float).
     */
    function a_numero($valor): float
    {
        if (is_numeric($valor)) {
            return (float) $valor;
        }
        $valor = (string) $valor;
        // Quitar todo lo que no sea dígito, punto, coma o signo menos
        $valor = preg_replace('/[^0-9,.\-]/', '', $valor);
        // Si usa coma como decimal y punto como miles, normalizar
        if (strpos($valor, ',') !== false && strpos($valor, '.') !== false) {
            $valor = str_replace('.', '', $valor);   // quitar miles
            $valor = str_replace(',', '.', $valor);  // coma -> punto decimal
        } elseif (strpos($valor, ',') !== false) {
            $valor = str_replace(',', '.', $valor);
        }
        return (float) $valor;
    }
}

if (!function_exists('a_entero')) {
    /** Convierte a entero seguro. */
    function a_entero($valor): int
    {
        return (int) round(a_numero($valor));
    }
}

/* =====================================================================
 *  2) FORMATO DOMINICANO: DINERO, FECHAS, ITBIS, NCF
 * ===================================================================== */

if (!function_exists('rd')) {
    /**
     * Formatea un monto en pesos dominicanos: rd(12500) => "RD$ 12,500.00"
     * @param float|int|string $monto
     * @param bool $conSimbolo  Si false, devuelve "12,500.00" sin el RD$
     */
    function rd($monto, bool $conSimbolo = true): string
    {
        $n = a_numero($monto);
        $txt = number_format($n, DECIMALES, '.', ',');
        return $conSimbolo ? MONEDA . ' ' . $txt : $txt;
    }
}

if (!function_exists('porcentaje')) {
    /** Formatea un porcentaje: porcentaje(18) => "18%" */
    function porcentaje($valor, int $dec = 0): string
    {
        return number_format(a_numero($valor), $dec, '.', ',') . '%';
    }
}

if (!function_exists('calcular_itbis')) {
    /**
     * Calcula el ITBIS de un monto base (por defecto 18%).
     * @return float Solo el impuesto (no incluye la base).
     */
    function calcular_itbis($base, $tasa = ITBIS): float
    {
        return round(a_numero($base) * (a_numero($tasa) / 100), DECIMALES);
    }
}

if (!function_exists('fecha')) {
    /**
     * Da formato dominicano a una fecha (d/m/Y por defecto).
     * Acepta string de BD ("2026-06-21") o timestamp.
     */
    function fecha($valor = null, string $formato = FORMATO_FECHA): string
    {
        if ($valor === null || $valor === '' || $valor === '0000-00-00') {
            return '';
        }
        try {
            $dt = is_numeric($valor)
                ? (new DateTime())->setTimestamp((int) $valor)
                : new DateTime($valor);
            return $dt->format($formato);
        } catch (Exception $e) {
            return '';
        }
    }
}

if (!function_exists('fecha_hora')) {
    /** Igual que fecha() pero incluyendo la hora: d/m/Y h:i a */
    function fecha_hora($valor = null): string
    {
        return fecha($valor, FORMATO_FECHA . ' h:i a');
    }
}

if (!function_exists('hoy')) {
    /** Devuelve la fecha de hoy en formato de BD (Y-m-d). */
    function hoy(): string
    {
        return date('Y-m-d');
    }
}

if (!function_exists('ahora')) {
    /** Devuelve fecha y hora actuales en formato de BD (Y-m-d H:i:s). */
    function ahora(): string
    {
        return date('Y-m-d H:i:s');
    }
}

if (!function_exists('formatear_ncf')) {
    /**
     * Arma el NCF dominicano a partir del prefijo y el número siguiente.
     * Ejemplo: formatear_ncf('B01', 124) => "B0100000124"
     * (prefijo de 3 caracteres + 8 dígitos con ceros a la izquierda).
     *
     * @param string     $prefijo  B01, B02, B14, B15, B16, E31, E32...
     * @param int|string $proximo  Número siguiente de la secuencia
     */
    function formatear_ncf(string $prefijo, $proximo): string
    {
        $prefijo = strtoupper(trim($prefijo));
        // Tomar solo los últimos 8 dígitos del consecutivo (por si vienen
        // valores grandes como 100000124, que representan el 124).
        $sec = ((int) preg_replace('/\D/', '', (string) $proximo)) % 100000000;
        return $prefijo . str_pad((string) $sec, 8, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('proximo_ncf')) {
    /**
     * Consulta la tabla ncf_secuencias y devuelve el PRÓXIMO NCF de un
     * tipo (por prefijo), SIN consumirlo todavía. Para asignarlo de
     * verdad al facturar se usará ajax/ncf.php en una fase posterior.
     *
     * @param string $prefijo  Ej: 'B02'
     * @return array|null  ['ncf' => 'B0200000457', 'secuencia' => 200000457, 'id' => 2] o null
     */
    function proximo_ncf(string $prefijo): ?array
    {
        $fila = db_uno(
            "SELECT id, prefijo, proximo, hasta, estatus
               FROM ncf_secuencias
              WHERE prefijo = ? AND estatus IN ('activa','por_agotar')
              LIMIT 1",
            [strtoupper($prefijo)]
        );
        if (!$fila) {
            return null;
        }
        return [
            'id'        => (int) $fila['id'],
            'secuencia' => (int) $fila['proximo'],
            'ncf'       => formatear_ncf($fila['prefijo'], $fila['proximo']),
            'restantes' => (int) $fila['hasta'] - (int) $fila['proximo'],
        ];
    }
}

if (!function_exists('generar_codigo')) {
    /**
     * Genera un código correlativo tipo "CLI-0001", "REP-0023".
     * @param string $prefijo  Ej: 'CLI'
     * @param int    $numero   Número correlativo
     * @param int    $largo    Cantidad de dígitos (4 por defecto)
     */
    function generar_codigo(string $prefijo, int $numero, int $largo = 4): string
    {
        return strtoupper($prefijo) . '-' . str_pad((string) $numero, $largo, '0', STR_PAD_LEFT);
    }
}

/* =====================================================================
 *  3) RESPUESTAS JSON (para los endpoints de la carpeta /ajax)
 * ===================================================================== */

if (!function_exists('json_ok')) {
    /**
     * Responde un JSON de éxito y termina la ejecución.
     *      json_ok(['id' => 5], 'Cliente guardado');
     */
    function json_ok($datos = [], string $mensaje = 'Operación exitosa'): void
    {
        json_responder(true, $mensaje, $datos);
    }
}

if (!function_exists('json_error')) {
    /**
     * Responde un JSON de error y termina la ejecución.
     *      json_error('Faltan datos', 422);
     */
    function json_error(string $mensaje = 'Ocurrió un error', int $codigo = 400, $datos = []): void
    {
        http_response_code($codigo);
        json_responder(false, $mensaje, $datos);
    }
}

if (!function_exists('json_responder')) {
    /** Imprime la respuesta JSON estándar { ok, mensaje, datos } y corta. */
    function json_responder(bool $ok, string $mensaje, $datos = []): void
    {
        // Descartar cualquier salida accidental (avisos de PHP, espacios,
        // BOM, etc.) que se haya generado ANTES del JSON, para que la
        // respuesta sea siempre JSON puro y el navegador pueda leerla.
        while (ob_get_level() > 0) { @ob_end_clean(); }

        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(
            ['ok' => $ok, 'mensaje' => $mensaje, 'datos' => $datos],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        exit;
    }
}

if (!function_exists('leer_json_entrada')) {
    /**
     * Lee el cuerpo de la petición cuando llega como JSON (fetch con
     * Content-Type: application/json). Devuelve un arreglo asociativo.
     */
    function leer_json_entrada(): array
    {
        $crudo = file_get_contents('php://input');
        if ($crudo === false || $crudo === '') {
            return [];
        }
        $datos = json_decode($crudo, true);
        return is_array($datos) ? $datos : [];
    }
}

/* =====================================================================
 *  4) NAVEGACIÓN Y UTILIDADES VARIAS
 * ===================================================================== */

if (!function_exists('redirigir')) {
    /** Redirige a otra página y corta la ejecución. */
    function redirigir(string $ruta): void
    {
        // Si no es URL absoluta, la prefijamos con BASE_URL
        if (!preg_match('#^https?://#i', $ruta)) {
            $ruta = BASE_URL . '/' . ltrim($ruta, '/');
        }
        header('Location: ' . $ruta);
        exit;
    }
}

if (!function_exists('asset')) {
    /** Devuelve la URL pública de un archivo dentro de /assets. */
    function asset(string $ruta): string
    {
        return BASE_URL . '/assets/' . ltrim($ruta, '/');
    }
}

if (!function_exists('url')) {
    /** Devuelve una URL absoluta dentro del proyecto. */
    function url(string $ruta = ''): string
    {
        return BASE_URL . '/' . ltrim($ruta, '/');
    }
}

if (!function_exists('activo_si')) {
    /**
     * Ayuda al menú lateral: devuelve "active" si la página actual
     * coincide con el archivo dado. Uso en sidebar.php:
     *      <a class="nav-link <?= activo_si('clientes.php') ?>">
     */
    function activo_si(string $archivo): string
    {
        $actual = basename($_SERVER['SCRIPT_NAME'] ?? '');
        return $actual === $archivo ? 'active' : '';
    }
}

if (!function_exists('ip_cliente')) {
    /** Devuelve la IP del visitante (para la bitácora). */
    function ip_cliente(): string
    {
        foreach (['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $k) {
            if (!empty($_SERVER[$k])) {
                $ip = explode(',', $_SERVER[$k])[0];
                return trim($ip);
            }
        }
        return '0.0.0.0';
    }
}

if (!function_exists('slug')) {
    /** Convierte un texto en un identificador limpio: "Mi Texto" => "mi-texto". */
    function slug(string $texto): string
    {
        $texto = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        $texto = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $texto));
        return trim($texto, '-');
    }
}

/* =====================================================================
 *  5) BITÁCORA (registro de actividad del sistema)
 * ===================================================================== */

if (!function_exists('registrar_bitacora')) {
    /**
     * Guarda una acción en la tabla `bitacora`.
     *      registrar_bitacora('Procesó venta', 'pos', 'Factura B0200000456');
     * Toma el usuario de la sesión si existe.
     */
    function registrar_bitacora(string $accion, string $modulo = '', string $detalle = ''): void
    {
        try {
            $usuarioId     = $_SESSION['usuario']['id']     ?? null;
            $usuarioNombre = $_SESSION['usuario']['nombre'] ?? 'Sistema';
            db_ejecutar(
                "INSERT INTO bitacora (usuario_id, usuario_nombre, accion, modulo, detalle, ip)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$usuarioId, $usuarioNombre, $accion, $modulo, $detalle, ip_cliente()]
            );
        } catch (Throwable $e) {
            // La bitácora nunca debe romper el flujo principal.
            if (defined('APP_DEBUG') && APP_DEBUG) {
                error_log('Bitácora: ' . $e->getMessage());
            }
        }
    }
}

/* =====================================================================
 *  6) CONFIGURACIÓN EN VIVO (tabla `configuracion`)
 * ===================================================================== */

if (!function_exists('config')) {
    /**
     * Lee un valor de la tabla `configuracion` por su clave.
     * Cachea los valores en memoria para no consultar de más.
     *      config('itbis_porcentaje', 18);
     */
    function config(string $clave, $defecto = null)
    {
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            try {
                foreach (db_todo("SELECT clave, valor FROM configuracion") as $f) {
                    $cache[$f['clave']] = $f['valor'];
                }
            } catch (Throwable $e) {
                $cache = [];
            }
        }
        return $cache[$clave] ?? $defecto;
    }
}

if (!function_exists('empresa')) {
    /**
     * Devuelve los datos de la empresa (tabla `empresa`, fila 1) como
     * arreglo. Se cachea en memoria durante la petición.
     */
    function empresa(): array
    {
        static $datos = null;
        if ($datos === null) {
            try {
                $datos = db_uno("SELECT * FROM empresa WHERE id = 1") ?: [];
            } catch (Throwable $e) {
                $datos = [];
            }
        }
        return $datos;
    }
}

/* =====================================================================
 *  7) BADGES / ESTADOS (colores reutilizables para las tablas)
 * ===================================================================== */

if (!function_exists('badge_estatus')) {
    /**
     * Devuelve la clase de color para un estatus de texto.
     * Coincide con los colores de las maquetas HTML.
     */
    function badge_estatus(string $estatus): string
    {
        $mapa = [
            'activo'     => 'success', 'activa'   => 'success', 'pagada'   => 'success',
            'disponible' => 'success', 'aceptado' => 'success', 'al dia'   => 'success',
            'inactivo'   => 'secondary','inactiva' => 'secondary',
            'pendiente'  => 'warning', 'parcial'  => 'warning', 'por_agotar' => 'warning',
            'por vencer' => 'warning', 'stock bajo' => 'warning', 'en_proceso' => 'warning',
            'vencido'    => 'danger',  'vencida'  => 'danger',  'agotado'  => 'danger',
            'rechazado'  => 'danger',  'anulada'  => 'danger',
        ];
        return $mapa[strtolower(trim($estatus))] ?? 'secondary';
    }
}
