<?php
/**
 * =====================================================================
 *  SERVINET · facturacion.php
 *  Centro Fiscal — copia EXACTA de facturacion.html, 100% funcional:
 *  Secuencias NCF (con barra de progreso y alta), e-CF (genera el XML y
 *  lo guarda con Track ID) y reportes 606/607 con exportación PDF/Excel.
 * =====================================================================
 */
define('SVN_FACTURACION_INCLUDE', true);
require_once __DIR__ . '/ajax/facturacion.php';

$titulo_pagina = 'Facturación';
$modulo_actual = 'facturacion';

$SEC = fac_secuencias();

require_once __DIR__ . '/includes/header.php';
$IN='margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
$LB='font-size:11.5px;font-weight:700;color:var(--text2);';

/** Render de una tarjeta de secuencia */
function fac_card($c) {
    $col = $c['disponibles'] <= 10 ? '#EF4444' : ($c['progreso'] >= 80 ? '#F59E0B' : '#0DCAA8');
    ob_start(); ?>
    <div class="svn-card" style="border-radius:14px;padding:16px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <div><div style="font-size:13px;font-weight:800;color:var(--text);"><?= e($c['nombre_tipo']) ?></div><div style="font-size:11.5px;color:var(--text2);">Prefijo <?= e($c['prefijo']) ?></div></div>
            <span style="font-size:11px;font-weight:700;color:<?= $col ?>;background:rgba(<?= sprintf('%d,%d,%d',hexdec(substr(ltrim($col,'#'),0,2)),hexdec(substr(ltrim($col,'#'),2,2)),hexdec(substr(ltrim($col,'#'),4,2))) ?>,.13);padding:4px 10px;border-radius:8px;"><?= e(ucfirst(str_replace('_',' ',$c['estatus']))) ?></span>
        </div>
        <div style="font-size:11px;color:var(--text2);font-weight:600;">Próximo NCF</div>
        <div style="font-size:18px;font-weight:800;font-family:monospace;color:#3B82F6;margin:2px 0 10px;"><?= e($c['proximo_ncf']) ?></div>
        <div style="height:7px;background:var(--bg);border-radius:6px;overflow:hidden;"><div style="height:100%;width:<?= min(100,$c['progreso']) ?>%;background:<?= $col ?>;"></div></div>
        <div style="display:flex;justify-content:space-between;margin-top:7px;font-size:11.5px;color:var(--text2);"><span>Usados: <?= number_format($c['usados']) ?></span><span>Disponibles: <?= number_format($c['disponibles']) ?></span></div>
        <div style="font-size:11px;color:var(--text2);margin-top:4px;">Vence: <?= $c['vencimiento'] ? e(fecha($c['vencimiento'])) : '—' ?></div>
    </div>
<?php return ob_get_clean(); }
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Facturación</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Facturación Fiscal</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">NCF, e-CF (Ley 32-23) y reportes DGII</p>
    </div>
</div>

<!-- pestañas -->
<div style="display:flex;gap:4px;background:var(--surface);border:1px solid var(--border);padding:5px;border-radius:12px;align-self:flex-start;">
    <button class="fac-tab" data-tab="seq" style="padding:8px 16px;border-radius:9px;border:none;cursor:pointer;font-family:inherit;font-size:13px;font-weight:700;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;">Secuencias NCF</button>
    <button class="fac-tab" data-tab="ecf" style="padding:8px 16px;border-radius:9px;border:none;cursor:pointer;font-family:inherit;font-size:13px;font-weight:600;background:transparent;color:var(--text2);">e-CF</button>
    <button class="fac-tab" data-tab="rep" style="padding:8px 16px;border-radius:9px;border:none;cursor:pointer;font-family:inherit;font-size:13px;font-weight:600;background:transparent;color:var(--text2);">Reportes DGII</button>
</div>

