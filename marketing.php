<?php
/**
 * =====================================================================
 *  SERVINET · marketing.php
 *  Marketing — copia EXACTA de marketing.html, 100% funcional:
 *  campañas (WhatsApp/Email/SMS/Redes) con segmentación de clientes y
 *  cupones de descuento, guardados en la base de datos.
 * =====================================================================
 */
define('SVN_MARKETING_INCLUDE', true);
require_once __DIR__ . '/ajax/marketing.php';

$titulo_pagina = 'Marketing';
$modulo_actual = 'marketing';

$K = mkt_kpis();
$CAMPS = db_todo("SELECT * FROM campanas ORDER BY id DESC");
$CUPS  = db_todo("SELECT * FROM cupones ORDER BY id DESC");

$puedeCrear = puede('marketing', 'crear');

require_once __DIR__ . '/includes/header.php';
$IN='margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
$LB='font-size:11.5px;font-weight:700;color:var(--text2);';
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Marketing</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Marketing</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Campañas y promociones a clientes</p>
    </div>
</div>

<!-- KPIs -->
<div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-megaphone-fill"></i></div><div style="flex:1;"><div id="kpi-mkt-campanas" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['campanas']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Campañas</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#10B981,#34D399);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-send-check-fill"></i></div><div style="flex:1;"><div id="kpi-mkt-enviadas" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['enviadas']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Enviadas</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-ticket-perforated-fill"></i></div><div style="flex:1;"><div id="kpi-mkt-cupones" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['cupones']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Cupones Activos</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#3B82F6,#60A5FA);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;"><i class="bi bi-people-fill"></i></div><div style="flex:1;"><div id="kpi-mkt-alcance" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['alcance']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Clientes Alcanzables</div></div></div>
</div>

<!-- Campañas -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <h3 style="margin:0;font-size:15.5px;font-weight:800;color:var(--text);">Campañas</h3>
        <?php if ($puedeCrear): ?><button type="button" id="cmp-nueva" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:9px 14px;border-radius:10px;cursor:pointer;font-family:inherit;"><i class="bi bi-plus-lg"></i>Nueva Campaña</button><?php endif; ?>
    </div>
    <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:760px;"><thead><tr style="background:var(--bg);">
        <th style="padding:12px 18px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Nombre</th>
        <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Canal</th>
        <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Segmento</th>
        <th style="padding:12px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Estado</th>
        <th style="padding:12px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Alcance</th>
        <th style="padding:12px 18px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Acciones</th>
    </tr></thead><tbody id="cmp-tbody"><?= mkt_campanas_render($CAMPS) ?></tbody></table></div>
</div>

<!-- Cupones -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <h3 style="margin:0;font-size:15.5px;font-weight:800;color:var(--text);">Cupones</h3>
        <?php if ($puedeCrear): ?><button type="button" id="cup-nuevo" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:9px 14px;border-radius:10px;cursor:pointer;font-family:inherit;"><i class="bi bi-plus-lg"></i>Nuevo Cupón</button><?php endif; ?>
    </div>
    <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:760px;"><thead><tr style="background:var(--bg);">
        <th style="padding:12px 18px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Código</th>
        <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Descripción</th>
        <th style="padding:12px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Descuento</th>
        <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Vigencia</th>
        <th style="padding:12px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Usos</th>
        <th style="padding:12px 18px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Estado</th>
    </tr></thead><tbody id="cup-tbody"><?= mkt_cupones_render($CUPS) ?></tbody></table></div>
</div>

<!-- ============ MODAL Campaña ============ -->
<div id="cmp-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:560px;max-width:100%;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);"><h3 id="cmp-titulo" style="margin:0;font-size:17px;font-weight:800;color:var(--text);">Nueva Campaña</h3><button type="button" class="cmp-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button></div>
        <form id="cmp-form" style="padding:22px;display:flex;flex-direction:column;gap:13px;">
            <input type="hidden" name="id" id="cmp-id">
            <div><label style="<?= $LB ?>">Nombre *</label><input name="nombre" required placeholder="Ej: Promo Día del Padre" style="<?= $IN ?>"></div>
            <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:13px;">
                <div><label style="<?= $LB ?>">Canal</label><select name="canal" id="cmp-canal" style="<?= $IN ?>cursor:pointer;"><option>WhatsApp</option><option>Email</option><option>SMS</option><option>Redes</option></select></div>
                <div><label style="<?= $LB ?>">Segmento</label><select name="segmento" id="cmp-seg" style="<?= $IN ?>cursor:pointer;"><option>Todos</option><option>Con deuda</option><option>Frecuentes</option><option>Inactivos</option></select></div>
                <div><label style="<?= $LB ?>">Fecha de envío</label><input name="fecha_envio" type="date" style="<?= $IN ?>"></div>
                <div><label style="<?= $LB ?>">Estado</label><select name="estado" style="<?= $IN ?>cursor:pointer;"><option>Borrador</option><option>Programada</option><option>Enviada</option></select></div>
            </div>
            <div><label style="<?= $LB ?>">Mensaje</label><textarea name="mensaje" rows="3" placeholder="Texto de la campaña…" style="<?= $IN ?>resize:vertical;"></textarea></div>
            <div id="cmp-alcance-info" style="font-size:11.5px;color:var(--text2);background:rgba(13,202,168,.07);border:1px solid rgba(13,202,168,.25);border-radius:10px;padding:9px 12px;"><i class="bi bi-people" style="color:#0DCAA8;"></i> Este segmento alcanza aproximadamente <b id="cmp-alcance-num">—</b> clientes.</div>
        </form>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);"><button type="button" class="cmp-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button><button type="button" id="cmp-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;">Guardar Campaña</button></div>
    </div>
