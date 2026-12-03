<?php
/**
 * =====================================================================
 *  SERVINET · ajax/cuentas-pagar.php
 *  Cuentas por pagar: compras a crédito, registro de pagos al
 *  proveedor (abona y actualiza su balance) y estado de cuenta.
 * ---------------------------------------------------------------------
 *  Acciones: listar | pagar | estado_cuenta | proveedores
 *  Librería: definir SVN_CXP_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (!function_exists('cxp_estado_estilo')) {
    function cxp_estado_estilo(string $e): array
    {
        switch (strtolower($e)) {
            case 'al_dia':    return ['#10B981','rgba(16,185,129,.13)','Al día'];
            case 'por_vencer':return ['#F59E0B','rgba(245,158,11,.15)','Por vencer'];
            case 'vencido':   return ['#EF4444','rgba(239,68,68,.13)','Vencido'];
            default:          return ['#6B7280','rgba(107,114,128,.14)','Saldado'];
        }
    }
}
if (!function_exists('cxp_estado_por_fecha')) {
    function cxp_estado_por_fecha(?string $venc, float $balance): string
    {
        if ($balance <= 0) return 'saldado';
        if (!$venc) return 'al_dia';
        if ($venc < date('Y-m-d')) return 'vencido';
        if (strtotime($venc) <= strtotime('+7 days')) return 'por_vencer';
        return 'al_dia';
    }
}

if (!function_exists('cxp_kpis')) {
    function cxp_kpis(): array
    {
        return [
            'total'    => (float) db_valor("SELECT COALESCE(SUM(balance),0) FROM cuentas_pagar WHERE estado<>'saldado'"),
            'vencido'  => (float) db_valor("SELECT COALESCE(SUM(balance),0) FROM cuentas_pagar WHERE estado<>'saldado' AND vencimiento IS NOT NULL AND vencimiento < CURDATE()"),
            'porvencer'=> (float) db_valor("SELECT COALESCE(SUM(balance),0) FROM cuentas_pagar WHERE estado<>'saldado' AND vencimiento IS NOT NULL AND vencimiento BETWEEN CURDATE() AND CURDATE()+INTERVAL 7 DAY"),
            'pagado'   => (float) db_valor("SELECT COALESCE(SUM(monto),0) FROM pagos_proveedor WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())"),
        ];
    }
}

if (!function_exists('cxp_where')) {
    function cxp_where(string $q, string $prov, string $estado, array &$params): string
    {
        $cond=["cp.estado<>'saldado'"];
        if ($q!==''){ $cond[]="(cp.numero_compra LIKE ? OR cp.ncf LIKE ? OR p.nombre LIKE ?)"; $like="%$q%"; array_push($params,$like,$like,$like); }
        if ($prov!=='' && $prov!=='Todos' && $prov!=='0'){ $cond[]="cp.proveedor_id = ?"; $params[]=(int)$prov; }
        if ($estado!=='' && $estado!=='Todos'){
            $map=['al día'=>'al_dia','por vencer'=>'por_vencer','vencido'=>'vencido'];
            $cond[]="cp.estado = ?"; $params[]=$map[mb_strtolower($estado)] ?? strtolower($estado);
        }
        return implode(' AND ',$cond);
    }
}

if (!function_exists('cxp_listar')) {
    function cxp_listar(string $q='', string $prov='Todos', string $estado='Todos', int $pagina=1, int $porPagina=10): array
    {
        $params=[]; $where=cxp_where($q,$prov,$estado,$params);
        $total=(int) db_valor("SELECT COUNT(*) FROM cuentas_pagar cp LEFT JOIN proveedores p ON p.id=cp.proveedor_id WHERE $where",$params);
        $pagina=max(1,$pagina); $off=($pagina-1)*$porPagina;
        $rows=db_todo("SELECT cp.*, p.nombre AS proveedor FROM cuentas_pagar cp LEFT JOIN proveedores p ON p.id=cp.proveedor_id WHERE $where ORDER BY cp.vencimiento ASC, cp.id DESC LIMIT $porPagina OFFSET $off",$params);
        return [$rows,$total];
    }
}

if (!function_exists('cxp_render_filas')) {
    function cxp_render_filas(array $rows): string
    {
        if (empty($rows)) return '<tr><td colspan="9" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No hay cuentas por pagar pendientes. 🎉</td></tr>';
        $h='';
        foreach ($rows as $r) {
            $estadoReal = cxp_estado_por_fecha($r['vencimiento'], (float)$r['balance']);
            list($col,$bg,$txt)=cxp_estado_estilo($estadoReal);
            $pagado=(float)$r['total']-(float)$r['balance'];
            $h.='<tr style="border-top:1px solid var(--border);">'
              . '<td style="padding:12px 16px;font-size:13px;font-weight:600;color:var(--text);">'.e($r['proveedor'] ?: 'Proveedor').'</td>'
              . '<td style="padding:12px 12px;font-weight:800;font-size:12.5px;color:#0DCAA8;">'.e($r['numero_compra'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;font-family:monospace;font-size:12.5px;color:var(--text2);">'.e($r['ncf'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;font-size:12.5px;color:var(--text2);">'.e($r['vencimiento'] ? fecha($r['vencimiento']) : '—').'</td>'
              . '<td style="padding:12px 12px;text-align:right;font-size:13px;color:var(--text2);">'.e(rd($r['total'])).'</td>'
              . '<td style="padding:12px 12px;text-align:right;font-size:13px;color:#10B981;font-weight:700;">'.e(rd($pagado)).'</td>'
              . '<td style="padding:12px 12px;text-align:right;font-weight:800;font-size:13.5px;color:#EF4444;">'.e(rd($r['balance'])).'</td>'
              . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'.$col.';background:'.$bg.';padding:4px 11px;border-radius:8px;">'.$txt.'</span></td>'
              . '<td style="padding:12px 16px;"><div style="display:flex;align-items:center;justify-content:center;gap:6px;">'
              .   '<button type="button" class="cxp-pagar" data-id="'.(int)$r['id'].'" data-bal="'.(float)$r['balance'].'" data-num="'.e($r['numero_compra']).'" title="Registrar pago" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(16,185,129,.12);color:#10B981;cursor:pointer;font-size:13px;"><i class="bi bi-cash-coin"></i></button>'
              .   '<button type="button" class="cxp-estado" data-prov="'.(int)$r['proveedor_id'].'" data-nombre="'.e($r['proveedor']).'" title="Estado de cuenta" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(59,130,246,.12);color:#3B82F6;cursor:pointer;font-size:13px;"><i class="bi bi-file-text"></i></button>'
              . '</div></td></tr>';
        }
        return $h;
    }
}

if (!function_exists('cxp_pagar')) {
    function cxp_pagar(array $d): array
    {
        $cuentaId=a_entero($d['cuenta_id'] ?? 0);
        $monto=a_numero($d['monto'] ?? 0);
        $metodo=strtolower($d['metodo_pago'] ?? 'efectivo'); if(!in_array($metodo,['efectivo','tarjeta','transferencia','cheque'],true)) $metodo='efectivo';
        $fecha=limpiar($d['fecha'] ?? '') ?: hoy();
        $obs=limpiar($d['observaciones'] ?? '');
        if($monto<=0) throw new InvalidArgumentException('El monto a pagar debe ser mayor que cero.');

        $pdo=db(); $pdo->beginTransaction();
        try {
            $cp=db_uno("SELECT * FROM cuentas_pagar WHERE id=? FOR UPDATE",[$cuentaId]);
            if(!$cp) throw new RuntimeException('La cuenta no existe.');
            if((float)$cp['balance']<=0) throw new RuntimeException('Esta cuenta ya está saldada.');
            if($monto>(float)$cp['balance']) $monto=(float)$cp['balance'];

            $nuevoBalance=round((float)$cp['balance']-$monto,2);
            $nuevoEstado=cxp_estado_por_fecha($cp['vencimiento'],$nuevoBalance);
            db_ejecutar("UPDATE cuentas_pagar SET balance=?, estado=? WHERE id=?",[$nuevoBalance,$nuevoEstado,$cuentaId]);
            db_ejecutar("INSERT INTO pagos_proveedor (cuenta_id,proveedor_id,fecha,monto,metodo_pago,balance_restante,observaciones,usuario_id) VALUES (?,?,?,?,?,?,?,?)",
                [$cuentaId,($cp['proveedor_id']?:null),$fecha,$monto,$metodo,$nuevoBalance,$obs,(usuario_id()?:null)]);
            if(!empty($cp['proveedor_id'])) db_ejecutar("UPDATE proveedores SET balance=GREATEST(0,balance-?) WHERE id=?",[$monto,$cp['proveedor_id']]);
            // Actualizar la compra
            if(!empty($cp['compra_id'])){
                $estadoCompra = $nuevoBalance<=0 ? 'pagada' : 'parcial';
                db_ejecutar("UPDATE compras SET balance=?, estado_pago=? WHERE id=?",[$nuevoBalance,$estadoCompra,$cp['compra_id']]);
            }
            $pdo->commit();
            registrar_bitacora('Registró pago a proveedor','cuentas_pagar',($cp['numero_compra'] ?? '').' · '.rd($monto));
            return ['monto'=>$monto,'balance'=>$nuevoBalance];
        } catch (Throwable $e){ $pdo->rollBack(); throw $e; }
    }
}

if (!function_exists('cxp_estado_cuenta')) {
    function cxp_estado_cuenta(int $provId): array
    {
        $prov=db_uno("SELECT nombre, balance FROM proveedores WHERE id=?",[$provId]);
        $cuentas=db_todo("SELECT * FROM cuentas_pagar WHERE proveedor_id=? AND estado<>'saldado' ORDER BY fecha ASC",[$provId]);
        $b=['b0'=>0.0,'b30'=>0.0,'b60'=>0.0,'b90'=>0.0]; $total=0.0; $movs=[];
        foreach ($cuentas as $c) {
            $bal=(float)$c['balance']; $total+=$bal;
            $dias=(int) floor((time()-strtotime($c['fecha']))/86400);
            if($dias<=30) $b['b0']+=$bal; elseif($dias<=60) $b['b30']+=$bal; elseif($dias<=90) $b['b60']+=$bal; else $b['b90']+=$bal;
            $movs[]=['fecha'=>$c['fecha'],'concepto'=>'Compra '.($c['numero_compra'] ?: ''),'cargo'=>(float)$c['total'],'abono'=>0.0];
            foreach (db_todo("SELECT fecha,monto,metodo_pago FROM pagos_proveedor WHERE cuenta_id=? ORDER BY fecha ASC",[$c['id']]) as $pp) {
                $movs[]=['fecha'=>$pp['fecha'],'concepto'=>'Pago ('.$pp['metodo_pago'].')','cargo'=>0.0,'abono'=>(float)$pp['monto']];
            }
        }
        usort($movs,function($a,$b){ return strcmp($a['fecha'],$b['fecha']); });
        $saldo=0.0; foreach ($movs as &$m){ $saldo+=$m['cargo']-$m['abono']; $m['balance']=$saldo; $m['fecha_fmt']=fecha($m['fecha']); }
        return ['proveedor'=>($prov['nombre'] ?? ''),'buckets'=>$b,'total'=>$total,'movs'=>$movs];
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_CXP_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('cuentas_pagar', 'ver');

    $accion = post('accion', get('accion', 'listar'));

    switch ($accion) {
        case 'listar':
            $pag=max(1,a_entero(post('pagina',get('pagina',1))));
            list($rows,$total)=cxp_listar(post('q',get('q','')),post('proveedor',get('proveedor','Todos')),post('estado',get('estado','Todos')),$pag,10);
            $paginas=max(1,(int)ceil($total/10)); $desde=$total?(($pag-1)*10+1):0; $hasta=min($pag*10,$total);
            json_ok(['html'=>cxp_render_filas($rows),'kpis'=>cxp_kpis(),'pagina'=>$pag,'paginas'=>$paginas,'rangeText'=>$total?"Mostrando {$desde}-{$hasta} de $total cuentas":'Sin resultados'],'CxP');
            break;
        case 'estado_cuenta':
            json_ok(cxp_estado_cuenta(a_entero(post('proveedor',get('proveedor',0)))),'Estado de cuenta');
            break;
        case 'proveedores':
            json_ok(['proveedores'=>db_todo("SELECT DISTINCT p.id, p.nombre FROM proveedores p JOIN cuentas_pagar cp ON cp.proveedor_id=p.id WHERE cp.estado<>'saldado' ORDER BY p.nombre")],'Proveedores');
            break;
        case 'pagar':
            requerir_permiso('cuentas_pagar','crear');
            try { $r=cxp_pagar($_POST); json_ok($r,'Pago de '.rd($r['monto']).' registrado.'); }
            catch (InvalidArgumentException $e){ json_error($e->getMessage(),422); }
            catch (Throwable $e){ json_error($e->getMessage(),409); }
            break;
        default:
            json_error('Acción no reconocida.',400);
    }
}
