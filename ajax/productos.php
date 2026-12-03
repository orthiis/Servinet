<?php
/**
 * =====================================================================
 *  SERVINET · ajax/productos.php
 *  CRUD completo de productos: categorías, marcas, proveedores, subida
 *  de imagen y badges de stock (Disponible / Stock bajo / Agotado).
 * ---------------------------------------------------------------------
 *  Acciones: listar | obtener | guardar | eliminar | exportar | listas
 *  Librería: definir SVN_PRODUCTOS_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

/* =====================================================================
 *  Ayudantes
 * ===================================================================== */
if (!function_exists('prod_icono_cat')) {
    function prod_icono_cat(?string $cat): array
    {
        $c = mb_strtolower((string) $cat);
        $map = [
            'televis' => ['bi-tv', '#3B82F6'], 'laptop' => ['bi-laptop', '#8B5CF6'],
            'celular' => ['bi-phone', '#0DCAA8'], 'tablet' => ['bi-tablet', '#F59E0B'],
            'audio' => ['bi-speaker', '#10B981'], 'repuesto' => ['bi-cpu', '#EF4444'],
            'monitor' => ['bi-display', '#3B82F6'], 'consola' => ['bi-controller', '#8B5CF6'],
        ];
        foreach ($map as $k => $v) {
            if (strpos($c, $k) !== false) return $v;
        }
        return ['bi-box-seam', '#6B7280'];
    }
}
/** Estado por stock: Disponible / Stock bajo / Agotado. */
if (!function_exists('prod_estado_stock')) {
    function prod_estado_stock(int $stock, int $min): array
    {
        if ($stock <= 0)     return ['Agotado',    '#EF4444', 'rgba(239,68,68,.13)'];
        if ($stock <= $min)  return ['Stock bajo', '#F59E0B', 'rgba(245,158,11,.15)'];
        return ['Disponible', '#10B981', 'rgba(16,185,129,.13)'];
    }
}

/* =====================================================================
 *  Listas para selects (categorías, marcas, proveedores)
 * ===================================================================== */
if (!function_exists('prod_listas')) {
    function prod_listas(): array
    {
        return [
            'categorias'  => db_todo("SELECT id, nombre FROM categorias ORDER BY nombre"),
            'marcas'      => db_todo("SELECT id, nombre FROM marcas ORDER BY nombre"),
            'proveedores' => db_todo("SELECT id, nombre FROM proveedores WHERE estatus='activo' ORDER BY nombre"),
        ];
    }
}
/** Devuelve el id de una categoría por nombre, creándola si no existe. */
if (!function_exists('prod_categoria_id')) {
    function prod_categoria_id(string $nombre): ?int
    {
        $nombre = trim($nombre);
        if ($nombre === '') return null;
        $id = db_valor("SELECT id FROM categorias WHERE nombre = ? LIMIT 1", [$nombre]);
        if ($id) return (int) $id;
        return (int) db_ejecutar("INSERT INTO categorias (nombre) VALUES (?)", [$nombre]);
    }
}
if (!function_exists('prod_marca_id')) {
    function prod_marca_id(string $nombre): ?int
    {
        $nombre = trim($nombre);
        if ($nombre === '') return null;
        $id = db_valor("SELECT id FROM marcas WHERE nombre = ? LIMIT 1", [$nombre]);
        if ($id) return (int) $id;
        return (int) db_ejecutar("INSERT INTO marcas (nombre) VALUES (?)", [$nombre]);
    }
}

/* =====================================================================
 *  Consultas principales
 * ===================================================================== */
if (!function_exists('prod_where')) {
    function prod_where(string $q, string $cat, string $marca, array &$params): string
    {
        $cond = ['1=1'];
        if ($q !== '') {
            $cond[] = "(p.nombre LIKE ? OR p.codigo LIKE ? OR p.modelo LIKE ?)";
            $like = "%$q%"; array_push($params, $like, $like, $like);
        }
        if ($cat !== '' && $cat !== 'Todas' && $cat !== '0') { $cond[] = "p.categoria_id = ?"; $params[] = (int) $cat; }
        if ($marca !== '' && $marca !== 'Todas' && $marca !== '0') { $cond[] = "p.marca_id = ?"; $params[] = (int) $marca; }
        return implode(' AND ', $cond);
    }
}

if (!function_exists('prod_listar')) {
    function prod_listar(string $q = '', string $cat = 'Todas', string $marca = 'Todas', int $pagina = 1, int $porPagina = 10): array
    {
        $params = [];
        $where  = prod_where($q, $cat, $marca, $params);
        $total  = (int) db_valor("SELECT COUNT(*) FROM productos p WHERE $where", $params);
        $pagina = max(1, $pagina);
        $offset = ($pagina - 1) * $porPagina;
        $filas  = db_todo(
            "SELECT p.*, c.nombre AS categoria, m.nombre AS marca_nombre
               FROM productos p
          LEFT JOIN categorias c ON c.id = p.categoria_id
          LEFT JOIN marcas m     ON m.id = p.marca_id
              WHERE $where
              ORDER BY p.nombre ASC
              LIMIT $porPagina OFFSET $offset",
            $params
        );
        return [$filas, $total];
    }
}

