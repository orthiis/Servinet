<?php
/**
 * =====================================================================
 *  SERVINET · ajax/proveedores.php
 *  CRUD completo de proveedores + KPIs + exportación a CSV.
 * ---------------------------------------------------------------------
 *  Doble papel (igual que el dashboard):
 *   1) ENDPOINT AJAX directo: responde JSON según ?accion=
 *        listar | obtener | guardar | eliminar | exportar
 *   2) LIBRERÍA: si la página lo incluye con SVN_PROVEEDORES_INCLUDE
 *      definida, solo expone las funciones (sin imprimir).
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

/* =====================================================================
 *  AYUDANTES VISUALES (compartidos con la página)
 * ===================================================================== */
if (!function_exists('prov_iniciales')) {
    function prov_iniciales(string $nombre): string
    {
        $p = preg_split('/\s+/', trim($nombre));
        $i = mb_strtoupper(mb_substr($p[0] ?? 'P', 0, 1));
        if (count($p) > 1) $i .= mb_strtoupper(mb_substr(end($p), 0, 1));
        return $i ?: 'P';
    }
}
if (!function_exists('prov_color_avatar')) {
    function prov_color_avatar(string $semilla): string
    {
        $colores = [
            'linear-gradient(135deg,#3B82F6,#60A5FA)',
            'linear-gradient(135deg,#0DCAA8,#00B894)',
            'linear-gradient(135deg,#8B5CF6,#6366F1)',
            'linear-gradient(135deg,#F59E0B,#FBBF24)',
            'linear-gradient(135deg,#EF4444,#F87171)',
            'linear-gradient(135deg,#10B981,#34D399)',
        ];
        return $colores[abs(crc32($semilla)) % count($colores)];
    }
}

/* =====================================================================
 *  CONSULTAS
 * ===================================================================== */

/** Construye el WHERE de búsqueda/estatus y sus parámetros. */
if (!function_exists('prov_where')) {
    function prov_where(string $q, string $estatus, array &$params): string
    {
        $cond = ['1=1'];
        if ($q !== '') {
            $cond[] = "(nombre LIKE ? OR rnc LIKE ? OR contacto LIKE ? OR codigo LIKE ? OR email LIKE ?)";
            $like = "%$q%";
            array_push($params, $like, $like, $like, $like, $like);
        }
        if ($estatus !== '' && $estatus !== 'Todos') {
            $cond[] = "estatus = ?";
            $params[] = strtolower($estatus);
        }
        return implode(' AND ', $cond);
    }
}

/** Lista proveedores filtrados y paginados. Devuelve [filas, total]. */
if (!function_exists('prov_listar')) {
    function prov_listar(string $q = '', string $estatus = 'Todos', int $pagina = 1, int $porPagina = 10): array
    {
        $params = [];
        $where  = prov_where($q, $estatus, $params);
        $total  = (int) db_valor("SELECT COUNT(*) FROM proveedores WHERE $where", $params);

        $pagina    = max(1, $pagina);
        $offset    = ($pagina - 1) * $porPagina;
        $filas = db_todo(
            "SELECT * FROM proveedores WHERE $where
              ORDER BY nombre ASC
              LIMIT $porPagina OFFSET $offset",
            $params
        );
        return [$filas, $total];
    }
}

/** KPIs de la cabecera. */
if (!function_exists('prov_kpis')) {
    function prov_kpis(): array
    {
        $total   = (int) db_valor("SELECT COUNT(*) FROM proveedores");
        $activos = (int) db_valor("SELECT COUNT(*) FROM proveedores WHERE estatus='activo'");
        $balance = (float) db_valor("SELECT COALESCE(SUM(balance),0) FROM proveedores");
        $compras = (float) db_valor(
            "SELECT COALESCE(SUM(total),0) FROM compras
              WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())"
        );
        return ['total'=>$total, 'activos'=>$activos, 'balance'=>$balance, 'compras'=>$compras];
    }
}

/** Un proveedor por id (para el modal de edición). */
if (!function_exists('prov_obtener')) {
    function prov_obtener(int $id): ?array
    {
        return db_uno("SELECT * FROM proveedores WHERE id = ?", [$id]) ?: null;
    }
}

/** Genera el próximo código tipo PROV-0001. */
if (!function_exists('prov_proximo_codigo')) {
    function prov_proximo_codigo(): string
    {
        $max = (int) db_valor(
            "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(codigo,'-',-1) AS UNSIGNED)),0)
               FROM proveedores WHERE codigo LIKE 'PROV-%'"
        );
        return generar_codigo('PROV', $max + 1);
    }
}

