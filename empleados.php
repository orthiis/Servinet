<?php
/**
 * =====================================================================
 *  SERVINET · empleados.php
 *  Empleados — copia EXACTA de empleados.html, 100% funcional:
 *  CRUD con secciones (personal, laboral, bancario y acceso al sistema
 *  vinculado a usuarios), filtros, paginación y KPIs por SQL.
 * =====================================================================
 */
define('SVN_EMPLEADOS_INCLUDE', true);
require_once __DIR__ . '/ajax/empleados.php';

$titulo_pagina = 'Empleados';
$modulo_actual = 'empleados';

$K = emp_kpis();
list($filas, $total) = emp_listar('', 'Todos', 'Todos', 1, 10);
$paginas = max(1, (int) ceil($total / 10));
$rangeText = $total ? 'Mostrando 1-' . min(10, $total) . " de $total empleados" : 'Sin resultados';
$ROLES = db_todo("SELECT id,nombre FROM roles ORDER BY id");

$puedeCrear = puede('empleados', 'crear');

require_once __DIR__ . '/includes/header.php';
$IN='margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
$LB='font-size:11.5px;font-weight:700;color:var(--text2);';
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Empleados</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Empleados</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Personal y recursos humanos</p>
    </div>
    <?php if ($puedeCrear): ?>
    <button type="button" id="emp-nuevo" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:10px 16px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-plus-lg"></i>Nuevo Empleado</button>
    <?php endif; ?>
</div>

<!-- KPIs -->
<div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#3B82F6,#60A5FA);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(59,130,246,.3);"><i class="bi bi-people-fill"></i></div><div style="flex:1;"><div id="kpi-emp-total" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['total']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Total Empleados</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(13,202,168,.3);"><i class="bi bi-person-check-fill"></i></div><div style="flex:1;"><div id="kpi-emp-activos" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['activos']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Activos</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#F59E0B,#FBBF24);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(245,158,11,.3);"><i class="bi bi-cash-stack"></i></div><div style="flex:1;"><div id="kpi-emp-nomina" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['nomina'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Nómina Mensual</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(139,92,246,.3);"><i class="bi bi-gift-fill"></i></div><div style="flex:1;"><div id="kpi-emp-cumple" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['cumple']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Cumpleaños del Mes</div></div></div>
</div>

<!-- filtros -->
<div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <div style="display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:10px 14px;flex:1;min-width:220px;"><i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i><input type="text" id="emp-buscar" placeholder="Buscar por nombre, código o cédula…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);"></div>
    <select id="emp-cargo" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;"><option value="Todos">Todos los cargos</option><option>Administrador</option><option>Gerente</option><option>Técnico</option><option>Vendedor</option><option>Cajero</option></select>
    <select id="emp-estatus" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;"><option value="Todos">Todos los estados</option><option>Activo</option><option>Inactivo</option></select>
</div>

<!-- tabla -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:900px;">
            <thead><tr style="background:var(--bg);">
                <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Código</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Empleado</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Cargo</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Ingreso</th>
                <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Sueldo</th>
                <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Estado</th>
                <th style="padding:13px 16px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Acciones</th>
            </tr></thead>
            <tbody id="emp-tbody"><?= emp_render_filas($filas) ?></tbody>
        </table>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:14px 18px;border-top:1px solid var(--border);">
        <div id="emp-rango" style="font-size:12.5px;color:var(--text2);font-weight:600;"><?= e($rangeText) ?></div>
        <div id="emp-paginacion" style="display:flex;align-items:center;gap:6px;"></div>
    </div>
</div>

