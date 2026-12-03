<?php
/**
 * =====================================================================
 *  SERVINET · ajax/marketing.php
 *  Campañas (WhatsApp/Email/SMS/Redes) con segmentación de clientes y
 *  cupones de descuento. Todo guardado en la base de datos. El envío
 *  real queda preparado como integración configurable.
 * ---------------------------------------------------------------------
 *  Acciones: kpis | listar_campanas | guardar_campana | enviar_campana |
 *   eliminar_campana | listar_cupones | guardar_cupon | eliminar_cupon
 *  Librería: definir SVN_MARKETING_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

/** Cantidad de clientes que abarca un segmento. */
if (!function_exists('mkt_alcance')) {
    function mkt_alcance(string $segmento): int
    {
        switch ($segmento) {
            case 'Con deuda':  return (int) db_valor("SELECT COUNT(*) FROM clientes WHERE balance>0");
            case 'Frecuentes': return (int) db_valor("SELECT COUNT(*) FROM (SELECT cliente_id FROM ventas WHERE estado<>'anulada' AND cliente_id IS NOT NULL GROUP BY cliente_id HAVING COUNT(*)>=3) t");
            case 'Inactivos':  return (int) db_valor("SELECT COUNT(*) FROM clientes c WHERE NOT EXISTS (SELECT 1 FROM ventas v WHERE v.cliente_id=c.id AND v.fecha>=CURDATE()-INTERVAL 90 DAY)");
            default:           return (int) db_valor("SELECT COUNT(*) FROM clientes WHERE estatus='activo'");
        }
    }
}

if (!function_exists('mkt_kpis')) {
    function mkt_kpis(): array
    {
        return [
            'campanas'  => (int) db_valor("SELECT COUNT(*) FROM campanas"),
            'enviadas'  => (int) db_valor("SELECT COUNT(*) FROM campanas WHERE estado='Enviada'"),
            'cupones'   => (int) db_valor("SELECT COUNT(*) FROM cupones WHERE estado='activo'"),
            'alcance'   => (int) db_valor("SELECT COUNT(*) FROM clientes WHERE estatus='activo'"),
        ];
    }
}

/* ---------------- CAMPAÑAS ---------------- */
if (!function_exists('mkt_canal_color')) {
    function mkt_canal_color(string $c): string {
        $m=['whatsapp'=>'#10B981','email'=>'#3B82F6','sms'=>'#F59E0B','redes'=>'#8B5CF6']; return $m[strtolower($c)] ?? '#6B7280';
    }
}
if (!function_exists('mkt_estado_color')) {
    function mkt_estado_color(string $e): string {
        $m=['enviada'=>'#10B981','programada'=>'#3B82F6','borrador'=>'#6B7280']; return $m[strtolower($e)] ?? '#6B7280';
    }
}

