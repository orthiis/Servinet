<?php
/**
 * =====================================================================
 *  SERVINET · productos.php
 *  Catálogo de Productos — copia EXACTA de productos.html, 100%
 *  funcional: CRUD con subida de imagen, categorías y marcas reales,
 *  filtros, paginación, badges de stock y KPIs por SQL.
 * =====================================================================
 */
define('SVN_PRODUCTOS_INCLUDE', true);
require_once __DIR__ . '/ajax/productos.php';

$titulo_pagina = 'Productos';
$modulo_actual = 'productos';

$K = prod_kpis();
list($filas, $total) = prod_listar('', 'Todas', 'Todas', 1, 10);
$paginas   = max(1, (int) ceil($total / 10));
$rangeText = $total ? 'Mostrando 1–' . min(10, $total) . " de $total productos" : 'Sin resultados';
$L = prod_listas();

$puedeCrear = puede('productos', 'crear');

require_once __DIR__ . '/includes/header.php';
$IN = 'margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
$LB = 'font-size:11.5px;font-weight:700;color:var(--text2);';
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Productos</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Productos</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Catálogo e inventario de la tienda</p>
    </div>
    <div style="display:flex;gap:9px;flex-wrap:wrap;">
        <button type="button" id="prod-excel" style="display:inline-flex;align-items:center;gap:7px;background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:10px 14px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-file-earmark-spreadsheet" style="color:#10B981;"></i>Excel</button>
        <?php if ($puedeCrear): ?>
        <button type="button" id="prod-nuevo" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:10px 16px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-plus-lg"></i>Nuevo Producto</button>
        <?php endif; ?>
    </div>
</div>

<!-- KPIs -->
<div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#3B82F6,#60A5FA);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(59,130,246,.3);"><i class="bi bi-box-seam"></i></div>
        <div style="flex:1;"><div id="kpi-prod-total" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['total']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Total Productos</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(13,202,168,.3);"><i class="bi bi-cash-stack"></i></div>
        <div style="flex:1;"><div id="kpi-prod-valor" style="font-size:18px;font-weight:800;color:var(--text);"><?= e(rd($K['valor'])) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Valor del Inventario</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#F59E0B,#FBBF24);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(245,158,11,.3);"><i class="bi bi-exclamation-triangle-fill"></i></div>
        <div style="flex:1;"><div id="kpi-prod-bajo" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['bajo']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Stock Bajo</div></div>
    </div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(139,92,246,.3);"><i class="bi bi-tags-fill"></i></div>
        <div style="flex:1;"><div id="kpi-prod-cat" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['categorias']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Categorías</div></div>
    </div>
</div>

