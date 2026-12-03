<?php
/**
 * =====================================================================
 *  SERVINET · ajax/reparaciones.php
 *  Servicio técnico: órdenes de reparación con cambio de estado y
 *  línea de tiempo (historial), técnicos e impresión de la orden.
 * ---------------------------------------------------------------------
 *  Acciones: listar | obtener | guardar | estado | ticket | listas
 *  Librería: definir SVN_REPARACIONES_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (!function_exists('rep_icono_equipo')) {
    function rep_icono_equipo(?string $t): array
    {
        $m=['Televisor'=>['bi-tv','#3B82F6','rgba(59,130,246,.13)'],'Laptop'=>['bi-laptop','#8B5CF6','rgba(139,92,246,.13)'],
            'Monitor'=>['bi-display','#3B82F6','rgba(59,130,246,.13)'],'Tablet'=>['bi-tablet','#F59E0B','rgba(245,158,11,.13)'],
            'Celular'=>['bi-phone','#0DCAA8','rgba(13,202,168,.13)'],'Audio'=>['bi-speaker','#10B981','rgba(16,185,129,.13)'],
            'Consola'=>['bi-controller','#8B5CF6','rgba(139,92,246,.13)']];
        return $m[$t] ?? ['bi-box-seam','#6B7280','rgba(107,114,128,.13)'];
    }
}
if (!function_exists('rep_estado_estilo')) {
    function rep_estado_estilo(string $e): array
    {
        $m=['Recibido'=>'#64748B','En diagnóstico'=>'#3B82F6','En reparación'=>'#8B5CF6',
            'Esperando repuestos'=>'#F59E0B','Reparado'=>'#10B981','Entregado'=>'#0DCAA8','Cancelado'=>'#EF4444'];
        $col=$m[$e] ?? '#64748B';
        $rgb=sprintf('%d,%d,%d',hexdec(substr(ltrim($col,'#'),0,2)),hexdec(substr(ltrim($col,'#'),2,2)),hexdec(substr(ltrim($col,'#'),4,2)));
        return [$col, "rgba($rgb,.14)"];
    }
}

if (!function_exists('rep_kpis')) {
    function rep_kpis(): array
    {
        return [
            'recibidos' => (int) db_valor("SELECT COUNT(*) FROM reparaciones WHERE DATE(fecha_ingreso)=CURDATE()"),
            'reparando' => (int) db_valor("SELECT COUNT(*) FROM reparaciones WHERE estado IN ('En diagnóstico','En reparación','Esperando repuestos')"),
            'listos'    => (int) db_valor("SELECT COUNT(*) FROM reparaciones WHERE estado='Reparado'"),
            'entregados'=> (int) db_valor("SELECT COUNT(*) FROM reparaciones WHERE estado='Entregado' AND YEARWEEK(fecha_entrega,1)=YEARWEEK(CURDATE(),1)"),
        ];
    }
}

if (!function_exists('rep_listas')) {
    function rep_listas(): array
    {
        return [
            'tecnicos' => db_todo("SELECT id, nombre FROM empleados WHERE cargo='Técnico' AND estatus='activo' ORDER BY nombre"),
            'clientes' => db_todo("SELECT id, nombre, telefono, celular, rnc_cedula, email, direccion FROM clientes WHERE estatus='activo' ORDER BY nombre LIMIT 300"),
        ];
    }
}

if (!function_exists('rep_where')) {
    function rep_where(string $q, string $estado, string $tecnico, array &$params): string
    {
        $cond=['1=1'];
        if ($q!==''){ $cond[]="(r.orden LIKE ? OR r.cliente_nombre LIKE ? OR r.marca LIKE ? OR r.modelo LIKE ? OR r.serie LIKE ? OR r.equipo_tipo LIKE ?)"; $like="%$q%"; array_push($params,$like,$like,$like,$like,$like,$like); }
        if ($estado!=='' && $estado!=='Todos'){ $cond[]="r.estado = ?"; $params[]=$estado; }
        if ($tecnico!=='' && $tecnico!=='Todos' && $tecnico!=='0'){ $cond[]="r.tecnico_id = ?"; $params[]=(int)$tecnico; }
        return implode(' AND ',$cond);
    }
}

if (!function_exists('rep_listar')) {
    function rep_listar(string $q='', string $estado='Todos', string $tecnico='Todos', int $pagina=1, int $porPagina=10): array
    {
        $params=[]; $where=rep_where($q,$estado,$tecnico,$params);
        $total=(int) db_valor("SELECT COUNT(*) FROM reparaciones r WHERE $where",$params);
        $pagina=max(1,$pagina); $off=($pagina-1)*$porPagina;
        $rows=db_todo("SELECT r.*, e.nombre AS tecnico FROM reparaciones r LEFT JOIN empleados e ON e.id=r.tecnico_id WHERE $where ORDER BY r.fecha_ingreso DESC, r.id DESC LIMIT $porPagina OFFSET $off",$params);
        return [$rows,$total];
    }
}

if (!function_exists('rep_render_filas')) {
    function rep_render_filas(array $rows): string
    {
        if (empty($rows)) return '<tr><td colspan="10" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No hay reparaciones.</td></tr>';
        $h='';
        foreach ($rows as $r) {
            list($icon,$color,$tint)=rep_icono_equipo($r['equipo_tipo']);
            list($eCol,$eBg)=rep_estado_estilo($r['estado']);
            $h.='<tr style="border-top:1px solid var(--border);">'
              . '<td style="padding:12px 16px;font-weight:800;font-size:12.5px;color:#0DCAA8;">'.e($r['orden']).'</td>'
              . '<td style="padding:12px 12px;font-size:13px;font-weight:600;color:var(--text);">'.e($r['cliente_nombre'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;"><div style="display:flex;align-items:center;gap:10px;"><div style="width:36px;height:36px;border-radius:10px;background:'.$tint.';color:'.$color.';display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0;"><i class="bi '.$icon.'"></i></div><div><div style="font-weight:700;font-size:13px;color:var(--text);">'.e($r['equipo_tipo']).'</div><div style="font-size:11.5px;color:var(--text2);">'.e(trim(($r['marca'] ?? '').' '.($r['modelo'] ?? '')) ?: '—').'</div></div></div></td>'
              . '<td style="padding:12px 12px;font-size:12px;font-family:monospace;color:var(--text2);">'.e($r['serie'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;font-size:12.5px;color:var(--text2);max-width:160px;">'.e($r['problema'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;font-size:12.5px;color:var(--text);font-weight:600;">'.e($r['tecnico'] ?: 'Sin asignar').'</td>'
              . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'.$eCol.';background:'.$eBg.';padding:4px 11px;border-radius:8px;">'.e($r['estado']).'</span></td>'
              . '<td style="padding:12px 12px;font-size:12.5px;color:var(--text2);">'.e(fecha($r['fecha_ingreso'])).'</td>'
              . '<td style="padding:12px 12px;font-size:12.5px;color:var(--text2);">'.e($r['fecha_entrega'] ? fecha($r['fecha_entrega']) : '—').'</td>'
              . '<td style="padding:12px 16px;"><div style="display:flex;align-items:center;justify-content:center;gap:6px;">'
              .   '<button type="button" class="rep-ver" data-id="'.(int)$r['id'].'" title="Ver detalle" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(13,202,168,.12);color:#0DCAA8;cursor:pointer;font-size:14px;"><i class="bi bi-eye"></i></button>'
              .   '<button type="button" class="rep-editar" data-id="'.(int)$r['id'].'" title="Editar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(59,130,246,.12);color:#3B82F6;cursor:pointer;font-size:13px;"><i class="bi bi-pencil"></i></button>'
              .   '<button type="button" class="rep-estado" data-id="'.(int)$r['id'].'" data-estado="'.e($r['estado']).'" title="Cambiar estado" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(139,92,246,.12);color:#8B5CF6;cursor:pointer;font-size:13px;"><i class="bi bi-arrow-repeat"></i></button>'
              .   '<button type="button" class="rep-imprimir" data-id="'.(int)$r['id'].'" title="Imprimir orden" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(107,114,128,.12);color:#6B7280;cursor:pointer;font-size:13px;"><i class="bi bi-printer"></i></button>'
              . '</div></td></tr>';
        }
        return $h;
    }
}

if (!function_exists('rep_obtener')) {
    function rep_obtener(int $id): ?array
    {
        $r = db_uno("SELECT r.*, e.nombre AS tecnico FROM reparaciones r LEFT JOIN empleados e ON e.id=r.tecnico_id WHERE r.id=?", [$id]);
        if (!$r) return null;
        $r['historial'] = db_todo("SELECT h.*, u.nombre AS usuario FROM reparacion_historial h LEFT JOIN usuarios u ON u.id=h.usuario_id WHERE h.reparacion_id=? ORDER BY h.fecha ASC, h.id ASC", [$id]);
        return $r;
    }
}

if (!function_exists('rep_proxima_orden')) {
    function rep_proxima_orden(): string
    {
        $max=(int) db_valor("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(orden,'-',-1) AS UNSIGNED)),0) FROM reparaciones WHERE orden LIKE 'REP-%'");
        return 'REP-' . str_pad((string)($max+1), 4, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('rep_guardar')) {
    function rep_guardar(array $d): int
    {
        $id = (int)($d['id'] ?? 0);
        $clienteId = a_entero($d['cliente_id'] ?? 0);
        $clienteNombre = limpiar($d['cliente_nombre'] ?? '');
        if ($clienteId>0){ $c=db_uno("SELECT nombre FROM clientes WHERE id=?",[$clienteId]); if($c && $clienteNombre==='') $clienteNombre=$c['nombre']; }
        if ($clienteNombre==='') throw new InvalidArgumentException('Indica el nombre del cliente.');

        $estado = limpiar($d['estado'] ?? 'Recibido');
        $estadosOk=['Recibido','En diagnóstico','En reparación','Esperando repuestos','Reparado','Entregado','Cancelado'];
        if (!in_array($estado,$estadosOk,true)) $estado='Recibido';
        $prioridad = limpiar($d['prioridad'] ?? 'Normal');
        if (!in_array($prioridad,['Baja','Normal','Alta','Urgente'],true)) $prioridad='Normal';
        $equipoTipo = limpiar($d['equipo_tipo'] ?? 'Otro');
        if (!in_array($equipoTipo,['Televisor','Laptop','Monitor','Tablet','Celular','Audio','Consola','Otro'],true)) $equipoTipo='Otro';

        $campos = [
            'cliente_id'          => ($clienteId ?: null),
            'cliente_nombre'      => $clienteNombre,
            'cliente_telefono'    => limpiar($d['cliente_telefono'] ?? ''),
            'equipo_tipo'         => $equipoTipo,
            'marca'               => limpiar($d['marca'] ?? ''),
            'modelo'              => limpiar($d['modelo'] ?? ''),
            'serie'               => limpiar($d['serie'] ?? ''),
            'color'               => limpiar($d['color'] ?? ''),
            'accesorios'          => limpiar($d['accesorios'] ?? ''),
            'problema'            => limpiar($d['problema'] ?? ''),
            'descripcion_tecnica' => limpiar($d['descripcion_tecnica'] ?? ''),
            'observaciones'       => limpiar($d['observaciones'] ?? ''),
            'tecnico_id'          => (a_entero($d['tecnico_id'] ?? 0) ?: null),
            'prioridad'           => $prioridad,
            'ubicacion'           => limpiar($d['ubicacion'] ?? ''),
            'costo_estimado'      => a_numero($d['costo_estimado'] ?? 0),
            'estado'              => $estado,
            'fecha_estimada'      => (limpiar($d['fecha_estimada'] ?? '') ?: null),
        ];

        $pdo=db(); $pdo->beginTransaction();
        try {
            if ($id>0) {
                $estadoAnterior = db_valor("SELECT estado FROM reparaciones WHERE id=?", [$id]);
                $sets=[]; $vals=[];
                foreach ($campos as $c=>$v){ $sets[]="`$c`=?"; $vals[]=$v; }
                $vals[]=$id;
                db_ejecutar("UPDATE reparaciones SET ".implode(',',$sets)." WHERE id=?", $vals);
                if ($estadoAnterior !== $estado) {
                    db_ejecutar("INSERT INTO reparacion_historial (reparacion_id,estado,nota,usuario_id) VALUES (?,?,?,?)",[$id,$estado,'Actualización de la orden',(usuario_id()?:null)]);
                    if ($estado==='Entregado') db_ejecutar("UPDATE reparaciones SET fecha_entrega=? WHERE id=?",[ahora(),$id]);
                }
                registrar_bitacora('Editó reparación','reparaciones',$clienteNombre);
            } else {
                $orden=rep_proxima_orden();
                $campos = array_merge(['orden'=>$orden,'equipo_codigo'=>$orden], $campos);
                $ph=implode(',',array_fill(0,count($campos),'?'));
                $cols='`'.implode('`,`',array_keys($campos)).'`';
                $id=(int) db_ejecutar("INSERT INTO reparaciones ($cols) VALUES ($ph)", array_values($campos));
                db_ejecutar("INSERT INTO reparacion_historial (reparacion_id,estado,nota,usuario_id) VALUES (?,?,?,?)",[$id,$estado,'Equipo recibido',(usuario_id()?:null)]);
                registrar_bitacora('Creó reparación','reparaciones',$orden.' · '.$clienteNombre);
            }
            $pdo->commit();
            return $id;
        } catch (Throwable $e){ $pdo->rollBack(); throw $e; }
    }
}

if (!function_exists('rep_cambiar_estado')) {
    function rep_cambiar_estado(int $id, string $estado, string $nota): void
    {
        $estadosOk=['Recibido','En diagnóstico','En reparación','Esperando repuestos','Reparado','Entregado','Cancelado'];
        if (!in_array($estado,$estadosOk,true)) throw new InvalidArgumentException('Estado no válido.');
        $r = db_uno("SELECT orden, estado FROM reparaciones WHERE id=?", [$id]);
        if (!$r) throw new RuntimeException('La orden no existe.');
        $pdo=db(); $pdo->beginTransaction();
        try {
            $entrega = ($estado==='Entregado') ? ahora() : null;
            if ($estado==='Entregado') db_ejecutar("UPDATE reparaciones SET estado=?, fecha_entrega=? WHERE id=?",[$estado,$entrega,$id]);
            else db_ejecutar("UPDATE reparaciones SET estado=? WHERE id=?",[$estado,$id]);
            db_ejecutar("INSERT INTO reparacion_historial (reparacion_id,estado,nota,usuario_id) VALUES (?,?,?,?)",[$id,$estado,($nota ?: 'Cambio de estado'),(usuario_id()?:null)]);
            $pdo->commit();
            registrar_bitacora('Cambió estado de reparación','reparaciones',$r['orden'].' → '.$estado);
        } catch (Throwable $e){ $pdo->rollBack(); throw $e; }
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_REPARACIONES_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('reparaciones', 'ver');

    $accion = post('accion', get('accion', 'listar'));

    switch ($accion) {
        case 'listar':
            $pag=max(1,a_entero(post('pagina',get('pagina',1))));
            list($rows,$total)=rep_listar(post('q',get('q','')),post('estado',get('estado','Todos')),post('tecnico',get('tecnico','Todos')),$pag,10);
            $paginas=max(1,(int)ceil($total/10)); $desde=$total?(($pag-1)*10+1):0; $hasta=min($pag*10,$total);
            json_ok(['html'=>rep_render_filas($rows),'kpis'=>rep_kpis(),'pagina'=>$pag,'paginas'=>$paginas,'rangeText'=>$total?"Mostrando {$desde}-{$hasta} de $total órdenes":'Sin resultados'],'Reparaciones');
            break;

        case 'listas':
            json_ok(rep_listas(),'Listas');
            break;

        case 'obtener':
            $r=rep_obtener(a_entero(post('id',get('id',0)))); if(!$r) json_error('No encontrada.',404);
            json_ok($r,'Reparación');
            break;

        case 'guardar':
            $id=a_entero(post('id',0));
            requerir_permiso('reparaciones', $id>0?'editar':'crear');
            try { $nid=rep_guardar($_POST); json_ok(['id'=>$nid],$id>0?'Reparación actualizada.':'Reparación registrada.'); }
            catch (InvalidArgumentException $e){ json_error($e->getMessage(),422); }
            catch (Throwable $e){ json_error('No se pudo guardar: '.(APP_DEBUG?$e->getMessage():'error'),500); }
            break;

        case 'estado':
            requerir_permiso('reparaciones','editar');
            try { rep_cambiar_estado(a_entero(post('id',0)), limpiar(post('estado','')), limpiar(post('nota',''))); json_ok([],'Estado actualizado.'); }
            catch (Throwable $e){ json_error($e->getMessage(),409); }
            break;

        case 'ticket':
            $r=rep_obtener(a_entero(post('id',get('id',0)))); if(!$r) json_error('No encontrada.',404);
            $r['empresa']=empresa(); json_ok($r,'Orden');
            break;

        default:
            json_error('Acción no reconocida.',400);
    }
}