if (!function_exists('prod_kpis')) {
    function prod_kpis(): array
    {
        return [
            'total'      => (int) db_valor("SELECT COUNT(*) FROM productos"),
            'valor'      => (float) db_valor("SELECT COALESCE(SUM(stock * precio_compra),0) FROM productos"),
            'bajo'       => (int) db_valor("SELECT COUNT(*) FROM productos WHERE estatus='activo' AND stock <= stock_minimo"),
            'categorias' => (int) db_valor("SELECT COUNT(*) FROM categorias"),
        ];
    }
}

if (!function_exists('prod_obtener')) {
    function prod_obtener(int $id): ?array
    {
        return db_uno(
            "SELECT p.*, c.nombre AS categoria, m.nombre AS marca_nombre
               FROM productos p
          LEFT JOIN categorias c ON c.id = p.categoria_id
          LEFT JOIN marcas m     ON m.id = p.marca_id
              WHERE p.id = ?", [$id]
        ) ?: null;
    }
}

if (!function_exists('prod_proximo_codigo')) {
    function prod_proximo_codigo(): string
    {
        $max = (int) db_valor("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(codigo,'-',-1) AS UNSIGNED)),0) FROM productos WHERE codigo LIKE 'PRD-%'");
        return generar_codigo('PRD', $max + 1, 3);
    }
}

/** Procesa la subida de imagen. Devuelve el nombre de archivo o null. */
if (!function_exists('prod_subir_imagen')) {
    function prod_subir_imagen(): ?string
    {
        if (empty($_FILES['imagen']) || ($_FILES['imagen']['error'] ?? 4) !== UPLOAD_ERR_OK) {
            return null;
        }
        $f = $_FILES['imagen'];
        if ($f['size'] > 3 * 1024 * 1024) {
            throw new InvalidArgumentException('La imagen no debe superar los 3 MB.');
        }
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $okExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $okExt, true)) {
            throw new InvalidArgumentException('Formato de imagen no permitido (usa JPG, PNG, WEBP o GIF).');
        }
        // Validar que sea imagen real
        $info = @getimagesize($f['tmp_name']);
        if ($info === false) {
            throw new InvalidArgumentException('El archivo no es una imagen válida.');
        }
        if (!is_dir(RUTA_UPLOADS)) @mkdir(RUTA_UPLOADS, 0775, true);
        $nombre = 'prod_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], RUTA_UPLOADS . '/' . $nombre)) {
            throw new RuntimeException('No se pudo guardar la imagen subida.');
        }
        return $nombre;
    }
}

if (!function_exists('prod_guardar')) {
    function prod_guardar(array $d): int
    {
        $id     = (int) ($d['id'] ?? 0);
        $nombre = limpiar($d['nombre'] ?? '');
        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre del producto es obligatorio.');
        }

        $campos = [
            'nombre'         => $nombre,
            'categoria_id'   => prod_categoria_id($d['categoria'] ?? ''),
            'marca_id'       => prod_marca_id($d['marca'] ?? ''),
            'modelo'         => limpiar($d['modelo'] ?? ''),
            'proveedor_id'   => (a_entero($d['proveedor_id'] ?? 0) ?: null),
            'precio_compra'  => a_numero($d['precio_compra'] ?? 0),
            'precio_venta'   => a_numero($d['precio_venta'] ?? 0),
            'stock'          => a_entero($d['stock'] ?? 0),
            'stock_minimo'   => a_entero($d['stock_minimo'] ?? 0),
            'ubicacion'      => limpiar($d['ubicacion'] ?? ''),
            'garantia_meses' => a_entero($d['garantia_meses'] ?? 0),
            'descripcion'    => limpiar($d['descripcion'] ?? ''),
            'estatus'        => (strtolower($d['estatus'] ?? 'activo') === 'inactivo') ? 'inactivo' : 'activo',
        ];

        // Imagen (opcional)
        $img = prod_subir_imagen();
        if ($img !== null) $campos['imagen'] = $img;

        if ($id > 0) {
            $sets = []; $vals = [];
            foreach ($campos as $col => $val) { $sets[] = "`$col` = ?"; $vals[] = $val; }
            $vals[] = $id;
            db_ejecutar("UPDATE productos SET " . implode(', ', $sets) . " WHERE id = ?", $vals);
            registrar_bitacora('Editó producto', 'productos', $nombre);
            return $id;
        }

        $campos = array_merge(['codigo' => prod_proximo_codigo()], $campos);
        $ph   = implode(',', array_fill(0, count($campos), '?'));
        $cols = '`' . implode('`,`', array_keys($campos)) . '`';
        $nuevo = (int) db_ejecutar("INSERT INTO productos ($cols) VALUES ($ph)", array_values($campos));
        // Movimiento de inventario inicial si entra con stock
        if ($campos['stock'] > 0) {
            db_ejecutar(
                "INSERT INTO inventario_movimientos (producto_id,tipo,cantidad,stock_resultante,motivo,referencia,usuario_id) VALUES (?,?,?,?,?,?,?)",
                [$nuevo, 'entrada', $campos['stock'], $campos['stock'], 'Stock inicial', $campos['codigo'], usuario_id() ?: null]
            );
        }
        registrar_bitacora('Creó producto', 'productos', $nombre);
        return $nuevo;
    }
}