</div>

<!-- ============ MODAL Cupón ============ -->
<div id="cup-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:520px;max-width:100%;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);"><h3 id="cup-titulo" style="margin:0;font-size:17px;font-weight:800;color:var(--text);">Nuevo Cupón</h3><button type="button" class="cup-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button></div>
        <form id="cup-form" style="padding:22px;"><input type="hidden" name="id" id="cup-id"><div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:13px;">
            <div><label style="<?= $LB ?>">Código *</label><input name="codigo" required placeholder="PROMO15" style="<?= $IN ?>text-transform:uppercase;"></div>
            <div><label style="<?= $LB ?>">Tipo</label><select name="es_porcentaje" style="<?= $IN ?>cursor:pointer;"><option value="1">Porcentaje (%)</option><option value="0">Monto fijo (RD$)</option></select></div>
            <div style="grid-column:span 2;"><label style="<?= $LB ?>">Descripción</label><input name="descripcion" placeholder="15% de descuento en accesorios" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Descuento</label><input name="descuento" type="number" step="0.01" placeholder="15" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Usos máximos (0=ilimitado)</label><input name="usos_max" type="number" min="0" placeholder="0" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Vigencia desde</label><input name="vigencia_inicio" type="date" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Vigencia hasta</label><input name="vigencia_fin" type="date" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Estado</label><select name="estado" style="<?= $IN ?>cursor:pointer;"><option value="activo">Activo</option><option value="inactivo">Inactivo</option></select></div>
        </div></form>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);"><button type="button" class="cup-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button><button type="button" id="cup-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;">Guardar Cupón</button></div>
    </div>
</div>

