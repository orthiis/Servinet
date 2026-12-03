<?php
/**
 * =====================================================================
 *  SERVINET · ajax/empleados.php
 *  CRUD de empleados con datos personales, laborales, bancarios y
 *  acceso al sistema (vinculado a la tabla `usuarios`).
 * ---------------------------------------------------------------------
 *  Acciones: listar | obtener | guardar | eliminar | listas
 *  Librería: definir SVN_EMPLEADOS_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (!function_exists('emp_iniciales')) {
    function emp_iniciales(string $n): string {
        $p=preg_split('/\s+/',trim($n)); $i=mb_strtoupper(mb_substr($p[0]??'E',0,1)); if(count($p)>1)$i.=mb_strtoupper(mb_substr(end($p),0,1)); return $i?:'E';
    }
}
if (!function_exists('emp_color')) {
    function emp_color(string $s): string {
        $c=['linear-gradient(135deg,#3B82F6,#60A5FA)','linear-gradient(135deg,#0DCAA8,#00B894)','linear-gradient(135deg,#8B5CF6,#6366F1)','linear-gradient(135deg,#F59E0B,#FBBF24)','linear-gradient(135deg,#EF4444,#F87171)','linear-gradient(135deg,#10B981,#34D399)'];
        return $c[abs(crc32($s))%count($c)];
    }
}

if (!function_exists('emp_kpis')) {
    function emp_kpis(): array
    {
        return [
            'total'    => (int) db_valor("SELECT COUNT(*) FROM empleados"),
            'activos'  => (int) db_valor("SELECT COUNT(*) FROM empleados WHERE estatus='activo'"),
            'nomina'   => (float) db_valor("SELECT COALESCE(SUM(sueldo_base),0) FROM empleados WHERE estatus='activo'"),
            'cumple'   => (int) db_valor("SELECT COUNT(*) FROM empleados WHERE fecha_nacimiento IS NOT NULL AND MONTH(fecha_nacimiento)=MONTH(CURDATE())"),
        ];
    }
}

if (!function_exists('emp_where')) {
    function emp_where(string $q, string $cargo, string $estatus, array &$params): string
    {
        $cond=['1=1'];
        if($q!==''){ $cond[]="(nombre LIKE ? OR codigo LIKE ? OR cedula LIKE ? OR email LIKE ?)"; $like="%$q%"; array_push($params,$like,$like,$like,$like); }
        if($cargo!=='' && $cargo!=='Todos'){ $cond[]="cargo = ?"; $params[]=$cargo; }
        if($estatus!=='' && $estatus!=='Todos'){ $cond[]="estatus = ?"; $params[]=strtolower($estatus); }
        return implode(' AND ',$cond);
    }
}

if (!function_exists('emp_listar')) {
    function emp_listar(string $q='', string $cargo='Todos', string $estatus='Todos', int $pagina=1, int $porPagina=10): array
    {
        $params=[]; $where=emp_where($q,$cargo,$estatus,$params);
        $total=(int) db_valor("SELECT COUNT(*) FROM empleados WHERE $where",$params);
        $pagina=max(1,$pagina); $off=($pagina-1)*$porPagina;
        $rows=db_todo("SELECT * FROM empleados WHERE $where ORDER BY nombre ASC LIMIT $porPagina OFFSET $off",$params);
        return [$rows,$total];
    }
}

if (!function_exists('emp_render_filas')) {
    function emp_render_filas(array $rows): string
    {
        if(empty($rows)) return '<tr><td colspan="7" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No hay empleados registrados.</td></tr>';
        $h='';
        foreach($rows as $r){
            $act=$r['estatus']==='activo';
            $h.='<tr style="border-top:1px solid var(--border);">'
              . '<td style="padding:12px 16px;font-weight:800;font-size:12.5px;color:#0DCAA8;">'.e($r['codigo']).'</td>'
              . '<td style="padding:12px 12px;"><div style="display:flex;align-items:center;gap:11px;"><div style="width:38px;height:38px;border-radius:50%;background:'.emp_color($r['codigo'].$r['nombre']).';color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;">'.e(emp_iniciales($r['nombre'])).'</div><div><div style="font-weight:700;font-size:13px;color:var(--text);">'.e($r['nombre']).'</div><div style="font-size:11.5px;color:var(--text2);">'.e($r['email'] ?: $r['telefono'] ?: '').'</div></div></div></td>'
              . '<td style="padding:12px 12px;"><span style="font-size:11px;font-weight:700;color:#3B82F6;background:rgba(59,130,246,.12);padding:3px 9px;border-radius:8px;">'.e($r['cargo']).'</span></td>'
              . '<td style="padding:12px 12px;font-size:12.5px;color:var(--text2);">'.e($r['fecha_ingreso'] ? fecha($r['fecha_ingreso']) : '—').'</td>'
              . '<td style="padding:12px 12px;text-align:right;font-weight:800;font-size:13px;color:var(--text);">'.e(rd($r['sueldo_base'])).'</td>'
              . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'.($act?'#10B981':'#6B7280').';background:rgba('.($act?'16,185,129':'107,114,128').',.13);padding:4px 11px;border-radius:8px;">'.($act?'Activo':'Inactivo').'</span></td>'
              . '<td style="padding:12px 16px;"><div style="display:flex;align-items:center;justify-content:center;gap:6px;">'
              .   '<button type="button" class="emp-editar" data-id="'.(int)$r['id'].'" title="Editar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(59,130,246,.12);color:#3B82F6;cursor:pointer;font-size:13px;"><i class="bi bi-pencil"></i></button>'
              .   '<button type="button" class="emp-eliminar" data-id="'.(int)$r['id'].'" data-n="'.e($r['nombre']).'" title="Eliminar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(239,68,68,.12);color:#EF4444;cursor:pointer;font-size:13px;"><i class="bi bi-trash3"></i></button>'
              . '</div></td></tr>';
        }
        return $h;
    }
}

if (!function_exists('emp_obtener')) {
    function emp_obtener(int $id): ?array
    {
        $e=db_uno("SELECT * FROM empleados WHERE id=?",[$id]);
        if(!$e) return null;
        $u=db_uno("SELECT usuario, rol_id FROM usuarios WHERE empleado_id=? LIMIT 1",[$id]);
        $e['acceso_usuario']=$u['usuario'] ?? '';
        $e['acceso_rol']=$u['rol_id'] ?? '';
        return $e;
    }
}

if (!function_exists('emp_proximo_codigo')) {
    function emp_proximo_codigo(): string
    {
        $max=(int) db_valor("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(codigo,'-',-1) AS UNSIGNED)),0) FROM empleados WHERE codigo LIKE 'EMP-%'");
        return generar_codigo('EMP',$max+1);
    }
}

if (!function_exists('emp_guardar')) {
    function emp_guardar(array $d): int
    {
        $id=(int)($d['id'] ?? 0);
        $nombre=limpiar($d['nombre'] ?? '');
        if($nombre==='') throw new InvalidArgumentException('El nombre del empleado es obligatorio.');
        $cargo=limpiar($d['cargo'] ?? 'Vendedor');
        if(!in_array($cargo,['Administrador','Gerente','Técnico','Vendedor','Cajero'],true)) $cargo='Vendedor';

        $campos=[
            'nombre'=>$nombre,'cedula'=>limpiar($d['cedula'] ?? ''),
            'fecha_nacimiento'=>(limpiar($d['fecha_nacimiento'] ?? '') ?: null),
            'direccion'=>limpiar($d['direccion'] ?? ''),'telefono'=>limpiar($d['telefono'] ?? ''),'celular'=>limpiar($d['celular'] ?? ''),
            'email'=>limpiar($d['email'] ?? ''),'cargo'=>$cargo,
            'fecha_ingreso'=>(limpiar($d['fecha_ingreso'] ?? '') ?: null),
            'tipo_contrato'=>limpiar($d['tipo_contrato'] ?? ''),'sueldo_base'=>a_numero($d['sueldo_base'] ?? 0),
            'comision_pct'=>a_numero($d['comision_pct'] ?? 0),'horario'=>limpiar($d['horario'] ?? ''),
            'banco'=>limpiar($d['banco'] ?? ''),'tipo_cuenta'=>limpiar($d['tipo_cuenta'] ?? ''),'numero_cuenta'=>limpiar($d['numero_cuenta'] ?? ''),
            'estatus'=>(strtolower($d['estatus'] ?? 'activo')==='inactivo')?'inactivo':'activo',
        ];

        $pdo=db(); $pdo->beginTransaction();
        try {
            if($id>0){
                $sets=[];$vals=[]; foreach($campos as $c=>$v){ $sets[]="`$c`=?"; $vals[]=$v; } $vals[]=$id;
                db_ejecutar("UPDATE empleados SET ".implode(',',$sets)." WHERE id=?",$vals);
                registrar_bitacora('Editó empleado','empleados',$nombre);
            } else {
                $campos=array_merge(['codigo'=>emp_proximo_codigo()],$campos);
                $ph=implode(',',array_fill(0,count($campos),'?')); $cols='`'.implode('`,`',array_keys($campos)).'`';
                $id=(int) db_ejecutar("INSERT INTO empleados ($cols) VALUES ($ph)",array_values($campos));
                registrar_bitacora('Creó empleado','empleados',$nombre);
            }

            // ---- Acceso al sistema (vínculo con usuarios) ----
            $accUsuario=limpiar($d['acceso_usuario'] ?? '');
            $accRol=a_entero($d['acceso_rol'] ?? 0);
            if($accUsuario!=='' && $accRol>0){
                $existe=db_uno("SELECT id FROM usuarios WHERE empleado_id=? LIMIT 1",[$id]);
                if($existe){
                    db_ejecutar("UPDATE usuarios SET nombre=?, usuario=?, email=?, rol_id=?, estatus=? WHERE id=?",
                        [$nombre,$accUsuario,$campos['email'],$accRol,$campos['estatus'],$existe['id']]);
                } else {
                    // ¿usuario ya en uso por otro?
                    if(db_uno("SELECT id FROM usuarios WHERE usuario=?",[$accUsuario])) throw new InvalidArgumentException('El nombre de usuario "'.$accUsuario.'" ya está en uso.');
                    $hash=password_hash('servinet2026',PASSWORD_DEFAULT);
                    db_ejecutar("INSERT INTO usuarios (nombre,usuario,email,password_hash,rol_id,empleado_id,estatus) VALUES (?,?,?,?,?,?,?)",
                        [$nombre,$accUsuario,$campos['email'],$hash,$accRol,$id,$campos['estatus']]);
                }
            }
            $pdo->commit();
            return $id;
        } catch (Throwable $e){ $pdo->rollBack(); throw $e; }
    }
}

if (!function_exists('emp_eliminar')) {
    function emp_eliminar(int $id): void
    {
        $usado=(int) db_valor("SELECT COUNT(*) FROM nomina_detalle WHERE empleado_id=?",[$id]);
        if($usado>0) throw new RuntimeException('No se puede eliminar: el empleado tiene nómina registrada. Márcalo como inactivo.');
        $e=db_uno("SELECT nombre FROM empleados WHERE id=?",[$id]);
        db_ejecutar("UPDATE usuarios SET empleado_id=NULL, estatus='inactivo' WHERE empleado_id=?",[$id]);
        db_ejecutar("DELETE FROM empleados WHERE id=?",[$id]);
        registrar_bitacora('Eliminó empleado','empleados',$e['nombre'] ?? ('#'.$id));
    }
}

if (!function_exists('emp_listas')) {
    function emp_listas(): array { return ['roles'=>db_todo("SELECT id,nombre FROM roles ORDER BY id")]; }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_EMPLEADOS_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('empleados', 'ver');

    $accion = post('accion', get('accion', 'listar'));

    switch ($accion) {
        case 'listar':
            $pag=max(1,a_entero(post('pagina',get('pagina',1))));
            list($rows,$total)=emp_listar(post('q',get('q','')),post('cargo',get('cargo','Todos')),post('estatus',get('estatus','Todos')),$pag,10);
            $paginas=max(1,(int)ceil($total/10)); $desde=$total?(($pag-1)*10+1):0; $hasta=min($pag*10,$total);
            json_ok(['html'=>emp_render_filas($rows),'kpis'=>emp_kpis(),'pagina'=>$pag,'paginas'=>$paginas,'rangeText'=>$total?"Mostrando {$desde}-{$hasta} de $total empleados":'Sin resultados'],'Empleados');
            break;
        case 'listas':
            json_ok(emp_listas(),'Listas');
            break;
        case 'obtener':
            $e=emp_obtener(a_entero(post('id',get('id',0)))); if(!$e) json_error('No encontrado.',404);
            json_ok($e,'Empleado');
            break;
        case 'guardar':
            $id=a_entero(post('id',0));
            requerir_permiso('empleados', $id>0?'editar':'crear');
            try { $nid=emp_guardar($_POST); json_ok(['id'=>$nid],$id>0?'Empleado actualizado.':'Empleado registrado.'); }
            catch (InvalidArgumentException $e){ json_error($e->getMessage(),422); }
            catch (Throwable $e){ json_error('No se pudo guardar: '.(APP_DEBUG?$e->getMessage():'error'),500); }
            break;
        case 'eliminar':
            requerir_permiso('empleados','eliminar');
            try { emp_eliminar(a_entero(post('id',0))); json_ok([],'Empleado eliminado.'); }
            catch (Throwable $e){ json_error($e->getMessage(),409); }
            break;
        default:
            json_error('Acción no reconocida.',400);
    }
}
