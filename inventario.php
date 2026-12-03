<?php
/**
 * =====================================================================
 *  SERVINET · inventario.php
 *  Inventario y Movimientos — copia EXACTA de inventario.html, 100%
 *  funcional: Entradas, Salidas y Ajustes que ACTUALIZAN el stock real
 *  y dejan traza; Kardex por producto con gráfico ApexCharts en vivo.
 * =====================================================================
 */
define('SVN_INVENTARIO_INCLUDE', true);
require_once __DIR__ . '/ajax/inventario.php';

$titulo_pagina = 'Inventario';
$modulo_actual = 'inventario';

$K = inv_kpis();
list($filas, $total) = inv_listar('', 'Todos', '', 1, 12);
$paginas   = max(1, (int) ceil($total / 12));
$rangeText = $total ? 'Mostrando 1–' . min(12, $total) . " de $total movimientos" : 'Sin resultados';
$PROD = inv_productos();

$puedeCrear = puede('inventario', 'crear');

require_once __DIR__ . '/includes/header.php';
$IN = 'margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:10px 12px;font-family:inherit;font-size:13px;outline:none;';
$LB = 'font-size:11.5px;font-weight:700;color:var(--text2);';
?>

<!-- encabezado + acciones -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Inventario</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Inventario y Movimientos</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Entradas, salidas y ajustes de stock</p>
    </div>
    <div style="display:flex;gap:9px;flex-wrap:wrap;">
        <button type="button" id="inv-kardex-btn" style="display:inline-flex;align-items:center;gap:7px;background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:10px 14px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-graph-up" style="color:#0DCAA8;"></i>Kardex</button>
        <?php if ($puedeCrear): ?>
        <button type="button" class="inv-mov" data-tipo="Entrada" style="display:inline-flex;align-items:center;gap:7px;background:rgba(16,185,129,.13);border:1px solid rgba(16,185,129,.3);color:#10B981;font-weight:700;font-size:13px;padding:10px 14px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-box-arrow-in-down"></i>Entrada</button>
        <button type="button" class="inv-mov" data-tipo="Salida" style="display:inline-flex;align-items:center;gap:7px;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#EF4444;font-weight:700;font-size:13px;padding:10px 14px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-box-arrow-up"></i>Salida</button>
        <button type="button" class="inv-mov" data-tipo="Ajuste" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:10px 16px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-sliders"></i>Ajuste</button>
        <?php endif; ?>
    </div>
</div>

