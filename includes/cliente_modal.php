<?php
/**
 * =====================================================================
 *  SERVINET · includes/cliente_modal.php
 *  Modal "Nuevo Cliente" COMPARTIDO (5 pestañas: Generales, Crédito,
 *  Referencias, Empresa, Garante). Una sola fuente de verdad usada por
 *  clientes.php y reparaciones.php.
 *
 *  Cómo usarlo:
 *    1) Incluir UNA sola vez dentro del <body> de la página:
 *           require_once __DIR__ . '/includes/cliente_modal.php';
 *    2) Abrirlo desde JavaScript:
 *           ClienteModal.nuevo(function(cli){ ... });        // alta
 *           ClienteModal.editar(id, soloVer, function(cli){...}); // editar/ver
 *       El callback recibe { id, nombre, telefono } del cliente guardado.
 * =====================================================================
 */
if (!defined('SVN_CLIENTE_MODAL_INCLUIDO')) {
    define('SVN_CLIENTE_MODAL_INCLUIDO', true);

    // Estilos de input/label (propios del modal, no chocan con la página)
    $IN_CM = 'margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
    $LB_CM = 'font-size:11.5px;font-weight:700;color:var(--text2);';
?>

<!-- ============ MODAL CLIENTE COMPARTIDO (pestañas) ============ -->
<div id="cli-modal" style="display:none;position:fixed;inset:0;z-index:95;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:760px;max-width:100%;max-height:92vh;display:flex;flex-direction:column;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);">
            <div style="display:flex;align-items:center;gap:12px;"><div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;"><i class="bi bi-person-vcard"></i></div><div><div id="cli-modal-titulo" style="font-size:18px;font-weight:800;color:var(--text);">Ficha de Cliente</div><div style="font-size:12px;color:var(--text2);">Completa la información del cliente</div></div></div>
            <button type="button" class="cli-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button>
        </div>
        <!-- pestañas -->
        <div style="display:flex;gap:4px;padding:12px 22px 0;border-bottom:1px solid var(--border);overflow-x:auto;">
            <?php
            $tabs_cm = ['general'=>'Generales','credito'=>'Crédito','ref'=>'Referencias','empresa'=>'Empresa','garante'=>'Garante'];
            foreach ($tabs_cm as $k => $lbl):
                $activo = $k === 'general';
            ?>
            <button type="button" class="cli-tab" data-tab="<?= $k ?>" style="border:none;background:transparent;cursor:pointer;font-family:inherit;font-size:13px;font-weight:700;padding:9px 14px;border-radius:9px 9px 0 0;border-bottom:2px solid <?= $activo?'#0DCAA8':'transparent' ?>;color:<?= $activo?'#0DCAA8':'var(--text2)' ?>;"><?= $lbl ?></button>
            <?php endforeach; ?>
        </div>

        <form id="cli-form" style="padding:22px;overflow-y:auto;flex:1;">
            <input type="hidden" name="id" id="cli-id" value="">

            <!-- TAB GENERALES -->
            <div class="cli-panel" data-panel="general">
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                    <div><label style="<?= $LB_CM ?>">Código</label><input id="cli-codigo" readonly placeholder="(automático)" style="<?= $IN_CM ?>opacity:.7;"></div>
                    <div style="grid-column:span 2;"><label style="<?= $LB_CM ?>">Nombre / Razón social *</label><input name="nombre" required placeholder="Juan Martínez" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">RNC / Cédula</label><input name="rnc_cedula" placeholder="001-1234567-8" style="<?= $IN_CM ?>"></div>
                    <div style="grid-column:span 2;"><label style="<?= $LB_CM ?>">Dirección</label><input name="direccion" placeholder="Calle, número, sector" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Ciudad</label><input name="ciudad" placeholder="Santo Domingo" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Sector</label><input name="sector" placeholder="Naco" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Dueño / Representante</label><input name="dueno" placeholder="Nombre" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Teléfono</label><input name="telefono" placeholder="809-000-0000" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Extensión</label><input name="extension" placeholder="101" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Celular / WhatsApp</label><input name="celular" placeholder="829-000-0000" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Fax</label><input name="fax" placeholder="—" style="<?= $IN_CM ?>"></div>
                    <div style="grid-column:span 2;"><label style="<?= $LB_CM ?>">Email</label><input name="email" type="email" placeholder="cliente@correo.com" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Contacto</label><input name="contacto" placeholder="Persona de contacto" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Página web</label><input name="web" placeholder="www." style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Estatus</label><select name="estatus" style="<?= $IN_CM ?>cursor:pointer;"><option value="activo">Activo</option><option value="inactivo">Inactivo</option><option value="suspendido">Suspendido</option></select></div>
                    <div><label style="<?= $LB_CM ?>">Fecha de nacimiento</label><input name="fecha_nacimiento" type="date" style="<?= $IN_CM ?>"></div>
                </div>
            </div>

            <!-- TAB CRÉDITO -->
            <div class="cli-panel" data-panel="credito" style="display:none;">
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                    <div><label style="<?= $LB_CM ?>">Límite de crédito (RD$)</label><input name="limite_credito" type="number" step="0.01" placeholder="0.00" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Descuento máximo (%)</label><input name="descuento_max" type="number" step="0.01" placeholder="0" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Días de crédito</label><input name="dias_credito" type="number" min="0" placeholder="30" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Balance pendiente (RD$)</label><input name="balance" id="cli-balance" type="number" step="0.01" placeholder="0.00" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Débito (RD$)</label><input name="debito" id="cli-debito" type="number" step="0.01" placeholder="0.00" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Balance final (RD$)</label><input id="cli-balance-final" readonly placeholder="0.00" style="<?= $IN_CM ?>opacity:.8;"></div>
                </div>
                <div style="margin-top:16px;background:rgba(13,202,168,.07);border:1px solid rgba(13,202,168,.25);border-radius:12px;padding:13px 16px;font-size:12.5px;color:var(--text2);"><i class="bi bi-info-circle" style="color:#0DCAA8;"></i> El balance final se calcula automáticamente: balance pendiente + débito.</div>
            </div>

            <!-- TAB REFERENCIAS -->
            <div class="cli-panel" data-panel="ref" style="display:none;">
                <div style="display:flex;flex-direction:column;gap:18px;">
                    <div>
                        <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-person"></i> Referencia personal</div>
                        <div class="svn-modalgrid" style="display:grid;grid-template-columns:2fr 1fr;gap:13px;"><div><label style="<?= $LB_CM ?>">Nombre</label><input name="ref_per_nombre" style="<?= $IN_CM ?>"></div><div><label style="<?= $LB_CM ?>">Teléfono</label><input name="ref_per_tel" style="<?= $IN_CM ?>"></div></div>
                    </div>
                    <div>
                        <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-shop"></i> Referencia comercial</div>
                        <div class="svn-modalgrid" style="display:grid;grid-template-columns:2fr 1fr;gap:13px;"><div><label style="<?= $LB_CM ?>">Nombre</label><input name="ref_com_nombre" style="<?= $IN_CM ?>"></div><div><label style="<?= $LB_CM ?>">Teléfono</label><input name="ref_com_tel" style="<?= $IN_CM ?>"></div></div>
                    </div>
                    <div>
                        <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-bank"></i> Referencia bancaria</div>
                        <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;"><div><label style="<?= $LB_CM ?>">Entidad</label><input name="ref_ban_entidad" placeholder="Banco" style="<?= $IN_CM ?>"></div><div><label style="<?= $LB_CM ?>">Tipo de cuenta</label><select name="ref_ban_tipo" style="<?= $IN_CM ?>cursor:pointer;"><option value="">—</option><option>Ahorros</option><option>Corriente</option></select></div><div><label style="<?= $LB_CM ?>">Número de cuenta</label><input name="ref_ban_cuenta" style="<?= $IN_CM ?>"></div></div>
                    </div>
                </div>
            </div>

            <!-- TAB EMPRESA -->
            <div class="cli-panel" data-panel="empresa" style="display:none;">
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:13px;">
                    <div style="grid-column:span 2;"><label style="<?= $LB_CM ?>">Nombre de la empresa</label><input name="empresa" style="<?= $IN_CM ?>"></div>
                    <div style="grid-column:span 2;"><label style="<?= $LB_CM ?>">Dirección</label><input name="empresa_direccion" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Teléfono</label><input name="empresa_telefono" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Salario (RD$)</label><input name="salario" type="number" step="0.01" placeholder="0.00" style="<?= $IN_CM ?>"></div>
                    <div><label style="<?= $LB_CM ?>">Otros ingresos (RD$)</label><input name="otros_ingresos" type="number" step="0.01" placeholder="0.00" style="<?= $IN_CM ?>"></div>
                </div>
            </div>

            <!-- TAB GARANTE -->
            <div class="cli-panel" data-panel="garante" style="display:none;">
                <div style="display:flex;flex-direction:column;gap:18px;">
                    <div>
                        <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-person-badge"></i> Datos del garante</div>
                        <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                            <div style="grid-column:span 2;"><label style="<?= $LB_CM ?>">Nombre</label><input name="gar_nombre" style="<?= $IN_CM ?>"></div>
                            <div><label style="<?= $LB_CM ?>">Ocupación</label><input name="gar_ocupacion" style="<?= $IN_CM ?>"></div>
                            <div style="grid-column:span 2;"><label style="<?= $LB_CM ?>">Dirección</label><input name="gar_direccion" style="<?= $IN_CM ?>"></div>
                            <div><label style="<?= $LB_CM ?>">Teléfono</label><input name="gar_telefono" style="<?= $IN_CM ?>"></div>
                            <div><label style="<?= $LB_CM ?>">Celular</label><input name="gar_celular" style="<?= $IN_CM ?>"></div>
                            <div><label style="<?= $LB_CM ?>">Email</label><input name="gar_email" style="<?= $IN_CM ?>"></div>
                            <div><label style="<?= $LB_CM ?>">Empresa</label><input name="gar_empresa" style="<?= $IN_CM ?>"></div>
                            <div><label style="<?= $LB_CM ?>">Tel. empresa</label><input name="gar_empresa_tel" style="<?= $IN_CM ?>"></div>
                            <div style="grid-column:span 3;"><label style="<?= $LB_CM ?>">Dirección de la empresa</label><input name="gar_empresa_dir" style="<?= $IN_CM ?>"></div>
                            <div><label style="<?= $LB_CM ?>">Salario (RD$)</label><input name="gar_salario" type="number" step="0.01" placeholder="0.00" style="<?= $IN_CM ?>"></div>
                            <div><label style="<?= $LB_CM ?>">Otros ingresos (RD$)</label><input name="gar_otros" type="number" step="0.01" placeholder="0.00" style="<?= $IN_CM ?>"></div>
                        </div>
                    </div>
                    <div>
                        <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-list-check"></i> Referencias del garante</div>
                        <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;"><div><label style="<?= $LB_CM ?>">Personal</label><input name="gar_ref_per" style="<?= $IN_CM ?>"></div><div><label style="<?= $LB_CM ?>">Comercial</label><input name="gar_ref_com" style="<?= $IN_CM ?>"></div><div><label style="<?= $LB_CM ?>">Financiera</label><input name="gar_ref_fin" style="<?= $IN_CM ?>"></div></div>
                    </div>
                </div>
            </div>
        </form>

        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);">
            <button type="button" class="cli-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button>
            <button type="button" id="cli-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Guardar Cliente</button>
        </div>
    </div>