<!-- ============ TAB SECUENCIAS ============ -->
<div id="fac-seq" style="display:flex;flex-direction:column;gap:20px;">
    <div style="display:flex;justify-content:flex-end;">
        <?php if (puede('facturacion','crear')): ?>
        <button type="button" id="seq-nueva" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:10px 16px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-plus-lg"></i>Nueva Secuencia</button>
        <?php endif; ?>
    </div>
    <div class="svn-kpis" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:18px;">
        <?php foreach ($SEC as $c) echo fac_card($c); ?>
    </div>
    <div class="svn-card" style="border-radius:16px;overflow:hidden;">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);"><h3 style="margin:0;font-size:15.5px;font-weight:800;color:var(--text);">Secuencias Autorizadas</h3></div>
        <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:880px;"><thead><tr style="background:var(--bg);">
            <th style="padding:12px 18px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Tipo</th>
            <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Prefijo</th>
            <th style="padding:12px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Desde</th>
            <th style="padding:12px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Hasta</th>
            <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Próximo</th>
            <th style="padding:12px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Usados</th>
            <th style="padding:12px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Disponibles</th>
            <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Vencimiento</th>
            <th style="padding:12px 18px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Estado</th>
        </tr></thead><tbody id="seq-tbody">
        <?php foreach ($SEC as $c): $stCol=$c['disponibles']<=10?'#EF4444':'#10B981'; ?>
            <tr style="border-top:1px solid var(--border);">
                <td style="padding:11px 18px;font-size:13px;font-weight:600;color:var(--text);"><?= e($c['nombre_tipo']) ?></td>
                <td style="padding:11px 12px;font-family:monospace;font-weight:700;color:#8B5CF6;"><?= e($c['prefijo']) ?></td>
                <td style="padding:11px 12px;text-align:right;font-size:12.5px;color:var(--text2);"><?= number_format($c['desde']) ?></td>
                <td style="padding:11px 12px;text-align:right;font-size:12.5px;color:var(--text2);"><?= number_format($c['hasta']) ?></td>
                <td style="padding:11px 12px;font-family:monospace;font-size:12.5px;color:#3B82F6;"><?= e($c['proximo_ncf']) ?></td>
                <td style="padding:11px 12px;text-align:right;font-size:12.5px;color:var(--text);"><?= number_format($c['usados']) ?></td>
                <td style="padding:11px 12px;text-align:right;font-weight:700;font-size:12.5px;color:<?= $c['disponibles']<=10?'#EF4444':'var(--text)' ?>;"><?= number_format($c['disponibles']) ?></td>
                <td style="padding:11px 12px;font-size:12.5px;color:var(--text2);"><?= $c['vencimiento']?e(fecha($c['vencimiento'])):'—' ?></td>
                <td style="padding:11px 18px;text-align:center;"><span style="font-size:11px;font-weight:700;color:<?= $stCol ?>;background:rgba(<?= $c['disponibles']<=10?'239,68,68':'16,185,129' ?>,.13);padding:4px 10px;border-radius:8px;"><?= e(ucfirst(str_replace('_',' ',$c['estatus']))) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>
</div>

<!-- ============ TAB e-CF ============ -->
<div id="fac-ecf" style="display:none;flex-direction:column;gap:20px;">
    <div class="svn-card" style="border-radius:16px;padding:18px;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
        <div style="flex:1;min-width:240px;"><label style="<?= $LB ?>">Generar e-CF a partir de una venta con NCF</label><select id="ecf-venta" style="<?= $IN ?>cursor:pointer;"><option value="">Cargando ventas pendientes…</option></select></div>
        <?php if (puede('facturacion','crear')): ?>
        <button type="button" id="ecf-generar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-lightning-charge-fill"></i> Generar e-CF</button>
        <?php endif; ?>
    </div>
    <div class="svn-card" style="border-radius:16px;overflow:hidden;">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);"><h3 style="margin:0;font-size:15.5px;font-weight:800;color:var(--text);">Comprobantes Electrónicos Emitidos</h3></div>
        <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:880px;"><thead><tr style="background:var(--bg);">
            <th style="padding:12px 18px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Tipo</th>
            <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">e-NCF</th>
            <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Cliente</th>
            <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Fecha</th>
            <th style="padding:12px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Total</th>
            <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Track ID</th>
            <th style="padding:12px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Respuesta DGII</th>
        </tr></thead><tbody id="ecf-tbody"><tr><td colspan="7" style="padding:26px;text-align:center;color:var(--text2);">Cargando…</td></tr></tbody></table></div>
    </div>
