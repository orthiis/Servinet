<?php
/**
 * =====================================================================
 *  SERVINET · config/conexion.php
 *  Clase de conexión a la base de datos (PDO · patrón Singleton)
 * ---------------------------------------------------------------------
 *  "Singleton" significa que solo se abre UNA conexión a MySQL durante
 *  toda la petición, y se reutiliza en cada consulta. Así no malgastamos
 *  recursos abriendo conexiones de más.
 *
 *  Uso típico en cualquier archivo:
 *      require_once __DIR__ . '/config/config.php';
 *      require_once __DIR__ . '/config/conexion.php';
 *      $db = Conexion::obtener();              // objeto PDO listo
 *      $stmt = $db->prepare("SELECT * FROM clientes WHERE id = ?");
 *      $stmt->execute([$id]);
 *      $cliente = $stmt->fetch();
 *
 *  Atajos cómodos (definidos al final de este archivo):
 *      $fila  = db_uno("SELECT * FROM clientes WHERE id = ?", [$id]);
 *      $lista = db_todo("SELECT * FROM clientes");
 *      $valor = db_valor("SELECT COUNT(*) FROM clientes");
 *      $id    = db_ejecutar("INSERT INTO ... ", [...]); // devuelve lastInsertId
 * =====================================================================
 */

if (!defined('DB_HOST')) {
    // Si alguien incluye este archivo sin config.php, lo cargamos.
    require_once __DIR__ . '/config.php';
}

class Conexion
{
    /** @var PDO|null Única instancia de PDO compartida */
    private static ?PDO $instancia = null;

    /** Constructor privado: nadie puede crear la clase con "new". */
    private function __construct() {}
    /** Evita clonar la conexión. */
    private function __clone() {}

    /**
     * Devuelve la conexión PDO. La crea la primera vez y la reutiliza
     * en las siguientes llamadas.
     *
     * @return PDO
     */
    public static function obtener(): PDO
    {
        if (self::$instancia === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );

            $opciones = [
                // Lanzar excepciones ante errores (mejor para depurar)
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // Traer filas como arreglos asociativos por defecto
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Consultas realmente preparadas (más seguras)
                PDO::ATTR_EMULATE_PREPARES   => false,
                // Mantener la conexión persistente desactivada (cPanel)
                PDO::ATTR_PERSISTENT         => false,
            ];

            try {
                self::$instancia = new PDO($dsn, DB_USER, DB_PASS, $opciones);
                // Asegurar codificación utf8mb4 y zona horaria RD (-04:00)
                self::$instancia->exec("SET NAMES " . DB_CHARSET);
                self::$instancia->exec("SET time_zone = '-04:00'");
            } catch (PDOException $e) {
                // En local mostramos el detalle; en producción, mensaje genérico.
                if (defined('APP_DEBUG') && APP_DEBUG) {
                    $msg = 'Error de conexión a la base de datos: ' . $e->getMessage();
                } else {
                    $msg = 'No fue posible conectar con la base de datos. '
                         . 'Verifica las credenciales en el archivo .env';
                }
                // Si es una petición AJAX devolvemos JSON; si no, texto plano.
                if (self::esAjax()) {
                    header('Content-Type: application/json; charset=utf-8');
                    http_response_code(500);
                    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
                } else {
                    http_response_code(500);
                    echo $msg;
                }
                exit;
            }
        }

        return self::$instancia;
    }

    /** Cierra la conexión (rara vez necesario; PHP la cierra al terminar). */
    public static function cerrar(): void
    {
        self::$instancia = null;
    }

    /** Detecta si la petición actual es AJAX/fetch. */
    private static function esAjax(): bool
    {
        $xrw = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        if (strtolower($xrw) === 'xmlhttprequest') {
            return true;
        }
        // También tratamos como AJAX las llamadas a la carpeta /ajax/
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        return strpos($uri, '/ajax/') !== false;
    }
}

/* =====================================================================
 *  Atajos globales para no escribir prepare()/execute() todo el tiempo.
 * ===================================================================== */

if (!function_exists('db')) {
    /** Devuelve el objeto PDO compartido. */
    function db(): PDO
    {
        return Conexion::obtener();
    }
}

if (!function_exists('db_uno')) {
    /**
     * Trae UNA sola fila (o false si no hay).
     * @param string $sql    Consulta con marcadores ?
     * @param array  $params Valores para los marcadores
     * @return array|false
     */
    function db_uno(string $sql, array $params = [])
    {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
}

if (!function_exists('db_todo')) {
    /**
     * Trae TODAS las filas como arreglo.
     * @return array
     */
    function db_todo(string $sql, array $params = []): array
    {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}

if (!function_exists('db_valor')) {
    /**
     * Trae un único valor escalar (primera columna de la primera fila).
     * Ideal para COUNT(*), SUM(), MAX(), etc.
     * @return mixed
     */
    function db_valor(string $sql, array $params = [])
    {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
}

if (!function_exists('db_ejecutar')) {
    /**
     * Ejecuta INSERT / UPDATE / DELETE.
     * En INSERT devuelve el ID generado (lastInsertId);
     * en UPDATE/DELETE devuelve el número de filas afectadas.
     * @return int|string
     */
    function db_ejecutar(string $sql, array $params = [])
    {
        $pdo  = db();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $primeraPalabra = strtoupper(strtok(ltrim($sql), " \t\n"));
        if ($primeraPalabra === 'INSERT') {
            return $pdo->lastInsertId();
        }
        return $stmt->rowCount();
    }
}