<!-- KPIs -->
<div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#3B82F6,#60A5FA);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(59,130,246,.3);"><i class="bi bi-boxes"></i></div>
        <div style="flex:1;"><div id="kpi-inv-unidades" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['unidades']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Artículos en Stock</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(13,202,168,.3);"><i class="bi bi-cash-stack"></i></div>
        <div style="flex:1;"><div id="kpi-inv-valor" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['valor'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Valor Total</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(139,92,246,.3);"><i class="bi bi-arrow-left-right"></i></div>
        <div style="flex:1;"><div id="kpi-inv-mov" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['movimientos']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Movimientos del Mes</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#F59E0B,#FBBF24);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(245,158,11,.3);"><i class="bi bi-exclamation-triangle-fill"></i></div>
        <div style="flex:1;"><div id="kpi-inv-bajo" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['bajo']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Productos con Stock Bajo</div></div>
    </div>
</div>

<!-- filtros -->
<div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <div style="display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:10px 14px;flex:1;min-width:220px;">
        <i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i>
        <input type="text" id="inv-buscar" placeholder="Buscar por producto, motivo o referencia…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);">
    </div>
    <select id="inv-tipo" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;">
        <option value="Todos">Todos los tipos</option><option>Entrada</option><option>Salida</option><option>Ajuste</option>
    </select>
    <input type="date" id="inv-fecha" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 11px;font-family:inherit;font-size:12.5px;font-weight:600;">
</div>

<!-- tabla -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:920px;">
            <thead>
                <tr style="background:var(--bg);">
                    <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Fecha</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Producto</th>
                    <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Tipo</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Motivo</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Referencia</th>
                    <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Cantidad</th>
                    <th style="padding:13px 16px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Stock Result.</th>
                </tr>
            </thead>
            <tbody id="inv-tbody"><?= inv_render_filas($filas) ?></tbody>
        </table>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:14px 18px;border-top:1px solid var(--border);">
        <div id="inv-rango" style="font-size:12.5px;color:var(--text2);font-weight:600;"><?= e($rangeText) ?></div>
        <div id="inv-paginacion" style="display:flex;align-items:center;gap:6px;"></div>
    </div>
</div>

<!-- ============ MODAL Movimiento ============ -->
<div id="inv-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:560px;max-width:100%;max-height:92vh;display:flex;flex-direction:column;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);">
            <div style="display:flex;align-items:center;gap:12px;"><div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;"><i class="bi bi-arrow-left-right"></i></div><div><div style="font-size:18px;font-weight:800;color:var(--text);">Movimiento de Inventario</div><div style="font-size:12px;color:var(--text2);">Registra una entrada, salida o ajuste</div></div></div>
            <button type="button" class="inv-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="inv-form" style="padding:22px;overflow-y:auto;flex:1;display:flex;flex-direction:column;gap:13px;">
            <div><label style="<?= $LB ?>">Producto *</label><select name="producto_id" id="inv-prod" required style="<?= $IN ?>cursor:pointer;"><option value="">— Seleccionar —</option><?php foreach ($PROD as $p): ?><option value="<?= (int)$p['id'] ?>" data-stock="<?= (int)$p['stock'] ?>"><?= e($p['nombre']) ?> (stock: <?= (int)$p['stock'] ?>)</option><?php endforeach; ?></select></div>
            <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:13px;">
                <div><label style="<?= $LB ?>">Tipo de movimiento</label><select name="tipo" id="inv-tipo-sel" style="<?= $IN ?>cursor:pointer;"><option value="entrada">Entrada</option><option value="salida">Salida</option><option value="ajuste">Ajuste</option></select></div>
                <div><label style="<?= $LB ?>" id="inv-cant-label">Cantidad</label><input name="cantidad" type="number" placeholder="0" style="<?= $IN ?>"></div>
            </div>
            <div id="inv-hint" style="display:none;background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.3);border-radius:10px;padding:9px 13px;font-size:12px;color:var(--text2);"></div>
            <div><label style="<?= $LB ?>">Motivo</label><input name="motivo" placeholder="Ej: Compra a proveedor / Venta / Conteo físico" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Referencia (N° compra o venta)</label><input name="referencia" placeholder="OC-0231 / FAC-001050" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Observaciones</label><textarea name="observaciones" rows="2" placeholder="Notas adicionales…" style="<?= $IN ?>resize:vertical;"></textarea></div>
        </form>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);">
            <button type="button" class="inv-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button>
            <button type="button" id="inv-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Registrar Movimiento</button>
        </div>
    </div>
</div>

<!-- ============ MODAL Kardex ============ -->
<div id="kx-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:760px;max-width:100%;max-height:92vh;display:flex;flex-direction:column;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);">
            <div style="display:flex;align-items:center;gap:12px;"><div style="width:40px;height:40px;border-radius:12px;background:rgba(13,202,168,.13);color:#0DCAA8;display:flex;align-items:center;justify-content:center;font-size:19px;"><i class="bi bi-graph-up"></i></div><div><div style="font-size:18px;font-weight:800;color:var(--text);">Kardex</div><div style="font-size:12px;color:var(--text2);">Historial de movimientos y evolución del stock</div></div></div>
            <button type="button" class="kx-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button>
        </div>
        <div style="padding:22px;overflow-y:auto;flex:1;display:flex;flex-direction:column;gap:18px;">
            <div><label style="<?= $LB ?>">Producto</label><select id="kx-prod" style="<?= $IN ?>cursor:pointer;"><option value="">— Seleccionar producto —</option><?php foreach ($PROD as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['nombre']) ?></option><?php endforeach; ?></select></div>
            <div style="background:var(--bg);border:1px solid var(--border);border-radius:14px;padding:8px 8px 0;">
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;padding:8px 12px 0;"><i class="bi bi-activity"></i> Evolución del stock</div>
                <div id="kx-chart" style="min-height:230px;"></div>
            </div>
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-list-ul"></i> Detalle de entradas y salidas</div>
                <div style="border:1px solid var(--border);border-radius:12px;overflow:hidden;">
                    <table style="width:100%;border-collapse:collapse;">
                        <thead><tr style="background:var(--bg);">
                            <th style="padding:10px 14px;text-align:left;font-size:10.5px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;color:var(--text2);">Fecha</th>
                            <th style="padding:10px 12px;text-align:center;font-size:10.5px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;color:var(--text2);">Tipo</th>
                            <th style="padding:10px 12px;text-align:left;font-size:10.5px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;color:var(--text2);">Motivo</th>
                            <th style="padding:10px 12px;text-align:center;font-size:10.5px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;color:var(--text2);">Cant.</th>
                            <th style="padding:10px 14px;text-align:center;font-size:10.5px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;color:var(--text2);">Stock</th>
                        </tr></thead>
                        <tbody id="kx-tbody"><tr><td colspan="5" style="padding:24px;text-align:center;color:var(--text2);font-size:13px;">Selecciona un producto para ver su kardex.</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$cfg = json_encode(['paginas' => $paginas], JSON_UNESCAPED_UNICODE);
