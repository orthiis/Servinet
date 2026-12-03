<?php
/**
 * =====================================================================
 *  SERVINET · ajax/facturacion.php
 *  Centro fiscal (DGII): secuencias NCF, comprobantes electrónicos
 *  (e-CF, Ley 32-23) y reportes 606 (compras) / 607 (ventas).
 * ---------------------------------------------------------------------
 *  Acciones: secuencias | guardar_secuencia | ecf_listar | ecf_pendientes |
 *            ecf_generar | ecf_xml | reporte_606 | reporte_607 | exportar
 *  Librería: definir SVN_FACTURACION_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

define('SVN_NCF_INCLUDE', true);
require_once __DIR__ . '/ncf.php'; // formatear_ncf, ncf_nombre_tipo, ncf_secuencias

/* =====================================================================
 *  SECUENCIAS NCF
 * ===================================================================== */
if (!function_exists('fac_secuencias')) {
    function fac_secuencias(): array
    {
        $rows = db_todo("SELECT * FROM ncf_secuencias ORDER BY prefijo");
        foreach ($rows as &$r) {
            $desde=(int)$r['desde']; $hasta=(int)$r['hasta']; $prox=(int)$r['proximo'];
            $r['proximo_ncf']=formatear_ncf($r['prefijo'],$prox);
            $r['usados']=max(0,$prox-$desde);
            $r['disponibles']=max(0,$hasta-$prox+1);
            $r['total']=max(1,$hasta-$desde+1);
            $r['progreso']=round(($r['usados']/$r['total'])*100,1);
            $r['nombre_tipo']=$r['tipo'] ?: ncf_nombre_tipo($r['prefijo']);
        }
        return $rows;
    }
}

if (!function_exists('fac_guardar_secuencia')) {
    function fac_guardar_secuencia(array $d): int
    {
        $prefijo=strtoupper(limpiar($d['prefijo'] ?? ''));
        if(!preg_match('/^[BE]\d{2}$/',$prefijo)) throw new InvalidArgumentException('Prefijo no válido (ej: B01, B02, E31).');
        $tipo=limpiar($d['tipo'] ?? '') ?: ncf_nombre_tipo($prefijo);
        $desde=a_entero($d['desde'] ?? 0); $hasta=a_entero($d['hasta'] ?? 0);
        if($desde<=0 || $hasta<$desde) throw new InvalidArgumentException('El rango Desde/Hasta no es válido.');
        $venc=limpiar($d['vencimiento'] ?? '') ?: null;

        $existe=db_uno("SELECT id, proximo FROM ncf_secuencias WHERE prefijo=?",[$prefijo]);
        if($existe){
            $prox=max((int)$existe['proximo'],$desde);
            db_ejecutar("UPDATE ncf_secuencias SET tipo=?,desde=?,hasta=?,proximo=?,vencimiento=?,estatus='activa' WHERE id=?",[$tipo,$desde,$hasta,$prox,$venc,$existe['id']]);
            registrar_bitacora('Actualizó secuencia NCF','facturacion',$prefijo);
            return (int)$existe['id'];
        }
        $id=(int) db_ejecutar("INSERT INTO ncf_secuencias (tipo,prefijo,desde,hasta,proximo,vencimiento,estatus) VALUES (?,?,?,?,?,?, 'activa')",[$tipo,$prefijo,$desde,$hasta,$desde,$venc]);
        registrar_bitacora('Creó secuencia NCF','facturacion',$prefijo);
        return $id;
    }
}

/* =====================================================================
 *  e-CF (Comprobantes electrónicos)
 * ===================================================================== */
if (!function_exists('fac_ecf_estado_estilo')) {
    function fac_ecf_estado_estilo(string $e): array
    {
        switch (strtolower($e)) {
            case 'aceptado':   return ['#10B981','rgba(16,185,129,.13)','Aceptado'];
            case 'rechazado':  return ['#EF4444','rgba(239,68,68,.13)','Rechazado'];
            default:           return ['#F59E0B','rgba(245,158,11,.15)','En proceso'];
        }
    }
}

