<?php
/**
 * =====================================================================
 *  SERVINET · caja.php
 *  Caja y Tesorería — copia EXACTA de caja.html, 100% funcional:
 *  cuadre diario (ingresos = ventas contado + cobros; egresos = gastos
 *  + compras contado + pagos) y mensual, cuadre por método de pago y
 *  cierre de caja persistido en la base de datos.
 * =====================================================================
 */
define('SVN_CAJA_INCLUDE', true);
require_once __DIR__ . '/ajax/caja.php';

$titulo_pagina = 'Caja y Tesorería';
$modulo_actual = 'caja';

$HOY = date('Y-m-d');
$DIA = caja_resumen_dia($HOY);
$MES = caja_mensual(date('Y-m'));

$puedeCerrar = puede('caja', 'crear');

require_once __DIR__ . '/includes/header.php';
$LB='font-size:11.5px;font-weight:700;color:var(--text2);';
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Caja</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Caja y Tesorería</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Cuadre de ingresos y egresos</p>
    </div>
    <div style="display:flex;align-items:center;gap:10px;">
        <input type="date" id="caja-fecha" value="<?= $HOY ?>" style="border:1px solid var(--border);background:var(--surface);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:13px;font-weight:600;">
        <div style="display:flex;gap:4px;background:var(--surface);border:1px solid var(--border);padding:5px;border-radius:12px;">
            <button class="caja-tab" data-tab="diario" style="padding:7px 15px;border-radius:8px;border:none;cursor:pointer;font-family:inherit;font-size:13px;font-weight:700;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;">Diario</button>
            <button class="caja-tab" data-tab="mensual" style="padding:7px 15px;border-radius:8px;border:none;cursor:pointer;font-family:inherit;font-size:13px;font-weight:600;background:transparent;color:var(--text2);">Mensual</button>
        </div>
    </div>
</div>

<!-- ============ VISTA DIARIO ============ -->
<div id="caja-diario" style="display:flex;flex-direction:column;gap:20px;">
    <div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
        <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#64748B,#94A3B8);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-safe2"></i></div><div style="flex:1;"><div id="k-ini" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($DIA['saldo_inicial'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Saldo Inicial</div></div></div>
        <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#10B981,#34D399);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-arrow-down-left-circle"></i></div><div style="flex:1;"><div id="k-ing" style="font-size:18px;font-weight:800;color:#10B981;"><?= e(rd($DIA['ingresos'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Ingresos del Día</div></div></div>
        <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#EF4444,#F87171);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-arrow-up-right-circle"></i></div><div style="flex:1;"><div id="k-egr" style="font-size:18px;font-weight:800;color:#EF4444;"><?= e(rd($DIA['egresos'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Egresos del Día</div></div></div>
        <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-wallet-fill"></i></div><div style="flex:1;"><div id="k-fin" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($DIA['saldo_final'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Saldo Final Esperado</div></div></div>
    </div>

    <div class="svn-charts" style="display:flex;gap:18px;align-items:flex-start;">
        <!-- movimientos -->
        <div class="svn-col svn-card" style="flex:2;min-width:0;overflow:hidden;">
            <div style="padding:18px 20px 12px;border-bottom:1px solid var(--border);"><h3 style="margin:0;font-size:15.5px;font-weight:800;color:var(--text);">Movimientos del Día</h3></div>
            <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:620px;"><thead><tr style="background:var(--bg);">
                <th style="padding:11px 16px;text-align:left;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Hora</th>
                <th style="padding:11px 12px;text-align:center;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Tipo</th>
                <th style="padding:11px 12px;text-align:left;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Concepto</th>
                <th style="padding:11px 12px;text-align:left;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Método</th>
                <th style="padding:11px 16px;text-align:right;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Monto</th>
            </tr></thead><tbody id="caja-movs"></tbody></table></div>
        </div>
        <!-- cuadre por método -->
        <div class="svn-col svn-card" style="flex:1;min-width:0;">
            <div style="padding:18px 20px 6px;"><h3 style="margin:0;font-size:15.5px;font-weight:800;color:var(--text);">Cuadre por Método</h3><p style="margin:3px 0 0;font-size:12px;color:var(--text2);">Contado vs. sistema</p></div>
            <div style="padding:10px 18px 18px;display:flex;flex-direction:column;gap:12px;">
                <?php foreach (['efectivo'=>'Efectivo','tarjeta'=>'Tarjeta','transferencia'=>'Transferencia','cheque'=>'Cheque'] as $m=>$lbl): ?>
                <div style="background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:11px 13px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:7px;"><span style="font-size:12.5px;font-weight:700;color:var(--text);"><?= $lbl ?></span><span style="font-size:11.5px;color:var(--text2);">Sistema: <b id="cuad-sis-<?= $m ?>" style="color:var(--text);"><?= e(rd($DIA['cuadre'][$m] ?? 0)) ?></b></span></div>
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                        <div style="display:flex;align-items:center;gap:6px;background:var(--surface);border:1px solid var(--border);border-radius:9px;padding:6px 10px;flex:1;"><span style="font-size:11.5px;font-weight:700;color:var(--text2);">Contado RD$</span><input class="cuad-cont" data-m="<?= $m ?>" data-sis="<?= (float)($DIA['cuadre'][$m] ?? 0) ?>" inputmode="decimal" placeholder="0.00" style="border:none;background:transparent;outline:none;width:100%;text-align:right;font-family:inherit;font-size:13px;font-weight:800;color:var(--text);"></div>
                        <span id="cuad-dif-<?= $m ?>" style="font-size:12px;font-weight:700;color:var(--text2);min-width:80px;text-align:right;">—</span>
                    </div>
                </div>
                <?php endforeach; ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding-top:6px;border-top:1px dashed var(--border);"><span style="font-size:13px;font-weight:800;color:var(--text);">Diferencia total</span><span id="cuad-dif-total" style="font-size:16px;font-weight:800;color:var(--text);">RD$ 0.00</span></div>
                <?php if ($puedeCerrar): ?>
                <button id="caja-cerrar" style="margin-top:4px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:14px;padding:13px;border-radius:12px;cursor:pointer;font-family:inherit;box-shadow:0 8px 18px rgba(13,202,168,.35);"><i class="bi bi-lock-fill"></i> Cerrar Caja del Día</button>
                <?php endif; ?>
                <div id="caja-cerrada-aviso" style="display:none;background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:#10B981;border-radius:11px;padding:11px;font-size:12.5px;font-weight:700;text-align:center;"><i class="bi bi-check-circle-fill"></i> La caja de este día ya fue cerrada.</div>
            </div>
        </div>
    </div>
