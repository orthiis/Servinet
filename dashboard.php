<?php
/**
 * =====================================================================
 *  SERVINET · dashboard.php
 *  Panel principal — copia EXACTA de dashboard.html, con datos REALES
 *  y FILTRABLES por rango (Hoy / Esta semana / Este mes / Este año).
 *  Al pulsar un rango, los KPIs, los gráficos, el resumen financiero y
 *  la lista de últimas ventas se recalculan contra la base de datos.
 * =====================================================================
 */

// Cargar funciones de datos del panel SIN que impriman JSON.
define('SVN_DASHBOARD_INCLUDE', true);
require_once __DIR__ . '/ajax/dashboard.php';

$titulo_pagina = 'Dashboard';
$modulo_actual = 'dashboard';

// Rango inicial (permite también recarga completa con ?rango=...)
$rango = dash_rango_valido(get('rango', 'Este mes'));

// --- Calcular todos los datos del panel para el rango actual ---
$K   = dash_kpis($rango);
$GV  = dash_grafico_ventas($rango);
$GR  = dash_grafico_reparaciones();
$FIN = dash_resumen_financiero($rango);
$ULTIMAS = dash_ultimas_ventas($rango, 5);
$REPS    = dash_reparaciones_recientes(5);
$STOCK   = dash_stock_bajo(5);

// --- Ayudantes visuales ---
function svn_icono_equipo($tipo) {
    $m = ['Televisor'=>'bi-tv','Laptop'=>'bi-laptop','Monitor'=>'bi-display',
          'Tablet'=>'bi-tablet','Celular'=>'bi-phone','Audio'=>'bi-speaker',
          'Consola'=>'bi-controller','Otro'=>'bi-box-seam'];
    return $m[$tipo] ?? 'bi-box-seam';
}
function svn_color_rep($estado) {
    $m = ['Recibido'=>'#64748B','En diagnóstico'=>'#3B82F6','En reparación'=>'#8B5CF6',
          'Esperando repuestos'=>'#F59E0B','Reparado'=>'#10B981','Entregado'=>'#6B7280',
          'Cancelado'=>'#EF4444'];
    return $m[$estado] ?? '#64748B';
}
function svn_color_venta($estado) {
    $m = ['pagada'=>'#10B981','pendiente'=>'#F59E0B','parcial'=>'#F59E0B','anulada'=>'#EF4444'];
    return $m[strtolower($estado)] ?? '#6B7280';
}
function svn_rgb($hex) {
    $hex = ltrim($hex, '#');
    return hexdec(substr($hex,0,2)).','.hexdec(substr($hex,2,2)).','.hexdec(substr($hex,4,2));
}

$dias  = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
$meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto',
          'septiembre','octubre','noviembre','diciembre'];
$hoy_txt = $dias[(int)date('w')] . ', ' . date('j') . ' de ' . $meses[(int)date('n')-1] . ' ' . date('Y');
$primer_nombre = explode(' ', usuario_actual()['nombre'] ?? 'Usuario')[0];

$vp = $K['ventas_var']; $vpos = $vp >= 0;

require_once __DIR__ . '/includes/header.php';
?>

<!-- aviso de stock bajo -->
<?php if (!empty($STOCK)): $p0 = $STOCK[0]; ?>
<div style="display:flex;align-items:center;gap:14px;background:linear-gradient(90deg,rgba(245,158,11,.14),rgba(245,158,11,.04));border:1px solid rgba(245,158,11,.3);border-radius:14px;padding:13px 18px;">
    <div style="width:38px;height:38px;border-radius:11px;background:rgba(245,158,11,.18);color:#F59E0B;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;"><i class="bi bi-exclamation-triangle-fill"></i></div>
    <div style="flex:1;font-size:13.5px;color:var(--text);font-weight:600;">El producto <strong><?= e($p0['nombre']) ?></strong> está por agotarse (quedan <strong><?= (int)$p0['stock'] ?> unidades</strong>). Te recomendamos generar una orden de compra.</div>
    <a href="<?= url('compras.php') ?>" style="white-space:nowrap;background:#F59E0B;color:#fff;text-decoration:none;font-weight:700;font-size:13px;padding:8px 15px;border-radius:10px;">Comprar Stock</a>
</div>
<?php endif; ?>

