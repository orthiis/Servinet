<?php
/**
 * =====================================================================
 *  SERVINET · usuarios.php
 *  Usuarios, Roles y Permisos — copia EXACTA de usuarios.html, 100%
 *  funcional: CRUD de usuarios (contraseñas cifradas), matriz de
 *  permisos que CONTROLA el acceso real y bitácora de actividad.
 * =====================================================================
 */
define('SVN_USUARIOS_INCLUDE', true);
require_once __DIR__ . '/ajax/usuarios.php';

$titulo_pagina = 'Usuarios';
$modulo_actual = 'usuarios';

$USRS = usr_listar('');
$ROLES = db_todo("SELECT id,nombre FROM roles ORDER BY id");

$puedeCrear = puede('usuarios', 'crear');
$puedeEditar = puede('usuarios', 'editar');

require_once __DIR__ . '/includes/header.php';
$IN='margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
$LB='font-size:11.5px;font-weight:700;color:var(--text2);';
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Usuarios</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Usuarios y Permisos</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Accesos, roles y bitácora del sistema</p>
    </div>
</div>

<!-- pestañas -->
<div style="display:flex;gap:4px;background:var(--surface);border:1px solid var(--border);padding:5px;border-radius:12px;align-self:flex-start;">
    <button class="usr-tab" data-tab="usr" style="padding:8px 16px;border-radius:9px;border:none;cursor:pointer;font-family:inherit;font-size:13px;font-weight:700;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;">Usuarios</button>
    <button class="usr-tab" data-tab="perm" style="padding:8px 16px;border-radius:9px;border:none;cursor:pointer;font-family:inherit;font-size:13px;font-weight:600;background:transparent;color:var(--text2);">Roles y Permisos</button>
    <button class="usr-tab" data-tab="bit" style="padding:8px 16px;border-radius:9px;border:none;cursor:pointer;font-family:inherit;font-size:13px;font-weight:600;background:transparent;color:var(--text2);">Bitácora</button>
</div>

<!-- ============ TAB USUARIOS ============ -->
<div id="usr-usr" style="display:flex;flex-direction:column;gap:18px;">
    <div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
        <div style="display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:10px 14px;flex:1;min-width:220px;"><i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i><input type="text" id="usr-buscar" placeholder="Buscar usuarios…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);"></div>
        <?php if ($puedeCrear): ?><button type="button" id="usr-nuevo" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:10px 16px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-plus-lg"></i>Nuevo Usuario</button><?php endif; ?>
    </div>
    <div class="svn-card" style="border-radius:16px;overflow:hidden;">
        <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:760px;"><thead><tr style="background:var(--bg);">
            <th style="padding:13px 18px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Usuario</th>
            <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Rol</th>
            <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Último acceso</th>
            <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Estado</th>
            <th style="padding:13px 18px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Acciones</th>
        </tr></thead><tbody id="usr-tbody"><?= usr_render_filas($USRS) ?></tbody></table></div>
    </div>
</div>

<!-- ============ TAB PERMISOS ============ -->
<div id="usr-perm" style="display:none;flex-direction:column;gap:18px;">
    <div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
        <div><label style="<?= $LB ?>">Rol</label><select id="perm-rol" style="<?= $IN ?>cursor:pointer;width:auto;"><?php foreach ($ROLES as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['nombre']) ?></option><?php endforeach; ?></select></div>
        <div style="flex:1;"></div>
        <?php if ($puedeEditar): ?><button type="button" id="perm-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-save"></i> Guardar Permisos</button><?php endif; ?>
    </div>
    <div class="svn-card" style="border-radius:16px;overflow:hidden;">
        <div style="padding:14px 20px;border-bottom:1px solid var(--border);font-size:12.5px;color:var(--text2);"><i class="bi bi-info-circle" style="color:#0DCAA8;"></i> Marca lo que cada rol puede hacer en cada módulo. El Administrador siempre tiene acceso total.</div>
        <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:560px;"><thead><tr style="background:var(--bg);">
            <th style="padding:12px 18px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Módulo</th>
            <th style="padding:12px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Ver</th>
            <th style="padding:12px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Crear</th>
            <th style="padding:12px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Editar</th>
            <th style="padding:12px 18px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Eliminar</th>
        </tr></thead><tbody id="perm-tbody"><tr><td colspan="5" style="padding:26px;text-align:center;color:var(--text2);">Cargando…</td></tr></tbody></table></div>
    </div>
</div>

