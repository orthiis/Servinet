<?php
/**
 * =====================================================================
 *  SERVINET · ajax/configuracion.php
 *  Guarda los parámetros del sistema: datos de empresa (con logo),
 *  parámetros generales, comprobantes fiscales (DGII + certificado),
 *  Inteligencia Artificial (Groq) y respaldo/restauración de la BD.
 * ---------------------------------------------------------------------
 *  Acciones: obtener | guardar_empresa | guardar_config | respaldo |
 *            backups | descargar_backup | restaurar
 *  Librería: definir SVN_CONFIGURACION_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

/** Carpeta de respaldos (protegida del acceso web directo). */
if (!function_exists('cfg_dir_backups')) {
    function cfg_dir_backups(): string
    {
        $dir = RUTA_RAIZ . '/assets/backups';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $ht = $dir . '/.htaccess';
        if (!is_file($ht)) @file_put_contents($ht, "Require all denied\nDeny from all\n");
        return $dir;
    }
}

/** Sube un archivo de $_FILES y devuelve el nombre guardado (o null). */
if (!function_exists('cfg_subir')) {
    function cfg_subir(string $campo, string $subdir, array $extOk, int $maxMB, string $prefijo): ?string
    {
        if (empty($_FILES[$campo]) || ($_FILES[$campo]['error'] ?? 4) !== UPLOAD_ERR_OK) return null;
        $f = $_FILES[$campo];
        if ($f['size'] > $maxMB * 1024 * 1024) throw new InvalidArgumentException("El archivo supera los {$maxMB} MB.");
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $extOk, true)) throw new InvalidArgumentException('Formato no permitido (' . implode(', ', $extOk) . ').');
        $dir = RUTA_RAIZ . '/assets/' . $subdir;
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $nombre = $prefijo . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nombre)) throw new RuntimeException('No se pudo guardar el archivo subido.');
        return $nombre;
    }
}

/** Lee toda la configuración (empresa + pares clave/valor). */
if (!function_exists('cfg_obtener')) {
    function cfg_obtener(): array
    {
        $empresa = db_uno("SELECT * FROM empresa WHERE id=1") ?: [];
        $config = [];
        foreach (db_todo("SELECT clave, valor FROM configuracion") as $c) $config[$c['clave']] = $c['valor'];
        return ['empresa' => $empresa, 'config' => $config];
    }
}

/** Guarda los datos de la empresa (fila 1) + logo opcional. */
if (!function_exists('cfg_guardar_empresa')) {
    function cfg_guardar_empresa(array $d): ?string
    {
        $campos = [
            'nombre'    => limpiar($d['nombre'] ?? EMPRESA_NOMBRE),
            'eslogan'   => limpiar($d['eslogan'] ?? ''),
            'rnc'       => limpiar($d['rnc'] ?? ''),
            'direccion' => limpiar($d['direccion'] ?? ''),
            'ciudad'    => limpiar($d['ciudad'] ?? ''),
            'telefono'  => limpiar($d['telefono'] ?? ''),
            'telefono2' => limpiar($d['telefono2'] ?? ''),
            'email'     => limpiar($d['email'] ?? ''),
            'web'       => limpiar($d['web'] ?? ''),
        ];
        if (trim($campos['nombre']) === '') throw new InvalidArgumentException('El nombre de la empresa es obligatorio.');

        // Logo (opcional)
        $logo = cfg_subir('logo', 'img', ['png','jpg','jpeg','webp'], 2, 'logo');
        if ($logo !== null) $campos['logo'] = $logo;

        $existe = db_uno("SELECT id FROM empresa WHERE id=1");
        if ($existe) {
            $sets = []; $vals = [];
            foreach ($campos as $c => $v) { $sets[] = "`$c`=?"; $vals[] = $v; }
            db_ejecutar("UPDATE empresa SET " . implode(',', $sets) . " WHERE id=1", $vals);
        } else {
            $campos = array_merge(['id' => 1], $campos);
            $ph = implode(',', array_fill(0, count($campos), '?')); $cols = '`' . implode('`,`', array_keys($campos)) . '`';
            db_ejecutar("INSERT INTO empresa ($cols) VALUES ($ph)", array_values($campos));
        }
        registrar_bitacora('Actualizó datos de empresa', 'configuracion', $campos['nombre']);
        return $logo;
    }
}