<!-- ============ MODAL Empleado ============ -->
<div id="emp-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:780px;max-width:100%;max-height:92vh;display:flex;flex-direction:column;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);"><div style="display:flex;align-items:center;gap:12px;"><div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;"><i class="bi bi-person-badge"></i></div><div><div id="emp-modal-titulo" style="font-size:18px;font-weight:800;color:var(--text);">Nuevo Empleado</div><div style="font-size:12px;color:var(--text2);">Ficha del personal</div></div></div><button type="button" class="emp-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button></div>
        <form id="emp-form" style="padding:22px;overflow-y:auto;flex:1;display:flex;flex-direction:column;gap:20px;">
            <input type="hidden" name="id" id="emp-id">
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-person"></i> Datos personales</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Nombre completo *</label><input name="nombre" required placeholder="Luis Fernández" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Cédula</label><input name="cedula" placeholder="001-0000000-0" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Fecha de nacimiento</label><input name="fecha_nacimiento" type="date" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Teléfono</label><input name="telefono" placeholder="809-000-0000" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Celular</label><input name="celular" placeholder="829-000-0000" style="<?= $IN ?>"></div>
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Email</label><input name="email" type="email" placeholder="empleado@servinet.com.do" style="<?= $IN ?>"></div>
                    <div style="grid-column:span 3;"><label style="<?= $LB ?>">Dirección</label><input name="direccion" placeholder="Calle, sector, ciudad" style="<?= $IN ?>"></div>
                </div>
            </div>
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-briefcase"></i> Datos laborales</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                    <div><label style="<?= $LB ?>">Cargo</label><select name="cargo" style="<?= $IN ?>cursor:pointer;"><option>Técnico</option><option>Vendedor</option><option>Cajero</option><option>Gerente</option><option>Administrador</option></select></div>
                    <div><label style="<?= $LB ?>">Fecha de ingreso</label><input name="fecha_ingreso" type="date" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Tipo de contrato</label><select name="tipo_contrato" style="<?= $IN ?>cursor:pointer;"><option>Indefinido</option><option>Temporal</option><option>Por servicios</option></select></div>
                    <div><label style="<?= $LB ?>">Sueldo base (RD$)</label><input name="sueldo_base" type="number" step="0.01" placeholder="35000.00" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Comisión (%)</label><input name="comision_pct" type="number" step="0.01" placeholder="0" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Horario</label><input name="horario" placeholder="L–V 8:00–6:00" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Estado</label><select name="estatus" style="<?= $IN ?>cursor:pointer;"><option value="activo">Activo</option><option value="inactivo">Inactivo</option></select></div>
                </div>
            </div>
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-bank"></i> Datos bancarios</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                    <div><label style="<?= $LB ?>">Banco</label><input name="banco" placeholder="Banco Popular" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Tipo de cuenta</label><select name="tipo_cuenta" style="<?= $IN ?>cursor:pointer;"><option value="">—</option><option>Ahorros</option><option>Corriente</option></select></div>
                    <div><label style="<?= $LB ?>">N° cuenta</label><input name="numero_cuenta" style="<?= $IN ?>"></div>
                </div>
            </div>
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-shield-lock"></i> Acceso al sistema (opcional)</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:13px;">
                    <div><label style="<?= $LB ?>">Usuario</label><input name="acceso_usuario" placeholder="lfernandez" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Rol</label><select name="acceso_rol" style="<?= $IN ?>cursor:pointer;"><option value="0">— Sin acceso —</option><?php foreach ($ROLES as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['nombre']) ?></option><?php endforeach; ?></select></div>
                    <div style="grid-column:span 2;font-size:11.5px;color:var(--text2);background:rgba(13,202,168,.07);border:1px solid rgba(13,202,168,.25);border-radius:10px;padding:9px 12px;"><i class="bi bi-info-circle" style="color:#0DCAA8;"></i> Si asignas un usuario y rol, se creará su acceso con la contraseña inicial <b>servinet2026</b> (debe cambiarla al entrar).</div>
                </div>
            </div>
        </form>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);"><button type="button" class="emp-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button><button type="button" id="emp-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Guardar Empleado</button></div>
    </div>
</div>

