<?php
/**
 * =====================================================================
 *  SERVINET · reparaciones.php
 *  Servicio técnico — copia EXACTA de reparaciones.html, 100% funcional:
 *  órdenes con CRUD real, cambio de estado con línea de tiempo
 *  (historial), técnicos, filtros, paginación e impresión de la orden.
 * =====================================================================
 */
define('SVN_REPARACIONES_INCLUDE', true);
require_once __DIR__ . '/ajax/reparaciones.php';

$titulo_pagina = 'Reparaciones';
$modulo_actual = 'reparaciones';

$K = rep_kpis();
list($filas, $total) = rep_listar('', 'Todos', 'Todos', 1, 10);
$paginas   = max(1, (int) ceil($total / 10));
$rangeText = $total ? 'Mostrando 1-' . min(10, $total) . " de $total órdenes" : 'Sin resultados';
$L = rep_listas();

$puedeCrear = puede('reparaciones', 'crear');

require_once __DIR__ . '/includes/header.php';
$IN='margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:9px 11px;font-family:inherit;font-size:13px;outline:none;';
$LB='font-size:11.5px;font-weight:700;color:var(--text2);';
$estados=['Recibido','En diagnóstico','En reparación','Esperando repuestos','Reparado','Entregado','Cancelado'];
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Reparaciones</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Reparaciones</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Servicio técnico · seguimiento de equipos</p>
    </div>
    <div style="display:flex;gap:9px;flex-wrap:wrap;">
        <button type="button" id="rep-export" style="display:inline-flex;align-items:center;gap:7px;background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:10px 14px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-box-arrow-up" style="color:#3B82F6;"></i>Exportar</button>
        <?php if ($puedeCrear): ?>
        <button type="button" id="rep-nuevo" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:10px 16px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);"><i class="bi bi-plus-lg"></i>Nueva Reparación</button>
        <?php endif; ?>
    </div>
</div>

<!-- KPIs -->
<div class="svn-kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;">
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#64748B,#94A3B8);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(100,116,139,.3);"><i class="bi bi-box-arrow-in-down"></i></div><div style="flex:1;"><div id="kpi-rep-recibidos" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['recibidos']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Recibidos Hoy</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(139,92,246,.3);"><i class="bi bi-tools"></i></div><div style="flex:1;"><div id="kpi-rep-reparando" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['reparando']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">En Reparación</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#10B981,#34D399);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(16,185,129,.3);"><i class="bi bi-check2-circle"></i></div><div style="flex:1;"><div id="kpi-rep-listos" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['listos']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Listos para Entrega</div></div></div>
    <div class="svn-card" style="border-radius:14px;padding:18px;display:flex;align-items:center;gap:14px;"><div style="width:48px;height:48px;border-radius:13px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;box-shadow:0 8px 16px rgba(13,202,168,.3);"><i class="bi bi-bag-check"></i></div><div style="flex:1;"><div id="kpi-rep-entregados" style="font-size:22px;font-weight:800;color:var(--text);"><?= number_format($K['entregados']) ?></div><div style="font-size:12.5px;color:var(--text2);font-weight:600;">Entregados (semana)</div></div></div>
</div>

<!-- filtros -->
<div class="svn-card" style="border-radius:16px;padding:16px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
    <div style="display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:11px;padding:10px 14px;flex:1;min-width:220px;"><i class="bi bi-search" style="color:var(--text2);font-size:14px;"></i><input type="text" id="rep-buscar" placeholder="Buscar por orden, cliente, equipo o serie…" autocomplete="off" style="border:none;background:transparent;outline:none;width:100%;font-family:inherit;font-size:13px;color:var(--text);"></div>
    <select id="rep-estado" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;"><option value="Todos">Todos los estados</option><?php foreach ($estados as $e): ?><option><?= e($e) ?></option><?php endforeach; ?></select>
    <select id="rep-tecnico" style="border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:11px;padding:10px 12px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;"><option value="Todos">Todos los técnicos</option><?php foreach ($L['tecnicos'] as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['nombre']) ?></option><?php endforeach; ?></select>
</div>

