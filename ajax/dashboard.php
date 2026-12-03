<?php
/**
 * =====================================================================
 *  SERVINET · ajax/dashboard.php
 *  Datos y gráficos del panel principal — TODO depende del RANGO de
 *  fechas elegido (Hoy / Esta semana / Este mes / Este año) y se lee
 *  100% desde la base de datos.
 * ---------------------------------------------------------------------
 *  Doble papel:
 *   1) ENDPOINT AJAX: al llamarse directamente devuelve en JSON los
 *      KPIs, los dos gráficos, el resumen financiero y las últimas
 *      ventas del rango pedido. Lo usa el botón de rango del panel.
 *   2) LIBRERÍA: si dashboard.php lo incluye con la constante
 *      SVN_DASHBOARD_INCLUDE definida, solo expone las funciones.
 * =====================================================================
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/conexion.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';

/* ---------------------------------------------------------------------
 *  Normaliza el rango recibido (evita valores inesperados).
 * ------------------------------------------------------------------- */
if (!function_exists('dash_rango_valido')) {
    function dash_rango_valido(string $rango): string
    {
        $ok = ['Hoy', 'Esta semana', 'Este mes', 'Este año'];
        return in_array($rango, $ok, true) ? $rango : 'Este mes';
    }
}

/* ---------------------------------------------------------------------
 *  Devuelve la condición SQL del rango ACTUAL y del rango ANTERIOR
 *  (mismo periodo desplazado) para comparar y sacar el % de variación.
 *  $col = columna de fecha de la tabla.
 * ------------------------------------------------------------------- */
if (!function_exists('dash_cond')) {
    function dash_cond(string $rango, string $col = 'fecha'): array
    {
        switch ($rango) {
            case 'Hoy':
                return [
                    'actual'   => "DATE($col) = CURDATE()",
                    'anterior' => "DATE($col) = (CURDATE() - INTERVAL 1 DAY)",
                ];
            case 'Esta semana':
                return [
                    'actual'   => "YEARWEEK($col, 1) = YEARWEEK(CURDATE(), 1)",
                    'anterior' => "YEARWEEK($col, 1) = YEARWEEK(CURDATE() - INTERVAL 7 DAY, 1)",
                ];
            case 'Este año':
                return [
                    'actual'   => "YEAR($col) = YEAR(CURDATE())",
                    'anterior' => "YEAR($col) = YEAR(CURDATE()) - 1",
                ];
            case 'Este mes':
            default:
                return [
                    'actual'   => "YEAR($col) = YEAR(CURDATE()) AND MONTH($col) = MONTH(CURDATE())",
                    'anterior' => "YEAR($col) = YEAR(CURDATE() - INTERVAL 1 MONTH) AND MONTH($col) = MONTH(CURDATE() - INTERVAL 1 MONTH)",
                ];
        }
    }
}

/* ---------------------------------------------------------------------
 *  Etiquetas para la tarjeta de ventas, según el rango.
 * ------------------------------------------------------------------- */
if (!function_exists('dash_etiquetas')) {
    function dash_etiquetas(string $rango): array
    {
        $m = [
            'Hoy'         => ['Ventas de Hoy',      'vs. ayer'],
            'Esta semana' => ['Ventas de la Semana','vs. semana anterior'],
            'Este mes'    => ['Ventas del Mes',     'vs. mes anterior'],
            'Este año'    => ['Ventas del Año',     'vs. año anterior'],
        ];
        return $m[$rango] ?? $m['Este mes'];
    }
}

/* ---------------------------------------------------------------------
 *  1) TARJETAS KPI (6 grandes + 4 mini), filtradas por rango.
 * ------------------------------------------------------------------- */
