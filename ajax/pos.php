<?php
/**
 * =====================================================================
 *  SERVINET · ajax/pos.php
 *  Motor del Punto de Venta. Procesa la venta de forma ATÓMICA:
 *    1) inserta en ventas + venta_detalle
 *    2) asigna el NCF automáticamente (consume la secuencia)
 *    3) descuenta el stock y genera el movimiento de inventario
 *    4) crea la cuenta por cobrar si la venta es a crédito
 *    5) registra el e-CF cuando aplica (Ley 32-23)
 * ---------------------------------------------------------------------
 *  Acciones: catalogo | categorias | clientes | procesar | listar |
 *            anular | ticket | proximo_numero
 *  Librería: definir SVN_POS_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

define('SVN_NCF_INCLUDE', true);
require_once __DIR__ . '/ncf.php';   // ncf_consumir(), ncf_prefijo_de_tipo()

/* =====================================================================
 *  Catálogo y datos para la pantalla
 * ===================================================================== */
if (!function_exists('pos_icono_cat')) {
    function pos_icono_cat(?string $cat): array
    {
        $c = mb_strtolower((string) $cat);
        $map = [
            'televis'=>['bi-tv','#3B82F6','rgba(59,130,246,.13)'], 'laptop'=>['bi-laptop','#8B5CF6','rgba(139,92,246,.13)'],
            'celular'=>['bi-phone','#0DCAA8','rgba(13,202,168,.13)'], 'tablet'=>['bi-tablet','#F59E0B','rgba(245,158,11,.13)'],
            'audio'=>['bi-speaker','#10B981','rgba(16,185,129,.13)'], 'repuesto'=>['bi-cpu','#EF4444','rgba(239,68,68,.13)'],
            'monitor'=>['bi-display','#3B82F6','rgba(59,130,246,.13)'], 'consola'=>['bi-controller','#8B5CF6','rgba(139,92,246,.13)'],
        ];
        foreach ($map as $k=>$v) if (strpos($c,$k)!==false) return $v;
        return ['bi-box-seam','#6B7280','rgba(107,114,128,.13)'];
    }
}

if (!function_exists('pos_categorias')) {
    function pos_categorias(): array
    {
        $cats = db_todo("SELECT id, nombre FROM categorias ORDER BY nombre");
        $out = [['id'=>0,'nombre'=>'Todas','icon'=>'bi-grid']];
        foreach ($cats as $c) {
            list($icon) = pos_icono_cat($c['nombre']);
            $out[] = ['id'=>(int)$c['id'], 'nombre'=>$c['nombre'], 'icon'=>$icon];
        }
        return $out;
    }
}

if (!function_exists('pos_catalogo')) {
    function pos_catalogo(string $q = '', int $cat = 0, int $limite = 60): array
    {
        $cond = ["p.estatus='activo'"];
        $params = [];
        if ($q !== '') { $cond[]="(p.nombre LIKE ? OR p.codigo LIKE ? OR p.modelo LIKE ?)"; $like="%$q%"; array_push($params,$like,$like,$like); }
        if ($cat > 0) { $cond[]="p.categoria_id = ?"; $params[]=$cat; }
        $where = implode(' AND ', $cond);
        $rows = db_todo(
            "SELECT p.id, p.codigo, p.nombre, p.precio_venta, p.stock, c.nombre AS categoria, m.nombre AS marca
               FROM productos p
          LEFT JOIN categorias c ON c.id=p.categoria_id
          LEFT JOIN marcas m ON m.id=p.marca_id
              WHERE $where
              ORDER BY p.nombre ASC
              LIMIT $limite", $params
        );
        foreach ($rows as &$r) {
            list($icon,$color,$tint) = pos_icono_cat($r['categoria']);
            $r['icon']=$icon; $r['color']=$color; $r['tint']=$tint;
            $r['precio_venta']=(float)$r['precio_venta'];
            $r['stock']=(int)$r['stock'];
            $r['precio_fmt']=rd($r['precio_venta']);
        }
        return $rows;
    }
}