<!-- tabla -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;">
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:1180px;">
            <thead><tr style="background:var(--bg);">
                <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Orden</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Cliente</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Equipo / Marca / Modelo</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Serie</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Problema</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Técnico</th>
                <th style="padding:13px 12px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Estado</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Ingreso</th>
                <th style="padding:13px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Entrega</th>
                <th style="padding:13px 16px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text2);">Acciones</th>
            </tr></thead>
            <tbody id="rep-tbody"><?= rep_render_filas($filas) ?></tbody>
        </table>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:14px 18px;border-top:1px solid var(--border);">
        <div id="rep-rango" style="font-size:12.5px;color:var(--text2);font-weight:600;"><?= e($rangeText) ?></div>
        <div id="rep-paginacion" style="display:flex;align-items:center;gap:6px;"></div>
    </div>
</div>

<!-- ============ MODAL Reparación ============ -->
<div id="rep-modal" style="display:none;position:fixed;inset:0;z-index:90;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:860px;max-width:100%;max-height:92vh;display:flex;flex-direction:column;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);">
            <div style="display:flex;align-items:center;gap:12px;"><div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px;"><i class="bi bi-tools"></i></div><div><div id="rep-modal-titulo" style="font-size:18px;font-weight:800;color:var(--text);">Nueva Reparación</div><div style="font-size:12px;color:var(--text2);">Recepción y seguimiento del equipo</div></div></div>
            <button type="button" class="rep-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="rep-form" style="padding:22px;overflow-y:auto;flex:1;display:flex;flex-direction:column;gap:20px;">
            <input type="hidden" name="id" id="rep-id">
            <!-- Cliente -->
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-person"></i> Cliente</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Cliente registrado</label>
                        <div style="display:flex;gap:8px;align-items:flex-end;">
                            <div id="rep-cli-combo" style="position:relative;flex:1;min-width:0;">
                                <input type="hidden" id="rep-cliente-sel" value="0">
                                <input type="text" id="rep-cli-input" autocomplete="off" placeholder="— Cliente nuevo / de paso —" style="<?= $IN ?>cursor:pointer;">
                                <div id="rep-cli-lista" style="display:none;position:absolute;z-index:5;top:100%;left:0;right:0;margin-top:4px;max-height:230px;overflow-y:auto;background:var(--surface);border:1px solid var(--border);border-radius:10px;box-shadow:0 12px 30px rgba(8,12,24,.25);"></div>
                            </div>
                            <?php if (puede('clientes', 'crear')): ?>
                            <button type="button" id="rep-add-cliente" title="Agregar un cliente nuevo" style="flex-shrink:0;display:inline-flex;align-items:center;gap:6px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:12.5px;padding:9px 13px;border-radius:10px;cursor:pointer;font-family:inherit;white-space:nowrap;box-shadow:0 6px 13px rgba(13,202,168,.3);"><i class="bi bi-person-plus"></i> Agregar Cliente</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div><label style="<?= $LB ?>">Teléfono</label><input name="cliente_telefono" placeholder="809-000-0000" style="<?= $IN ?>"></div>
                    <div style="grid-column:span 3;"><label style="<?= $LB ?>">Nombre del cliente *</label><input name="cliente_nombre" required placeholder="Juan Martínez" style="<?= $IN ?>"></div>
                </div>
            </div>
            <!-- Equipo -->
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-pc-display"></i> Equipo</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                    <div><label style="<?= $LB ?>">Código</label><input id="rep-codigo" readonly placeholder="(automático)" style="<?= $IN ?>opacity:.7;"></div>
                    <div><label style="<?= $LB ?>">Tipo</label><select name="equipo_tipo" style="<?= $IN ?>cursor:pointer;"><?php foreach (['Televisor','Laptop','Monitor','Tablet','Celular','Audio','Consola','Otro'] as $t): ?><option><?= $t ?></option><?php endforeach; ?></select></div>
                    <div><label style="<?= $LB ?>">Marca</label><input name="marca" placeholder="LG" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Modelo</label><input name="modelo" placeholder="OLED55" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Número de serie</label><input name="serie" placeholder="SN-000000" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Color</label><input name="color" placeholder="Negro" style="<?= $IN ?>"></div>
                    <div style="grid-column:span 3;"><label style="<?= $LB ?>">Accesorios recibidos</label><input name="accesorios" placeholder="Control, cable de poder, base…" style="<?= $IN ?>"></div>
                </div>
            </div>
            <!-- Problema -->
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-exclamation-diamond"></i> Problema y diagnóstico</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr;gap:13px;">
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Reportado por el cliente</label><input name="problema" placeholder="Ej: no enciende" style="<?= $IN ?>"></div>
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Descripción técnica inicial</label><textarea name="descripcion_tecnica" rows="2" placeholder="Observaciones del recibo del equipo…" style="<?= $IN ?>resize:vertical;"></textarea></div>
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Observaciones</label><input name="observaciones" placeholder="Estado físico, rayones, etc." style="<?= $IN ?>"></div>
                </div>
            </div>
            <!-- Asignación -->
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-person-gear"></i> Asignación</div>
                <div class="svn-modalgrid" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:13px;">
                    <div><label style="<?= $LB ?>">Técnico asignado</label><select name="tecnico_id" style="<?= $IN ?>cursor:pointer;"><option value="0">— Sin asignar —</option><?php foreach ($L['tecnicos'] as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['nombre']) ?></option><?php endforeach; ?></select></div>
                    <div><label style="<?= $LB ?>">Estado</label><select name="estado" style="<?= $IN ?>cursor:pointer;"><?php foreach ($estados as $e): ?><option><?= e($e) ?></option><?php endforeach; ?></select></div>
                    <div><label style="<?= $LB ?>">Prioridad</label><select name="prioridad" style="<?= $IN ?>cursor:pointer;"><option>Baja</option><option selected>Normal</option><option>Alta</option><option>Urgente</option></select></div>
                    <div><label style="<?= $LB ?>">Ubicación del equipo</label><input name="ubicacion" placeholder="Estante A-3" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Costo estimado (RD$)</label><input name="costo_estimado" type="number" step="0.01" placeholder="0.00" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Fecha estimada de entrega</label><input name="fecha_estimada" type="date" style="<?= $IN ?>"></div>
                </div>
            </div>
            <!-- Línea de tiempo (solo al editar/ver) -->
            <div id="rep-timeline-wrap" style="display:none;">
                <div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:#0DCAA8;margin-bottom:10px;"><i class="bi bi-clock-history"></i> Historial</div>
                <div id="rep-timeline" style="display:flex;flex-direction:column;gap:0;"></div>
            </div>
        </form>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);">
            <button type="button" class="rep-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button>
            <button type="button" id="rep-imprimir-modal" style="display:none;align-items:center;gap:7px;background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;"><i class="bi bi-printer"></i>Imprimir</button>
            <button type="button" id="rep-guardar" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Registrar Reparación</button>
        </div>
    </div>
