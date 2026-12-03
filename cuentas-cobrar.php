<?php
/**
 * =====================================================================
 *  SERVINET · cuentas-cobrar.php
 *  Cuentas por Cobrar — copia EXACTA de cuentas-cobrar.html, 100%
 *  funcional: facturas a crédito, registrar cobro (abona y actualiza el
 *  balance del cliente) y estado de cuenta con antigüedad de la deuda.
 * =====================================================================
 */
define('SVN_CXC_INCLUDE', true);
require_once __DIR__ . '/ajax/cuentas-cobrar.php';

$titulo_pagina = 'Cuentas por Cobrar';
$modulo_actual = 'cuentas_cobrar';

$K = cxc_kpis();
list($filas, $total) = cxc_listar('', 'Todos', 'Todos', 1, 10);
$paginas = max(1, (int) ceil($total / 10));
$rangeText = $total ? 'Mostrando 1-' . min(10, $total) . " de $total cuentas" : 'Sin resultados';
$CLIENTES = db_todo("SELECT DISTINCT c.id, c.nombre FROM clientes c JOIN cuentas_cobrar cc ON cc.cliente_id=c.id WHERE cc.estado<>'saldado' ORDER BY c.nombre");

require_once __DIR__ . '/includes/header.php';
$IN='margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
$LB='font-size:11.5px;font-weight:700;color:var(--text2);';
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Cuentas por Cobrar</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Cuentas por Cobrar</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Crédito a clientes y cobros</p>
    </div>
</div>

<!-- KPIs -->
<div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(13,202,168,.3);"><i class="bi bi-arrow-down-circle-fill"></i></div><div style="flex:1;"><div id="kpi-cxc-total" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['total'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Total por Cobrar</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#EF4444,#F87171);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(239,68,68,.3);"><i class="bi bi-exclamation-octagon-fill"></i></div><div style="flex:1;"><div id="kpi-cxc-vencido" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['vencido'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Vencido</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#F59E0B,#FBBF24);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(245,158,11,.3);"><i class="bi bi-hourglass-split"></i></div><div style="flex:1;"><div id="kpi-cxc-porvencer" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['porvencer'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Por Vencer (semana)</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#10B981,#34D399);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(16,185,129,.3);"><i class="bi bi-cash-stack"></i></div><div style="flex:1;"><div id="kpi-cxc-cobrado" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['cobrado'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Cobrado este Mes</div></div></div>
</div>

<!-- filtros -->
<div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <div style="display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:10px 14px;flex:1;min-width:220px;"><i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i><input type="text" id="cxc-buscar" placeholder="Buscar por factura, cliente o NCF…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);"></div>
    <select id="cxc-cliente" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;"><option value="Todos">Todos los clientes</option><?php foreach ($CLIENTES as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?></select>
    <select id="cxc-estado" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;"><option value="Todos">Todos los estados</option><option>Al día</option><option>Por vencer</option><option>Vencido</option></select>
</div>

<!-- tabla -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:980px;">
            <thead><tr style="background:var(--bg);">
                <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Cliente</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">N° Factura</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">NCF</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Vencimiento</th>
                <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Total</th>
                <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Abonado</th>
                <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Balance</th>
                <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Estado</th>
                <th style="padding:13px 16px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Acciones</th>
            </tr></thead>
            <tbody id="cxc-tbody"><?= cxc_render_filas($filas) ?></tbody>
        </table>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:14px 18px;border-top:1px solid var(--border);">
        <div id="cxc-rango" style="font-size:12.5px;color:var(--text2);font-weight:600;"><?= e($rangeText) ?></div>
        <div id="cxc-paginacion" style="display:flex;align-items:center;gap:6px;"></div>
    </div>
</div>

<!-- ============ MODAL Registrar Cobro ============ -->
<div id="cxc-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:540px;max-width:100%;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);"><div><div style="font-size:17px;font-weight:800;color:var(--text);">Registrar Cobro</div><div style="font-size:12px;color:var(--text2);">Abono a factura de cliente</div></div><button type="button" class="cxc-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button></div>
        <div style="padding:22px;display:flex;flex-direction:column;gap:13px;">
            <input type="hidden" id="cxc-cuenta-id">
            <div><label style="<?= $LB ?>">Factura</label><input id="cxc-factura" readonly style="<?= $IN ?>opacity:.8;"></div>
            <div style="background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:12px;display:flex;justify-content:space-between;align-items:center;"><span style="font-size:12.5px;font-weight:700;color:var(--text2);">Balance pendiente</span><span id="cxc-balance" style="font-size:18px;font-weight:800;color:#EF4444;">RD$ 0.00</span></div>
            <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:13px;">
                <div><label style="<?= $LB ?>">Monto a abonar (RD$) *</label><input id="cxc-monto" type="number" step="0.01" placeholder="0.00" style="<?= $IN ?>"></div>
                <div><label style="<?= $LB ?>">Método de pago</label><select id="cxc-metodo" style="<?= $IN ?>cursor:pointer;"><option value="efectivo">Efectivo</option><option value="tarjeta">Tarjeta</option><option value="transferencia">Transferencia</option><option value="cheque">Cheque</option></select></div>
                <div><label style="<?= $LB ?>">Fecha</label><input id="cxc-fecha" type="date" value="<?= date('Y-m-d') ?>" style="<?= $IN ?>"></div>
                <div><label style="<?= $LB ?>">Balance restante</label><input id="cxc-restante" readonly style="<?= $IN ?>opacity:.8;"></div>
                <div style="grid-column:span 2;"><label style="<?= $LB ?>">Observaciones</label><textarea id="cxc-obs" rows="2" placeholder="Notas del cobro…" style="<?= $IN ?>resize:vertical;"></textarea></div>
            </div>
        </div>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);"><button type="button" class="cxc-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button><button type="button" id="cxc-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Guardar Cobro</button></div>
    </div>
