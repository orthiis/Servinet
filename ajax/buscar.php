<?php
/**
 * =====================================================================
 *  SERVINET · ajax/buscar.php
 *  Búsqueda global de la barra superior. Busca en clientes, productos,
 *  ventas (facturas) y reparaciones, y devuelve resultados con enlace.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

ob_start();
requerir_login();

$q = limpiar(post('q', get('q', '')));
$resultados = [];

if (mb_strlen($q) >= 2) {
    $like = "%$q%";

    if (puede('clientes', 'ver')) {
        foreach (db_todo("SELECT id, codigo, nombre, telefono FROM clientes WHERE nombre LIKE ? OR codigo LIKE ? OR rnc_cedula LIKE ? OR telefono LIKE ? LIMIT 5", [$like,$like,$like,$like]) as $r) {
            $resultados[] = ['tipo'=>'Cliente','icono'=>'bi-person-vcard','color'=>'#3B82F6','titulo'=>$r['nombre'],'sub'=>$r['codigo'].' · '.($r['telefono'] ?: ''),'url'=>url('clientes.php')];
        }
    }
    if (puede('productos', 'ver')) {
        foreach (db_todo("SELECT id, codigo, nombre, stock FROM productos WHERE nombre LIKE ? OR codigo LIKE ? OR modelo LIKE ? LIMIT 5", [$like,$like,$like]) as $r) {
            $resultados[] = ['tipo'=>'Producto','icono'=>'bi-box-seam','color'=>'#8B5CF6','titulo'=>$r['nombre'],'sub'=>$r['codigo'].' · Stock '.(int)$r['stock'],'url'=>url('productos.php')];
        }
    }
    if (puede('pos', 'ver')) {
        foreach (db_todo("SELECT id, numero, cliente_nombre, ncf, total FROM ventas WHERE numero LIKE ? OR ncf LIKE ? OR cliente_nombre LIKE ? ORDER BY fecha DESC LIMIT 5", [$like,$like,$like]) as $r) {
            $resultados[] = ['tipo'=>'Factura','icono'=>'bi-receipt','color'=>'#0DCAA8','titulo'=>$r['numero'].' · '.rd($r['total']),'sub'=>($r['cliente_nombre'] ?: 'Cliente').' · '.($r['ncf'] ?: 'Sin NCF'),'url'=>url('pos.php')];
        }
    }
    if (puede('reparaciones', 'ver')) {
        foreach (db_todo("SELECT id, orden, equipo_tipo, cliente_nombre, estado FROM reparaciones WHERE orden LIKE ? OR cliente_nombre LIKE ? OR serie LIKE ? OR marca LIKE ? ORDER BY fecha_ingreso DESC LIMIT 5", [$like,$like,$like,$like]) as $r) {
            $resultados[] = ['tipo'=>'Reparación','icono'=>'bi-tools','color'=>'#F59E0B','titulo'=>$r['orden'].' · '.$r['equipo_tipo'],'sub'=>($r['cliente_nombre'] ?: 'Cliente').' · '.$r['estado'],'url'=>url('reparaciones.php')];
        }
    }
}

json_ok(['resultados' => $resultados, 'q' => $q], 'Búsqueda');
