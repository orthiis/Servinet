<?php
/**
 * =====================================================================
 *  SERVINET · reportes.php
 *  Reportes — copia EXACTA de reportes.html, 100% funcional:
 *  reportes por categoría (Ventas, Reparaciones, Inventario, Compras y
 *  Fiscales) con rango de fechas, gráfico ApexCharts, tabla con totales
 *  y exportación a PDF / Excel.
 * =====================================================================
 */
define('SVN_REPORTES_INCLUDE', true);
require_once __DIR__ . '/ajax/reportes.php';

$titulo_pagina = 'Reportes';
$modulo_actual = 'reportes';

$D0 = rep_data('ventas', date('Y-m-01'), date('Y-m-d'));

require_once __DIR__ . '/includes/header.php';
$cats = [
    'ventas'=>['Ventas','bi-graph-up-arrow','#0DCAA8'],
    'reparaciones'=>['Reparaciones','bi-tools','#8B5CF6'],
    'inventario'=>['Inventario','bi-boxes','#3B82F6'],
    'compras'=>['Compras','bi-cart-plus','#F59E0B'],
    'fiscal'=>['Fiscal','bi-receipt','#EF4444'],
];
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Reportes</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Reportes</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Estadísticas del negocio por categoría</p>
    </div>
    <div style="display:flex;gap:9px;">
        <button type="button" id="rep-pdf" style="display:inline-flex;align-items:center;gap:7px;background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:10px 14px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-file-earmark-pdf" style="color:#EF4444;"></i>PDF</button>
        <button type="button" id="rep-excel" style="display:inline-flex;align-items:center;gap:7px;background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:10px 14px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-file-earmark-spreadsheet" style="color:#10B981;"></i>Excel</button>
    </div>
</div>

<!-- categorías -->
<div style="display:flex;gap:10px;flex-wrap:wrap;">
    <?php foreach ($cats as $k=>$c): $act=$k==='ventas'; ?>
    <button class="rep-cat" data-cat="<?= $k ?>" style="display:inline-flex;align-items:center;gap:8px;border:1px solid <?= $act?$c[2]:'var(--border)' ?>;background:<?= $act?$c[2]:'var(--surface)' ?>;color:<?= $act?'#fff':'var(--text)' ?>;font-weight:700;font-size:13px;padding:10px 16px;border-radius:12px;cursor:pointer;font-family:inherit;"><i class="bi <?= $c[1] ?>"></i><?= $c[0] ?></button>
    <?php endforeach; ?>
</div>

<!-- rango -->
<div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
    <div><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Desde</label><input type="date" id="rep-desde" value="<?= date('Y-m-01') ?>" style="margin-top:5px;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;"></div>
    <div><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Hasta</label><input type="date" id="rep-hasta" value="<?= date('Y-m-d') ?>" style="margin-top:5px;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;"></div>
    <button type="button" id="rep-generar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-play-fill"></i> Generar</button>
    <div style="flex:1;"></div>
    <div id="rep-totales" style="display:flex;gap:16px;flex-wrap:wrap;"></div>
</div>

<!-- gráfico -->
<div class="svn-card" style="border-radius:16px;padding:18px;"><h3 id="rep-titulo" style="margin:0 0 6px;font-size:16px;font-weight:800;color:var(--text);"><?= e($D0['titulo']) ?></h3><div id="rep-chart" style="min-height:340px;"></div></div>

<!-- tabla -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:760px;" id="rep-tabla"><?= rep_render_tabla($D0) ?></table></div>
</div>