/** Inserta o actualiza un proveedor. Devuelve el id. */
if (!function_exists('prov_guardar')) {
    function prov_guardar(array $d): int
    {
        $id      = (int) ($d['id'] ?? 0);
        $nombre  = limpiar($d['nombre'] ?? '');
        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre del proveedor es obligatorio.');
        }
        $campos = [
            'nombre'        => $nombre,
            'rnc'           => limpiar($d['rnc'] ?? ''),
            'contacto'      => limpiar($d['contacto'] ?? ''),
            'telefono'      => limpiar($d['telefono'] ?? ''),
            'celular'       => limpiar($d['celular'] ?? ''),
            'email'         => limpiar($d['email'] ?? ''),
            'direccion'     => limpiar($d['direccion'] ?? ''),
            'ciudad'        => limpiar($d['ciudad'] ?? ''),
            'dias_credito'  => a_entero($d['dias_credito'] ?? 0),
            'balance'       => a_numero($d['balance'] ?? 0),
            'estatus'       => (strtolower($d['estatus'] ?? 'activo') === 'inactivo') ? 'inactivo' : 'activo',
            'observaciones' => limpiar($d['observaciones'] ?? ''),
        ];

        if ($id > 0) {
            $sets = [];
            $vals = [];
            foreach ($campos as $col => $val) { $sets[] = "$col = ?"; $vals[] = $val; }
            $vals[] = $id;
            db_ejecutar("UPDATE proveedores SET " . implode(', ', $sets) . " WHERE id = ?", $vals);
            registrar_bitacora('Editó proveedor', 'proveedores', $nombre);
            return $id;
        }

        $codigo = prov_proximo_codigo();
        $cols   = array_merge(['codigo' => $codigo], $campos);
        $ph     = implode(',', array_fill(0, count($cols), '?'));
        $nuevo  = (int) db_ejecutar(
            "INSERT INTO proveedores (" . implode(',', array_keys($cols)) . ") VALUES ($ph)",
            array_values($cols)
        );
        registrar_bitacora('Creó proveedor', 'proveedores', $nombre);
        return $nuevo;
    }
}

/** Elimina un proveedor (si no tiene compras asociadas). */
if (!function_exists('prov_eliminar')) {
    function prov_eliminar(int $id): void
    {
        $usados = (int) db_valor("SELECT COUNT(*) FROM compras WHERE proveedor_id = ?", [$id]);
        if ($usados > 0) {
            throw new RuntimeException(
                "No se puede eliminar: el proveedor tiene $usados compra(s) registradas. " .
                "Puedes marcarlo como inactivo."
            );
        }
        $prov = prov_obtener($id);
        db_ejecutar("DELETE FROM proveedores WHERE id = ?", [$id]);
        registrar_bitacora('Eliminó proveedor', 'proveedores', $prov['nombre'] ?? ('#' . $id));
    }
}

/** Renderiza las filas <tr> de la tabla (mismo diseño que la maqueta). */
if (!function_exists('prov_render_filas')) {
    function prov_render_filas(array $filas): string
    {
        if (empty($filas)) {
            return '<tr><td colspan="9" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No se encontraron proveedores.</td></tr>';
        }
        $h = '';
        foreach ($filas as $r) {
            $bal      = (float) $r['balance'];
            $balColor = $bal > 0 ? '#EF4444' : 'var(--text2)';
            $avatar   = prov_color_avatar($r['codigo'] . $r['nombre']);
            $iniciales= prov_iniciales($r['nombre']);
            $esAct    = $r['estatus'] === 'activo';
            $stBg     = $esAct ? 'rgba(16,185,129,.13)' : 'rgba(107,114,128,.14)';
            $stCol    = $esAct ? '#10B981' : '#6B7280';
            $stTxt    = $esAct ? 'Activo' : 'Inactivo';

            $h .= '<tr style="border-top:1px solid var(--border);">'
                . '<td style="padding:12px 16px;font-weight:800;font-size:12.5px;color:#0DCAA8;">' . e($r['codigo']) . '</td>'
                . '<td style="padding:12px 12px;"><div style="display:flex;align-items:center;gap:11px;">'
                .   '<div style="width:38px;height:38px;border-radius:10px;background:' . $avatar . ';color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;flex-shrink:0;">' . e($iniciales) . '</div>'
                .   '<div style="font-weight:700;font-size:13px;color:var(--text);max-width:220px;">' . e($r['nombre']) . '</div></div></td>'
                . '<td style="padding:12px 12px;font-size:12.5px;font-family:monospace;color:var(--text2);">' . e($r['rnc'] ?: '—') . '</td>'
                . '<td style="padding:12px 12px;font-size:13px;color:var(--text);">' . e($r['contacto'] ?: '—') . '</td>'
                . '<td style="padding:12px 12px;font-size:13px;color:var(--text2);">' . e($r['telefono'] ?: $r['celular'] ?: '—') . '</td>'
                . '<td style="padding:12px 12px;font-size:12.5px;color:var(--text2);">' . e($r['email'] ?: '—') . '</td>'
                . '<td style="padding:12px 12px;text-align:right;font-weight:800;font-size:13.5px;color:' . $balColor . ';">' . e(rd($bal)) . '</td>'
                . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:' . $stCol . ';background:' . $stBg . ';padding:4px 11px;border-radius:8px;">' . $stTxt . '</span></td>'
                . '<td style="padding:12px 16px;"><div style="display:flex;align-items:center;justify-content:center;gap:7px;">'
                .   '<button type="button" class="prov-ver" data-id="' . (int)$r['id'] . '" title="Ver" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(13,202,168,.12);color:#0DCAA8;display:flex;align-items:center;justify-content:center;font-size:14px;cursor:pointer;"><i class="bi bi-eye"></i></button>'
                .   '<button type="button" class="prov-editar" data-id="' . (int)$r['id'] . '" title="Editar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(59,130,246,.12);color:#3B82F6;display:flex;align-items:center;justify-content:center;font-size:13px;cursor:pointer;"><i class="bi bi-pencil"></i></button>'
                .   '<button type="button" class="prov-eliminar" data-id="' . (int)$r['id'] . '" data-nombre="' . e($r['nombre']) . '" title="Eliminar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(239,68,68,.12);color:#EF4444;display:flex;align-items:center;justify-content:center;font-size:13px;cursor:pointer;"><i class="bi bi-trash3"></i></button>'
                . '</div></td></tr>';
        }
        return $h;
    }
}

