<?php
/**
 * =====================================================================
 *  SERVINET · ai/context_builder.php
 *  Arma el "contexto del negocio" que se le envía al asistente para que
 *  responda con datos REALES (ventas, inventario, clientes, etc.).
 *  Solo lectura: nunca modifica nada.
 * =====================================================================
 */

if (!function_exists('db_valor')) {
    require_once dirname(__DIR__) . '/config/conexion.php';
}
if (!function_exists('rd')) {
    require_once dirname(__DIR__) . '/includes/functions.php';
}

if (!function_exists('ia_contexto_negocio')) {
    /**
     * Devuelve un texto compacto con el estado actual del negocio para
     * incluirlo en el mensaje "system" del asistente.
     */
    function ia_contexto_negocio(): string
    {
        $get = function (string $sql, $def = 0) {
            try { return db_valor($sql); } catch (Throwable $e) { return $def; }
        };

        $emp = function_exists('empresa') ? empresa() : [];
        $nombre = $emp['nombre'] ?? EMPRESA_NOMBRE;

        $ventasMes = (float) $get("SELECT COALESCE(SUM(total),0) FROM ventas WHERE estado<>'anulada' AND YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())");
        $ventasHoy = (float) $get("SELECT COALESCE(SUM(total),0) FROM ventas WHERE estado<>'anulada' AND DATE(fecha)=CURDATE()");
        $clientes  = (int) $get("SELECT COUNT(*) FROM clientes");
        $productos = (int) $get("SELECT COUNT(*) FROM productos");
        $stockBajo = (int) $get("SELECT COUNT(*) FROM productos WHERE estatus='activo' AND stock<=stock_minimo");
        $repAbiertas = (int) $get("SELECT COUNT(*) FROM reparaciones WHERE estado NOT IN ('Entregado','Cancelado')");
        $cxc = (float) $get("SELECT COALESCE(SUM(balance),0) FROM cuentas_cobrar WHERE estado<>'saldado'");
        $cxp = (float) $get("SELECT COALESCE(SUM(balance),0) FROM cuentas_pagar WHERE estado<>'saldado'");
        $valorInv = (float) $get("SELECT COALESCE(SUM(stock*precio_compra),0) FROM productos");

        // Top 3 productos con stock bajo
        $bajos = [];
        try {
            foreach (db_todo("SELECT nombre, stock, stock_minimo FROM productos WHERE estatus='activo' AND stock<=stock_minimo ORDER BY stock ASC LIMIT 3") as $p) {
                $bajos[] = $p['nombre'] . ' (' . (int)$p['stock'] . ' uds)';
            }
        } catch (Throwable $e) {}

        $hoy = function_exists('fecha') ? fecha(date('Y-m-d')) : date('d/m/Y');

        $ctx  = "DATOS ACTUALES DE LA EMPRESA \"$nombre\" (al $hoy):\n";
        $ctx .= "- Ventas de hoy: " . rd($ventasHoy) . "\n";
        $ctx .= "- Ventas del mes: " . rd($ventasMes) . "\n";
        $ctx .= "- Clientes registrados: $clientes\n";
        $ctx .= "- Productos en catálogo: $productos · Valor del inventario: " . rd($valorInv) . "\n";
        $ctx .= "- Productos con stock bajo: $stockBajo" . ($bajos ? " (" . implode(', ', $bajos) . ")" : '') . "\n";
        $ctx .= "- Equipos en reparación (abiertos): $repAbiertas\n";
        $ctx .= "- Cuentas por cobrar pendientes: " . rd($cxc) . "\n";
        $ctx .= "- Cuentas por pagar pendientes: " . rd($cxp) . "\n";
        $ctx .= "Moneda: pesos dominicanos (RD$). ITBIS: " . ITBIS . "%.";
        return $ctx;
    }
}