if (!function_exists('mkt_campanas_render')) {
    function mkt_campanas_render(array $rows): string
    {
        if(empty($rows)) return '<tr><td colspan="6" style="padding:30px;text-align:center;color:var(--text2);font-size:13px;">No hay campañas. Crea la primera.</td></tr>';
        $h='';
        foreach($rows as $r){
            $cc=mkt_canal_color($r['canal']); $ec=mkt_estado_color($r['estado']);
            $h.='<tr style="border-top:1px solid var(--border);">'
              .'<td style="padding:12px 18px;font-size:13px;font-weight:700;color:var(--text);">'.e($r['nombre']).'</td>'
              .'<td style="padding:12px 12px;"><span style="font-size:11px;font-weight:700;color:'.$cc.';background:rgba('.sprintf('%d,%d,%d',hexdec(substr(ltrim($cc,"#"),0,2)),hexdec(substr(ltrim($cc,"#"),2,2)),hexdec(substr(ltrim($cc,"#"),4,2))).',.13);padding:3px 9px;border-radius:8px;">'.e($r['canal']).'</span></td>'
              .'<td style="padding:12px 12px;font-size:12.5px;color:var(--text2);">'.e($r['segmento']).'</td>'
              .'<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'.$ec.';background:rgba('.sprintf('%d,%d,%d',hexdec(substr(ltrim($ec,"#"),0,2)),hexdec(substr(ltrim($ec,"#"),2,2)),hexdec(substr(ltrim($ec,"#"),4,2))).',.13);padding:4px 10px;border-radius:8px;">'.e($r['estado']).'</span></td>'
              .'<td style="padding:12px 12px;text-align:right;font-weight:700;font-size:13px;color:var(--text);">'.number_format((int)$r['alcance']).'</td>'
              .'<td style="padding:12px 18px;"><div style="display:flex;justify-content:center;gap:6px;">'
              .  ($r['estado']!=='Enviada'?'<button type="button" class="cmp-enviar" data-id="'.(int)$r['id'].'" data-n="'.e($r['nombre']).'" title="Enviar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(16,185,129,.12);color:#10B981;cursor:pointer;font-size:13px;"><i class="bi bi-send"></i></button>':'')
              .  '<button type="button" class="cmp-editar" data-id="'.(int)$r['id'].'" title="Editar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(59,130,246,.12);color:#3B82F6;cursor:pointer;font-size:13px;"><i class="bi bi-pencil"></i></button>'
              .  '<button type="button" class="cmp-eliminar" data-id="'.(int)$r['id'].'" data-n="'.e($r['nombre']).'" title="Eliminar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(239,68,68,.12);color:#EF4444;cursor:pointer;font-size:13px;"><i class="bi bi-trash3"></i></button>'
              .'</div></td></tr>';
        }
        return $h;
    }
}

if (!function_exists('mkt_guardar_campana')) {
    function mkt_guardar_campana(array $d): int
    {
        $id=(int)($d['id'] ?? 0);
        $nombre=limpiar($d['nombre'] ?? ''); if($nombre==='') throw new InvalidArgumentException('El nombre de la campaña es obligatorio.');
        $canal=limpiar($d['canal'] ?? 'WhatsApp'); if(!in_array($canal,['WhatsApp','Email','SMS','Redes'],true)) $canal='WhatsApp';
        $seg=limpiar($d['segmento'] ?? 'Todos'); if(!in_array($seg,['Todos','Con deuda','Frecuentes','Inactivos'],true)) $seg='Todos';
        $msg=limpiar($d['mensaje'] ?? '');
        $fenvio=limpiar($d['fecha_envio'] ?? '') ?: null;
        $alcance=mkt_alcance($seg);
        $estado=limpiar($d['estado'] ?? 'Borrador'); if(!in_array($estado,['Borrador','Programada','Enviada'],true)) $estado='Borrador';

        if($id>0){
            db_ejecutar("UPDATE campanas SET nombre=?,canal=?,segmento=?,mensaje=?,fecha_envio=?,alcance=?,estado=? WHERE id=?",[$nombre,$canal,$seg,$msg,$fenvio,$alcance,$estado,$id]);
            registrar_bitacora('Editó campaña','marketing',$nombre); return $id;
        }
        $id=(int) db_ejecutar("INSERT INTO campanas (nombre,canal,segmento,mensaje,fecha_envio,alcance,estado) VALUES (?,?,?,?,?,?,?)",[$nombre,$canal,$seg,$msg,$fenvio,$alcance,$estado]);
        registrar_bitacora('Creó campaña','marketing',$nombre); return $id;
    }
}