</div>

<!-- ============ TAB REPORTES 606/607 ============ -->
<div id="fac-rep" style="display:none;flex-direction:column;gap:20px;">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">
        <?php foreach ([['606','Formato 606','Compras de bienes y servicios','#8B5CF6'],['607','Formato 607','Ventas de bienes y servicios','#0DCAA8']] as $rp): ?>
        <div class="svn-card" style="border-radius:16px;padding:18px;">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;"><div style="width:42px;height:42px;border-radius:12px;background:<?= $rp[3] ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-size:17px;"><i class="bi bi-file-earmark-spreadsheet"></i></div><div><div style="font-size:16px;font-weight:800;color:var(--text);"><?= $rp[1] ?></div><div style="font-size:12px;color:var(--text2);"><?= $rp[2] ?></div></div></div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
                <div><label style="<?= $LB ?>">Mes</label><select class="rep-mes" data-rep="<?= $rp[0] ?>" style="<?= $IN ?>cursor:pointer;width:auto;">
                    <?php $meses=['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre']; foreach ($meses as $i=>$mn): ?><option value="<?= $i+1 ?>" <?= ($i+1)==date('n')?'selected':'' ?>><?= $mn ?></option><?php endforeach; ?>
                </select></div>
                <div><label style="<?= $LB ?>">Año</label><select class="rep-anio" data-rep="<?= $rp[0] ?>" style="<?= $IN ?>cursor:pointer;width:auto;"><?php for($y=(int)date('Y');$y>=(int)date('Y')-3;$y--): ?><option><?= $y ?></option><?php endfor; ?></select></div>
                <button type="button" class="rep-generar" data-rep="<?= $rp[0] ?>" style="background:<?= $rp[3] ?>;border:none;color:#fff;font-weight:700;font-size:12.5px;padding:10px 14px;border-radius:10px;cursor:pointer;font-family:inherit;"><i class="bi bi-play-fill"></i> Generar</button>
                <button type="button" class="rep-exp" data-rep="<?= $rp[0] ?>" data-fmt="pdf" style="background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:12.5px;padding:10px 13px;border-radius:10px;cursor:pointer;font-family:inherit;"><i class="bi bi-file-earmark-pdf" style="color:#EF4444;"></i> PDF</button>
                <button type="button" class="rep-exp" data-rep="<?= $rp[0] ?>" data-fmt="excel" style="background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:12.5px;padding:10px 13px;border-radius:10px;cursor:pointer;font-family:inherit;"><i class="bi bi-file-earmark-spreadsheet" style="color:#10B981;"></i> Excel</button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="svn-card" style="border-radius:16px;overflow:hidden;">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;"><h3 id="rep-titulo" style="margin:0;font-size:15.5px;font-weight:800;color:var(--text);">Resultado del reporte</h3><span id="rep-resumen" style="font-size:12.5px;color:var(--text2);font-weight:600;"></span></div>
        <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:760px;"><thead><tr style="background:var(--bg);">
            <th style="padding:12px 18px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">RNC / Cédula</th>
            <th id="rep-col2" style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Nombre</th>
            <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">NCF</th>
            <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Fecha</th>
            <th style="padding:12px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">ITBIS</th>
            <th style="padding:12px 18px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Total</th>
        </tr></thead><tbody id="rep-tbody"><tr><td colspan="6" style="padding:30px;text-align:center;color:var(--text2);font-size:13px;">Genera un reporte 606 o 607 para ver el detalle.</td></tr></tbody></table></div>
    </div>
</div>