</div>

<!-- ============ MODAL Estado de Cuenta ============ -->
<div id="cxc-est-modal" style="display:none;position:fixed;inset:0;z-index:91;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:720px;max-width:100%;max-height:92vh;display:flex;flex-direction:column;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);"><div><div id="cxc-est-titulo" style="font-size:17px;font-weight:800;color:var(--text);">Estado de Cuenta</div><div style="font-size:12px;color:var(--text2);">Antigüedad de la deuda y movimientos</div></div><button type="button" class="cxc-est-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button></div>
        <div style="padding:22px;overflow-y:auto;flex:1;display:flex;flex-direction:column;gap:18px;">
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;">
                <div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.25);border-radius:12px;padding:13px;text-align:center;"><div style="font-size:11px;color:var(--text2);font-weight:700;">0–30 días</div><div id="cxc-b0" style="font-size:16px;font-weight:800;color:#10B981;margin-top:4px;">RD$ 0</div></div>
                <div style="background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.25);border-radius:12px;padding:13px;text-align:center;"><div style="font-size:11px;color:var(--text2);font-weight:700;">31–60 días</div><div id="cxc-b30" style="font-size:16px;font-weight:800;color:#F59E0B;margin-top:4px;">RD$ 0</div></div>
                <div style="background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.3);border-radius:12px;padding:13px;text-align:center;"><div style="font-size:11px;color:var(--text2);font-weight:700;">61–90 días</div><div id="cxc-b60" style="font-size:16px;font-weight:800;color:#F59E0B;margin-top:4px;">RD$ 0</div></div>
                <div style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);border-radius:12px;padding:13px;text-align:center;"><div style="font-size:11px;color:var(--text2);font-weight:700;">+90 días</div><div id="cxc-b90" style="font-size:16px;font-weight:800;color:#EF4444;margin-top:4px;">RD$ 0</div></div>
            </div>
            <div style="border:1px solid var(--border);border-radius:12px;overflow:hidden;">
                <table style="width:100%;border-collapse:collapse;"><thead><tr style="background:var(--bg);">
                    <th style="padding:10px 14px;text-align:left;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Fecha</th>
                    <th style="padding:10px 12px;text-align:left;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Concepto</th>
                    <th style="padding:10px 12px;text-align:right;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Cargo</th>
                    <th style="padding:10px 12px;text-align:right;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Abono</th>
                    <th style="padding:10px 14px;text-align:right;font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text2);">Balance</th>
                </tr></thead><tbody id="cxc-est-tbody"></tbody></table>
            </div>
            <div style="display:flex;justify-content:flex-end;align-items:center;gap:12px;"><span style="font-size:13px;color:var(--text2);font-weight:700;">Total adeudado</span><span id="cxc-est-total" style="font-size:20px;font-weight:800;color:#EF4444;">RD$ 0</span></div>
        </div>
    </div>
