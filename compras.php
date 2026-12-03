<?php
/**
 * =====================================================================
 *  SERVINET · compras.php
 *  Compras a proveedores — copia EXACTA de compras.html, 100% funcional:
 *  registro con detalle de productos que AUMENTA el stock, genera el
 *  movimiento de inventario y crea la cuenta por pagar a crédito.
 * =====================================================================
 */
define('SVN_COMPRAS_INCLUDE', true);
require_once __DIR__ . '/ajax/compras.php';

$titulo_pagina = 'Compras';
$modulo_actual = 'compras';

$K = comp_kpis();
list($filas, $total) = comp_listar('', 'Todos', 'Todos', 1, 10);
$paginas = max(1, (int) ceil($total / 10));
$rangeText = $total ? 'Mostrando 1-' . min(10, $total) . " de $total compras" : 'Sin resultados';
$L = comp_listas();

$puedeCrear = puede('compras', 'crear');

require_once __DIR__ . '/includes/header.php';
$IN='margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
$LB='font-size:11.5px;font-weight:700;color:var(--text2);';
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Compras</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Compras</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Órdenes de compra a proveedores</p>
    </div>
    <div style="display:flex;gap:9px;flex-wrap:wrap;">
        <button type="button" id="comp-export" style="display:inline-flex;align-items:center;gap:7px;background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:10px 14px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-box-arrow-up" style="color:#3B82F6;"></i>Exportar</button>
        <?php if ($puedeCrear): ?>
        <button type="button" id="comp-nuevo" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:10px 16px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-plus-lg"></i>Nueva Compra</button>
        <?php endif; ?>
    </div>
</div>

