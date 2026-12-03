<?php
/**
 * =====================================================================
 *  SERVINET · includes/sidebar.php
 *  Menú lateral oscuro (zona reutilizable) — idéntico a las maquetas.
 * ---------------------------------------------------------------------
 *  Recorre los grupos y enlaces del menú. Marca como activo el enlace
 *  de la página actual y oculta los módulos que el rol no puede ver
 *  (según la tabla `permisos`, vía la función puede()).
 *  Se incluye desde includes/header.php.
 * =====================================================================
 */
if (!function_exists('puede')) {
    require_once __DIR__ . '/auth.php';
}

/**
 * Estructura del menú: grupos -> enlaces.
 * Cada enlace: [clave_modulo, archivo.php, icono, etiqueta]
 * La "clave_modulo" coincide con la tabla `modulos` para los permisos.
 */
$svn_menu = [
    'PRINCIPAL' => [
        ['dashboard',     'dashboard.php',      'bi-grid-1x2-fill',     'Dashboard'],
        ['pos',           'pos.php',            'bi-bag-check',         'Ventas / POS'],
        ['reparaciones',  'reparaciones.php',   'bi-tools',             'Reparaciones'],
        ['cotizaciones',  'cotizaciones.php',   'bi-file-earmark-text', 'Cotizaciones'],
    ],
    'INVENTARIO' => [
        ['productos',     'productos.php',      'bi-box-seam',          'Productos'],
        ['inventario',    'inventario.php',     'bi-boxes',             'Inventario'],
        ['compras',       'compras.php',        'bi-cart-plus',         'Compras'],
        ['proveedores',   'proveedores.php',    'bi-truck',             'Proveedores'],
    ],
    'FACTURACIÓN' => [
        ['facturacion',   'facturacion.php',    'bi-receipt',           'Facturación'],
    ],
    'FINANZAS' => [
        ['caja',          'caja.php',           'bi-cash-coin',         'Caja y Tesorería'],
        ['gastos',        'gastos.php',         'bi-wallet2',           'Gastos Operativos'],
        ['cuentas_cobrar','cuentas-cobrar.php', 'bi-arrow-down-circle', 'Cuentas por Cobrar'],
        ['cuentas_pagar', 'cuentas-pagar.php',  'bi-arrow-up-circle',   'Cuentas por Pagar'],
    ],
    'PERSONAL' => [
        ['empleados',     'empleados.php',      'bi-people',            'Empleados'],
        ['nomina',        'nomina.php',         'bi-cash-stack',        'Nómina'],
    ],
    'CRM Y MARKETING' => [
        ['clientes',      'clientes.php',       'bi-person-vcard',      'Clientes'],
        ['marketing',     'marketing.php',      'bi-megaphone',         'Marketing'],
    ],
    'REPORTES' => [
        ['reportes',      'reportes.php',       'bi-bar-chart',         'Reportes'],
        ['asistente_ia',  'asistente-ia.php',   'bi-robot',             'Asistente IA'],
    ],
    'CONFIGURACIÓN' => [
        ['usuarios',      'usuarios.php',       'bi-person-gear',       'Usuarios'],
        ['configuracion', 'configuracion.php',  'bi-gear',              'Configuración'],
    ],
];
?>
<!-- fondo oscuro del menú móvil -->
<div class="svn-backdrop"></div>

<!-- ============ SIDEBAR ============ -->
<aside class="svn-sidebar">
    <!-- logo / marca -->
    <div style="display:flex;align-items:center;gap:12px;padding:20px 20px 16px;">
        <div style="width:42px;height:42px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);display:flex;align-items:center;justify-content:center;box-shadow:0 8px 18px rgba(13,202,168,.4);">
            <i class="bi bi-cpu-fill" style="color:#fff;font-size:22px;"></i>
        </div>
        <div style="line-height:1.1;">
            <div style="color:#fff;font-weight:800;font-size:17px;letter-spacing:-.3px;">Servinet</div>
            <div style="color:#0DCAA8;font-weight:700;font-size:11px;letter-spacing:1.5px;">Taller</div>
        </div>
    </div>

    <!-- navegación -->
    <nav class="svn-nav" style="flex:1;overflow-y:auto;padding:4px 12px 24px;">
        <?php foreach ($svn_menu as $grupo => $enlaces): ?>
            <?php
            // Mostrar solo los enlaces visibles para el rol actual
            $visibles = array_filter($enlaces, function ($e) {
                return puede($e[0], 'ver');
            });
            if (empty($visibles)) {
                continue; // si el grupo queda vacío, no se muestra el título
            }
            ?>
            <div class="svn-nav-group"><?= e($grupo) ?></div>
            <?php foreach ($visibles as $e): ?>
                <?php list($clave, $archivo, $icono, $etiqueta) = $e; ?>
                <a href="<?= e($archivo) ?>" class="<?= activo_si($archivo) ?>">
                    <i class="bi <?= e($icono) ?>"></i><?= e($etiqueta) ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
</aside>