/* =====================================================================
 *  DESPACHADOR JSON (solo si NO se incluye como librería)
 * ===================================================================== */
if (!defined('SVN_PROVEEDORES_INCLUDE')) {
    requerir_login();
    requerir_permiso('proveedores', 'ver');

    $accion = post('accion', get('accion', 'listar'));

    switch ($accion) {

        case 'listar':
            $q        = post('q', get('q', ''));
            $estatus  = post('estatus', get('estatus', 'Todos'));
            $pagina   = max(1, a_entero(post('pagina', get('pagina', 1))));
            $porPag   = 10;
            list($filas, $total) = prov_listar($q, $estatus, $pagina, $porPag);
            $paginas  = max(1, (int) ceil($total / $porPag));
            $desde    = $total ? (($pagina - 1) * $porPag + 1) : 0;
            $hasta    = min($pagina * $porPag, $total);
            json_ok([
                'html'      => prov_render_filas($filas),
                'kpis'      => prov_kpis(),
                'total'     => $total,
                'pagina'    => $pagina,
                'paginas'   => $paginas,
                'rangeText' => $total ? "Mostrando {$desde}–{$hasta} de $total proveedores" : 'Sin resultados',
            ], 'Listado de proveedores');
            break;

        case 'obtener':
            requerir_permiso('proveedores', 'ver');
            $p = prov_obtener(a_entero(post('id', get('id', 0))));
            if (!$p) json_error('Proveedor no encontrado.', 404);
            json_ok($p, 'Proveedor');
            break;

        case 'guardar':
            $id = a_entero(post('id', 0));
            requerir_permiso('proveedores', $id > 0 ? 'editar' : 'crear');
            try {
                $nuevoId = prov_guardar($_POST);
                json_ok(['id' => $nuevoId], $id > 0 ? 'Proveedor actualizado correctamente.' : 'Proveedor creado correctamente.');
            } catch (InvalidArgumentException $e) {
                json_error($e->getMessage(), 422);
            } catch (Throwable $e) {
                json_error('No se pudo guardar: ' . (APP_DEBUG ? $e->getMessage() : 'error interno'), 500);
            }
            break;

        case 'eliminar':
            requerir_permiso('proveedores', 'eliminar');
            try {
                prov_eliminar(a_entero(post('id', 0)));
                json_ok([], 'Proveedor eliminado.');
            } catch (Throwable $e) {
                json_error($e->getMessage(), 409);
            }
            break;

        case 'exportar':
            requerir_permiso('proveedores', 'ver');
            $q       = get('q', '');
            $estatus = get('estatus', 'Todos');
            $params  = [];
            $where   = prov_where($q, $estatus, $params);
            $filas   = db_todo("SELECT codigo,nombre,rnc,contacto,telefono,celular,email,ciudad,dias_credito,balance,estatus FROM proveedores WHERE $where ORDER BY nombre ASC", $params);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="proveedores_' . date('Ymd') . '.csv"');
            $out = fopen('php://output', 'w');
            fprintf($out, "\xEF\xBB\xBF"); // BOM para Excel
            fputcsv($out, ['Código','Nombre','RNC','Contacto','Teléfono','Celular','Email','Ciudad','Días crédito','Balance','Estatus']);
            foreach ($filas as $f) {
                fputcsv($out, [$f['codigo'],$f['nombre'],$f['rnc'],$f['contacto'],$f['telefono'],$f['celular'],$f['email'],$f['ciudad'],$f['dias_credito'],$f['balance'],$f['estatus']]);
            }
            fclose($out);
            exit;

        default:
            json_error('Acción no reconocida.', 400);
    }
}