</div>

<?php
$cfg=json_encode(['paginas'=>$paginas],JSON_UNESCAPED_UNICODE);
$scripts_extra = <<<HTML
<script>
(function(){
  const CFG={$cfg};
  const \$=function(id){return document.getElementById(id);};
  let estado={q:'',cliente:'Todos',estado:'Todos',pagina:1,paginas:CFG.paginas};
  const tbody=\$('cxc-tbody'), modal=\$('cxc-modal'), estModal=\$('cxc-est-modal');

  function setT(id,v){ var el=\$(id); if(el) el.textContent=v; }
  function cargar(){
    Servinet.ajax('ajax/cuentas-cobrar.php',{accion:'listar',q:estado.q,cliente:estado.cliente,estado:estado.estado,pagina:estado.pagina}).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'Error'); return; }
      var d=r.datos; tbody.innerHTML=d.html;
      setT('kpi-cxc-total',Servinet.rd(d.kpis.total)); setT('kpi-cxc-vencido',Servinet.rd(d.kpis.vencido)); setT('kpi-cxc-porvencer',Servinet.rd(d.kpis.porvencer)); setT('kpi-cxc-cobrado',Servinet.rd(d.kpis.cobrado));
      setT('cxc-rango',d.rangeText); estado.pagina=d.pagina; estado.paginas=d.paginas; paginar(); enlazar();
    });
  }
  function paginar(){
    var c=\$('cxc-paginacion'),h='';
    var btn=function(l,pg,dis,act){return '<button '+(dis?'disabled':'')+' data-pg="'+pg+'" style="min-width:32px;height:32px;padding:0 8px;border-radius:9px;cursor:'+(dis?'default':'pointer')+';font-weight:700;font-size:13px;border:1px solid '+(act?'#0DCAA8':'var(--border)')+';background:'+(act?'linear-gradient(135deg,#0DCAA8,#00B894)':'var(--surface)')+';color:'+(act?'#fff':'var(--text)')+';opacity:'+(dis?'.5':'1')+';">'+l+'</button>';};
    h+=btn('<i class="bi bi-chevron-left"></i>',estado.pagina-1,estado.pagina<=1,false);
    for(var p=1;p<=estado.paginas;p++){ if(estado.paginas>7&&p>2&&p<estado.paginas-1&&Math.abs(p-estado.pagina)>1){ if(p===3)h+='<span style="color:var(--text2);padding:0 4px;">…</span>'; continue;} h+=btn(p,p,false,p===estado.pagina);}
    h+=btn('<i class="bi bi-chevron-right"></i>',estado.pagina+1,estado.pagina>=estado.paginas,false);
    c.innerHTML=h; c.querySelectorAll('button[data-pg]').forEach(function(b){ b.addEventListener('click',function(){var pg=parseInt(b.getAttribute('data-pg')); if(pg>=1&&pg<=estado.paginas){estado.pagina=pg;cargar();}}); });
  }
  function enlazar(){
    tbody.querySelectorAll('.cxc-cobrar').forEach(function(b){ b.addEventListener('click',function(){ abrirCobro(b.getAttribute('data-id'),b.getAttribute('data-fac'),parseFloat(b.getAttribute('data-bal'))); }); });
    tbody.querySelectorAll('.cxc-estado').forEach(function(b){ b.addEventListener('click',function(){ abrirEstado(b.getAttribute('data-cli'),b.getAttribute('data-nombre')); }); });
  }

  function abrirCobro(id,fac,bal){
    \$('cxc-cuenta-id').value=id; \$('cxc-factura').value=fac||''; \$('cxc-balance').textContent=Servinet.rd(bal);
    \$('cxc-monto').value=bal.toFixed(2); \$('cxc-restante').value=Servinet.rd(0); \$('cxc-obs').value='';
    modal.style.display='flex';
  }
  function cerrarCobro(){ modal.style.display='none'; }
  function recalc(){ var bal=parseFloat((\$('cxc-balance').textContent||'').replace(/[^0-9.]/g,''))||0; var m=parseFloat(\$('cxc-monto').value)||0; \$('cxc-restante').value=Servinet.rd(Math.max(0,bal-m)); }
  function guardarCobro(){
    var m=parseFloat(\$('cxc-monto').value)||0; if(m<=0){ Servinet.error('Indica el monto a abonar.'); return; }
    var btn=\$('cxc-guardar'); btn.disabled=true;
    Servinet.ajax('ajax/cuentas-cobrar.php',{accion:'cobrar',cuenta_id:\$('cxc-cuenta-id').value,monto:m,metodo_pago:\$('cxc-metodo').value,fecha:\$('cxc-fecha').value,observaciones:\$('cxc-obs').value}).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo registrar'); return; }
      cerrarCobro();
      var cid=(r.datos&&r.datos.cobro_id)||0;
      if(typeof Swal!=='undefined' && cid){
        Swal.fire({icon:'success',title:'Cobro registrado',html:r.mensaje,showCancelButton:true,confirmButtonColor:'#0DCAA8',confirmButtonText:'Imprimir recibo',cancelButtonText:'Cerrar'}).then(function(res){ if(res.isConfirmed) window.open('imprimir.php?tipo=cobro&id='+cid+'&print=1','_blank'); });
      } else { Servinet.toast(r.mensaje); }
      cargar();
    });
  }

  function abrirEstado(cli,nombre){
    \$('cxc-est-titulo').textContent='Estado de Cuenta · '+(nombre||'');
    Servinet.ajax('ajax/cuentas-cobrar.php',{accion:'estado_cuenta',cliente:cli}).then(function(r){
      if(!r||!r.ok){ Servinet.error('No se pudo cargar'); return; }
      var d=r.datos;
      setT('cxc-b0',Servinet.rd(d.buckets.b0)); setT('cxc-b30',Servinet.rd(d.buckets.b30)); setT('cxc-b60',Servinet.rd(d.buckets.b60)); setT('cxc-b90',Servinet.rd(d.buckets.b90));
      setT('cxc-est-total',Servinet.rd(d.total));
      \$('cxc-est-tbody').innerHTML = (d.movs&&d.movs.length) ? d.movs.map(function(m){
        return '<tr style="border-top:1px solid var(--border);"><td style="padding:9px 14px;font-size:12.5px;color:var(--text2);">'+m.fecha_fmt+'</td><td style="padding:9px 12px;font-size:12.5px;color:var(--text);">'+m.concepto+'</td><td style="padding:9px 12px;text-align:right;font-size:12.5px;color:#EF4444;">'+(m.cargo>0?Servinet.rd(m.cargo):'—')+'</td><td style="padding:9px 12px;text-align:right;font-size:12.5px;color:#10B981;">'+(m.abono>0?Servinet.rd(m.abono):'—')+'</td><td style="padding:9px 14px;text-align:right;font-weight:700;font-size:12.5px;color:var(--text);">'+Servinet.rd(m.balance)+'</td></tr>';
      }).join('') : '<tr><td colspan="5" style="padding:20px;text-align:center;color:var(--text2);font-size:13px;">Sin movimientos.</td></tr>';
      estModal.style.display='flex';
    });
  }
  function cerrarEstado(){ estModal.style.display='none'; }

  document.addEventListener('DOMContentLoaded', function(){
    \$('cxc-monto').addEventListener('input', recalc);
    \$('cxc-guardar').addEventListener('click', guardarCobro);
    document.querySelectorAll('.cxc-cerrar').forEach(function(b){ b.addEventListener('click', cerrarCobro); });
    modal.addEventListener('click', function(ev){ if(ev.target===modal) cerrarCobro(); });
    document.querySelectorAll('.cxc-est-cerrar').forEach(function(b){ b.addEventListener('click', cerrarEstado); });
    estModal.addEventListener('click', function(ev){ if(ev.target===estModal) cerrarEstado(); });
    var t=null; \$('cxc-buscar').addEventListener('input', function(){ clearTimeout(t); t=setTimeout(function(){ estado.q=\$('cxc-buscar').value.trim(); estado.pagina=1; cargar(); },300); });
    \$('cxc-cliente').addEventListener('change', function(){ estado.cliente=\$('cxc-cliente').value; estado.pagina=1; cargar(); });
    \$('cxc-estado').addEventListener('change', function(){ estado.estado=\$('cxc-estado').value; estado.pagina=1; cargar(); });
    paginar(); enlazar();
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