if (!function_exists('dash_kpis')) {
    function dash_kpis(string $rango = 'Este mes'): array
    {
        $rango = dash_rango_valido($rango);
        $c = dash_cond($rango, 'fecha');

        // --- Ventas del periodo y del periodo anterior (para el %) ---
        $ventas_periodo = (float) db_valor(
            "SELECT COALESCE(SUM(total),0) FROM ventas
              WHERE estado <> 'anulada' AND {$c['actual']}"
        );
        $ventas_prev = (float) db_valor(
            "SELECT COALESCE(SUM(total),0) FROM ventas
              WHERE estado <> 'anulada' AND {$c['anterior']}"
        );
        $var = $ventas_prev > 0
            ? round((($ventas_periodo - $ventas_prev) / $ventas_prev) * 100)
            : ($ventas_periodo > 0 ? 100 : 0);

        list($lbl_ventas, $lbl_prev) = dash_etiquetas($rango);

        // --- Ventas del año (tarjeta fija) ---
        $ventas_anio = (float) db_valor(
            "SELECT COALESCE(SUM(total),0) FROM ventas
              WHERE estado <> 'anulada' AND YEAR(fecha)=YEAR(CURDATE())"
        );

        // --- Cantidad de ventas y ticket promedio del periodo ---
        $num_ventas = (int) db_valor(
            "SELECT COUNT(*) FROM ventas
              WHERE estado <> 'anulada' AND {$c['actual']}"
        );
        $ticket_prom = $num_ventas > 0 ? $ventas_periodo / $num_ventas : 0;

        // --- Clientes ---
        $clientes_total = (int) db_valor("SELECT COUNT(*) FROM clientes");
        $clientes_nuevos = (int) db_valor(
            "SELECT COUNT(*) FROM clientes WHERE " . dash_cond($rango, 'creado')['actual']
        );

        // --- Reparaciones (estado actual, no depende del rango) ---
        $rep_activas = (int) db_valor(
            "SELECT COUNT(*) FROM reparaciones WHERE estado NOT IN ('Entregado','Cancelado')"
        );
        $rep_repuestos = (int) db_valor(
            "SELECT COUNT(*) FROM reparaciones WHERE estado='Esperando repuestos'"
        );

        // --- Cuentas por cobrar (estado actual) ---
        $cxc_total = (float) db_valor(
            "SELECT COALESCE(SUM(balance),0) FROM cuentas_cobrar WHERE estado <> 'saldado'"
        );
        $cxc_facturas = (int) db_valor(
            "SELECT COUNT(*) FROM cuentas_cobrar WHERE balance > 0"
        );

        // --- Productos con stock bajo (estado actual) ---
        $stock_bajo = (int) db_valor(
            "SELECT COUNT(*) FROM productos WHERE estatus='activo' AND stock <= stock_minimo"
        );

        // --- Mini KPIs ---
        $cot_pendientes = (int) db_valor(
            "SELECT COUNT(*) FROM cotizaciones WHERE estado IN ('Borrador','Enviada')"
        );
        $entregados_periodo = (int) db_valor(
            "SELECT COUNT(*) FROM reparaciones
              WHERE estado='Entregado' AND " . dash_cond($rango, 'fecha_entrega')['actual']
        );
        $ncf_periodo = (int) db_valor(
            "SELECT COUNT(*) FROM ventas
              WHERE ncf IS NOT NULL AND ncf <> '' AND {$c['actual']}"
        );

        return [
            'rango'            => $rango,
            'ventas_periodo'   => $ventas_periodo,
            'ventas_var'       => $var,
            'ventas_prev'      => $ventas_prev,
            'ventas_label'     => $lbl_ventas,
            'ventas_sub_label' => $lbl_prev,
            'num_ventas'       => $num_ventas,
            'ventas_anio'      => $ventas_anio,
            'clientes_total'   => $clientes_total,
            'clientes_nuevos'  => $clientes_nuevos,
            'rep_activas'      => $rep_activas,
            'rep_repuestos'    => $rep_repuestos,
            'cxc_total'        => $cxc_total,
            'cxc_facturas'     => $cxc_facturas,
            'stock_bajo'       => $stock_bajo,
            'cot_pendientes'   => $cot_pendientes,
            'entregados'       => $entregados_periodo,
            'ticket_prom'      => $ticket_prom,
            'ncf_periodo'      => $ncf_periodo,
        ];
    }
}