if (!function_exists('pos_clientes')) {
    function pos_clientes(string $q = '', int $limite = 20): array
    {
        $cond=["estatus='activo'"]; $params=[];
        if ($q!==''){ $cond[]="(nombre LIKE ? OR rnc_cedula LIKE ? OR codigo LIKE ?)"; $like="%$q%"; array_push($params,$like,$like,$like); }
        $where=implode(' AND ',$cond);
        return db_todo("SELECT id, codigo, nombre, rnc_cedula, balance, limite_credito FROM clientes WHERE $where ORDER BY nombre LIMIT $limite", $params);
    }
}

if (!function_exists('pos_proximo_numero')) {
    function pos_proximo_numero(): string
    {
        $max = (int) db_valor("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(numero,'-',-1) AS UNSIGNED)),1000) FROM ventas WHERE numero LIKE 'FAC-%'");
        return 'FAC-' . str_pad((string)($max + 1), 6, '0', STR_PAD_LEFT);
    }
}

/* =====================================================================
 *  Registro del e-CF (Ley 32-23) — opcional y no bloqueante
 * ===================================================================== */
if (!function_exists('pos_registrar_ecf')) {
    function pos_registrar_ecf(PDO $pdo, string $prefijo, ?int $clienteId, int $ventaId, float $total): ?string
    {
        if (config('dgii_ecf_activo', '0') !== '1') return null;
        // Solo para comprobantes que tienen equivalente electrónico
        $mapa = ['B01'=>'E31','B02'=>'E32','B15'=>'E45'];
        if (!isset($mapa[$prefijo])) return null;
        $tipo = $mapa[$prefijo];
        try {
            $n = (int) db_valor("SELECT COUNT(*) FROM ecf_comprobantes WHERE tipo = ?", [$tipo]) + 1;
            $encf = $tipo . str_pad((string)$n, 10, '0', STR_PAD_LEFT);
            $track = 'TRK-' . date('Y') . '-' . str_pad((string)$ventaId, 4, '0', STR_PAD_LEFT);
            $cod   = strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare(
                "INSERT INTO ecf_comprobantes (tipo,encf,cliente_id,venta_id,fecha,total,track_id,codigo_seguridad,estado_dgii)
                 VALUES (?,?,?,?,?,?,?,?, 'en_proceso')"
            )->execute([$tipo, $encf, ($clienteId ?: null), $ventaId, date('Y-m-d'), $total, $track, $cod]);
            return $encf;
        } catch (Throwable $e) {
            return null; // nunca bloquea la venta
        }
    }
}

/* =====================================================================
 *  PROCESAR VENTA (transacción completa)
 * ===================================================================== */
