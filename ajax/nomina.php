<?php
/**
 * =====================================================================
 *  SERVINET · ajax/nomina.php
 *  Generación de nómina por periodo (quincenal/mensual) calculando TSS,
 *  ISR (escala DGII), comisiones (desde las ventas reales) y horas
 *  extra; guarda en nomina_periodos + nomina_detalle. Incluye volante
 *  de pago y el reporte de comisiones por vendedor.
 * ---------------------------------------------------------------------
 *  Acciones: calcular | generar | volante | comisiones
 *  Librería: definir SVN_NOMINA_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

/** TSS empleado (AFP 2.87% + SFS 3.04% = 5.91% del sueldo). */
if (!function_exists('nom_tss')) {
    function nom_tss(float $sueldo): float { return round($sueldo * 0.0591, 2); }
}

/** ISR mensual según la escala anual vigente de la DGII (RD). */
if (!function_exists('nom_isr_mensual')) {
    function nom_isr_mensual(float $baseMensual): float
    {
        $anual = $baseMensual * 12;
        if ($anual <= 416220.00) $imp = 0;
        elseif ($anual <= 624329.00) $imp = ($anual - 416220.00) * 0.15;
        elseif ($anual <= 867123.00) $imp = 31216.00 + ($anual - 624329.00) * 0.20;
        else $imp = 79776.00 + ($anual - 867123.00) * 0.25;
        return round($imp / 12, 2);
    }
}

