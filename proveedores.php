<?php
/**
 * =====================================================================
 *  SERVINET · proveedores.php
 *  Maestro de Proveedores — copia EXACTA de proveedores.html, 100%
 *  funcional: CRUD real, búsqueda, filtro por estatus, paginación,
 *  exportación a Excel (CSV) y KPIs leídos de la base de datos.
 * =====================================================================
 */
define('SVN_PROVEEDORES_INCLUDE', true);
require_once __DIR__ . '/ajax/proveedores.php';

$titulo_pagina = 'Proveedores';
$modulo_actual = 'proveedores';

// Datos iniciales (primera página)
$K = prov_kpis();
list($filas, $total) = prov_listar('', 'Todos', 1, 10);
$paginas = max(1, (int) ceil($total / 10));
$rangeText = $total ? 'Mostrando 1–' . min(10, $total) . " de $total proveedores" : 'Sin resultados';

$puedeCrear   = puede('proveedores', 'crear');
$puedeEditar  = puede('proveedores', 'editar');
$puedeEliminar= puede('proveedores', 'eliminar');

require_once __DIR__ . '/includes/header.php';
?>

<!-- encabezado + acciones -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Proveedores</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Proveedores</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Suplidores y cuentas por pagar</p>
    </div>
    <div style="display:flex;gap:9px;flex-wrap:wrap;">
        <button type="button" id="prov-excel" style="display:inline-flex;align-items:center;gap:7px;background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:10px 14px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-file-earmark-spreadsheet" style="color:#10B981;"></i>Excel</button>
        <?php if ($puedeCrear): ?>
        <button type="button" id="prov-nuevo" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:10px 16px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-plus-lg"></i>Nuevo Proveedor</button>
        <?php endif; ?>
    </div>
</div>

