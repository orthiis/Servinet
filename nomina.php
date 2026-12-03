<?php
/**
 * =====================================================================
 *  SERVINET · nomina.php
 *  Nómina y Comisiones — copia EXACTA de nomina.html, 100% funcional:
 *  genera la nómina por periodo (quincenal/mensual) con TSS, ISR y
 *  comisiones reales, volante de pago imprimible y comisiones por
 *  vendedor con gráfico.
 * =====================================================================
 */
define('SVN_NOMINA_INCLUDE', true);
require_once __DIR__ . '/ajax/nomina.php';

$titulo_pagina = 'Nómina';
$modulo_actual = 'nomina';

$P0 = nom_periodo('mensual', (int)date('n'), (int)date('Y'), 1);
$C0 = nom_calcular($P0);

require_once __DIR__ . '/includes/header.php';
$IN='margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
$LB='font-size:11.5px;font-weight:700;color:var(--text2);';
$meses=['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
$puedeCrear = puede('nomina', 'crear');
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Nómina</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Nómina y Comisiones</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Pagos al personal · TSS, ISR y comisiones</p>
    </div>
</div>

<!-- pestañas -->
<div style="display:flex;gap:4px;background:var(--surface);border:1px solid var(--border);padding:5px;border-radius:12px;align-self:flex-start;">
    <button class="nom-tab" data-tab="nom" style="padding:8px 16px;border-radius:9px;border:none;cursor:pointer;font-family:inherit;font-size:13px;font-weight:700;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;">Nómina</button>
    <button class="nom-tab" data-tab="com" style="padding:8px 16px;border-radius:9px;border:none;cursor:pointer;font-family:inherit;font-size:13px;font-weight:600;background:transparent;color:var(--text2);">Comisiones</button>
</div>

<!-- ============ TAB NÓMINA ============ -->
<div id="nom-nom" style="display:flex;flex-direction:column;gap:20px;">
    <div class="svn-card" style="border-radius:16px;padding:18px;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
        <div><label style="<?= $LB ?>">Periodo</label><select id="nom-tipo" style="<?= $IN ?>cursor:pointer;width:auto;"><option value="mensual|1">Mes completo</option><option value="quincenal|1">1ra Quincena</option><option value="quincenal|2">2da Quincena</option></select></div>
        <div><label style="<?= $LB ?>">Mes</label><select id="nom-mes" style="<?= $IN ?>cursor:pointer;width:auto;"><?php for($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m==date('n')?'selected':'' ?>><?= $meses[$m] ?></option><?php endfor; ?></select></div>
        <div><label style="<?= $LB ?>">Año</label><select id="nom-anio" style="<?= $IN ?>cursor:pointer;width:auto;"><?php for($y=(int)date('Y');$y>=(int)date('Y')-3;$y--): ?><option><?= $y ?></option><?php endfor; ?></select></div>
        <button type="button" id="nom-calcular" style="background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:11px 16px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-calculator"></i> Calcular</button>
        <?php if ($puedeCrear): ?>
        <button type="button" id="nom-generar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-cash-stack"></i> Generar Nómina</button>
        <?php endif; ?>
    </div>

    <div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
        <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#3B82F6,#60A5FA);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-cash-coin"></i></div><div style="flex:1;"><div id="kpi-nom-bruto" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($C0['totales']['bruto'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Total Bruto</div></div></div>
        <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#EF4444,#F87171);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-dash-circle"></i></div><div style="flex:1;"><div id="kpi-nom-deduc" style="font-size:18px;font-weight:800;color:#EF4444;"><?= e(rd($C0['totales']['deduc'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Total Deducciones</div></div></div>
        <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-wallet-fill"></i></div><div style="flex:1;"><div id="kpi-nom-neto" style="font-size:18px;font-weight:800;color:#10B981;"><?= e(rd($C0['totales']['neto'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Neto a Pagar</div></div></div>
        <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-people"></i></div><div style="flex:1;"><div id="kpi-nom-num" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($C0['cantidad']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">N° de Empleados</div></div></div>
    </div>

    <div class="svn-card" style="border-radius:16px;overflow:hidden;">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;"><h3 style="margin:0;font-size:15.5px;font-weight:800;color:var(--text);">Detalle de Nómina</h3><span id="nom-periodo-lbl" style="font-size:12.5px;color:var(--text2);font-weight:600;"><?= e($P0['descripcion']) ?></span></div>
        <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:1040px;"><thead><tr style="background:var(--bg);">
            <th style="padding:13px 18px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Empleado</th>
            <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Cargo</th>
            <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Sueldo Base</th>
            <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Comisiones</th>
            <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">H. Extra</th>
            <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">TSS</th>
            <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">ISR</th>
            <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Otras</th>
            <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Total a Pagar</th>
            <th style="padding:13px 18px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Recibo</th>
        </tr></thead><tbody id="nom-tbody"><?= nom_render_filas($C0['rows']) ?></tbody></table></div>
    </div>
</div>

<!-- ============ TAB COMISIONES ============ -->
<div id="nom-com" style="display:none;flex-direction:column;gap:20px;">
    <div class="svn-card" style="border-radius:16px;padding:18px;"><h3 style="margin:0 0 6px;font-size:16px;font-weight:800;color:var(--text);">Comisiones por Vendedor</h3><div id="com-chart" style="min-height:320px;"></div></div>
    <div class="svn-card" style="border-radius:16px;overflow:hidden;">
        <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:680px;"><thead><tr style="background:var(--bg);">
            <th style="padding:13px 18px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Vendedor</th>
            <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">% Comisión</th>
            <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">N° Ventas</th>
            <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Total Vendido</th>
            <th style="padding:13px 18px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Comisión</th>
        </tr></thead><tbody id="com-tbody"><tr><td colspan="5" style="padding:26px;text-align:center;color:var(--text2);">Cargando…</td></tr></tbody></table></div>
    </div>
</div>

<?php
$scripts_extra = <<<HTML
<script>
(function(){
  const \$=function(id){return document.getElementById(id);};
  let comCargado=false, chart=null;

  function setT(id,v){ var el=\$(id); if(el) el.textContent=v; }
  function dark(){ return document.documentElement.getAttribute('data-theme')==='dark'; }
  function params(){ var tv=\$('nom-tipo').value.split('|'); return {tipo:tv[0],quincena:tv[1],mes:\$('nom-mes').value,anio:\$('nom-anio').value}; }

  function pintarNom(d){
    \$('nom-tbody').innerHTML=d.html;
    setT('kpi-nom-bruto',Servinet.rd(d.totales.bruto)); setT('kpi-nom-deduc',Servinet.rd(d.totales.deduc)); setT('kpi-nom-neto',Servinet.rd(d.totales.neto)); setT('kpi-nom-num',Number(d.cantidad).toLocaleString());
    setT('nom-periodo-lbl',d.descripcion); enlazarVolantes();
  }
  function calcular(generar){
    var p=params(); p.accion=generar?'generar':'calcular';
    var btn=generar?\$('nom-generar'):\$('nom-calcular'); if(btn) btn.disabled=true;
    Servinet.ajax('ajax/nomina.php',p).then(function(r){
      if(btn) btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'Error'); return; }
      pintarNom(r.datos);
      if(generar) Servinet.toast(r.mensaje);
    });
  }
  function enlazarVolantes(){
    \$('nom-tbody').querySelectorAll('.nom-volante').forEach(function(b){ b.addEventListener('click',function(){ volante(b.getAttribute('data-id')); }); });
  }
  function volante(id){
    var p=params(); p.accion='volante'; p.id=id;
    Servinet.ajax('ajax/nomina.php',p).then(function(r){
      if(!r||!r.ok){ Servinet.error('No se pudo cargar'); return; }
      var v=r.datos, emp=v.empresa||{};
      var w=window.open('','_blank','width=560,height=720');
      w.document.write('<html><head><title>Volante '+v.nombre+'</title><style>body{font-family:Arial,sans-serif;padding:26px;color:#1F2937;}h2{margin:0;color:#0DCAA8;}table{width:100%;border-collapse:collapse;margin-top:12px;}td{padding:6px 4px;font-size:13px;border-bottom:1px solid #eee;}.r{text-align:right;}.tot{font-weight:800;font-size:16px;}</style></head><body>'
        +'<h2>'+(emp.nombre||'Servinet')+'</h2><div style="font-size:12px;color:#6B7280;">RNC: '+(emp.rnc||'')+'</div><hr><h3>Volante de Pago</h3>'
        +'<div style="font-size:13px;"><b>Empleado:</b> '+v.nombre+' · '+v.cargo+'<br><b>Periodo:</b> '+v.periodo+'</div>'
        +'<table><tr><td>Sueldo base</td><td class="r">'+Servinet.rd(v.sueldo_base,false)+'</td></tr>'
        +'<tr><td>Comisiones</td><td class="r">'+Servinet.rd(v.comisiones,false)+'</td></tr>'
        +'<tr><td>Horas extra</td><td class="r">'+Servinet.rd(v.horas_extra,false)+'</td></tr>'
        +'<tr><td>TSS (-)</td><td class="r" style="color:#EF4444;">'+Servinet.rd(v.tss,false)+'</td></tr>'
        +'<tr><td>ISR (-)</td><td class="r" style="color:#EF4444;">'+Servinet.rd(v.isr,false)+'</td></tr>'
        +'<tr><td>Otras deducciones (-)</td><td class="r" style="color:#EF4444;">'+Servinet.rd(v.otras,false)+'</td></tr>'
        +'<tr><td class="tot">NETO A PAGAR</td><td class="r tot" style="color:#0DCAA8;">'+Servinet.rd(v.total_pagar,false)+'</td></tr></table>'
        +'<div style="margin-top:50px;border-top:1px solid #000;width:220px;text-align:center;font-size:12px;padding-top:5px;">Recibí conforme</div>'
        +'<script>window.onload=function(){window.print();}<\/script></body></html>'); w.document.close();
    });
  }

  function cargarComisiones(){
    var p=params();
    Servinet.ajax('ajax/nomina.php',{accion:'comisiones',mes:p.mes,anio:p.anio}).then(function(r){
      if(!r||!r.ok) return; var d=r.datos;
      \$('com-tbody').innerHTML = (d.detalle&&d.detalle.length) ? d.detalle.map(function(x){
        return '<tr style="border-top:1px solid var(--border);"><td style="padding:11px 18px;font-size:13px;font-weight:600;color:var(--text);">'+x.nombre+'</td><td style="padding:11px 12px;text-align:right;font-size:12.5px;color:var(--text2);">'+x.pct+'%</td><td style="padding:11px 12px;text-align:right;font-size:12.5px;color:var(--text2);">'+x.ventas+'</td><td style="padding:11px 12px;text-align:right;font-size:12.5px;color:var(--text);">'+Servinet.rd(x.vendido)+'</td><td style="padding:11px 18px;text-align:right;font-weight:800;font-size:13px;color:#10B981;">'+Servinet.rd(x.comision)+'</td></tr>';
      }).join('') : '<tr><td colspan="5" style="padding:26px;text-align:center;color:var(--text2);">Sin comisiones en el periodo.</td></tr>';
      pintarChart(d);
    });
  }
  function pintarChart(d){
    if(!window.ApexCharts) return;
    if(chart){try{chart.destroy();}catch(e){}}
    chart=new ApexCharts(\$('com-chart'),{
      chart:{height:320,type:'bar',fontFamily:"'Plus Jakarta Sans',sans-serif",foreColor:dark()?'#94A3B8':'#6B7280',toolbar:{show:false}},
      series:[{name:'Comisión',data:d.series}], colors:['#0DCAA8'], plotOptions:{bar:{borderRadius:6,horizontal:d.labels.length>6}}, dataLabels:{enabled:false},
      xaxis:{categories:d.labels,axisBorder:{show:false},axisTicks:{show:false}},
      grid:{borderColor:dark()?'#243049':'#EEF1F5',strokeDashArray:4},
      tooltip:{theme:dark()?'dark':'light',y:{formatter:function(v){return 'RD\$ '+Number(v).toLocaleString('en-US');}}}
    }); chart.render();
  }

  document.addEventListener('DOMContentLoaded', function(){
    \$('nom-calcular').addEventListener('click', function(){ calcular(false); });
    var ng=\$('nom-generar'); if(ng) ng.addEventListener('click', function(){ Servinet.confirmar('Se generará y guardará la nómina del periodo seleccionado.','¿Generar nómina?').then(function(ok){ if(ok) calcular(true); }); });
    enlazarVolantes();
    document.querySelectorAll('.nom-tab').forEach(function(b){ b.addEventListener('click',function(){
      var t=b.getAttribute('data-tab');
      document.querySelectorAll('.nom-tab').forEach(function(x){ var on=x===b; x.style.background=on?'linear-gradient(135deg,#0DCAA8,#00B894)':'transparent'; x.style.color=on?'#fff':'var(--text2)'; x.style.fontWeight=on?'700':'600'; });
      \$('nom-nom').style.display=t==='nom'?'flex':'none'; \$('nom-com').style.display=t==='com'?'flex':'none';
      if(t==='com'){ cargarComisiones(); }
    }); });
  });
  document.addEventListener('servinet:tema', function(){ if(\$('nom-com').style.display!=='none') cargarComisiones(); });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
