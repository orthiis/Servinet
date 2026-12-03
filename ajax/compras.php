<?php
/**
 * =====================================================================
 *  SERVINET · ajax/compras.php
 *  Registro de compras a proveedores. Al guardar (transacción):
 *    - inserta compras + compra_detalle
 *    - AUMENTA el stock de los productos y genera movimiento de inventario
 *    - actualiza el costo del producto
 *    - crea la cuenta por pagar si la compra es a crédito
 * ---------------------------------------------------------------------
 *  Acciones: listar | obtener | guardar | eliminar | listas | ticket
 *  Librería: definir SVN_COMPRAS_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (!function_exists('comp_estado_estilo')) {
    function comp_estado_estilo(string $e): array
    {
        switch (strtolower($e)) {
            case 'pagada':  return ['#10B981','rgba(16,185,129,.13)','Pagada'];
            case 'parcial': return ['#F59E0B','rgba(245,158,11,.15)','Parcial'];
            default:        return ['#EF4444','rgba(239,68,68,.13)','Pendiente'];
        }
    }
}

if (!function_exists('comp_kpis')) {
    function comp_kpis(): array
    {
        return [
            'mes'        => (float) db_valor("SELECT COALESCE(SUM(total),0) FROM compras WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())"),
            'pendientes' => (float) db_valor("SELECT COALESCE(SUM(balance),0) FROM compras WHERE estado_pago<>'pagada'"),
            'itbis'      => (float) db_valor("SELECT COALESCE(SUM(itbis),0) FROM compras WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())"),
            'num'        => (int) db_valor("SELECT COUNT(*) FROM compras WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())"),
        ];
    }
}

if (!function_exists('comp_where')) {
    function comp_where(string $q, string $prov, string $estado, array &$params): string
    {
        $cond=['1=1'];
        if ($q!==''){ $cond[]="(c.numero LIKE ? OR c.proveedor_nombre LIKE ? OR c.ncf_proveedor LIKE ?)"; $like="%$q%"; array_push($params,$like,$like,$like); }
        if ($prov!=='' && $prov!=='Todos' && $prov!=='0'){ $cond[]="c.proveedor_id = ?"; $params[]=(int)$prov; }
        if ($estado!=='' && $estado!=='Todos'){ $cond[]="c.estado_pago = ?"; $params[]=strtolower($estado); }
        return implode(' AND ',$cond);
    }
}

if (!function_exists('comp_listar')) {
    function comp_listar(string $q='', string $prov='Todos', string $estado='Todos', int $pagina=1, int $porPagina=10): array
    {
        $params=[]; $where=comp_where($q,$prov,$estado,$params);
        $total=(int) db_valor("SELECT COUNT(*) FROM compras c WHERE $where",$params);
        $pagina=max(1,$pagina); $off=($pagina-1)*$porPagina;
        $rows=db_todo("SELECT c.* FROM compras c WHERE $where ORDER BY c.fecha DESC, c.id DESC LIMIT $porPagina OFFSET $off",$params);
        return [$rows,$total];
    }
}

if (!function_exists('comp_render_filas')) {
    function comp_render_filas(array $rows): string
    {
        if (empty($rows)) return '<tr><td colspan="7" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No hay compras registradas.</td></tr>';
        $h='';
        foreach ($rows as $c) {
            list($col,$bg,$txt)=comp_estado_estilo($c['estado_pago']);
            $h.='<tr style="border-top:1px solid var(--border);">'
              . '<td style="padding:12px 16px;font-weight:800;font-size:12.5px;color:#0DCAA8;">'.e($c['numero']).'</td>'
              . '<td style="padding:12px 12px;font-size:13px;color:var(--text2);">'.e(fecha($c['fecha'])).'</td>'
              . '<td style="padding:12px 12px;font-size:13px;font-weight:600;color:var(--text);">'.e($c['proveedor_nombre'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;font-family:monospace;font-size:12.5px;color:var(--text2);">'.e($c['ncf_proveedor'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;text-align:right;font-weight:800;font-size:13.5px;color:var(--text);">'.e(rd($c['total'])).'</td>'
              . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'.$col.';background:'.$bg.';padding:4px 11px;border-radius:8px;">'.$txt.'</span></td>'
              . '<td style="padding:12px 16px;"><div style="display:flex;align-items:center;justify-content:center;gap:6px;">'
              .   '<button type="button" class="comp-ver" data-id="'.(int)$c['id'].'" title="Ver" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(13,202,168,.12);color:#0DCAA8;cursor:pointer;font-size:14px;"><i class="bi bi-eye"></i></button>'
              .   '<button type="button" class="comp-imprimir" data-id="'.(int)$c['id'].'" title="Imprimir" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(107,114,128,.12);color:#6B7280;cursor:pointer;font-size:13px;"><i class="bi bi-printer"></i></button>'
              .   ($c['estado_pago']!=='pagada' ? '<button type="button" class="comp-pagar" data-id="'.(int)$c['id'].'" data-num="'.e($c['numero']).'" data-bal="'.(float)$c['balance'].'" title="Registrar pago" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(16,185,129,.12);color:#10B981;cursor:pointer;font-size:13px;"><i class="bi bi-cash-coin"></i></button>' : '')
              . '</div></td></tr>';
        }
        return $h;
    }
}

if (!function_exists('comp_obtener')) {
    function comp_obtener(int $id): ?array
    {
        $c=db_uno("SELECT * FROM compras WHERE id=?", [$id]);
        if(!$c) return null;
        $c['items']=db_todo("SELECT * FROM compra_detalle WHERE compra_id=?", [$id]);
        return $c;
    }
}

if (!function_exists('comp_proximo_numero')) {
    function comp_proximo_numero(): string
    {
        $max=(int) db_valor("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(numero,'-',-1) AS UNSIGNED)),0) FROM compras WHERE numero LIKE 'COM-%'");
        return 'COM-' . str_pad((string)($max+1), 5, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('comp_guardar')) {
    function comp_guardar(array $d): array
    {
        $items=$d['items'] ?? '[]'; if(is_string($items)) $items=json_decode($items,true);
        if(!is_array($items) || count($items)===0) throw new InvalidArgumentException('Agrega al menos un producto a la compra.');

        $provId=a_entero($d['proveedor_id'] ?? 0);
        if($provId<=0) throw new InvalidArgumentException('Selecciona un proveedor.');
        $prov=db_uno("SELECT nombre, dias_credito FROM proveedores WHERE id=?", [$provId]);
        if(!$prov) throw new InvalidArgumentException('Proveedor no válido.');

        $fecha=limpiar($d['fecha'] ?? '') ?: hoy();
        $ncf=limpiar($d['ncf_proveedor'] ?? '');
        $tipoComp=limpiar($d['tipo_comprobante'] ?? '');
        $condicion=(strtolower($d['condicion'] ?? 'contado')==='credito')?'credito':'contado';
        $venc=limpiar($d['fecha_vencimiento'] ?? '');
        if($condicion==='credito' && $venc==='' && (int)$prov['dias_credito']>0){ $venc=date('Y-m-d', strtotime($fecha.' +'.(int)$prov['dias_credito'].' days')); }

        // Totales
        $subtotal=0; $descTotal=0; $lineas=[];
        foreach($items as $it){
            $cant=(float)a_numero($it['cantidad'] ?? 0); $costo=(float)a_numero($it['costo'] ?? 0); $desc=(float)a_numero($it['descuento'] ?? 0);
            $descr=limpiar($it['descripcion'] ?? ''); if($cant<=0 || $descr==='') continue;
            $base=$cant*$costo; $neto=max(0,$base-$desc);
            $subtotal+=$base; $descTotal+=$desc;
            $lineas[]=['pid'=>(a_entero($it['producto_id'] ?? 0) ?: null),'desc'=>$descr,'cant'=>$cant,'costo'=>$costo,'descuento'=>$desc,'total'=>$neto];
        }
        if(count($lineas)===0) throw new InvalidArgumentException('Los productos no son válidos.');
        $base=max(0,$subtotal-$descTotal);
        $itbis=round($base*(a_numero(config('itbis_porcentaje',ITBIS))/100),2);
        $total=round($base+$itbis,2);
        $balance = $condicion==='credito' ? $total : 0;
        $estadoPago = $condicion==='credito' ? 'pendiente' : 'pagada';

        $pdo=db(); $pdo->beginTransaction();
        try {
            $numero=comp_proximo_numero();
            $compraId=(int) db_ejecutar(
                "INSERT INTO compras (numero,proveedor_id,proveedor_nombre,fecha,ncf_proveedor,tipo_comprobante,condicion,fecha_vencimiento,subtotal,descuento,itbis,total,balance,estado_pago,usuario_id)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [$numero,$provId,$prov['nombre'],$fecha,$ncf,$tipoComp,$condicion,($venc!==''?$venc:null),round($subtotal,2),round($descTotal,2),$itbis,$total,$balance,$estadoPago,(usuario_id()?:null)]
            );

            foreach($lineas as $ln){
                db_ejecutar("INSERT INTO compra_detalle (compra_id,producto_id,descripcion,cantidad,costo,descuento,total) VALUES (?,?,?,?,?,?,?)",
                    [$compraId,$ln['pid'],$ln['desc'],$ln['cant'],$ln['costo'],$ln['descuento'],$ln['total']]);
                if($ln['pid']>0){
                    $nuevoStock=(int) db_valor("SELECT stock FROM productos WHERE id=?", [$ln['pid']]) + (int)$ln['cant'];
                    db_ejecutar("UPDATE productos SET stock=?, precio_compra=? WHERE id=?", [$nuevoStock,$ln['costo'],$ln['pid']]);
                    db_ejecutar("INSERT INTO inventario_movimientos (producto_id,tipo,cantidad,stock_resultante,motivo,referencia,usuario_id) VALUES (?,?,?,?,?,?,?)",
                        [$ln['pid'],'entrada',(int)$ln['cant'],$nuevoStock,'Compra',$numero,(usuario_id()?:null)]);
                }
            }

            if($condicion==='credito' && $balance>0){
                $estadoCxp='al_dia';
                if($venc!==''){ $estadoCxp = ($venc<date('Y-m-d'))?'vencido':(strtotime($venc)<=strtotime('+7 days')?'por_vencer':'al_dia'); }
                db_ejecutar("INSERT INTO cuentas_pagar (proveedor_id,compra_id,numero_compra,ncf,fecha,vencimiento,total,balance,estado) VALUES (?,?,?,?,?,?,?,?,?)",
                    [$provId,$compraId,$numero,$ncf,$fecha,($venc!==''?$venc:null),$total,$balance,$estadoCxp]);
                db_ejecutar("UPDATE proveedores SET balance = balance + ? WHERE id=?", [$balance,$provId]);
            }

            $pdo->commit();
            registrar_bitacora('Registró compra','compras',$numero.' · '.$prov['nombre']);
            return ['id'=>$compraId,'numero'=>$numero,'total'=>$total];
        } catch (Throwable $e){ $pdo->rollBack(); throw $e; }
    }
}

if (!function_exists('comp_listas')) {
    function comp_listas(): array
    {
        return [
            'proveedores'=>db_todo("SELECT id,nombre,dias_credito FROM proveedores WHERE estatus='activo' ORDER BY nombre"),
            'productos'=>db_todo("SELECT id,codigo,nombre,precio_compra FROM productos WHERE estatus='activo' ORDER BY nombre"),
        ];
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_COMPRAS_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('compras', 'ver');

    $accion = post('accion', get('accion', 'listar'));

    switch ($accion) {
        case 'listar':
            $pag=max(1,a_entero(post('pagina',get('pagina',1))));
            list($rows,$total)=comp_listar(post('q',get('q','')),post('proveedor',get('proveedor','Todos')),post('estado',get('estado','Todos')),$pag,10);
            $paginas=max(1,(int)ceil($total/10)); $desde=$total?(($pag-1)*10+1):0; $hasta=min($pag*10,$total);
            json_ok(['html'=>comp_render_filas($rows),'kpis'=>comp_kpis(),'pagina'=>$pag,'paginas'=>$paginas,'rangeText'=>$total?"Mostrando {$desde}-{$hasta} de $total compras":'Sin resultados'],'Compras');
            break;

        case 'listas':
            json_ok(comp_listas(),'Listas');
            break;

        case 'obtener':
            $c=comp_obtener(a_entero(post('id',get('id',0)))); if(!$c) json_error('No encontrada.',404);
            json_ok($c,'Compra');
            break;

        case 'guardar':
            requerir_permiso('compras','crear');
            try { $r=comp_guardar($_POST); json_ok($r,'Compra '.$r['numero'].' registrada. Stock actualizado.'); }
            catch (InvalidArgumentException $e){ json_error($e->getMessage(),422); }
            catch (Throwable $e){ json_error('No se pudo guardar: '.(APP_DEBUG?$e->getMessage():'error'),500); }
            break;

        case 'ticket':
            $c=comp_obtener(a_entero(post('id',get('id',0)))); if(!$c) json_error('No encontrada.',404);
            $c['empresa']=empresa(); json_ok($c,'Compra');
            break;

        default:
            json_error('Acción no reconocida.',400);
    }
}
