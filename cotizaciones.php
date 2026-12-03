<?php
/**
 * =====================================================================
 *  SERVINET · cotizaciones.php
 *  Cotizaciones — copia EXACTA de cotizaciones.html, 100% funcional:
 *  listado con KPIs, modal con ítems editables, guardar en BD,
 *  convertir a venta real, imprimir y exportar.
 * =====================================================================
 */
define('SVN_COTIZACIONES_INCLUDE', true);
require_once __DIR__ . '/ajax/cotizaciones.php';

$titulo_pagina = 'Cotizaciones';
$modulo_actual = 'cotizaciones';

$K = cot_kpis();
list($filas, $total) = cot_listar('', 'Todos', 1, 10);
$paginas   = max(1, (int) ceil($total / 10));
$rangeText = $total ? 'Mostrando 1-' . min(10, $total) . " de $total cotizaciones" : 'Sin resultados';
$CLIENTES  = db_todo("SELECT id,nombre,rnc_cedula,telefono,email,direccion FROM clientes WHERE estatus='activo' ORDER BY nombre LIMIT 300");

$puedeCrear = puede('cotizaciones', 'crear');

require_once __DIR__ . '/includes/header.php';
$IN='margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
$LB='font-size:11.5px;font-weight:700;color:var(--text2);';
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Cotizaciones</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Cotizaciones</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Presupuestos y propuestas a clientes</p>
    </div>
    <div style="display:flex;gap:9px;flex-wrap:wrap;">
        <button type="button" id="cot-pdf" style="display:inline-flex;align-items:center;gap:7px;background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:10px 14px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-file-earmark-pdf" style="color:#EF4444;"></i>Exportar PDF</button>
        <?php if ($puedeCrear): ?>
        <button type="button" id="cot-nuevo" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:10px 16px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-plus-lg"></i>Nueva Cotización</button>
        <?php endif; ?>
    </div>
</div>

