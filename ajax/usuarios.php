<?php
/**
 * =====================================================================
 *  SERVINET · ajax/usuarios.php
 *  Gestión de usuarios (contraseñas cifradas), matriz de roles/permisos
 *  que CONTROLA de verdad el acceso, y bitácora de actividad.
 * ---------------------------------------------------------------------
 *  Acciones: listar | obtener | guardar | eliminar | roles |
 *            permisos | guardar_permisos | bitacora
 *  Librería: definir SVN_USUARIOS_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (!function_exists('usr_iniciales')) {
    function usr_iniciales(string $n): string { $p=preg_split('/\s+/',trim($n)); $i=mb_strtoupper(mb_substr($p[0]??'U',0,1)); if(count($p)>1)$i.=mb_strtoupper(mb_substr(end($p),0,1)); return $i?:'U'; }
}

if (!function_exists('usr_render_filas')) {
    function usr_render_filas(array $rows): string
    {
        if(empty($rows)) return '<tr><td colspan="5" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No hay usuarios.</td></tr>';
        $h=''; $yo=usuario_id();
        foreach($rows as $r){
            $act=$r['estatus']==='activo';
            $h.='<tr style="border-top:1px solid var(--border);">'
              .'<td style="padding:12px 18px;"><div style="display:flex;align-items:center;gap:11px;"><div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;">'.e(usr_iniciales($r['nombre'])).'</div><div><div style="font-weight:700;font-size:13px;color:var(--text);">'.e($r['nombre']).'</div><div style="font-size:11.5px;color:var(--text2);">@'.e($r['usuario']).' · '.e($r['email'] ?: '—').'</div></div></div></td>'
              .'<td style="padding:12px 12px;"><span style="font-size:11px;font-weight:700;color:#3B82F6;background:rgba(59,130,246,.12);padding:3px 9px;border-radius:8px;">'.e($r['rol_nombre'] ?: '—').'</span></td>'
              .'<td style="padding:12px 12px;font-size:12.5px;color:var(--text2);">'.e($r['ultimo_acceso'] ? fecha_hora($r['ultimo_acceso']) : 'Nunca').'</td>'
              .'<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'.($act?'#10B981':'#6B7280').';background:rgba('.($act?'16,185,129':'107,114,128').',.13);padding:4px 11px;border-radius:8px;">'.($act?'Activo':'Inactivo').'</span></td>'
              .'<td style="padding:12px 18px;"><div style="display:flex;justify-content:center;gap:6px;">'
              .  '<button type="button" class="usr-editar" data-id="'.(int)$r['id'].'" title="Editar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(59,130,246,.12);color:#3B82F6;cursor:pointer;font-size:13px;"><i class="bi bi-pencil"></i></button>'
              .  (($r['id']==$yo || $r['id']==1)?'':'<button type="button" class="usr-eliminar" data-id="'.(int)$r['id'].'" data-n="'.e($r['nombre']).'" title="Eliminar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(239,68,68,.12);color:#EF4444;cursor:pointer;font-size:13px;"><i class="bi bi-trash3"></i></button>')
              .'</div></td></tr>';
        }
        return $h;
    }
}

if (!function_exists('usr_listar')) {
    function usr_listar(string $q=''): array
    {
        $like="%$q%";
        return db_todo("SELECT u.*, r.nombre AS rol_nombre FROM usuarios u LEFT JOIN roles r ON r.id=u.rol_id WHERE u.nombre LIKE ? OR u.usuario LIKE ? OR u.email LIKE ? ORDER BY u.nombre",[$like,$like,$like]);
    }
}

if (!function_exists('usr_guardar')) {
    function usr_guardar(array $d): int
    {
        $id=(int)($d['id'] ?? 0);
        $nombre=limpiar($d['nombre'] ?? ''); if($nombre==='') throw new InvalidArgumentException('El nombre es obligatorio.');
        $usuario=limpiar($d['usuario'] ?? ''); if($usuario==='') throw new InvalidArgumentException('El nombre de usuario es obligatorio.');
        $rolId=a_entero($d['rol_id'] ?? 0); if($rolId<=0) throw new InvalidArgumentException('Selecciona un rol.');
        $email=limpiar($d['email'] ?? '');
        $estatus=(strtolower($d['estatus'] ?? 'activo')==='inactivo')?'inactivo':'activo';
        $pass=(string)($d['password'] ?? '');

        $dup=db_uno("SELECT id FROM usuarios WHERE usuario=? AND id<>?",[$usuario,$id]);
        if($dup) throw new InvalidArgumentException('El nombre de usuario "'.$usuario.'" ya está en uso.');

        if($id>0){
            if($pass!==''){
                db_ejecutar("UPDATE usuarios SET nombre=?,usuario=?,email=?,rol_id=?,estatus=?,password_hash=? WHERE id=?",[$nombre,$usuario,$email,$rolId,$estatus,password_hash($pass,PASSWORD_DEFAULT),$id]);
            } else {
                db_ejecutar("UPDATE usuarios SET nombre=?,usuario=?,email=?,rol_id=?,estatus=? WHERE id=?",[$nombre,$usuario,$email,$rolId,$estatus,$id]);
            }
            registrar_bitacora('Editó usuario','usuarios',$usuario); return $id;
        }
        if($pass==='') $pass='servinet2026';
        $id=(int) db_ejecutar("INSERT INTO usuarios (nombre,usuario,email,password_hash,rol_id,estatus) VALUES (?,?,?,?,?,?)",[$nombre,$usuario,$email,password_hash($pass,PASSWORD_DEFAULT),$rolId,$estatus]);
        registrar_bitacora('Creó usuario','usuarios',$usuario); return $id;
    }
}

if (!function_exists('usr_eliminar')) {
    function usr_eliminar(int $id): void
    {
        if($id===1) throw new RuntimeException('No se puede eliminar el administrador principal.');
        if($id===usuario_id()) throw new RuntimeException('No puedes eliminar tu propia cuenta.');
        $u=db_uno("SELECT usuario FROM usuarios WHERE id=?",[$id]);
        db_ejecutar("DELETE FROM usuarios WHERE id=?",[$id]);
        registrar_bitacora('Eliminó usuario','usuarios',$u['usuario'] ?? ('#'.$id));
    }
}

/* ---------------- PERMISOS ---------------- */
if (!function_exists('usr_permisos_matriz')) {
    function usr_permisos_matriz(int $rolId): array
    {
        $modulos=db_todo("SELECT id, clave, nombre, icono FROM modulos ORDER BY orden");
        $perm=[];
        foreach(db_todo("SELECT modulo_id, ver, crear, editar, eliminar FROM permisos WHERE rol_id=?",[$rolId]) as $p){
            $perm[(int)$p['modulo_id']]=['ver'=>(int)$p['ver'],'crear'=>(int)$p['crear'],'editar'=>(int)$p['editar'],'eliminar'=>(int)$p['eliminar']];
        }
        foreach($modulos as &$m){
            $mp=$perm[(int)$m['id']] ?? ['ver'=>0,'crear'=>0,'editar'=>0,'eliminar'=>0];
            $m['ver']=$mp['ver']; $m['crear']=$mp['crear']; $m['editar']=$mp['editar']; $m['eliminar']=$mp['eliminar'];
        }
        return $modulos;
    }
}

