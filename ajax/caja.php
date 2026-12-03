<?php
/**
 * =====================================================================
 *  SERVINET · ajax/caja.php
 *  Caja y Tesorería: cuadre diario y mensual. Reúne los ingresos
 *  (ventas de contado + cobros) y los egresos (gastos + compras de
 *  contado + pagos a proveedores) leídos de la base de datos, permite
 *  cuadrar por método de pago y cerrar la caja del día.
 * ---------------------------------------------------------------------
 *  Acciones: dia | mensual | cerrar
 *  Librería: definir SVN_CAJA_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

/** Saldo inicial del día: saldo final de la última caja cerrada (o 0). */
if (!function_exists('caja_saldo_inicial')) {
    function caja_saldo_inicial(string $fecha): float
    {
        $s = db_valor("SELECT saldo_final FROM caja_sesiones WHERE estado='cerrada' AND fecha < ? ORDER BY fecha DESC LIMIT 1", [$fecha]);
        return (float) ($s ?: 0);
    }
}

/** Resumen completo del día indicado. */
if (!function_exists('caja_resumen_dia')) {
    function caja_resumen_dia(string $fecha): array
    {
        // ---- Ingresos por método ----
        $metodos = ['efectivo'=>0.0,'tarjeta'=>0.0,'transferencia'=>0.0,'cheque'=>0.0];
        $ingMet = $metodos; $egrMet = $metodos;

        foreach (db_todo("SELECT metodo_pago, COALESCE(SUM(total),0) t FROM ventas WHERE estado<>'anulada' AND tipo_pago='contado' AND DATE(fecha)=? GROUP BY metodo_pago",[$fecha]) as $r) {
            $m = strtolower($r['metodo_pago']); if($m==='mixto') $m='efectivo'; if(isset($ingMet[$m])) $ingMet[$m]+=(float)$r['t'];
        }
        foreach (db_todo("SELECT metodo_pago, COALESCE(SUM(monto),0) t FROM cobros WHERE fecha=? GROUP BY metodo_pago",[$fecha]) as $r) {
            $m = strtolower($r['metodo_pago']); if(isset($ingMet[$m])) $ingMet[$m]+=(float)$r['t'];
        }
        // ---- Egresos por método ----
        foreach (db_todo("SELECT metodo_pago, COALESCE(SUM(monto),0) t FROM gastos WHERE fecha=? GROUP BY metodo_pago",[$fecha]) as $r) {
            $m = strtolower($r['metodo_pago']); if(isset($egrMet[$m])) $egrMet[$m]+=(float)$r['t'];
        }
        foreach (db_todo("SELECT metodo_pago, COALESCE(SUM(monto),0) t FROM pagos_proveedor WHERE fecha=? GROUP BY metodo_pago",[$fecha]) as $r) {
            $m = strtolower($r['metodo_pago']); if(isset($egrMet[$m])) $egrMet[$m]+=(float)$r['t'];
        }
        $comprasContado = (float) db_valor("SELECT COALESCE(SUM(total),0) FROM compras WHERE condicion='contado' AND fecha=?",[$fecha]);
        $egrMet['efectivo'] += $comprasContado;

        $ingresos = array_sum($ingMet);
        $egresos  = array_sum($egrMet);
        $saldoIni = caja_saldo_inicial($fecha);
        $saldoFin = $saldoIni + $ingresos - $egresos;

        // ---- Movimientos del día (lista unificada) ----
        $movs = [];
        foreach (db_todo("SELECT fecha, numero, total, metodo_pago FROM ventas WHERE estado<>'anulada' AND tipo_pago='contado' AND DATE(fecha)=? ORDER BY fecha",[$fecha]) as $v)
            $movs[] = ['hora'=>substr($v['fecha'],11,5),'tipo'=>'ingreso','concepto'=>'Venta '.$v['numero'],'ref'=>$v['numero'],'metodo'=>$v['metodo_pago'],'monto'=>(float)$v['total']];
        foreach (db_todo("SELECT c.fecha, c.monto, c.metodo_pago, cc.numero_factura FROM cobros c LEFT JOIN cuentas_cobrar cc ON cc.id=c.cuenta_id WHERE c.fecha=?",[$fecha]) as $c)
            $movs[] = ['hora'=>'','tipo'=>'ingreso','concepto'=>'Cobro '.($c['numero_factura'] ?: ''),'ref'=>($c['numero_factura'] ?: ''),'metodo'=>$c['metodo_pago'],'monto'=>(float)$c['monto']];
        foreach (db_todo("SELECT fecha, concepto, ncf, metodo_pago, monto FROM gastos WHERE fecha=?",[$fecha]) as $g)
            $movs[] = ['hora'=>'','tipo'=>'egreso','concepto'=>$g['concepto'],'ref'=>($g['ncf'] ?: ''),'metodo'=>$g['metodo_pago'],'monto'=>(float)$g['monto']];
        foreach (db_todo("SELECT numero, total FROM compras WHERE condicion='contado' AND fecha=?",[$fecha]) as $cp)
            $movs[] = ['hora'=>'','tipo'=>'egreso','concepto'=>'Compra '.$cp['numero'],'ref'=>$cp['numero'],'metodo'=>'efectivo','monto'=>(float)$cp['total']];
        foreach (db_todo("SELECT pp.fecha, pp.monto, pp.metodo_pago, cp.numero_compra FROM pagos_proveedor pp LEFT JOIN cuentas_pagar cp ON cp.id=pp.cuenta_id WHERE pp.fecha=?",[$fecha]) as $p)
            $movs[] = ['hora'=>'','tipo'=>'egreso','concepto'=>'Pago proveedor '.($p['numero_compra'] ?: ''),'ref'=>($p['numero_compra'] ?: ''),'metodo'=>$p['metodo_pago'],'monto'=>(float)$p['monto']];

        // Cuadre por método (neto del sistema)
        $cuadre = [];
        foreach (['efectivo','tarjeta','transferencia','cheque'] as $m)
            $cuadre[$m] = round($ingMet[$m] - $egrMet[$m], 2);

        $sesion = db_uno("SELECT * FROM caja_sesiones WHERE fecha=? LIMIT 1",[$fecha]);

        return [
            'fecha'=>$fecha,
            'saldo_inicial'=>$saldoIni,'ingresos'=>$ingresos,'egresos'=>$egresos,'saldo_final'=>$saldoFin,
            'movimientos'=>$movs, 'cuadre'=>$cuadre, 'cerrada'=>($sesion && $sesion['estado']==='cerrada'),
        ];
    }
}