<!-- KPIs -->
<div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(139,92,246,.3);"><i class="bi bi-cart-check-fill"></i></div><div style="flex:1;"><div id="kpi-comp-mes" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['mes'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Compras del Mes</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#EF4444,#F87171);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(239,68,68,.3);"><i class="bi bi-arrow-up-circle-fill"></i></div><div style="flex:1;"><div id="kpi-comp-pend" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['pendientes'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Pendientes de Pago</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#3B82F6,#60A5FA);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(59,130,246,.3);"><i class="bi bi-receipt"></i></div><div style="flex:1;"><div id="kpi-comp-itbis" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['itbis'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">ITBIS Pagado</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(13,202,168,.3);"><i class="bi bi-hash"></i></div><div style="flex:1;"><div id="kpi-comp-num" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['num']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">N° de Compras (mes)</div></div></div>
</div>

<!-- filtros -->
<div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <div style="display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:10px 14px;flex:1;min-width:220px;"><i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i><input type="text" id="comp-buscar" placeholder="Buscar por N° compra, proveedor o NCF…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);"></div>
    <select id="comp-prov" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;"><option value="Todos">Todos los proveedores</option><?php foreach ($L['proveedores'] as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['nombre']) ?></option><?php endforeach; ?></select>
    <select id="comp-estado" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;"><option value="Todos">Todos los estados</option><option>Pagada</option><option>Pendiente</option><option>Parcial</option></select>
</div>

<!-- tabla -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:920px;">
            <thead><tr style="background:var(--bg);">
                <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">N° Compra</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Fecha</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Proveedor</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">NCF Proveedor</th>
                <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Total</th>
                <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Estado de Pago</th>
                <th style="padding:13px 16px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Acciones</th>
            </tr></thead>
            <tbody id="comp-tbody"><?= comp_render_filas($filas) ?></tbody>
        </table>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:14px 18px;border-top:1px solid var(--border);">
        <div id="comp-rango" style="font-size:12.5px;color:var(--text2);font-weight:600;"><?= e($rangeText) ?></div>
        <div id="comp-paginacion" style="display:flex;align-items:center;gap:6px;"></div>
    </div>
</div>

<!-- ============ MODAL Compra ============ -->
<div id="comp-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:880px;max-width:100%;max-height:92vh;display:flex;flex-direction:column;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);">
            <div style="display:flex;align-items:center;gap:12px;"><div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;"><i class="bi bi-cart-plus"></i></div><div><div id="comp-modal-titulo" style="font-size:18px;font-weight:800;color:var(--text);">Nueva Compra</div><div style="font-size:12px;color:var(--text2);">Orden de compra a proveedor</div></div></div>
            <button type="button" class="comp-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="comp-form" style="padding:22px;overflow-y:auto;flex:1;display:flex;flex-direction:column;gap:20px;">
            <input type="hidden" name="id" id="comp-id">
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-info-circle"></i> Datos de la compra</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Proveedor *</label><select name="proveedor_id" id="comp-prov-sel" required style="<?= $IN ?>cursor:pointer;"><option value="0">— Seleccionar —</option><?php foreach ($L['proveedores'] as $p): ?><option value="<?= (int)$p['id'] ?>" data-dias="<?= (int)$p['dias_credito'] ?>"><?= e($p['nombre']) ?></option><?php endforeach; ?></select></div>
                    <div><label style="<?= $LB ?>">Fecha</label><input name="fecha" type="date" value="<?= date('Y-m-d') ?>" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">NCF del proveedor</label><input name="ncf_proveedor" placeholder="B0100000789" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Tipo de comprobante</label><select name="tipo_comprobante" style="<?= $IN ?>cursor:pointer;"><option>Crédito Fiscal (B01)</option><option>Gastos Menores (B11)</option><option>Consumo (B02)</option></select></div>
                    <div><label style="<?= $LB ?>">Condición</label><select name="condicion" id="comp-cond" style="<?= $IN ?>cursor:pointer;"><option value="contado">Contado</option><option value="credito">Crédito</option></select></div>
                    <div id="comp-venc-wrap" style="display:none;"><label style="<?= $LB ?>">Vencimiento</label><input name="fecha_vencimiento" id="comp-venc" type="date" style="<?= $IN ?>"></div>
                </div>
            </div>

            <div>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;"><i class="bi bi-box-seam"></i> Productos</div>
                    <button type="button" id="comp-add" style="display:inline-flex;align-items:center;gap:6px;background:rgba(13,202,168,.12);border:1px solid rgba(13,202,168,.3);color:#0DCAA8;font-weight:700;font-size:12px;padding:7px 12px;border-radius:9px;cursor:pointer;font-family:inherit;"><i class="bi bi-plus-lg"></i>Agregar producto</button>
                </div>
                <div style="overflow-x:auto;border:1px solid var(--border);border-radius:12px;">
                    <table style="width:100%;border-collapse:collapse;min-width:680px;">
                        <thead><tr style="background:var(--bg);">
                            <th style="padding:10px 12px;text-align:left;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Producto</th>
                            <th style="padding:10px 12px;text-align:center;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Cant.</th>
                            <th style="padding:10px 12px;text-align:right;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Costo unit.</th>
                            <th style="padding:10px 12px;text-align:right;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Desc.</th>
                            <th style="padding:10px 12px;text-align:right;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Subtotal</th>
                            <th style="padding:10px 12px;width:40px;"></th>
                        </tr></thead>
                        <tbody id="comp-items"></tbody>
                    </table>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;">
                <div style="width:300px;background:linear-gradient(135deg,rgba(13,202,168,.08),rgba(13,202,168,.02));border:1px solid rgba(13,202,168,.28);border-radius:14px;padding:16px;display:flex;flex-direction:column;gap:11px;">
                    <div style="display:flex;justify-content:space-between;font-size:13.5px;"><span style="color:var(--text2);font-weight:600;">Subtotal</span><span id="comp-subtotal" style="font-weight:700;color:var(--text);">RD$ 0.00</span></div>
                    <div style="display:flex;justify-content:space-between;font-size:13.5px;"><span style="color:var(--text2);font-weight:600;">Descuento</span><span id="comp-descuento" style="font-weight:700;color:#EF4444;">−RD$ 0.00</span></div>
                    <div style="display:flex;justify-content:space-between;font-size:13.5px;"><span style="color:var(--text2);font-weight:600;">ITBIS (18%)</span><span id="comp-itbis-m" style="font-weight:700;color:var(--text);">RD$ 0.00</span></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px dashed rgba(13,202,168,.4);padding-top:11px;"><span style="font-weight:800;font-size:15px;color:var(--text);">Total</span><span id="comp-total" style="font-weight:800;font-size:22px;color:#0DCAA8;letter-spacing:-.5px;">RD$ 0.00</span></div>
                </div>
            </div>
        </form>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);">
            <button type="button" class="comp-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button>
            <button type="button" id="comp-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Guardar Compra</button>
        </div>
    </div>
</div>

