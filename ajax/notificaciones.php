<?php
/**
 * =====================================================================
 *  SERVINET · ajax/notificaciones.php
 *  Notificaciones de la campana del header: avisos calculados en vivo
 *  (stock bajo, cuentas vencidas, reparaciones listas, NCF por agotar).
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

ob_start();
requerir_login();

$notis = [];
$get = function (string $sql) { try { return (int) db_valor($sql); } catch (Throwable $e) { return 0; } };

// Productos con stock bajo
if (puede('inventario', 'ver') || puede('productos', 'ver')) {
    $n = $get("SELECT COUNT(*) FROM productos WHERE estatus='activo' AND stock<=stock_minimo");
    if ($n > 0) $notis[] = ['icono'=>'bi-exclamation-triangle-fill','color'=>'#F59E0B','texto'=>"$n producto(s) con stock bajo",'url'=>url('inventario.php')];
}
// Cuentas por cobrar vencidas
if (puede('cuentas_cobrar', 'ver')) {
    $n = $get("SELECT COUNT(*) FROM cuentas_cobrar WHERE estado<>'saldado' AND vencimiento IS NOT NULL AND vencimiento<CURDATE()");
    if ($n > 0) $notis[] = ['icono'=>'bi-cash-coin','color'=>'#EF4444','texto'=>"$n factura(s) por cobrar vencidas",'url'=>url('cuentas-cobrar.php')];
}
// Cuentas por pagar vencidas
if (puede('cuentas_pagar', 'ver')) {
    $n = $get("SELECT COUNT(*) FROM cuentas_pagar WHERE estado<>'saldado' AND vencimiento IS NOT NULL AND vencimiento<CURDATE()");
    if ($n > 0) $notis[] = ['icono'=>'bi-arrow-up-circle','color'=>'#EF4444','texto'=>"$n cuenta(s) por pagar vencidas",'url'=>url('cuentas-pagar.php')];
}
// Reparaciones listas para entregar
if (puede('reparaciones', 'ver')) {
    $n = $get("SELECT COUNT(*) FROM reparaciones WHERE estado='Reparado'");
    if ($n > 0) $notis[] = ['icono'=>'bi-tools','color'=>'#10B981','texto'=>"$n equipo(s) listos para entregar",'url'=>url('reparaciones.php')];
}
// Secuencias NCF por agotar
if (puede('facturacion', 'ver')) {
    $n = $get("SELECT COUNT(*) FROM ncf_secuencias WHERE estatus IN ('por_agotar','vencida') OR (hasta-proximo)<=10");
    if ($n > 0) $notis[] = ['icono'=>'bi-receipt','color'=>'#F59E0B','texto'=>"$n secuencia(s) NCF por agotar/vencer",'url'=>url('facturacion.php')];
}

json_ok(['notificaciones' => $notis, 'total' => count($notis)], 'Notificaciones');
