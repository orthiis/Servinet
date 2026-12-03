<?php
/**
 * =====================================================================
 *  SERVINET · ajax/cotizaciones.php
 *  Cotizaciones: CRUD con ítems editables, conversión a venta real
 *  (reutiliza el motor del POS) e impresión.
 * ---------------------------------------------------------------------
 *  Acciones: listar | obtener | guardar | convertir | eliminar |
 *            ticket | producto | clientes
 *  Librería: definir SVN_COTIZACIONES_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

/* =====================================================================
 *  Helpers
 * ===================================================================== */
if (!function_exists('cot_estado_estilo')) {
    function cot_estado_estilo(string $e): array
    {
        switch (strtolower($e)) {
            case 'aprobada':   return ['#10B981','rgba(16,185,129,.13)'];
            case 'enviada':    return ['#3B82F6','rgba(59,130,246,.13)'];
            case 'convertida': return ['#0DCAA8','rgba(13,202,168,.13)'];
            case 'rechazada':  return ['#EF4444','rgba(239,68,68,.13)'];
            default:           return ['#6B7280','rgba(107,114,128,.14)']; // Borrador
        }
    }
}

if (!function_exists('cot_kpis')) {
    function cot_kpis(): array
    {
        return [
            'total'       => (int) db_valor("SELECT COUNT(*) FROM cotizaciones"),
            'enviadas'    => (int) db_valor("SELECT COUNT(*) FROM cotizaciones WHERE estado='Enviada'"),
            'aprobadas'   => (int) db_valor("SELECT COUNT(*) FROM cotizaciones WHERE estado='Aprobada'"),
            'convertidas' => (float) db_valor("SELECT COALESCE(SUM(total),0) FROM cotizaciones WHERE estado='Convertida'"),
        ];
    }
}

if (!function_exists('cot_where')) {
    function cot_where(string $q, string $estado, array &$params): string
    {
        $cond=['1=1'];
        if ($q!==''){ $cond[]="(c.numero LIKE ? OR c.cliente_nombre LIKE ? OR e.nombre LIKE ?)"; $like="%$q%"; array_push($params,$like,$like,$like); }
        if ($estado!=='' && $estado!=='Todos'){
            $est = stripos($estado,'convert')!==false ? 'Convertida' : $estado;
            $cond[]="c.estado = ?"; $params[]=$est;
        }
        return implode(' AND ',$cond);
    }
}

if (!function_exists('cot_listar')) {
    function cot_listar(string $q='', string $estado='Todos', int $pagina=1, int $porPagina=10): array
    {
        $params=[]; $where=cot_where($q,$estado,$params);
        $total=(int) db_valor("SELECT COUNT(*) FROM cotizaciones c LEFT JOIN empleados e ON e.id=c.vendedor_id WHERE $where",$params);
        $pagina=max(1,$pagina); $off=($pagina-1)*$porPagina;
        $rows=db_todo(
            "SELECT c.*, e.nombre AS vendedor
               FROM cotizaciones c
          LEFT JOIN empleados e ON e.id=c.vendedor_id
              WHERE $where ORDER BY c.fecha DESC, c.id DESC
              LIMIT $porPagina OFFSET $off", $params
        );
        return [$rows,$total];
    }
}