/* ---------------------------------------------------------------------
 *  2) GRÁFICO de ventas + reparaciones, ADAPTADO al rango:
 *     - Hoy        -> por hora (0–23 h)
 *     - Esta semana-> por día (Lun–Dom)
 *     - Este mes   -> por día del mes (1–N)
 *     - Este año   -> por mes (Ene–Dic)
 * ------------------------------------------------------------------- */
if (!function_exists('dash_grafico_ventas')) {
    function dash_grafico_ventas(string $rango = 'Este mes'): array
    {
        $rango = dash_rango_valido($rango);

        if ($rango === 'Hoy') {
            $labels = [];
            for ($h = 0; $h < 24; $h++) $labels[] = str_pad($h, 2, '0', STR_PAD_LEFT) . 'h';
            $ventas = array_fill(0, 24, 0.0);
            $reps   = array_fill(0, 24, 0);
            foreach (db_todo("SELECT HOUR(fecha) h, COALESCE(SUM(total),0) t FROM ventas
                               WHERE estado<>'anulada' AND DATE(fecha)=CURDATE() GROUP BY HOUR(fecha)") as $r) {
                $ventas[(int)$r['h']] = (float)$r['t'];
            }
            foreach (db_todo("SELECT HOUR(fecha_ingreso) h, COUNT(*) c FROM reparaciones
                               WHERE DATE(fecha_ingreso)=CURDATE() GROUP BY HOUR(fecha_ingreso)") as $r) {
                $reps[(int)$r['h']] = (int)$r['c'];
            }
            return ['labels'=>$labels, 'ventas'=>array_values($ventas), 'reps'=>array_values($reps),
                    'subtitulo'=>'Por hora · ' . fecha(hoy())];
        }

        if ($rango === 'Esta semana') {
            $labels = ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'];
            $ventas = array_fill(0, 7, 0.0);
            $reps   = array_fill(0, 7, 0);
            // WEEKDAY: 0=Lunes ... 6=Domingo
            foreach (db_todo("SELECT WEEKDAY(fecha) d, COALESCE(SUM(total),0) t FROM ventas
                               WHERE estado<>'anulada' AND YEARWEEK(fecha,1)=YEARWEEK(CURDATE(),1)
                               GROUP BY WEEKDAY(fecha)") as $r) {
                $ventas[(int)$r['d']] = (float)$r['t'];
            }
            foreach (db_todo("SELECT WEEKDAY(fecha_ingreso) d, COUNT(*) c FROM reparaciones
                               WHERE YEARWEEK(fecha_ingreso,1)=YEARWEEK(CURDATE(),1)
                               GROUP BY WEEKDAY(fecha_ingreso)") as $r) {
                $reps[(int)$r['d']] = (int)$r['c'];
            }
            return ['labels'=>$labels, 'ventas'=>array_values($ventas), 'reps'=>array_values($reps),
                    'subtitulo'=>'Por día · Semana actual'];
        }

        if ($rango === 'Este mes') {
            $dias = (int) date('t');
            $labels = [];
            for ($d = 1; $d <= $dias; $d++) $labels[] = (string)$d;
            $ventas = array_fill(1, $dias, 0.0);
            $reps   = array_fill(1, $dias, 0);
            foreach (db_todo("SELECT DAY(fecha) d, COALESCE(SUM(total),0) t FROM ventas
                               WHERE estado<>'anulada' AND YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())
                               GROUP BY DAY(fecha)") as $r) {
                $ventas[(int)$r['d']] = (float)$r['t'];
            }
            foreach (db_todo("SELECT DAY(fecha_ingreso) d, COUNT(*) c FROM reparaciones
                               WHERE YEAR(fecha_ingreso)=YEAR(CURDATE()) AND MONTH(fecha_ingreso)=MONTH(CURDATE())
                               GROUP BY DAY(fecha_ingreso)") as $r) {
                $reps[(int)$r['d']] = (int)$r['c'];
            }
            return ['labels'=>$labels, 'ventas'=>array_values($ventas), 'reps'=>array_values($reps),
                    'subtitulo'=>'Por día · ' . ucfirst(strftime_es()) ];
        }

        // Este año -> por mes
        $labels = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
        $ventas = array_fill(1, 12, 0.0);
        $reps   = array_fill(1, 12, 0);
        foreach (db_todo("SELECT MONTH(fecha) m, COALESCE(SUM(total),0) t FROM ventas
                           WHERE estado<>'anulada' AND YEAR(fecha)=YEAR(CURDATE()) GROUP BY MONTH(fecha)") as $r) {
            $ventas[(int)$r['m']] = (float)$r['t'];
        }
        foreach (db_todo("SELECT MONTH(fecha_ingreso) m, COUNT(*) c FROM reparaciones
                           WHERE YEAR(fecha_ingreso)=YEAR(CURDATE()) GROUP BY MONTH(fecha_ingreso)") as $r) {
            $reps[(int)$r['m']] = (int)$r['c'];
        }
        return ['labels'=>$labels, 'ventas'=>array_values($ventas), 'reps'=>array_values($reps),
                'subtitulo'=>'Por mes · Año ' . date('Y')];
    }
}

/** Nombre del mes actual en español (para subtítulos). */
if (!function_exists('strftime_es')) {
    function strftime_es(): string
    {
        $meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto',
                  'septiembre','octubre','noviembre','diciembre'];
        return $meses[(int)date('n') - 1] . ' ' . date('Y');
    }
}

/* ---------------------------------------------------------------------
 *  3) GRÁFICO: Reparaciones por estado (dona). Estado actual.
 * ------------------------------------------------------------------- */
if (!function_exists('dash_grafico_reparaciones')) {
    function dash_grafico_reparaciones(): array
    {
        $estados = ['Recibido', 'En diagnóstico', 'En reparación',
                    'Esperando repuestos', 'Reparado', 'Entregado'];
        $conteo = array_fill_keys($estados, 0);
        foreach (db_todo("SELECT estado, COUNT(*) c FROM reparaciones GROUP BY estado") as $r) {
            if (isset($conteo[$r['estado']])) $conteo[$r['estado']] = (int)$r['c'];
        }
        return ['labels'=>$estados, 'series'=>array_values($conteo), 'total'=>array_sum($conteo)];
    }
}

/* ---------------------------------------------------------------------
 *  4) RESUMEN FINANCIERO del periodo (pie del gráfico de ventas).
 * ------------------------------------------------------------------- */
if (!function_exists('dash_resumen_financiero')) {
    function dash_resumen_financiero(string $rango = 'Este mes'): array
    {
        $rango = dash_rango_valido($rango);
        $c = dash_cond($rango, 'fecha');

        $f = db_uno(
            "SELECT COALESCE(SUM(total),0) ingresos, COALESCE(SUM(itbis),0) itbis
               FROM ventas WHERE estado <> 'anulada' AND {$c['actual']}"
        ) ?: ['ingresos'=>0, 'itbis'=>0];

        $cv = dash_cond($rango, 'v.fecha');
        $utilidad = (float) db_valor(
            "SELECT COALESCE(SUM(vd.cantidad * (vd.precio - COALESCE(p.precio_compra,0)) - vd.descuento),0)
               FROM venta_detalle vd
               JOIN ventas v     ON v.id = vd.venta_id
          LEFT JOIN productos p   ON p.id = vd.producto_id
              WHERE v.estado <> 'anulada' AND {$cv['actual']}"
        );

        return ['ingresos'=>(float)$f['ingresos'], 'itbis'=>(float)$f['itbis'], 'utilidad'=>$utilidad];
    }
}

/* ---------------------------------------------------------------------
 *  5) LISTAS
 * ------------------------------------------------------------------- */
if (!function_exists('dash_ultimas_ventas')) {
    function dash_ultimas_ventas(string $rango = 'Este mes', int $limite = 5): array
    {
        $rango = dash_rango_valido($rango);
        $c = dash_cond($rango, 'fecha');
        return db_todo(
            "SELECT numero, cliente_nombre, ncf, ncf_tipo, total, estado, fecha
               FROM ventas
              WHERE {$c['actual']}
              ORDER BY fecha DESC, id DESC
              LIMIT " . (int)$limite
        );
    }
}

if (!function_exists('dash_reparaciones_recientes')) {
    function dash_reparaciones_recientes(int $limite = 5): array
    {
        return db_todo(
            "SELECT r.orden, r.equipo_tipo, r.marca, r.modelo, r.problema,
                    r.estado, r.cliente_nombre, e.nombre AS tecnico
               FROM reparaciones r
          LEFT JOIN empleados e ON e.id = r.tecnico_id
              ORDER BY r.fecha_ingreso DESC, r.id DESC
              LIMIT " . (int)$limite
        );
    }
}

if (!function_exists('dash_stock_bajo')) {
    function dash_stock_bajo(int $limite = 5): array
    {
        return db_todo(
            "SELECT p.nombre, p.stock, p.stock_minimo, c.nombre AS categoria
               FROM productos p
          LEFT JOIN categorias c ON c.id = p.categoria_id
              WHERE p.estatus='activo' AND p.stock <= p.stock_minimo
              ORDER BY (p.stock - p.stock_minimo) ASC, p.stock ASC
              LIMIT " . (int)$limite
        );
    }
}

/* ---------------------------------------------------------------------
 *  Salida JSON (solo cuando se llama directamente como AJAX).
 *  Devuelve TODO lo que cambia al elegir un rango, ya formateado para
 *  que el navegador solo tenga que pintar.
 * ------------------------------------------------------------------- */
if (!defined('SVN_DASHBOARD_INCLUDE')) {
    requerir_login();
    requerir_permiso('dashboard', 'ver');

    $rango = dash_rango_valido(post('rango', get('rango', 'Este mes')));

    $K   = dash_kpis($rango);
    $GV  = dash_grafico_ventas($rango);
    $FIN = dash_resumen_financiero($rango);
    $UV  = dash_ultimas_ventas($rango, 5);

    // Pre-formatear las últimas ventas para la tabla
    $ventas_fmt = [];
    foreach ($UV as $v) {
        $esCredito = stripos(($v['ncf_tipo'] ?? ''), 'cr') !== false
                  || stripos(($v['ncf_tipo'] ?? ''), 'fiscal') !== false;
        $ventas_fmt[] = [
            'numero'   => $v['numero'],
            'cliente'  => $v['cliente_nombre'] ?: 'Cliente de paso',
            'ncf'      => $v['ncf'] ?: '—',
            'tipo'     => $v['ncf_tipo'] ?: ($esCredito ? 'Crédito Fiscal' : 'Consumo'),
            'tipo_color' => $esCredito ? '#3B82F6' : '#8B5CF6',
            'total'    => rd($v['total']),
            'estado'   => $v['estado'],
        ];
    }

    json_ok([
        'rango'       => $rango,
        'kpis'        => [
            'ventas_periodo'   => rd($K['ventas_periodo']),
            'ventas_var'       => $K['ventas_var'],
            'ventas_prev'      => rd($K['ventas_prev']),
            'ventas_label'     => $K['ventas_label'],
            'ventas_sub_label' => $K['ventas_sub_label'],
            'clientes_nuevos'  => $K['clientes_nuevos'],
            'entregados'       => $K['entregados'],
            'ticket_prom'      => rd($K['ticket_prom']),
            'ncf_periodo'      => $K['ncf_periodo'],
        ],
        'grafico_ventas' => $GV,
        'resumen'     => [
            'ingresos' => rd($FIN['ingresos']),
            'itbis'    => rd($FIN['itbis']),
            'utilidad' => rd($FIN['utilidad']),
        ],
        'ultimas_ventas' => $ventas_fmt,
    ], 'Datos del panel · ' . $rango);
}
