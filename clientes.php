<?php
/**
 * =====================================================================
 *  SERVINET · clientes.php
 *  Maestro de Clientes (CRM) — copia EXACTA de clientes.html, 100%
 *  funcional: CRUD real con modal por pestañas (Generales, Crédito,
 *  Referencias, Empresa, Garante), búsqueda, filtros, orden, paginación
 *  y exportación. Todo contra la base de datos.
 * =====================================================================
 */
define('SVN_CLIENTES_INCLUDE', true);
require_once __DIR__ . '/ajax/clientes.php';

$titulo_pagina = 'Clientes';
$modulo_actual = 'clientes';

$K = cli_kpis();
list($filas, $total) = cli_listar('', 'Todos', 'Todas', 'codigo', 1, 10);
$paginas   = max(1, (int) ceil($total / 10));
$rangeText = $total ? 'Mostrando 1–' . min(10, $total) . " de $total clientes" : 'Sin resultados';
$ciudades  = cli_ciudades();

$puedeCrear    = puede('clientes', 'crear');
$puedeEditar   = puede('clientes', 'editar');
$puedeEliminar = puede('clientes', 'eliminar');

require_once __DIR__ . '/includes/header.php';

// Estilos de input/label reutilizados en el modal
$IN  = 'margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
$LB  = 'font-size:11.5px;font-weight:700;color:var(--text2);';
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Clientes</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Clientes</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Gestiona tu base de clientes y su crédito</p>
    </div>
    <div style="display:flex;gap:9px;flex-wrap:wrap;">
        <button type="button" id="cli-excel" style="display:inline-flex;align-items:center;gap:7px;background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:10px 14px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-file-earmark-spreadsheet" style="color:#10B981;"></i>Excel</button>
        <?php if ($puedeCrear): ?>
        <button type="button" id="cli-nuevo" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:10px 16px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-plus-lg"></i>Nuevo Cliente</button>
        <?php endif; ?>
    </div>
</div>

<!-- KPIs -->
<div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#3B82F6,#60A5FA);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(59,130,246,.3);"><i class="bi bi-people-fill"></i></div>
        <div style="flex:1;"><div id="kpi-cli-total" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['total']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Total Clientes</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(13,202,168,.3);"><i class="bi bi-person-check-fill"></i></div>
        <div style="flex:1;"><div id="kpi-cli-activos" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['activos']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Clientes Activos</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(139,92,246,.3);"><i class="bi bi-credit-card-2-front"></i></div>
        <div style="flex:1;"><div id="kpi-cli-credito" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['credito']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Con Crédito</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#F59E0B,#FBBF24);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(245,158,11,.3);"><i class="bi bi-exclamation-circle-fill"></i></div>
        <div style="flex:1;"><div id="kpi-cli-balance" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['balance']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Con Balance Pendiente</div></div>
    </div>
</div>