/** Guarda un grupo de parámetros (pares clave => valor) + certificado opcional. */
if (!function_exists('cfg_guardar_config')) {
    function cfg_guardar_config(array $pares, string $grupo = 'general'): void
    {
        // Certificado DGII (.p12/.pfx) opcional
        if (!empty($_FILES['certificado']['name'] ?? '')) {
            $cert = cfg_subir('certificado', 'cert', ['p12','pfx'], 3, 'cert');
            if ($cert) $pares['dgii_certificado'] = $cert;
        }
        foreach ($pares as $clave => $valor) {
            $clave = limpiar($clave);
            if ($clave === '' || is_array($valor)) continue;
            db_ejecutar("INSERT INTO configuracion (clave,valor,grupo) VALUES (?,?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)", [$clave, (string) $valor, $grupo]);
        }
        registrar_bitacora('Actualizó configuración', 'configuracion', $grupo);
    }
}

/** Genera un respaldo SQL completo: lo guarda en el servidor y lo descarga. */
if (!function_exists('cfg_respaldo')) {
    function cfg_respaldo(bool $descargar = true): string
    {
        $pdo = db();
        $dir = cfg_dir_backups();
        $nombre = 'respaldo_' . DB_NAME . '_' . date('Ymd_His') . '.sql';
        $ruta = $dir . '/' . $nombre;
        $fp = fopen($ruta, 'w');

        fwrite($fp, "-- Respaldo Servinet · " . date('Y-m-d H:i:s') . "\n-- Base de datos: " . DB_NAME . "\nSET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n\n");
        $tablas = [];
        foreach ($pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_NUM) as $t) $tablas[] = $t[0];
        foreach ($tablas as $tabla) {
            $crear = $pdo->query("SHOW CREATE TABLE `$tabla`")->fetch(PDO::FETCH_NUM);
            fwrite($fp, "DROP TABLE IF EXISTS `$tabla`;\n" . ($crear[1] ?? '') . ";\n\n");
            foreach ($pdo->query("SELECT * FROM `$tabla`") as $fila) {
                $cols = '`' . implode('`,`', array_keys($fila)) . '`';
                $vals = array_map(function ($v) use ($pdo) { return $v === null ? 'NULL' : $pdo->quote($v); }, array_values($fila));
                fwrite($fp, "INSERT INTO `$tabla` ($cols) VALUES (" . implode(',', $vals) . ");\n");
            }
            fwrite($fp, "\n");
        }
        fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fp);

        // Conservar solo los últimos 10 respaldos
        $todos = glob($dir . '/respaldo_*.sql');
        if ($todos && count($todos) > 10) {
            usort($todos, function ($a, $b) { return filemtime($a) - filemtime($b); });
            foreach (array_slice($todos, 0, count($todos) - 10) as $viejo) @unlink($viejo);
        }
        registrar_bitacora('Creó respaldo de la BD', 'configuracion', $nombre);

        if ($descargar) {
            while (ob_get_level() > 0) { @ob_end_clean(); }
            header('Content-Type: application/sql; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $nombre . '"');
            header('Content-Length: ' . filesize($ruta));
            readfile($ruta);
            exit;
        }
        return $nombre;
    }
}

/** Lista los respaldos guardados en el servidor. */
if (!function_exists('cfg_listar_backups')) {
    function cfg_listar_backups(): array
    {
        $dir = cfg_dir_backups();
        $out = [];
        foreach (glob($dir . '/respaldo_*.sql') ?: [] as $f) {
            $out[] = ['nombre' => basename($f), 'tam' => filesize($f), 'fecha' => date('Y-m-d H:i', filemtime($f))];
        }
        usort($out, function ($a, $b) { return strcmp($b['nombre'], $a['nombre']); });
        return $out;
    }
}