<!-- ============ MODAL Nueva Secuencia ============ -->
<div id="seq-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:560px;max-width:100%;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);"><div style="display:flex;align-items:center;gap:12px;"><div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;"><i class="bi bi-receipt-cutoff"></i></div><div><div style="font-size:18px;font-weight:800;color:var(--text);">Nueva Secuencia NCF</div><div style="font-size:12px;color:var(--text2);">Rango autorizado por la DGII</div></div></div><button type="button" class="seq-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button></div>
        <form id="seq-form" style="padding:22px;"><div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:13px;">
            <div style="grid-column:span 2;"><label style="<?= $LB ?>">Tipo de comprobante</label><select name="tipo_sel" id="seq-tipo" style="<?= $IN ?>cursor:pointer;">
                <option data-pre="B01">Crédito Fiscal (B01)</option><option data-pre="B02" selected>Consumo (B02)</option><option data-pre="B14">Régimen Especial (B14)</option><option data-pre="B15">Gubernamental (B15)</option><option data-pre="B16">Exportaciones (B16)</option></select></div>
            <div><label style="<?= $LB ?>">Prefijo</label><input name="prefijo" id="seq-pre" value="B02" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Fecha de vencimiento</label><input name="vencimiento" type="date" value="<?= date('Y') ?>-12-31" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Desde *</label><input name="desde" type="number" min="1" placeholder="1" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Hasta *</label><input name="hasta" type="number" min="1" placeholder="1000" style="<?= $IN ?>"></div>
        </div></form>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);"><button type="button" class="seq-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button><button type="button" id="seq-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;">Guardar Secuencia</button></div>
    </div>
</div>