<!-- ============ TAB BITÁCORA ============ -->
<div id="usr-bit" style="display:none;flex-direction:column;gap:18px;">
    <div class="svn-card" style="border-radius:16px;overflow:hidden;">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);"><h3 style="margin:0;font-size:15.5px;font-weight:800;color:var(--text);">Bitácora de Actividad</h3></div>
        <div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;min-width:760px;"><thead><tr style="background:var(--bg);">
            <th style="padding:12px 18px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Fecha</th>
            <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Usuario</th>
            <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Acción</th>
            <th style="padding:12px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Módulo</th>
            <th style="padding:12px 18px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Detalle</th>
        </tr></thead><tbody id="bit-tbody"><tr><td colspan="5" style="padding:26px;text-align:center;color:var(--text2);">Cargando…</td></tr></tbody></table></div>
    </div>
</div>

<!-- ============ MODAL Usuario ============ -->
<div id="usr-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:520px;max-width:100%;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);"><h3 id="usr-titulo" style="margin:0;font-size:17px;font-weight:800;color:var(--text);">Nuevo Usuario</h3><button type="button" class="usr-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button></div>
        <form id="usr-form" style="padding:22px;"><input type="hidden" name="id" id="usr-id"><div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:13px;">
            <div style="grid-column:span 2;"><label style="<?= $LB ?>">Nombre completo *</label><input name="nombre" required placeholder="Nombre del usuario" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Usuario *</label><input name="usuario" required placeholder="jperez" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Email</label><input name="email" type="email" placeholder="correo@servinet.do" style="<?= $IN ?>"></div>
            <div><label style="<?= $LB ?>">Rol</label><select name="rol_id" style="<?= $IN ?>cursor:pointer;"><?php foreach ($ROLES as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['nombre']) ?></option><?php endforeach; ?></select></div>
            <div><label style="<?= $LB ?>">Estado</label><select name="estatus" style="<?= $IN ?>cursor:pointer;"><option value="activo">Activo</option><option value="inactivo">Inactivo</option></select></div>
            <div style="grid-column:span 2;"><label style="<?= $LB ?>">Contraseña <span id="usr-pass-hint" style="color:var(--text2);font-weight:500;">(dejar en blanco para no cambiarla)</span></label><input name="password" type="password" placeholder="••••••••" style="<?= $IN ?>"></div>
        </div></form>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);"><button type="button" class="usr-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button><button type="button" id="usr-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;">Guardar Usuario</button></div>
    </div>
</div>

