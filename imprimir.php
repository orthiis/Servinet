<?php
/**
 * =====================================================================
 *  SERVINET · imprimir.php
 *  Impresión TÉRMICA 80mm (rollo continuo) para todos los documentos:
 *    - tipo=venta       -> Factura de venta   (?detallada=0 para versión normal)
 *    - tipo=cobro       -> Recibo de cobro
 *    - tipo=cotizacion  -> Cotización
 *    - tipo=reparacion  -> Orden de servicio / reparación
 *  Uso: imprimir.php?tipo=venta&id=123   ·   &print=1 para auto-imprimir
 * =====================================================================
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

requerir_login();

$tipo      = strtolower((string) get('tipo', 'venta'));
$id        = a_entero(get('id', 0));
$detallada = !(isset($_GET['detallada']) && $_GET['detallada'] === '0');
$autoPrint = get('print', '') === '1';

$emp = empresa();

/* Mapas de texto reutilizables */
$metodoTxt = [
    'efectivo' => 'Efectivo', 'tarjeta' => 'Tarjeta',
    'tarjeta_credito' => 'Tarjeta de crédito', 'tarjeta_debito' => 'Tarjeta de débito',
    'transferencia' => 'Transferencia', 'cheque' => 'Cheque', 'mixto' => 'Pago mixto',
];
$mtd = fn($k) => $metodoTxt[strtolower((string)$k)] ?? ucfirst((string)$k);