if (!function_exists('caja_mensual')) {
    function caja_mensual(string $mes): array
    {
        // $mes formato Y-m
        $ini = $mes . '-01';
        $dias = (int) date('t', strtotime($ini));
        $labels=[]; $ing=array_fill(1,$dias,0.0); $egr=array_fill(1,$dias,0.0);
        for($d=1;$d<=$dias;$d++) $labels[]=(string)$d;

        foreach (db_todo("SELECT DAY(fecha) d, COALESCE(SUM(total),0) t FROM ventas WHERE estado<>'anulada' AND tipo_pago='contado' AND DATE_FORMAT(fecha,'%Y-%m')=? GROUP BY DAY(fecha)",[$mes]) as $r) $ing[(int)$r['d']]+=(float)$r['t'];
        foreach (db_todo("SELECT DAY(fecha) d, COALESCE(SUM(monto),0) t FROM cobros WHERE DATE_FORMAT(fecha,'%Y-%m')=? GROUP BY DAY(fecha)",[$mes]) as $r) $ing[(int)$r['d']]+=(float)$r['t'];
        foreach (db_todo("SELECT DAY(fecha) d, COALESCE(SUM(monto),0) t FROM gastos WHERE DATE_FORMAT(fecha,'%Y-%m')=? GROUP BY DAY(fecha)",[$mes]) as $r) $egr[(int)$r['d']]+=(float)$r['t'];
        foreach (db_todo("SELECT DAY(fecha) d, COALESCE(SUM(total),0) t FROM compras WHERE condicion='contado' AND DATE_FORMAT(fecha,'%Y-%m')=? GROUP BY DAY(fecha)",[$mes]) as $r) $egr[(int)$r['d']]+=(float)$r['t'];
        foreach (db_todo("SELECT DAY(fecha) d, COALESCE(SUM(monto),0) t FROM pagos_proveedor WHERE DATE_FORMAT(fecha,'%Y-%m')=? GROUP BY DAY(fecha)",[$mes]) as $r) $egr[(int)$r['d']]+=(float)$r['t'];

        return [
            'labels'=>$labels, 'ingresos'=>array_values($ing), 'egresos'=>array_values($egr),
            'total_ingresos'=>array_sum($ing), 'total_egresos'=>array_sum($egr), 'balance'=>array_sum($ing)-array_sum($egr),
        ];
    }
}