<?php
$scripts_extra = <<<HTML
<script>
(function(){
  const \$=function(id){return document.getElementById(id);};
  const modal=\$('usr-modal'), form=\$('usr-form');
  let permCargado=false, bitCargado=false;
  function val(n,v){ if(form.elements[n]!==undefined) form.elements[n].value=(v==null?'':v); }

  function tab(t){
    document.querySelectorAll('.usr-tab').forEach(function(b){ var on=b.getAttribute('data-tab')===t; b.style.background=on?'linear-gradient(135deg,#0DCAA8,#00B894)':'transparent'; b.style.color=on?'#fff':'var(--text2)'; b.style.fontWeight=on?'700':'600'; });
    \$('usr-usr').style.display=t==='usr'?'flex':'none'; \$('usr-perm').style.display=t==='perm'?'flex':'none'; \$('usr-bit').style.display=t==='bit'?'flex':'none';
    if(t==='perm'&&!permCargado){ cargarPermisos(); permCargado=true; }
    if(t==='bit'&&!bitCargado){ cargarBitacora(); bitCargado=true; }
  }

  // --- Usuarios ---
  function recargar(){ Servinet.ajax('ajax/usuarios.php',{accion:'listar',q:\$('usr-buscar').value.trim()}).then(function(r){ if(r&&r.ok){ \$('usr-tbody').innerHTML=r.datos.html; enlazar(); } }); }
  function enlazar(){
    \$('usr-tbody').querySelectorAll('.usr-editar').forEach(function(b){ b.addEventListener('click',function(){ editar(b.getAttribute('data-id')); }); });
    \$('usr-tbody').querySelectorAll('.usr-eliminar').forEach(function(b){ b.addEventListener('click',function(){ eliminar(b.getAttribute('data-id'),b.getAttribute('data-n')); }); });
  }
  function nuevo(){ form.reset(); \$('usr-id').value=''; \$('usr-titulo').textContent='Nuevo Usuario'; \$('usr-pass-hint').textContent='(por defecto: servinet2026)'; modal.style.display='flex'; }
  function editar(id){ Servinet.ajax('ajax/usuarios.php',{accion:'obtener',id:id}).then(function(r){ if(!r||!r.ok){Servinet.error('No encontrado');return;} var u=r.datos; form.reset(); \$('usr-id').value=u.id; ['nombre','usuario','email','rol_id','estatus'].forEach(function(k){ val(k,u[k]); }); \$('usr-titulo').textContent='Editar Usuario'; \$('usr-pass-hint').textContent='(dejar en blanco para no cambiarla)'; modal.style.display='flex'; }); }
  function guardar(){ if(!form.nombre.value.trim()||!form.usuario.value.trim()){Servinet.error('Nombre y usuario son obligatorios.');return;} var d={accion:'guardar'}; Array.prototype.forEach.call(form.elements,function(el){ if(el.name) d[el.name]=el.value; }); var b=\$('usr-guardar'); b.disabled=true; Servinet.ajax('ajax/usuarios.php',d).then(function(r){ b.disabled=false; if(!r||!r.ok){Servinet.error((r&&r.mensaje)||'Error');return;} modal.style.display='none'; Servinet.toast(r.mensaje); recargar(); }); }
  function eliminar(id,n){ Servinet.confirmar('Se eliminará al usuario "'+n+'".','¿Eliminar usuario?').then(function(ok){ if(!ok)return; Servinet.ajax('ajax/usuarios.php',{accion:'eliminar',id:id}).then(function(r){ if(!r||!r.ok){Servinet.error((r&&r.mensaje)||'Error');return;} Servinet.toast(r.mensaje); recargar(); }); }); }

  // --- Permisos ---
  function cargarPermisos(){
    Servinet.ajax('ajax/usuarios.php',{accion:'permisos',rol_id:\$('perm-rol').value}).then(function(r){
      if(!r||!r.ok) return; var m=r.datos.matriz;
      \$('perm-tbody').innerHTML=m.map(function(x){
        var chk=function(a){ return '<input type="checkbox" class="perm-chk" data-m="'+x.id+'" data-a="'+a+'" '+(x[a]?'checked':'')+' style="width:17px;height:17px;accent-color:#0DCAA8;cursor:pointer;">'; };
        return '<tr style="border-top:1px solid var(--border);"><td style="padding:10px 18px;font-size:13px;color:var(--text);"><i class="bi '+(x.icono||'bi-dot')+'" style="color:var(--text2);margin-right:7px;"></i>'+x.nombre+'</td><td style="padding:10px 12px;text-align:center;">'+chk('ver')+'</td><td style="padding:10px 12px;text-align:center;">'+chk('crear')+'</td><td style="padding:10px 12px;text-align:center;">'+chk('editar')+'</td><td style="padding:10px 18px;text-align:center;">'+chk('eliminar')+'</td></tr>';
      }).join('');
    });
  }
  function guardarPermisos(){
    var perms={};
    document.querySelectorAll('.perm-chk').forEach(function(c){ var m=c.getAttribute('data-m'); if(!perms[m]) perms[m]={}; perms[m][c.getAttribute('data-a')]=c.checked?1:0; });
    var b=\$('perm-guardar'); b.disabled=true;
    Servinet.ajax('ajax/usuarios.php',{accion:'guardar_permisos',rol_id:\$('perm-rol').value,permisos:JSON.stringify(perms)}).then(function(r){ b.disabled=false; if(!r||!r.ok){Servinet.error((r&&r.mensaje)||'Error');return;} Servinet.exito(r.mensaje,'Permisos guardados'); });
  }

  // --- Bitácora ---
  function cargarBitacora(){ Servinet.ajax('ajax/usuarios.php',{accion:'bitacora'}).then(function(r){ if(r&&r.ok) \$('bit-tbody').innerHTML=r.datos.html; }); }

  document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('.usr-tab').forEach(function(b){ b.addEventListener('click',function(){ tab(b.getAttribute('data-tab')); }); });
    var nb=\$('usr-nuevo'); if(nb) nb.addEventListener('click', nuevo);
    \$('usr-guardar').addEventListener('click', guardar);
    document.querySelectorAll('.usr-cerrar').forEach(function(x){ x.addEventListener('click',function(){ modal.style.display='none'; }); });
    modal.addEventListener('click',function(ev){ if(ev.target===modal) modal.style.display='none'; });
    var pg=\$('perm-guardar'); if(pg) pg.addEventListener('click', guardarPermisos);
    \$('perm-rol').addEventListener('change', cargarPermisos);
    var t=null; \$('usr-buscar').addEventListener('input', function(){ clearTimeout(t); t=setTimeout(recargar,300); });
    enlazar();
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