<!-- filtros -->
<div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <div style="display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:10px 14px;flex:1;min-width:220px;">
        <i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i>
        <input type="text" id="prod-buscar" placeholder="Buscar por nombre, código o modelo…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);">
    </div>
    <select id="prod-cat" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;">
        <option value="Todas">Todas las categorías</option>
        <?php foreach ($L['categorias'] as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?>
    </select>
    <select id="prod-marca" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;">
        <option value="Todas">Todas las marcas</option>
        <?php foreach ($L['marcas'] as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['nombre']) ?></option><?php endforeach; ?>
    </select>
</div>

<!-- tabla -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:900px;">
            <thead>
                <tr style="background:var(--bg);">
                    <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Código</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Producto</th>
                    <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Categoría</th>
                    <th style="padding:13px 12px;text-align:right;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Precio Venta</th>
                    <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Stock</th>
                    <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Estado</th>
                    <th style="padding:13px 16px;text-align:center;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:var(--text2);">Acciones</th>
                </tr>
            </thead>
            <tbody id="prod-tbody"><?= prod_render_filas($filas) ?></tbody>
        </table>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:14px 18px;border-top:1px solid var(--border);">
        <div id="prod-rango" style="font-size:12.5px;color:var(--text2);font-weight:600;"><?= e($rangeText) ?></div>
        <div id="prod-paginacion" style="display:flex;align-items:center;gap:6px;"></div>
    </div>
</div>

<!-- ============ MODAL Producto ============ -->
<div id="prod-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:720px;max-width:100%;max-height:92vh;display:flex;flex-direction:column;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);">
            <h3 id="prod-modal-titulo" style="margin:0;font-size:17px;font-weight:800;color:var(--text);">Nuevo Producto</h3>
            <button type="button" class="prod-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="prod-form" enctype="multipart/form-data" style="padding:22px;overflow-y:auto;flex:1;display:flex;flex-direction:column;gap:18px;">
            <input type="hidden" name="id" id="prod-id" value="">

            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-upc-scan"></i> Identificación</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Nombre *</label><input name="nombre" required placeholder="Laptop HP 15 Core i5" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Código</label><input id="prod-codigo" readonly placeholder="(automático)" style="<?= $IN ?>opacity:.7;"></div>
                    <div><label style="<?= $LB ?>">Categoría</label><select name="categoria" id="prod-cat-sel" style="<?= $IN ?>cursor:pointer;"><option value="">— Seleccionar —</option><?php foreach ($L['categorias'] as $c): ?><option><?= e($c['nombre']) ?></option><?php endforeach; ?></select></div>
                    <div><label style="<?= $LB ?>">Marca</label><input name="marca" list="prod-marcas-list" placeholder="HP" style="<?= $IN ?>"><datalist id="prod-marcas-list"><?php foreach ($L['marcas'] as $m): ?><option value="<?= e($m['nombre']) ?>"><?php endforeach; ?></datalist></div>
                    <div><label style="<?= $LB ?>">Modelo</label><input name="modelo" placeholder="15 Core i5" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Proveedor</label><select name="proveedor_id" style="<?= $IN ?>cursor:pointer;"><option value="">— Ninguno —</option><?php foreach ($L['proveedores'] as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['nombre']) ?></option><?php endforeach; ?></select></div>
                </div>
            </div>

            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-cash-coin"></i> Precios y stock</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                    <div><label style="<?= $LB ?>">Precio de compra (RD$)</label><input name="precio_compra" type="number" step="0.01" placeholder="34000.00" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Precio de venta (RD$)</label><input name="precio_venta" type="number" step="0.01" placeholder="42000.00" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Garantía (meses)</label><input name="garantia_meses" type="number" min="0" placeholder="12" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Stock actual</label><input name="stock" type="number" placeholder="0" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Stock mínimo</label><input name="stock_minimo" type="number" min="0" placeholder="4" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Ubicación en almacén</label><input name="ubicacion" placeholder="Pasillo B · Estante 3" style="<?= $IN ?>"></div>
                </div>
            </div>

            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-card-image"></i> Detalle e imagen</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:13px;">
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Descripción</label><textarea name="descripcion" rows="2" placeholder="Características del producto…" style="<?= $IN ?>resize:vertical;"></textarea></div>
                    <div><label style="<?= $LB ?>">Imagen del producto</label><input name="imagen" type="file" accept="image/*" id="prod-imagen" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Estado</label><select name="estatus" style="<?= $IN ?>cursor:pointer;"><option value="activo">Activo</option><option value="inactivo">Inactivo</option></select></div>
                    <div style="grid-column:span 2;"><img id="prod-preview" src="" alt="" style="display:none;max-height:120px;border-radius:10px;border:1px solid var(--border);"></div>
                </div>
            </div>
        </form>
        <div style="display:flex;justify-content:flex-end;gap:10px;padding:16px 22px;border-top:1px solid var(--border);">
            <button type="button" class="prod-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button>
            <button type="button" id="prod-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Guardar Producto</button>
        </div>
    </div>
</div>

<?php
$cfg = json_encode(['paginas' => $paginas], JSON_UNESCAPED_UNICODE);
$scripts_extra = <<<HTML
<script>
(function(){
  var CFG={$cfg};
  var estado={ q:'', categoria:'Todas', marca:'Todas', pagina:1, paginas:CFG.paginas };
  var tbody=document.getElementById('prod-tbody');
  var modal=document.getElementById('prod-modal');
  var form=document.getElementById('prod-form');

  function set(id,v){ var el=document.getElementById(id); if(el) el.textContent=v; }
  function val(name,v){ if(form.elements[name]!==undefined) form.elements[name].value=(v==null?'':v); }

  function cargar(){
    Servinet.ajax('ajax/productos.php', { accion:'listar', q:estado.q, categoria:estado.categoria, marca:estado.marca, pagina:estado.pagina }).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'Error al listar'); return; }
      var d=r.datos; tbody.innerHTML=d.html;
      set('kpi-prod-total', Number(d.kpis.total).toLocaleString());
      set('kpi-prod-valor', Servinet.rd(d.kpis.valor));
      set('kpi-prod-bajo', Number(d.kpis.bajo).toLocaleString());
      set('kpi-prod-cat', Number(d.kpis.categorias).toLocaleString());
      set('prod-rango', d.rangeText);
      estado.pagina=d.pagina; estado.paginas=d.paginas;
      pintarPaginacion(); enlazar();
    });
  }

  function pintarPaginacion(){
    var cont=document.getElementById('prod-paginacion'); var html='';
    var btn=function(label,pg,dis,act){ return '<button type="button" '+(dis?'disabled':'')+' data-pg="'+pg+'" style="min-width:32px;height:32px;padding:0 8px;border-radius:9px;cursor:'+(dis?'default':'pointer')+';font-weight:700;font-size:13px;border:1px solid '+(act?'#0DCAA8':'var(--border)')+';background:'+(act?'linear-gradient(135deg,#0DCAA8,#00B894)':'var(--surface)')+';color:'+(act?'#fff':'var(--text)')+';opacity:'+(dis?'.5':'1')+';">'+label+'</button>'; };
    html+=btn('<i class="bi bi-chevron-left"></i>', estado.pagina-1, estado.pagina<=1,false);
    for(var p=1;p<=estado.paginas;p++){ if(estado.paginas>7 && p>2 && p<estado.paginas-1 && Math.abs(p-estado.pagina)>1){ if(p===3) html+='<span style="color:var(--text2);padding:0 4px;">…</span>'; continue; } html+=btn(p,p,false,p===estado.pagina); }
    html+=btn('<i class="bi bi-chevron-right"></i>', estado.pagina+1, estado.pagina>=estado.paginas,false);
    cont.innerHTML=html;
    cont.querySelectorAll('button[data-pg]').forEach(function(b){ b.addEventListener('click', function(){ var pg=parseInt(b.getAttribute('data-pg')); if(pg>=1&&pg<=estado.paginas){ estado.pagina=pg; cargar(); } }); });
  }

  function enlazar(){
    tbody.querySelectorAll('.prod-editar,.prod-ver').forEach(function(b){ b.addEventListener('click', function(){ abrirEditar(b.getAttribute('data-id'), b.classList.contains('prod-ver')); }); });
    tbody.querySelectorAll('.prod-eliminar').forEach(function(b){ b.addEventListener('click', function(){ eliminar(b.getAttribute('data-id'), b.getAttribute('data-nombre')); }); });
  }

  function abrir(){ modal.style.display='flex'; }
  function cerrar(){ modal.style.display='none'; }
  function habilitar(si){ Array.prototype.forEach.call(form.elements, function(el){ el.disabled=!si; }); }
  function preview(url){ var im=document.getElementById('prod-preview'); if(url){ im.src=url; im.style.display=''; } else { im.src=''; im.style.display='none'; } }

  function nuevo(){
    form.reset(); document.getElementById('prod-id').value=''; document.getElementById('prod-codigo').value='';
    document.getElementById('prod-modal-titulo').textContent='Nuevo Producto'; preview('');
    habilitar(true); document.getElementById('prod-guardar').style.display=''; abrir();
  }

  function abrirEditar(id, soloVer){
    Servinet.ajax('ajax/productos.php', { accion:'obtener', id:id }).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se encontró'); return; }
      var p=r.datos; form.reset();
      document.getElementById('prod-id').value=p.id;
      document.getElementById('prod-codigo').value=p.codigo||'';
      val('nombre',p.nombre); val('categoria',p.categoria); val('marca',p.marca_nombre); val('modelo',p.modelo);
      val('proveedor_id',p.proveedor_id); val('precio_compra',p.precio_compra); val('precio_venta',p.precio_venta);
      val('garantia_meses',p.garantia_meses); val('stock',p.stock); val('stock_minimo',p.stock_minimo);
      val('ubicacion',p.ubicacion); val('descripcion',p.descripcion); val('estatus',p.estatus);
      preview(p.imagen_url||'');
      document.getElementById('prod-modal-titulo').textContent=soloVer?'Detalle del Producto':'Editar Producto';
      habilitar(!soloVer); document.getElementById('prod-guardar').style.display=soloVer?'none':''; abrir();
    });
  }

  function guardar(){
    if(!form.elements['nombre'].value.trim()){ Servinet.error('El nombre es obligatorio.'); return; }
    var fd=new FormData(form); fd.append('accion','guardar');
    var btn=document.getElementById('prod-guardar'); btn.disabled=true;
    Servinet.ajax('ajax/productos.php', fd).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo guardar'); return; }
      cerrar(); Servinet.toast(r.mensaje); cargar();
    });
  }

  function eliminar(id,nombre){
    Servinet.confirmar('Se eliminará el producto "'+nombre+'". Esta acción no se puede deshacer.', '¿Eliminar producto?').then(function(ok){
      if(!ok) return;
      Servinet.ajax('ajax/productos.php', { accion:'eliminar', id:id }).then(function(r){
        if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo eliminar'); return; }
        Servinet.toast(r.mensaje); cargar();
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function(){
    var nb=document.getElementById('prod-nuevo'); if(nb) nb.addEventListener('click', nuevo);
    document.getElementById('prod-guardar').addEventListener('click', guardar);
    document.querySelectorAll('.prod-cerrar').forEach(function(b){ b.addEventListener('click', cerrar); });
    modal.addEventListener('click', function(ev){ if(ev.target===modal) cerrar(); });
    document.getElementById('prod-imagen').addEventListener('change', function(e){ var f=e.target.files[0]; if(f) preview(URL.createObjectURL(f)); });

    var t=null, buscar=document.getElementById('prod-buscar');
    buscar.addEventListener('input', function(){ clearTimeout(t); t=setTimeout(function(){ estado.q=buscar.value.trim(); estado.pagina=1; cargar(); },350); });
    document.getElementById('prod-cat').addEventListener('change', function(e){ estado.categoria=e.target.value; estado.pagina=1; cargar(); });
    document.getElementById('prod-marca').addEventListener('change', function(e){ estado.marca=e.target.value; estado.pagina=1; cargar(); });
    document.getElementById('prod-excel').addEventListener('click', function(){ window.location.href='ajax/productos.php?accion=exportar&q='+encodeURIComponent(estado.q)+'&categoria='+encodeURIComponent(estado.categoria)+'&marca='+encodeURIComponent(estado.marca); });

    pintarPaginacion(); enlazar();
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
