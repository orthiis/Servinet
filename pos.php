<?php
/**
 * =====================================================================
 *  SERVINET · pos.php
 *  Punto de Venta — copia EXACTA de pos.html, 100% funcional:
 *  catálogo real, carrito con +/- y descuento por línea, ITBIS,
 *  Contado/Crédito, NCF automático, procesar venta real, imprimir y
 *  listado de ventas con anulación. Usa su propia barra (pantalla
 *  completa) como la maqueta.
 * =====================================================================
 */
define('SVN_POS_INCLUDE', true);
require_once __DIR__ . '/ajax/pos.php';

requerir_login();
requerir_permiso('pos', 'ver');

$titulo_pagina = 'Punto de Venta';
$CATS    = pos_categorias();
$CATALOG = pos_catalogo('', 0);
$CLIENTES= pos_clientes('');
$NUMERO  = pos_proximo_numero();
$ITBISP  = (float) config('itbis_porcentaje', ITBIS);
$usuario = usuario_actual();
$ini = strtoupper(mb_substr($usuario['nombre'] ?? 'U', 0, 1));

$dias  = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
$meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
$hoy_txt = $dias[(int)date('w')] . ', ' . date('j') . ' de ' . $meses[(int)date('n')-1] . ' ' . date('Y');

$boot = json_encode([
    'cats'=>$CATS, 'catalog'=>$CATALOG, 'clientes'=>$CLIENTES,
    'numero'=>$NUMERO, 'itbis'=>$ITBISP, 'base'=>BASE_URL,
    'puedeCrear'=>puede('pos','crear'), 'puedeAnular'=>puede('pos','eliminar'),
], JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo_pagina) ?> · <?= e(APP_NAME) ?></title>
<script>(function(){try{if(localStorage.getItem('servinet_tema')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();</script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<style>
  body{height:100vh;overflow:hidden;}
  .pos-shell{display:flex;flex-direction:column;height:100vh;}
  .pos-top{height:56px;flex-shrink:0;background:#16213E;display:flex;align-items:center;gap:12px;padding:0 16px;}
  .pos-catbtn{width:96px;flex-shrink:0;border:1px solid var(--border);background:var(--surface);border-radius:12px;padding:11px 6px;display:flex;flex-direction:column;align-items:center;gap:6px;cursor:pointer;color:var(--text2);}
  .pos-catbtn.active{background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;border-color:transparent;}
  .pos-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:13px;cursor:pointer;display:flex;flex-direction:column;min-height:128px;transition:transform .1s,border-color .1s;}
  .pos-card:hover{border-color:#0DCAA8;transform:translateY(-2px);}
  .pos-method{display:flex;flex-direction:column;align-items:center;gap:4px;padding:9px 4px;border:1px solid var(--border);border-radius:10px;background:var(--bg);color:var(--text2);cursor:pointer;}
  .pos-method.active{background:rgba(13,202,168,.13);border-color:#0DCAA8;color:#0DCAA8;}
  .pos-paytab{flex:1;display:inline-flex;align-items:center;justify-content:center;gap:6px;border:none;border-radius:9px;padding:9px;font-family:inherit;font-weight:700;font-size:13px;cursor:pointer;background:transparent;color:var(--text2);}
  .pos-paytab.active{background:var(--surface);color:#0DCAA8;box-shadow:0 1px 3px rgba(16,24,40,.1);}
  @media (max-width:860px){ .pos-order{position:fixed;right:0;top:56px;bottom:0;z-index:40;box-shadow:-10px 0 40px rgba(8,12,24,.2);} }
</style>
</head>
<body>
<div class="pos-shell">
    <!-- barra superior -->
    <header class="pos-top">
        <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#0DCAA8,#00B894);display:flex;align-items:center;justify-content:center;"><i class="bi bi-cpu-fill" style="color:#fff;font-size:18px;"></i></div>
            <div style="color:#fff;font-weight:800;font-size:16px;">Servinet POS</div>
        </div>
        <div style="flex:1;"></div>
        <button id="pos-toggle" style="display:inline-flex;align-items:center;gap:7px;background:rgba(255,255,255,.08);color:#fff;border:none;font-weight:700;font-size:13px;padding:8px 14px;border-radius:10px;cursor:pointer;font-family:inherit;"><i class="bi bi-receipt"></i><span id="pos-toggle-lbl">Ver Ventas</span></button>
        <a href="<?= url('dashboard.php') ?>" style="display:inline-flex;align-items:center;gap:7px;background:rgba(255,255,255,.08);color:#fff;text-decoration:none;font-weight:700;font-size:13px;padding:8px 14px;border-radius:10px;"><i class="bi bi-grid-1x2"></i><span class="svn-hide-sm">Dashboard</span></a>
        <button data-action="tema" style="width:36px;height:36px;border:none;border-radius:9px;background:rgba(255,255,255,.08);color:#fff;cursor:pointer;font-size:15px;"><i class="bi bi-moon-stars" data-theme-icon></i></button>
        <div style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;"><?= e($ini) ?></div>
    </header>

    <!-- ===================== VISTA POS ===================== -->
    <div id="vista-pos" style="flex:1;display:flex;min-height:0;">
        <!-- catálogo -->
        <section style="flex:1;min-width:0;display:flex;flex-direction:column;">
            <div style="padding:16px 20px 12px;display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                <div style="flex:1;min-width:180px;">
                    <div style="font-size:17px;font-weight:800;color:var(--text);">Punto de Venta</div>
                    <div style="font-size:12.5px;color:var(--text2);font-weight:500;"><?= e($hoy_txt) ?> · Caja #1</div>
                </div>
                <div style="display:flex;align-items:center;gap:9px;background:var(--surface);border:1px solid var(--border);border-radius:11px;padding:9px 14px;width:320px;max-width:42vw;">
                    <i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i>
                    <input id="pos-buscar" placeholder="Buscar producto o escanear código…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);">
                </div>
            </div>
            <div style="flex:1;display:flex;min-height:0;padding:0 20px 16px;gap:14px;">
                <div id="pos-catrail" style="width:96px;flex-shrink:0;display:flex;flex-direction:column;gap:8px;overflow-y:auto;padding-right:2px;"></div>
                <div style="flex:1;min-width:0;overflow-y:auto;padding-right:4px;">
                    <div id="pos-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(166px,1fr));gap:13px;"></div>
                </div>
            </div>
        </section>

        <!-- carrito -->
        <aside class="pos-order" style="width:400px;flex-shrink:0;background:var(--surface);border-left:1px solid var(--border);display:flex;flex-direction:column;min-height:0;">
            <div style="display:flex;align-items:center;justify-content:space-between;padding:15px 18px 12px;border-bottom:1px solid var(--border);">
                <div><div style="font-size:16px;font-weight:800;color:var(--text);">Detalle de Venta</div><div style="font-size:12px;color:var(--text2);font-weight:600;">Factura <span id="pos-numero"><?= e($NUMERO) ?></span></div></div>
                <button id="pos-limpiar" style="width:34px;height:34px;border:none;border-radius:9px;background:rgba(239,68,68,.12);color:#EF4444;cursor:pointer;font-size:15px;"><i class="bi bi-trash3"></i></button>
            </div>
            <div style="flex:1;overflow-y:auto;padding:14px 16px;display:flex;flex-direction:column;gap:14px;">
                <!-- cliente -->
                <div>
                    <select id="pos-cliente" style="width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;font-weight:600;cursor:pointer;">
                        <option value="0">Cliente de paso</option>
                        <?php foreach ($CLIENTES as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <!-- artículos -->
                <div>
                    <div style="display:flex;justify-content:space-between;padding:0 2px 7px;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);"><span>Artículos</span><span id="pos-lineas">0 líneas</span></div>
                    <div id="pos-cart" style="display:flex;flex-direction:column;gap:8px;"></div>
                </div>
                <!-- resumen -->
                <div style="border-top:1px dashed var(--border);padding-top:13px;display:flex;flex-direction:column;gap:9px;">
                    <div style="display:flex;justify-content:space-between;font-size:13px;"><span style="color:var(--text2);font-weight:600;">Subtotal</span><span id="pos-subtotal" style="font-weight:700;color:var(--text);">RD$ 0.00</span></div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;"><span style="color:var(--text2);font-weight:600;">Descuento</span><span id="pos-desc" style="font-weight:700;color:#EF4444;">−RD$ 0.00</span></div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;"><span style="color:var(--text2);font-weight:600;">ITBIS (<?= rtrim(rtrim(number_format($ITBISP,2),'0'),'.') ?>%)</span><span id="pos-itbis" style="font-weight:700;color:var(--text);">RD$ 0.00</span></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;background:linear-gradient(90deg,rgba(13,202,168,.12),rgba(13,202,168,.03));border:1px solid rgba(13,202,168,.3);border-radius:12px;padding:12px 14px;margin-top:3px;"><span style="font-weight:800;font-size:14px;color:var(--text);">Total a Pagar</span><span id="pos-total" style="font-weight:800;font-size:21px;color:#0DCAA8;letter-spacing:-.5px;">RD$ 0.00</span></div>
                </div>
                <!-- contado / crédito -->
                <div>
                    <div style="display:flex;gap:5px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:4px;">
                        <button class="pos-paytab active" data-pay="contado"><i class="bi bi-cash"></i> Contado</button>
                        <button class="pos-paytab" data-pay="credito"><i class="bi bi-calendar-check"></i> Crédito</button>
                    </div>
                    <div id="pos-contado" style="margin-top:10px;background:var(--bg);border:1px solid var(--border);border-radius:12px;padding:12px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                            <span style="font-size:12.5px;font-weight:700;color:var(--text);">Monto recibido</span>
                            <div style="display:flex;align-items:center;gap:6px;background:var(--surface);border:1px solid var(--border);border-radius:9px;padding:6px 10px;"><span style="font-size:12.5px;font-weight:700;color:var(--text2);">RD$</span><input id="pos-recibido" inputmode="decimal" placeholder="0.00" style="border:none;background:transparent;outline:none;width:90px;text-align:right;font-family:inherit;font-size:14px;font-weight:800;color:var(--text);"></div>
                        </div>
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-top:9px;padding-top:9px;border-top:1px dashed var(--border);"><span style="font-size:12.5px;font-weight:700;color:var(--text);">Cambio / Vuelto</span><span id="pos-cambio" style="font-size:16px;font-weight:800;color:#10B981;">RD$ 0.00</span></div>
                    </div>
                    <div id="pos-credito" style="display:none;margin-top:10px;background:var(--bg);border:1px solid var(--border);border-radius:12px;padding:12px;display:none;flex-direction:column;gap:10px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;"><span style="font-size:12.5px;font-weight:700;color:var(--text);">Adelanto / Inicial</span><div style="display:flex;align-items:center;gap:6px;background:var(--surface);border:1px solid var(--border);border-radius:9px;padding:6px 10px;"><span style="font-size:12.5px;font-weight:700;color:var(--text2);">RD$</span><input id="pos-adelanto" inputmode="decimal" placeholder="0.00" style="border:none;background:transparent;outline:none;width:90px;text-align:right;font-family:inherit;font-size:14px;font-weight:800;color:var(--text);"></div></div>
                        <div style="display:flex;align-items:center;justify-content:space-between;"><span style="font-size:12.5px;font-weight:700;color:var(--text);">Balance pendiente</span><span id="pos-balance" style="font-size:15px;font-weight:800;color:#F59E0B;">RD$ 0.00</span></div>
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding-top:9px;border-top:1px dashed var(--border);"><span style="font-size:12.5px;font-weight:700;color:var(--text);">Vencimiento</span><input type="date" id="pos-venc" style="border:1px solid var(--border);background:var(--surface);color:var(--text);border-radius:9px;padding:6px 10px;font-family:inherit;font-size:12.5px;font-weight:600;outline:none;"></div>
                    </div>
                </div>
                <!-- comprobante -->
                <div>
                    <div style="font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);margin-bottom:6px;">Comprobante Fiscal</div>
                    <select id="pos-ncf" style="width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;">
                        <option value="B02">Consumo (B02)</option>
                        <option value="B01">Crédito Fiscal (B01)</option>
                        <option value="B15">Gubernamental (B15)</option>
                        <option value="none">Sin comprobante</option>
                    </select>
                    <div style="margin-top:8px;display:flex;align-items:center;justify-content:space-between;background:rgba(59,130,246,.08);border:1px solid rgba(59,130,246,.25);border-radius:10px;padding:9px 12px;"><span style="font-size:11.5px;font-weight:700;color:var(--text2);">NCF asignado</span><span id="pos-ncf-num" style="font-size:13.5px;font-weight:800;font-family:monospace;color:#3B82F6;">—</span></div>
                </div>
                <!-- métodos de pago -->
                <div>
                    <div style="font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);margin-bottom:7px;">Método de Pago</div>
                    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:7px;">
                        <div class="pos-method active" data-metodo="efectivo"><i class="bi bi-cash-coin" style="font-size:16px;"></i><span style="font-size:9.5px;font-weight:700;">Efectivo</span></div>
                        <div class="pos-method" data-metodo="tarjeta"><i class="bi bi-credit-card" style="font-size:16px;"></i><span style="font-size:9.5px;font-weight:700;">Tarjeta</span></div>
                        <div class="pos-method" data-metodo="transferencia"><i class="bi bi-bank" style="font-size:16px;"></i><span style="font-size:9.5px;font-weight:700;">Transfer.</span></div>
                        <div class="pos-method" data-metodo="cheque"><i class="bi bi-wallet2" style="font-size:16px;"></i><span style="font-size:9.5px;font-weight:700;">Cheque</span></div>
                        <div class="pos-method" data-metodo="mixto"><i class="bi bi-grid-3x3-gap" style="font-size:16px;"></i><span style="font-size:9.5px;font-weight:700;">Mixto</span></div>
                    </div>
                </div>
            </div>
            <div style="flex-shrink:0;border-top:1px solid var(--border);padding:13px 16px;display:flex;gap:9px;">
                <button id="pos-imprimir" style="flex:1;display:inline-flex;align-items:center;justify-content:center;gap:7px;background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:13px;border-radius:12px;cursor:pointer;font-family:inherit;"><i class="bi bi-printer"></i>Imprimir</button>
                <button id="pos-procesar" style="flex:2;display:inline-flex;align-items:center;justify-content:center;gap:8px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:14px;padding:13px;border-radius:12px;cursor:pointer;font-family:inherit;box-shadow:0 8px 18px rgba(13,202,168,.35);"><i class="bi bi-bag-check-fill"></i>Procesar · <span id="pos-procesar-total">RD$ 0.00</span></button>
            </div>
        </aside>
    </div>

    <!-- ===================== VISTA VENTAS ===================== -->
    <div id="vista-ventas" style="display:none;flex:1;overflow-y:auto;padding:20px;flex-direction:column;gap:16px;min-height:0;">
        <div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div><h1 style="margin:0;font-size:22px;font-weight:800;color:var(--text);">Listado de Ventas</h1><p style="margin:4px 0 0;font-size:13px;color:var(--text2);">Historial de facturas emitidas</p></div>
        </div>
        <div class="svn-card" style="border-radius:14px;padding:14px;display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <div style="display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:10px 14px;flex:1;min-width:220px;"><i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i><input id="ven-buscar" placeholder="Buscar por factura, cliente o NCF…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);"></div>
            <select id="ven-estado" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;"><option value="Todos">Todos los estados</option><option>Pagada</option><option>Pendiente</option><option>Parcial</option><option>Anulada</option></select>
        </div>
        <div class="svn-card" style="border-radius:16px;overflow:hidden;">
            <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:820px;"><thead><tr style="background:var(--bg);">
                <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">N° Factura</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Cliente</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">NCF</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Tipo</th>
                <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Total</th>
                <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Estado</th>
                <th style="padding:13px 16px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Acciones</th>
            </tr></thead><tbody id="ven-tbody"></tbody></table></div>
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:14px 18px;border-top:1px solid var(--border);">
                <div id="ven-rango" style="font-size:12.5px;color:var(--text2);font-weight:600;"></div>
                <div id="ven-paginacion" style="display:flex;align-items:center;gap:6px;"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<script>
const BOOT = <?= $boot ?>;
(function(){
  const $=function(id){return document.getElementById(id);};
  let cart=[];               // {id,nombre,marca,precio,qty,desc}
  let catalogo=BOOT.catalog.slice();
  let catActiva=0, payMode='contado', metodo='efectivo', ncfNum='—';
  const ITBIS=BOOT.itbis;

  // ---------- Catálogo ----------
  function pintarCats(){
    const rail=$('pos-catrail'); rail.innerHTML='';
    BOOT.cats.forEach(function(c){
      const d=document.createElement('div'); d.className='pos-catbtn'+(c.id===catActiva?' active':'');
      d.innerHTML='<i class="bi '+c.icon+'" style="font-size:19px;"></i><span style="font-size:11px;font-weight:700;text-align:center;line-height:1.1;">'+c.nombre+'</span>';
      d.addEventListener('click', function(){ catActiva=c.id; pintarCats(); cargarCatalogo(); });
      rail.appendChild(d);
    });
  }
  function tarjeta(p){
    const agot=p.stock<=0;
    return '<div class="pos-card" data-id="'+p.id+'" style="'+(agot?'opacity:.5;cursor:not-allowed;':'')+'">'
      +'<div style="display:flex;justify-content:space-between;align-items:flex-start;"><div style="width:46px;height:46px;border-radius:13px;display:flex;align-items:center;justify-content:center;background:'+p.tint+';color:'+p.color+';font-size:22px;"><i class="bi '+p.icon+'"></i></div></div>'
      +'<div style="margin-top:11px;flex:1;"><div style="font-size:10px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:'+p.color+';">'+(p.categoria||'')+'</div>'
      +'<div style="font-size:13px;font-weight:700;color:var(--text);line-height:1.25;margin-top:3px;">'+p.nombre+'</div>'
      +'<div style="font-size:11px;color:var(--text2);margin-top:2px;">Stock: '+p.stock+'</div></div>'
      +'<div style="display:flex;align-items:center;justify-content:space-between;margin-top:11px;gap:6px;"><div style="font-size:15px;font-weight:800;color:var(--text);">'+p.precio_fmt+'</div>'
      +'<button class="pos-add" data-id="'+p.id+'" style="width:30px;height:30px;border:none;border-radius:9px;background:#0DCAA8;color:#fff;cursor:pointer;font-size:17px;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 10px rgba(13,202,168,.35);"'+(agot?' disabled':'')+'>+</button></div></div>';
  }
  function pintarGrid(){
    const g=$('pos-grid');
    g.innerHTML = catalogo.length ? catalogo.map(tarjeta).join('') : '<div style="grid-column:1/-1;text-align:center;padding:40px;color:var(--text2);">No hay productos.</div>';
    g.querySelectorAll('.pos-add').forEach(function(b){ b.addEventListener('click', function(ev){ ev.stopPropagation(); agregar(parseInt(b.getAttribute('data-id'))); }); });
    g.querySelectorAll('.pos-card').forEach(function(c){ c.addEventListener('click', function(){ agregar(parseInt(c.getAttribute('data-id'))); }); });
  }
  function cargarCatalogo(){
    Servinet.ajax('ajax/pos.php', {accion:'catalogo', q:$('pos-buscar').value.trim(), categoria:catActiva}).then(function(r){
      if(r&&r.ok){ catalogo=r.datos.productos; pintarGrid(); }
    });
  }

  // ---------- Carrito ----------
  function agregar(id){
    const p=catalogo.find(function(x){return x.id===id;}); if(!p||p.stock<=0) return;
    const ex=cart.find(function(x){return x.id===id;});
    if(ex){ if(ex.qty<p.stock) ex.qty++; else { Servinet.toast('No hay más stock de '+p.nombre,'warning'); } }
    else cart.push({id:p.id,nombre:p.nombre,marca:p.marca||'',precio:p.precio_venta,qty:1,desc:0,stock:p.stock});
    pintarCarrito();
  }
  function quitar(id){ cart=cart.filter(function(x){return x.id!==id;}); pintarCarrito(); }
  function pintarCarrito(){
    const cont=$('pos-cart');
    if(!cart.length){ cont.innerHTML='<div style="text-align:center;padding:26px 10px;color:var(--text2);"><i class="bi bi-cart" style="font-size:30px;opacity:.4;"></i><div style="font-size:13px;font-weight:600;margin-top:8px;">El carrito está vacío. Toca un producto para agregarlo.</div></div>'; }
    else {
      cont.innerHTML=cart.map(function(o){
        const sub=Math.max(0,o.qty*o.precio-o.desc);
        return '<div style="background:var(--bg);border-radius:12px;padding:10px 11px;">'
          +'<div style="display:flex;align-items:flex-start;gap:8px;"><div style="flex:1;min-width:0;"><div style="font-weight:700;font-size:13px;color:var(--text);">'+o.nombre+'</div><div style="font-size:11px;color:var(--text2);margin-top:1px;">'+(o.marca||'')+' · '+Servinet.rd(o.precio)+' c/u</div></div>'
          +'<button class="cart-rm" data-id="'+o.id+'" style="border:none;background:transparent;color:#EF4444;cursor:pointer;font-size:15px;"><i class="bi bi-x-circle"></i></button></div>'
          +'<div style="display:flex;align-items:center;gap:8px;margin-top:9px;">'
          +'<div style="display:flex;align-items:center;gap:5px;background:var(--surface);border:1px solid var(--border);border-radius:8px;padding:3px;"><button class="cart-dec" data-id="'+o.id+'" style="width:23px;height:23px;border:none;border-radius:6px;background:var(--hover);color:var(--text);cursor:pointer;font-size:13px;">−</button><span style="min-width:18px;text-align:center;font-weight:800;font-size:12.5px;color:var(--text);">'+o.qty+'</span><button class="cart-inc" data-id="'+o.id+'" style="width:23px;height:23px;border:none;border-radius:6px;background:#0DCAA8;color:#fff;cursor:pointer;font-size:13px;">+</button></div>'
          +'<div style="display:flex;align-items:center;gap:4px;background:var(--surface);border:1px solid var(--border);border-radius:8px;padding:4px 8px;flex:1;"><span style="font-size:10.5px;font-weight:700;color:var(--text2);white-space:nowrap;">Desc. RD$</span><input class="cart-desc" data-id="'+o.id+'" value="'+(o.desc||0)+'" inputmode="decimal" style="border:none;background:transparent;outline:none;width:100%;text-align:right;font-family:inherit;font-size:12.5px;font-weight:700;color:var(--text);"></div>'
          +'<div style="width:84px;text-align:right;font-weight:800;font-size:13px;color:var(--text);">'+Servinet.rd(sub)+'</div></div></div>';
      }).join('');
      cont.querySelectorAll('.cart-rm').forEach(function(b){ b.addEventListener('click',function(){ quitar(parseInt(b.getAttribute('data-id'))); }); });
      cont.querySelectorAll('.cart-inc').forEach(function(b){ b.addEventListener('click',function(){ const o=cart.find(x=>x.id==b.getAttribute('data-id')); if(o&&o.qty<o.stock){o.qty++;pintarCarrito();} else Servinet.toast('Sin stock','warning'); }); });
      cont.querySelectorAll('.cart-dec').forEach(function(b){ b.addEventListener('click',function(){ const o=cart.find(x=>x.id==b.getAttribute('data-id')); if(o){o.qty--; if(o.qty<=0) quitar(o.id); else pintarCarrito();} }); });
      cont.querySelectorAll('.cart-desc').forEach(function(b){ b.addEventListener('input',function(){ const o=cart.find(x=>x.id==b.getAttribute('data-id')); if(o){o.desc=parseFloat(b.value)||0; totales();} }); });
    }
    $('pos-lineas').textContent=cart.length+' líneas';
    totales();
  }
  function totales(){
    let sub=0,desc=0;
    cart.forEach(function(o){ sub+=o.qty*o.precio; desc+=(parseFloat(o.desc)||0); });
    const base=Math.max(0,sub-desc), itbis=Math.round(base*(ITBIS/100)*100)/100, total=Math.round((base+itbis)*100)/100;
    $('pos-subtotal').textContent=Servinet.rd(sub);
    $('pos-desc').textContent='−'+Servinet.rd(desc);
    $('pos-itbis').textContent=Servinet.rd(itbis);
    $('pos-total').textContent=Servinet.rd(total);
    $('pos-procesar-total').textContent=Servinet.rd(total);
    // contado
    const rec=parseFloat($('pos-recibido').value)||0;
    $('pos-cambio').textContent=Servinet.rd(Math.max(0,rec-total));
    // credito
    const ade=parseFloat($('pos-adelanto').value)||0;
    $('pos-balance').textContent=Servinet.rd(Math.max(0,total-ade));
    return total;
  }

  // ---------- NCF preview ----------
  function actualizarNCF(){
    const t=$('pos-ncf').value;
    if(t==='none'){ ncfNum='—'; $('pos-ncf-num').textContent='Sin comprobante'; return; }
    Servinet.ajax('ajax/ncf.php', {accion:'proximo', tipo:t}).then(function(r){
      if(r&&r.ok){ ncfNum=r.datos.ncf; $('pos-ncf-num').textContent=r.datos.ncf; }
      else { ncfNum='—'; $('pos-ncf-num').textContent=(r&&r.mensaje)||'Sin secuencia'; }
    });
  }

  // ---------- Procesar ----------
  function procesar(){
    if(!cart.length){ Servinet.error('El carrito está vacío.'); return; }
    const total=totales();
    if(payMode==='contado'){ const rec=parseFloat($('pos-recibido').value)||0; if(rec>0 && rec<total){ Servinet.error('El monto recibido es menor que el total.'); return; } }
    const datos={
      accion:'procesar', cliente_id:$('pos-cliente').value, tipo_pago:payMode, metodo_pago:metodo,
      ncf_tipo:$('pos-ncf').value, monto_recibido:$('pos-recibido').value||0, adelanto:$('pos-adelanto').value||0,
      fecha_vencimiento:$('pos-venc').value||'',
      items:JSON.stringify(cart.map(function(o){return {producto_id:o.id,cantidad:o.qty,precio:o.precio,descuento:o.desc||0};}))
    };
    const btn=$('pos-procesar'); btn.disabled=true;
    Servinet.ajax('ajax/pos.php', datos).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo procesar la venta'); return; }
      const d=r.datos;
      Swal.fire({icon:'success',title:'Venta procesada',
        html:'<div style="text-align:left;font-size:14px;line-height:1.8;">Factura: <b>'+d.numero+'</b><br>'+(d.ncf?('NCF: <b>'+d.ncf+'</b><br>'):'')+'Total: <b>'+Servinet.rd(d.total)+'</b>'+(d.cambio>0?('<br>Cambio: <b>'+Servinet.rd(d.cambio)+'</b>'):'')+(d.balance>0?('<br>Balance: <b style="color:#F59E0B;">'+Servinet.rd(d.balance)+'</b>'):'')+'</div>',
        confirmButtonColor:'#0DCAA8', confirmButtonText:'Imprimir factura', showCancelButton:true, cancelButtonText:'Cerrar'
      }).then(function(res){ if(res.isConfirmed) imprimirTicket(d.id); });
      cart=[]; pintarCarrito(); $('pos-recibido').value=''; $('pos-adelanto').value='';
      $('pos-numero').textContent=''; Servinet.ajax('ajax/pos.php',{accion:'proximo_numero'}).then(function(x){ if(x&&x.ok) $('pos-numero').textContent=x.datos.numero; });
      cargarCatalogo(); actualizarNCF();
    });
  }

  // ---------- Ticket / impresión (factura térmica 80mm) ----------
  function imprimirTicket(id){
    window.open('imprimir.php?tipo=venta&id='+id+'&print=1','_blank');
  }

  // ---------- Vista Ventas ----------
  let venEstado={q:'',estado:'Todos',pagina:1,paginas:1};
  function cargarVentas(){
    Servinet.ajax('ajax/pos.php', {accion:'listar', q:venEstado.q, estado:venEstado.estado, pagina:venEstado.pagina}).then(function(r){
      if(!r||!r.ok) return;
      $('ven-tbody').innerHTML=r.datos.html; $('ven-rango').textContent=r.datos.rangeText;
      venEstado.pagina=r.datos.pagina; venEstado.paginas=r.datos.paginas; pintarVenPag();
      $('ven-tbody').querySelectorAll('.venta-ticket').forEach(function(b){ b.addEventListener('click',function(){ imprimirTicket(b.getAttribute('data-id')); }); });
      $('ven-tbody').querySelectorAll('.venta-anular').forEach(function(b){ b.addEventListener('click',function(){ anular(b.getAttribute('data-id'), b.getAttribute('data-num')); }); });
    });
  }
  function pintarVenPag(){
    const c=$('ven-paginacion'); let h='';
    const btn=function(l,pg,dis,act){return '<button '+(dis?'disabled':'')+' data-pg="'+pg+'" style="min-width:32px;height:32px;padding:0 8px;border-radius:9px;cursor:'+(dis?'default':'pointer')+';font-weight:700;font-size:13px;border:1px solid '+(act?'#0DCAA8':'var(--border)')+';background:'+(act?'linear-gradient(135deg,#0DCAA8,#00B894)':'var(--surface)')+';color:'+(act?'#fff':'var(--text)')+';opacity:'+(dis?'.5':'1')+';">'+l+'</button>';};
    h+=btn('<i class="bi bi-chevron-left"></i>',venEstado.pagina-1,venEstado.pagina<=1,false);
    for(let p=1;p<=venEstado.paginas;p++){ if(venEstado.paginas>7&&p>2&&p<venEstado.paginas-1&&Math.abs(p-venEstado.pagina)>1){ if(p===3) h+='<span style="color:var(--text2);padding:0 4px;">…</span>'; continue;} h+=btn(p,p,false,p===venEstado.pagina);}
    h+=btn('<i class="bi bi-chevron-right"></i>',venEstado.pagina+1,venEstado.pagina>=venEstado.paginas,false);
    c.innerHTML=h; c.querySelectorAll('button[data-pg]').forEach(function(b){ b.addEventListener('click',function(){ const pg=parseInt(b.getAttribute('data-pg')); if(pg>=1&&pg<=venEstado.paginas){venEstado.pagina=pg;cargarVentas();} }); });
  }
  function anular(id,num){
    Servinet.confirmar('Se anulará la factura '+num+' y se devolverá el stock. Indica el motivo en el siguiente paso.','¿Anular venta?').then(function(ok){
      if(!ok) return;
      Swal.fire({title:'Motivo de anulación',input:'text',inputPlaceholder:'Ej: Error de digitación',showCancelButton:true,confirmButtonColor:'#EF4444',confirmButtonText:'Anular'}).then(function(res){
        if(!res.isConfirmed) return;
        Servinet.ajax('ajax/pos.php',{accion:'anular',id:id,motivo:res.value||'Anulación'}).then(function(r){
          if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo anular'); return; }
          Servinet.toast(r.mensaje); cargarVentas();
        });
      });
    });
  }

  // ---------- Eventos ----------
  document.addEventListener('DOMContentLoaded', function(){
    pintarCats(); pintarGrid(); pintarCarrito(); actualizarNCF();
    let t=null; $('pos-buscar').addEventListener('input', function(){ clearTimeout(t); t=setTimeout(cargarCatalogo,300); });
    $('pos-recibido').addEventListener('input', totales);
    $('pos-adelanto').addEventListener('input', totales);
    $('pos-ncf').addEventListener('change', actualizarNCF);
    $('pos-limpiar').addEventListener('click', function(){ cart=[]; pintarCarrito(); });
    $('pos-procesar').addEventListener('click', procesar);
    $('pos-imprimir').addEventListener('click', function(){ Servinet.toast('Procesa la venta para imprimir su factura.','info'); });

    document.querySelectorAll('.pos-paytab').forEach(function(b){ b.addEventListener('click', function(){
      payMode=b.getAttribute('data-pay');
      document.querySelectorAll('.pos-paytab').forEach(function(x){ x.classList.toggle('active', x===b); });
      $('pos-contado').style.display = payMode==='contado'?'block':'none';
      $('pos-credito').style.display = payMode==='credito'?'flex':'none';
    }); });
    document.querySelectorAll('.pos-method').forEach(function(b){ b.addEventListener('click', function(){
      metodo=b.getAttribute('data-metodo');
      document.querySelectorAll('.pos-method').forEach(function(x){ x.classList.toggle('active', x===b); });
    }); });

    // vencimiento por defecto: +30 días
    const f=new Date(); f.setDate(f.getDate()+30); $('pos-venc').value=f.toISOString().slice(0,10);

    // toggle vista
    $('pos-toggle').addEventListener('click', function(){
      const enVentas=$('vista-ventas').style.display!=='none';
      if(enVentas){ $('vista-ventas').style.display='none'; $('vista-pos').style.display='flex'; $('pos-toggle-lbl').textContent='Ver Ventas'; }
      else { $('vista-pos').style.display='none'; $('vista-ventas').style.display='flex'; $('pos-toggle-lbl').textContent='Nueva Venta'; cargarVentas(); }
    });
    let tv=null; $('ven-buscar').addEventListener('input', function(){ clearTimeout(tv); tv=setTimeout(function(){ venEstado.q=$('ven-buscar').value.trim(); venEstado.pagina=1; cargarVentas(); },300); });
    $('ven-estado').addEventListener('change', function(){ venEstado.estado=$('ven-estado').value; venEstado.pagina=1; cargarVentas(); });
  });
})();
</script>
</body>
</html>