if (!function_exists('usr_guardar_permisos')) {
    function usr_guardar_permisos(int $rolId, array $perms): void
    {
        if($rolId<=0) throw new InvalidArgumentException('Rol no válido.');
        $pdo=db(); $pdo->beginTransaction();
        try {
            foreach($perms as $moduloId=>$p){
                $moduloId=(int)$moduloId;
                $ver=!empty($p['ver'])?1:0; $crear=!empty($p['crear'])?1:0; $editar=!empty($p['editar'])?1:0; $eliminar=!empty($p['eliminar'])?1:0;
                $existe=db_uno("SELECT id FROM permisos WHERE rol_id=? AND modulo_id=?",[$rolId,$moduloId]);
                if($existe) db_ejecutar("UPDATE permisos SET ver=?,crear=?,editar=?,eliminar=? WHERE id=?",[$ver,$crear,$editar,$eliminar,$existe['id']]);
                else db_ejecutar("INSERT INTO permisos (rol_id,modulo_id,ver,crear,editar,eliminar) VALUES (?,?,?,?,?,?)",[$rolId,$moduloId,$ver,$crear,$editar,$eliminar]);
            }
            $pdo->commit();
            registrar_bitacora('Actualizó permisos','usuarios','Rol #'.$rolId);
        } catch (Throwable $e){ $pdo->rollBack(); throw $e; }
    }
}