$scripts_extra = <<<HTML
<script>
(function(){
  var CFG={$cfg};
  var estado={ q:'', tipo:'Todos', fecha:'', pagina:1, paginas:CFG.paginas };
  var tbody=document.getElementById('inv-tbody');
  var modal=document.getElementById('inv-modal');
  var kx=document.getElementById('kx-modal');
  var form=document.getElementById('inv-form');
  var kxChart=null;

  function set(id,v){ var el=document.getElementById(id); if(el) el.textContent=v; }

  function cargar(){
    Servinet.ajax('ajax/inventario.php', { accion:'listar', q:estado.q, tipo:estado.tipo, fecha:estado.fecha, pagina:estado.pagina }).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'Error al listar'); return; }
      var d=r.datos; tbody.innerHTML=d.html;
      set('kpi-inv-unidades', Number(d.kpis.unidades).toLocaleString());
      set('kpi-inv-valor', Servinet.rd(d.kpis.valor));
      set('kpi-inv-mov', Number(d.kpis.movimientos).toLocaleString());
      set('kpi-inv-bajo', Number(d.kpis.bajo).toLocaleString());
      set('inv-rango', d.rangeText);
      estado.pagina=d.pagina; estado.paginas=d.paginas; pintarPaginacion();
    });
  }

  function pintarPaginacion(){
    var cont=document.getElementById('inv-paginacion'); var html='';
    var btn=function(label,pg,dis,act){ return '<button type="button" '+(dis?'disabled':'')+' data-pg="'+pg+'" style="min-width:32px;height:32px;padding:0 8px;border-radius:9px;cursor:'+(dis?'default':'pointer')+';font-weight:700;font-size:13px;border:1px solid '+(act?'#0DCAA8':'var(--border)')+';background:'+(act?'linear-gradient(135deg,#0DCAA8,#00B894)':'var(--surface)')+';color:'+(act?'#fff':'var(--text)')+';opacity:'+(dis?'.5':'1')+';">'+label+'</button>'; };
    html+=btn('<i class="bi bi-chevron-left"></i>', estado.pagina-1, estado.pagina<=1,false);
    for(var p=1;p<=estado.paginas;p++){ if(estado.paginas>7 && p>2 && p<estado.paginas-1 && Math.abs(p-estado.pagina)>1){ if(p===3) html+='<span style="color:var(--text2);padding:0 4px;">…</span>'; continue; } html+=btn(p,p,false,p===estado.pagina); }
    html+=btn('<i class="bi bi-chevron-right"></i>', estado.pagina+1, estado.pagina>=estado.paginas,false);
    cont.innerHTML=html;
    cont.querySelectorAll('button[data-pg]').forEach(function(b){ b.addEventListener('click', function(){ var pg=parseInt(b.getAttribute('data-pg')); if(pg>=1&&pg<=estado.paginas){ estado.pagina=pg; cargar(); } }); });
  }

  // ---- Modal de movimiento ----
  function abrirMov(tipo){
    form.reset();
    document.getElementById('inv-tipo-sel').value = (tipo||'Entrada').toLowerCase();
    ajustarTipo();
    modal.style.display='flex';
  }
  function cerrarMov(){ modal.style.display='none'; }
  function ajustarTipo(){
    var t=document.getElementById('inv-tipo-sel').value;
    var lbl=document.getElementById('inv-cant-label');
    var hint=document.getElementById('inv-hint');
    if(t==='ajuste'){ lbl.textContent='Nuevo stock físico'; hint.style.display=''; hint.textContent='En un ajuste, escribe el stock REAL contado. El sistema calcula la diferencia.'; }
    else { lbl.textContent='Cantidad'; hint.style.display='none'; }
  }
  function guardarMov(){
    var pid=form.elements['producto_id'].value;
    if(!pid){ Servinet.error('Selecciona un producto.'); return; }
    var datos={accion:'registrar'};
    Array.prototype.forEach.call(form.elements, function(el){ if(el.name) datos[el.name]=el.value; });
    var btn=document.getElementById('inv-guardar'); btn.disabled=true;
    Servinet.ajax('ajax/inventario.php', datos).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo registrar'); return; }
      cerrarMov(); Servinet.toast(r.mensaje); cargar();
    });
  }

  // ---- Kardex ----
  function abrirKardex(){ kx.style.display='flex'; }
  function cerrarKardex(){ kx.style.display='none'; }
  function cargarKardex(id){
    if(!id){ document.getElementById('kx-tbody').innerHTML='<tr><td colspan="5" style="padding:24px;text-align:center;color:var(--text2);font-size:13px;">Selecciona un producto para ver su kardex.</td></tr>'; if(kxChart){ try{kxChart.destroy();}catch(e){} kxChart=null; } return; }
    Servinet.ajax('ajax/inventario.php', { accion:'kardex', id:id }).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se encontró'); return; }
      var d=r.datos;
      document.getElementById('kx-tbody').innerHTML=d.html;
      pintarKardexChart(d.labels, d.serie);
    });
  }
  function pintarKardexChart(labels, serie){
    if(!window.ApexCharts) return;
    if(kxChart){ try{kxChart.destroy();}catch(e){} kxChart=null; }
    var dark=document.documentElement.getAttribute('data-theme')==='dark';
    kxChart=new ApexCharts(document.getElementById('kx-chart'), {
      chart:{ height:230, type:'area', fontFamily:"'Plus Jakarta Sans',sans-serif", foreColor:dark?'#94A3B8':'#6B7280', toolbar:{show:false} },
      series:[{ name:'Stock', data: serie }],
      xaxis:{ categories: labels, axisBorder:{show:false}, axisTicks:{show:false} },
      stroke:{ width:3, curve:'smooth', colors:['#0DCAA8'] },
      fill:{ type:'gradient', gradient:{ shadeIntensity:1, opacityFrom:.4, opacityTo:.05 } },
      colors:['#0DCAA8'], dataLabels:{enabled:false},
      grid:{ borderColor:dark?'#243049':'#EEF1F5', strokeDashArray:4 },
      tooltip:{ theme:dark?'dark':'light', y:{ formatter:function(v){ return v+' uds'; } } }
    });
    kxChart.render();
  }

  document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('.inv-mov').forEach(function(b){ b.addEventListener('click', function(){ abrirMov(b.getAttribute('data-tipo')); }); });
    document.getElementById('inv-tipo-sel').addEventListener('change', ajustarTipo);
    document.getElementById('inv-guardar').addEventListener('click', guardarMov);
    document.querySelectorAll('.inv-cerrar').forEach(function(b){ b.addEventListener('click', cerrarMov); });
    modal.addEventListener('click', function(ev){ if(ev.target===modal) cerrarMov(); });

    var kb=document.getElementById('inv-kardex-btn'); if(kb) kb.addEventListener('click', abrirKardex);
    document.querySelectorAll('.kx-cerrar').forEach(function(b){ b.addEventListener('click', cerrarKardex); });
    kx.addEventListener('click', function(ev){ if(ev.target===kx) cerrarKardex(); });
    document.getElementById('kx-prod').addEventListener('change', function(e){ cargarKardex(e.target.value); });

    var t=null, buscar=document.getElementById('inv-buscar');
    buscar.addEventListener('input', function(){ clearTimeout(t); t=setTimeout(function(){ estado.q=buscar.value.trim(); estado.pagina=1; cargar(); },350); });
    document.getElementById('inv-tipo').addEventListener('change', function(e){ estado.tipo=e.target.value; estado.pagina=1; cargar(); });
    document.getElementById('inv-fecha').addEventListener('change', function(e){ estado.fecha=e.target.value; estado.pagina=1; cargar(); });

    pintarPaginacion();
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