<?php
$cfg=json_encode(['paginas'=>$paginas,'itbis'=>(float)config('itbis_porcentaje',ITBIS),'productos'=>$L['productos']],JSON_UNESCAPED_UNICODE);
$scripts_extra = <<<HTML
<script>
(function(){
  const CFG={$cfg};
  const \$=function(id){return document.getElementById(id);};
  let estado={q:'',proveedor:'Todos',estado:'Todos',pagina:1,paginas:CFG.paginas};
  let items=[]; const PRODS=CFG.productos;
  const tbody=\$('comp-tbody'), modal=\$('comp-modal'), form=\$('comp-form');

  function setT(id,v){ var el=\$(id); if(el) el.textContent=v; }

  function cargar(){
    Servinet.ajax('ajax/compras.php',{accion:'listar',q:estado.q,proveedor:estado.proveedor,estado:estado.estado,pagina:estado.pagina}).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'Error'); return; }
      var d=r.datos; tbody.innerHTML=d.html;
      setT('kpi-comp-mes',Servinet.rd(d.kpis.mes)); setT('kpi-comp-pend',Servinet.rd(d.kpis.pendientes));
      setT('kpi-comp-itbis',Servinet.rd(d.kpis.itbis)); setT('kpi-comp-num',Number(d.kpis.num).toLocaleString());
      setT('comp-rango',d.rangeText); estado.pagina=d.pagina; estado.paginas=d.paginas; paginar(); enlazar();
    });
  }
  function paginar(){
    var c=\$('comp-paginacion'),h='';
    var btn=function(l,pg,dis,act){return '<button '+(dis?'disabled':'')+' data-pg="'+pg+'" style="min-width:32px;height:32px;padding:0 8px;border-radius:9px;cursor:'+(dis?'default':'pointer')+';font-weight:700;font-size:13px;border:1px solid '+(act?'#0DCAA8':'var(--border)')+';background:'+(act?'linear-gradient(135deg,#0DCAA8,#00B894)':'var(--surface)')+';color:'+(act?'#fff':'var(--text)')+';opacity:'+(dis?'.5':'1')+';">'+l+'</button>';};
    h+=btn('<i class="bi bi-chevron-left"></i>',estado.pagina-1,estado.pagina<=1,false);
    for(var p=1;p<=estado.paginas;p++){ if(estado.paginas>7&&p>2&&p<estado.paginas-1&&Math.abs(p-estado.pagina)>1){ if(p===3)h+='<span style="color:var(--text2);padding:0 4px;">…</span>'; continue;} h+=btn(p,p,false,p===estado.pagina);}
    h+=btn('<i class="bi bi-chevron-right"></i>',estado.pagina+1,estado.pagina>=estado.paginas,false);
    c.innerHTML=h; c.querySelectorAll('button[data-pg]').forEach(function(b){ b.addEventListener('click',function(){var pg=parseInt(b.getAttribute('data-pg')); if(pg>=1&&pg<=estado.paginas){estado.pagina=pg;cargar();}}); });
  }
  function enlazar(){
    tbody.querySelectorAll('.comp-ver').forEach(function(b){ b.addEventListener('click',function(){ imprimir(b.getAttribute('data-id')); }); });
    tbody.querySelectorAll('.comp-imprimir').forEach(function(b){ b.addEventListener('click',function(){ imprimir(b.getAttribute('data-id')); }); });
    tbody.querySelectorAll('.comp-pagar').forEach(function(b){ b.addEventListener('click',function(){ window.location.href='cuentas-pagar.php'; }); });
  }

  function opcionesProd(sel){ return '<option value="0">— Producto / descripción —</option>'+PRODS.map(function(p){ return '<option value="'+p.id+'" data-costo="'+p.precio_compra+'" data-nombre="'+(p.nombre||'').replace(/"/g,'&quot;')+'"'+(p.id==sel?' selected':'')+'>'+p.nombre+'</option>'; }).join(''); }
  function filaItem(it,i){
    var sub=Math.max(0,(it.cantidad||0)*(it.costo||0)-(it.descuento||0));
    return '<tr data-i="'+i+'" style="border-top:1px solid var(--border);">'
      +'<td style="padding:7px 10px;"><select class="it-prod" style="width:100%;min-width:180px;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:8px;padding:7px 8px;font-family:inherit;font-size:12px;cursor:pointer;">'+opcionesProd(it.producto_id)+'</select><input class="it-desc" value="'+(it.descripcion||'').replace(/"/g,'&quot;')+'" placeholder="Descripción libre" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:8px;padding:6px 8px;font-family:inherit;font-size:11.5px;outline:none;"></td>'
      +'<td style="padding:7px 10px;"><div style="display:flex;align-items:center;gap:4px;justify-content:center;"><button type="button" class="it-dec" style="width:22px;height:22px;border:none;border-radius:6px;background:var(--hover);color:var(--text);cursor:pointer;font-size:12px;">−</button><span class="it-qty" style="min-width:18px;text-align:center;font-weight:800;font-size:12.5px;color:var(--text);">'+(it.cantidad||1)+'</span><button type="button" class="it-inc" style="width:22px;height:22px;border:none;border-radius:6px;background:#0DCAA8;color:#fff;cursor:pointer;font-size:12px;">+</button></div></td>'
      +'<td style="padding:7px 10px;text-align:right;"><input class="it-costo" value="'+(it.costo||0)+'" inputmode="decimal" style="width:90px;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:8px;padding:7px 8px;font-family:inherit;font-size:12px;text-align:right;outline:none;"></td>'
      +'<td style="padding:7px 10px;text-align:right;"><input class="it-dval" value="'+(it.descuento||0)+'" inputmode="decimal" style="width:72px;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:8px;padding:7px 8px;font-family:inherit;font-size:12px;text-align:right;outline:none;"></td>'
      +'<td class="it-sub" style="padding:7px 10px;text-align:right;font-weight:800;font-size:12.5px;color:var(--text);">'+Servinet.rd(sub)+'</td>'
      +'<td style="padding:7px 10px;text-align:center;"><button type="button" class="it-rm" style="border:none;background:transparent;color:#EF4444;cursor:pointer;font-size:15px;"><i class="bi bi-x-circle"></i></button></td></tr>';
  }
  function pintarItems(){
    var t=\$('comp-items');
    t.innerHTML = items.length ? items.map(filaItem).join('') : '<tr><td colspan="6" style="padding:18px;text-align:center;color:var(--text2);font-size:12.5px;">Agrega productos con el botón de arriba.</td></tr>';
    t.querySelectorAll('tr[data-i]').forEach(function(tr){
      var i=parseInt(tr.getAttribute('data-i'));
      var leer=function(){ var it=items[i];
        it.costo=parseFloat(tr.querySelector('.it-costo').value)||0;
        it.descuento=parseFloat(tr.querySelector('.it-dval').value)||0;
        it.descripcion=tr.querySelector('.it-desc').value;
        var sub=Math.max(0,it.cantidad*it.costo-it.descuento); tr.querySelector('.it-sub').textContent=Servinet.rd(sub); totales();
      };
      tr.querySelector('.it-prod').addEventListener('change',function(){ var o=this.selectedOptions[0]; items[i].producto_id=parseInt(this.value)||0; if(items[i].producto_id>0){ items[i].descripcion=o.getAttribute('data-nombre'); items[i].costo=parseFloat(o.getAttribute('data-costo'))||0; pintarItems(); } });
      tr.querySelector('.it-desc').addEventListener('input',leer);
      tr.querySelector('.it-costo').addEventListener('input',leer);
      tr.querySelector('.it-dval').addEventListener('input',leer);
      tr.querySelector('.it-inc').addEventListener('click',function(){ items[i].cantidad++; pintarItems(); });
      tr.querySelector('.it-dec').addEventListener('click',function(){ items[i].cantidad=Math.max(1,items[i].cantidad-1); pintarItems(); });
      tr.querySelector('.it-rm').addEventListener('click',function(){ items.splice(i,1); pintarItems(); });
    });
    totales();
  }
  function totales(){
    var sub=0,desc=0;
    items.forEach(function(it){ sub+=(it.cantidad||0)*(it.costo||0); desc+=(parseFloat(it.descuento)||0); });
    var base=Math.max(0,sub-desc), itbis=Math.round(base*(CFG.itbis/100)*100)/100, total=Math.round((base+itbis)*100)/100;
    setT('comp-subtotal',Servinet.rd(sub)); setT('comp-descuento','−'+Servinet.rd(desc)); setT('comp-itbis-m',Servinet.rd(itbis)); setT('comp-total',Servinet.rd(total));
  }

  function abrir(){ modal.style.display='flex'; }
  function cerrar(){ modal.style.display='none'; }
  function nuevo(){
    form.reset(); \$('comp-id').value=''; \$('comp-modal-titulo').textContent='Nueva Compra';
    items=[{producto_id:0,descripcion:'',cantidad:1,costo:0,descuento:0}]; pintarItems();
    \$('comp-venc-wrap').style.display='none'; \$('comp-guardar').style.display=''; abrir();
  }
  function imprimir(id){
    Servinet.ajax('ajax/compras.php',{accion:'ticket',id:id}).then(function(r){
      if(!r||!r.ok){ Servinet.error('No se pudo cargar'); return; }
      var c=r.datos, emp=c.empresa||{};
      var filas=(c.items||[]).map(function(l){ return '<tr><td>'+l.descripcion+'</td><td style="text-align:center;">'+(+l.cantidad)+'</td><td style="text-align:right;">'+Servinet.rd(l.costo,false)+'</td><td style="text-align:right;">'+Servinet.rd(l.total,false)+'</td></tr>'; }).join('');
      var w=window.open('','_blank','width=800,height=900');
      w.document.write('<html><head><title>'+c.numero+'</title><style>body{font-family:Arial,sans-serif;padding:30px;color:#1F2937;}h1{color:#0DCAA8;}table{width:100%;border-collapse:collapse;margin-top:12px;}th,td{padding:7px;border-bottom:1px solid #eee;font-size:13px;}th{text-align:left;background:#F4F6FA;}</style></head><body>'
        +'<div style="display:flex;justify-content:space-between;"><div><h1>'+(emp.nombre||'Servinet')+'</h1><div style="font-size:12px;color:#6B7280;">RNC: '+(emp.rnc||'')+'</div></div><div style="text-align:right;"><h2>ORDEN DE COMPRA</h2><div style="font-weight:800;color:#0DCAA8;">'+c.numero+'</div><div style="font-size:12px;">Fecha: '+c.fecha+'</div></div></div>'
        +'<div style="margin-top:10px;padding:10px;background:#F4F6FA;border-radius:8px;"><b>Proveedor:</b> '+(c.proveedor_nombre||'')+' · NCF: '+(c.ncf_proveedor||'—')+'</div>'
        +'<table><thead><tr><th>Producto</th><th style="text-align:center;">Cant</th><th style="text-align:right;">Costo</th><th style="text-align:right;">Total</th></tr></thead><tbody>'+filas+'</tbody></table>'
        +'<div style="margin-top:12px;margin-left:auto;width:260px;"><div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Subtotal</span><span>'+Servinet.rd(c.subtotal,false)+'</span></div><div style="display:flex;justify-content:space-between;padding:4px 0;"><span>ITBIS</span><span>'+Servinet.rd(c.itbis,false)+'</span></div><div style="display:flex;justify-content:space-between;padding:8px 0;border-top:2px solid #0DCAA8;font-weight:800;"><span>TOTAL</span><span>'+Servinet.rd(c.total,false)+'</span></div></div>'
        +'<script>window.onload=function(){window.print();}<\/script></body></html>'); w.document.close();
    });
  }
  function guardar(){
    if(\$('comp-prov-sel').value==='0'){ Servinet.error('Selecciona un proveedor.'); return; }
    var validos=items.filter(function(it){ return (it.producto_id>0 || (it.descripcion||'').trim()) && it.cantidad>0; });
    if(!validos.length){ Servinet.error('Agrega al menos un producto.'); return; }
    var datos={accion:'guardar'};
    Array.prototype.forEach.call(form.elements,function(el){ if(el.name) datos[el.name]=el.value; });
    datos.items=JSON.stringify(validos);
    var btn=\$('comp-guardar'); btn.disabled=true;
    Servinet.ajax('ajax/compras.php',datos).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo guardar'); return; }
      cerrar(); Servinet.toast(r.mensaje); cargar();
    });
  }

  document.addEventListener('DOMContentLoaded', function(){
    var nb=\$('comp-nuevo'); if(nb) nb.addEventListener('click', nuevo);
    \$('comp-guardar').addEventListener('click', guardar);
    \$('comp-add').addEventListener('click', function(){ items.push({producto_id:0,descripcion:'',cantidad:1,costo:0,descuento:0}); pintarItems(); });
    document.querySelectorAll('.comp-cerrar').forEach(function(b){ b.addEventListener('click', cerrar); });
    modal.addEventListener('click', function(ev){ if(ev.target===modal) cerrar(); });
    \$('comp-cond').addEventListener('change', function(){ var cr=this.value==='credito'; \$('comp-venc-wrap').style.display=cr?'block':'none'; if(cr&&!\$('comp-venc').value){ var o=\$('comp-prov-sel').selectedOptions[0]; var dias=o?parseInt(o.getAttribute('data-dias'))||30:30; var f=new Date(); f.setDate(f.getDate()+dias); \$('comp-venc').value=f.toISOString().slice(0,10);} });
    \$('comp-export').addEventListener('click', function(){ window.print(); });
    var t=null; \$('comp-buscar').addEventListener('input', function(){ clearTimeout(t); t=setTimeout(function(){ estado.q=\$('comp-buscar').value.trim(); estado.pagina=1; cargar(); },300); });
    \$('comp-prov').addEventListener('change', function(){ estado.proveedor=\$('comp-prov').value; estado.pagina=1; cargar(); });
    \$('comp-estado').addEventListener('change', function(){ estado.estado=\$('comp-estado').value; estado.pagina=1; cargar(); });
    paginar(); enlazar();
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
