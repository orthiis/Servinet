<?php
/**
 * =====================================================================
 *  SERVINET · ajax/inventario.php
 *  Movimientos de inventario (Entradas, Salidas, Ajustes) que ACTUALIZAN
 *  el stock real del producto y dejan traza, más el Kardex por producto.
 * ---------------------------------------------------------------------
 *  Acciones: listar | registrar | kardex | productos | exportar
 *  Librería: definir SVN_INVENTARIO_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

/* =====================================================================
 *  Ayudantes
 * ===================================================================== */
if (!function_exists('inv_tipo_estilo')) {
    function inv_tipo_estilo(string $tipo): array
    {
        switch (strtolower($tipo)) {
            case 'entrada': return ['#10B981', 'rgba(16,185,129,.13)', 'Entrada'];
            case 'salida':  return ['#EF4444', 'rgba(239,68,68,.13)',  'Salida'];
            default:        return ['#F59E0B', 'rgba(245,158,11,.15)', 'Ajuste'];
        }
    }
}

/* =====================================================================
 *  KPIs
 * ===================================================================== */
if (!function_exists('inv_kpis')) {
    function inv_kpis(): array
    {
        return [
            'unidades'    => (int) db_valor("SELECT COALESCE(SUM(stock),0) FROM productos WHERE estatus='activo'"),
            'valor'       => (float) db_valor("SELECT COALESCE(SUM(stock * precio_compra),0) FROM productos"),
            'movimientos' => (int) db_valor("SELECT COUNT(*) FROM inventario_movimientos WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())"),
            'bajo'        => (int) db_valor("SELECT COUNT(*) FROM productos WHERE estatus='activo' AND stock <= stock_minimo"),
        ];
    }
}

/* =====================================================================
 *  Listado de movimientos
 * ===================================================================== */
if (!function_exists('inv_where')) {
    function inv_where(string $q, string $tipo, string $fecha, array &$params): string
    {
        $cond = ['1=1'];
        if ($q !== '') {
            $cond[] = "(p.nombre LIKE ? OR im.motivo LIKE ? OR im.referencia LIKE ?)";
            $like = "%$q%"; array_push($params, $like, $like, $like);
        }
        if ($tipo !== '' && $tipo !== 'Todos') { $cond[] = "im.tipo = ?"; $params[] = strtolower($tipo); }
        if ($fecha !== '') { $cond[] = "DATE(im.fecha) = ?"; $params[] = $fecha; }
        return implode(' AND ', $cond);
    }
}

if (!function_exists('inv_listar')) {
    function inv_listar(string $q = '', string $tipo = 'Todos', string $fecha = '', int $pagina = 1, int $porPagina = 12): array
    {
        $params = [];
        $where  = inv_where($q, $tipo, $fecha, $params);
        $total  = (int) db_valor("SELECT COUNT(*) FROM inventario_movimientos im LEFT JOIN productos p ON p.id=im.producto_id WHERE $where", $params);
        $pagina = max(1, $pagina);
        $offset = ($pagina - 1) * $porPagina;
        $filas  = db_todo(
            "SELECT im.*, p.nombre AS producto, p.codigo AS prod_codigo, u.nombre AS usuario
               FROM inventario_movimientos im
          LEFT JOIN productos p ON p.id = im.producto_id
          LEFT JOIN usuarios u  ON u.id = im.usuario_id
              WHERE $where
              ORDER BY im.fecha DESC, im.id DESC
              LIMIT $porPagina OFFSET $offset",
            $params
        );
        return [$filas, $total];
    }
}

if (!function_exists('inv_render_filas')) {
    function inv_render_filas(array $filas): string
    {
        if (empty($filas)) {
            return '<tr><td colspan="7" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No hay movimientos registrados.</td></tr>';
        }
        $h = '';
        foreach ($filas as $r) {
            list($tCol, $tBg, $tTxt) = inv_tipo_estilo($r['tipo']);
            $cant = (int) $r['cantidad'];
            $signo = $r['tipo'] === 'salida' ? '−' : ($r['tipo'] === 'entrada' ? '+' : '±');
            $qCol = $r['tipo'] === 'salida' ? '#EF4444' : ($r['tipo'] === 'entrada' ? '#10B981' : '#F59E0B');
            $h .= '<tr style="border-top:1px solid var(--border);">'
                . '<td style="padding:12px 16px;font-size:12.5px;color:var(--text2);">' . e(fecha_hora($r['fecha'])) . '</td>'
                . '<td style="padding:12px 12px;"><div style="font-weight:700;font-size:13px;color:var(--text);">' . e($r['producto'] ?: 'Producto eliminado') . '</div><div style="font-size:11.5px;color:var(--text2);">' . e($r['prod_codigo'] ?? '') . '</div></td>'
                . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:' . $tCol . ';background:' . $tBg . ';padding:4px 11px;border-radius:8px;">' . $tTxt . '</span></td>'
                . '<td style="padding:12px 12px;font-size:13px;color:var(--text);">' . e($r['motivo'] ?: '—') . '</td>'
                . '<td style="padding:12px 12px;font-size:12.5px;font-family:monospace;color:var(--text2);">' . e($r['referencia'] ?: '—') . '</td>'
                . '<td style="padding:12px 12px;text-align:center;font-weight:800;font-size:13px;color:' . $qCol . ';">' . $signo . abs($cant) . '</td>'
                . '<td style="padding:12px 16px;text-align:center;font-weight:700;font-size:13px;color:var(--text);">' . (int)$r['stock_resultante'] . '</td>'
                . '</tr>';
        }
        return $h;
    }
}