<!-- encabezado de página -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Bienvenido(a), <?= e($primer_nombre) ?> 👋</h1>
        <p style="margin:5px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Resumen del negocio · <?= e($hoy_txt) ?></p>
    </div>
    <div style="display:flex;align-items:center;gap:10px;">
        <div style="display:flex;gap:4px;background:var(--surface);border:1px solid var(--border);padding:5px;border-radius:12px;">
            <?php foreach (['Hoy','Esta semana','Este mes','Este año'] as $rg): $act = ($rg === $rango); ?>
            <button class="svn-rango" data-rango="<?= e($rg) ?>"
                style="padding:7px 15px;border-radius:8px;border:none;cursor:pointer;font-family:inherit;font-size:13px;white-space:nowrap;font-weight:<?= $act?'700':'600' ?>;<?= $act?'background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;':'background:transparent;color:var(--text2);' ?>">
                <?= e($rg) ?>
            </button>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ============ FILA DE TARJETAS KPI (6) ============ -->
<div class="svn-kpis" style="display:grid;grid-template-columns:repeat(3,1fr);gap:18px;">

    <!-- Ventas del periodo -->
    <div class="svn-card" style="padding:20px;display:flex;flex-direction:column;gap:16px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
            <div style="width:52px;height:52px;border-radius:15px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#0DCAA8,#00B894);box-shadow:0 8px 18px rgba(13,202,168,.35);"><i class="bi bi-graph-up-arrow" style="color:#fff;font-size:24px;"></i></div>
            <span id="kpi-ventas-badge" style="display:inline-flex;align-items:center;gap:3px;background:rgba(<?= $vpos?'16,185,129':'239,68,68' ?>,.13);color:<?= $vpos?'#10B981':'#EF4444' ?>;font-weight:700;font-size:12px;padding:5px 9px;border-radius:9px;"><i class="bi bi-arrow-<?= $vpos?'up':'down' ?>-right"></i><?= ($vpos?'+':'').$vp ?>%</span>
        </div>
        <div>
            <div id="kpi-ventas-val" style="font-size:25px;font-weight:800;color:var(--text);letter-spacing:-.6px;"><?= e(rd($K['ventas_periodo'])) ?></div>
            <div id="kpi-ventas-label" style="font-size:13px;color:var(--text2);font-weight:600;margin-top:3px;"><?= e($K['ventas_label']) ?></div>
        </div>
        <div id="kpi-ventas-sub" style="font-size:11.5px;color:var(--text2);"><?= e($K['ventas_sub_label']) ?> · <?= e(rd($K['ventas_prev'])) ?></div>
    </div>

    <!-- Total de Ventas (año) -->
    <div class="svn-card" style="padding:20px;display:flex;flex-direction:column;gap:16px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
            <div style="width:52px;height:52px;border-radius:15px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#3B82F6,#60A5FA);box-shadow:0 8px 18px rgba(59,130,246,.35);"><i class="bi bi-cash-stack" style="color:#fff;font-size:24px;"></i></div>
            <span style="display:inline-flex;align-items:center;gap:3px;background:rgba(16,185,129,.13);color:#10B981;font-weight:700;font-size:12px;padding:5px 9px;border-radius:9px;"><i class="bi bi-graph-up"></i>Año <?= date('Y') ?></span>
        </div>
        <div>
            <div style="font-size:25px;font-weight:800;color:var(--text);letter-spacing:-.6px;"><?= e(rd($K['ventas_anio'])) ?></div>
            <div style="font-size:13px;color:var(--text2);font-weight:600;margin-top:3px;">Total de Ventas</div>
        </div>
        <div style="font-size:11.5px;color:var(--text2);">Acumulado del año <?= date('Y') ?></div>
    </div>

    <!-- Total de Clientes -->
    <div class="svn-card" style="padding:20px;display:flex;flex-direction:column;gap:16px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
            <div style="width:52px;height:52px;border-radius:15px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#8B5CF6,#6366F1);box-shadow:0 8px 18px rgba(139,92,246,.35);"><i class="bi bi-people-fill" style="color:#fff;font-size:24px;"></i></div>
            <span id="kpi-cli-badge" style="display:inline-flex;align-items:center;gap:3px;background:rgba(16,185,129,.13);color:#10B981;font-weight:700;font-size:12px;padding:5px 9px;border-radius:9px;"><i class="bi bi-arrow-up-right"></i>+<?= (int)$K['clientes_nuevos'] ?></span>
        </div>
        <div>
            <div style="font-size:25px;font-weight:800;color:var(--text);letter-spacing:-.6px;"><?= number_format($K['clientes_total']) ?></div>
            <div style="font-size:13px;color:var(--text2);font-weight:600;margin-top:3px;">Total de Clientes</div>
        </div>
        <div id="kpi-cli-sub" style="font-size:11.5px;color:var(--text2);"><?= (int)$K['clientes_nuevos'] ?> nuevos en el periodo</div>
    </div>

    <!-- Equipos en Reparación -->
    <div class="svn-card" style="padding:20px;display:flex;flex-direction:column;gap:16px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
            <div style="width:52px;height:52px;border-radius:15px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#F59E0B,#FBBF24);box-shadow:0 8px 18px rgba(245,158,11,.35);"><i class="bi bi-tools" style="color:#fff;font-size:24px;"></i></div>
            <span style="display:inline-flex;align-items:center;gap:3px;background:rgba(59,130,246,.13);color:#3B82F6;font-weight:700;font-size:12px;padding:5px 9px;border-radius:9px;"><i class="bi bi-activity"></i>Activo</span>
        </div>
        <div>
            <div style="font-size:25px;font-weight:800;color:var(--text);letter-spacing:-.6px;"><?= (int)$K['rep_activas'] ?> equipos</div>
            <div style="font-size:13px;color:var(--text2);font-weight:600;margin-top:3px;">Equipos en Reparación</div>
        </div>
        <div style="font-size:11.5px;color:var(--text2);"><?= (int)$K['rep_repuestos'] ?> esperando repuestos</div>
    </div>

    <!-- Cuentas por Cobrar -->
    <div class="svn-card" style="padding:20px;display:flex;flex-direction:column;gap:16px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
            <div style="width:52px;height:52px;border-radius:15px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#10B981,#34D399);box-shadow:0 8px 18px rgba(16,185,129,.35);"><i class="bi bi-arrow-down-circle" style="color:#fff;font-size:24px;"></i></div>
            <span style="display:inline-flex;align-items:center;gap:3px;background:rgba(245,158,11,.15);color:#F59E0B;font-weight:700;font-size:12px;padding:5px 9px;border-radius:9px;"><i class="bi bi-hourglass-split"></i>Pendiente</span>
        </div>
        <div>
            <div style="font-size:25px;font-weight:800;color:var(--text);letter-spacing:-.6px;"><?= e(rd($K['cxc_total'])) ?></div>
            <div style="font-size:13px;color:var(--text2);font-weight:600;margin-top:3px;">Cuentas por Cobrar</div>
        </div>
        <div style="font-size:11.5px;color:var(--text2);"><?= (int)$K['cxc_facturas'] ?> facturas pendientes</div>
    </div>

    <!-- Productos con Stock Bajo -->
    <div class="svn-card" style="padding:20px;display:flex;flex-direction:column;gap:16px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
            <div style="width:52px;height:52px;border-radius:15px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#EF4444,#F87171);box-shadow:0 8px 18px rgba(239,68,68,.35);"><i class="bi bi-exclamation-triangle-fill" style="color:#fff;font-size:23px;"></i></div>
            <span style="display:inline-flex;align-items:center;gap:3px;background:rgba(245,158,11,.15);color:#F59E0B;font-weight:700;font-size:12px;padding:5px 9px;border-radius:9px;"><i class="bi bi-box"></i>Revisar</span>
        </div>
        <div>
            <div style="font-size:25px;font-weight:800;color:var(--text);letter-spacing:-.6px;"><?= (int)$K['stock_bajo'] ?> productos</div>
            <div style="font-size:13px;color:var(--text2);font-weight:600;margin-top:3px;">Productos con Stock Bajo</div>
        </div>
        <div style="font-size:11.5px;color:var(--text2);">Requieren reabastecimiento</div>
    </div>