</div>

<!-- ============ VISTA MENSUAL ============ -->
<div id="caja-mensual" style="display:none;flex-direction:column;gap:20px;">
    <div class="svn-kpis" style="display:grid;grid-template-columns:repeat(3,1fr);gap:18px;">
        <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#10B981,#34D399);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-graph-up-arrow"></i></div><div style="flex:1;"><div id="km-ing" style="font-size:18px;font-weight:800;color:#10B981;"><?= e(rd($MES['total_ingresos'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Ingresos del Mes</div></div></div>
        <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#EF4444,#F87171);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-graph-down-arrow"></i></div><div style="flex:1;"><div id="km-egr" style="font-size:18px;font-weight:800;color:#EF4444;"><?= e(rd($MES['total_egresos'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Egresos del Mes</div></div></div>
        <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-wallet2"></i></div><div style="flex:1;"><div id="km-bal" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($MES['balance'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Balance del Mes</div></div></div>
    </div>
    <div class="svn-card" style="border-radius:16px;padding:18px;"><h3 style="margin:0 0 6px;font-size:16px;font-weight:800;color:var(--text);">Ingresos vs Egresos</h3><div id="caja-chart" style="min-height:340px;"></div></div>
</div>

<?php
$boot=json_encode(['dia'=>$DIA,'mes'=>$MES,'hoy'=>$HOY],JSON_UNESCAPED_UNICODE);
$scripts_extra = <<<HTML
<script>
(function(){
  const BOOT={$boot};
  const \$=function(id){return document.getElementById(id);};
  let dia=BOOT.dia, mes=BOOT.mes, chart=null;

  function setT(id,v){ var el=\$(id); if(el) el.textContent=v; }
  function dark(){ return document.documentElement.getAttribute('data-theme')==='dark'; }

  function pintarMovs(){
    var tb=\$('caja-movs');
    if(!dia.movimientos||!dia.movimientos.length){ tb.innerHTML='<tr><td colspan="5" style="padding:26px;text-align:center;color:var(--text2);font-size:13px;">No hay movimientos en este día.</td></tr>'; return; }
    tb.innerHTML=dia.movimientos.map(function(m){
      var ing=m.tipo==='ingreso'; var col=ing?'#10B981':'#EF4444';
      return '<tr style="border-top:1px solid var(--border);"><td style="padding:10px 16px;font-size:12.5px;color:var(--text2);">'+(m.hora||'—')+'</td>'
        +'<td style="padding:10px 12px;text-align:center;"><span style="font-size:10.5px;font-weight:700;color:'+col+';background:rgba('+(ing?'16,185,129':'239,68,68')+',.13);padding:3px 9px;border-radius:7px;">'+(ing?'Ingreso':'Egreso')+'</span></td>'
        +'<td style="padding:10px 12px;font-size:12.5px;color:var(--text);">'+m.concepto+'</td>'
        +'<td style="padding:10px 12px;font-size:12px;color:var(--text2);text-transform:capitalize;">'+m.metodo+'</td>'
        +'<td style="padding:10px 16px;text-align:right;font-weight:800;font-size:13px;color:'+col+';">'+(ing?'+':'−')+Servinet.rd(m.monto,false)+'</td></tr>';
    }).join('');
  }
  function pintarDia(){
    setT('k-ini',Servinet.rd(dia.saldo_inicial)); setT('k-ing',Servinet.rd(dia.ingresos)); setT('k-egr',Servinet.rd(dia.egresos)); setT('k-fin',Servinet.rd(dia.saldo_final));
    ['efectivo','tarjeta','transferencia','cheque'].forEach(function(m){
      var sis=dia.cuadre[m]||0; setT('cuad-sis-'+m, Servinet.rd(sis));
      var inp=document.querySelector('.cuad-cont[data-m="'+m+'"]'); if(inp){ inp.setAttribute('data-sis',sis); inp.value=''; }
      setT('cuad-dif-'+m,'—');
    });
    setT('cuad-dif-total','RD$ 0.00');
    pintarMovs();
    \$('caja-cerrada-aviso').style.display = dia.cerrada?'block':'none';
    var bc=\$('caja-cerrar'); if(bc) bc.style.display = dia.cerrada?'none':'block';
  }
  function difTotal(){
    var t=0;
    document.querySelectorAll('.cuad-cont').forEach(function(inp){
      var sis=parseFloat(inp.getAttribute('data-sis'))||0; var cont=parseFloat(inp.value);
      if(inp.value!==''){ var dif=cont-sis; t+=dif; setT('cuad-dif-'+inp.getAttribute('data-m'), (dif>=0?'+':'')+Servinet.rd(dif,false)); }
      else setT('cuad-dif-'+inp.getAttribute('data-m'),'—');
    });
    setT('cuad-dif-total',(t>=0?'':'−')+Servinet.rd(Math.abs(t)));
    var el=\$('cuad-dif-total'); if(el) el.style.color = Math.abs(t)<0.01?'var(--text)':(t<0?'#EF4444':'#10B981');
  }

  function cargarDia(fecha){
    Servinet.ajax('ajax/caja.php',{accion:'dia',fecha:fecha}).then(function(r){ if(r&&r.ok){ dia=r.datos; pintarDia(); } });
  }
  function cargarMes(mesStr){
    Servinet.ajax('ajax/caja.php',{accion:'mensual',mes:mesStr}).then(function(r){ if(r&&r.ok){ mes=r.datos; pintarMes(); } });
  }
  function pintarMes(){
    setT('km-ing',Servinet.rd(mes.total_ingresos)); setT('km-egr',Servinet.rd(mes.total_egresos)); setT('km-bal',Servinet.rd(mes.balance));
    if(!window.ApexCharts) return;
    if(chart){try{chart.destroy();}catch(e){}}
    chart=new ApexCharts(\$('caja-chart'),{
      chart:{height:340,type:'bar',fontFamily:"'Plus Jakarta Sans',sans-serif",foreColor:dark()?'#94A3B8':'#6B7280',toolbar:{show:false}},
      series:[{name:'Ingresos',data:mes.ingresos},{name:'Egresos',data:mes.egresos}],
      colors:['#10B981','#EF4444'], plotOptions:{bar:{columnWidth:'62%',borderRadius:4}}, dataLabels:{enabled:false},
      xaxis:{categories:mes.labels,axisBorder:{show:false},axisTicks:{show:false}},
      yaxis:{labels:{formatter:function(v){return 'RD\$'+(v/1000).toFixed(0)+'k';}}},
      grid:{borderColor:dark()?'#243049':'#EEF1F5',strokeDashArray:4}, legend:{position:'top'},
      tooltip:{theme:dark()?'dark':'light',y:{formatter:function(v){return 'RD\$ '+Number(v).toLocaleString('en-US');}}}
    }); chart.render();
  }

  function cerrarCaja(){
    var datos={accion:'cerrar',fecha:\$('caja-fecha').value};
    document.querySelectorAll('.cuad-cont').forEach(function(inp){ datos[inp.getAttribute('data-m')]=inp.value||0; });
    Servinet.confirmar('Se cerrará la caja del día '+\$('caja-fecha').value+' con los montos contados.','¿Cerrar caja?').then(function(ok){
      if(!ok) return;
      var btn=\$('caja-cerrar'); btn.disabled=true;
      Servinet.ajax('ajax/caja.php',datos).then(function(r){
        btn.disabled=false;
        if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo cerrar'); return; }
        Servinet.exito(r.mensaje,'Caja cerrada'); cargarDia(\$('caja-fecha').value);
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function(){
    pintarDia();
    document.querySelectorAll('.cuad-cont').forEach(function(inp){ inp.addEventListener('input', difTotal); });
    \$('caja-fecha').addEventListener('change', function(){ cargarDia(this.value); });
    var bc=\$('caja-cerrar'); if(bc) bc.addEventListener('click', cerrarCaja);
    document.querySelectorAll('.caja-tab').forEach(function(b){ b.addEventListener('click', function(){
      var tab=b.getAttribute('data-tab');
      document.querySelectorAll('.caja-tab').forEach(function(x){ var on=x===b; x.style.background=on?'linear-gradient(135deg,#0DCAA8,#00B894)':'transparent'; x.style.color=on?'#fff':'var(--text2)'; x.style.fontWeight=on?'700':'600'; });
      \$('caja-diario').style.display=tab==='diario'?'flex':'none';
      \$('caja-mensual').style.display=tab==='mensual'?'flex':'none';
      if(tab==='mensual') pintarMes();
    }); });
  });
  document.addEventListener('servinet:tema', function(){ if(\$('caja-mensual').style.display!=='none') pintarMes(); });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
