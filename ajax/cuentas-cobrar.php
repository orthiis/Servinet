<?php
/**
 * =====================================================================
 *  SERVINET · ajax/cuentas-cobrar.php
 *  Cuentas por cobrar: facturas a crédito, registro de cobros (abona,
 *  actualiza el balance del cliente) y estado de cuenta con antigüedad.
 * ---------------------------------------------------------------------
 *  Acciones: listar | cobrar | estado_cuenta | cuentas_cliente | clientes
 *  Librería: definir SVN_CXC_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (!function_exists('cxc_estado_estilo')) {
    function cxc_estado_estilo(string $e): array
    {
        switch (strtolower($e)) {
            case 'al_dia':    return ['#10B981','rgba(16,185,129,.13)','Al día'];
            case 'por_vencer':return ['#F59E0B','rgba(245,158,11,.15)','Por vencer'];
            case 'vencido':   return ['#EF4444','rgba(239,68,68,.13)','Vencido'];
            default:          return ['#6B7280','rgba(107,114,128,.14)','Saldado'];
        }
    }
}
if (!function_exists('cxc_estado_por_fecha')) {
    function cxc_estado_por_fecha(?string $venc, float $balance): string
    {
        if ($balance <= 0) return 'saldado';
        if (!$venc) return 'al_dia';
        if ($venc < date('Y-m-d')) return 'vencido';
        if (strtotime($venc) <= strtotime('+7 days')) return 'por_vencer';
        return 'al_dia';
    }
}

if (!function_exists('cxc_kpis')) {
    function cxc_kpis(): array
    {
        return [
            'total'    => (float) db_valor("SELECT COALESCE(SUM(balance),0) FROM cuentas_cobrar WHERE estado<>'saldado'"),
            'vencido'  => (float) db_valor("SELECT COALESCE(SUM(balance),0) FROM cuentas_cobrar WHERE estado<>'saldado' AND vencimiento IS NOT NULL AND vencimiento < CURDATE()"),
            'porvencer'=> (float) db_valor("SELECT COALESCE(SUM(balance),0) FROM cuentas_cobrar WHERE estado<>'saldado' AND vencimiento IS NOT NULL AND vencimiento BETWEEN CURDATE() AND CURDATE()+INTERVAL 7 DAY"),
            'cobrado'  => (float) db_valor("SELECT COALESCE(SUM(monto),0) FROM cobros WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())"),
        ];
    }
}

if (!function_exists('cxc_where')) {
    function cxc_where(string $q, string $cliente, string $estado, array &$params): string
    {
        $cond=["cc.estado<>'saldado'"];
        if ($q!==''){ $cond[]="(cc.numero_factura LIKE ? OR cc.ncf LIKE ? OR c.nombre LIKE ?)"; $like="%$q%"; array_push($params,$like,$like,$like); }
        if ($cliente!=='' && $cliente!=='Todos' && $cliente!=='0'){ $cond[]="cc.cliente_id = ?"; $params[]=(int)$cliente; }
        if ($estado!=='' && $estado!=='Todos'){
            $map=['al día'=>'al_dia','por vencer'=>'por_vencer','vencido'=>'vencido'];
            $cond[]="cc.estado = ?"; $params[]=$map[mb_strtolower($estado)] ?? strtolower($estado);
        }
        return implode(' AND ',$cond);
    }
}

if (!function_exists('cxc_listar')) {
    function cxc_listar(string $q='', string $cliente='Todos', string $estado='Todos', int $pagina=1, int $porPagina=10): array
    {
        $params=[]; $where=cxc_where($q,$cliente,$estado,$params);
        $total=(int) db_valor("SELECT COUNT(*) FROM cuentas_cobrar cc LEFT JOIN clientes c ON c.id=cc.cliente_id WHERE $where",$params);
        $pagina=max(1,$pagina); $off=($pagina-1)*$porPagina;
        $rows=db_todo("SELECT cc.*, c.nombre AS cliente FROM cuentas_cobrar cc LEFT JOIN clientes c ON c.id=cc.cliente_id WHERE $where ORDER BY cc.vencimiento ASC, cc.id DESC LIMIT $porPagina OFFSET $off",$params);
        return [$rows,$total];
    }
}

if (!function_exists('cxc_render_filas')) {
    function cxc_render_filas(array $rows): string
    {
        if (empty($rows)) return '<tr><td colspan="9" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No hay cuentas por cobrar pendientes. 🎉</td></tr>';
        $h='';
        foreach ($rows as $r) {
            $estadoReal = cxc_estado_por_fecha($r['vencimiento'], (float)$r['balance']);
            list($col,$bg,$txt)=cxc_estado_estilo($estadoReal);
            $abonado=(float)$r['total']-(float)$r['balance'];
            $h.='<tr style="border-top:1px solid var(--border);">'
              . '<td style="padding:12px 16px;font-size:13px;font-weight:600;color:var(--text);">'.e($r['cliente'] ?: 'Cliente').'</td>'
              . '<td style="padding:12px 12px;font-weight:800;font-size:12.5px;color:#0DCAA8;">'.e($r['numero_factura'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;font-family:monospace;font-size:12.5px;color:var(--text2);">'.e($r['ncf'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;font-size:12.5px;color:var(--text2);">'.e($r['vencimiento'] ? fecha($r['vencimiento']) : '—').'</td>'
              . '<td style="padding:12px 12px;text-align:right;font-size:13px;color:var(--text2);">'.e(rd($r['total'])).'</td>'
              . '<td style="padding:12px 12px;text-align:right;font-size:13px;color:#10B981;font-weight:700;">'.e(rd($abonado)).'</td>'
              . '<td style="padding:12px 12px;text-align:right;font-weight:800;font-size:13.5px;color:#EF4444;">'.e(rd($r['balance'])).'</td>'
              . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'.$col.';background:'.$bg.';padding:4px 11px;border-radius:8px;">'.$txt.'</span></td>'
              . '<td style="padding:12px 16px;"><div style="display:flex;align-items:center;justify-content:center;gap:6px;">'
              .   '<button type="button" class="cxc-cobrar" data-id="'.(int)$r['id'].'" data-cli="'.(int)$r['cliente_id'].'" data-bal="'.(float)$r['balance'].'" data-fac="'.e($r['numero_factura']).'" title="Registrar cobro" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(16,185,129,.12);color:#10B981;cursor:pointer;font-size:13px;"><i class="bi bi-cash-coin"></i></button>'
              .   '<button type="button" class="cxc-estado" data-cli="'.(int)$r['cliente_id'].'" data-nombre="'.e($r['cliente']).'" title="Estado de cuenta" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(59,130,246,.12);color:#3B82F6;cursor:pointer;font-size:13px;"><i class="bi bi-file-text"></i></button>'
              . '</div></td></tr>';
        }
        return $h;
    }
}

if (!function_exists('cxc_cobrar')) {
    function cxc_cobrar(array $d): array
    {
        $cuentaId=a_entero($d['cuenta_id'] ?? 0);
        $monto=a_numero($d['monto'] ?? 0);
        $metodo=strtolower($d['metodo_pago'] ?? 'efectivo'); if(!in_array($metodo,['efectivo','tarjeta','transferencia','cheque'],true)) $metodo='efectivo';
        $fecha=limpiar($d['fecha'] ?? '') ?: hoy();
        $obs=limpiar($d['observaciones'] ?? '');
        if($monto<=0) throw new InvalidArgumentException('El monto a abonar debe ser mayor que cero.');

        $pdo=db(); $pdo->beginTransaction();
        try {
            $cc=db_uno("SELECT * FROM cuentas_cobrar WHERE id=? FOR UPDATE",[$cuentaId]);
            if(!$cc) throw new RuntimeException('La cuenta no existe.');
            if((float)$cc['balance']<=0) throw new RuntimeException('Esta cuenta ya está saldada.');
            if($monto>(float)$cc['balance']) $monto=(float)$cc['balance'];

            $nuevoBalance=round((float)$cc['balance']-$monto,2);
            $nuevoEstado=cxc_estado_por_fecha($cc['vencimiento'],$nuevoBalance);
            db_ejecutar("UPDATE cuentas_cobrar SET balance=?, estado=? WHERE id=?",[$nuevoBalance,$nuevoEstado,$cuentaId]);
            $cobroId=(int) db_ejecutar("INSERT INTO cobros (cuenta_id,cliente_id,fecha,monto,metodo_pago,balance_restante,observaciones,usuario_id) VALUES (?,?,?,?,?,?,?,?)",
                [$cuentaId,($cc['cliente_id']?:null),$fecha,$monto,$metodo,$nuevoBalance,$obs,(usuario_id()?:null)]);
            if(!empty($cc['cliente_id'])) db_ejecutar("UPDATE clientes SET balance=GREATEST(0,balance-?) WHERE id=?",[$monto,$cc['cliente_id']]);
            // Actualizar también el estado de la venta si quedó saldada
            if($nuevoBalance<=0 && !empty($cc['venta_id'])) db_ejecutar("UPDATE ventas SET estado='pagada', balance=0 WHERE id=?",[$cc['venta_id']]);
            elseif(!empty($cc['venta_id'])) db_ejecutar("UPDATE ventas SET balance=? WHERE id=?",[$nuevoBalance,$cc['venta_id']]);

            $pdo->commit();
            registrar_bitacora('Registró cobro','cuentas_cobrar',($cc['numero_factura'] ?? '').' · '.rd($monto));
            return ['monto'=>$monto,'balance'=>$nuevoBalance,'cobro_id'=>$cobroId];
        } catch (Throwable $e){ $pdo->rollBack(); throw $e; }
    }
}

if (!function_exists('cxc_cuentas_cliente')) {
    function cxc_cuentas_cliente(int $clienteId): array
    {
        return db_todo("SELECT id, numero_factura, balance, vencimiento FROM cuentas_cobrar WHERE cliente_id=? AND estado<>'saldado' ORDER BY vencimiento ASC",[$clienteId]);
    }
}

if (!function_exists('cxc_estado_cuenta')) {
    function cxc_estado_cuenta(int $clienteId): array
    {
        $cli=db_uno("SELECT nombre, balance FROM clientes WHERE id=?",[$clienteId]);
        $cuentas=db_todo("SELECT * FROM cuentas_cobrar WHERE cliente_id=? AND estado<>'saldado' ORDER BY fecha ASC",[$clienteId]);
        $b=['b0'=>0.0,'b30'=>0.0,'b60'=>0.0,'b90'=>0.0]; $totalAdeudado=0.0;
        $movs=[];
        foreach ($cuentas as $c) {
            $bal=(float)$c['balance']; $totalAdeudado+=$bal;
            $dias=(int) floor((time()-strtotime($c['fecha']))/86400);
            if($dias<=30) $b['b0']+=$bal; elseif($dias<=60) $b['b30']+=$bal; elseif($dias<=90) $b['b60']+=$bal; else $b['b90']+=$bal;
            $movs[]=['fecha'=>$c['fecha'],'concepto'=>'Factura '.($c['numero_factura'] ?: ''),'cargo'=>(float)$c['total'],'abono'=>0.0];
            foreach (db_todo("SELECT fecha,monto,metodo_pago FROM cobros WHERE cuenta_id=? ORDER BY fecha ASC",[$c['id']]) as $co) {
                $movs[]=['fecha'=>$co['fecha'],'concepto'=>'Abono ('.$co['metodo_pago'].')','cargo'=>0.0,'abono'=>(float)$co['monto']];
            }
        }
        usort($movs,function($a,$b){ return strcmp($a['fecha'],$b['fecha']); });
        $saldo=0.0;
        foreach ($movs as &$m){ $saldo+=$m['cargo']-$m['abono']; $m['balance']=$saldo; $m['fecha_fmt']=fecha($m['fecha']); }
        return ['cliente'=>($cli['nombre'] ?? ''),'buckets'=>$b,'total'=>$totalAdeudado,'movs'=>$movs];
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_CXC_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('cuentas_cobrar', 'ver');

    $accion = post('accion', get('accion', 'listar'));

    switch ($accion) {
        case 'listar':
            $pag=max(1,a_entero(post('pagina',get('pagina',1))));
            list($rows,$total)=cxc_listar(post('q',get('q','')),post('cliente',get('cliente','Todos')),post('estado',get('estado','Todos')),$pag,10);
            $paginas=max(1,(int)ceil($total/10)); $desde=$total?(($pag-1)*10+1):0; $hasta=min($pag*10,$total);
            json_ok(['html'=>cxc_render_filas($rows),'kpis'=>cxc_kpis(),'pagina'=>$pag,'paginas'=>$paginas,'rangeText'=>$total?"Mostrando {$desde}-{$hasta} de $total cuentas":'Sin resultados'],'CxC');
            break;
        case 'cuentas_cliente':
            json_ok(['cuentas'=>cxc_cuentas_cliente(a_entero(post('cliente',get('cliente',0))))],'Cuentas');
            break;
        case 'estado_cuenta':
            json_ok(cxc_estado_cuenta(a_entero(post('cliente',get('cliente',0)))),'Estado de cuenta');
            break;
        case 'clientes':
            json_ok(['clientes'=>db_todo("SELECT DISTINCT c.id, c.nombre FROM clientes c JOIN cuentas_cobrar cc ON cc.cliente_id=c.id WHERE cc.estado<>'saldado' ORDER BY c.nombre")],'Clientes');
            break;
        case 'cobrar':
            requerir_permiso('cuentas_cobrar','crear');
            try { $r=cxc_cobrar($_POST); json_ok($r,'Cobro de '.rd($r['monto']).' registrado.'); }
            catch (InvalidArgumentException $e){ json_error($e->getMessage(),422); }
            catch (Throwable $e){ json_error($e->getMessage(),409); }
            break;
        default:
            json_error('Acción no reconocida.',400);
    }
}