if (!function_exists('prod_eliminar')) {
    function prod_eliminar(int $id): void
    {
        $ventas  = (int) db_valor("SELECT COUNT(*) FROM venta_detalle WHERE producto_id = ?", [$id]);
        $compras = (int) db_valor("SELECT COUNT(*) FROM compra_detalle WHERE producto_id = ?", [$id]);
        if ($ventas > 0 || $compras > 0) {
            throw new RuntimeException('No se puede eliminar: el producto tiene ventas o compras asociadas. Márcalo como inactivo.');
        }
        $p = db_uno("SELECT nombre, imagen FROM productos WHERE id = ?", [$id]);
        db_ejecutar("DELETE FROM inventario_movimientos WHERE producto_id = ?", [$id]);
        db_ejecutar("DELETE FROM productos WHERE id = ?", [$id]);
        if (!empty($p['imagen']) && is_file(RUTA_UPLOADS . '/' . $p['imagen'])) {
            @unlink(RUTA_UPLOADS . '/' . $p['imagen']);
        }
        registrar_bitacora('Eliminó producto', 'productos', $p['nombre'] ?? ('#' . $id));
    }
}

if (!function_exists('prod_render_filas')) {
    function prod_render_filas(array $filas): string
    {
        if (empty($filas)) {
            return '<tr><td colspan="7" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No se encontraron productos.</td></tr>';
        }
        $h = '';
        foreach ($filas as $r) {
            list($icono, $color) = prod_icono_cat($r['categoria']);
            list($estado, $eCol, $eBg) = prod_estado_stock((int)$r['stock'], (int)$r['stock_minimo']);
            $rgb = sprintf('%d,%d,%d', hexdec(substr(ltrim($color,'#'),0,2)), hexdec(substr(ltrim($color,'#'),2,2)), hexdec(substr(ltrim($color,'#'),4,2)));
            $stockCol = (int)$r['stock'] <= 0 ? '#EF4444' : ((int)$r['stock'] <= (int)$r['stock_minimo'] ? '#F59E0B' : 'var(--text)');

            if (!empty($r['imagen']) && is_file(RUTA_UPLOADS . '/' . $r['imagen'])) {
                $tile = '<div style="width:40px;height:40px;border-radius:10px;overflow:hidden;flex-shrink:0;"><img src="' . asset('uploads/' . rawurlencode($r['imagen'])) . '" style="width:100%;height:100%;object-fit:cover;"></div>';
            } else {
                $tile = '<div style="width:40px;height:40px;border-radius:10px;background:rgba(' . $rgb . ',.14);color:' . $color . ';display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;"><i class="bi ' . $icono . '"></i></div>';
            }
            $sub = trim(($r['marca_nombre'] ?? '') . ' ' . ($r['modelo'] ?? ''));

            $h .= '<tr style="border-top:1px solid var(--border);">'
                . '<td style="padding:12px 16px;font-weight:800;font-size:12.5px;color:#0DCAA8;">' . e($r['codigo']) . '</td>'
                . '<td style="padding:12px 12px;"><div style="display:flex;align-items:center;gap:11px;">' . $tile
                .   '<div><div style="font-weight:700;font-size:13px;color:var(--text);">' . e($r['nombre']) . '</div><div style="font-size:12px;color:var(--text2);">' . e($sub ?: '—') . '</div></div></div></td>'
                . '<td style="padding:12px 12px;font-size:13px;color:var(--text2);">' . e($r['categoria'] ?: '—') . '</td>'
                . '<td style="padding:12px 12px;text-align:right;font-weight:800;font-size:13.5px;color:var(--text);">' . e(rd($r['precio_venta'])) . '</td>'
                . '<td style="padding:12px 12px;text-align:center;font-weight:800;font-size:13.5px;color:' . $stockCol . ';">' . (int)$r['stock'] . '</td>'
                . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:' . $eCol . ';background:' . $eBg . ';padding:4px 11px;border-radius:8px;">' . $estado . '</span></td>'
                . '<td style="padding:12px 16px;"><div style="display:flex;align-items:center;justify-content:center;gap:7px;">'
                .   '<button type="button" class="prod-ver" data-id="' . (int)$r['id'] . '" title="Ver" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(13,202,168,.12);color:#0DCAA8;display:flex;align-items:center;justify-content:center;font-size:14px;cursor:pointer;"><i class="bi bi-eye"></i></button>'
                .   '<button type="button" class="prod-editar" data-id="' . (int)$r['id'] . '" title="Editar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(59,130,246,.12);color:#3B82F6;display:flex;align-items:center;justify-content:center;font-size:13px;cursor:pointer;"><i class="bi bi-pencil"></i></button>'
                .   '<button type="button" class="prod-eliminar" data-id="' . (int)$r['id'] . '" data-nombre="' . e($r['nombre']) . '" title="Eliminar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(239,68,68,.12);color:#EF4444;display:flex;align-items:center;justify-content:center;font-size:13px;cursor:pointer;"><i class="bi bi-trash3"></i></button>'
                . '</div></td></tr>';
        }
        return $h;
    }
}