if (!function_exists('usr_bitacora')) {
    function usr_bitacora(int $limite=80): string
    {
        $rows=db_todo("SELECT * FROM bitacora ORDER BY id DESC LIMIT $limite");
        if(empty($rows)) return '<tr><td colspan="5" style="padding:30px;text-align:center;color:var(--text2);font-size:13px;">Sin actividad registrada.</td></tr>';
        $h='';
        foreach($rows as $b){
            $h.='<tr style="border-top:1px solid var(--border);">'
              .'<td style="padding:11px 18px;font-size:12.5px;color:var(--text2);">'.e(fecha_hora($b['fecha'])).'</td>'
              .'<td style="padding:11px 12px;font-size:13px;font-weight:600;color:var(--text);">'.e($b['usuario_nombre'] ?: 'Sistema').'</td>'
              .'<td style="padding:11px 12px;font-size:12.5px;color:var(--text);">'.e($b['accion']).'</td>'
              .'<td style="padding:11px 12px;"><span style="font-size:11px;font-weight:700;color:#8B5CF6;background:rgba(139,92,246,.12);padding:3px 9px;border-radius:8px;">'.e($b['modulo'] ?: '—').'</span></td>'
              .'<td style="padding:11px 18px;font-size:12px;color:var(--text2);">'.e($b['detalle'] ?: '').'</td></tr>';
        }
        return $h;
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_USUARIOS_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('usuarios', 'ver');

    $accion = post('accion', get('accion', 'listar'));

    switch ($accion) {
        case 'listar':
            json_ok(['html'=>usr_render_filas(usr_listar(post('q',get('q',''))))],'Usuarios');
            break;
        case 'roles':
            json_ok(['roles'=>db_todo("SELECT id,nombre,descripcion FROM roles ORDER BY id")],'Roles');
            break;
        case 'obtener':
            $u=db_uno("SELECT id,nombre,usuario,email,rol_id,estatus FROM usuarios WHERE id=?",[a_entero(post('id',0))]); if(!$u) json_error('No encontrado.',404);
            json_ok($u,'Usuario');
            break;
        case 'guardar':
            $id=a_entero(post('id',0)); requerir_permiso('usuarios',$id>0?'editar':'crear');
            try { $nid=usr_guardar($_POST); json_ok(['id'=>$nid],$id>0?'Usuario actualizado.':'Usuario creado.'); }
            catch (InvalidArgumentException $e){ json_error($e->getMessage(),422); }
            catch (Throwable $e){ json_error('No se pudo guardar: '.(APP_DEBUG?$e->getMessage():'error'),500); }
            break;
        case 'eliminar':
            requerir_permiso('usuarios','eliminar');
            try { usr_eliminar(a_entero(post('id',0))); json_ok([],'Usuario eliminado.'); }
            catch (Throwable $e){ json_error($e->getMessage(),409); }
            break;
        case 'permisos':
            requerir_permiso('usuarios','ver');
            json_ok(['matriz'=>usr_permisos_matriz(a_entero(post('rol_id',get('rol_id',1))))],'Permisos');
            break;
        case 'guardar_permisos':
            requerir_permiso('usuarios','editar');
            try {
                $perms=$_POST['permisos'] ?? [];
                if(is_string($perms)) $perms=json_decode($perms,true);
                usr_guardar_permisos(a_entero(post('rol_id',0)), is_array($perms)?$perms:[]);
                json_ok([],'Permisos actualizados. Cada usuario verá los cambios al volver a entrar.');
            } catch (Throwable $e){ json_error($e->getMessage(),409); }
            break;
        case 'bitacora':
            json_ok(['html'=>usr_bitacora()],'Bitácora');
            break;
        default:
            json_error('Acción no reconocida.',400);
    }
}
