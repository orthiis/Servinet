<?php
/**
 * =====================================================================
 *  SERVINET · gastos.php
 *  Gastos operativos — copia EXACTA de gastos.html, 100% funcional:
 *  CRUD con categorías, NCF, ITBIS y método de pago, dos gráficos
 *  ApexCharts (por categoría y por mes) y KPIs por SQL.
 * =====================================================================
 */
define('SVN_GASTOS_INCLUDE', true);
require_once __DIR__ . '/ajax/gastos.php';

$titulo_pagina = 'Gastos';
$modulo_actual = 'gastos';

$K = gas_kpis();
$G = gas_graficos();
list($filas, $total) = gas_listar('', 'Todas', '', 1, 10);
$paginas = max(1, (int) ceil($total / 10));
$rangeText = $total ? 'Mostrando 1-' . min(10, $total) . " de $total gastos" : 'Sin resultados';
$L = gas_listas();

$puedeCrear = puede('gastos', 'crear');

require_once __DIR__ . '/includes/header.php';
$IN='margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
$LB='font-size:11.5px;font-weight:700;color:var(--text2);';
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Gastos</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Gastos Operativos</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Control de egresos del negocio</p>
    </div>
    <div style="display:flex;gap:9px;flex-wrap:wrap;">
        <button type="button" id="gas-export" style="display:inline-flex;align-items:center;gap:7px;background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:10px 14px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-file-earmark-spreadsheet" style="color:#10B981;"></i>Excel</button>
        <?php if ($puedeCrear): ?>
        <button type="button" id="gas-nuevo" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:10px 16px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-plus-lg"></i>Nuevo Gasto</button>
        <?php endif; ?>
    </div>
</div>

<!-- KPIs -->
<div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#EF4444,#F87171);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(239,68,68,.3);"><i class="bi bi-wallet2"></i></div><div style="flex:1;"><div id="kpi-gas-mes" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['mes'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Gastos del Mes</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#F59E0B,#FBBF24);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(245,158,11,.3);"><i class="bi bi-calendar3"></i></div><div style="flex:1;"><div id="kpi-gas-anio" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['anio'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Gastos del Año</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(139,92,246,.3);"><i class="bi bi-pie-chart-fill"></i></div><div style="flex:1;"><div id="kpi-gas-top" style="font-size:18px;font-weight:800;color:var(--text);"><?= e($K['top']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Categoría con más gasto</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#3B82F6,#60A5FA);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(59,130,246,.3);"><i class="bi bi-hash"></i></div><div style="flex:1;"><div id="kpi-gas-num" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['num']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">N° de Gastos (mes)</div></div></div>
</div>

<!-- gráficos -->
<div class="svn-charts" style="display:flex;gap:18px;">
    <div class="svn-col svn-card" style="flex:1;min-width:0;display:flex;flex-direction:column;"><div style="padding:18px 20px 0;"><h3 style="margin:0;font-size:16px;font-weight:800;color:var(--text);">Gastos por Categoría</h3><p style="margin:3px 0 0;font-size:12.5px;color:var(--text2);">Distribución del mes</p></div><div id="gas-chart-cat" style="min-height:300px;padding:6px;"></div></div>
    <div class="svn-col svn-card" style="flex:1.4;min-width:0;display:flex;flex-direction:column;"><div style="padding:18px 20px 0;"><h3 style="margin:0;font-size:16px;font-weight:800;color:var(--text);">Gastos por Mes</h3><p style="margin:3px 0 0;font-size:12.5px;color:var(--text2);">Año <?= date('Y') ?></p></div><div id="gas-chart-mes" style="min-height:300px;padding:0 8px;"></div></div>
</div>

<!-- filtros -->
<div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <div style="display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:10px 14px;flex:1;min-width:220px;"><i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i><input type="text" id="gas-buscar" placeholder="Buscar por concepto, proveedor o NCF…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);"></div>
    <select id="gas-cat" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;"><option value="Todas">Todas las categorías</option><?php foreach ($L['categorias'] as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?></select>
    <input type="month" id="gas-mes" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 11px;font-family:inherit;font-size:12.5px;font-weight:600;">
</div>