<?php
$boot=json_encode(['d0'=>$D0],JSON_UNESCAPED_UNICODE);
$scripts_extra = <<<HTML
<script>
(function(){
  const BOOT={$boot};
  const COLORES={ventas:'#0DCAA8',reparaciones:'#8B5CF6',inventario:'#3B82F6',compras:'#F59E0B',fiscal:'#EF4444'};
  const \$=function(id){return document.getElementById(id);};
  let cat='ventas', data=BOOT.d0, chart=null;

  function dark(){ return document.documentElement.getAttribute('data-theme')==='dark'; }
  function totales(t){ \$('rep-totales').innerHTML=Object.keys(t).map(function(k){ return '<div style="text-align:right;"><div style="font-size:11px;color:var(--text2);font-weight:600;">'+k+'</div><div style="font-size:15px;font-weight:800;color:var(--text);">'+t[k]+'</div></div>'; }).join(''); }

  function pintarChart(){
    if(!window.ApexCharts) return;
    if(chart){try{chart.destroy();}catch(e){}}
    var col=COLORES[cat]||'#0DCAA8'; var t=data.chart_type;
    var opt={ chart:{height:340,fontFamily:"'Plus Jakarta Sans',sans-serif",foreColor:dark()?'#94A3B8':'#6B7280',toolbar:{show:false}}, colors:[col,'#3B82F6','#8B5CF6','#F59E0B','#10B981','#64748B','#EF4444'], dataLabels:{enabled:false}, grid:{borderColor:dark()?'#243049':'#EEF1F5',strokeDashArray:4}, tooltip:{theme:dark()?'dark':'light'} };
    if(t==='donut'){
      opt.chart.type='donut'; opt.series=data.chart_series.length?data.chart_series:[1]; opt.labels=data.chart_labels.length?data.chart_labels:['Sin datos']; opt.legend={position:'bottom'}; opt.dataLabels={enabled:true,formatter:function(v){return v.toFixed(0)+'%';}};
    } else {
      opt.chart.type=(t==='area'?'area':'bar'); opt.series=[{name:data.titulo,data:data.chart_series}]; opt.xaxis={categories:data.chart_labels,axisBorder:{show:false},axisTicks:{show:false}};
      if(t==='area'){ opt.stroke={width:3,curve:'smooth'}; opt.fill={type:'gradient',gradient:{opacityFrom:.4,opacityTo:.05}}; }
      else { opt.plotOptions={bar:{columnWidth:'55%',borderRadius:5,horizontal:data.chart_labels.length>8}}; }
      opt.yaxis={labels:{formatter:function(v){return (cat==='reparaciones')?v.toFixed(0):'RD\$'+(v/1000).toFixed(0)+'k';}}};
    }
    chart=new ApexCharts(\$('rep-chart'),opt); chart.render();
  }

  function generar(){
    Servinet.ajax('ajax/reportes.php',{accion:'generar',categoria:cat,desde:\$('rep-desde').value,hasta:\$('rep-hasta').value}).then(function(r){
      if(!r||!r.ok){ Servinet.error('No se pudo generar'); return; }
      data=r.datos; \$('rep-titulo').textContent=data.titulo; \$('rep-tabla').innerHTML=data.tabla; totales(data.totales); pintarChart();
    });
  }
  function exportar(fmt){ window.location.href='ajax/reportes.php?accion=exportar&categoria='+cat+'&formato='+fmt+'&desde='+\$('rep-desde').value+'&hasta='+\$('rep-hasta').value; }

  function esperarApex(){ if(window.ApexCharts){ totales(data.totales); pintarChart(); } else setTimeout(esperarApex,120); }
  document.addEventListener('DOMContentLoaded', function(){
    esperarApex();
    document.querySelectorAll('.rep-cat').forEach(function(b){ b.addEventListener('click', function(){
      cat=b.getAttribute('data-cat');
      document.querySelectorAll('.rep-cat').forEach(function(x){ var on=x===b; var c=COLORES[x.getAttribute('data-cat')]; x.style.background=on?c:'var(--surface)'; x.style.color=on?'#fff':'var(--text)'; x.style.borderColor=on?c:'var(--border)'; });
      generar();
    }); });
    \$('rep-generar').addEventListener('click', generar);
    \$('rep-pdf').addEventListener('click', function(){ exportar('pdf'); });
    \$('rep-excel').addEventListener('click', function(){ exportar('excel'); });
  });
  document.addEventListener('servinet:tema', pintarChart);
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