</div>

<!-- ============ MODAL Cambiar Estado ============ -->
<div id="rep-est-modal" style="display:none;position:fixed;inset:0;z-index:91;background:rgba(8,12,24,.55);align-items:center;justify-content:center;padding:20px;">
    <div style="width:440px;max-width:100%;background:var(--surface);border-radius:18px;box-shadow:0 24px 60px rgba(8,12,24,.4);overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border);"><h3 style="margin:0;font-size:16px;font-weight:800;color:var(--text);">Cambiar estado</h3><button type="button" class="rep-est-cerrar" style="width:32px;height:32px;border:none;border-radius:9px;background:var(--hover);color:var(--text);cursor:pointer;font-size:15px;"><i class="bi bi-x-lg"></i></button></div>
        <div style="padding:22px;display:flex;flex-direction:column;gap:13px;">
            <input type="hidden" id="rep-est-id">
            <div><label style="<?= $LB ?>">Nuevo estado</label><select id="rep-est-sel" style="<?= $IN ?>cursor:pointer;"><?php foreach ($estados as $e): ?><option><?= e($e) ?></option><?php endforeach; ?></select></div>
            <div><label style="<?= $LB ?>">Nota / observación</label><textarea id="rep-est-nota" rows="2" placeholder="Ej: Se reemplazó la fuente de poder" style="<?= $IN ?>resize:vertical;"></textarea></div>
        </div>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:16px 22px;border-top:1px solid var(--border);"><button type="button" class="rep-est-cerrar" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13.5px;padding:11px 18px;border-radius:11px;cursor:pointer;font-family:inherit;">Cancelar</button><button type="button" id="rep-est-guardar" style="background:linear-gradient(135deg,#8B5CF6,#6366F1);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;">Actualizar</button></div>
    </div>
</div>

<!-- ============ MODAL CLIENTE (compartido, 5 pestañas) ============ -->
<?php require_once __DIR__ . '/includes/cliente_modal.php'; ?>