/* Cargar el documento según su tipo */
$doc = null; $volver = 'dashboard.php'; $tituloDoc = 'DOCUMENTO';
switch ($tipo) {

    case 'venta':
        requerir_permiso('pos', 'ver');
        $volver = 'pos.php'; $tituloDoc = $detallada ? 'FACTURA' : 'FACTURA (RESUMEN)';
        $doc = db_uno(
            "SELECT v.*, u.nombre AS cajero,
                    c.rnc_cedula AS cli_rnc, c.telefono AS cli_tel, c.direccion AS cli_dir, c.email AS cli_email
               FROM ventas v
               LEFT JOIN usuarios u ON u.id = v.usuario_id
               LEFT JOIN clientes c ON c.id = v.cliente_id
              WHERE v.id = ?", [$id]);
        if ($doc) $doc['detalle'] = db_todo("SELECT * FROM venta_detalle WHERE venta_id = ? ORDER BY id", [$id]);
        break;

    case 'cobro':
        requerir_permiso('cuentas_cobrar', 'ver');
        $volver = 'cuentas-cobrar.php'; $tituloDoc = 'RECIBO DE COBRO';
        $doc = db_uno(
            "SELECT co.*, cc.numero_factura, cc.balance AS cuenta_balance, cc.venta_id,
                    c.nombre AS cli_nombre, c.rnc_cedula AS cli_rnc, c.telefono AS cli_tel, c.direccion AS cli_dir,
                    u.nombre AS cajero
               FROM cobros co
               LEFT JOIN cuentas_cobrar cc ON cc.id = co.cuenta_id
               LEFT JOIN clientes c ON c.id = co.cliente_id
               LEFT JOIN usuarios u ON u.id = co.usuario_id
              WHERE co.id = ?", [$id]);
        break;

    case 'cotizacion':
        requerir_permiso('cotizaciones', 'ver');
        $volver = 'cotizaciones.php'; $tituloDoc = 'COTIZACIÓN';
        $doc = db_uno(
            "SELECT ct.*, u.nombre AS cajero,
                    c.rnc_cedula AS cli_rnc, c.telefono AS cli_tel, c.direccion AS cli_dir, c.email AS cli_email
               FROM cotizaciones ct
               LEFT JOIN usuarios u ON u.id = ct.vendedor_id
               LEFT JOIN clientes c ON c.id = ct.cliente_id
              WHERE ct.id = ?", [$id]);
        if ($doc) $doc['detalle'] = db_todo("SELECT * FROM cotizacion_detalle WHERE cotizacion_id = ? ORDER BY id", [$id]);
        break;

    case 'reparacion':
        requerir_permiso('reparaciones', 'ver');
        $volver = 'reparaciones.php'; $tituloDoc = 'ORDEN DE SERVICIO';
        $doc = db_uno(
            "SELECT r.*, e.nombre AS tecnico,
                    c.rnc_cedula AS cli_rnc, c.direccion AS cli_dir, c.email AS cli_email
               FROM reparaciones r
               LEFT JOIN empleados e ON e.id = r.tecnico_id
               LEFT JOIN clientes c ON c.id = r.cliente_id
              WHERE r.id = ?", [$id]);
        if ($doc) $doc['historial'] = db_todo(
            "SELECT h.*, u.nombre AS usuario FROM reparacion_historial h
               LEFT JOIN usuarios u ON u.id = h.usuario_id
              WHERE h.reparacion_id = ? ORDER BY h.fecha ASC, h.id ASC", [$id]);
        break;

    default:
        http_response_code(400); echo 'Tipo de documento no válido.'; exit;
}

if (!$doc) { http_response_code(404); echo 'Documento no encontrado.'; exit; }

/* Helper de vista: fila de dos columnas */
function filaT($k, $v) { return '<div class="row"><span class="k">'.$k.'</span><span class="v">'.$v.'</span></div>'; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($tituloDoc) ?> · <?= e($doc['numero'] ?? $doc['orden'] ?? ('#'.$id)) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <style>
    *{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:'Segoe UI',system-ui,sans-serif;background:#e9edf2;padding:22px 12px;color:#111;}
    .acciones{max-width:320px;margin:0 auto 16px;display:flex;gap:8px;justify-content:center;flex-wrap:wrap;}
    .btn{border:none;border-radius:9px;padding:9px 14px;font-weight:700;font-size:12.5px;cursor:pointer;font-family:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:6px;}
    .btn-p{background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;}
    .btn-s{background:#fff;border:1px solid #d5dbe3;color:#1F2937;}

    /* ===== Ticket térmico 80mm ===== */
    .ticket{
      width:80mm;max-width:80mm;margin:0 auto;background:#fff;color:#000;
      font-family:'Courier New',Courier,monospace;font-size:12px;line-height:1.42;
      padding:6mm 4mm;box-shadow:0 6px 22px rgba(8,12,24,.14);
    }
    .ticket .c{text-align:center;}
    .ticket .b{font-weight:700;}
    .ticket .big{font-size:13.5px;font-weight:700;}
    .ticket .sep{border-top:1px solid #000;margin:5px 0;}
    .ticket .sep.dash{border-top:1px dashed #000;}
    .ticket .sep.dbl{border-top:3px double #000;}
    .ticket .row{display:flex;justify-content:space-between;gap:8px;}
    .ticket .row .k{white-space:nowrap;}
    .ticket .row .v{text-align:right;font-weight:700;}
    .ticket .sec{text-align:center;font-weight:700;letter-spacing:1px;margin:2px 0;}
    .ticket .name{font-weight:700;text-transform:uppercase;}
    .ticket .ind{padding-left:10px;}
    .ticket .wrap{white-space:pre-wrap;word-break:break-word;}
    .ticket .sp8{height:8px;}
    .ticket .sp4{height:4px;}
    .ticket table{width:100%;border-collapse:collapse;}
    .ticket th{text-align:left;font-size:10.5px;text-transform:uppercase;border-bottom:1px solid #000;padding:2px 0;}
    .ticket td{font-size:11.5px;padding:2px 0;vertical-align:top;}

    @media print{
      @page{ size:80mm auto; margin:0; }
      html,body{background:#fff;padding:0;margin:0;width:80mm;-webkit-print-color-adjust:exact;print-color-adjust:exact;}
      .acciones{display:none !important;}
      .ticket{box-shadow:none;width:80mm;max-width:80mm;margin:0 !important;padding:2mm 3mm 8mm;-webkit-print-color-adjust:exact;print-color-adjust:exact;}
    }
  </style>
</head>
<body>
  <div class="acciones">
    <a href="<?= e($volver) ?>" class="btn btn-s"><i class="bi bi-arrow-left"></i> Volver</a>
    <?php if ($tipo === 'venta'): ?>
      <a href="?tipo=venta&id=<?= $id ?>&detallada=<?= $detallada ? '0' : '1' ?>" class="btn btn-s"><i class="bi bi-file-earmark-text"></i> <?= $detallada ? 'Resumen' : 'Detallada' ?></a>
    <?php endif; ?>
    <button onclick="window.print()" class="btn btn-p"><i class="bi bi-printer"></i> Imprimir</button>
  </div>

  <div class="ticket">
    <!-- ===== ENCABEZADO EMPRESA ===== -->
    <div class="c big"><?= e(mb_strtoupper($emp['nombre'] ?? EMPRESA_NOMBRE)) ?></div>
    <?php if (!empty($emp['eslogan'])): ?><div class="c"><?= e($emp['eslogan']) ?></div><?php endif; ?>
    <div class="sep"></div>
    <?php
      $dir = trim(($emp['direccion'] ?? '') . (!empty($emp['ciudad']) ? ', '.$emp['ciudad'] : ''));
      if ($dir): ?><div class="c"><?= e($dir) ?></div><?php endif; ?>
    <?php if (!empty($emp['telefono'])): ?><div class="c">Tel: <?= e($emp['telefono']) ?><?= !empty($emp['telefono2']) ? ' / '.e($emp['telefono2']) : '' ?></div><?php endif; ?>
    <?php if (!empty($emp['email'])): ?><div class="c"><?= e($emp['email']) ?></div><?php endif; ?>
    <div class="c">RNC: <?= e($emp['rnc'] ?? EMPRESA_RNC) ?></div>
    <div class="sep"></div>
    <div class="sp4"></div>

<?php if ($tipo === 'venta'): /* ================= FACTURA DE VENTA ================= */
    $esCredito = strtolower((string)$doc['tipo_pago']) === 'credito';
    $estadoTxt = ['pagada'=>'Pagada','pendiente'=>'Pendiente','anulada'=>'Anulada','parcial'=>'Parcial'];
?>
    <div class="c b">FACTURA: <?= e($doc['numero']) ?></div>
    <?php if (!empty($doc['ncf'])): ?><div class="c">NCF: <?= e($doc['ncf']) ?></div><?php endif; ?>
    <div class="c">ESTADO: <?= e(mb_strtoupper($estadoTxt[strtolower((string)$doc['estado'])] ?? $doc['estado'])) ?></div>
    <div class="sep dash"></div>
    <?= filaT('Fecha:', e(fecha_hora($doc['fecha']))) ?>
    <?= filaT('Tipo:', e(ucfirst($doc['tipo_pago'])) . ($doc['ncf_tipo'] ? ' · '.e($doc['ncf_tipo']) : '')) ?>
    <?= filaT('Método:', e($mtd($doc['metodo_pago']))) ?>
    <?php if (!empty($doc['cajero'])): ?><?= filaT('Atendió:', e($doc['cajero'])) ?><?php endif; ?>
    <div class="sep"></div>
    <div class="sp4"></div>

    <div class="sec">CLIENTE</div>
    <div class="sep dash"></div>
    <div class="c name"><?= e($doc['cliente_nombre'] ?: 'Cliente de paso') ?></div>
    <div class="sp4"></div>
    <?php if (!empty($doc['cli_rnc'])): ?><?= filaT('RNC/Cédula:', e($doc['cli_rnc'])) ?><?php endif; ?>
    <?php if (!empty($doc['cli_tel'])): ?><?= filaT('Teléfono:', e($doc['cli_tel'])) ?><?php endif; ?>
    <?php if (!empty($doc['cli_dir'])): ?><?= filaT('Dirección:', e($doc['cli_dir'])) ?><?php endif; ?>
    <div class="sep"></div>
    <div class="sp4"></div>

    <div class="sec">DETALLE</div>
    <div class="sep"></div>
    <?php if ($detallada): ?>
      <table>
        <thead><tr><th>Descripción</th><th style="text-align:center;">Cant</th><th style="text-align:right;">Importe</th></tr></thead>
        <tbody>
        <?php foreach (($doc['detalle'] ?? []) as $l): ?>
          <tr>
            <td class="wrap"><?= e($l['descripcion']) ?><br><span style="color:#333;">&nbsp;&nbsp;<?= (float)$l['cantidad'] ?> x <?= e(rd($l['precio'], false)) ?><?= ((float)$l['descuento']>0)?' - '.e(rd($l['descuento'],false)):'' ?></span></td>
            <td style="text-align:center;"><?= (float)$l['cantidad'] ?></td>
            <td style="text-align:right;font-weight:700;"><?= e(rd($l['total'], false)) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($doc['detalle'])): ?><tr><td colspan="3" class="c">Sin líneas.</td></tr><?php endif; ?>
        </tbody>
      </table>
    <?php else: ?>
      <?= filaT('Artículos:', count($doc['detalle'] ?? [])) ?>
    <?php endif; ?>
    <div class="sep"></div>

    <?= filaT('Subtotal:', e(rd($doc['subtotal'], false))) ?>
    <?php if ((float)$doc['descuento'] > 0): ?><?= filaT('Descuento:', '- '.e(rd($doc['descuento'], false))) ?><?php endif; ?>
    <?= filaT('ITBIS:', e(rd($doc['itbis'], false))) ?>
    <div class="sep dash"></div>
    <div class="row big"><span class="k">TOTAL:</span><span class="v"><?= e(rd($doc['total'])) ?></span></div>
    <div class="sep dash"></div>
    <?php if (!$esCredito): ?>
      <?php if ((float)$doc['monto_recibido'] > 0): ?><?= filaT('Recibido:', e(rd($doc['monto_recibido'], false))) ?><?php endif; ?>
      <?php if ((float)$doc['cambio'] > 0): ?><?= filaT('Cambio:', e(rd($doc['cambio'], false))) ?><?php endif; ?>
    <?php else: ?>
      <?php if ((float)$doc['adelanto'] > 0): ?><?= filaT('Adelanto:', e(rd($doc['adelanto'], false))) ?><?php endif; ?>
      <div class="row b"><span class="k">BALANCE PENDIENTE:</span><span class="v"><?= e(rd($doc['balance'], false)) ?></span></div>
      <?php if (!empty($doc['fecha_vencimiento'])): ?><?= filaT('Vence:', e(fecha($doc['fecha_vencimiento']))) ?><?php endif; ?>
    <?php endif; ?>

<?php elseif ($tipo === 'cobro'): /* ================= RECIBO DE COBRO ================= */ ?>
    <div class="c b" style="letter-spacing:2px;">RECIBO DE COBRO</div>
    <div class="sep dash"></div>
    <?= filaT('Recibo N°:', e('REC-'.str_pad((string)$doc['id'], 6, '0', STR_PAD_LEFT))) ?>
    <?= filaT('Fecha:', e(fecha_hora($doc['fecha']))) ?>
    <?php if (!empty($doc['numero_factura'])): ?><?= filaT('Factura:', e($doc['numero_factura'])) ?><?php endif; ?>
    <?= filaT('Método:', e($mtd($doc['metodo_pago']))) ?>
    <?php if (!empty($doc['cajero'])): ?><?= filaT('Recibido por:', e($doc['cajero'])) ?><?php endif; ?>
    <div class="sep"></div>
    <div class="sp4"></div>

    <div class="sec">CLIENTE</div>
    <div class="sep dash"></div>
    <div class="c name"><?= e($doc['cli_nombre'] ?: 'Cliente') ?></div>
    <div class="sp4"></div>
    <?php if (!empty($doc['cli_rnc'])): ?><?= filaT('RNC/Cédula:', e($doc['cli_rnc'])) ?><?php endif; ?>
    <?php if (!empty($doc['cli_tel'])): ?><?= filaT('Teléfono:', e($doc['cli_tel'])) ?><?php endif; ?>
    <div class="sep"></div>
    <div class="sp4"></div>

    <div class="sec">DETALLE DEL COBRO</div>
    <div class="sep dash"></div>
    <div class="row big"><span class="k">MONTO ABONADO:</span><span class="v"><?= e(rd($doc['monto'])) ?></span></div>
    <div class="sep dash"></div>
    <?= filaT('Balance anterior:', e(rd((float)$doc['balance_restante'] + (float)$doc['monto'], false))) ?>
    <div class="row b"><span class="k">BALANCE RESTANTE:</span><span class="v"><?= e(rd($doc['balance_restante'], false)) ?></span></div>
    <?php if (!empty($doc['observaciones'])): ?>
      <div class="sp4"></div>
      <div class="b">Observaciones:</div>
      <div class="wrap"><?= e($doc['observaciones']) ?></div>
    <?php endif; ?>

<?php elseif ($tipo === 'cotizacion'): /* ================= COTIZACIÓN ================= */ ?>
    <div class="c b">COTIZACIÓN: <?= e($doc['numero']) ?></div>
    <div class="sep dash"></div>
    <?= filaT('Fecha:', e(fecha($doc['fecha']))) ?>
    <?php if (!empty($doc['validez_dias'])): ?><?= filaT('Validez:', (int)$doc['validez_dias'].' días') ?><?php endif; ?>
    <?php if (!empty($doc['condiciones_pago'])): ?><?= filaT('Condiciones:', e($doc['condiciones_pago'])) ?><?php endif; ?>
    <?php if (!empty($doc['cajero'])): ?><?= filaT('Vendedor:', e($doc['cajero'])) ?><?php endif; ?>
    <div class="sep"></div>
    <div class="sp4"></div>

    <div class="sec">CLIENTE</div>
    <div class="sep dash"></div>
    <div class="c name"><?= e($doc['cliente_nombre'] ?: 'Cliente') ?></div>
    <div class="sp4"></div>
    <?php if (!empty($doc['cli_rnc'])): ?><?= filaT('RNC/Cédula:', e($doc['cli_rnc'])) ?><?php endif; ?>
    <?php if (!empty($doc['cli_tel'])): ?><?= filaT('Teléfono:', e($doc['cli_tel'])) ?><?php endif; ?>
    <div class="sep"></div>
    <div class="sp4"></div>

    <div class="sec">DETALLE</div>
    <div class="sep"></div>
    <table>
      <thead><tr><th>Descripción</th><th style="text-align:center;">Cant</th><th style="text-align:right;">Importe</th></tr></thead>
      <tbody>
      <?php foreach (($doc['detalle'] ?? []) as $l): ?>
        <tr>
          <td class="wrap"><?= e($l['descripcion']) ?><br><span style="color:#333;">&nbsp;&nbsp;<?= (float)$l['cantidad'] ?> x <?= e(rd($l['precio'], false)) ?></span></td>
          <td style="text-align:center;"><?= (float)$l['cantidad'] ?></td>
          <td style="text-align:right;font-weight:700;"><?= e(rd($l['total'], false)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($doc['detalle'])): ?><tr><td colspan="3" class="c">Sin líneas.</td></tr><?php endif; ?>
      </tbody>
    </table>
    <div class="sep"></div>
    <?= filaT('Subtotal:', e(rd($doc['subtotal'], false))) ?>
    <?php if ((float)$doc['descuento'] > 0): ?><?= filaT('Descuento:', '- '.e(rd($doc['descuento'], false))) ?><?php endif; ?>
    <?= filaT('ITBIS:', e(rd($doc['itbis'], false))) ?>
    <div class="sep dash"></div>
    <div class="row big"><span class="k">TOTAL:</span><span class="v"><?= e(rd($doc['total'])) ?></span></div>
    <div class="sep dash"></div>
    <?php if (!empty($doc['observaciones'])): ?>
      <div class="sp4"></div>
      <div class="b">Observaciones:</div>
      <div class="wrap"><?= e($doc['observaciones']) ?></div>
    <?php endif; ?>

<?php elseif ($tipo === 'reparacion'): /* ================= ORDEN DE REPARACIÓN ================= */ ?>
    <div class="c b">ORDEN: <?= e($doc['orden']) ?></div>
    <div class="c">ESTADO: <?= e(mb_strtoupper((string)$doc['estado'])) ?></div>
    <div class="sep dash"></div>
    <?= filaT('Ingreso:', e(fecha_hora($doc['fecha_ingreso']))) ?>
    <?php if (!empty($doc['fecha_estimada'])): ?><?= filaT('Entrega est.:', e(fecha($doc['fecha_estimada']))) ?><?php endif; ?>
    <?php if (!empty($doc['prioridad'])): ?><?= filaT('Prioridad:', e(ucfirst($doc['prioridad']))) ?><?php endif; ?>
    <?= filaT('Técnico:', e($doc['tecnico'] ?: 'Sin asignar')) ?>
    <div class="sep"></div>
    <div class="sp4"></div>

    <div class="sec">CLIENTE</div>
    <div class="sep dash"></div>
    <div class="c name"><?= e($doc['cliente_nombre'] ?: 'Cliente') ?></div>
    <?php if (!empty($doc['cliente_telefono'])): ?><div class="c">Tel: <?= e($doc['cliente_telefono']) ?></div><?php endif; ?>
    <div class="sep"></div>
    <div class="sp4"></div>

    <div class="sec">EQUIPO</div>
    <div class="sep dash"></div>
    <?= filaT('Tipo:', e(trim(($doc['equipo_tipo'] ?? '').' '.($doc['marca'] ?? '').' '.($doc['modelo'] ?? '')))) ?>
    <?php if (!empty($doc['serie'])): ?><?= filaT('Serie:', e($doc['serie'])) ?><?php endif; ?>
    <?php if (!empty($doc['color'])): ?><?= filaT('Color:', e($doc['color'])) ?><?php endif; ?>
    <?php if (!empty($doc['accesorios'])): ?><div class="b">Accesorios:</div><div class="wrap"><?= e($doc['accesorios']) ?></div><?php endif; ?>
    <div class="sp4"></div>
    <div class="b">Problema reportado:</div>
    <div class="wrap"><?= e($doc['problema'] ?: '—') ?></div>
    <?php if (!empty($doc['descripcion_tecnica'])): ?>
      <div class="sp4"></div><div class="b">Diagnóstico:</div><div class="wrap"><?= e($doc['descripcion_tecnica']) ?></div>
    <?php endif; ?>
    <div class="sep"></div>
    <?= filaT('Costo estimado:', e(rd($doc['costo_estimado']))) ?>
    <?php if ((float)$doc['costo_final'] > 0): ?><div class="row b"><span class="k">COSTO FINAL:</span><span class="v"><?= e(rd($doc['costo_final'])) ?></span></div><?php endif; ?>

    <?php if (!empty($doc['historial'])): ?>
      <div class="sep dash"></div>
      <div class="b">Historial:</div>
      <?php foreach ($doc['historial'] as $h): ?>
        <div class="wrap" style="font-size:11px;">• <b><?= e($h['estado']) ?></b><?= $h['nota'] ? ' — '.e($h['nota']) : '' ?> <span style="color:#555;">(<?= e(fecha($h['fecha'])) ?>)</span></div>
      <?php endforeach; ?>
    <?php endif; ?>

    <div class="sp8"></div>
    <div class="sep dash"></div>
    <div class="sp8"></div>
    <div style="display:flex;justify-content:space-between;gap:14px;text-align:center;font-size:10.5px;">
      <div style="flex:1;border-top:1px solid #000;padding-top:3px;">Firma cliente</div>
      <div style="flex:1;border-top:1px solid #000;padding-top:3px;">Recibido por</div>
    </div>
<?php endif; ?>

    <!-- ===== PIE COMÚN ===== -->
    <div class="sp8"></div>
    <div class="sep dbl"></div>
    <div class="c b"><?= e(mb_strtoupper($emp['nombre'] ?? EMPRESA_NOMBRE)) ?></div>
    <div class="sp4"></div>
    <div class="c"><?= $tipo === 'cotizacion' ? 'Gracias por su preferencia' : ($tipo === 'reparacion' ? 'Gracias por confiar en nosotros' : '¡Gracias por su compra!') ?></div>
    <div class="c">Conserve este documento</div>
    <div class="sep dash"></div>
    <div class="c" style="font-size:10.5px;">Impreso: <?= e(fecha_hora(ahora())) ?></div>
    <div class="sep dbl"></div>
    <div class="c">*** <?= e($tituloDoc) ?> ***</div>
    <div class="sp8"></div>
  </div>

  <script>
    if (<?= $autoPrint ? 'true' : "new URLSearchParams(location.search).get('print') === '1'" ?>) {
      window.addEventListener('load', () => setTimeout(() => window.print(), 350));
    }
  </script>
</body>
</html>