if (!function_exists('pos_procesar')) {
    function pos_procesar(array $d): array
    {
        // ---- Leer y validar entrada ----
        $items = $d['items'] ?? '[]';
        if (is_string($items)) $items = json_decode($items, true);
        if (!is_array($items) || count($items) === 0) {
            throw new InvalidArgumentException('El carrito está vacío.');
        }

        $clienteId  = a_entero($d['cliente_id'] ?? 0);
        $tipoPago   = (strtolower($d['tipo_pago'] ?? 'contado') === 'credito') ? 'credito' : 'contado';
        $metodoPago = strtolower(limpiar($d['metodo_pago'] ?? 'efectivo'));
        if (!in_array($metodoPago, ['efectivo','tarjeta','transferencia','cheque','mixto'], true)) $metodoPago = 'efectivo';
        $ncfTipoIn  = limpiar($d['ncf_tipo'] ?? 'B02');     // B01/B02/B15/none
        $montoRecibido = a_numero($d['monto_recibido'] ?? 0);
        $adelanto   = a_numero($d['adelanto'] ?? 0);
        $venc       = limpiar($d['fecha_vencimiento'] ?? '');

        $pdo = db();
        $pdo->beginTransaction();
        try {
            // ---- Validar stock y calcular totales ----
            $subtotal = 0.0; $descTotal = 0.0;
            $detalles = [];
            foreach ($items as $it) {
                $pid = a_entero($it['producto_id'] ?? 0);
                $cant = (float) a_numero($it['cantidad'] ?? 0);
                $precio = (float) a_numero($it['precio'] ?? 0);
                $desc = (float) a_numero($it['descuento'] ?? 0);
                if ($cant <= 0) continue;

                if ($pid > 0) {
                    $st = $pdo->prepare("SELECT nombre, stock, precio_venta FROM productos WHERE id = ? FOR UPDATE");
                    $st->execute([$pid]);
                    $prod = $st->fetch();
                    if (!$prod) throw new RuntimeException("Un producto del carrito ya no existe.");
                    if ($cant > (int)$prod['stock']) {
                        throw new RuntimeException("Stock insuficiente de \"{$prod['nombre']}\": hay {$prod['stock']} y se piden " . (int)$cant . '.');
                    }
                    $desc_nombre = $prod['nombre'];
                } else {
                    $desc_nombre = limpiar($it['descripcion'] ?? 'Artículo');
                }
                $lineaBase = $cant * $precio;
                $lineaNeta = max(0, $lineaBase - $desc);
                $subtotal += $lineaBase;
                $descTotal += $desc;
                $detalles[] = ['pid'=>$pid, 'desc'=>$desc_nombre, 'cant'=>$cant, 'precio'=>$precio, 'descuento'=>$desc, 'total'=>$lineaNeta];
            }
            if (count($detalles) === 0) throw new InvalidArgumentException('No hay artículos válidos en el carrito.');

            $base  = max(0, $subtotal - $descTotal);
            $itbis = round($base * (a_numero(config('itbis_porcentaje', ITBIS)) / 100), 2);
            $total = round($base + $itbis, 2);

            // ---- NCF ----
            $ncf = null; $ncfTipoNombre = null; $prefijo = null;
            if (strtolower($ncfTipoIn) !== 'none' && $ncfTipoIn !== '') {
                $prefijo = ncf_prefijo_de_tipo($ncfTipoIn);
                $r = ncf_consumir($pdo, $prefijo);
                $ncf = $r['ncf']; $ncfTipoNombre = $r['tipo'];
            }

            // ---- Pago / balance ----
            if ($tipoPago === 'credito') {
                $pagado = min($adelanto, $total);
                $balance = round($total - $pagado, 2);
                $cambio = 0.0;
                $estado = $balance <= 0 ? 'pagada' : ($pagado > 0 ? 'parcial' : 'pendiente');
            } else {
                if ($montoRecibido <= 0) $montoRecibido = $total; // pago exacto si no se indicó
                $cambio = round(max(0, $montoRecibido - $total), 2);
                $balance = 0.0;
                $adelanto = 0.0;
                $estado = 'pagada';
            }

            // ---- Datos del cliente ----
            $clienteNombre = 'Cliente de paso';
            if ($clienteId > 0) {
                $cli = db_uno("SELECT nombre FROM clientes WHERE id = ?", [$clienteId]);
                if ($cli) $clienteNombre = $cli['nombre']; else $clienteId = 0;
            }

            $numero = pos_proximo_numero();

            // ---- Insertar venta ----
            $ventaId = (int) db_ejecutar(
                "INSERT INTO ventas
                 (numero,cliente_id,cliente_nombre,usuario_id,vendedor_id,fecha,tipo_pago,ncf_tipo,ncf,
                  subtotal,descuento,itbis,total,monto_recibido,cambio,adelanto,balance,fecha_vencimiento,metodo_pago,estado)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [
                    $numero, ($clienteId ?: null), $clienteNombre, (usuario_id() ?: null), (usuario_id() ?: null), ahora(),
                    $tipoPago, $ncfTipoNombre, $ncf,
                    round($subtotal,2), round($descTotal,2), $itbis, $total,
                    ($tipoPago==='contado'?$montoRecibido:0), $cambio, $adelanto, $balance,
                    ($tipoPago==='credito' && $venc!=='' ? $venc : null), $metodoPago, $estado
                ]
            );

            // ---- Detalle + stock + inventario ----
            foreach ($detalles as $ln) {
                db_ejecutar(
                    "INSERT INTO venta_detalle (venta_id,producto_id,descripcion,cantidad,precio,descuento,total) VALUES (?,?,?,?,?,?,?)",
                    [$ventaId, ($ln['pid'] ?: null), $ln['desc'], $ln['cant'], $ln['precio'], $ln['descuento'], $ln['total']]
                );
                if ($ln['pid'] > 0) {
                    $nuevoStock = (int) db_valor("SELECT stock FROM productos WHERE id = ?", [$ln['pid']]) - (int)$ln['cant'];
                    db_ejecutar("UPDATE productos SET stock = ? WHERE id = ?", [$nuevoStock, $ln['pid']]);
                    db_ejecutar(
                        "INSERT INTO inventario_movimientos (producto_id,tipo,cantidad,stock_resultante,motivo,referencia,usuario_id) VALUES (?,?,?,?,?,?,?)",
                        [$ln['pid'], 'salida', (int)$ln['cant'], $nuevoStock, 'Venta', $numero, (usuario_id() ?: null)]
                    );
                }
            }

            // ---- Cuenta por cobrar (crédito) ----
            if ($tipoPago === 'credito' && $balance > 0) {
                $estadoCxc = 'al_dia';
                if ($venc !== '') {
                    $estadoCxc = ($venc < date('Y-m-d')) ? 'vencido' : (strtotime($venc) <= strtotime('+7 days') ? 'por_vencer' : 'al_dia');
                }
                db_ejecutar(
                    "INSERT INTO cuentas_cobrar (cliente_id,venta_id,numero_factura,ncf,fecha,vencimiento,total,balance,estado) VALUES (?,?,?,?,?,?,?,?,?)",
                    [($clienteId ?: null), $ventaId, $numero, $ncf, date('Y-m-d'), ($venc!==''?$venc:null), $total, $balance, $estadoCxc]
                );
                if ($clienteId > 0) {
                    db_ejecutar("UPDATE clientes SET balance = balance + ? WHERE id = ?", [$balance, $clienteId]);
                }
            }

            // ---- e-CF (no bloqueante) ----
            $encf = null;
            if ($prefijo) $encf = pos_registrar_ecf($pdo, $prefijo, ($clienteId ?: null), $ventaId, $total);

            $pdo->commit();
            registrar_bitacora('Procesó venta', 'pos', $numero . ($ncf ? " · $ncf" : ''));

            return [
                'id' => $ventaId, 'numero' => $numero, 'ncf' => $ncf, 'encf' => $encf,
                'total' => $total, 'cambio' => $cambio, 'balance' => $balance, 'estado' => $estado,
            ];
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

/* =====================================================================
 *  Listado de ventas (vista "Listado de Ventas")
 * ===================================================================== */
if (!function_exists('pos_listar')) {
    function pos_listar(string $q = '', string $estado = 'Todos', int $pagina = 1, int $porPagina = 12): array
    {
        $cond=['1=1']; $params=[];
        if ($q!==''){ $cond[]="(numero LIKE ? OR cliente_nombre LIKE ? OR ncf LIKE ?)"; $like="%$q%"; array_push($params,$like,$like,$like); }
        if ($estado!=='' && $estado!=='Todos'){ $cond[]="estado = ?"; $params[]=strtolower($estado); }
        $where=implode(' AND ',$cond);
        $total=(int) db_valor("SELECT COUNT(*) FROM ventas WHERE $where",$params);
        $pagina=max(1,$pagina); $off=($pagina-1)*$porPagina;
        $rows=db_todo("SELECT * FROM ventas WHERE $where ORDER BY fecha DESC, id DESC LIMIT $porPagina OFFSET $off",$params);
        return [$rows,$total];
    }
}

if (!function_exists('pos_render_ventas')) {
    function pos_render_ventas(array $rows): string
    {
        if (empty($rows)) return '<tr><td colspan="7" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No hay ventas registradas.</td></tr>';
        $colores=['pagada'=>'#10B981','pendiente'=>'#F59E0B','parcial'=>'#F59E0B','anulada'=>'#EF4444'];
        $h='';
        foreach ($rows as $v) {
            $c=$colores[strtolower($v['estado'])] ?? '#6B7280';
            $rgb=sprintf('%d,%d,%d',hexdec(substr(ltrim($c,'#'),0,2)),hexdec(substr(ltrim($c,'#'),2,2)),hexdec(substr(ltrim($c,'#'),4,2)));
            $esCred = stripos($v['ncf_tipo'] ?? '','fiscal')!==false;
            $tipoCol = $esCred ? '#3B82F6' : '#8B5CF6';
            $h.='<tr style="border-top:1px solid var(--border);">'
              . '<td style="padding:12px 16px;font-weight:800;font-size:12.5px;color:var(--text);">'.e($v['numero']).'</td>'
              . '<td style="padding:12px 12px;font-size:13px;color:var(--text);">'.e($v['cliente_nombre'] ?: 'Cliente de paso').'</td>'
              . '<td style="padding:12px 12px;font-family:monospace;font-size:12.5px;font-weight:700;color:#3B82F6;">'.e($v['ncf'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;"><span style="font-size:11px;font-weight:700;color:'.$tipoCol.';background:rgba('.($esCred?'59,130,246':'139,92,246').',.12);padding:3px 9px;border-radius:8px;">'.e($v['ncf_tipo'] ?: 'Sin NCF').'</span></td>'
              . '<td style="padding:12px 12px;text-align:right;font-weight:800;font-size:13.5px;color:var(--text);">'.e(rd($v['total'])).'</td>'
              . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'.$c.';background:rgba('.$rgb.',.13);padding:4px 11px;border-radius:8px;text-transform:capitalize;">'.e($v['estado']).'</span></td>'
              . '<td style="padding:12px 16px;text-align:center;"><div style="display:flex;gap:7px;justify-content:center;">'
              .   '<button type="button" class="venta-ticket" data-id="'.(int)$v['id'].'" title="Imprimir" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(13,202,168,.12);color:#0DCAA8;cursor:pointer;font-size:13px;"><i class="bi bi-printer"></i></button>'
              .   ($v['estado']!=='anulada' ? '<button type="button" class="venta-anular" data-id="'.(int)$v['id'].'" data-num="'.e($v['numero']).'" title="Anular" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(239,68,68,.12);color:#EF4444;cursor:pointer;font-size:13px;"><i class="bi bi-x-octagon"></i></button>' : '')
              . '</div></td></tr>';
        }
        return $h;
    }
}

if (!function_exists('pos_anular')) {
    function pos_anular(int $id, string $motivo): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $v = db_uno("SELECT * FROM ventas WHERE id = ? FOR UPDATE", [$id]);
            if (!$v) throw new RuntimeException('La venta no existe.');
            if ($v['estado'] === 'anulada') throw new RuntimeException('La venta ya está anulada.');

            // Devolver stock
            foreach (db_todo("SELECT producto_id, cantidad FROM venta_detalle WHERE venta_id = ?", [$id]) as $ln) {
                if (!empty($ln['producto_id'])) {
                    $nuevo = (int) db_valor("SELECT stock FROM productos WHERE id = ?", [$ln['producto_id']]) + (int)$ln['cantidad'];
                    db_ejecutar("UPDATE productos SET stock = ? WHERE id = ?", [$nuevo, $ln['producto_id']]);
                    db_ejecutar(
                        "INSERT INTO inventario_movimientos (producto_id,tipo,cantidad,stock_resultante,motivo,referencia,usuario_id) VALUES (?,?,?,?,?,?,?)",
                        [$ln['producto_id'], 'entrada', (int)$ln['cantidad'], $nuevo, 'Anulación de venta', $v['numero'], (usuario_id() ?: null)]
                    );
                }
            }
            // Revertir cuenta por cobrar
            $cxc = db_uno("SELECT * FROM cuentas_cobrar WHERE venta_id = ?", [$id]);
            if ($cxc) {
                if (!empty($v['cliente_id'])) {
                    db_ejecutar("UPDATE clientes SET balance = GREATEST(0, balance - ?) WHERE id = ?", [$cxc['balance'], $v['cliente_id']]);
                }
                db_ejecutar("UPDATE cuentas_cobrar SET balance = 0, estado='saldado' WHERE id = ?", [$cxc['id']]);
            }
            db_ejecutar("UPDATE ventas SET estado='anulada', motivo_anulacion = ? WHERE id = ?", [$motivo, $id]);
            $pdo->commit();
            registrar_bitacora('Anuló venta', 'pos', $v['numero'] . ' · ' . $motivo);
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

if (!function_exists('pos_ticket')) {
    function pos_ticket(int $id): ?array
    {
        $v = db_uno("SELECT * FROM ventas WHERE id = ?", [$id]);
        if (!$v) return null;
        $v['detalle'] = db_todo("SELECT * FROM venta_detalle WHERE venta_id = ?", [$id]);
        $v['empresa'] = empresa();
        return $v;
    }
}

/* =====================================================================
 *  Despachador JSON
 * ===================================================================== */
if (!defined('SVN_POS_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('pos', 'ver');

    $accion = post('accion', get('accion', 'catalogo'));

    switch ($accion) {
        case 'catalogo':
            json_ok(['productos' => pos_catalogo(post('q', get('q','')), a_entero(post('categoria', get('categoria',0))))], 'Catálogo');
            break;

        case 'categorias':
            json_ok(['categorias' => pos_categorias()], 'Categorías');
            break;

        case 'clientes':
            json_ok(['clientes' => pos_clientes(post('q', get('q','')))], 'Clientes');
            break;

        case 'proximo_numero':
            json_ok(['numero' => pos_proximo_numero()], 'Próximo número');
            break;

        case 'procesar':
            requerir_permiso('pos', 'crear');
            try {
                $r = pos_procesar($_POST);
                json_ok($r, 'Venta ' . $r['numero'] . ' procesada correctamente.');
            } catch (InvalidArgumentException $e) {
                json_error($e->getMessage(), 422);
            } catch (Throwable $e) {
                json_error($e->getMessage(), 409);
            }
            break;

        case 'listar':
            $pag = max(1, a_entero(post('pagina', get('pagina', 1))));
            list($rows, $total) = pos_listar(post('q', get('q','')), post('estado', get('estado','Todos')), $pag, 12);
            $paginas = max(1, (int) ceil($total / 12));
            $desde = $total ? (($pag-1)*12+1) : 0; $hasta = min($pag*12, $total);
            json_ok([
                'html' => pos_render_ventas($rows),
                'pagina' => $pag, 'paginas' => $paginas,
                'rangeText' => $total ? "Mostrando {$desde}-{$hasta} de $total ventas" : 'Sin resultados',
            ], 'Ventas');
            break;

        case 'anular':
            requerir_permiso('pos', 'eliminar');
            try {
                $motivo = limpiar(post('motivo', 'Anulación'));
                pos_anular(a_entero(post('id', 0)), $motivo ?: 'Anulación');
                json_ok([], 'Venta anulada y stock restituido.');
            } catch (Throwable $e) {
                json_error($e->getMessage(), 409);
            }
            break;

        case 'ticket':
            $t = pos_ticket(a_entero(post('id', get('id', 0))));
            if (!$t) json_error('Venta no encontrada.', 404);
            json_ok($t, 'Ticket');
            break;

        default:
            json_error('Acción no reconocida.', 400);
    }
}