<?php
$clientesJs = array_map(static function ($c) {
    return ['id' => (int) $c['id'], 'nombre' => $c['nombre'], 'tel' => ($c['telefono'] ?: $c['celular'])];
}, $L['clientes']);
$cfg=json_encode(['paginas'=>$paginas,'clientes'=>$clientesJs],JSON_UNESCAPED_UNICODE);
$scripts_extra = <<<HTML
<script>
(function(){
  const CFG={$cfg};
  const \$=function(id){return document.getElementById(id);};
  let estado={q:'',estado:'Todos',tecnico:'Todos',pagina:1,paginas:CFG.paginas};
  const tbody=\$('rep-tbody'), modal=\$('rep-modal'), estModal=\$('rep-est-modal'), form=\$('rep-form');
  const COLORES={'Recibido':'#64748B','En diagnóstico':'#3B82F6','En reparación':'#8B5CF6','Esperando repuestos':'#F59E0B','Reparado':'#10B981','Entregado':'#0DCAA8','Cancelado':'#EF4444'};

  function setT(id,v){ var el=\$(id); if(el) el.textContent=v; }
  function val(name,v){ if(form.elements[name]!==undefined) form.elements[name].value=(v==null?'':v); }

  /* ---- Buscador filtrable de clientes (combobox propio, sin librerías) ---- */
  var repCliente=(function(){
    var data=[];
    function input(){ return \$('rep-cli-input'); }
    function hidden(){ return \$('rep-cliente-sel'); }
    function caja(){ return \$('rep-cli-lista'); }
    function esc(s){ var d=document.createElement('div'); d.textContent=(s==null?'':s); return d.innerHTML; }
    function find(id){ for(var i=0;i<data.length;i++){ if(String(data[i].id)===String(id)) return data[i]; } return null; }
    function init(arr){ data=(arr||[]).slice(); }
    function add(id,nombre,tel){ if(!find(id)) data.unshift({id:id,nombre:nombre,tel:tel||''}); }
    function mostrarSeleccion(){ var id=hidden().value, c; if(!id||String(id)==='0'){ input().value=''; } else { c=find(id); input().value=c?c.nombre:''; } }
    function set(id,fillContact){
      hidden().value=(id==null?0:id);
      if(!id||String(id)==='0'){ input().value=''; }
      else { var c=find(id); input().value=c?c.nombre:''; if(fillContact&&c){ val('cliente_nombre',c.nombre); val('cliente_telefono',c.tel); } }
      cerrar();
    }
    function item(id,nombre,tel){ return '<div data-cid="'+esc(id)+'" style="padding:9px 12px;cursor:pointer;font-size:13px;color:var(--text);border-bottom:1px solid var(--border);">'+esc(nombre)+(tel?' <span style="color:var(--text2);font-size:11.5px;">· '+esc(tel)+'</span>':'')+'</div>'; }
    function render(filtro){
      var f=(filtro||'').toLowerCase(), html=item('0','— Cliente nuevo / de paso —');
      data.forEach(function(c){ if(!f||(c.nombre||'').toLowerCase().indexOf(f)>=0||(c.tel||'').toLowerCase().indexOf(f)>=0) html+=item(c.id,c.nombre,c.tel); });
      caja().innerHTML=html;
      caja().querySelectorAll('[data-cid]').forEach(function(el){
        el.addEventListener('mouseenter',function(){ el.style.background='var(--hover)'; });
        el.addEventListener('mouseleave',function(){ el.style.background=''; });
        el.addEventListener('mousedown',function(ev){ ev.preventDefault(); set(el.getAttribute('data-cid'),true); });
      });
    }
    function abrir(){ render(''); caja().style.display='block'; }
    function cerrar(){ caja().style.display='none'; }
    function bind(){
      var inp=input(); if(!inp) return;
      inp.addEventListener('focus', abrir);
      inp.addEventListener('input', function(){ render(inp.value); caja().style.display='block'; });
      inp.addEventListener('blur', function(){ setTimeout(function(){ cerrar(); mostrarSeleccion(); },150); });
    }
    return { init:init, add:add, set:set, bind:bind };
  })();

  function cargar(){
    Servinet.ajax('ajax/reparaciones.php',{accion:'listar',q:estado.q,estado:estado.estado,tecnico:estado.tecnico,pagina:estado.pagina}).then(function(r){
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'Error'); return; }
      var d=r.datos; tbody.innerHTML=d.html;
      setT('kpi-rep-recibidos',Number(d.kpis.recibidos).toLocaleString());
      setT('kpi-rep-reparando',Number(d.kpis.reparando).toLocaleString());
      setT('kpi-rep-listos',Number(d.kpis.listos).toLocaleString());
      setT('kpi-rep-entregados',Number(d.kpis.entregados).toLocaleString());
      setT('rep-rango',d.rangeText);
      estado.pagina=d.pagina; estado.paginas=d.paginas; paginar(); enlazar();
    });
  }
  function paginar(){
    var c=\$('rep-paginacion'),h='';
    var btn=function(l,pg,dis,act){return '<button '+(dis?'disabled':'')+' data-pg="'+pg+'" style="min-width:32px;height:32px;padding:0 8px;border-radius:9px;cursor:'+(dis?'default':'pointer')+';font-weight:700;font-size:13px;border:1px solid '+(act?'#0DCAA8':'var(--border)')+';background:'+(act?'linear-gradient(135deg,#0DCAA8,#00B894)':'var(--surface)')+';color:'+(act?'#fff':'var(--text)')+';opacity:'+(dis?'.5':'1')+';">'+l+'</button>';};
    h+=btn('<i class="bi bi-chevron-left"></i>',estado.pagina-1,estado.pagina<=1,false);
    for(var p=1;p<=estado.paginas;p++){ if(estado.paginas>7&&p>2&&p<estado.paginas-1&&Math.abs(p-estado.pagina)>1){ if(p===3)h+='<span style="color:var(--text2);padding:0 4px;">…</span>'; continue;} h+=btn(p,p,false,p===estado.pagina);}
    h+=btn('<i class="bi bi-chevron-right"></i>',estado.pagina+1,estado.pagina>=estado.paginas,false);
    c.innerHTML=h; c.querySelectorAll('button[data-pg]').forEach(function(b){ b.addEventListener('click',function(){var pg=parseInt(b.getAttribute('data-pg')); if(pg>=1&&pg<=estado.paginas){estado.pagina=pg;cargar();}}); });
  }
  function enlazar(){
    tbody.querySelectorAll('.rep-ver,.rep-editar').forEach(function(b){ b.addEventListener('click',function(){ abrirEditar(b.getAttribute('data-id'), b.classList.contains('rep-ver')); }); });
    tbody.querySelectorAll('.rep-estado').forEach(function(b){ b.addEventListener('click',function(){ abrirEstado(b.getAttribute('data-id'), b.getAttribute('data-estado')); }); });
    tbody.querySelectorAll('.rep-imprimir').forEach(function(b){ b.addEventListener('click',function(){ imprimir(b.getAttribute('data-id')); }); });
  }

  function abrir(){ modal.style.display='flex'; }
  function cerrar(){ modal.style.display='none'; }
  function habilitar(si){ Array.prototype.forEach.call(form.elements,function(el){ el.disabled=!si; }); }

  function nuevo(){
    form.reset(); \$('rep-id').value=''; \$('rep-codigo').value=''; repCliente.set(0);
    \$('rep-modal-titulo').textContent='Nueva Reparación';
    \$('rep-timeline-wrap').style.display='none'; \$('rep-imprimir-modal').style.display='none';
    \$('rep-guardar').style.display=''; habilitar(true); abrir();
  }
  function abrirEditar(id,soloVer){
    Servinet.ajax('ajax/reparaciones.php',{accion:'obtener',id:id}).then(function(r){
      if(!r||!r.ok){ Servinet.error('No encontrada'); return; }
      var x=r.datos; form.reset();
      \$('rep-id').value=x.id; \$('rep-codigo').value=x.equipo_codigo||x.orden||'';
      repCliente.set(x.cliente_id||0);
      ['cliente_nombre','cliente_telefono','equipo_tipo','marca','modelo','serie','color','accesorios','problema','descripcion_tecnica','observaciones','tecnico_id','prioridad','ubicacion','costo_estimado','estado'].forEach(function(k){ val(k,x[k]); });
      val('fecha_estimada',(x.fecha_estimada||'').slice(0,10));
      // timeline
      var tl=\$('rep-timeline'); var hist=x.historial||[];
      tl.innerHTML = hist.length ? hist.map(function(h,i){
        var col=COLORES[h.estado]||'#64748B';
        return '<div style="display:flex;gap:12px;">'
          +'<div style="display:flex;flex-direction:column;align-items:center;"><div style="width:12px;height:12px;border-radius:50%;background:'+col+';margin-top:4px;"></div>'+(i<hist.length-1?'<div style="width:2px;flex:1;background:var(--border);"></div>':'')+'</div>'
          +'<div style="padding-bottom:14px;"><div style="font-weight:700;font-size:13px;color:'+col+';">'+h.estado+'</div><div style="font-size:12px;color:var(--text2);">'+(h.nota||'')+'</div><div style="font-size:11px;color:var(--text2);margin-top:2px;">'+h.fecha+(h.usuario?(' · '+h.usuario):'')+'</div></div></div>';
      }).join('') : '<div style="color:var(--text2);font-size:12.5px;">Sin historial.</div>';
      \$('rep-timeline-wrap').style.display='';
      \$('rep-modal-titulo').textContent=soloVer?('Orden '+x.orden):('Editar '+x.orden);
      habilitar(!soloVer);
      \$('rep-guardar').style.display=soloVer?'none':'';
      \$('rep-imprimir-modal').style.display=soloVer?'inline-flex':'none';
      \$('rep-imprimir-modal').onclick=function(){ imprimir(x.id); };
      abrir();
    });
  }
  function guardar(){
    if(!form.elements['cliente_nombre'].value.trim()){ Servinet.error('Indica el nombre del cliente.'); return; }
    var datos={accion:'guardar'};
    Array.prototype.forEach.call(form.elements,function(el){ if(el.name) datos[el.name]=el.value; });
    datos.cliente_id=\$('rep-cliente-sel').value;
    var btn=\$('rep-guardar'); btn.disabled=true;
    Servinet.ajax('ajax/reparaciones.php',datos).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo guardar'); return; }
      cerrar(); Servinet.toast(r.mensaje); cargar();
    });
  }

  function abrirEstado(id,actual){ \$('rep-est-id').value=id; \$('rep-est-sel').value=actual; \$('rep-est-nota').value=''; estModal.style.display='flex'; }
  function cerrarEstado(){ estModal.style.display='none'; }
  function guardarEstado(){
    var btn=\$('rep-est-guardar'); btn.disabled=true;
    Servinet.ajax('ajax/reparaciones.php',{accion:'estado',id:\$('rep-est-id').value,estado:\$('rep-est-sel').value,nota:\$('rep-est-nota').value}).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo actualizar'); return; }
      cerrarEstado(); Servinet.toast(r.mensaje); cargar();
    });
  }

  function imprimir(id){
    window.open('imprimir.php?tipo=reparacion&id='+id+'&print=1','_blank');
  }

  document.addEventListener('DOMContentLoaded', function(){
    var nb=\$('rep-nuevo'); if(nb) nb.addEventListener('click', nuevo);
    \$('rep-guardar').addEventListener('click', guardar);
    document.querySelectorAll('.rep-cerrar').forEach(function(b){ b.addEventListener('click', cerrar); });
    modal.addEventListener('click', function(ev){ if(ev.target===modal) cerrar(); });
    repCliente.init(CFG.clientes||[]); repCliente.bind();
    var addCli=\$('rep-add-cliente');
    if(addCli) addCli.addEventListener('click', function(){
      ClienteModal.nuevo(function(cli){
        if(cli&&cli.id){ repCliente.add(cli.id, cli.nombre, cli.telefono); repCliente.set(cli.id, true); }
      });
    });
    \$('rep-est-guardar').addEventListener('click', guardarEstado);
    document.querySelectorAll('.rep-est-cerrar').forEach(function(b){ b.addEventListener('click', cerrarEstado); });
    estModal.addEventListener('click', function(ev){ if(ev.target===estModal) cerrarEstado(); });
    \$('rep-export').addEventListener('click', function(){ window.print(); });

    var t=null; \$('rep-buscar').addEventListener('input', function(){ clearTimeout(t); t=setTimeout(function(){ estado.q=\$('rep-buscar').value.trim(); estado.pagina=1; cargar(); },300); });
    \$('rep-estado').addEventListener('change', function(){ estado.estado=\$('rep-estado').value; estado.pagina=1; cargar(); });
    \$('rep-tecnico').addEventListener('change', function(){ estado.tecnico=\$('rep-tecnico').value; estado.pagina=1; cargar(); });
    paginar(); enlazar();
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