<!-- KPIs -->
<div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#3B82F6,#60A5FA);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(59,130,246,.3);"><i class="bi bi-truck"></i></div>
        <div style="flex:1;"><div id="kpi-prov-total" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['total']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Total Proveedores</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(13,202,168,.3);"><i class="bi bi-check-circle-fill"></i></div>
        <div style="flex:1;"><div id="kpi-prov-activos" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['activos']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Activos</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#F59E0B,#FBBF24);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(245,158,11,.3);"><i class="bi bi-arrow-up-circle-fill"></i></div>
        <div style="flex:1;"><div id="kpi-prov-balance" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['balance'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Balance por Pagar</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(139,92,246,.3);"><i class="bi bi-cart-check-fill"></i></div>
        <div style="flex:1;"><div id="kpi-prov-compras" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['compras'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Compras del Mes</div></div>
    </div>
</div>

<!-- filtros -->
<div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <div style="display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:10px 14px;flex:1;min-width:220px;">
        <i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i>
        <input type="text" id="prov-buscar" placeholder="Buscar por nombre, RNC o contacto…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);" />
    </div>
    <select id="prov-estatus" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;">
        <option value="Todos">Todos los estatus</option>
        <option value="Activo">Activo</option>
        <option value="Inactivo">Inactivo</option>
    </select>
</div>

<!-- tabla -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:980px;">
            <thead>
                <tr style="background:var(--bg);">
                    <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Código</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Nombre</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">RNC</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Contacto</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Teléfono</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Email</th>
                    <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Balance</th>
                    <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Estatus</th>
                    <th style="padding:13px 16px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Acciones</th>
                </tr>
            </thead>
            <tbody id="prov-tbody"><?= prov_render_filas($filas) ?></tbody>
        </table>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:14px 18px;border-top:1px solid var(--border);">
        <div id="prov-rango" style="font-size:12.5px;color:var(--text2);font-weight:600;"><?= e($rangeText) ?></div>
        <div id="prov-paginacion" style="display:flex;align-items:center;gap:6px;"></div>
    </div>
</div>

<!-- ============ MODAL Nuevo/Editar Proveedor ============ -->
<div id="prov-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:680px;max-width:100%;max-height:92vh;display:flex;flex-direction:column;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);">
            <h3 id="prov-modal-titulo" style="margin:0;font-size:17px;font-weight:800;color:var(--text);">Nuevo Proveedor</h3>
            <button type="button" class="prov-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="prov-form" style="padding:20px 22px;overflow-y:auto;">
            <input type="hidden" name="id" id="prov-id" value="">
            <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                <div style="grid-column:span 2;"><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Nombre / Razón social *</label><input name="nombre" required placeholder="Distribuidora Electrónica del Este SRL" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;"></div>
                <div><label style="font-size:11.5px;font-weight:700;color:var(--text2);">RNC</label><input name="rnc" placeholder="1-31-54321-9" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;"></div>
                <div><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Contacto</label><input name="contacto" placeholder="Nombre del contacto" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;"></div>
                <div><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Teléfono</label><input name="telefono" placeholder="809-000-0000" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;"></div>
                <div><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Celular</label><input name="celular" placeholder="829-000-0000" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;"></div>
                <div><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Email</label><input name="email" type="email" placeholder="ventas@proveedor.com.do" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;"></div>
                <div style="grid-column:span 2;"><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Dirección</label><input name="direccion" placeholder="Calle, sector" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;"></div>
                <div><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Ciudad</label><input name="ciudad" placeholder="Santo Domingo" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;"></div>
                <div><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Días de crédito</label><input name="dias_credito" type="number" min="0" placeholder="30" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;"></div>
                <div><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Balance pendiente (RD$)</label><input name="balance" type="number" step="0.01" placeholder="0.00" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;"></div>
                <div><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Estatus</label><select name="estatus" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;cursor:pointer;"><option value="activo">Activo</option><option value="inactivo">Inactivo</option></select></div>
                <div style="grid-column:span 3;"><label style="font-size:11.5px;font-weight:700;color:var(--text2);">Observaciones</label><textarea name="observaciones" rows="2" placeholder="Notas del proveedor…" style="margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;resize:vertical;"></textarea></div>
            </div>
        </form>
        <div style="display:flex;justify-content:flex-end;gap:10px;padding:16px 22px;border-top:1px solid var(--border);">
            <button type="button" class="prov-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button>
            <button type="button" id="prov-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Guardar Proveedor</button>
        </div>
    </div>
</div>

<?php
$cfg = json_encode([
    'puedeEditar'   => $puedeEditar,
    'puedeEliminar' => $puedeEliminar,
    'paginas'       => $paginas,
], JSON_UNESCAPED_UNICODE);

$scripts_extra = <<<HTML
<script>
(function(){
  var CFG = {$cfg};
  var estado = { q:'', estatus:'Todos', pagina:1, paginas: CFG.paginas };
  var tbody = document.getElementById('prov-tbody');
  var modal = document.getElementById('prov-modal');
  var form  = document.getElementById('prov-form');

  function cargar(){
    Servinet.ajax('ajax/proveedores.php', { accion:'listar', q:estado.q, estatus:estado.estatus, pagina:estado.pagina }).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'Error al listar'); return; }
      var d=r.datos;
      tbody.innerHTML = d.html;
      document.getElementById('kpi-prov-total').textContent   = Number(d.kpis.total).toLocaleString();
      document.getElementById('kpi-prov-activos').textContent = Number(d.kpis.activos).toLocaleString();
      document.getElementById('kpi-prov-balance').textContent = Servinet.rd(d.kpis.balance);
      document.getElementById('kpi-prov-compras').textContent = Servinet.rd(d.kpis.compras);
      document.getElementById('prov-rango').textContent = d.rangeText;
      estado.pagina = d.pagina; estado.paginas = d.paginas;
      pintarPaginacion();
      enlazarFilas();
    });
  }

  function pintarPaginacion(){
    var cont = document.getElementById('prov-paginacion');
    var html = '';
    var btn = function(label,pg,disabled,activo){
      return '<button type="button" '+(disabled?'disabled':'')+' data-pg="'+pg+'" style="min-width:32px;height:32px;padding:0 8px;border-radius:9px;cursor:'+(disabled?'default':'pointer')+';font-weight:700;font-size:13px;border:1px solid '+(activo?'#0DCAA8':'var(--border)')+';background:'+(activo?'linear-gradient(135deg,#0DCAA8,#00B894)':'var(--surface)')+';color:'+(activo?'#fff':'var(--text)')+';opacity:'+(disabled?'.5':'1')+';">'+label+'</button>';
    };
    html += btn('<i class="bi bi-chevron-left"></i>', estado.pagina-1, estado.pagina<=1, false);
    for(var p=1;p<=estado.paginas;p++){ if(estado.paginas>7 && p>2 && p<estado.paginas-1 && Math.abs(p-estado.pagina)>1){ if(p===3) html+='<span style="color:var(--text2);padding:0 4px;">…</span>'; continue; } html += btn(p, p, false, p===estado.pagina); }
    html += btn('<i class="bi bi-chevron-right"></i>', estado.pagina+1, estado.pagina>=estado.paginas, false);
    cont.innerHTML = html;
    cont.querySelectorAll('button[data-pg]').forEach(function(b){
      b.addEventListener('click', function(){ var pg=parseInt(b.getAttribute('data-pg')); if(pg>=1&&pg<=estado.paginas){ estado.pagina=pg; cargar(); } });
    });
  }

  function enlazarFilas(){
    tbody.querySelectorAll('.prov-editar, .prov-ver').forEach(function(b){
      b.addEventListener('click', function(){ abrirEditar(b.getAttribute('data-id'), b.classList.contains('prov-ver')); });
    });
    tbody.querySelectorAll('.prov-eliminar').forEach(function(b){
      b.addEventListener('click', function(){ eliminar(b.getAttribute('data-id'), b.getAttribute('data-nombre')); });
    });
  }

  function abrirModal(){ modal.style.display='flex'; }
  function cerrarModal(){ modal.style.display='none'; }

  function nuevo(){
    form.reset();
    document.getElementById('prov-id').value='';
    document.getElementById('prov-modal-titulo').textContent='Nuevo Proveedor';
    document.getElementById('prov-guardar').style.display='';
    habilitar(true);
    abrirModal();
  }

  function habilitar(si){
    Array.prototype.forEach.call(form.elements, function(el){ el.disabled = !si; });
  }

  function abrirEditar(id, soloVer){
    Servinet.ajax('ajax/proveedores.php', { accion:'obtener', id:id }).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se encontró'); return; }
      var p=r.datos;
      form.reset();
      document.getElementById('prov-id').value=p.id;
      form.nombre.value=p.nombre||''; form.rnc.value=p.rnc||''; form.contacto.value=p.contacto||'';
      form.telefono.value=p.telefono||''; form.celular.value=p.celular||''; form.email.value=p.email||'';
      form.direccion.value=p.direccion||''; form.ciudad.value=p.ciudad||''; form.dias_credito.value=p.dias_credito||0;
      form.balance.value=p.balance||0; form.estatus.value=p.estatus||'activo'; form.observaciones.value=p.observaciones||'';
      document.getElementById('prov-modal-titulo').textContent = soloVer ? 'Detalle del Proveedor' : 'Editar Proveedor';
      habilitar(!soloVer);
      document.getElementById('prov-guardar').style.display = soloVer ? 'none' : '';
      abrirModal();
    });
  }

  function guardar(){
    if(!form.nombre.value.trim()){ Servinet.error('El nombre es obligatorio.'); return; }
    var datos={accion:'guardar'};
    Array.prototype.forEach.call(form.elements, function(el){ if(el.name) datos[el.name]=el.value; });
    var btn=document.getElementById('prov-guardar'); btn.disabled=true;
    Servinet.ajax('ajax/proveedores.php', datos).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo guardar'); return; }
      cerrarModal(); Servinet.toast(r.mensaje); cargar();
    });
  }

  function eliminar(id, nombre){
    Servinet.confirmar('Se eliminará el proveedor "'+nombre+'". Esta acción no se puede deshacer.', '¿Eliminar proveedor?').then(function(ok){
      if(!ok) return;
      Servinet.ajax('ajax/proveedores.php', { accion:'eliminar', id:id }).then(function(r){
        if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo eliminar'); return; }
        Servinet.toast(r.mensaje); cargar();
      });
    });
  }

  // Eventos
  document.addEventListener('DOMContentLoaded', function(){
    var nuevoBtn=document.getElementById('prov-nuevo'); if(nuevoBtn) nuevoBtn.addEventListener('click', nuevo);
    document.getElementById('prov-guardar').addEventListener('click', guardar);
    document.querySelectorAll('.prov-cerrar').forEach(function(b){ b.addEventListener('click', cerrarModal); });
    modal.addEventListener('click', function(ev){ if(ev.target===modal) cerrarModal(); });

    var t=null, buscar=document.getElementById('prov-buscar');
    buscar.addEventListener('input', function(){ clearTimeout(t); t=setTimeout(function(){ estado.q=buscar.value.trim(); estado.pagina=1; cargar(); }, 350); });
    document.getElementById('prov-estatus').addEventListener('change', function(e){ estado.estatus=e.target.value; estado.pagina=1; cargar(); });

    document.getElementById('prov-excel').addEventListener('click', function(){
      var url='ajax/proveedores.php?accion=exportar&q='+encodeURIComponent(estado.q)+'&estatus='+encodeURIComponent(estado.estatus);
      window.location.href=url;
    });

    pintarPaginacion();
    enlazarFilas();
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
