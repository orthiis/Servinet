<?php
/**
 * =====================================================================
 *  SERVINET · ajax/reportes.php
 *  Reportes por categoría (Ventas, Reparaciones, Inventario, Compras y
 *  Fiscales) con filtro de fechas, datos para gráfico, tabla detallada
 *  con totales y exportación a PDF / Excel.
 * ---------------------------------------------------------------------
 *  Acciones: generar | exportar
 *  Librería: definir SVN_REPORTES_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

/**
 * Construye el reporte de una categoría dentro de un rango de fechas.
 * Devuelve estructura común para pintar gráfico, tabla y exportar.
 */
if (!function_exists('rep_data')) {
    function rep_data(string $cat, string $desde, string $hasta): array
    {
        $desde = $desde ?: date('Y-m-01');
        $hasta = $hasta ?: date('Y-m-d');
        $cat = strtolower($cat);

        if ($cat === 'reparaciones') {
            $rows=db_todo("SELECT r.orden, r.equipo_tipo, r.cliente_nombre, r.estado, r.costo_estimado, r.fecha_ingreso, e.nombre tecnico
                             FROM reparaciones r LEFT JOIN empleados e ON e.id=r.tecnico_id
                            WHERE DATE(r.fecha_ingreso) BETWEEN ? AND ? ORDER BY r.fecha_ingreso DESC",[$desde,$hasta]);
            $estados=['Recibido','En diagnóstico','En reparación','Esperando repuestos','Reparado','Entregado','Cancelado'];
            $cnt=array_fill_keys($estados,0); foreach($rows as $r){ if(isset($cnt[$r['estado']])) $cnt[$r['estado']]++; }
            $tabla=array_map(function($r){ return [$r['orden'],$r['equipo_tipo'],$r['cliente_nombre'],$r['tecnico'] ?: 'Sin asignar',$r['estado'],rd($r['costo_estimado'])]; },$rows);
            return ['titulo'=>'Reporte de Reparaciones','chart_type'=>'donut','chart_labels'=>$estados,'chart_series'=>array_values($cnt),
                'columns'=>['Orden','Equipo','Cliente','Técnico','Estado','Costo Est.'],'rows'=>$tabla,
                'totales'=>['Órdenes'=>count($rows)]];
        }

        if ($cat === 'inventario') {
            $rows=db_todo("SELECT p.codigo,p.nombre,c.nombre cat,p.stock,p.precio_compra,p.precio_venta,(p.stock*p.precio_compra) valor
                             FROM productos p LEFT JOIN categorias c ON c.id=p.categoria_id WHERE p.estatus='activo' ORDER BY valor DESC",[]);
            $porCat=[]; foreach($rows as $r){ $k=$r['cat'] ?: 'Sin categoría'; $porCat[$k]=($porCat[$k]??0)+(float)$r['valor']; }
            arsort($porCat);
            $tabla=array_map(function($r){ return [$r['codigo'],$r['nombre'],$r['cat'],(int)$r['stock'],rd($r['precio_venta']),rd($r['valor'])]; },$rows);
            $total=array_sum(array_column(array_map(function($r){return ['v'=>(float)$r['valor']];},$rows),'v'));
            return ['titulo'=>'Reporte de Inventario','chart_type'=>'bar','chart_labels'=>array_keys($porCat),'chart_series'=>array_map('round',array_values($porCat)),
                'columns'=>['Código','Producto','Categoría','Stock','P. Venta','Valor (costo)'],'rows'=>$tabla,
                'totales'=>['Productos'=>count($rows),'Valor inventario'=>rd($total)]];
        }

        if ($cat === 'compras') {
            $rows=db_todo("SELECT numero,proveedor_nombre,fecha,subtotal,itbis,total FROM compras WHERE DATE(fecha) BETWEEN ? AND ? ORDER BY fecha DESC",[$desde,$hasta]);
            $porDia=[]; foreach($rows as $r){ $porDia[$r['fecha']]=($porDia[$r['fecha']]??0)+(float)$r['total']; }
            ksort($porDia);
            $tabla=array_map(function($r){ return [$r['numero'],$r['proveedor_nombre'],fecha($r['fecha']),rd($r['subtotal']),rd($r['itbis']),rd($r['total'])]; },$rows);
            $tot=array_sum(array_column($rows,'total'));
            return ['titulo'=>'Reporte de Compras','chart_type'=>'bar','chart_labels'=>array_map(function($d){return fecha($d);},array_keys($porDia)),'chart_series'=>array_map('round',array_values($porDia)),
                'columns'=>['N° Compra','Proveedor','Fecha','Subtotal','ITBIS','Total'],'rows'=>$tabla,
                'totales'=>['Compras'=>count($rows),'Total'=>rd($tot)]];
        }

        if ($cat === 'fiscal') {
            $vIt=(float) db_valor("SELECT COALESCE(SUM(itbis),0) FROM ventas WHERE estado<>'anulada' AND DATE(fecha) BETWEEN ? AND ?",[$desde,$hasta]);
            $cIt=(float) db_valor("SELECT COALESCE(SUM(itbis),0) FROM compras WHERE DATE(fecha) BETWEEN ? AND ?",[$desde,$hasta]);
            $vTot=(float) db_valor("SELECT COALESCE(SUM(total),0) FROM ventas WHERE estado<>'anulada' AND DATE(fecha) BETWEEN ? AND ?",[$desde,$hasta]);
            $cTot=(float) db_valor("SELECT COALESCE(SUM(total),0) FROM compras WHERE DATE(fecha) BETWEEN ? AND ?",[$desde,$hasta]);
            $nVen=(int) db_valor("SELECT COUNT(*) FROM ventas WHERE estado<>'anulada' AND ncf IS NOT NULL AND DATE(fecha) BETWEEN ? AND ?",[$desde,$hasta]);
            $tabla=[
                ['ITBIS en ventas (607)', rd($vIt)],
                ['ITBIS en compras (606)', rd($cIt)],
                ['ITBIS a pagar (607 − 606)', rd(max(0,$vIt-$cIt))],
                ['Total facturado (ventas)', rd($vTot)],
                ['Total compras', rd($cTot)],
                ['NCF emitidos', $nVen],
            ];
            return ['titulo'=>'Reporte Fiscal','chart_type'=>'bar','chart_labels'=>['ITBIS Ventas','ITBIS Compras','ITBIS a pagar'],'chart_series'=>[round($vIt),round($cIt),round(max(0,$vIt-$cIt))],
                'columns'=>['Concepto','Monto'],'rows'=>$tabla,'totales'=>['ITBIS a pagar'=>rd(max(0,$vIt-$cIt))]];
        }

        // ventas (por defecto)
        $rows=db_todo("SELECT numero,fecha,cliente_nombre,ncf,subtotal,itbis,total,estado FROM ventas WHERE estado<>'anulada' AND DATE(fecha) BETWEEN ? AND ? ORDER BY fecha DESC",[$desde,$hasta]);
        $porDia=[]; foreach($rows as $r){ $d=substr($r['fecha'],0,10); $porDia[$d]=($porDia[$d]??0)+(float)$r['total']; }
        ksort($porDia);
        $tabla=array_map(function($r){ return [$r['numero'],fecha($r['fecha']),$r['cliente_nombre'] ?: 'Cliente de paso',$r['ncf'] ?: '—',rd($r['itbis']),rd($r['total'])]; },$rows);
        $tot=array_sum(array_column($rows,'total')); $itb=array_sum(array_column($rows,'itbis'));
        return ['titulo'=>'Reporte de Ventas','chart_type'=>'area','chart_labels'=>array_map(function($d){return fecha($d);},array_keys($porDia)),'chart_series'=>array_map('round',array_values($porDia)),
            'columns'=>['N° Factura','Fecha','Cliente','NCF','ITBIS','Total'],'rows'=>$tabla,
            'totales'=>['Ventas'=>count($rows),'ITBIS'=>rd($itb),'Total'=>rd($tot)]];
    }
}

if (!function_exists('rep_render_tabla')) {
    function rep_render_tabla(array $d): string
    {
        $h='<thead><tr style="background:var(--bg);">';
        foreach($d['columns'] as $i=>$c){ $al=$i>=2&&is_numeric(str_replace([',','.','RD$',' ','%'],'',$d['rows'][0][$i]??''))?'right':'left'; $h.='<th style="padding:11px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">'.e($c).'</th>'; }
        $h.='</tr></thead><tbody>';
        if(empty($d['rows'])){ $h.='<tr><td colspan="'.count($d['columns']).'" style="padding:30px;text-align:center;color:var(--text2);font-size:13px;">Sin datos en el rango seleccionado.</td></tr>'; }
        else foreach($d['rows'] as $row){ $h.='<tr style="border-top:1px solid var(--border);">'; foreach($row as $cell){ $h.='<td style="padding:10px 16px;font-size:12.5px;color:var(--text);">'.e((string)$cell).'</td>'; } $h.='</tr>'; }
        $h.='</tbody>';
        return $h;
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_REPORTES_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('reportes', 'ver');

    $accion = post('accion', get('accion', 'generar'));
    $cat = post('categoria', get('categoria', 'ventas'));
    $desde = limpiar(post('desde', get('desde', date('Y-m-01'))));
    $hasta = limpiar(post('hasta', get('hasta', date('Y-m-d'))));

    if ($accion === 'generar') {
        $d = rep_data($cat, $desde, $hasta);
        json_ok([
            'titulo'=>$d['titulo'],'chart_type'=>$d['chart_type'],'chart_labels'=>$d['chart_labels'],'chart_series'=>$d['chart_series'],
            'tabla'=>rep_render_tabla($d),'totales'=>$d['totales'],
        ], $d['titulo']);
    } elseif ($accion === 'exportar') {
        $d = rep_data($cat, $desde, $hasta);
        $formato = get('formato','excel');
        $titulo = $d['titulo'] . ' (' . fecha($desde) . ' a ' . fecha($hasta) . ')';
        if ($formato === 'pdf') {
            require_once dirname(__DIR__).'/reportes/pdf.php';
            $html='<h1>'.htmlspecialchars(EMPRESA_NOMBRE).'</h1><h2>'.htmlspecialchars($titulo).'</h2><table><thead><tr>';
            foreach($d['columns'] as $c) $html.='<th>'.htmlspecialchars($c).'</th>';
            $html.='</tr></thead><tbody>';
            foreach($d['rows'] as $row){ $html.='<tr>'; foreach($row as $cell) $html.='<td>'.htmlspecialchars((string)$cell).'</td>'; $html.='</tr>'; }
            $html.='</tbody></table>';
            $tot=''; foreach($d['totales'] as $k=>$v){ $tot.='<p class="tot">'.htmlspecialchars($k.': '.$v).'</p>'; }
            exportar_pdf('reporte_'.$cat,$html.$tot,$titulo);
        } else {
            require_once dirname(__DIR__).'/reportes/excel.php';
            exportar_excel('reporte_'.$cat,$titulo,$d['columns'],$d['rows']);
        }
    } else {
        json_error('Acción no reconocida.',400);
    }
}
