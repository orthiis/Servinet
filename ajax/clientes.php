<?php
/**
 * =====================================================================
 *  SERVINET · ajax/clientes.php
 *  CRUD completo de clientes (CRM) con referencias y garantes.
 * ---------------------------------------------------------------------
 *  Acciones JSON: listar | obtener | guardar | eliminar | exportar
 *  Como librería: definir SVN_CLIENTES_INCLUDE para usar sus funciones.
 *
 *  Nota: algunos campos del modal (datos de empresa/ingresos del cliente,
 *  sub-referencias del garante, estatus "suspendido") requieren columnas
 *  extra. El archivo sql/fase3_clientes_extra.sql las agrega. El código
 *  detecta automáticamente si esas columnas existen (cli_tiene) y solo
 *  las usa cuando están, de modo que NUNCA se rompe aunque la migración
 *  todavía no se haya corrido.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

/* =====================================================================
 *  Utilidades
 * ===================================================================== */

/** Columnas reales de una tabla (cacheado). */
if (!function_exists('cli_cols')) {
    function cli_cols(string $tabla): array
    {
        static $cache = [];
        if (!isset($cache[$tabla])) {
            $cache[$tabla] = [];
            foreach (db_todo("SHOW COLUMNS FROM `$tabla`") as $c) {
                $cache[$tabla][$c['Field']] = true;
            }
        }
        return $cache[$tabla];
    }
}
/** ¿Existe la columna en la tabla? */
if (!function_exists('cli_tiene')) {
    function cli_tiene(string $tabla, string $col): bool
    {
        $c = cli_cols($tabla);
        return isset($c[$col]);
    }
}

if (!function_exists('cli_iniciales')) {
    function cli_iniciales(string $nombre): string
    {
        $p = preg_split('/\s+/', trim($nombre));
        $i = mb_strtoupper(mb_substr($p[0] ?? 'C', 0, 1));
        if (count($p) > 1) $i .= mb_strtoupper(mb_substr(end($p), 0, 1));
        return $i ?: 'C';
    }
}
if (!function_exists('cli_color_avatar')) {
    function cli_color_avatar(string $semilla): string
    {
        $colores = [
            'linear-gradient(135deg,#3B82F6,#60A5FA)','linear-gradient(135deg,#0DCAA8,#00B894)',
            'linear-gradient(135deg,#8B5CF6,#6366F1)','linear-gradient(135deg,#F59E0B,#FBBF24)',
            'linear-gradient(135deg,#EF4444,#F87171)','linear-gradient(135deg,#10B981,#34D399)',
        ];
        return $colores[abs(crc32($semilla)) % count($colores)];
    }
}
if (!function_exists('cli_estatus_estilo')) {
    function cli_estatus_estilo(string $estatus): array
    {
        switch (strtolower($estatus)) {
            case 'activo':     return ['#10B981', 'rgba(16,185,129,.13)', 'Activo'];
            case 'suspendido': return ['#F59E0B', 'rgba(245,158,11,.15)', 'Suspendido'];
            default:           return ['#6B7280', 'rgba(107,114,128,.14)', 'Inactivo'];
        }
    }
}

/* =====================================================================
 *  Consultas
 * ===================================================================== */