<?php
$scripts_extra = <<<HTML
<script>
(function(){
  const \$=function(id){return document.getElementById(id);};
  let ecfCargado=false;

  function tab(t){
    document.querySelectorAll('.fac-tab').forEach(function(b){ var on=b.getAttribute('data-tab')===t; b.style.background=on?'linear-gradient(135deg,#0DCAA8,#00B894)':'transparent'; b.style.color=on?'#fff':'var(--text2)'; b.style.fontWeight=on?'700':'600'; });
    \$('fac-seq').style.display=t==='seq'?'flex':'none';
    \$('fac-ecf').style.display=t==='ecf'?'flex':'none';
    \$('fac-rep').style.display=t==='rep'?'flex':'none';
    if(t==='ecf' && !ecfCargado){ cargarEcf(); cargarPendientes(); ecfCargado=true; }
  }

  // ---- Secuencias ----
  function abrirSeq(){ \$('seq-modal').style.display='flex'; }
  function cerrarSeq(){ \$('seq-modal').style.display='none'; }
  function guardarSeq(){
    var f=\$('seq-form');
    if(!f.desde.value || !f.hasta.value){ Servinet.error('Indica el rango Desde y Hasta.'); return; }
    var datos={accion:'guardar_secuencia',prefijo:f.prefijo.value,tipo:\$('seq-tipo').selectedOptions[0].text.replace(/\\s*\\([^)]*\\)/,''),desde:f.desde.value,hasta:f.hasta.value,vencimiento:f.vencimiento.value};
    var btn=\$('seq-guardar'); btn.disabled=true;
    Servinet.ajax('ajax/facturacion.php',datos).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo guardar'); return; }
      cerrarSeq(); Servinet.exito(r.mensaje,'Listo').then(function(){ location.reload(); });
    });
  }

  // ---- e-CF ----
  function cargarEcf(){
    Servinet.ajax('ajax/facturacion.php',{accion:'ecf_listar'}).then(function(r){ if(r&&r.ok) \$('ecf-tbody').innerHTML=r.datos.html; enlazarXml(); });
  }
  function cargarPendientes(){
    Servinet.ajax('ajax/facturacion.php',{accion:'ecf_pendientes'}).then(function(r){
      if(!r||!r.ok) return; var v=r.datos.ventas;
      \$('ecf-venta').innerHTML = v.length ? '<option value="">— Selecciona una venta —</option>'+v.map(function(x){ return '<option value="'+x.id+'">'+x.numero+' · '+x.ncf+' · '+(x.cliente_nombre||'Cliente')+' · '+Servinet.rd(x.total)+'</option>'; }).join('') : '<option value="">No hay ventas pendientes de e-CF</option>';
    });
  }
  function generarEcf(){
    var id=\$('ecf-venta').value; if(!id){ Servinet.error('Selecciona una venta.'); return; }
    var btn=\$('ecf-generar'); btn.disabled=true;
    Servinet.ajax('ajax/facturacion.php',{accion:'ecf_generar',venta_id:id}).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo generar'); return; }
      Servinet.exito('e-CF '+r.datos.encf+' generado.\\nTrack ID: '+r.datos.track_id,'e-CF generado');
      cargarEcf(); cargarPendientes();
    });
  }
  function enlazarXml(){
    \$('ecf-tbody').querySelectorAll('.ecf-xml').forEach(function(b){ b.addEventListener('click',function(){
      Servinet.ajax('ajax/facturacion.php',{accion:'ecf_xml',id:b.getAttribute('data-id')}).then(function(r){
        if(!r||!r.ok){ Servinet.error('Sin XML'); return; }
        var w=window.open('','_blank','width=620,height=700');
        w.document.write('<html><head><title>'+r.datos.encf+'</title></head><body style="margin:0;"><pre style="font-family:monospace;font-size:12px;padding:18px;white-space:pre-wrap;">'+(r.datos.xml||'').replace(/</g,'&lt;')+'</pre></body></html>'); w.document.close();
      });
    }); });
  }

  // ---- Reportes 606/607 ----
  function mesAnio(rep){ var m=document.querySelector('.rep-mes[data-rep="'+rep+'"]').value; var a=document.querySelector('.rep-anio[data-rep="'+rep+'"]').value; return {mes:m,anio:a}; }
  function generarRep(rep){
    var p=mesAnio(rep);
    Servinet.ajax('ajax/facturacion.php',{accion:'reporte_'+rep,mes:p.mes,anio:p.anio}).then(function(r){
      if(!r||!r.ok){ Servinet.error('No se pudo generar'); return; }
      \$('rep-titulo').textContent='Formato '+rep+' · '+p.anio+'-'+String(p.mes).padStart(2,'0');
      \$('rep-col2').textContent = rep==='606'?'Proveedor':'Cliente';
      \$('rep-resumen').textContent = r.datos.cantidad+' registros · ITBIS '+Servinet.rd(r.datos.totales.itbis)+' · Total '+Servinet.rd(r.datos.totales.total);
      \$('rep-tbody').innerHTML=r.datos.html;
    });
  }
  function exportarRep(rep,fmt){ var p=mesAnio(rep); window.location.href='ajax/facturacion.php?accion=exportar&reporte='+rep+'&formato='+fmt+'&mes='+p.mes+'&anio='+p.anio; }

  document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('.fac-tab').forEach(function(b){ b.addEventListener('click',function(){ tab(b.getAttribute('data-tab')); }); });
    var sn=\$('seq-nueva'); if(sn) sn.addEventListener('click', abrirSeq);
    \$('seq-guardar').addEventListener('click', guardarSeq);
    document.querySelectorAll('.seq-cerrar').forEach(function(b){ b.addEventListener('click', cerrarSeq); });
    \$('seq-modal').addEventListener('click', function(ev){ if(ev.target===\$('seq-modal')) cerrarSeq(); });
    \$('seq-tipo').addEventListener('change', function(){ \$('seq-pre').value=this.selectedOptions[0].getAttribute('data-pre'); });
    var eg=\$('ecf-generar'); if(eg) eg.addEventListener('click', generarEcf);
    document.querySelectorAll('.rep-generar').forEach(function(b){ b.addEventListener('click',function(){ generarRep(b.getAttribute('data-rep')); }); });
    document.querySelectorAll('.rep-exp').forEach(function(b){ b.addEventListener('click',function(){ exportarRep(b.getAttribute('data-rep'),b.getAttribute('data-fmt')); }); });
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