</div>

<!-- ============ MINI KPIs ============ -->
<div class="svn-mini" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <div class="svn-card" style="border-radius:14px;padding:16px;display:flex;align-items:center;gap:14px;">
        <div style="width:44px;height:44px;border-radius:12px;background:rgba(59,130,246,.13);color:#3B82F6;display:flex;align-items:center;justify-content:center;font-size:20px;"><i class="bi bi-file-earmark-text"></i></div>
        <div><div style="font-size:20px;font-weight:800;color:var(--text);"><?= (int)$K['cot_pendientes'] ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Cotizaciones Pendientes</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:16px;display:flex;align-items:center;gap:14px;">
        <div style="width:44px;height:44px;border-radius:12px;background:rgba(13,202,168,.13);color:#0DCAA8;display:flex;align-items:center;justify-content:center;font-size:20px;"><i class="bi bi-check2-circle"></i></div>
        <div><div id="mini-entregados" style="font-size:20px;font-weight:800;color:var(--text);"><?= (int)$K['entregados'] ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Equipos Entregados</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:16px;display:flex;align-items:center;gap:14px;">
        <div style="width:44px;height:44px;border-radius:12px;background:rgba(245,158,11,.13);color:#F59E0B;display:flex;align-items:center;justify-content:center;font-size:20px;"><i class="bi bi-receipt-cutoff"></i></div>
        <div><div id="mini-ticket" style="font-size:20px;font-weight:800;color:var(--text);"><?= e(rd($K['ticket_prom'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Ticket Promedio</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:16px;display:flex;align-items:center;gap:14px;">
        <div style="width:44px;height:44px;border-radius:12px;background:rgba(139,92,246,.13);color:#8B5CF6;display:flex;align-items:center;justify-content:center;font-size:20px;"><i class="bi bi-file-earmark-ruled"></i></div>
        <div><div id="mini-ncf" style="font-size:20px;font-weight:800;color:var(--text);"><?= (int)$K['ncf_periodo'] ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">NCF Emitidos</div></div>
    </div>
</div>

<!-- ============ FILA DE GRÁFICOS ============ -->
<div class="svn-charts" style="display:flex;gap:18px;">
    <!-- ventas -->
    <div class="svn-col svn-card" style="flex:2;min-width:0;display:flex;flex-direction:column;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 20px 6px;flex-wrap:wrap;gap:10px;">
            <div><h3 style="margin:0;font-size:16px;font-weight:800;color:var(--text);">Ventas</h3><p id="chart-sales-sub" style="margin:3px 0 0;font-size:12.5px;color:var(--text2);"><?= e($GV['subtitulo']) ?></p></div>
            <div style="display:flex;align-items:center;gap:14px;">
                <span style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:var(--text2);"><span style="width:10px;height:10px;border-radius:3px;background:#0DCAA8;"></span>Ventas</span>
                <span style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:var(--text2);"><span style="width:10px;height:10px;border-radius:3px;background:#8B5CF6;"></span>Reparaciones</span>
            </div>
        </div>
        <div id="svn-chart-sales" style="padding:0 8px;min-height:300px;"></div>
        <div style="display:flex;border-top:1px solid var(--border);">
            <div style="flex:1;padding:14px 20px;text-align:center;border-right:1px solid var(--border);"><div style="font-size:11.5px;color:var(--text2);font-weight:600;">Ingresos</div><div id="fin-ingresos" style="font-size:17px;font-weight:800;color:#0DCAA8;margin-top:2px;"><?= e(rd($FIN['ingresos'])) ?></div></div>
            <div style="flex:1;padding:14px 20px;text-align:center;border-right:1px solid var(--border);"><div style="font-size:11.5px;color:var(--text2);font-weight:600;">ITBIS (18%)</div><div id="fin-itbis" style="font-size:17px;font-weight:800;color:#3B82F6;margin-top:2px;"><?= e(rd($FIN['itbis'])) ?></div></div>
            <div style="flex:1;padding:14px 20px;text-align:center;"><div style="font-size:11.5px;color:var(--text2);font-weight:600;">Utilidad</div><div id="fin-utilidad" style="font-size:17px;font-weight:800;color:#10B981;margin-top:2px;"><?= e(rd($FIN['utilidad'])) ?></div></div>
        </div>
    </div>

    <!-- reparaciones por estado -->
    <div class="svn-col svn-card" style="flex:1;min-width:0;display:flex;flex-direction:column;">
        <div style="padding:18px 20px 0;"><h3 style="margin:0;font-size:16px;font-weight:800;color:var(--text);">Equipos en Reparación</h3><p style="margin:3px 0 0;font-size:12.5px;color:var(--text2);">Distribución por estado</p></div>
        <div id="svn-chart-repairs" style="min-height:320px;padding:6px;"></div>
    </div>
</div>

<!-- ============ ACCESOS RÁPIDOS ============ -->
<div class="svn-quick" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <a href="<?= url('pos.php') ?>" class="svn-card" style="display:flex;align-items:center;gap:15px;padding:18px 20px;text-decoration:none;">
        <div style="width:50px;height:50px;border-radius:14px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:23px;box-shadow:0 8px 16px rgba(13,202,168,.3);"><i class="bi bi-bag-plus-fill"></i></div>
        <div><div style="font-size:15px;font-weight:800;color:var(--text);">Nueva Venta</div><div style="font-size:12px;color:var(--text2);font-weight:600;">Abrir punto de venta</div></div>
    </a>
    <a href="<?= url('clientes.php') ?>" class="svn-card" style="display:flex;align-items:center;gap:15px;padding:18px 20px;text-decoration:none;">
        <div style="width:50px;height:50px;border-radius:14px;background:linear-gradient(135deg,#3B82F6,#60A5FA);color:#fff;display:flex;align-items:center;justify-content:center;font-size:23px;box-shadow:0 8px 16px rgba(59,130,246,.3);"><i class="bi bi-person-plus-fill"></i></div>
        <div><div style="font-size:15px;font-weight:800;color:var(--text);">Nuevo Cliente</div><div style="font-size:12px;color:var(--text2);font-weight:600;">Registrar cliente</div></div>
    </a>
    <a href="<?= url('reparaciones.php') ?>" class="svn-card" style="display:flex;align-items:center;gap:15px;padding:18px 20px;text-decoration:none;">
        <div style="width:50px;height:50px;border-radius:14px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:23px;box-shadow:0 8px 16px rgba(139,92,246,.3);"><i class="bi bi-tools"></i></div>
        <div><div style="font-size:15px;font-weight:800;color:var(--text);">Nueva Reparación</div><div style="font-size:12px;color:var(--text2);font-weight:600;">Recibir equipo</div></div>
    </a>
    <a href="<?= url('reportes.php') ?>" class="svn-card" style="display:flex;align-items:center;gap:15px;padding:18px 20px;text-decoration:none;">
        <div style="width:50px;height:50px;border-radius:14px;background:linear-gradient(135deg,#F59E0B,#FBBF24);color:#fff;display:flex;align-items:center;justify-content:center;font-size:23px;box-shadow:0 8px 16px rgba(245,158,11,.3);"><i class="bi bi-bar-chart-fill"></i></div>
        <div><div style="font-size:15px;font-weight:800;color:var(--text);">Ver Reportes</div><div style="font-size:12px;color:var(--text2);font-weight:600;">Estadísticas y ventas</div></div>
    </a>
</div>

<!-- ============ ÚLTIMAS VENTAS ============ -->
<div class="svn-card" style="overflow:hidden;">
    <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 20px 14px;border-bottom:1px solid var(--border);flex-wrap:wrap;gap:8px;">
        <div><h3 style="margin:0;font-size:15.5px;font-weight:800;color:var(--text);">Últimas Ventas</h3><p style="margin:3px 0 0;font-size:12px;color:var(--text2);">Montos con ITBIS (18%) incluido</p></div>
        <a href="<?= url('facturacion.php') ?>" style="font-size:12.5px;font-weight:700;color:#0DCAA8;text-decoration:none;">Ver todas</a>
    </div>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:720px;">
            <thead>
                <tr style="background:var(--bg);">
                    <th style="padding:12px 20px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">N° Factura</th>
                    <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Cliente</th>
                    <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">NCF</th>
                    <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Tipo</th>
                    <th style="padding:12px 12px;text-align:right;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Total</th>
                    <th style="padding:12px 20px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Estado</th>
                </tr>
            </thead>
            <tbody id="ultimas-body">
                <?php if (empty($ULTIMAS)): ?>
                <tr><td colspan="6" style="padding:26px;text-align:center;color:var(--text2);font-size:13.5px;">No hay ventas en este periodo.</td></tr>
                <?php else: foreach ($ULTIMAS as $v):
                    $esCredito = stripos($v['ncf_tipo'] ?? '', 'cr') !== false || stripos($v['ncf_tipo'] ?? '', 'fiscal') !== false;
                    $tipoColor = $esCredito ? '#3B82F6' : '#8B5CF6';
                    $tipoTxt   = $v['ncf_tipo'] ?: ($esCredito ? 'Crédito Fiscal' : 'Consumo');
                    $estC = svn_color_venta($v['estado']);
                ?>
                <tr style="border-top:1px solid var(--border);">
                    <td style="padding:13px 20px;font-weight:800;font-size:13px;color:var(--text);"><?= e($v['numero']) ?></td>
                    <td style="padding:13px 12px;font-size:13.5px;font-weight:600;color:var(--text);"><?= e($v['cliente_nombre'] ?: 'Cliente de paso') ?></td>
                    <td style="padding:13px 12px;font-size:13px;font-family:monospace;font-weight:700;color:#3B82F6;"><?= e($v['ncf'] ?: '—') ?></td>
                    <td style="padding:13px 12px;"><span style="font-size:11px;font-weight:700;color:<?= $tipoColor ?>;background:rgba(<?= svn_rgb($tipoColor) ?>,.12);padding:3px 9px;border-radius:8px;"><?= e($tipoTxt) ?></span></td>
                    <td style="padding:13px 12px;text-align:right;font-weight:800;font-size:13.5px;color:var(--text);"><?= e(rd($v['total'])) ?></td>
                    <td style="padding:13px 20px;text-align:center;"><span style="font-size:11px;font-weight:700;color:<?= $estC ?>;background:rgba(<?= svn_rgb($estC) ?>,.13);padding:4px 11px;border-radius:8px;text-transform:capitalize;"><?= e($v['estado']) ?></span></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ============ REPARACIONES + STOCK BAJO ============ -->
<div class="svn-lists" style="display:flex;gap:18px;">
    <div class="svn-col svn-card" style="flex:1.5;min-width:0;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 20px 12px;border-bottom:1px solid var(--border);"><h3 style="margin:0;font-size:15.5px;font-weight:800;color:var(--text);">Reparaciones Recientes</h3><a href="<?= url('reparaciones.php') ?>" style="font-size:12.5px;font-weight:700;color:#0DCAA8;text-decoration:none;">Ver todas</a></div>
        <div style="padding:8px 12px;">
            <?php if (empty($REPS)): ?>
            <div style="padding:24px;text-align:center;color:var(--text2);font-size:13.5px;">No hay reparaciones registradas.</div>
            <?php else: foreach ($REPS as $r):
                $col = svn_color_rep($r['estado']); $rgb = svn_rgb($col);
                $equipo = trim(($r['equipo_tipo'] ?? '') . ' ' . ($r['marca'] ?? '') . ' ' . ($r['modelo'] ?? ''));
            ?>
            <div style="display:flex;align-items:center;gap:12px;padding:11px 8px;border-radius:11px;">
                <div style="width:42px;height:42px;border-radius:11px;background:rgba(<?= $rgb ?>,.13);color:<?= $col ?>;display:flex;align-items:center;justify-content:center;font-size:19px;flex-shrink:0;"><i class="bi <?= svn_icono_equipo($r['equipo_tipo']) ?>"></i></div>
                <div style="flex:1;min-width:0;"><div style="font-weight:700;font-size:13.5px;color:var(--text);"><?= e($equipo) ?> · <span style="color:var(--text2);font-weight:600;"><?= e($r['problema'] ?: 'Sin descripción') ?></span></div><div style="font-size:12px;color:var(--text2);"><?= e($r['orden']) ?> · <?= e($r['cliente_nombre'] ?: 'Cliente') ?><?= $r['tecnico'] ? ' · Téc. '.e($r['tecnico']) : '' ?></div></div>
                <span style="font-size:10.5px;font-weight:700;color:<?= $col ?>;background:rgba(<?= $rgb ?>,.14);padding:3px 9px;border-radius:8px;white-space:nowrap;"><?= e($r['estado']) ?></span>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <div class="svn-col svn-card" style="flex:1;min-width:0;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 20px 12px;border-bottom:1px solid var(--border);"><h3 style="margin:0;font-size:15.5px;font-weight:800;color:var(--text);">Productos con Stock Bajo</h3><a href="<?= url('inventario.php') ?>" style="font-size:12.5px;font-weight:700;color:#0DCAA8;text-decoration:none;">Inventario</a></div>
        <div style="padding:8px 12px;">
            <?php if (empty($STOCK)): ?>
            <div style="padding:24px;text-align:center;color:var(--text2);font-size:13.5px;">Todo el inventario está por encima del mínimo. 👍</div>
            <?php else: foreach ($STOCK as $p):
                $agotado = (int)$p['stock'] <= 0;
                $col = $agotado ? '#EF4444' : ((int)$p['stock'] <= (int)$p['stock_minimo']/2 ? '#EF4444' : '#F59E0B');
                $rgb = svn_rgb($col);
            ?>
            <div style="display:flex;align-items:center;gap:12px;padding:11px 8px;border-radius:11px;">
                <div style="width:42px;height:42px;border-radius:11px;background:rgba(<?= $rgb ?>,.13);color:<?= $col ?>;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;"><i class="bi bi-box-seam"></i></div>
                <div style="flex:1;min-width:0;"><div style="font-weight:700;font-size:13.5px;color:var(--text);"><?= e($p['nombre']) ?></div><div style="font-size:12px;color:var(--text2);">Mín. <?= (int)$p['stock_minimo'] ?> uds</div></div>
                <span style="font-size:11px;font-weight:800;color:<?= $col ?>;background:rgba(<?= $rgb ?>,.14);padding:4px 9px;border-radius:8px;"><?= (int)$p['stock'] ?> uds</span>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<?php
// ---------- Datos iniciales para los gráficos (PHP -> JSON) ----------
$datos_js = json_encode([
    'labels'     => $GV['labels'],
    'ventas'     => $GV['ventas'],
    'reps'       => $GV['reps'],
    'rep_labels' => $GR['labels'],
    'rep_series' => $GR['series'],
    'rep_total'  => $GR['total'],
], JSON_UNESCAPED_UNICODE);

$scripts_extra = <<<HTML
<script>
(function(){
  var DASH = {$datos_js};
  var ventasChart = null, repsChart = null;
  // Estado actual de los datos de ventas (cambia con el rango)
  var cur = { labels: DASH.labels, ventas: DASH.ventas, reps: DASH.reps };

  function esDark(){ return document.documentElement.getAttribute('data-theme') === 'dark'; }
  function temaColores(){
    var dark = esDark();
    return {
      txt: dark ? '#94A3B8' : '#6B7280',
      grid: dark ? '#243049' : '#EEF1F5',
      tip: dark ? 'dark' : 'light',
      stroke: dark ? '#16213E' : '#ffffff',
      font: "'Plus Jakarta Sans', sans-serif"
    };
  }

  function opcionesVentas(){
    var t = temaColores();
    return {
      chart:{ height:300, type:'line', fontFamily:t.font, foreColor:t.txt, toolbar:{show:false}, animations:{enabled:true} },
      series:[
        { name:'Ventas (RD\$)', type:'column', data: cur.ventas },
        { name:'Reparaciones', type:'line', data: cur.reps }
      ],
      stroke:{ width:[0,3], curve:'smooth' },
      colors:['#0DCAA8','#8B5CF6'],
      plotOptions:{ bar:{ columnWidth:'52%', borderRadius:5 } },
      dataLabels:{ enabled:false },
      fill:{ opacity:[0.95,1] },
      markers:{ size:0, hover:{ size:5 } },
      xaxis:{ categories: cur.labels, axisBorder:{show:false}, axisTicks:{show:false} },
      yaxis:[
        { labels:{ formatter:function(v){ return 'RD\$'+(v/1000).toFixed(0)+'k'; } } },
        { opposite:true, labels:{ formatter:function(v){ return v.toFixed(0); } } }
      ],
      grid:{ borderColor:t.grid, strokeDashArray:4 },
      legend:{ show:false },
      tooltip:{ theme:t.tip, shared:true, intersect:false,
        y:{ formatter:function(v,o){ return o.seriesIndex===0 ? 'RD\$ '+Number(v).toLocaleString('en-US') : v+' órdenes'; } } }
    };
  }

  function opcionesReps(){
    var t = temaColores();
    return {
      chart:{ height:320, type:'donut', fontFamily:t.font, foreColor:t.txt },
      series: DASH.rep_series,
      labels: DASH.rep_labels,
      colors:['#64748B','#3B82F6','#8B5CF6','#F59E0B','#10B981','#0DCAA8'],
      stroke:{ width:2, colors:[t.stroke] },
      dataLabels:{ enabled:true, formatter:function(v){ return v.toFixed(0)+'%'; }, style:{ fontSize:'11px', fontWeight:700 } },
      legend:{ position:'bottom', fontSize:'12px', itemMargin:{ horizontal:7, vertical:3 } },
      plotOptions:{ pie:{ donut:{ size:'64%', labels:{ show:true, total:{ show:true, label:'Equipos', fontSize:'13px', fontWeight:600, formatter:function(){ return DASH.rep_total; } } } } } },
      tooltip:{ theme:t.tip, y:{ formatter:function(v){ return v+' equipos'; } } }
    };
  }

  function pintar(){
    if(!window.ApexCharts) return;
    if(ventasChart){ try{ventasChart.destroy();}catch(e){} }
    if(repsChart){ try{repsChart.destroy();}catch(e){} }
    ventasChart = new ApexCharts(document.getElementById('svn-chart-sales'), opcionesVentas());
    ventasChart.render();
    repsChart = new ApexCharts(document.getElementById('svn-chart-repairs'), opcionesReps());
    repsChart.render();
  }

  function actualizarVentas(){
    if(ventasChart){
      ventasChart.updateOptions({ xaxis:{ categories: cur.labels } }, false, false);
      ventasChart.updateSeries([
        { name:'Ventas (RD\$)', type:'column', data: cur.ventas },
        { name:'Reparaciones', type:'line', data: cur.reps }
      ], true);
    } else { pintar(); }
  }

  function set(id, val){ var el=document.getElementById(id); if(el) el.textContent = val; }

  // Cargar un rango desde el backend y refrescar TODO el panel
  function cargarRango(rango, boton){
    // estilo activo de los botones
    document.querySelectorAll('.svn-rango').forEach(function(x){
      x.style.background='transparent'; x.style.color='var(--text2)'; x.style.fontWeight='600';
    });
    if(boton){ boton.style.background='linear-gradient(135deg,#0DCAA8,#00B894)'; boton.style.color='#fff'; boton.style.fontWeight='700'; }

    Servinet.ajax('ajax/dashboard.php', { rango: rango }).then(function(r){
      if(!r || !r.ok){ Servinet.error((r&&r.mensaje)||'No se pudieron cargar los datos'); return; }
      var d = r.datos, k = d.kpis;

      // Tarjeta de ventas del periodo
      set('kpi-ventas-val', k.ventas_periodo);
      set('kpi-ventas-label', k.ventas_label);
      set('kpi-ventas-sub', k.ventas_sub_label + ' · ' + k.ventas_prev);
      var badge = document.getElementById('kpi-ventas-badge');
      if(badge){
        var pos = k.ventas_var >= 0;
        badge.style.background = 'rgba('+(pos?'16,185,129':'239,68,68')+',.13)';
        badge.style.color = pos ? '#10B981' : '#EF4444';
        badge.innerHTML = '<i class="bi bi-arrow-'+(pos?'up':'down')+'-right"></i>'+(pos?'+':'')+k.ventas_var+'%';
      }
      // Clientes (nuevos en el periodo)
      var cb=document.getElementById('kpi-cli-badge');
      if(cb){ cb.innerHTML = '<i class="bi bi-arrow-up-right"></i>+'+k.clientes_nuevos; }
      set('kpi-cli-sub', k.clientes_nuevos + ' nuevos en el periodo');
      // Mini KPIs
      set('mini-entregados', k.entregados);
      set('mini-ticket', k.ticket_prom);
      set('mini-ncf', k.ncf_periodo);
      // Resumen financiero
      set('fin-ingresos', d.resumen.ingresos);
      set('fin-itbis', d.resumen.itbis);
      set('fin-utilidad', d.resumen.utilidad);
      // Subtítulo del gráfico
      set('chart-sales-sub', d.grafico_ventas.subtitulo);

      // Gráfico de ventas
      cur = { labels: d.grafico_ventas.labels, ventas: d.grafico_ventas.ventas, reps: d.grafico_ventas.reps };
      actualizarVentas();

      // Tabla de últimas ventas
      pintarUltimas(d.ultimas_ventas);
    });
  }

  function colorEstadoVenta(e){
    var m={pagada:'#10B981',pendiente:'#F59E0B',parcial:'#F59E0B',anulada:'#EF4444'};
    return m[(e||'').toLowerCase()] || '#6B7280';
  }
  function hexRgb(h){ h=h.replace('#',''); return parseInt(h.substr(0,2),16)+','+parseInt(h.substr(2,2),16)+','+parseInt(h.substr(4,2),16); }

  function pintarUltimas(lista){
    var tb = document.getElementById('ultimas-body');
    if(!tb) return;
    if(!lista || !lista.length){
      tb.innerHTML = '<tr><td colspan="6" style="padding:26px;text-align:center;color:var(--text2);font-size:13.5px;">No hay ventas en este periodo.</td></tr>';
      return;
    }
    var html = '';
    lista.forEach(function(v){
      var ec = colorEstadoVenta(v.estado);
      html += '<tr style="border-top:1px solid var(--border);">'
        + '<td style="padding:13px 20px;font-weight:800;font-size:13px;color:var(--text);">'+v.numero+'</td>'
        + '<td style="padding:13px 12px;font-size:13.5px;font-weight:600;color:var(--text);">'+v.cliente+'</td>'
        + '<td style="padding:13px 12px;font-size:13px;font-family:monospace;font-weight:700;color:#3B82F6;">'+v.ncf+'</td>'
        + '<td style="padding:13px 12px;"><span style="font-size:11px;font-weight:700;color:'+v.tipo_color+';background:rgba('+hexRgb(v.tipo_color)+',.12);padding:3px 9px;border-radius:8px;">'+v.tipo+'</span></td>'
        + '<td style="padding:13px 12px;text-align:right;font-weight:800;font-size:13.5px;color:var(--text);">'+v.total+'</td>'
        + '<td style="padding:13px 20px;text-align:center;"><span style="font-size:11px;font-weight:700;color:'+ec+';background:rgba('+hexRgb(ec)+',.13);padding:4px 11px;border-radius:8px;text-transform:capitalize;">'+v.estado+'</span></td>'
        + '</tr>';
    });
    tb.innerHTML = html;
  }

  function esperarApex(){ if(window.ApexCharts){ pintar(); } else { setTimeout(esperarApex,120); } }

  document.addEventListener('DOMContentLoaded', function(){
    esperarApex();
    document.querySelectorAll('.svn-rango').forEach(function(b){
      b.addEventListener('click', function(){ cargarRango(b.getAttribute('data-rango'), b); });
    });
  });
  document.addEventListener('servinet:tema', function(){ pintar(); });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