if (!function_exists('cli_where')) {
    function cli_where(string $q, string $estatus, string $ciudad, array &$params): string
    {
        $cond = ['1=1'];
        if ($q !== '') {
            $cond[] = "(nombre LIKE ? OR rnc_cedula LIKE ? OR telefono LIKE ? OR celular LIKE ? OR ciudad LIKE ? OR codigo LIKE ?)";
            $like = "%$q%";
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        if ($estatus !== '' && $estatus !== 'Todos') {
            $cond[] = "estatus = ?";
            $params[] = strtolower($estatus);
        }
        if ($ciudad !== '' && $ciudad !== 'Todas') {
            $cond[] = "ciudad = ?";
            $params[] = $ciudad;
        }
        return implode(' AND ', $cond);
    }
}

if (!function_exists('cli_orden')) {
    function cli_orden(string $sort): string
    {
        switch ($sort) {
            case 'balance': return 'balance DESC';
            case 'az':      return 'nombre ASC';
            default:        return 'codigo ASC';
        }
    }
}

if (!function_exists('cli_listar')) {
    function cli_listar(string $q = '', string $estatus = 'Todos', string $ciudad = 'Todas', string $sort = 'codigo', int $pagina = 1, int $porPagina = 10): array
    {
        $params = [];
        $where  = cli_where($q, $estatus, $ciudad, $params);
        $total  = (int) db_valor("SELECT COUNT(*) FROM clientes WHERE $where", $params);
        $pagina = max(1, $pagina);
        $offset = ($pagina - 1) * $porPagina;
        $filas  = db_todo("SELECT * FROM clientes WHERE $where ORDER BY " . cli_orden($sort) . " LIMIT $porPagina OFFSET $offset", $params);
        return [$filas, $total];
    }
}

if (!function_exists('cli_kpis')) {
    function cli_kpis(): array
    {
        return [
            'total'    => (int) db_valor("SELECT COUNT(*) FROM clientes"),
            'activos'  => (int) db_valor("SELECT COUNT(*) FROM clientes WHERE estatus='activo'"),
            'credito'  => (int) db_valor("SELECT COUNT(*) FROM clientes WHERE limite_credito > 0"),
            'balance'  => (int) db_valor("SELECT COUNT(*) FROM clientes WHERE balance > 0"),
        ];
    }
}

if (!function_exists('cli_ciudades')) {
    function cli_ciudades(): array
    {
        $r = db_todo("SELECT DISTINCT ciudad FROM clientes WHERE ciudad IS NOT NULL AND ciudad <> '' ORDER BY ciudad");
        return array_column($r, 'ciudad');
    }
}

if (!function_exists('cli_obtener')) {
    function cli_obtener(int $id): ?array
    {
        $c = db_uno("SELECT * FROM clientes WHERE id = ?", [$id]);
        if (!$c) return null;
        $c['referencias'] = [];
        foreach (db_todo("SELECT * FROM cliente_referencias WHERE cliente_id = ?", [$id]) as $r) {
            $c['referencias'][$r['tipo']] = $r;
        }
        $c['garante'] = db_uno("SELECT * FROM cliente_garantes WHERE cliente_id = ? LIMIT 1", [$id]) ?: null;
        return $c;
    }
}

if (!function_exists('cli_proximo_codigo')) {
    function cli_proximo_codigo(): string
    {
        $max = (int) db_valor("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(codigo,'-',-1) AS UNSIGNED)),0) FROM clientes WHERE codigo LIKE 'CLI-%'");
        return generar_codigo('CLI', $max + 1);
    }
}

/** Guarda (inserta/actualiza) cliente + referencias + garante. */
if (!function_exists('cli_guardar')) {
    function cli_guardar(array $d): int
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $id     = (int) ($d['id'] ?? 0);
            $nombre = limpiar($d['nombre'] ?? '');
            if ($nombre === '') {
                throw new InvalidArgumentException('El nombre del cliente es obligatorio.');
            }
            $estatus = strtolower($d['estatus'] ?? 'activo');
            if (!in_array($estatus, ['activo','inactivo','suspendido'], true)) $estatus = 'activo';
            // Si la BD aún no soporta "suspendido", se guarda como inactivo.
            if ($estatus === 'suspendido') {
                $tipoCol = db_uno("SHOW COLUMNS FROM clientes LIKE 'estatus'");
                if ($tipoCol && stripos($tipoCol['Type'] ?? '', 'suspendido') === false) {
                    $estatus = 'inactivo';
                }
            }

            // Campos base (siempre existen)
            $campos = [
                'nombre'        => $nombre,
                'rnc_cedula'    => limpiar($d['rnc_cedula'] ?? ''),
                'direccion'     => limpiar($d['direccion'] ?? ''),
                'ciudad'        => limpiar($d['ciudad'] ?? ''),
                'sector'        => limpiar($d['sector'] ?? ''),
                'dueno'         => limpiar($d['dueno'] ?? ''),
                'telefono'      => limpiar($d['telefono'] ?? ''),
                'extension'     => limpiar($d['extension'] ?? ''),
                'celular'       => limpiar($d['celular'] ?? ''),
                'fax'           => limpiar($d['fax'] ?? ''),
                'email'         => limpiar($d['email'] ?? ''),
                'contacto'      => limpiar($d['contacto'] ?? ''),
                'web'           => limpiar($d['web'] ?? ''),
                'limite_credito'=> a_numero($d['limite_credito'] ?? 0),
                'descuento_max' => a_numero($d['descuento_max'] ?? 0),
                'dias_credito'  => a_entero($d['dias_credito'] ?? 0),
                'balance'       => a_numero($d['balance'] ?? 0),
                'estatus'       => $estatus,
            ];
            // Fecha de nacimiento (opcional)
            $fnac = limpiar($d['fecha_nacimiento'] ?? '');
            $campos['fecha_nacimiento'] = $fnac !== '' ? $fnac : null;

            // Tipo persona/empresa (inferido)
            $campos['tipo'] = (!empty($d['empresa']) || strlen(preg_replace('/\D/', '', $campos['rnc_cedula'])) === 9) ? 'empresa' : 'persona';

            // Campos extra SOLO si la columna existe (migración fase 3)
            $extra = [
                'empresa'           => limpiar($d['empresa'] ?? ''),
                'empresa_direccion' => limpiar($d['empresa_direccion'] ?? ''),
                'empresa_telefono'  => limpiar($d['empresa_telefono'] ?? ''),
                'salario'           => a_numero($d['salario'] ?? 0),
                'otros_ingresos'    => a_numero($d['otros_ingresos'] ?? 0),
                'debito'            => a_numero($d['debito'] ?? 0),
            ];
            foreach ($extra as $col => $val) {
                if (cli_tiene('clientes', $col)) $campos[$col] = $val;
            }

            if ($id > 0) {
                $sets = []; $vals = [];
                foreach ($campos as $col => $val) { $sets[] = "`$col` = ?"; $vals[] = $val; }
                $vals[] = $id;
                db_ejecutar("UPDATE clientes SET " . implode(', ', $sets) . " WHERE id = ?", $vals);
                registrar_bitacora('Editó cliente', 'clientes', $nombre);
            } else {
                $campos = array_merge(['codigo' => cli_proximo_codigo()], $campos);
                $ph = implode(',', array_fill(0, count($campos), '?'));
                $cols = '`' . implode('`,`', array_keys($campos)) . '`';
                $id = (int) db_ejecutar("INSERT INTO clientes ($cols) VALUES ($ph)", array_values($campos));
                registrar_bitacora('Creó cliente', 'clientes', $nombre);
            }

            // ---- Referencias (personal / comercial / bancaria) ----
            db_ejecutar("DELETE FROM cliente_referencias WHERE cliente_id = ?", [$id]);
            $refs = [
                ['personal',  limpiar($d['ref_per_nombre'] ?? ''),  '', '', '', limpiar($d['ref_per_tel'] ?? '')],
                ['comercial', limpiar($d['ref_com_nombre'] ?? ''),  '', '', '', limpiar($d['ref_com_tel'] ?? '')],
                ['bancaria',  '', limpiar($d['ref_ban_entidad'] ?? ''), limpiar($d['ref_ban_tipo'] ?? ''), limpiar($d['ref_ban_cuenta'] ?? ''), ''],
            ];
            foreach ($refs as $r) {
                list($tipo, $rnombre, $entidad, $tcuenta, $ncuenta, $rtel) = $r;
                if ($rnombre === '' && $entidad === '' && $ncuenta === '' && $rtel === '') continue;
                db_ejecutar(
                    "INSERT INTO cliente_referencias (cliente_id,tipo,nombre,entidad,tipo_cuenta,numero_cuenta,telefono) VALUES (?,?,?,?,?,?,?)",
                    [$id, $tipo, $rnombre, $entidad, $tcuenta, $ncuenta, $rtel]
                );
            }

            // ---- Garante ----
            db_ejecutar("DELETE FROM cliente_garantes WHERE cliente_id = ?", [$id]);
            $gNombre = limpiar($d['gar_nombre'] ?? '');
            if ($gNombre !== '') {
                $gar = [
                    'cliente_id'        => $id,
                    'nombre'            => $gNombre,
                    'direccion'         => limpiar($d['gar_direccion'] ?? ''),
                    'telefono'          => limpiar($d['gar_telefono'] ?? ''),
                    'celular'           => limpiar($d['gar_celular'] ?? ''),
                    'email'             => limpiar($d['gar_email'] ?? ''),
                    'ocupacion'         => limpiar($d['gar_ocupacion'] ?? ''),
                    'empresa'           => limpiar($d['gar_empresa'] ?? ''),
                    'empresa_direccion' => limpiar($d['gar_empresa_dir'] ?? ''),
                    'empresa_telefono'  => limpiar($d['gar_empresa_tel'] ?? ''),
                    'salario'           => a_numero($d['gar_salario'] ?? 0),
                    'otros_ingresos'    => a_numero($d['gar_otros'] ?? 0),
                ];
                // Sub-referencias del garante solo si existen las columnas
                foreach (['ref_personal'=>'gar_ref_per','ref_comercial'=>'gar_ref_com','ref_financiera'=>'gar_ref_fin'] as $col => $key) {
                    if (cli_tiene('cliente_garantes', $col)) $gar[$col] = limpiar($d[$key] ?? '');
                }
                $ph = implode(',', array_fill(0, count($gar), '?'));
                $cols = '`' . implode('`,`', array_keys($gar)) . '`';
                db_ejecutar("INSERT INTO cliente_garantes ($cols) VALUES ($ph)", array_values($gar));
            }

            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

if (!function_exists('cli_eliminar')) {
    function cli_eliminar(int $id): void
    {
        $ventas = (int) db_valor("SELECT COUNT(*) FROM ventas WHERE cliente_id = ?", [$id]);
        if ($ventas > 0) {
            throw new RuntimeException("No se puede eliminar: el cliente tiene $ventas venta(s) asociadas. Márcalo como inactivo.");
        }
        $cli = db_uno("SELECT nombre FROM clientes WHERE id = ?", [$id]);
        db_ejecutar("DELETE FROM cliente_referencias WHERE cliente_id = ?", [$id]);
        db_ejecutar("DELETE FROM cliente_garantes WHERE cliente_id = ?", [$id]);
        db_ejecutar("DELETE FROM clientes WHERE id = ?", [$id]);
        registrar_bitacora('Eliminó cliente', 'clientes', $cli['nombre'] ?? ('#' . $id));
    }
}

if (!function_exists('cli_render_filas')) {
    function cli_render_filas(array $filas): string
    {
        if (empty($filas)) {
            return '<tr><td colspan="8" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No se encontraron clientes.</td></tr>';
        }
        $h = '';
        foreach ($filas as $r) {
            list($stCol, $stBg, $stTxt) = cli_estatus_estilo($r['estatus']);
            $bal = (float) $r['balance'];
            $balColor = $bal > 0 ? '#EF4444' : 'var(--text2)';
            $avatar = cli_color_avatar($r['codigo'] . $r['nombre']);
            $kind = ($r['tipo'] ?? 'persona') === 'empresa' ? 'Empresa' : 'Persona física';
            $h .= '<tr style="border-top:1px solid var(--border);">'
                . '<td style="padding:12px 16px;font-weight:800;font-size:12.5px;color:#0DCAA8;">' . e($r['codigo']) . '</td>'
                . '<td style="padding:12px 12px;"><div style="display:flex;align-items:center;gap:11px;">'
                .   '<div style="width:40px;height:40px;border-radius:50%;background:' . $avatar . ';color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;flex-shrink:0;">' . e(cli_iniciales($r['nombre'])) . '</div>'
                .   '<div><div style="font-weight:700;font-size:13.5px;color:var(--text);">' . e($r['nombre']) . '</div><div style="font-size:12px;color:var(--text2);">' . $kind . '</div></div></div></td>'
                . '<td style="padding:12px 12px;font-size:13px;font-family:monospace;color:var(--text2);">' . e($r['rnc_cedula'] ?: '—') . '</td>'
                . '<td style="padding:12px 12px;font-size:13px;color:var(--text2);">' . e($r['telefono'] ?: $r['celular'] ?: '—') . '</td>'
                . '<td style="padding:12px 12px;font-size:13px;color:var(--text2);">' . e($r['ciudad'] ?: '—') . '</td>'
                . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:' . $stCol . ';background:' . $stBg . ';padding:4px 11px;border-radius:8px;">' . $stTxt . '</span></td>'
                . '<td style="padding:12px 12px;text-align:right;font-weight:800;font-size:13.5px;color:' . $balColor . ';">' . e(rd($bal)) . '</td>'
                . '<td style="padding:12px 16px;"><div style="display:flex;align-items:center;justify-content:center;gap:7px;">'
                .   '<button type="button" class="cli-ver" data-id="' . (int)$r['id'] . '" title="Ver ficha" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(13,202,168,.12);color:#0DCAA8;display:flex;align-items:center;justify-content:center;font-size:14px;cursor:pointer;"><i class="bi bi-eye"></i></button>'
                .   '<button type="button" class="cli-editar" data-id="' . (int)$r['id'] . '" title="Editar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(59,130,246,.12);color:#3B82F6;display:flex;align-items:center;justify-content:center;font-size:13px;cursor:pointer;"><i class="bi bi-pencil"></i></button>'
                .   '<button type="button" class="cli-eliminar" data-id="' . (int)$r['id'] . '" data-nombre="' . e($r['nombre']) . '" title="Eliminar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(239,68,68,.12);color:#EF4444;display:flex;align-items:center;justify-content:center;font-size:13px;cursor:pointer;"><i class="bi bi-trash3"></i></button>'
                . '</div></td></tr>';
        }
        return $h;
    }
}

/* =====================================================================
 *  Despachador JSON
 * ===================================================================== */
if (!defined('SVN_CLIENTES_INCLUDE')) {
    requerir_login();
    requerir_permiso('clientes', 'ver');

    $accion = post('accion', get('accion', 'listar'));

    switch ($accion) {
        case 'listar':
            $q       = post('q', get('q', ''));
            $estatus = post('estatus', get('estatus', 'Todos'));
            $ciudad  = post('ciudad', get('ciudad', 'Todas'));
            $sort    = post('sort', get('sort', 'codigo'));
            $pagina  = max(1, a_entero(post('pagina', get('pagina', 1))));
            $porPag  = 10;
            list($filas, $total) = cli_listar($q, $estatus, $ciudad, $sort, $pagina, $porPag);
            $paginas = max(1, (int) ceil($total / $porPag));
            $desde   = $total ? (($pagina - 1) * $porPag + 1) : 0;
            $hasta   = min($pagina * $porPag, $total);
            json_ok([
                'html'      => cli_render_filas($filas),
                'kpis'      => cli_kpis(),
                'pagina'    => $pagina,
                'paginas'   => $paginas,
                'rangeText' => $total ? "Mostrando {$desde}–{$hasta} de $total clientes" : 'Sin resultados',
            ], 'Listado de clientes');
            break;

        case 'obtener':
            $c = cli_obtener(a_entero(post('id', get('id', 0))));
            if (!$c) json_error('Cliente no encontrado.', 404);
            json_ok($c, 'Cliente');
            break;

        case 'guardar':
            $id = a_entero(post('id', 0));
            requerir_permiso('clientes', $id > 0 ? 'editar' : 'crear');
            try {
                $nid = cli_guardar($_POST);
                json_ok(['id' => $nid], $id > 0 ? 'Cliente actualizado correctamente.' : 'Cliente creado correctamente.');
            } catch (InvalidArgumentException $e) {
                json_error($e->getMessage(), 422);
            } catch (Throwable $e) {
                json_error('No se pudo guardar: ' . (APP_DEBUG ? $e->getMessage() : 'error interno'), 500);
            }
            break;

        case 'eliminar':
            requerir_permiso('clientes', 'eliminar');
            try {
                cli_eliminar(a_entero(post('id', 0)));
                json_ok([], 'Cliente eliminado.');
            } catch (Throwable $e) {
                json_error($e->getMessage(), 409);
            }
            break;

        case 'exportar':
            $params = [];
            $where = cli_where(get('q', ''), get('estatus', 'Todos'), get('ciudad', 'Todas'), $params);
            $filas = db_todo("SELECT codigo,nombre,rnc_cedula,telefono,celular,email,ciudad,sector,limite_credito,balance,estatus FROM clientes WHERE $where ORDER BY " . cli_orden(get('sort', 'codigo')), $params);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="clientes_' . date('Ymd') . '.csv"');
            $out = fopen('php://output', 'w');
            fprintf($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Código','Nombre','RNC/Cédula','Teléfono','Celular','Email','Ciudad','Sector','Límite crédito','Balance','Estatus']);
            foreach ($filas as $f) {
                fputcsv($out, [$f['codigo'],$f['nombre'],$f['rnc_cedula'],$f['telefono'],$f['celular'],$f['email'],$f['ciudad'],$f['sector'],$f['limite_credito'],$f['balance'],$f['estatus']]);
            }
            fclose($out);
            exit;

        default:
            json_error('Acción no reconocida.', 400);
    }
}