/* =====================================================================
 *  Despachador JSON
 * ===================================================================== */
if (!defined('SVN_PRODUCTOS_INCLUDE')) {
    requerir_login();
    requerir_permiso('productos', 'ver');

    $accion = post('accion', get('accion', 'listar'));

    switch ($accion) {
        case 'listar':
            $q     = post('q', get('q', ''));
            $cat   = post('categoria', get('categoria', 'Todas'));
            $marca = post('marca', get('marca', 'Todas'));
            $pag   = max(1, a_entero(post('pagina', get('pagina', 1))));
            $porPag = 10;
            list($filas, $total) = prod_listar($q, $cat, $marca, $pag, $porPag);
            $paginas = max(1, (int) ceil($total / $porPag));
            $desde = $total ? (($pag - 1) * $porPag + 1) : 0;
            $hasta = min($pag * $porPag, $total);
            json_ok([
                'html'      => prod_render_filas($filas),
                'kpis'      => prod_kpis(),
                'pagina'    => $pag,
                'paginas'   => $paginas,
                'rangeText' => $total ? "Mostrando {$desde}–{$hasta} de $total productos" : 'Sin resultados',
            ], 'Listado de productos');
            break;

        case 'listas':
            json_ok(prod_listas(), 'Listas');
            break;

        case 'obtener':
            $p = prod_obtener(a_entero(post('id', get('id', 0))));
            if (!$p) json_error('Producto no encontrado.', 404);
            $p['imagen_url'] = !empty($p['imagen']) ? asset('uploads/' . rawurlencode($p['imagen'])) : '';
            json_ok($p, 'Producto');
            break;

        case 'guardar':
            $id = a_entero(post('id', 0));
            requerir_permiso('productos', $id > 0 ? 'editar' : 'crear');
            try {
                $nid = prod_guardar($_POST);
                json_ok(['id' => $nid], $id > 0 ? 'Producto actualizado correctamente.' : 'Producto creado correctamente.');
            } catch (InvalidArgumentException $e) {
                json_error($e->getMessage(), 422);
            } catch (Throwable $e) {
                json_error('No se pudo guardar: ' . (APP_DEBUG ? $e->getMessage() : 'error interno'), 500);
            }
            break;

        case 'eliminar':
            requerir_permiso('productos', 'eliminar');
            try {
                prod_eliminar(a_entero(post('id', 0)));
                json_ok([], 'Producto eliminado.');
            } catch (Throwable $e) {
                json_error($e->getMessage(), 409);
            }
            break;

        case 'exportar':
            $params = [];
            $where = prod_where(get('q', ''), get('categoria', 'Todas'), get('marca', 'Todas'), $params);
            $filas = db_todo("SELECT p.codigo,p.nombre,c.nombre cat,m.nombre marca,p.modelo,p.precio_compra,p.precio_venta,p.stock,p.stock_minimo,p.estatus FROM productos p LEFT JOIN categorias c ON c.id=p.categoria_id LEFT JOIN marcas m ON m.id=p.marca_id WHERE $where ORDER BY p.nombre", $params);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="productos_' . date('Ymd') . '.csv"');
            $out = fopen('php://output', 'w'); fprintf($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Código','Nombre','Categoría','Marca','Modelo','P. Compra','P. Venta','Stock','Stock mín.','Estatus']);
            foreach ($filas as $f) fputcsv($out, [$f['codigo'],$f['nombre'],$f['cat'],$f['marca'],$f['modelo'],$f['precio_compra'],$f['precio_venta'],$f['stock'],$f['stock_minimo'],$f['estatus']]);
            fclose($out); exit;

        default:
            json_error('Acción no reconocida.', 400);
    }
}