<?php
$cfg=json_encode(['paginas'=>$paginas],JSON_UNESCAPED_UNICODE);
$scripts_extra = <<<HTML
<script>
(function(){
  const CFG={$cfg};
  const \$=function(id){return document.getElementById(id);};
  let estado={q:'',cargo:'Todos',estatus:'Todos',pagina:1,paginas:CFG.paginas};
  const tbody=\$('emp-tbody'), modal=\$('emp-modal'), form=\$('emp-form');

  function setT(id,v){ var el=\$(id); if(el) el.textContent=v; }
  function val(n,v){ if(form.elements[n]!==undefined) form.elements[n].value=(v==null?'':v); }

  function cargar(){
    Servinet.ajax('ajax/empleados.php',{accion:'listar',q:estado.q,cargo:estado.cargo,estatus:estado.estatus,pagina:estado.pagina}).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'Error'); return; }
      var d=r.datos; tbody.innerHTML=d.html;
      setT('kpi-emp-total',Number(d.kpis.total).toLocaleString()); setT('kpi-emp-activos',Number(d.kpis.activos).toLocaleString()); setT('kpi-emp-nomina',Servinet.rd(d.kpis.nomina)); setT('kpi-emp-cumple',Number(d.kpis.cumple).toLocaleString());
      setT('emp-rango',d.rangeText); estado.pagina=d.pagina; estado.paginas=d.paginas; paginar(); enlazar();
    });
  }
  function paginar(){
    var c=\$('emp-paginacion'),h='';
    var btn=function(l,pg,dis,act){return '<button '+(dis?'disabled':'')+' data-pg="'+pg+'" style="min-width:32px;height:32px;padding:0 8px;border-radius:9px;cursor:'+(dis?'default':'pointer')+';font-weight:700;font-size:13px;border:1px solid '+(act?'#0DCAA8':'var(--border)')+';background:'+(act?'linear-gradient(135deg,#0DCAA8,#00B894)':'var(--surface)')+';color:'+(act?'#fff':'var(--text)')+';opacity:'+(dis?'.5':'1')+';">'+l+'</button>';};
    h+=btn('<i class="bi bi-chevron-left"></i>',estado.pagina-1,estado.pagina<=1,false);
    for(var p=1;p<=estado.paginas;p++){ if(estado.paginas>7&&p>2&&p<estado.paginas-1&&Math.abs(p-estado.pagina)>1){ if(p===3)h+='<span style="color:var(--text2);padding:0 4px;">…</span>'; continue;} h+=btn(p,p,false,p===estado.pagina);}
    h+=btn('<i class="bi bi-chevron-right"></i>',estado.pagina+1,estado.pagina>=estado.paginas,false);
    c.innerHTML=h; c.querySelectorAll('button[data-pg]').forEach(function(b){ b.addEventListener('click',function(){var pg=parseInt(b.getAttribute('data-pg')); if(pg>=1&&pg<=estado.paginas){estado.pagina=pg;cargar();}}); });
  }
  function enlazar(){
    tbody.querySelectorAll('.emp-editar').forEach(function(b){ b.addEventListener('click',function(){ abrirEditar(b.getAttribute('data-id')); }); });
    tbody.querySelectorAll('.emp-eliminar').forEach(function(b){ b.addEventListener('click',function(){ eliminar(b.getAttribute('data-id'),b.getAttribute('data-n')); }); });
  }
  function abrir(){ modal.style.display='flex'; }
  function cerrar(){ modal.style.display='none'; }
  function nuevo(){ form.reset(); \$('emp-id').value=''; \$('emp-modal-titulo').textContent='Nuevo Empleado'; abrir(); }
  function abrirEditar(id){
    Servinet.ajax('ajax/empleados.php',{accion:'obtener',id:id}).then(function(r){
      if(!r||!r.ok){ Servinet.error('No encontrado'); return; }
      var e=r.datos; form.reset(); \$('emp-id').value=e.id;
      ['nombre','cedula','fecha_nacimiento','telefono','celular','email','direccion','cargo','fecha_ingreso','tipo_contrato','sueldo_base','comision_pct','horario','estatus','banco','tipo_cuenta','numero_cuenta'].forEach(function(k){ val(k,e[k]); });
      val('fecha_nacimiento',(e.fecha_nacimiento||'').slice(0,10)); val('fecha_ingreso',(e.fecha_ingreso||'').slice(0,10));
      val('acceso_usuario',e.acceso_usuario||''); val('acceso_rol',e.acceso_rol||0);
      \$('emp-modal-titulo').textContent='Editar Empleado'; abrir();
    });
  }
  function guardar(){
    if(!form.nombre.value.trim()){ Servinet.error('El nombre es obligatorio.'); return; }
    var datos={accion:'guardar'};
    Array.prototype.forEach.call(form.elements,function(el){ if(el.name) datos[el.name]=el.value; });
    var btn=\$('emp-guardar'); btn.disabled=true;
    Servinet.ajax('ajax/empleados.php',datos).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo guardar'); return; }
      cerrar(); Servinet.toast(r.mensaje); cargar();
    });
  }
  function eliminar(id,n){
    Servinet.confirmar('Se eliminará al empleado "'+n+'".','¿Eliminar empleado?').then(function(ok){
      if(!ok) return;
      Servinet.ajax('ajax/empleados.php',{accion:'eliminar',id:id}).then(function(r){
        if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo'); return; }
        Servinet.toast(r.mensaje); cargar();
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function(){
    var nb=\$('emp-nuevo'); if(nb) nb.addEventListener('click', nuevo);
    \$('emp-guardar').addEventListener('click', guardar);
    document.querySelectorAll('.emp-cerrar').forEach(function(b){ b.addEventListener('click', cerrar); });
    modal.addEventListener('click', function(ev){ if(ev.target===modal) cerrar(); });
    var t=null; \$('emp-buscar').addEventListener('input', function(){ clearTimeout(t); t=setTimeout(function(){ estado.q=\$('emp-buscar').value.trim(); estado.pagina=1; cargar(); },300); });
    \$('emp-cargo').addEventListener('change', function(){ estado.cargo=\$('emp-cargo').value; estado.pagina=1; cargar(); });
    \$('emp-estatus').addEventListener('change', function(){ estado.estatus=\$('emp-estatus').value; estado.pagina=1; cargar(); });
    paginar(); enlazar();
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