if (!function_exists('fac_ecf_listar')) {
    function fac_ecf_listar(): string
    {
        $rows=db_todo("SELECT e.*, c.nombre AS cliente FROM ecf_comprobantes e LEFT JOIN clientes c ON c.id=e.cliente_id ORDER BY e.creado DESC, e.id DESC LIMIT 100");
        if(empty($rows)) return '<tr><td colspan="7" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">Aún no hay comprobantes electrónicos emitidos.</td></tr>';
        $h='';
        foreach($rows as $r){
            list($col,$bg,$txt)=fac_ecf_estado_estilo($r['estado_dgii']);
            $h.='<tr style="border-top:1px solid var(--border);">'
              . '<td style="padding:12px 18px;font-weight:700;font-size:12.5px;color:#8B5CF6;">'.e($r['tipo']).'</td>'
              . '<td style="padding:12px 12px;font-family:monospace;font-size:12.5px;font-weight:700;color:#3B82F6;">'.e($r['encf']).'</td>'
              . '<td style="padding:12px 12px;font-size:13px;color:var(--text);">'.e($r['cliente'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;font-size:12.5px;color:var(--text2);">'.e(fecha($r['fecha'])).'</td>'
              . '<td style="padding:12px 12px;text-align:right;font-weight:800;font-size:13px;color:var(--text);">'.e(rd($r['total'])).'</td>'
              . '<td style="padding:12px 12px;font-family:monospace;font-size:12px;color:var(--text2);">'.e($r['track_id'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'.$col.';background:'.$bg.';padding:4px 10px;border-radius:8px;">'.$txt.'</span> '
              .   '<button type="button" class="ecf-xml" data-id="'.(int)$r['id'].'" title="Ver XML" style="margin-left:4px;width:28px;height:28px;border:none;border-radius:7px;background:rgba(13,202,168,.12);color:#0DCAA8;cursor:pointer;font-size:12px;"><i class="bi bi-filetype-xml"></i></button></td>'
              . '</tr>';
        }
        return $h;
    }
}

if (!function_exists('fac_ecf_pendientes')) {
    function fac_ecf_pendientes(): array
    {
        // Ventas con NCF que aún no tienen e-CF generado
        return db_todo(
            "SELECT v.id, v.numero, v.ncf, v.ncf_tipo, v.total, v.cliente_nombre
               FROM ventas v
              WHERE v.estado<>'anulada' AND v.ncf IS NOT NULL AND v.ncf<>''
                AND NOT EXISTS (SELECT 1 FROM ecf_comprobantes e WHERE e.venta_id=v.id)
              ORDER BY v.fecha DESC LIMIT 100"
        );
    }
}

if (!function_exists('fac_ecf_xml_str')) {
    function fac_ecf_xml_str(array $v, string $tipoEcf, string $encf): string
    {
        $emp=empresa();
        $x  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $x .= "<ECF>\n  <Encabezado>\n";
        $x .= "    <Version>1.0</Version>\n";
        $x .= "    <IdDoc>\n      <TipoeCF>{$tipoEcf}</TipoeCF>\n      <eNCF>{$encf}</eNCF>\n    </IdDoc>\n";
        $x .= "    <Emisor>\n      <RNCEmisor>" . htmlspecialchars($emp['rnc'] ?? EMPRESA_RNC) . "</RNCEmisor>\n      <RazonSocialEmisor>" . htmlspecialchars($emp['nombre'] ?? EMPRESA_NOMBRE) . "</RazonSocialEmisor>\n    </Emisor>\n";
        $x .= "    <Comprador>\n      <RazonSocialComprador>" . htmlspecialchars($v['cliente_nombre'] ?: 'Cliente de paso') . "</RazonSocialComprador>\n    </Comprador>\n";
        $x .= "    <Totales>\n      <MontoTotal>" . number_format((float)$v['total'],2,'.','') . "</MontoTotal>\n    </Totales>\n";
        $x .= "  </Encabezado>\n  <FechaHoraFirma>" . date('d-m-Y H:i:s') . "</FechaHoraFirma>\n</ECF>";
        return $x;
    }
}

if (!function_exists('fac_ecf_generar')) {
    function fac_ecf_generar(int $ventaId): array
    {
        $v=db_uno("SELECT * FROM ventas WHERE id=?",[$ventaId]);
        if(!$v) throw new RuntimeException('La venta no existe.');
        if(empty($v['ncf'])) throw new RuntimeException('La venta no tiene NCF asignado.');
        if(db_uno("SELECT id FROM ecf_comprobantes WHERE venta_id=?",[$ventaId])) throw new RuntimeException('Esta venta ya tiene un e-CF.');

        $prefijo=substr($v['ncf'],0,3);
        $mapa=['B01'=>'E31','B02'=>'E32','B15'=>'E45','B14'=>'E44','B16'=>'E46'];
        $tipoEcf=$mapa[$prefijo] ?? 'E32';
        $n=(int) db_valor("SELECT COUNT(*) FROM ecf_comprobantes WHERE tipo=?",[$tipoEcf]) + 1;
        $encf=$tipoEcf . str_pad((string)$n,10,'0',STR_PAD_LEFT);
        $track='TRK-'.date('Y').'-'.str_pad((string)$ventaId,4,'0',STR_PAD_LEFT);
        $cod=strtoupper(bin2hex(random_bytes(3)));
        $xml=fac_ecf_xml_str($v,$tipoEcf,$encf);

        db_ejecutar("INSERT INTO ecf_comprobantes (tipo,encf,cliente_id,venta_id,fecha,total,track_id,codigo_seguridad,estado_dgii,xml) VALUES (?,?,?,?,?,?,?,?, 'en_proceso', ?)",
            [$tipoEcf,$encf,($v['cliente_id']?:null),$ventaId,date('Y-m-d'),$v['total'],$track,$cod,$xml]);
        registrar_bitacora('Generó e-CF','facturacion',$encf.' · '.$v['numero']);
        return ['encf'=>$encf,'track_id'=>$track,'codigo'=>$cod];
    }
}

/* =====================================================================
 *  REPORTES 606 (compras) y 607 (ventas)
 * ===================================================================== */
if (!function_exists('fac_606')) {
    function fac_606(int $mes, int $anio): array
    {
        $per=sprintf('%04d-%02d',$anio,$mes);
        $rows=db_todo(
            "SELECT c.fecha, c.ncf_proveedor, c.tipo_comprobante, c.subtotal, c.itbis, c.total, p.rnc, p.nombre AS proveedor
               FROM compras c LEFT JOIN proveedores p ON p.id=c.proveedor_id
              WHERE DATE_FORMAT(c.fecha,'%Y-%m')=? ORDER BY c.fecha",[$per]
        );
        $tot=['subtotal'=>0.0,'itbis'=>0.0,'total'=>0.0];
        foreach($rows as $r){ $tot['subtotal']+=(float)$r['subtotal']; $tot['itbis']+=(float)$r['itbis']; $tot['total']+=(float)$r['total']; }
        return ['rows'=>$rows,'totales'=>$tot,'periodo'=>$per,'cantidad'=>count($rows)];
    }
}

if (!function_exists('fac_607')) {
    function fac_607(int $mes, int $anio): array
    {
        $per=sprintf('%04d-%02d',$anio,$mes);
        $rows=db_todo(
            "SELECT v.fecha, v.ncf, v.ncf_tipo, v.subtotal, v.itbis, v.total, v.cliente_nombre, c.rnc_cedula
               FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id
              WHERE v.estado<>'anulada' AND v.ncf IS NOT NULL AND v.ncf<>'' AND DATE_FORMAT(v.fecha,'%Y-%m')=? ORDER BY v.fecha",[$per]
        );
        $tot=['subtotal'=>0.0,'itbis'=>0.0,'total'=>0.0];
        foreach($rows as $r){ $tot['subtotal']+=(float)$r['subtotal']; $tot['itbis']+=(float)$r['itbis']; $tot['total']+=(float)$r['total']; }
        return ['rows'=>$rows,'totales'=>$tot,'periodo'=>$per,'cantidad'=>count($rows)];
    }
}

if (!function_exists('fac_render_606')) {
    function fac_render_606(array $d): string
    {
        if(empty($d['rows'])) return '<tr><td colspan="6" style="padding:30px;text-align:center;color:var(--text2);font-size:13px;">Sin compras en el periodo '.e($d['periodo']).'.</td></tr>';
        $h='';
        foreach($d['rows'] as $r){
            $h.='<tr style="border-top:1px solid var(--border);">'
              .'<td style="padding:10px 18px;font-family:monospace;font-size:12px;color:var(--text2);">'.e($r['rnc'] ?: '—').'</td>'
              .'<td style="padding:10px 12px;font-size:12.5px;color:var(--text);">'.e($r['proveedor'] ?: '—').'</td>'
              .'<td style="padding:10px 12px;font-family:monospace;font-size:12px;color:#3B82F6;">'.e($r['ncf_proveedor'] ?: '—').'</td>'
              .'<td style="padding:10px 12px;font-size:12.5px;color:var(--text2);">'.e(fecha($r['fecha'])).'</td>'
              .'<td style="padding:10px 12px;text-align:right;font-size:12.5px;color:var(--text2);">'.e(rd($r['itbis'])).'</td>'
              .'<td style="padding:10px 18px;text-align:right;font-weight:800;font-size:13px;color:var(--text);">'.e(rd($r['total'])).'</td></tr>';
        }
        $h.='<tr style="border-top:2px solid var(--border);background:var(--bg);"><td colspan="4" style="padding:11px 18px;font-weight:800;color:var(--text);">Totales ('.$d['cantidad'].')</td><td style="padding:11px 12px;text-align:right;font-weight:800;color:var(--text);">'.e(rd($d['totales']['itbis'])).'</td><td style="padding:11px 18px;text-align:right;font-weight:800;color:#0DCAA8;">'.e(rd($d['totales']['total'])).'</td></tr>';
        return $h;
    }
}

if (!function_exists('fac_render_607')) {
    function fac_render_607(array $d): string
    {
        if(empty($d['rows'])) return '<tr><td colspan="6" style="padding:30px;text-align:center;color:var(--text2);font-size:13px;">Sin ventas con NCF en el periodo '.e($d['periodo']).'.</td></tr>';
        $h='';
        foreach($d['rows'] as $r){
            $h.='<tr style="border-top:1px solid var(--border);">'
              .'<td style="padding:10px 18px;font-family:monospace;font-size:12px;color:var(--text2);">'.e($r['rnc_cedula'] ?: '—').'</td>'
              .'<td style="padding:10px 12px;font-size:12.5px;color:var(--text);">'.e($r['cliente_nombre'] ?: 'Cliente de paso').'</td>'
              .'<td style="padding:10px 12px;font-family:monospace;font-size:12px;color:#3B82F6;">'.e($r['ncf'] ?: '—').'</td>'
              .'<td style="padding:10px 12px;font-size:12.5px;color:var(--text2);">'.e(fecha($r['fecha'])).'</td>'
              .'<td style="padding:10px 12px;text-align:right;font-size:12.5px;color:var(--text2);">'.e(rd($r['itbis'])).'</td>'
              .'<td style="padding:10px 18px;text-align:right;font-weight:800;font-size:13px;color:var(--text);">'.e(rd($r['total'])).'</td></tr>';
        }
        $h.='<tr style="border-top:2px solid var(--border);background:var(--bg);"><td colspan="4" style="padding:11px 18px;font-weight:800;color:var(--text);">Totales ('.$d['cantidad'].')</td><td style="padding:11px 12px;text-align:right;font-weight:800;color:var(--text);">'.e(rd($d['totales']['itbis'])).'</td><td style="padding:11px 18px;text-align:right;font-weight:800;color:#0DCAA8;">'.e(rd($d['totales']['total'])).'</td></tr>';
        return $h;
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_FACTURACION_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('facturacion', 'ver');

    $accion = post('accion', get('accion', 'secuencias'));

    switch ($accion) {
        case 'secuencias':
            json_ok(['secuencias'=>fac_secuencias()],'Secuencias');
            break;
        case 'guardar_secuencia':
            requerir_permiso('facturacion','crear');
            try { fac_guardar_secuencia($_POST); json_ok([],'Secuencia guardada.'); }
            catch (InvalidArgumentException $e){ json_error($e->getMessage(),422); }
            catch (Throwable $e){ json_error('No se pudo guardar: '.(APP_DEBUG?$e->getMessage():'error'),500); }
            break;
        case 'ecf_listar':
            json_ok(['html'=>fac_ecf_listar()],'e-CF');
            break;
        case 'ecf_pendientes':
            json_ok(['ventas'=>fac_ecf_pendientes()],'Pendientes');
            break;
        case 'ecf_generar':
            requerir_permiso('facturacion','crear');
            try { $r=fac_ecf_generar(a_entero(post('venta_id',0))); json_ok($r,'e-CF '.$r['encf'].' generado.'); }
            catch (Throwable $e){ json_error($e->getMessage(),409); }
            break;
        case 'ecf_xml':
            $r=db_uno("SELECT encf, xml FROM ecf_comprobantes WHERE id=?",[a_entero(post('id',get('id',0)))]);
            if(!$r) json_error('No encontrado.',404);
            json_ok(['encf'=>$r['encf'],'xml'=>$r['xml']],'XML');
            break;
        case 'reporte_606':
            $r=fac_606(a_entero(post('mes',get('mes',date('n')))),a_entero(post('anio',get('anio',date('Y')))));
            json_ok(['html'=>fac_render_606($r),'totales'=>$r['totales'],'cantidad'=>$r['cantidad']],'606');
            break;
        case 'reporte_607':
            $r=fac_607(a_entero(post('mes',get('mes',date('n')))),a_entero(post('anio',get('anio',date('Y')))));
            json_ok(['html'=>fac_render_607($r),'totales'=>$r['totales'],'cantidad'=>$r['cantidad']],'607');
            break;

        case 'exportar':
            requerir_permiso('facturacion','ver');
            $rep=get('reporte','607'); $formato=get('formato','excel');
            $mes=a_entero(get('mes',date('n'))); $anio=a_entero(get('anio',date('Y')));
            if($rep==='606'){
                $d=fac_606($mes,$anio);
                $cab=['RNC','Proveedor','NCF','Fecha','Subtotal','ITBIS','Total'];
                $filas=array_map(function($r){ return [$r['rnc'],$r['proveedor'],$r['ncf_proveedor'],$r['fecha'],$r['subtotal'],$r['itbis'],$r['total']]; },$d['rows']);
                $titulo='Formato 606 · '.$d['periodo'];
            } else {
                $d=fac_607($mes,$anio);
                $cab=['RNC/Cédula','Cliente','NCF','Fecha','Subtotal','ITBIS','Total'];
                $filas=array_map(function($r){ return [$r['rnc_cedula'],$r['cliente_nombre'],$r['ncf'],$r['fecha'],$r['subtotal'],$r['itbis'],$r['total']]; },$d['rows']);
                $titulo='Formato 607 · '.$d['periodo'];
            }
            if($formato==='pdf'){
                require_once dirname(__DIR__).'/reportes/pdf.php';
                $html='<h1>'.htmlspecialchars(EMPRESA_NOMBRE).'</h1><h2>'.htmlspecialchars($titulo).'</h2>'
                    .'<p>RNC: '.htmlspecialchars(EMPRESA_RNC).' · Generado: '.date('d/m/Y H:i').'</p><table><thead><tr>';
                foreach($cab as $c) $html.='<th>'.htmlspecialchars($c).'</th>';
                $html.='</tr></thead><tbody>';
                foreach($filas as $f){ $html.='<tr>'; foreach($f as $c) $html.='<td>'.htmlspecialchars((string)$c).'</td>'; $html.='</tr>'; }
                $html.='</tbody></table><p class="tot">Total general: '.rd($d['totales']['total']).'</p>';
                exportar_pdf('reporte_'.$rep.'_'.$d['periodo'],$html,$titulo);
            } else {
                require_once dirname(__DIR__).'/reportes/excel.php';
                exportar_excel('reporte_'.$rep.'_'.$d['periodo'],$titulo,$cab,$filas);
            }
            break;

        default:
            json_error('Acción no reconocida.',400);
    }
}