<?php
$alcances = json_encode(['Todos'=>mkt_alcance('Todos'),'Con deuda'=>mkt_alcance('Con deuda'),'Frecuentes'=>mkt_alcance('Frecuentes'),'Inactivos'=>mkt_alcance('Inactivos')]);
$scripts_extra = <<<HTML
<script>
(function(){
  const ALC={$alcances};
  const \$=function(id){return document.getElementById(id);};
  const cmpModal=\$('cmp-modal'), cmpForm=\$('cmp-form'), cupModal=\$('cup-modal'), cupForm=\$('cup-form');
  function setT(id,v){ var el=\$(id); if(el) el.textContent=v; }
  function val(f,n,v){ if(f.elements[n]!==undefined) f.elements[n].value=(v==null?'':v); }

  function recargar(){
    Servinet.ajax('ajax/marketing.php',{accion:'listar_campanas'}).then(function(r){ if(r&&r.ok){ \$('cmp-tbody').innerHTML=r.datos.html; var k=r.datos.kpis; setT('kpi-mkt-campanas',k.campanas); setT('kpi-mkt-enviadas',k.enviadas); setT('kpi-mkt-cupones',k.cupones); setT('kpi-mkt-alcance',Number(k.alcance).toLocaleString()); enlazarCmp(); } });
    Servinet.ajax('ajax/marketing.php',{accion:'listar_cupones'}).then(function(r){ if(r&&r.ok){ \$('cup-tbody').innerHTML=r.datos.html; enlazarCup(); } });
  }
  function enlazarCmp(){
    \$('cmp-tbody').querySelectorAll('.cmp-editar').forEach(function(b){ b.addEventListener('click',function(){ editarCmp(b.getAttribute('data-id')); }); });
    \$('cmp-tbody').querySelectorAll('.cmp-enviar').forEach(function(b){ b.addEventListener('click',function(){ enviarCmp(b.getAttribute('data-id'),b.getAttribute('data-n')); }); });
    \$('cmp-tbody').querySelectorAll('.cmp-eliminar').forEach(function(b){ b.addEventListener('click',function(){ elimCmp(b.getAttribute('data-id'),b.getAttribute('data-n')); }); });
  }
  function enlazarCup(){
    \$('cup-tbody').querySelectorAll('.cup-editar').forEach(function(b){ b.addEventListener('click',function(){ editarCup(b.getAttribute('data-id')); }); });
    \$('cup-tbody').querySelectorAll('.cup-eliminar').forEach(function(b){ b.addEventListener('click',function(){ elimCup(b.getAttribute('data-id'),b.getAttribute('data-n')); }); });
  }

  // --- Campañas ---
  function alc(){ setT('cmp-alcance-num', Number(ALC[\$('cmp-seg').value]||0).toLocaleString()); }
  function nuevaCmp(){ cmpForm.reset(); \$('cmp-id').value=''; \$('cmp-titulo').textContent='Nueva Campaña'; alc(); cmpModal.style.display='flex'; }
  function editarCmp(id){ Servinet.ajax('ajax/marketing.php',{accion:'obtener_campana',id:id}).then(function(r){ if(!r||!r.ok){Servinet.error('No encontrada');return;} var c=r.datos; cmpForm.reset(); \$('cmp-id').value=c.id; ['nombre','canal','segmento','mensaje','estado'].forEach(function(k){ val(cmpForm,k,c[k]); }); val(cmpForm,'fecha_envio',(c.fecha_envio||'').slice(0,10)); \$('cmp-titulo').textContent='Editar Campaña'; alc(); cmpModal.style.display='flex'; }); }
  function guardarCmp(){ if(!cmpForm.nombre.value.trim()){Servinet.error('El nombre es obligatorio.');return;} var d={accion:'guardar_campana'}; Array.prototype.forEach.call(cmpForm.elements,function(el){ if(el.name) d[el.name]=el.value; }); var b=\$('cmp-guardar'); b.disabled=true; Servinet.ajax('ajax/marketing.php',d).then(function(r){ b.disabled=false; if(!r||!r.ok){Servinet.error((r&&r.mensaje)||'Error');return;} cmpModal.style.display='none'; Servinet.toast(r.mensaje); recargar(); }); }
  function enviarCmp(id,n){ Servinet.confirmar('Se marcará la campaña "'+n+'" como enviada.','¿Enviar campaña?').then(function(ok){ if(!ok)return; Servinet.ajax('ajax/marketing.php',{accion:'enviar_campana',id:id}).then(function(r){ if(!r||!r.ok){Servinet.error('Error');return;} Servinet.exito(r.mensaje,'Enviada'); recargar(); }); }); }
  function elimCmp(id,n){ Servinet.confirmar('Se eliminará la campaña "'+n+'".','¿Eliminar?').then(function(ok){ if(!ok)return; Servinet.ajax('ajax/marketing.php',{accion:'eliminar_campana',id:id}).then(function(r){ if(!r||!r.ok){Servinet.error('Error');return;} Servinet.toast(r.mensaje); recargar(); }); }); }

  // --- Cupones ---
  function nuevoCup(){ cupForm.reset(); \$('cup-id').value=''; \$('cup-titulo').textContent='Nuevo Cupón'; cupModal.style.display='flex'; }
  function editarCup(id){ Servinet.ajax('ajax/marketing.php',{accion:'obtener_cupon',id:id}).then(function(r){ if(!r||!r.ok){Servinet.error('No encontrado');return;} var c=r.datos; cupForm.reset(); \$('cup-id').value=c.id; ['codigo','descripcion','descuento','usos_max','estado'].forEach(function(k){ val(cupForm,k,c[k]); }); val(cupForm,'es_porcentaje',String(c.es_porcentaje)); val(cupForm,'vigencia_inicio',(c.vigencia_inicio||'').slice(0,10)); val(cupForm,'vigencia_fin',(c.vigencia_fin||'').slice(0,10)); \$('cup-titulo').textContent='Editar Cupón'; cupModal.style.display='flex'; }); }
  function guardarCup(){ if(!cupForm.codigo.value.trim()){Servinet.error('El código es obligatorio.');return;} var d={accion:'guardar_cupon'}; Array.prototype.forEach.call(cupForm.elements,function(el){ if(el.name) d[el.name]=el.value; }); var b=\$('cup-guardar'); b.disabled=true; Servinet.ajax('ajax/marketing.php',d).then(function(r){ b.disabled=false; if(!r||!r.ok){Servinet.error((r&&r.mensaje)||'Error');return;} cupModal.style.display='none'; Servinet.toast(r.mensaje); recargar(); }); }
  function elimCup(id,n){ Servinet.confirmar('Se eliminará el cupón "'+n+'".','¿Eliminar?').then(function(ok){ if(!ok)return; Servinet.ajax('ajax/marketing.php',{accion:'eliminar_cupon',id:id}).then(function(r){ if(!r||!r.ok){Servinet.error('Error');return;} Servinet.toast(r.mensaje); recargar(); }); }); }

  document.addEventListener('DOMContentLoaded', function(){
    var a=\$('cmp-nueva'); if(a) a.addEventListener('click', nuevaCmp);
    var b=\$('cup-nuevo'); if(b) b.addEventListener('click', nuevoCup);
    \$('cmp-guardar').addEventListener('click', guardarCmp); \$('cup-guardar').addEventListener('click', guardarCup);
    \$('cmp-seg').addEventListener('change', alc);
    document.querySelectorAll('.cmp-cerrar').forEach(function(x){ x.addEventListener('click',function(){ cmpModal.style.display='none'; }); });
    document.querySelectorAll('.cup-cerrar').forEach(function(x){ x.addEventListener('click',function(){ cupModal.style.display='none'; }); });
    cmpModal.addEventListener('click',function(ev){ if(ev.target===cmpModal) cmpModal.style.display='none'; });
    cupModal.addEventListener('click',function(ev){ if(ev.target===cupModal) cupModal.style.display='none'; });
    enlazarCmp(); enlazarCup();
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