if (!function_exists('caja_cerrar')) {
    function caja_cerrar(array $d): array
    {
        $fecha = limpiar($d['fecha'] ?? '') ?: hoy();
        $res = caja_resumen_dia($fecha);
        $ef = a_numero($d['efectivo'] ?? 0); $ta=a_numero($d['tarjeta'] ?? 0); $tr=a_numero($d['transferencia'] ?? 0); $ch=a_numero($d['cheque'] ?? 0);
        $contadoTotal = $ef+$ta+$tr+$ch;
        $sistemaTotal = array_sum($res['cuadre']);
        $dif = round($contadoTotal - $sistemaTotal, 2);

        $existe = db_uno("SELECT id FROM caja_sesiones WHERE fecha=? LIMIT 1",[$fecha]);
        if ($existe) {
            db_ejecutar("UPDATE caja_sesiones SET usuario_id=?,saldo_inicial=?,total_ingresos=?,total_egresos=?,saldo_final=?,efectivo_contado=?,tarjeta_contado=?,transferencia_contado=?,cheque_contado=?,diferencia=?,estado='cerrada',cerrada_en=? WHERE id=?",
                [(usuario_id()?:null),$res['saldo_inicial'],$res['ingresos'],$res['egresos'],$res['saldo_final'],$ef,$ta,$tr,$ch,$dif,ahora(),$existe['id']]);
        } else {
            db_ejecutar("INSERT INTO caja_sesiones (fecha,usuario_id,saldo_inicial,total_ingresos,total_egresos,saldo_final,efectivo_contado,tarjeta_contado,transferencia_contado,cheque_contado,diferencia,estado,cerrada_en) VALUES (?,?,?,?,?,?,?,?,?,?,?, 'cerrada', ?)",
                [$fecha,(usuario_id()?:null),$res['saldo_inicial'],$res['ingresos'],$res['egresos'],$res['saldo_final'],$ef,$ta,$tr,$ch,$dif,ahora()]);
        }
        registrar_bitacora('Cerró la caja','caja','Día '.$fecha.' · Diferencia '.rd($dif));
        return ['diferencia'=>$dif,'sistema'=>$sistemaTotal,'contado'=>$contadoTotal];
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_CAJA_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('caja', 'ver');

    $accion = post('accion', get('accion', 'dia'));

    switch ($accion) {
        case 'dia':
            json_ok(caja_resumen_dia(limpiar(post('fecha',get('fecha',hoy()))) ?: hoy()),'Caja del día');
            break;
        case 'mensual':
            json_ok(caja_mensual(limpiar(post('mes',get('mes',date('Y-m')))) ?: date('Y-m')),'Caja mensual');
            break;
        case 'cerrar':
            requerir_permiso('caja','crear');
            try { $r=caja_cerrar($_POST); json_ok($r,'Caja cerrada. Diferencia: '.rd($r['diferencia']).'.'); }
            catch (Throwable $e){ json_error($e->getMessage(),409); }
            break;
        default:
            json_error('Acción no reconocida.',400);
    }
}