if (!function_exists('cot_render_filas')) {
    function cot_render_filas(array $rows): string
    {
        if (empty($rows)) return '<tr><td colspan="7" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No hay cotizaciones.</td></tr>';
        $h='';
        foreach ($rows as $r) {
            list($col,$bg)=cot_estado_estilo($r['estado']);
            $convertida = strtolower($r['estado'])==='convertida';
            $h.='<tr style="border-top:1px solid var(--border);">'
              . '<td style="padding:12px 16px;font-weight:800;font-size:12.5px;color:#0DCAA8;">'.e($r['numero']).'</td>'
              . '<td style="padding:12px 12px;font-size:13.5px;font-weight:600;color:var(--text);">'.e($r['cliente_nombre'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;font-size:13px;color:var(--text2);">'.e(fecha($r['fecha'])).'</td>'
              . '<td style="padding:12px 12px;text-align:right;font-weight:800;font-size:13.5px;color:var(--text);">'.e(rd($r['total'])).'</td>'
              . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'.$col.';background:'.$bg.';padding:4px 11px;border-radius:8px;">'.e($r['estado']).'</span></td>'
              . '<td style="padding:12px 12px;font-size:13px;color:var(--text2);">'.e($r['vendedor'] ?: '—').'</td>'
              . '<td style="padding:12px 16px;"><div style="display:flex;align-items:center;justify-content:center;gap:6px;">'
              .   '<button type="button" class="cot-ver" data-id="'.(int)$r['id'].'" title="Ver" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(13,202,168,.12);color:#0DCAA8;cursor:pointer;font-size:14px;"><i class="bi bi-eye"></i></button>'
              .   '<button type="button" class="cot-editar" data-id="'.(int)$r['id'].'" title="Editar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(59,130,246,.12);color:#3B82F6;cursor:pointer;font-size:13px;"><i class="bi bi-pencil"></i></button>'
              .   '<button type="button" class="cot-imprimir" data-id="'.(int)$r['id'].'" title="Imprimir" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(107,114,128,.12);color:#6B7280;cursor:pointer;font-size:13px;"><i class="bi bi-printer"></i></button>'
              .   ($convertida ? '' : '<button type="button" class="cot-convertir" data-id="'.(int)$r['id'].'" data-num="'.e($r['numero']).'" title="Convertir a venta" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(16,185,129,.12);color:#10B981;cursor:pointer;font-size:13px;"><i class="bi bi-arrow-right-circle"></i></button>')
              . '</div></td></tr>';
        }
        return $h;
    }
}

if (!function_exists('cot_obtener')) {
    function cot_obtener(int $id): ?array
    {
        $c = db_uno("SELECT * FROM cotizaciones WHERE id = ?", [$id]);
        if (!$c) return null;
        $c['items'] = db_todo("SELECT * FROM cotizacion_detalle WHERE cotizacion_id = ?", [$id]);
        $cli = $c['cliente_id'] ? db_uno("SELECT rnc_cedula, telefono, email, direccion FROM clientes WHERE id=?", [$c['cliente_id']]) : null;
        $c['cliente'] = $cli;
        return $c;
    }
}

if (!function_exists('cot_proximo_numero')) {
    function cot_proximo_numero(): string
    {
        $max = (int) db_valor("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(numero,'-',-1) AS UNSIGNED)),0) FROM cotizaciones WHERE numero LIKE 'COT-%'");
        return 'COT-' . str_pad((string)($max+1), 4, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('cot_guardar')) {
    function cot_guardar(array $d): int
    {
        $items = $d['items'] ?? '[]';
        if (is_string($items)) $items = json_decode($items, true);
        if (!is_array($items) || count($items)===0) throw new InvalidArgumentException('Agrega al menos un ítem a la cotización.');

        $id = (int)($d['id'] ?? 0);
        $clienteId = a_entero($d['cliente_id'] ?? 0);
        $clienteNombre = 'Cliente';
        if ($clienteId>0){ $c=db_uno("SELECT nombre FROM clientes WHERE id=?",[$clienteId]); if($c) $clienteNombre=$c['nombre']; else $clienteId=0; }
        else { $clienteNombre = limpiar($d['cliente_nombre'] ?? 'Cliente'); }

        $fecha = limpiar($d['fecha'] ?? '') ?: hoy();
        $validez = a_entero($d['validez_dias'] ?? 15);
        $cond = limpiar($d['condiciones_pago'] ?? 'Contado');
        $obs = limpiar($d['observaciones'] ?? '');

        // Totales
        $subtotal=0; $descTotal=0; $lineas=[];
        foreach ($items as $it) {
            $cant=(float)a_numero($it['cantidad'] ?? 0); $precio=(float)a_numero($it['precio'] ?? 0); $desc=(float)a_numero($it['descuento'] ?? 0);
            $descr=limpiar($it['descripcion'] ?? ''); if($cant<=0 || $descr==='') continue;
            $tipo=limpiar($it['tipo'] ?? 'Producto'); if(!in_array($tipo,['Producto','Servicio','Reparación','Repuesto'],true)) $tipo='Producto';
            $base=$cant*$precio; $neto=max(0,$base-$desc);
            $subtotal+=$base; $descTotal+=$desc;
            $lineas[]=['pid'=>(a_entero($it['producto_id'] ?? 0) ?: null),'tipo'=>$tipo,'desc'=>$descr,'cant'=>$cant,'precio'=>$precio,'descuento'=>$desc,'total'=>$neto];
        }
        if(count($lineas)===0) throw new InvalidArgumentException('Los ítems no son válidos.');
        $base=max(0,$subtotal-$descTotal);
        $itbis=round($base*(a_numero(config('itbis_porcentaje',ITBIS))/100),2);
        $total=round($base+$itbis,2);

        $pdo=db(); $pdo->beginTransaction();
        try {
            if ($id>0) {
                db_ejecutar("UPDATE cotizaciones SET cliente_id=?,cliente_nombre=?,fecha=?,validez_dias=?,condiciones_pago=?,observaciones=?,subtotal=?,descuento=?,itbis=?,total=? WHERE id=?",
                    [($clienteId?:null),$clienteNombre,$fecha,$validez,$cond,$obs,round($subtotal,2),round($descTotal,2),$itbis,$total,$id]);
                db_ejecutar("DELETE FROM cotizacion_detalle WHERE cotizacion_id=?",[$id]);
                registrar_bitacora('Editó cotización','cotizaciones',$clienteNombre);
            } else {
                $numero=cot_proximo_numero();
                $id=(int) db_ejecutar("INSERT INTO cotizaciones (numero,cliente_id,cliente_nombre,vendedor_id,fecha,validez_dias,condiciones_pago,observaciones,subtotal,descuento,itbis,total,estado) VALUES (?,?,?,?,?,?,?,?,?,?,?,?, 'Borrador')",
                    [$numero,($clienteId?:null),$clienteNombre,(usuario_id()?:null),$fecha,$validez,$cond,$obs,round($subtotal,2),round($descTotal,2),$itbis,$total]);
                registrar_bitacora('Creó cotización','cotizaciones',$numero.' · '.$clienteNombre);
            }
            foreach ($lineas as $ln) {
                db_ejecutar("INSERT INTO cotizacion_detalle (cotizacion_id,producto_id,tipo,descripcion,cantidad,precio,descuento,total) VALUES (?,?,?,?,?,?,?,?)",
                    [$id,$ln['pid'],$ln['tipo'],$ln['desc'],$ln['cant'],$ln['precio'],$ln['descuento'],$ln['total']]);
            }
            $pdo->commit();
            return $id;
        } catch (Throwable $e){ $pdo->rollBack(); throw $e; }
    }
}

if (!function_exists('cot_convertir')) {
    function cot_convertir(int $id): array
    {
        $c = cot_obtener($id);
        if (!$c) throw new RuntimeException('La cotización no existe.');
        if (strtolower($c['estado'])==='convertida') throw new RuntimeException('Esta cotización ya fue convertida a venta.');
        if (empty($c['items'])) throw new RuntimeException('La cotización no tiene ítems.');

        // Reutilizar el motor del POS para crear la venta de verdad
        define('SVN_POS_INCLUDE', true);
        require_once __DIR__ . '/pos.php';

        $items = array_map(function($it){
            return ['producto_id'=>$it['producto_id'], 'descripcion'=>$it['descripcion'], 'cantidad'=>$it['cantidad'], 'precio'=>$it['precio'], 'descuento'=>$it['descuento']];
        }, $c['items']);

        $venta = pos_procesar([
            'items' => json_encode($items),
            'cliente_id' => $c['cliente_id'],
            'tipo_pago' => 'contado',
            'metodo_pago' => 'efectivo',
            'ncf_tipo' => 'B02',
            'monto_recibido' => $c['total'],
        ]);

        db_ejecutar("UPDATE cotizaciones SET estado='Convertida', venta_id=? WHERE id=?", [$venta['id'], $id]);
        registrar_bitacora('Convirtió cotización a venta','cotizaciones',$c['numero'].' → '.$venta['numero']);
        return $venta;
    }
}

if (!function_exists('cot_eliminar')) {
    function cot_eliminar(int $id): void
    {
        $c = db_uno("SELECT numero, estado FROM cotizaciones WHERE id=?", [$id]);
        if (!$c) throw new RuntimeException('No existe.');
        if (strtolower($c['estado'])==='convertida') throw new RuntimeException('No se puede eliminar una cotización ya convertida.');
        db_ejecutar("DELETE FROM cotizacion_detalle WHERE cotizacion_id=?", [$id]);
        db_ejecutar("DELETE FROM cotizaciones WHERE id=?", [$id]);
        registrar_bitacora('Eliminó cotización','cotizaciones',$c['numero']);
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_COTIZACIONES_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('cotizaciones', 'ver');

    $accion = post('accion', get('accion', 'listar'));

    switch ($accion) {
        case 'listar':
            $pag = max(1, a_entero(post('pagina', get('pagina',1))));
            list($rows,$total)=cot_listar(post('q',get('q','')), post('estado',get('estado','Todos')), $pag, 10);
            $paginas=max(1,(int)ceil($total/10)); $desde=$total?(($pag-1)*10+1):0; $hasta=min($pag*10,$total);
            json_ok(['html'=>cot_render_filas($rows),'kpis'=>cot_kpis(),'pagina'=>$pag,'paginas'=>$paginas,'rangeText'=>$total?"Mostrando {$desde}-{$hasta} de $total cotizaciones":'Sin resultados'],'Cotizaciones');
            break;

        case 'obtener':
            $c=cot_obtener(a_entero(post('id',get('id',0)))); if(!$c) json_error('No encontrada.',404);
            json_ok($c,'Cotización');
            break;

        case 'producto':
            // Buscar un producto por código o nombre (para los ítems)
            $q=post('q',get('q','')); $like="%$q%";
            $rows=db_todo("SELECT id,codigo,nombre,precio_venta FROM productos WHERE estatus='activo' AND (codigo LIKE ? OR nombre LIKE ?) ORDER BY nombre LIMIT 10",[$like,$like]);
            json_ok(['productos'=>$rows],'Productos');
            break;

        case 'clientes':
            json_ok(['clientes'=>db_todo("SELECT id,nombre,rnc_cedula,telefono,email,direccion FROM clientes WHERE estatus='activo' ORDER BY nombre LIMIT 200")],'Clientes');
            break;

        case 'guardar':
            $id=a_entero(post('id',0));
            requerir_permiso('cotizaciones', $id>0?'editar':'crear');
            try { $nid=cot_guardar($_POST); json_ok(['id'=>$nid],$id>0?'Cotización actualizada.':'Cotización creada.'); }
            catch (InvalidArgumentException $e){ json_error($e->getMessage(),422); }
            catch (Throwable $e){ json_error('No se pudo guardar: '.(APP_DEBUG?$e->getMessage():'error'),500); }
            break;

        case 'convertir':
            requerir_permiso('pos', 'crear');
            try { $v=cot_convertir(a_entero(post('id',0))); json_ok($v,'Cotización convertida a la venta '.$v['numero'].'.'); }
            catch (Throwable $e){ json_error($e->getMessage(),409); }
            break;

        case 'eliminar':
            requerir_permiso('cotizaciones','eliminar');
            try { cot_eliminar(a_entero(post('id',0))); json_ok([],'Cotización eliminada.'); }
            catch (Throwable $e){ json_error($e->getMessage(),409); }
            break;

        case 'ticket':
            $c=cot_obtener(a_entero(post('id',get('id',0)))); if(!$c) json_error('No encontrada.',404);
            $c['empresa']=empresa(); json_ok($c,'Ticket');
            break;

        default:
            json_error('Acción no reconocida.',400);
    }
}
