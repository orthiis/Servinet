<?php
/**
 * =====================================================================
 *  SERVINET · ajax/gastos.php
 *  CRUD de gastos operativos con categorías, NCF, ITBIS y método de
 *  pago, más los datos de los gráficos (por categoría y por mes).
 * ---------------------------------------------------------------------
 *  Acciones: listar | obtener | guardar | eliminar | graficos | listas | exportar
 *  Librería: definir SVN_GASTOS_INCLUDE.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (!function_exists('gas_metodo_color')) {
    function gas_metodo_color(string $m): string
    {
        $map=['efectivo'=>'#10B981','tarjeta'=>'#3B82F6','transferencia'=>'#8B5CF6','cheque'=>'#F59E0B'];
        return $map[strtolower($m)] ?? '#6B7280';
    }
}

if (!function_exists('gas_kpis')) {
    function gas_kpis(): array
    {
        $mes=(float) db_valor("SELECT COALESCE(SUM(monto),0) FROM gastos WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())");
        $anio=(float) db_valor("SELECT COALESCE(SUM(monto),0) FROM gastos WHERE YEAR(fecha)=YEAR(CURDATE())");
        $top=db_uno("SELECT gc.nombre, SUM(g.monto) tot FROM gastos g LEFT JOIN gasto_categorias gc ON gc.id=g.categoria_id WHERE YEAR(g.fecha)=YEAR(CURDATE()) AND MONTH(g.fecha)=MONTH(CURDATE()) GROUP BY g.categoria_id ORDER BY tot DESC LIMIT 1");
        $num=(int) db_valor("SELECT COUNT(*) FROM gastos WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())");
        return ['mes'=>$mes,'anio'=>$anio,'top'=>($top['nombre'] ?? '—'),'num'=>$num];
    }
}

if (!function_exists('gas_graficos')) {
    function gas_graficos(): array
    {
        // Por categoría (mes actual)
        $cat=db_todo("SELECT COALESCE(gc.nombre,'Sin categoría') nombre, SUM(g.monto) tot FROM gastos g LEFT JOIN gasto_categorias gc ON gc.id=g.categoria_id WHERE YEAR(g.fecha)=YEAR(CURDATE()) AND MONTH(g.fecha)=MONTH(CURDATE()) GROUP BY g.categoria_id ORDER BY tot DESC");
        // Por mes (año actual)
        $mesData=array_fill(1,12,0.0);
        foreach (db_todo("SELECT MONTH(fecha) m, SUM(monto) t FROM gastos WHERE YEAR(fecha)=YEAR(CURDATE()) GROUP BY MONTH(fecha)") as $r) $mesData[(int)$r['m']]=(float)$r['t'];
        return [
            'cat_labels'=>array_column($cat,'nombre'),
            'cat_series'=>array_map('floatval', array_column($cat,'tot')),
            'mes_labels'=>['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'],
            'mes_series'=>array_values($mesData),
        ];
    }
}

if (!function_exists('gas_where')) {
    function gas_where(string $q, string $cat, string $mes, array &$params): string
    {
        $cond=['1=1'];
        if ($q!==''){ $cond[]="(g.concepto LIKE ? OR g.ncf LIKE ? OR p.nombre LIKE ?)"; $like="%$q%"; array_push($params,$like,$like,$like); }
        if ($cat!=='' && $cat!=='Todas' && $cat!=='0'){ $cond[]="g.categoria_id = ?"; $params[]=(int)$cat; }
        if ($mes!==''){ $cond[]="DATE_FORMAT(g.fecha,'%Y-%m') = ?"; $params[]=$mes; }
        return implode(' AND ',$cond);
    }
}

if (!function_exists('gas_listar')) {
    function gas_listar(string $q='', string $cat='Todas', string $mes='', int $pagina=1, int $porPagina=10): array
    {
        $params=[]; $where=gas_where($q,$cat,$mes,$params);
        $total=(int) db_valor("SELECT COUNT(*) FROM gastos g LEFT JOIN proveedores p ON p.id=g.proveedor_id WHERE $where",$params);
        $pagina=max(1,$pagina); $off=($pagina-1)*$porPagina;
        $rows=db_todo("SELECT g.*, gc.nombre AS categoria, p.nombre AS proveedor FROM gastos g LEFT JOIN gasto_categorias gc ON gc.id=g.categoria_id LEFT JOIN proveedores p ON p.id=g.proveedor_id WHERE $where ORDER BY g.fecha DESC, g.id DESC LIMIT $porPagina OFFSET $off",$params);
        return [$rows,$total];
    }
}

if (!function_exists('gas_render_filas')) {
    function gas_render_filas(array $rows): string
    {
        if (empty($rows)) return '<tr><td colspan="8" style="padding:34px;text-align:center;color:var(--text2);font-size:13.5px;">No hay gastos registrados.</td></tr>';
        $h='';
        foreach ($rows as $g) {
            $mc=gas_metodo_color($g['metodo_pago']);
            $h.='<tr style="border-top:1px solid var(--border);">'
              . '<td style="padding:12px 16px;font-size:12.5px;color:var(--text2);">'.e(fecha($g['fecha'])).'</td>'
              . '<td style="padding:12px 12px;font-size:13px;font-weight:600;color:var(--text);">'.e($g['concepto']).'</td>'
              . '<td style="padding:12px 12px;"><span style="font-size:11px;font-weight:700;color:#8B5CF6;background:rgba(139,92,246,.12);padding:3px 9px;border-radius:8px;">'.e($g['categoria'] ?: 'Sin categoría').'</span></td>'
              . '<td style="padding:12px 12px;font-size:13px;color:var(--text2);">'.e($g['proveedor'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;font-family:monospace;font-size:12.5px;color:var(--text2);">'.e($g['ncf'] ?: '—').'</td>'
              . '<td style="padding:12px 12px;text-align:right;font-weight:800;font-size:13.5px;color:var(--text);">'.e(rd($g['monto'])).'</td>'
              . '<td style="padding:12px 12px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'.$mc.';background:rgba('.sprintf('%d,%d,%d',hexdec(substr(ltrim($mc,"#"),0,2)),hexdec(substr(ltrim($mc,"#"),2,2)),hexdec(substr(ltrim($mc,"#"),4,2))).',.13);padding:4px 10px;border-radius:8px;text-transform:capitalize;">'.e($g['metodo_pago']).'</span></td>'
              . '<td style="padding:12px 16px;"><div style="display:flex;align-items:center;justify-content:center;gap:6px;">'
              .   '<button type="button" class="gas-editar" data-id="'.(int)$g['id'].'" title="Editar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(59,130,246,.12);color:#3B82F6;cursor:pointer;font-size:13px;"><i class="bi bi-pencil"></i></button>'
              .   '<button type="button" class="gas-eliminar" data-id="'.(int)$g['id'].'" data-c="'.e($g['concepto']).'" title="Eliminar" style="width:30px;height:30px;border:none;border-radius:8px;background:rgba(239,68,68,.12);color:#EF4444;cursor:pointer;font-size:13px;"><i class="bi bi-trash3"></i></button>'
              . '</div></td></tr>';
        }
        return $h;
    }
}

if (!function_exists('gas_obtener')) {
    function gas_obtener(int $id): ?array { return db_uno("SELECT * FROM gastos WHERE id=?", [$id]) ?: null; }
}

if (!function_exists('gas_categoria_id')) {
    function gas_categoria_id(string $nombre): ?int
    {
        $nombre=trim($nombre); if($nombre==='') return null;
        $id=db_valor("SELECT id FROM gasto_categorias WHERE nombre=? LIMIT 1",[$nombre]);
        if($id) return (int)$id;
        return (int) db_ejecutar("INSERT INTO gasto_categorias (nombre) VALUES (?)",[$nombre]);
    }
}

if (!function_exists('gas_guardar')) {
    function gas_guardar(array $d): int
    {
        $id=(int)($d['id'] ?? 0);
        $concepto=limpiar($d['concepto'] ?? '');
        if($concepto==='') throw new InvalidArgumentException('El concepto del gasto es obligatorio.');
        $metodo=strtolower($d['metodo_pago'] ?? 'efectivo'); if(!in_array($metodo,['efectivo','tarjeta','transferencia','cheque'],true)) $metodo='efectivo';
        $campos=[
            'fecha'=>(limpiar($d['fecha'] ?? '') ?: hoy()),
            'concepto'=>$concepto,
            'categoria_id'=>gas_categoria_id($d['categoria'] ?? ''),
            'proveedor_id'=>(a_entero($d['proveedor_id'] ?? 0) ?: null),
            'ncf'=>limpiar($d['ncf'] ?? ''),
            'monto'=>a_numero($d['monto'] ?? 0),
            'itbis'=>a_numero($d['itbis'] ?? 0),
            'metodo_pago'=>$metodo,
            'observaciones'=>limpiar($d['observaciones'] ?? ''),
        ];
        if($id>0){
            $sets=[];$vals=[]; foreach($campos as $c=>$v){ $sets[]="`$c`=?"; $vals[]=$v; } $vals[]=$id;
            db_ejecutar("UPDATE gastos SET ".implode(',',$sets)." WHERE id=?",$vals);
            registrar_bitacora('Editó gasto','gastos',$concepto);
            return $id;
        }
        $campos['usuario_id']=usuario_id()?:null;
        $ph=implode(',',array_fill(0,count($campos),'?')); $cols='`'.implode('`,`',array_keys($campos)).'`';
        $nid=(int) db_ejecutar("INSERT INTO gastos ($cols) VALUES ($ph)", array_values($campos));
        registrar_bitacora('Registró gasto','gastos',$concepto);
        return $nid;
    }
}

if (!function_exists('gas_eliminar')) {
    function gas_eliminar(int $id): void
    {
        $g=db_uno("SELECT concepto FROM gastos WHERE id=?", [$id]);
        db_ejecutar("DELETE FROM gastos WHERE id=?", [$id]);
        registrar_bitacora('Eliminó gasto','gastos',$g['concepto'] ?? ('#'.$id));
    }
}

if (!function_exists('gas_listas')) {
    function gas_listas(): array
    {
        return [
            'categorias'=>db_todo("SELECT id,nombre FROM gasto_categorias ORDER BY nombre"),
            'proveedores'=>db_todo("SELECT id,nombre FROM proveedores WHERE estatus='activo' ORDER BY nombre"),
        ];
    }
}

/* =====================================================================
 *  Despachador
 * ===================================================================== */