<!-- tabla -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:900px;">
            <thead><tr style="background:var(--bg);">
                <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Fecha</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Concepto</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Categoría</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Proveedor</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">NCF</th>
                <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Monto</th>
                <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Método</th>
                <th style="padding:13px 16px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Acciones</th>
            </tr></thead>
            <tbody id="gas-tbody"><?= gas_render_filas($filas) ?></tbody>
        </table>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:14px 18px;border-top:1px solid var(--border);">
        <div id="gas-rango" style="font-size:12.5px;color:var(--text2);font-weight:600;"><?= e($rangeText) ?></div>
        <div id="gas-paginacion" style="display:flex;align-items:center;gap:6px;"></div>
    </div>
</div>

<!-- ============ MODAL Gasto ============ -->
<div id="gas-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:600px;max-width:100%;max-height:92vh;display:flex;flex-direction:column;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);"><h3 id="gas-modal-titulo" style="margin:0;font-size:17px;font-weight:800;color:var(--text);">Nuevo Gasto</h3><button type="button" class="gas-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button></div>
        <form id="gas-form" style="padding:22px;overflow-y:auto;flex:1;">
            <input type="hidden" name="id" id="gas-id">
            <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:13px;">
                <div><label style="<?= $LB ?>">Fecha</label><input name="fecha" type="date" value="<?= date('Y-m-d') ?>" style="<?= $IN ?>"></div>
                <div><label style="<?= $LB ?>">Categoría</label><input name="categoria" list="gas-cat-list" placeholder="Servicios" style="<?= $IN ?>"><datalist id="gas-cat-list"><?php foreach ($L['categorias'] as $c): ?><option value="<?= e($c['nombre']) ?>"><?php endforeach; ?><option value="Alquiler"><option value="Servicios"><option value="Nómina"><option value="Suministros"><option value="Transporte"><option value="Otros"></datalist></div>
                <div style="grid-column:span 2;"><label style="<?= $LB ?>">Concepto *</label><input name="concepto" required placeholder="Ej: Pago de energía eléctrica" style="<?= $IN ?>"></div>
                <div><label style="<?= $LB ?>">Proveedor</label><select name="proveedor_id" style="<?= $IN ?>cursor:pointer;"><option value="0">— Ninguno —</option><?php foreach ($L['proveedores'] as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['nombre']) ?></option><?php endforeach; ?></select></div>
                <div><label style="<?= $LB ?>">NCF (opcional)</label><input name="ncf" placeholder="B0100000000" style="<?= $IN ?>"></div>
                <div><label style="<?= $LB ?>">Monto (RD$) *</label><input name="monto" type="number" step="0.01" required placeholder="0.00" style="<?= $IN ?>"></div>
                <div><label style="<?= $LB ?>">ITBIS (RD$)</label><input name="itbis" type="number" step="0.01" placeholder="0.00" style="<?= $IN ?>"></div>
                <div><label style="<?= $LB ?>">Método de pago</label><select name="metodo_pago" style="<?= $IN ?>cursor:pointer;"><option value="efectivo">Efectivo</option><option value="tarjeta">Tarjeta</option><option value="transferencia">Transferencia</option><option value="cheque">Cheque</option></select></div>
                <div style="grid-column:span 2;"><label style="<?= $LB ?>">Observaciones</label><textarea name="observaciones" rows="2" placeholder="Notas del gasto…" style="<?= $IN ?>resize:vertical;"></textarea></div>
            </div>
        </form>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);"><button type="button" class="gas-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button><button type="button" id="gas-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Guardar Gasto</button></div>
    </div>
</div>