/** Importa (restaura) un archivo .sql ejecutando sus sentencias. */
if (!function_exists('cfg_restaurar_sql')) {
    function cfg_restaurar_sql(string $sql): int
    {
        $pdo = db();
        // Separar en sentencias respetando comillas simples y escapes.
        $stmts = []; $buf = ''; $n = strlen($sql); $enStr = false;
        for ($i = 0; $i < $n; $i++) {
            $c = $sql[$i];
            if ($c === '\\' && $enStr) { $buf .= $c . ($sql[$i+1] ?? ''); $i++; continue; }
            if ($c === "'") { $enStr = !$enStr; $buf .= $c; continue; }
            if ($c === '-' && !$enStr && ($sql[$i+1] ?? '') === '-' && ($i === 0 || $sql[$i-1] === "\n")) {
                while ($i < $n && $sql[$i] !== "\n") $i++; // saltar comentario de línea
                continue;
            }
            if ($c === ';' && !$enStr) { $t = trim($buf); if ($t !== '') $stmts[] = $t; $buf = ''; continue; }
            $buf .= $c;
        }
        if (trim($buf) !== '') $stmts[] = trim($buf);

        $ejec = 0;
        $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
        $pdo->beginTransaction();
        try {
            foreach ($stmts as $s) {
                if ($s === '' || stripos($s, 'SET FOREIGN_KEY_CHECKS') === 0 || stripos($s, 'SET NAMES') === 0) continue;
                $pdo->exec($s);
                $ejec++;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
            throw new RuntimeException('Error al restaurar: ' . $e->getMessage());
        }
        $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
        registrar_bitacora('Restauró la base de datos', 'configuracion', $ejec . ' sentencias');
        return $ejec;
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_CONFIGURACION_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('configuracion', 'ver');

    $accion = post('accion', get('accion', 'obtener'));

    switch ($accion) {
        case 'obtener':
            json_ok(cfg_obtener(), 'Configuración');
            break;

        case 'guardar_empresa':
            requerir_permiso('configuracion', 'editar');
            try {
                $logo = cfg_guardar_empresa($_POST);
                json_ok(['logo' => $logo ? asset('img/' . rawurlencode($logo)) : null], 'Datos de la empresa guardados.');
            } catch (InvalidArgumentException $e) { json_error($e->getMessage(), 422); }
            catch (Throwable $e) { json_error('No se pudo guardar: ' . (APP_DEBUG ? $e->getMessage() : 'error'), 500); }
            break;

        case 'guardar_config':
            requerir_permiso('configuracion', 'editar');
            try {
                $grupo = limpiar(post('grupo', 'general'));
                $pares = $_POST; unset($pares['accion'], $pares['grupo']);
                cfg_guardar_config($pares, $grupo);
                json_ok([], 'Configuración guardada.');
            } catch (InvalidArgumentException $e) { json_error($e->getMessage(), 422); }
            catch (Throwable $e) { json_error($e->getMessage(), 500); }
            break;

        case 'respaldo':
            requerir_permiso('configuracion', 'ver');
            cfg_respaldo(true);
            break;

        case 'backups':
            json_ok(['backups' => cfg_listar_backups()], 'Respaldos');
            break;

        case 'descargar_backup':
            requerir_permiso('configuracion', 'ver');
            $nombre = basename(limpiar(post('archivo', get('archivo', ''))));
            $ruta = cfg_dir_backups() . '/' . $nombre;
            if (!preg_match('/^respaldo_.+\.sql$/', $nombre) || !is_file($ruta)) json_error('Respaldo no encontrado.', 404);
            while (ob_get_level() > 0) { @ob_end_clean(); }
            header('Content-Type: application/sql; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $nombre . '"');
            header('Content-Length: ' . filesize($ruta));
            readfile($ruta);
            exit;

        case 'restaurar':
            requerir_permiso('configuracion', 'editar');
            try {
                $sql = '';
                if (!empty($_FILES['archivo']['tmp_name'] ?? '') && ($_FILES['archivo']['error'] ?? 4) === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));
                    if ($ext !== 'sql') throw new InvalidArgumentException('Sube un archivo .sql válido.');
                    $sql = file_get_contents($_FILES['archivo']['tmp_name']);
                } else {
                    $nombre = basename(limpiar(post('archivo', '')));
                    $ruta = cfg_dir_backups() . '/' . $nombre;
                    if (!preg_match('/^respaldo_.+\.sql$/', $nombre) || !is_file($ruta)) throw new InvalidArgumentException('Selecciona un respaldo válido.');
                    $sql = file_get_contents($ruta);
                }
                if (trim((string)$sql) === '') throw new InvalidArgumentException('El archivo está vacío.');
                $n = cfg_restaurar_sql($sql);
                json_ok(['sentencias' => $n], 'Base de datos restaurada (' . $n . ' sentencias).');
            } catch (InvalidArgumentException $e) { json_error($e->getMessage(), 422); }
            catch (Throwable $e) { json_error($e->getMessage(), 500); }
            break;

        default:
            json_error('Acción no reconocida.', 400);
    }
}