/* =====================================================================
 *  Registrar un movimiento (actualiza el stock real)
 * ===================================================================== */
if (!function_exists('inv_registrar')) {
    function inv_registrar(array $d): array
    {
        $pid      = a_entero($d['producto_id'] ?? 0);
        $tipo     = strtolower(limpiar($d['tipo'] ?? ''));
        $cantidad = a_entero($d['cantidad'] ?? 0);
        $motivo   = limpiar($d['motivo'] ?? '');
        $ref      = limpiar($d['referencia'] ?? '');
        $obs      = limpiar($d['observaciones'] ?? '');

        if (!in_array($tipo, ['entrada','salida','ajuste'], true)) {
            throw new InvalidArgumentException('Tipo de movimiento no válido.');
        }
        if ($pid <= 0) throw new InvalidArgumentException('Selecciona un producto.');
        if ($tipo !== 'ajuste' && $cantidad <= 0) {
            throw new InvalidArgumentException('La cantidad debe ser mayor que cero.');
        }
        if ($tipo === 'ajuste' && $cantidad < 0) {
            throw new InvalidArgumentException('El nuevo stock no puede ser negativo.');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT stock, nombre, codigo FROM productos WHERE id = ? FOR UPDATE");
            $st->execute([$pid]);
            $prod = $st->fetch();
            if (!$prod) throw new RuntimeException('El producto no existe.');
            $stockActual = (int) $prod['stock'];

            if ($tipo === 'entrada') {
                $nuevo = $stockActual + $cantidad;
                $movCant = $cantidad;
            } elseif ($tipo === 'salida') {
                if ($cantidad > $stockActual) {
                    throw new RuntimeException("Stock insuficiente: hay $stockActual unidades y se intentan sacar $cantidad.");
                }
                $nuevo = $stockActual - $cantidad;
                $movCant = $cantidad;
            } else { // ajuste: la cantidad es el NUEVO stock físico
                $nuevo = $cantidad;
                $movCant = $nuevo - $stockActual; // diferencia (puede ser negativa)
            }

            db_ejecutar("UPDATE productos SET stock = ? WHERE id = ?", [$nuevo, $pid]);
            db_ejecutar(
                "INSERT INTO inventario_movimientos (producto_id,tipo,cantidad,stock_resultante,motivo,referencia,usuario_id,observaciones)
                 VALUES (?,?,?,?,?,?,?,?)",
                [$pid, $tipo, $movCant, $nuevo, $motivo, $ref, (usuario_id() ?: null), $obs]
            );
            $pdo->commit();

            registrar_bitacora('Registró ' . $tipo . ' de inventario', 'inventario',
                $prod['nombre'] . ' · ' . ($tipo === 'ajuste' ? "nuevo stock $nuevo" : ($tipo === 'entrada' ? "+$cantidad" : "-$cantidad")));

            return ['producto' => $prod['nombre'], 'stock' => $nuevo, 'tipo' => $tipo];
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

/* =====================================================================
 *  Kardex por producto (historial + serie para el gráfico)
 * ===================================================================== */
if (!function_exists('inv_kardex')) {
    function inv_kardex(int $pid): array
    {
        $prod = db_uno("SELECT id, nombre, codigo, stock FROM productos WHERE id = ?", [$pid]);
        if (!$prod) return ['producto' => null];

        $movs = db_todo(
            "SELECT tipo, cantidad, stock_resultante, motivo, referencia, fecha
               FROM inventario_movimientos
              WHERE producto_id = ?
              ORDER BY fecha ASC, id ASC", [$pid]
        );

        // Serie para el gráfico (evolución del stock)
        $labels = [];
        $serie  = [];
        foreach ($movs as $m) {
            $labels[] = fecha($m['fecha']);
            $serie[]  = (int) $m['stock_resultante'];
        }
        // Tabla (más reciente primero)
        $tabla = array_reverse($movs);

        return [
            'producto' => $prod,
            'labels'   => $labels,
            'serie'    => $serie,
            'movs'     => $tabla,
        ];
    }
}

if (!function_exists('inv_productos')) {
    function inv_productos(): array
    {
        return db_todo("SELECT id, codigo, nombre, stock FROM productos WHERE estatus='activo' ORDER BY nombre");
    }
}

/* =====================================================================
 *  Despachador JSON
 * ===================================================================== */
if (!defined('SVN_INVENTARIO_INCLUDE')) {
    requerir_login();
    requerir_permiso('inventario', 'ver');

    $accion = post('accion', get('accion', 'listar'));

    switch ($accion) {
        case 'listar':
            $q     = post('q', get('q', ''));
            $tipo  = post('tipo', get('tipo', 'Todos'));
            $fecha = post('fecha', get('fecha', ''));
            $pag   = max(1, a_entero(post('pagina', get('pagina', 1))));
            $porPag = 12;
            list($filas, $total) = inv_listar($q, $tipo, $fecha, $pag, $porPag);
            $paginas = max(1, (int) ceil($total / $porPag));
            $desde = $total ? (($pag - 1) * $porPag + 1) : 0;
            $hasta = min($pag * $porPag, $total);
            json_ok([
                'html'      => inv_render_filas($filas),
                'kpis'      => inv_kpis(),
                'pagina'    => $pag,
                'paginas'   => $paginas,
                'rangeText' => $total ? "Mostrando {$desde}–{$hasta} de $total movimientos" : 'Sin resultados',
            ], 'Movimientos');
            break;

        case 'productos':
            json_ok(['productos' => inv_productos()], 'Productos');
            break;

        case 'registrar':
            requerir_permiso('inventario', 'crear');
            try {
                $res = inv_registrar($_POST);
                json_ok($res, 'Movimiento registrado. Stock actualizado a ' . $res['stock'] . '.');
            } catch (InvalidArgumentException $e) {
                json_error($e->getMessage(), 422);
            } catch (Throwable $e) {
                json_error($e->getMessage(), 409);
            }
            break;

        case 'kardex':
            $k = inv_kardex(a_entero(post('id', get('id', 0))));
            if (empty($k['producto'])) json_error('Producto no encontrado.', 404);
            // Pre-renderizar la tabla del kardex
            $rows = '';
            foreach ($k['movs'] as $m) {
                list($tCol, $tBg, $tTxt) = inv_tipo_estilo($m['tipo']);
                $cant = (int) $m['cantidad'];
                $signo = $cant < 0 ? '−' : '+';
                $qCol = $cant < 0 ? '#EF4444' : '#10B981';
                $rows .= '<tr style="border-top:1px solid var(--border);">'
                    . '<td style="padding:10px 14px;font-size:12.5px;color:var(--text2);">' . e(fecha_hora($m['fecha'])) . '</td>'
                    . '<td style="padding:10px 12px;text-align:center;"><span style="font-size:10.5px;font-weight:700;color:' . $tCol . ';background:' . $tBg . ';padding:3px 9px;border-radius:7px;">' . $tTxt . '</span></td>'
                    . '<td style="padding:10px 12px;font-size:12.5px;color:var(--text);">' . e($m['motivo'] ?: '—') . '</td>'
                    . '<td style="padding:10px 12px;text-align:center;font-weight:800;font-size:12.5px;color:' . $qCol . ';">' . $signo . abs($cant) . '</td>'
                    . '<td style="padding:10px 14px;text-align:center;font-weight:700;font-size:12.5px;color:var(--text);">' . (int)$m['stock_resultante'] . '</td>'
                    . '</tr>';
            }
            if ($rows === '') {
                $rows = '<tr><td colspan="5" style="padding:24px;text-align:center;color:var(--text2);font-size:13px;">Este producto aún no tiene movimientos.</td></tr>';
            }
            json_ok([
                'producto' => $k['producto'],
                'labels'   => $k['labels'],
                'serie'    => $k['serie'],
                'html'     => $rows,
            ], 'Kardex');
            break;

        case 'exportar':
            $params = [];
            $where = inv_where(get('q', ''), get('tipo', 'Todos'), get('fecha', ''), $params);
            $filas = db_todo("SELECT im.fecha, p.nombre prod, im.tipo, im.motivo, im.referencia, im.cantidad, im.stock_resultante FROM inventario_movimientos im LEFT JOIN productos p ON p.id=im.producto_id WHERE $where ORDER BY im.fecha DESC", $params);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="inventario_' . date('Ymd') . '.csv"');
            $out = fopen('php://output', 'w'); fprintf($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Fecha','Producto','Tipo','Motivo','Referencia','Cantidad','Stock resultante']);
            foreach ($filas as $f) fputcsv($out, [$f['fecha'],$f['prod'],$f['tipo'],$f['motivo'],$f['referencia'],$f['cantidad'],$f['stock_resultante']]);
            fclose($out); exit;

        default:
            json_error('Acción no reconocida.', 400);
    }
}