<?php
$hoy = date('Y-m-d');
$cfg=json_encode(['paginas'=>$paginas,'graficos'=>$G],JSON_UNESCAPED_UNICODE);
$scripts_extra = <<<HTML
<script>
(function(){
  const CFG={$cfg};
  const \$=function(id){return document.getElementById(id);};
  let estado={q:'',categoria:'Todas',mes:'',pagina:1,paginas:CFG.paginas};
  let G=CFG.graficos, chartCat=null, chartMes=null;
  const tbody=\$('gas-tbody'), modal=\$('gas-modal'), form=\$('gas-form');

  function setT(id,v){ var el=\$(id); if(el) el.textContent=v; }
  function dark(){ return document.documentElement.getAttribute('data-theme')==='dark'; }

  function pintarCharts(){
    if(!window.ApexCharts) return;
    if(chartCat){try{chartCat.destroy();}catch(e){}} if(chartMes){try{chartMes.destroy();}catch(e){}}
    chartCat=new ApexCharts(\$('gas-chart-cat'),{
      chart:{height:300,type:'donut',fontFamily:"'Plus Jakarta Sans',sans-serif",foreColor:dark()?'#94A3B8':'#6B7280'},
      series:G.cat_series.length?G.cat_series:[1], labels:G.cat_labels.length?G.cat_labels:['Sin datos'],
      colors:['#EF4444','#F59E0B','#8B5CF6','#3B82F6','#0DCAA8','#10B981','#64748B'],
      stroke:{width:2,colors:[dark()?'#16213E':'#fff']},
      legend:{position:'bottom',fontSize:'12px'},
      dataLabels:{enabled:true,formatter:function(v){return v.toFixed(0)+'%';}},
      plotOptions:{pie:{donut:{size:'62%'}}},
      tooltip:{theme:dark()?'dark':'light',y:{formatter:function(v){return 'RD\$ '+Number(v).toLocaleString('en-US');}}}
    }); chartCat.render();
    chartMes=new ApexCharts(\$('gas-chart-mes'),{
      chart:{height:300,type:'bar',fontFamily:"'Plus Jakarta Sans',sans-serif",foreColor:dark()?'#94A3B8':'#6B7280',toolbar:{show:false}},
      series:[{name:'Gastos',data:G.mes_series}],
      colors:['#EF4444'], plotOptions:{bar:{columnWidth:'55%',borderRadius:5}}, dataLabels:{enabled:false},
      xaxis:{categories:G.mes_labels,axisBorder:{show:false},axisTicks:{show:false}},
      yaxis:{labels:{formatter:function(v){return 'RD\$'+(v/1000).toFixed(0)+'k';}}},
      grid:{borderColor:dark()?'#243049':'#EEF1F5',strokeDashArray:4},
      tooltip:{theme:dark()?'dark':'light',y:{formatter:function(v){return 'RD\$ '+Number(v).toLocaleString('en-US');}}}
    }); chartMes.render();
  }

  function cargar(){
    Servinet.ajax('ajax/gastos.php',{accion:'listar',q:estado.q,categoria:estado.categoria,mes:estado.mes,pagina:estado.pagina}).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'Error'); return; }
      var d=r.datos; tbody.innerHTML=d.html;
      setT('kpi-gas-mes',Servinet.rd(d.kpis.mes)); setT('kpi-gas-anio',Servinet.rd(d.kpis.anio)); setT('kpi-gas-top',d.kpis.top); setT('kpi-gas-num',Number(d.kpis.num).toLocaleString());
      setT('gas-rango',d.rangeText); estado.pagina=d.pagina; estado.paginas=d.paginas;
      G=d.graficos; pintarCharts(); paginar(); enlazar();
    });
  }
  function paginar(){
    var c=\$('gas-paginacion'),h='';
    var btn=function(l,pg,dis,act){return '<button '+(dis?'disabled':'')+' data-pg="'+pg+'" style="min-width:32px;height:32px;padding:0 8px;border-radius:9px;cursor:'+(dis?'default':'pointer')+';font-weight:700;font-size:13px;border:1px solid '+(act?'#0DCAA8':'var(--border)')+';background:'+(act?'linear-gradient(135deg,#0DCAA8,#00B894)':'var(--surface)')+';color:'+(act?'#fff':'var(--text)')+';opacity:'+(dis?'.5':'1')+';">'+l+'</button>';};
    h+=btn('<i class="bi bi-chevron-left"></i>',estado.pagina-1,estado.pagina<=1,false);
    for(var p=1;p<=estado.paginas;p++){ if(estado.paginas>7&&p>2&&p<estado.paginas-1&&Math.abs(p-estado.pagina)>1){ if(p===3)h+='<span style="color:var(--text2);padding:0 4px;">…</span>'; continue;} h+=btn(p,p,false,p===estado.pagina);}
    h+=btn('<i class="bi bi-chevron-right"></i>',estado.pagina+1,estado.pagina>=estado.paginas,false);
    c.innerHTML=h; c.querySelectorAll('button[data-pg]').forEach(function(b){ b.addEventListener('click',function(){var pg=parseInt(b.getAttribute('data-pg')); if(pg>=1&&pg<=estado.paginas){estado.pagina=pg;cargar();}}); });
  }
  function enlazar(){
    tbody.querySelectorAll('.gas-editar').forEach(function(b){ b.addEventListener('click',function(){ abrirEditar(b.getAttribute('data-id')); }); });
    tbody.querySelectorAll('.gas-eliminar').forEach(function(b){ b.addEventListener('click',function(){ eliminar(b.getAttribute('data-id'),b.getAttribute('data-c')); }); });
  }
  function abrir(){ modal.style.display='flex'; }
  function cerrar(){ modal.style.display='none'; }
  function nuevo(){ form.reset(); \$('gas-id').value=''; \$('gas-modal-titulo').textContent='Nuevo Gasto'; form.fecha.value='{$hoy}'; abrir(); }
  function abrirEditar(id){
    Servinet.ajax('ajax/gastos.php',{accion:'obtener',id:id}).then(function(r){
      if(!r||!r.ok){ Servinet.error('No encontrado'); return; }
      var g=r.datos; form.reset(); \$('gas-id').value=g.id;
      form.fecha.value=(g.fecha||'').slice(0,10); form.concepto.value=g.concepto||''; form.proveedor_id.value=g.proveedor_id||0; form.ncf.value=g.ncf||''; form.monto.value=g.monto||0; form.itbis.value=g.itbis||0; form.metodo_pago.value=g.metodo_pago||'efectivo'; form.observaciones.value=g.observaciones||'';
      // categoría nombre
      var opt=document.querySelector('#gas-cat option[value="'+g.categoria_id+'"]');
      \$('gas-modal-titulo').textContent='Editar Gasto'; abrir();
    });
  }
  function guardar(){
    if(!form.concepto.value.trim()){ Servinet.error('El concepto es obligatorio.'); return; }
    var datos={accion:'guardar'};
    Array.prototype.forEach.call(form.elements,function(el){ if(el.name) datos[el.name]=el.value; });
    var btn=\$('gas-guardar'); btn.disabled=true;
    Servinet.ajax('ajax/gastos.php',datos).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo guardar'); return; }
      cerrar(); Servinet.toast(r.mensaje); cargar();
    });
  }
  function eliminar(id,c){
    Servinet.confirmar('Se eliminará el gasto "'+c+'".','¿Eliminar gasto?').then(function(ok){
      if(!ok) return;
      Servinet.ajax('ajax/gastos.php',{accion:'eliminar',id:id}).then(function(r){
        if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo'); return; }
        Servinet.toast(r.mensaje); cargar();
      });
    });
  }

  function esperarApex(){ if(window.ApexCharts){ pintarCharts(); } else setTimeout(esperarApex,120); }
  document.addEventListener('DOMContentLoaded', function(){
    esperarApex();
    var nb=\$('gas-nuevo'); if(nb) nb.addEventListener('click', nuevo);
    \$('gas-guardar').addEventListener('click', guardar);
    document.querySelectorAll('.gas-cerrar').forEach(function(b){ b.addEventListener('click', cerrar); });
    modal.addEventListener('click', function(ev){ if(ev.target===modal) cerrar(); });
    \$('gas-export').addEventListener('click', function(){ window.location.href='ajax/gastos.php?accion=exportar&q='+encodeURIComponent(estado.q)+'&categoria='+encodeURIComponent(estado.categoria)+'&mes='+encodeURIComponent(estado.mes); });
    var t=null; \$('gas-buscar').addEventListener('input', function(){ clearTimeout(t); t=setTimeout(function(){ estado.q=\$('gas-buscar').value.trim(); estado.pagina=1; cargar(); },300); });
    \$('gas-cat').addEventListener('change', function(){ estado.categoria=\$('gas-cat').value; estado.pagina=1; cargar(); });
    \$('gas-mes').addEventListener('change', function(){ estado.mes=\$('gas-mes').value; estado.pagina=1; cargar(); });
    enlazar(); paginar();
  });
  document.addEventListener('servinet:tema', function(){ pintarCharts(); });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