/* ---------------- CUPONES ---------------- */
if (!function_exists('mkt_cupones_render')) {
    function mkt_cupones_render(array $rows): string
    {
        if(empty($rows)) return '<tr><td colspan="6" style="padding:30px;text-align:center;color:var(--text2);font-size:13px;">No hay cupones. Crea el primero.</td></tr>';
        $h='';
        foreach($rows as $r){
            $desc=$r['es_porcentaje'] ? (rtrim(rtrim(number_format($r['descuento'],2),'0'),'.').'%') : rd($r['descuento']);
            $vig=($r['vigencia_inicio']?fecha($r['vigencia_inicio']):'—').' a '.($r['vigencia_fin']?fecha($r['vigencia_fin']):'—');
            $venc=$r['vigencia_fin'] && $r['vigencia_fin']<date('Y-m-d');
            $estado=$venc?'vencido':$r['estado'];
            $ec=$estado==='activo'?'#10B981':($estado==='vencido'?'#EF4444':'#6B7280');
            $h.='<tr style="border-top:1px solid var(--border);">'
              .'<td style="padding:12px 18px;font-family:monospace;font-weight:800;font-size:12.5px;color:#8B5CF6;">'.e($r['codigo']).'</td>'
              .'<td style="padding:12px 12px;font-size:13px;color:var(--text);">'.e($r['descripcion'] ?: '—').'</td>'
              .'<td style="padding:12px 12px;text-align:right;font-weight:800;font-size:13px;color:#0DCAA8;">'.e($desc).'</td>'
              .'<td style="padding:12px 12px;font-size:12px;color:var(--text2);">'.e($vig).'</td>'
              .'<td style="padding:12px 12px;text-align:center;font-size:12.5px;color:var(--text2);">'.(int)$r['usos'].($r['usos_max']>0?(' / '.(int)$r['usos_max']):'').'</td>'
              .'<td style="padding:12px 18px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'.$ec.';background:rgba('.sprintf('%d,%d,%d',hexdec(substr(ltrim($ec,"#"),0,2)),hexdec(substr(ltrim($ec,"#"),2,2)),hexdec(substr(ltrim($ec,"#"),4,2))).',.13);padding:4px 10px;border-radius:8px;text-transform:capitalize;">'.e($estado).'</span> '
              .  '<button type="button" class="cup-editar" data-id="'.(int)$r['id'].'" title="Editar" style="margin-left:4px;width:28px;height:28px;border:none;border-radius:7px;background:rgba(59,130,246,.12);color:#3B82F6;cursor:pointer;font-size:12px;"><i class="bi bi-pencil"></i></button>'
              .  '<button type="button" class="cup-eliminar" data-id="'.(int)$r['id'].'" data-n="'.e($r['codigo']).'" title="Eliminar" style="width:28px;height:28px;border:none;border-radius:7px;background:rgba(239,68,68,.12);color:#EF4444;cursor:pointer;font-size:12px;"><i class="bi bi-trash3"></i></button></td></tr>';
        }
        return $h;
    }
}