if (!defined('SVN_GASTOS_INCLUDE')) {
    ob_start();
    requerir_login();
    requerir_permiso('gastos', 'ver');

    $accion = post('accion', get('accion', 'listar'));

    switch ($accion) {
        case 'listar':
            $pag=max(1,a_entero(post('pagina',get('pagina',1))));
            list($rows,$total)=gas_listar(post('q',get('q','')),post('categoria',get('categoria','Todas')),post('mes',get('mes','')),$pag,10);
            $paginas=max(1,(int)ceil($total/10)); $desde=$total?(($pag-1)*10+1):0; $hasta=min($pag*10,$total);
            json_ok(['html'=>gas_render_filas($rows),'kpis'=>gas_kpis(),'graficos'=>gas_graficos(),'pagina'=>$pag,'paginas'=>$paginas,'rangeText'=>$total?"Mostrando {$desde}-{$hasta} de $total gastos":'Sin resultados'],'Gastos');
            break;
        case 'graficos':
            json_ok(['graficos'=>gas_graficos(),'kpis'=>gas_kpis()],'Gráficos');
            break;
        case 'listas':
            json_ok(gas_listas(),'Listas');
            break;
        case 'obtener':
            $g=gas_obtener(a_entero(post('id',get('id',0)))); if(!$g) json_error('No encontrado.',404);
            json_ok($g,'Gasto');
            break;
        case 'guardar':
            $id=a_entero(post('id',0));
            requerir_permiso('gastos', $id>0?'editar':'crear');
            try { $nid=gas_guardar($_POST); json_ok(['id'=>$nid],$id>0?'Gasto actualizado.':'Gasto registrado.'); }
            catch (InvalidArgumentException $e){ json_error($e->getMessage(),422); }
            catch (Throwable $e){ json_error('No se pudo guardar: '.(APP_DEBUG?$e->getMessage():'error'),500); }
            break;
        case 'eliminar':
            requerir_permiso('gastos','eliminar');
            try { gas_eliminar(a_entero(post('id',0))); json_ok([],'Gasto eliminado.'); }
            catch (Throwable $e){ json_error($e->getMessage(),409); }
            break;
        case 'exportar':
            $params=[]; $where=gas_where(get('q',''),get('categoria','Todas'),get('mes',''),$params);
            $rows=db_todo("SELECT g.fecha,g.concepto,gc.nombre cat,p.nombre prov,g.ncf,g.monto,g.itbis,g.metodo_pago FROM gastos g LEFT JOIN gasto_categorias gc ON gc.id=g.categoria_id LEFT JOIN proveedores p ON p.id=g.proveedor_id WHERE $where ORDER BY g.fecha DESC",$params);
            header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="gastos_'.date('Ymd').'.csv"');
            $out=fopen('php://output','w'); fprintf($out,"\xEF\xBB\xBF");
            fputcsv($out,['Fecha','Concepto','Categoría','Proveedor','NCF','Monto','ITBIS','Método']);
            foreach($rows as $r) fputcsv($out,[$r['fecha'],$r['concepto'],$r['cat'],$r['prov'],$r['ncf'],$r['monto'],$r['itbis'],$r['metodo_pago']]);
            fclose($out); exit;
        default:
            json_error('Acción no reconocida.',400);
    }
}