<!-- filtros -->
<div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <div style="display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:10px 14px;flex:1;min-width:220px;">
        <i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i>
        <input type="text" id="cli-buscar" placeholder="Buscar por nombre, RNC/cédula, teléfono o ciudad…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);">
    </div>
    <select id="cli-estatus" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;">
        <option value="Todos">Todos los estatus</option><option value="Activo">Activo</option><option value="Inactivo">Inactivo</option><option value="Suspendido">Suspendido</option>
    </select>
    <select id="cli-ciudad" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;">
        <option value="Todas">Todas las ciudades</option>
        <?php foreach ($ciudades as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
    </select>
    <select id="cli-sort" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;">
        <option value="codigo">Por código</option><option value="balance">Mayor balance</option><option value="az">Nombre A–Z</option>
    </select>
</div>

<!-- tabla -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:900px;">
            <thead>
                <tr style="background:var(--bg);">
                    <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Código</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Nombre</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">RNC / Cédula</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Teléfono</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Ciudad</th>
                    <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Estatus</th>
                    <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Balance</th>
                    <th style="padding:13px 16px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Acciones</th>
                </tr>
            </thead>
            <tbody id="cli-tbody"><?= cli_render_filas($filas) ?></tbody>
        </table>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:14px 18px;border-top:1px solid var(--border);">
        <div id="cli-rango" style="font-size:12.5px;color:var(--text2);font-weight:600;"><?= e($rangeText) ?></div>
        <div id="cli-paginacion" style="display:flex;align-items:center;gap:6px;"></div>
    </div>
</div>

<!-- ============ MODAL CLIENTE (compartido, 5 pestañas) ============ -->
<?php require_once __DIR__ . '/includes/cliente_modal.php'; ?>

<?php
$cfg = json_encode(['paginas' => $paginas], JSON_UNESCAPED_UNICODE);
$scripts_extra = <<<HTML
<script>
(function(){
  var CFG = {$cfg};
  var estado = { q:'', estatus:'Todos', ciudad:'Todas', sort:'codigo', pagina:1, paginas:CFG.paginas };
  var tbody = document.getElementById('cli-tbody');

  function set(id,v){ var el=document.getElementById(id); if(el) el.textContent=v; }

  function cargar(){
    Servinet.ajax('ajax/clientes.php', { accion:'listar', q:estado.q, estatus:estado.estatus, ciudad:estado.ciudad, sort:estado.sort, pagina:estado.pagina }).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'Error al listar'); return; }
      var d=r.datos;
      tbody.innerHTML=d.html;
      set('kpi-cli-total', Number(d.kpis.total).toLocaleString());
      set('kpi-cli-activos', Number(d.kpis.activos).toLocaleString());
      set('kpi-cli-credito', Number(d.kpis.credito).toLocaleString());
      set('kpi-cli-balance', Number(d.kpis.balance).toLocaleString());
      set('cli-rango', d.rangeText);
      estado.pagina=d.pagina; estado.paginas=d.paginas;
      pintarPaginacion(); enlazar();
    });
  }

  function pintarPaginacion(){
    var cont=document.getElementById('cli-paginacion'); var html='';
    var btn=function(label,pg,dis,act){ return '<button type="button" '+(dis?'disabled':'')+' data-pg="'+pg+'" style="min-width:32px;height:32px;padding:0 8px;border-radius:9px;cursor:'+(dis?'default':'pointer')+';font-weight:700;font-size:13px;border:1px solid '+(act?'#0DCAA8':'var(--border)')+';background:'+(act?'linear-gradient(135deg,#0DCAA8,#00B894)':'var(--surface)')+';color:'+(act?'#fff':'var(--text)')+';opacity:'+(dis?'.5':'1')+';">'+label+'</button>'; };
    html+=btn('<i class="bi bi-chevron-left"></i>', estado.pagina-1, estado.pagina<=1,false);
    for(var p=1;p<=estado.paginas;p++){ if(estado.paginas>7 && p>2 && p<estado.paginas-1 && Math.abs(p-estado.pagina)>1){ if(p===3) html+='<span style="color:var(--text2);padding:0 4px;">…</span>'; continue; } html+=btn(p,p,false,p===estado.pagina); }
    html+=btn('<i class="bi bi-chevron-right"></i>', estado.pagina+1, estado.pagina>=estado.paginas,false);
    cont.innerHTML=html;
    cont.querySelectorAll('button[data-pg]').forEach(function(b){ b.addEventListener('click', function(){ var pg=parseInt(b.getAttribute('data-pg')); if(pg>=1&&pg<=estado.paginas){ estado.pagina=pg; cargar(); } }); });
  }

  function enlazar(){
    tbody.querySelectorAll('.cli-editar,.cli-ver').forEach(function(b){ b.addEventListener('click', function(){ ClienteModal.editar(b.getAttribute('data-id'), b.classList.contains('cli-ver'), cargar); }); });
    tbody.querySelectorAll('.cli-eliminar').forEach(function(b){ b.addEventListener('click', function(){ eliminar(b.getAttribute('data-id'), b.getAttribute('data-nombre')); }); });
  }

  function eliminar(id,nombre){
    Servinet.confirmar('Se eliminará el cliente "'+nombre+'". Esta acción no se puede deshacer.', '¿Eliminar cliente?').then(function(ok){
      if(!ok) return;
      Servinet.ajax('ajax/clientes.php', { accion:'eliminar', id:id }).then(function(r){
        if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo eliminar'); return; }
        Servinet.toast(r.mensaje); cargar();
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function(){
    var nb=document.getElementById('cli-nuevo'); if(nb) nb.addEventListener('click', function(){ ClienteModal.nuevo(cargar); });

    var t=null, buscar=document.getElementById('cli-buscar');
    buscar.addEventListener('input', function(){ clearTimeout(t); t=setTimeout(function(){ estado.q=buscar.value.trim(); estado.pagina=1; cargar(); },350); });
    document.getElementById('cli-estatus').addEventListener('change', function(e){ estado.estatus=e.target.value; estado.pagina=1; cargar(); });
    document.getElementById('cli-ciudad').addEventListener('change', function(e){ estado.ciudad=e.target.value; estado.pagina=1; cargar(); });
    document.getElementById('cli-sort').addEventListener('change', function(e){ estado.sort=e.target.value; estado.pagina=1; cargar(); });
    document.getElementById('cli-excel').addEventListener('click', function(){ window.location.href='ajax/clientes.php?accion=exportar&q='+encodeURIComponent(estado.q)+'&estatus='+encodeURIComponent(estado.estatus)+'&ciudad='+encodeURIComponent(estado.ciudad)+'&sort='+encodeURIComponent(estado.sort); });

    pintarPaginacion(); enlazar();
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