<!-- KPIs -->
<div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#3B82F6,#60A5FA);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(59,130,246,.3);"><i class="bi bi-file-earmark-text-fill"></i></div>
        <div style="flex:1;"><div id="kpi-cot-total" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['total']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Total Cotizaciones</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(139,92,246,.3);"><i class="bi bi-send-fill"></i></div>
        <div style="flex:1;"><div id="kpi-cot-enviadas" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['enviadas']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Enviadas</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#10B981,#34D399);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(16,185,129,.3);"><i class="bi bi-check2-circle"></i></div>
        <div style="flex:1;"><div id="kpi-cot-aprobadas" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['aprobadas']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Aprobadas</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(13,202,168,.3);"><i class="bi bi-cash-coin"></i></div>
        <div style="flex:1;"><div id="kpi-cot-convertidas" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['convertidas'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Convertidas a Venta</div></div>
    </div>
</div>

<!-- filtros -->
<div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <div style="display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:10px 14px;flex:1;min-width:220px;"><i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i><input type="text" id="cot-buscar" placeholder="Buscar por N°, cliente o vendedor…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);"></div>
    <select id="cot-estado" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;"><option value="Todos">Todos los estados</option><option>Borrador</option><option>Enviada</option><option>Aprobada</option><option>Rechazada</option><option value="Convertida">Convertida a venta</option></select>
</div>

<!-- tabla -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:880px;">
            <thead><tr style="background:var(--bg);">
                <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">N°</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Cliente</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Fecha</th>
                <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Total</th>
                <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Estado</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Vendedor</th>
                <th style="padding:13px 16px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Acciones</th>
            </tr></thead>
            <tbody id="cot-tbody"><?= cot_render_filas($filas) ?></tbody>
        </table>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:14px 18px;border-top:1px solid var(--border);">
        <div id="cot-rango" style="font-size:12.5px;color:var(--text2);font-weight:600;"><?= e($rangeText) ?></div>
        <div id="cot-paginacion" style="display:flex;align-items:center;gap:6px;"></div>
    </div>
</div>

<!-- ============ MODAL Cotización ============ -->
<div id="cot-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:880px;max-width:100%;max-height:92vh;display:flex;flex-direction:column;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);">
            <div style="display:flex;align-items:center;gap:12px;"><div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;"><i class="bi bi-file-earmark-text"></i></div><div><div id="cot-modal-titulo" style="font-size:18px;font-weight:800;color:var(--text);">Nueva Cotización</div><div style="font-size:12px;color:var(--text2);">Crea un presupuesto para el cliente</div></div></div>
            <button type="button" class="cot-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="cot-form" style="padding:22px;overflow-y:auto;flex:1;display:flex;flex-direction:column;gap:20px;">
            <input type="hidden" name="id" id="cot-id">
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-info-circle"></i> Información general</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                    <div><label style="<?= $LB ?>">Número</label><input id="cot-numero" readonly placeholder="(automático)" style="<?= $IN ?>opacity:.7;"></div>
                    <div><label style="<?= $LB ?>">Fecha</label><input name="fecha" type="date" value="<?= date('Y-m-d') ?>" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Cliente</label><select name="cliente_id" id="cot-cliente" style="<?= $IN ?>cursor:pointer;"><option value="0">— Cliente —</option><?php foreach ($CLIENTES as $c): ?><option value="<?= (int)$c['id'] ?>" data-doc="<?= e($c['rnc_cedula']) ?>" data-tel="<?= e($c['telefono']) ?>" data-email="<?= e($c['email']) ?>" data-dir="<?= e($c['direccion']) ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?></select></div>
                    <div><label style="<?= $LB ?>">RNC / Cédula</label><input id="cot-doc" readonly style="<?= $IN ?>opacity:.7;"></div>
                    <div><label style="<?= $LB ?>">Teléfono</label><input id="cot-tel" readonly style="<?= $IN ?>opacity:.7;"></div>
                    <div><label style="<?= $LB ?>">Email</label><input id="cot-email" readonly style="<?= $IN ?>opacity:.7;"></div>
                </div>
            </div>

            <div>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;"><i class="bi bi-list-ul"></i> Ítems de la cotización</div>
                    <button type="button" id="cot-add-item" style="display:inline-flex;align-items:center;gap:6px;background:rgba(13,202,168,.12);border:1px solid rgba(13,202,168,.3);color:#0DCAA8;font-weight:700;font-size:12px;padding:7px 12px;border-radius:9px;cursor:pointer;font-family:inherit;"><i class="bi bi-plus-lg"></i>Agregar ítem</button>
                </div>
                <div style="overflow-x:auto;border:1px solid var(--border);border-radius:12px;">
                    <table style="width:100%;border-collapse:collapse;min-width:720px;">
                        <thead><tr style="background:var(--bg);">
                            <th style="padding:10px 12px;text-align:left;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Código</th>
                            <th style="padding:10px 12px;text-align:left;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Descripción</th>
                            <th style="padding:10px 12px;text-align:left;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Tipo</th>
                            <th style="padding:10px 12px;text-align:center;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Cant.</th>
                            <th style="padding:10px 12px;text-align:right;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Precio</th>
                            <th style="padding:10px 12px;text-align:right;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Desc.</th>
                            <th style="padding:10px 12px;text-align:right;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Subtotal</th>
                            <th style="padding:10px 12px;width:40px;"></th>
                        </tr></thead>
                        <tbody id="cot-items"></tbody>
                    </table>
                </div>
            </div>

            <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">
                <div>
                    <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-card-checklist"></i> Condiciones</div>
                    <div style="display:flex;flex-direction:column;gap:13px;">
                        <div><label style="<?= $LB ?>">Validez de la cotización (días)</label><input name="validez_dias" type="number" min="1" value="15" style="<?= $IN ?>"></div>
                        <div><label style="<?= $LB ?>">Condiciones de pago</label><select name="condiciones_pago" style="<?= $IN ?>cursor:pointer;"><option>Contado</option><option>50% inicial, 50% contra entrega</option><option>Crédito 30 días</option></select></div>
                        <div><label style="<?= $LB ?>">Observaciones</label><textarea name="observaciones" rows="2" placeholder="Notas para el cliente…" style="<?= $IN ?>resize:vertical;"></textarea></div>
                    </div>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-calculator"></i> Resumen de pago</div>
                    <div style="background:linear-gradient(135deg,rgba(13,202,168,.08),rgba(13,202,168,.02));border:1px solid rgba(13,202,168,.28);border-radius:14px;padding:16px;display:flex;flex-direction:column;gap:11px;">
                        <div style="display:flex;justify-content:space-between;font-size:13.5px;"><span style="color:var(--text2);font-weight:600;">Subtotal</span><span id="cot-subtotal" style="font-weight:700;color:var(--text);">RD$ 0.00</span></div>
                        <div style="display:flex;justify-content:space-between;font-size:13.5px;"><span style="color:var(--text2);font-weight:600;">Descuento</span><span id="cot-descuento" style="font-weight:700;color:#EF4444;">−RD$ 0.00</span></div>
                        <div style="display:flex;justify-content:space-between;font-size:13.5px;"><span style="color:var(--text2);font-weight:600;">ITBIS (18%)</span><span id="cot-itbis" style="font-weight:700;color:var(--text);">RD$ 0.00</span></div>
                        <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px dashed rgba(13,202,168,.4);padding-top:11px;"><span style="font-weight:800;font-size:15px;color:var(--text);">Total</span><span id="cot-total" style="font-weight:800;font-size:22px;color:#0DCAA8;letter-spacing:-.5px;">RD$ 0.00</span></div>
                    </div>
                </div>
            </div>
        </form>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);">
            <button type="button" class="cot-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button>
            <button type="button" id="cot-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Guardar Cotización</button>
        </div>
    </div>