/** Datos del periodo a partir de tipo + mes + año (+ quincena). */
if (!function_exists('nom_periodo')) {
    function nom_periodo(string $tipo, int $mes, int $anio, int $quincena = 1): array
    {
        $meses=['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
        $mn=$meses[$mes] ?? '';
        $dias=(int) date('t', strtotime(sprintf('%04d-%02d-01',$anio,$mes)));
        if ($tipo==='quincenal') {
            if ($quincena===1) { $ini=sprintf('%04d-%02d-01',$anio,$mes); $fin=sprintf('%04d-%02d-15',$anio,$mes); $desc="1ra Quincena · $mn $anio"; }
            else { $ini=sprintf('%04d-%02d-16',$anio,$mes); $fin=sprintf('%04d-%02d-%02d',$anio,$mes,$dias); $desc="2da Quincena · $mn $anio"; }
            $factor=0.5;
        } else {
            $ini=sprintf('%04d-%02d-01',$anio,$mes); $fin=sprintf('%04d-%02d-%02d',$anio,$mes,$dias); $desc="Mes completo · $mn $anio"; $factor=1.0;
        }
        return ['descripcion'=>$desc,'tipo'=>($tipo==='quincenal'?'quincenal':'mensual'),'inicio'=>$ini,'fin'=>$fin,'factor'=>$factor,'mes'=>$mes,'anio'=>$anio];
    }
}

/** Calcula la nómina (sin guardar) para los empleados activos. */
if (!function_exists('nom_calcular')) {
    function nom_calcular(array $p): array
    {
        $emps=db_todo("SELECT id, codigo, nombre, cargo, sueldo_base, comision_pct FROM empleados WHERE estatus='activo' ORDER BY nombre");
        $factor=$p['factor'];
        $rows=[]; $tot=['bruto'=>0.0,'deduc'=>0.0,'neto'=>0.0];
        foreach ($emps as $e) {
            $sueldo=round((float)$e['sueldo_base']*$factor,2);
            // Comisiones desde las ventas reales del periodo
            $vendido=(float) db_valor("SELECT COALESCE(SUM(total),0) FROM ventas WHERE estado<>'anulada' AND vendedor_id=? AND DATE(fecha) BETWEEN ? AND ?",[$e['id'],$p['inicio'],$p['fin']]);
            $comisiones=round($vendido*((float)$e['comision_pct']/100),2);
            $horasExtra=0.0;
            $bruto=$sueldo+$comisiones+$horasExtra;
            $tss=nom_tss($sueldo);
            $isr=nom_isr_mensual((float)$e['sueldo_base']) * $factor; // ISR sobre sueldo mensual, prorrateado
            $isr=round($isr,2);
            $otras=0.0;
            $neto=round($bruto-$tss-$isr-$otras,2);
            $rows[]=[
                'empleado_id'=>(int)$e['id'],'nombre'=>$e['nombre'],'cargo'=>$e['cargo'],
                'sueldo_base'=>$sueldo,'comisiones'=>$comisiones,'horas_extra'=>$horasExtra,
                'tss'=>$tss,'isr'=>$isr,'otras'=>$otras,'total_pagar'=>$neto,
            ];
            $tot['bruto']+=$bruto; $tot['deduc']+=($tss+$isr+$otras); $tot['neto']+=$neto;
        }
        return ['rows'=>$rows,'totales'=>$tot,'cantidad'=>count($rows)];
    }
}

if (!function_exists('nom_render_filas')) {
    function nom_render_filas(array $rows): string
    {
        if(empty($rows)) return '<tr><td colspan="10" style="padding:30px;text-align:center;color:var(--text2);font-size:13px;">No hay empleados activos para nómina.</td></tr>';
        $h='';
        foreach($rows as $r){
            $h.='<tr style="border-top:1px solid var(--border);">'
              .'<td style="padding:11px 18px;font-size:13px;font-weight:600;color:var(--text);">'.e($r['nombre']).'</td>'
              .'<td style="padding:11px 12px;font-size:12px;color:var(--text2);">'.e($r['cargo']).'</td>'
              .'<td style="padding:11px 12px;text-align:right;font-size:12.5px;color:var(--text);">'.e(rd($r['sueldo_base'],false)).'</td>'
              .'<td style="padding:11px 12px;text-align:right;font-size:12.5px;color:#10B981;">'.e(rd($r['comisiones'],false)).'</td>'
              .'<td style="padding:11px 12px;text-align:right;font-size:12.5px;color:var(--text2);">'.e(rd($r['horas_extra'],false)).'</td>'
              .'<td style="padding:11px 12px;text-align:right;font-size:12.5px;color:#EF4444;">'.e(rd($r['tss'],false)).'</td>'
              .'<td style="padding:11px 12px;text-align:right;font-size:12.5px;color:#EF4444;">'.e(rd($r['isr'],false)).'</td>'
              .'<td style="padding:11px 12px;text-align:right;font-size:12.5px;color:var(--text2);">'.e(rd($r['otras'],false)).'</td>'
              .'<td style="padding:11px 12px;text-align:right;font-weight:800;font-size:13px;color:#0DCAA8;">'.e(rd($r['total_pagar'],false)).'</td>'
              .'<td style="padding:11px 18px;text-align:center;"><button type="button" class="nom-volante" data-id="'.(int)$r['empleado_id'].'" title="Volante" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(13,202,168,.12);color:#0DCAA8;cursor:pointer;font-size:13px;"><i class="bi bi-receipt"></i></button></td></tr>';
        }
        return $h;
    }
}

/** Genera y GUARDA la nómina del periodo. */
if (!function_exists('nom_generar')) {
    function nom_generar(array $p): array
    {
        $calc=nom_calcular($p);
        $pdo=db(); $pdo->beginTransaction();
        try {
            $existe=db_uno("SELECT id FROM nomina_periodos WHERE descripcion=? LIMIT 1",[$p['descripcion']]);
            if($existe){
                $periodoId=(int)$existe['id'];
                db_ejecutar("UPDATE nomina_periodos SET tipo=?,fecha_inicio=?,fecha_fin=?,total_bruto=?,total_neto=?,estado='cerrada' WHERE id=?",
                    [$p['tipo'],$p['inicio'],$p['fin'],$calc['totales']['bruto'],$calc['totales']['neto'],$periodoId]);
                db_ejecutar("DELETE FROM nomina_detalle WHERE periodo_id=?",[$periodoId]);
            } else {
                $periodoId=(int) db_ejecutar("INSERT INTO nomina_periodos (descripcion,tipo,fecha_inicio,fecha_fin,total_bruto,total_neto,estado) VALUES (?,?,?,?,?,?, 'cerrada')",
                    [$p['descripcion'],$p['tipo'],$p['inicio'],$p['fin'],$calc['totales']['bruto'],$calc['totales']['neto']]);
            }
            foreach($calc['rows'] as $r){
                db_ejecutar("INSERT INTO nomina_detalle (periodo_id,empleado_id,sueldo_base,comisiones,horas_extra,tss,isr,otras_deducciones,total_pagar) VALUES (?,?,?,?,?,?,?,?,?)",
                    [$periodoId,$r['empleado_id'],$r['sueldo_base'],$r['comisiones'],$r['horas_extra'],$r['tss'],$r['isr'],$r['otras'],$r['total_pagar']]);
            }
            $pdo->commit();
            registrar_bitacora('Generó nómina','nomina',$p['descripcion'].' · Neto '.rd($calc['totales']['neto']));
            $calc['periodo_id']=$periodoId; $calc['descripcion']=$p['descripcion'];
            return $calc;
        } catch (Throwable $e){ $pdo->rollBack(); throw $e; }
    }
}

if (!function_exists('nom_volante')) {
    function nom_volante(int $empleadoId, array $p): ?array
    {
        $calc=nom_calcular($p);
        foreach($calc['rows'] as $r){ if($r['empleado_id']===$empleadoId){ $r['periodo']=$p['descripcion']; $r['empresa']=empresa(); return $r; } }
        return null;
    }
}

if (!function_exists('nom_comisiones')) {
    function nom_comisiones(int $mes, int $anio): array
    {
        $ini=sprintf('%04d-%02d-01',$anio,$mes); $dias=(int)date('t',strtotime($ini)); $fin=sprintf('%04d-%02d-%02d',$anio,$mes,$dias);
        $rows=db_todo(
            "SELECT e.id, e.nombre, e.comision_pct, COALESCE(SUM(v.total),0) vendido, COUNT(v.id) ventas
               FROM empleados e
          LEFT JOIN ventas v ON v.vendedor_id=e.id AND v.estado<>'anulada' AND DATE(v.fecha) BETWEEN ? AND ?
              WHERE e.estatus='activo'
              GROUP BY e.id HAVING vendido>0 OR e.comision_pct>0
              ORDER BY vendido DESC",[$ini,$fin]
        );
        $labels=[]; $series=[]; $det=[];
        foreach($rows as $r){
            $com=round((float)$r['vendido']*((float)$r['comision_pct']/100),2);
            $labels[]=$r['nombre']; $series[]=$com;
            $det[]=['nombre'=>$r['nombre'],'pct'=>(float)$r['comision_pct'],'vendido'=>(float)$r['vendido'],'ventas'=>(int)$r['ventas'],'comision'=>$com];
        }
        return ['labels'=>$labels,'series'=>$series,'detalle'=>$det,'total'=>array_sum($series)];
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_NOMINA_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('nomina', 'ver');

    $accion = post('accion', get('accion', 'calcular'));
    $tipo=post('tipo',get('tipo','mensual')); $mes=a_entero(post('mes',get('mes',date('n')))); $anio=a_entero(post('anio',get('anio',date('Y')))); $quin=a_entero(post('quincena',get('quincena',1)));
    $p=nom_periodo($tipo,$mes,$anio,$quin);

    switch ($accion) {
        case 'calcular':
            $c=nom_calcular($p);
            json_ok(['html'=>nom_render_filas($c['rows']),'totales'=>$c['totales'],'cantidad'=>$c['cantidad'],'descripcion'=>$p['descripcion']],'Nómina');
            break;
        case 'generar':
            requerir_permiso('nomina','crear');
            try { $c=nom_generar($p); json_ok(['html'=>nom_render_filas($c['rows']),'totales'=>$c['totales'],'cantidad'=>$c['cantidad'],'descripcion'=>$p['descripcion']],'Nómina '.$p['descripcion'].' generada.'); }
            catch (Throwable $e){ json_error('No se pudo generar: '.(APP_DEBUG?$e->getMessage():'error'),500); }
            break;
        case 'volante':
            $v=nom_volante(a_entero(post('id',get('id',0))),$p); if(!$v) json_error('Empleado no encontrado.',404);
            json_ok($v,'Volante');
            break;
        case 'comisiones':
            json_ok(nom_comisiones($mes,$anio),'Comisiones');
            break;
        default:
            json_error('Acción no reconocida.',400);
    }
}