if (!function_exists('mkt_guardar_cupon')) {
    function mkt_guardar_cupon(array $d): int
    {
        $id=(int)($d['id'] ?? 0);
        $codigo=strtoupper(limpiar($d['codigo'] ?? '')); if($codigo==='') throw new InvalidArgumentException('El código del cupón es obligatorio.');
        $dup=db_uno("SELECT id FROM cupones WHERE codigo=? AND id<>?",[$codigo,$id]);
        if($dup) throw new InvalidArgumentException('Ya existe un cupón con el código '.$codigo.'.');
        $campos=[
            'codigo'=>$codigo,'descripcion'=>limpiar($d['descripcion'] ?? ''),
            'descuento'=>a_numero($d['descuento'] ?? 0),'es_porcentaje'=>(!empty($d['es_porcentaje']) && $d['es_porcentaje']!=='0')?1:0,
            'vigencia_inicio'=>(limpiar($d['vigencia_inicio'] ?? '') ?: null),'vigencia_fin'=>(limpiar($d['vigencia_fin'] ?? '') ?: null),
            'usos_max'=>a_entero($d['usos_max'] ?? 0),
            'estado'=>(strtolower($d['estado'] ?? 'activo')==='inactivo')?'inactivo':'activo',
        ];
        if($id>0){
            $sets=[];$vals=[]; foreach($campos as $c=>$v){ $sets[]="`$c`=?"; $vals[]=$v; } $vals[]=$id;
            db_ejecutar("UPDATE cupones SET ".implode(',',$sets)." WHERE id=?",$vals);
            registrar_bitacora('Editó cupón','marketing',$codigo); return $id;
        }
        $ph=implode(',',array_fill(0,count($campos),'?')); $cols='`'.implode('`,`',array_keys($campos)).'`';
        $id=(int) db_ejecutar("INSERT INTO cupones ($cols) VALUES ($ph)",array_values($campos));
        registrar_bitacora('Creó cupón','marketing',$codigo); return $id;
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_MARKETING_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('marketing', 'ver');

    $accion = post('accion', get('accion', 'kpis'));

    switch ($accion) {
        case 'kpis':
            json_ok(['kpis'=>mkt_kpis()],'KPIs');
            break;
        case 'listar_campanas':
            $q=post('q',get('q','')); $like="%$q%";
            $rows=db_todo("SELECT * FROM campanas WHERE nombre LIKE ? ORDER BY id DESC",[$like]);
            json_ok(['html'=>mkt_campanas_render($rows),'kpis'=>mkt_kpis()],'Campañas');
            break;
        case 'obtener_campana':
            $c=db_uno("SELECT * FROM campanas WHERE id=?",[a_entero(post('id',0))]); if(!$c) json_error('No encontrada.',404);
            json_ok($c,'Campaña');
            break;
        case 'guardar_campana':
            $id=a_entero(post('id',0)); requerir_permiso('marketing',$id>0?'editar':'crear');
            try { mkt_guardar_campana($_POST); json_ok([],'Campaña guardada.'); }
            catch (InvalidArgumentException $e){ json_error($e->getMessage(),422); }
            catch (Throwable $e){ json_error('No se pudo guardar: '.(APP_DEBUG?$e->getMessage():'error'),500); }
            break;
        case 'enviar_campana':
            requerir_permiso('marketing','editar');
            $id=a_entero(post('id',0));
            $c=db_uno("SELECT * FROM campanas WHERE id=?",[$id]); if(!$c) json_error('No encontrada.',404);
            db_ejecutar("UPDATE campanas SET estado='Enviada', fecha_envio=COALESCE(fecha_envio,?) WHERE id=?",[hoy(),$id]);
            registrar_bitacora('Envió campaña','marketing',$c['nombre']);
            json_ok([],'Campaña marcada como enviada a '.(int)$c['alcance'].' clientes. (El envío real se conecta como integración.)');
            break;
        case 'eliminar_campana':
            requerir_permiso('marketing','eliminar');
            $c=db_uno("SELECT nombre FROM campanas WHERE id=?",[a_entero(post('id',0))]);
            db_ejecutar("DELETE FROM campanas WHERE id=?",[a_entero(post('id',0))]);
            registrar_bitacora('Eliminó campaña','marketing',$c['nombre'] ?? '');
            json_ok([],'Campaña eliminada.');
            break;

        case 'listar_cupones':
            $q=post('q',get('q','')); $like="%$q%";
            $rows=db_todo("SELECT * FROM cupones WHERE codigo LIKE ? OR descripcion LIKE ? ORDER BY id DESC",[$like,$like]);
            json_ok(['html'=>mkt_cupones_render($rows)],'Cupones');
            break;
        case 'obtener_cupon':
            $c=db_uno("SELECT * FROM cupones WHERE id=?",[a_entero(post('id',0))]); if(!$c) json_error('No encontrado.',404);
            json_ok($c,'Cupón');
            break;
        case 'guardar_cupon':
            $id=a_entero(post('id',0)); requerir_permiso('marketing',$id>0?'editar':'crear');
            try { mkt_guardar_cupon($_POST); json_ok([],'Cupón guardado.'); }
            catch (InvalidArgumentException $e){ json_error($e->getMessage(),422); }
            catch (Throwable $e){ json_error('No se pudo guardar: '.(APP_DEBUG?$e->getMessage():'error'),500); }
            break;
        case 'eliminar_cupon':
            requerir_permiso('marketing','eliminar');
            $c=db_uno("SELECT codigo FROM cupones WHERE id=?",[a_entero(post('id',0))]);
            db_ejecutar("DELETE FROM cupones WHERE id=?",[a_entero(post('id',0))]);
            registrar_bitacora('Eliminó cupón','marketing',$c['codigo'] ?? '');
            json_ok([],'Cupón eliminado.');
            break;

        default:
            json_error('Acción no reconocida.',400);
    }
}