</div>

<?php
$cfg=json_encode(['paginas'=>$paginas,'itbis'=>(float)config('itbis_porcentaje',ITBIS)],JSON_UNESCAPED_UNICODE);
$scripts_extra = <<<HTML
<script>
(function(){
  const CFG={$cfg};
  const \$=function(id){return document.getElementById(id);};
  let estado={q:'',estado:'Todos',pagina:1,paginas:CFG.paginas};
  let items=[];
  const tbody=\$('cot-tbody'), modal=\$('cot-modal'), form=\$('cot-form');

  function setT(id,v){ var el=\$(id); if(el) el.textContent=v; }

  function cargar(){
    Servinet.ajax('ajax/cotizaciones.php',{accion:'listar',q:estado.q,estado:estado.estado,pagina:estado.pagina}).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'Error'); return; }
      var d=r.datos; tbody.innerHTML=d.html;
      setT('kpi-cot-total',Number(d.kpis.total).toLocaleString());
      setT('kpi-cot-enviadas',Number(d.kpis.enviadas).toLocaleString());
      setT('kpi-cot-aprobadas',Number(d.kpis.aprobadas).toLocaleString());
      setT('kpi-cot-convertidas',Servinet.rd(d.kpis.convertidas));
      setT('cot-rango',d.rangeText);
      estado.pagina=d.pagina; estado.paginas=d.paginas; paginar(); enlazar();
    });
  }
  function paginar(){
    var c=\$('cot-paginacion'),h='';
    var btn=function(l,pg,dis,act){return '<button '+(dis?'disabled':'')+' data-pg="'+pg+'" style="min-width:32px;height:32px;padding:0 8px;border-radius:9px;cursor:'+(dis?'default':'pointer')+';font-weight:700;font-size:13px;border:1px solid '+(act?'#0DCAA8':'var(--border)')+';background:'+(act?'linear-gradient(135deg,#0DCAA8,#00B894)':'var(--surface)')+';color:'+(act?'#fff':'var(--text)')+';opacity:'+(dis?'.5':'1')+';">'+l+'</button>';};
    h+=btn('<i class="bi bi-chevron-left"></i>',estado.pagina-1,estado.pagina<=1,false);
    for(var p=1;p<=estado.paginas;p++){ if(estado.paginas>7&&p>2&&p<estado.paginas-1&&Math.abs(p-estado.pagina)>1){ if(p===3)h+='<span style="color:var(--text2);padding:0 4px;">…</span>'; continue;} h+=btn(p,p,false,p===estado.pagina);}
    h+=btn('<i class="bi bi-chevron-right"></i>',estado.pagina+1,estado.pagina>=estado.paginas,false);
    c.innerHTML=h; c.querySelectorAll('button[data-pg]').forEach(function(b){ b.addEventListener('click',function(){var pg=parseInt(b.getAttribute('data-pg')); if(pg>=1&&pg<=estado.paginas){estado.pagina=pg;cargar();}}); });
  }
  function enlazar(){
    tbody.querySelectorAll('.cot-ver,.cot-editar').forEach(function(b){ b.addEventListener('click',function(){ abrirEditar(b.getAttribute('data-id'), b.classList.contains('cot-ver')); }); });
    tbody.querySelectorAll('.cot-imprimir').forEach(function(b){ b.addEventListener('click',function(){ imprimir(b.getAttribute('data-id')); }); });
    tbody.querySelectorAll('.cot-convertir').forEach(function(b){ b.addEventListener('click',function(){ convertir(b.getAttribute('data-id'),b.getAttribute('data-num')); }); });
  }

  // ---- Ítems ----
  function filaItem(it,i){
    var sub=Math.max(0,(it.cantidad||0)*(it.precio||0)-(it.descuento||0));
    return '<tr data-i="'+i+'" style="border-top:1px solid var(--border);">'
      +'<td style="padding:7px 10px;"><input class="it-code" value="'+(it.codigo||'')+'" style="width:84px;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:8px;padding:7px 8px;font-family:inherit;font-size:12px;outline:none;"></td>'
      +'<td style="padding:7px 10px;"><input class="it-desc" value="'+(it.descripcion||'').replace(/"/g,'&quot;')+'" style="width:100%;min-width:150px;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:8px;padding:7px 8px;font-family:inherit;font-size:12px;outline:none;"></td>'
      +'<td style="padding:7px 10px;"><select class="it-tipo" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:8px;padding:7px 8px;font-family:inherit;font-size:12px;cursor:pointer;"><option'+(it.tipo==='Producto'?' selected':'')+'>Producto</option><option'+(it.tipo==='Servicio'?' selected':'')+'>Servicio</option><option'+(it.tipo==='Reparación'?' selected':'')+'>Reparación</option><option'+(it.tipo==='Repuesto'?' selected':'')+'>Repuesto</option></select></td>'
      +'<td style="padding:7px 10px;"><div style="display:flex;align-items:center;gap:4px;justify-content:center;"><button type="button" class="it-dec" style="width:22px;height:22px;border:none;border-radius:6px;background:var(--hover);color:var(--text);cursor:pointer;font-size:12px;">−</button><span class="it-qty" style="min-width:18px;text-align:center;font-weight:800;font-size:12.5px;color:var(--text);">'+(it.cantidad||1)+'</span><button type="button" class="it-inc" style="width:22px;height:22px;border:none;border-radius:6px;background:#0DCAA8;color:#fff;cursor:pointer;font-size:12px;">+</button></div></td>'
      +'<td style="padding:7px 10px;text-align:right;"><input class="it-precio" value="'+(it.precio||0)+'" inputmode="decimal" style="width:90px;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:8px;padding:7px 8px;font-family:inherit;font-size:12px;text-align:right;outline:none;"></td>'
      +'<td style="padding:7px 10px;text-align:right;"><input class="it-desc-val" value="'+(it.descuento||0)+'" inputmode="decimal" style="width:72px;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:8px;padding:7px 8px;font-family:inherit;font-size:12px;text-align:right;outline:none;"></td>'
      +'<td class="it-sub" style="padding:7px 10px;text-align:right;font-weight:800;font-size:12.5px;color:var(--text);">'+Servinet.rd(sub)+'</td>'
      +'<td style="padding:7px 10px;text-align:center;"><button type="button" class="it-rm" style="border:none;background:transparent;color:#EF4444;cursor:pointer;font-size:15px;"><i class="bi bi-x-circle"></i></button></td></tr>';
  }
  function pintarItems(){
    var t=\$('cot-items');
    if(!items.length){ t.innerHTML='<tr><td colspan="8" style="padding:18px;text-align:center;color:var(--text2);font-size:12.5px;">Agrega ítems con el botón de arriba.</td></tr>'; }
    else t.innerHTML=items.map(filaItem).join('');
    t.querySelectorAll('tr[data-i]').forEach(function(tr){
      var i=parseInt(tr.getAttribute('data-i'));
      var leer=function(){ var it=items[i];
        it.codigo=tr.querySelector('.it-code').value;
        it.descripcion=tr.querySelector('.it-desc').value;
        it.tipo=tr.querySelector('.it-tipo').value;
        it.precio=parseFloat(tr.querySelector('.it-precio').value)||0;
        it.descuento=parseFloat(tr.querySelector('.it-desc-val').value)||0;
        var sub=Math.max(0,it.cantidad*it.precio-it.descuento);
        tr.querySelector('.it-sub').textContent=Servinet.rd(sub); totales();
      };
      tr.querySelector('.it-code').addEventListener('input',leer);
      tr.querySelector('.it-code').addEventListener('blur',function(){ buscarProducto(i,tr.querySelector('.it-code').value,tr); });
      tr.querySelector('.it-desc').addEventListener('input',leer);
      tr.querySelector('.it-tipo').addEventListener('change',leer);
      tr.querySelector('.it-precio').addEventListener('input',leer);
      tr.querySelector('.it-desc-val').addEventListener('input',leer);
      tr.querySelector('.it-inc').addEventListener('click',function(){ items[i].cantidad++; pintarItems(); });
      tr.querySelector('.it-dec').addEventListener('click',function(){ items[i].cantidad=Math.max(1,items[i].cantidad-1); pintarItems(); });
      tr.querySelector('.it-rm').addEventListener('click',function(){ items.splice(i,1); pintarItems(); });
    });
    totales();
  }
  function buscarProducto(i,code,tr){
    if(!code) return;
    Servinet.ajax('ajax/cotizaciones.php',{accion:'producto',q:code}).then(function(r){
      if(r&&r.ok&&r.datos.productos.length){ var p=r.datos.productos[0];
        items[i].producto_id=p.id; items[i].descripcion=p.nombre; items[i].precio=parseFloat(p.precio_venta); items[i].codigo=p.codigo;
        pintarItems();
      }
    });
  }
  function totales(){
    var sub=0,desc=0;
    items.forEach(function(it){ sub+=(it.cantidad||0)*(it.precio||0); desc+=(parseFloat(it.descuento)||0); });
    var base=Math.max(0,sub-desc), itbis=Math.round(base*(CFG.itbis/100)*100)/100, total=Math.round((base+itbis)*100)/100;
    setT('cot-subtotal',Servinet.rd(sub)); setT('cot-descuento','−'+Servinet.rd(desc)); setT('cot-itbis',Servinet.rd(itbis)); setT('cot-total',Servinet.rd(total));
  }

  function abrir(){ modal.style.display='flex'; }
  function cerrar(){ modal.style.display='none'; }
  function syncCliente(){
    var o=\$('cot-cliente').selectedOptions[0];
    \$('cot-doc').value=o?(o.getAttribute('data-doc')||''):''; \$('cot-tel').value=o?(o.getAttribute('data-tel')||''):''; \$('cot-email').value=o?(o.getAttribute('data-email')||''):'';
  }
  function nuevo(){
    form.reset(); \$('cot-id').value=''; \$('cot-numero').value=''; \$('cot-modal-titulo').textContent='Nueva Cotización';
    items=[{codigo:'',descripcion:'',tipo:'Producto',cantidad:1,precio:0,descuento:0,producto_id:0}]; pintarItems(); syncCliente();
    \$('cot-guardar').style.display=''; abrir();
  }
  function abrirEditar(id,soloVer){
    Servinet.ajax('ajax/cotizaciones.php',{accion:'obtener',id:id}).then(function(r){
      if(!r||!r.ok){ Servinet.error('No encontrada'); return; }
      var c=r.datos; form.reset();
      \$('cot-id').value=c.id; \$('cot-numero').value=c.numero;
      \$('cot-cliente').value=c.cliente_id||0; syncCliente();
      form.fecha.value=(c.fecha||'').slice(0,10); form.validez_dias.value=c.validez_dias||15; form.condiciones_pago.value=c.condiciones_pago||'Contado'; form.observaciones.value=c.observaciones||'';
      items=(c.items||[]).map(function(it){ return {codigo:'',descripcion:it.descripcion,tipo:it.tipo,cantidad:parseFloat(it.cantidad),precio:parseFloat(it.precio),descuento:parseFloat(it.descuento),producto_id:it.producto_id||0}; });
      if(!items.length) items=[{codigo:'',descripcion:'',tipo:'Producto',cantidad:1,precio:0,descuento:0,producto_id:0}];
      pintarItems();
      \$('cot-modal-titulo').textContent=soloVer?'Detalle de Cotización':'Editar Cotización';
      \$('cot-guardar').style.display=soloVer?'none':'';
      abrir();
    });
  }
  function guardar(){
    var validos=items.filter(function(it){ return it.descripcion && it.cantidad>0; });
    if(!validos.length){ Servinet.error('Agrega al menos un ítem con descripción.'); return; }
    var datos={accion:'guardar', id:\$('cot-id').value, cliente_id:\$('cot-cliente').value, fecha:form.fecha.value, validez_dias:form.validez_dias.value, condiciones_pago:form.condiciones_pago.value, observaciones:form.observaciones.value, items:JSON.stringify(validos)};
    var btn=\$('cot-guardar'); btn.disabled=true;
    Servinet.ajax('ajax/cotizaciones.php',datos).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo guardar'); return; }
      cerrar(); Servinet.toast(r.mensaje); cargar();
    });
  }
  function convertir(id,num){
    Servinet.confirmar('Se creará una venta real a partir de la cotización '+num+', descontando stock y asignando NCF. ¿Continuar?','¿Convertir a venta?').then(function(ok){
      if(!ok) return;
      Servinet.ajax('ajax/cotizaciones.php',{accion:'convertir',id:id}).then(function(r){
        if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo convertir'); return; }
        Servinet.exito(r.mensaje,'Convertida'); cargar();
      });
    });
  }
  function imprimir(id){
    window.open('imprimir.php?tipo=cotizacion&id='+id+'&print=1','_blank');
  }

  document.addEventListener('DOMContentLoaded', function(){
    var nb=\$('cot-nuevo'); if(nb) nb.addEventListener('click', nuevo);
    \$('cot-guardar').addEventListener('click', guardar);
    \$('cot-add-item').addEventListener('click', function(){ items.push({codigo:'',descripcion:'',tipo:'Producto',cantidad:1,precio:0,descuento:0,producto_id:0}); pintarItems(); });
    document.querySelectorAll('.cot-cerrar').forEach(function(b){ b.addEventListener('click', cerrar); });
    modal.addEventListener('click', function(ev){ if(ev.target===modal) cerrar(); });
    \$('cot-cliente').addEventListener('change', syncCliente);
    \$('cot-pdf').addEventListener('click', function(){ window.print(); });

    var t=null; \$('cot-buscar').addEventListener('input', function(){ clearTimeout(t); t=setTimeout(function(){ estado.q=\$('cot-buscar').value.trim(); estado.pagina=1; cargar(); },300); });
    \$('cot-estado').addEventListener('change', function(){ estado.estado=\$('cot-estado').value; estado.pagina=1; cargar(); });
    paginar(); enlazar();
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