</div>

<script>
/* ===================================================================
 *  ClienteModal — controlador del modal compartido de clientes.
 *  Métodos públicos:
 *    ClienteModal.nuevo(onGuardado)            → abre en blanco (alta)
 *    ClienteModal.editar(id, soloVer, onGuardado)
 *  onGuardado recibe { id, nombre, telefono } tras guardar con éxito.
 * =================================================================== */
window.ClienteModal = (function(){
  var onGuardado = null;
  function $(id){ return document.getElementById(id); }
  function form(){ return $('cli-form'); }
  function val(name,v){ var f=form(); if(f.elements[name]!==undefined) f.elements[name].value=(v==null?'':v); }

  function activarTab(tab){
    document.querySelectorAll('.cli-tab').forEach(function(t){ var on=t.getAttribute('data-tab')===tab; t.style.color=on?'#0DCAA8':'var(--text2)'; t.style.borderBottom='2px solid '+(on?'#0DCAA8':'transparent'); });
    document.querySelectorAll('.cli-panel').forEach(function(p){ p.style.display = p.getAttribute('data-panel')===tab?'':'none'; });
  }
  function balanceFinal(){
    var f=form(); var b=parseFloat(f.elements['balance'].value)||0, de=parseFloat(f.elements['debito'].value)||0;
    $('cli-balance-final').value=(b+de).toFixed(2);
  }
  function abrir(){ $('cli-modal').style.display='flex'; activarTab('general'); }
  function cerrar(){ $('cli-modal').style.display='none'; onGuardado=null; }
  function habilitar(si){ Array.prototype.forEach.call(form().elements, function(el){ el.disabled=!si; }); }

  function nuevo(cb){
    onGuardado = cb || null;
    form().reset(); $('cli-id').value=''; $('cli-codigo').value='';
    $('cli-modal-titulo').textContent='Nuevo Cliente';
    $('cli-balance-final').value='0.00';
    habilitar(true); $('cli-guardar').style.display='';
    abrir();
  }

  function editar(id, soloVer, cb){
    onGuardado = cb || null;
    Servinet.ajax('ajax/clientes.php', { accion:'obtener', id:id }).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se encontró'); return; }
      var c=r.datos; form().reset();
      $('cli-id').value=c.id;
      $('cli-codigo').value=c.codigo||'';
      ['nombre','rnc_cedula','direccion','ciudad','sector','dueno','telefono','extension','celular','fax','email','contacto','web','estatus','fecha_nacimiento','limite_credito','descuento_max','dias_credito','balance','debito','empresa','empresa_direccion','empresa_telefono','salario','otros_ingresos'].forEach(function(k){ val(k, c[k]); });
      var rf=c.referencias||{};
      if(rf.personal){ val('ref_per_nombre', rf.personal.nombre); val('ref_per_tel', rf.personal.telefono); }
      if(rf.comercial){ val('ref_com_nombre', rf.comercial.nombre); val('ref_com_tel', rf.comercial.telefono); }
      if(rf.bancaria){ val('ref_ban_entidad', rf.bancaria.entidad); val('ref_ban_tipo', rf.bancaria.tipo_cuenta); val('ref_ban_cuenta', rf.bancaria.numero_cuenta); }
      var g=c.garante;
      if(g){ val('gar_nombre',g.nombre); val('gar_ocupacion',g.ocupacion); val('gar_direccion',g.direccion); val('gar_telefono',g.telefono); val('gar_celular',g.celular); val('gar_email',g.email); val('gar_empresa',g.empresa); val('gar_empresa_tel',g.empresa_telefono); val('gar_empresa_dir',g.empresa_direccion); val('gar_salario',g.salario); val('gar_otros',g.otros_ingresos); val('gar_ref_per',g.ref_personal); val('gar_ref_com',g.ref_comercial); val('gar_ref_fin',g.ref_financiera); }
      balanceFinal();
      $('cli-modal-titulo').textContent = soloVer?'Detalle del Cliente':'Editar Cliente';
      habilitar(!soloVer); $('cli-guardar').style.display=soloVer?'none':'';
      abrir();
    });
  }

  function guardar(){
    var f=form();
    if(!f.elements['nombre'].value.trim()){ activarTab('general'); Servinet.error('El nombre es obligatorio.'); return; }
    var datos={accion:'guardar'};
    Array.prototype.forEach.call(f.elements, function(el){ if(el.name) datos[el.name]=el.value; });
    var btn=$('cli-guardar'); btn.disabled=true;
    Servinet.ajax('ajax/clientes.php', datos).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo guardar'); return; }
      var info={ id:(r.datos&&r.datos.id)||0, nombre:f.elements['nombre'].value.trim(), telefono:(f.elements['telefono'].value||f.elements['celular'].value||'').trim() };
      var cb=onGuardado;
      cerrar(); Servinet.toast(r.mensaje);
      if(cb) cb(info);
    });
  }

  document.addEventListener('DOMContentLoaded', function(){
    $('cli-guardar').addEventListener('click', guardar);
    document.querySelectorAll('.cli-cerrar').forEach(function(b){ b.addEventListener('click', cerrar); });
    $('cli-modal').addEventListener('click', function(ev){ if(ev.target===$('cli-modal')) cerrar(); });
    document.querySelectorAll('.cli-tab').forEach(function(t){ t.addEventListener('click', function(){ activarTab(t.getAttribute('data-tab')); }); });
    var f=form();
    if(f.elements['balance']) f.elements['balance'].addEventListener('input', balanceFinal);
    if(f.elements['debito'])  f.elements['debito'].addEventListener('input', balanceFinal);
  });

  return { nuevo:nuevo, editar:editar };
})();
</script>
<?php } // fin guard SVN_CLIENTE_MODAL_INCLUIDO ?>
