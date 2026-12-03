<?php
/**
 * =====================================================================
 *  SERVINET · configuracion.php
 *  Configuración — réplica EXACTA de configuracion.html (pestañas
 *  verticales: Empresa, Parámetros, Comprobantes Fiscales, Inteligencia
 *  Artificial y Respaldo). 100% funcional contra la base de datos:
 *  guarda en `empresa` y `configuracion`, sube logo/certificado, crea
 *  respaldos descargables y restaura desde un .sql.
 * =====================================================================
 */
define('SVN_CONFIGURACION_INCLUDE', true);
require_once __DIR__ . '/ajax/configuracion.php';

$titulo_pagina = 'Configuración';
$modulo_actual = 'configuracion';

$DATA = cfg_obtener();
$E = $DATA['empresa']; $C = $DATA['config'];
function cfgv($C, $k, $d = '') { return ($C[$k] ?? '') !== '' ? $C[$k] : $d; }

require_once __DIR__ . '/includes/header.php';
$IN  = 'margin-top:5px;width:100%;border:1px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:10px 12px;font-family:inherit;font-size:13px;outline:none;';
$LB  = 'font-size:11.5px;font-weight:700;color:var(--text2);';
$puedeEditar = puede('configuracion', 'editar');
$logoUrl = !empty($E['logo']) ? asset('img/' . rawurlencode($E['logo'])) : '';
$temaActual = cfgv($C, 'tema_default', 'claro');
$fmtActual  = cfgv($C, 'formato_fecha', 'd/m/Y');
$decActual  = cfgv($C, 'decimales', '2');
$mant = cfgv($C, 'modo_mantenimiento', '0') === '1';
$iaOn = cfgv($C, 'ia_activa', '1') === '1';
$ecfOn = cfgv($C, 'dgii_ecf_activo', '1') === '1';
?>
<style>
  .svn-cfg{ display:flex; gap:18px; align-items:flex-start; }
  .svn-cfgtabs{ width:230px; flex-shrink:0; display:flex; flex-direction:column; gap:6px; }
  .cfg-tab{ display:flex; align-items:center; gap:10px; padding:12px 15px; border-radius:11px; cursor:pointer; font-family:inherit; font-size:13.5px; font-weight:700; text-align:left; white-space:nowrap; background:var(--surface); color:var(--text); border:1px solid var(--border); }
  .cfg-tab.active{ background:linear-gradient(135deg,#0DCAA8,#00B894); color:#fff; border-color:#0DCAA8; box-shadow:0 8px 16px rgba(13,202,168,.28); }
  .cfg-toggle{ position:relative; width:44px; height:24px; border-radius:13px; border:none; cursor:pointer; background:#CBD5E1; transition:background .15s; padding:0; flex-shrink:0; }
  .cfg-toggle.on{ background:#0DCAA8; }
  .cfg-toggle .knob{ position:absolute; top:3px; left:3px; width:18px; height:18px; border-radius:50%; background:#fff; transition:left .15s; box-shadow:0 1px 2px rgba(0,0,0,.3); }
  .cfg-toggle.on .knob{ left:23px; }
  .svn-grid2{ display:grid; grid-template-columns:1fr 1fr; gap:14px; }
  @media (max-width:760px){ .svn-cfg{ flex-direction:column; } .svn-cfgtabs{ width:100%; flex-direction:row; flex-wrap:wrap; } .svn-grid2{ grid-template-columns:1fr; } }
</style>

<!-- encabezado -->
<div>
    <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Configuración</span></div>
    <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Configuración</h1>
    <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Parámetros generales del sistema</p>
</div>

<div class="svn-cfg">
    <!-- tabs verticales -->
    <div class="svn-cfgtabs">
        <button class="cfg-tab active" data-tab="empresa"><i class="bi bi-building"></i> Empresa</button>
        <button class="cfg-tab" data-tab="params"><i class="bi bi-sliders"></i> Parámetros</button>
        <button class="cfg-tab" data-tab="fiscal"><i class="bi bi-receipt"></i> Comprobantes Fiscales</button>
        <button class="cfg-tab" data-tab="ia"><i class="bi bi-robot"></i> Inteligencia Artificial</button>
        <button class="cfg-tab" data-tab="backup"><i class="bi bi-cloud-arrow-up"></i> Respaldo</button>
    </div>

    <!-- contenido -->
    <div style="flex:1;min-width:0;background:var(--surface);border:1px solid var(--border);border-radius:16px;box-shadow:var(--shadow);overflow:hidden;">

        <!-- ===== EMPRESA ===== -->
        <div class="cfg-pane" data-pane="empresa" style="padding:22px;">
            <h3 style="margin:0 0 18px;font-size:16px;font-weight:800;color:var(--text);">Datos de la Empresa</h3>
            <form id="form-emp" enctype="multipart/form-data">
                <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;">
                    <div id="emp-logo-box" style="width:72px;height:72px;border-radius:18px;background:<?= $logoUrl ? '#fff' : 'linear-gradient(135deg,#0DCAA8,#00B894)' ?>;display:flex;align-items:center;justify-content:center;box-shadow:0 8px 18px rgba(13,202,168,.35);overflow:hidden;">
                        <?php if ($logoUrl): ?><img id="emp-logo-img" src="<?= e($logoUrl) ?>" style="width:100%;height:100%;object-fit:cover;"><?php else: ?><i id="emp-logo-ic" class="bi bi-cpu-fill" style="color:#fff;font-size:34px;"></i><?php endif; ?>
                    </div>
                    <div>
                        <label for="emp-logo-file" style="display:inline-flex;align-items:center;gap:7px;background:var(--bg);border:1px dashed var(--border);color:var(--text2);font-weight:700;font-size:12.5px;padding:9px 14px;border-radius:10px;cursor:pointer;"><i class="bi bi-upload"></i> Subir logo</label>
                        <input id="emp-logo-file" name="logo" type="file" accept="image/*" style="display:none;">
                        <div style="font-size:11.5px;color:var(--text2);margin-top:6px;">PNG o JPG · máx. 2MB</div>
                    </div>
                </div>
                <div class="svn-grid2">
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Nombre de la empresa</label><input name="nombre" value="<?= e(cfgv($E,'nombre',EMPRESA_NOMBRE)) ?>" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">RNC</label><input name="rnc" value="<?= e(cfgv($E,'rnc',EMPRESA_RNC)) ?>" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Teléfono</label><input name="telefono" value="<?= e(cfgv($E,'telefono',EMPRESA_TEL)) ?>" style="<?= $IN ?>"></div>
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Dirección</label><input name="direccion" value="<?= e(cfgv($E,'direccion')) ?>" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Email</label><input name="email" value="<?= e(cfgv($E,'email',EMPRESA_EMAIL)) ?>" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Teléfono 2 (taller)</label><input name="telefono2" value="<?= e(cfgv($E,'telefono2')) ?>" style="<?= $IN ?>"></div>
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Sitio web</label><input name="web" value="<?= e(cfgv($E,'web')) ?>" style="<?= $IN ?>"></div>
                </div>
            </form>
            <?php if ($puedeEditar): ?><div style="display:flex;justify-content:flex-end;margin-top:20px;"><button type="button" class="cfg-save" data-form="form-emp" data-accion="guardar_empresa" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Guardar Cambios</button></div><?php endif; ?>
        </div>

        <!-- ===== PARÁMETROS ===== -->
        <div class="cfg-pane" data-pane="params" style="padding:22px;display:none;">
            <h3 style="margin:0 0 18px;font-size:16px;font-weight:800;color:var(--text);">Parámetros del Sistema</h3>
            <form id="form-params" enctype="multipart/form-data">
                <input type="hidden" name="grupo" value="sistema">
                <input type="hidden" name="modo_mantenimiento" id="inp-mant" value="<?= $mant?'1':'0' ?>">
                <div class="svn-grid2">
                    <div><label style="<?= $LB ?>">Moneda</label><select name="moneda_nombre" style="<?= $IN ?>cursor:pointer;"><option <?= cfgv($C,'moneda_nombre','Peso Dominicano (RD$)')==='Peso Dominicano (RD$)'?'selected':'' ?>>Peso Dominicano (RD$)</option><option <?= cfgv($C,'moneda_nombre')==='Dólar (US$)'?'selected':'' ?>>Dólar (US$)</option></select></div>
                    <div><label style="<?= $LB ?>">Símbolo</label><input name="moneda_simbolo" value="<?= e(cfgv($C,'moneda_simbolo','RD$')) ?>" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">ITBIS (%)</label><input name="itbis_porcentaje" type="number" step="0.01" value="<?= e(cfgv($C,'itbis_porcentaje','18')) ?>" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Decimales</label><select name="decimales" style="<?= $IN ?>cursor:pointer;"><?php foreach (['2','0','4'] as $dd): ?><option <?= $decActual===$dd?'selected':'' ?>><?= $dd ?></option><?php endforeach; ?></select></div>
                    <div><label style="<?= $LB ?>">Formato de fecha</label><select name="formato_fecha" style="<?= $IN ?>cursor:pointer;"><option value="d/m/Y" <?= $fmtActual==='d/m/Y'?'selected':'' ?>>DD/MM/AAAA</option><option value="m/d/Y" <?= $fmtActual==='m/d/Y'?'selected':'' ?>>MM/DD/AAAA</option><option value="Y-m-d" <?= $fmtActual==='Y-m-d'?'selected':'' ?>>AAAA-MM-DD</option></select></div>
                    <div><label style="<?= $LB ?>">Tema por defecto</label><select name="tema_default" style="<?= $IN ?>cursor:pointer;"><option value="claro" <?= $temaActual==='claro'?'selected':'' ?>>Claro</option><option value="oscuro" <?= $temaActual==='oscuro'?'selected':'' ?>>Oscuro</option><option value="auto" <?= $temaActual==='auto'?'selected':'' ?>>Automático</option></select></div>
                </div>
                <div style="margin-top:16px;display:flex;align-items:center;justify-content:space-between;background:var(--bg);border:1px solid var(--border);border-radius:12px;padding:14px 16px;">
                    <div><div style="font-size:13.5px;font-weight:700;color:var(--text);">Modo mantenimiento</div><div style="font-size:12px;color:var(--text2);">Bloquea el acceso al sistema a usuarios no administradores</div></div>
                    <button type="button" class="cfg-toggle <?= $mant?'on':'' ?>" data-target="inp-mant"><span class="knob"></span></button>
                </div>
            </form>
            <?php if ($puedeEditar): ?><div style="display:flex;justify-content:flex-end;margin-top:20px;"><button type="button" class="cfg-save" data-form="form-params" data-accion="guardar_config" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Guardar Cambios</button></div><?php endif; ?>
        </div>

        <!-- ===== FISCAL ===== -->
        <div class="cfg-pane" data-pane="fiscal" style="padding:22px;display:none;">
            <h3 style="margin:0 0 18px;font-size:16px;font-weight:800;color:var(--text);">Comprobantes Fiscales (DGII)</h3>
            <a href="<?= url('facturacion.php') ?>" style="text-decoration:none;display:flex;align-items:center;gap:13px;background:rgba(13,202,168,.07);border:1px solid rgba(13,202,168,.25);border-radius:12px;padding:14px 16px;margin-bottom:18px;">
                <div style="width:40px;height:40px;border-radius:11px;background:rgba(13,202,168,.15);color:#0DCAA8;display:flex;align-items:center;justify-content:center;font-size:18px;"><i class="bi bi-receipt-cutoff"></i></div>
                <div style="flex:1;"><div style="font-size:13.5px;font-weight:700;color:var(--text);">Secuencias NCF</div><div style="font-size:12px;color:var(--text2);">Administra los rangos autorizados por la DGII</div></div>
                <i class="bi bi-arrow-right" style="color:#0DCAA8;font-size:16px;"></i>
            </a>
            <form id="form-fiscal" enctype="multipart/form-data">
                <input type="hidden" name="grupo" value="fiscal">
                <input type="hidden" name="dgii_ecf_activo" id="inp-ecf" value="<?= $ecfOn?'1':'0' ?>">
                <div class="svn-grid2">
                    <div><label style="<?= $LB ?>">RNC Emisor</label><input name="dgii_rnc_emisor" value="<?= e(cfgv($C,'dgii_rnc_emisor',EMPRESA_RNC)) ?>" style="<?= $IN ?>"></div>
                    <div><label style="<?= $LB ?>">Ambiente e-CF</label><select name="dgii_ambiente" style="<?= $IN ?>cursor:pointer;"><option value="pruebas" <?= cfgv($C,'dgii_ambiente','pruebas')==='pruebas'?'selected':'' ?>>Pruebas (TesteCF)</option><option value="produccion" <?= cfgv($C,'dgii_ambiente')==='produccion'?'selected':'' ?>>Producción</option></select></div>
                    <div style="display:flex;align-items:center;justify-content:space-between;background:var(--bg);border:1px solid var(--border);border-radius:12px;padding:12px 14px;grid-column:span 2;"><div><div style="font-size:13px;font-weight:700;color:var(--text);">Facturación electrónica (e-CF)</div><div style="font-size:12px;color:var(--text2);">Activa la emisión de comprobantes electrónicos</div></div><button type="button" class="cfg-toggle <?= $ecfOn?'on':'' ?>" data-target="inp-ecf"><span class="knob"></span></button></div>
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">Certificado digital (.p12 / .pfx)</label>
                        <label for="cert-file" style="margin-top:5px;width:100%;display:block;border:1px dashed var(--border);background:var(--bg);color:var(--text2);border-radius:10px;padding:10px 12px;font-size:12.5px;cursor:pointer;font-weight:600;"><i class="bi bi-shield-lock"></i> <span id="cert-nombre"><?= !empty($C['dgii_certificado']) ? 'Certificado cargado ('.e($C['dgii_certificado']).')' : 'Subir certificado digital de la DGII' ?></span></label>
                        <input id="cert-file" name="certificado" type="file" accept=".p12,.pfx" style="display:none;">
                    </div>
                </div>
            </form>
            <?php if ($puedeEditar): ?><div style="display:flex;justify-content:flex-end;margin-top:20px;"><button type="button" class="cfg-save" data-form="form-fiscal" data-accion="guardar_config" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Guardar Cambios</button></div><?php endif; ?>
        </div>

        <!-- ===== IA ===== -->
        <div class="cfg-pane" data-pane="ia" style="padding:22px;display:none;">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;"><div style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-size:20px;"><i class="bi bi-robot"></i></div><div><h3 style="margin:0;font-size:16px;font-weight:800;color:var(--text);">Inteligencia Artificial</h3><p style="margin:2px 0 0;font-size:12px;color:var(--text2);">Asistente con GroqCloud (groq.com)</p></div></div>
            <form id="form-ia" enctype="multipart/form-data">
                <input type="hidden" name="grupo" value="ia">
                <input type="hidden" name="ia_activa" id="inp-ia" value="<?= $iaOn?'1':'0' ?>">
                <div style="display:flex;align-items:center;justify-content:space-between;background:var(--bg);border:1px solid var(--border);border-radius:12px;padding:14px 16px;margin-bottom:16px;">
                    <div><div style="font-size:13.5px;font-weight:700;color:var(--text);">Activar asistente de IA</div><div style="font-size:12px;color:var(--text2);">Habilita el asistente en todo el sistema</div></div>
                    <button type="button" class="cfg-toggle <?= $iaOn?'on':'' ?>" data-target="inp-ia"><span class="knob"></span></button>
                </div>
                <div class="svn-grid2">
                    <div><label style="<?= $LB ?>">Modelo</label><select name="ia_modelo" style="<?= $IN ?>cursor:pointer;"><?php foreach (['llama-3.3-70b-versatile','llama-3.1-8b-instant','mixtral-8x7b-32768','llama-3.1-70b-versatile'] as $mo): ?><option <?= cfgv($C,'ia_modelo','llama-3.3-70b-versatile')===$mo?'selected':'' ?>><?= $mo ?></option><?php endforeach; ?></select></div>
                    <div><label style="<?= $LB ?>">Clave de API (GROQ_API_KEY)</label><input type="password" name="ia_api_key" placeholder="gsk_••••••••••••••••" value="<?= e(cfgv($C,'ia_api_key')) ?>" style="<?= $IN ?>"></div>
                    <div style="grid-column:span 2;"><label style="<?= $LB ?>">URL base de la API</label><input name="ia_base_url" value="<?= e(cfgv($C,'ia_base_url','https://api.groq.com/openai/v1')) ?>" style="<?= $IN ?>"></div>
                </div>
                <div style="margin-top:14px;display:flex;align-items:center;gap:12px;background:rgba(59,130,246,.08);border:1px solid rgba(59,130,246,.25);border-radius:11px;padding:11px 14px;">
                    <i class="bi bi-shield-check" style="color:#3B82F6;font-size:16px;"></i>
                    <div style="font-size:12px;color:var(--text2);font-weight:500;">La clave se guarda de forma segura en el servidor, nunca en el código. <strong>Groq</strong> es GroqCloud (groq.com), no "Grok" de xAI.</div>
                </div>
            </form>
            <?php if ($puedeEditar): ?><div style="display:flex;justify-content:flex-end;margin-top:20px;"><button type="button" class="cfg-save" data-form="form-ia" data-accion="guardar_config" style="background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:800;font-size:13.5px;padding:11px 20px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.32);">Guardar Cambios</button></div><?php endif; ?>
        </div>

        <!-- ===== RESPALDO ===== -->
        <div class="cfg-pane" data-pane="backup" style="padding:22px;display:none;">
            <h3 style="margin:0 0 18px;font-size:16px;font-weight:800;color:var(--text);">Respaldo y Restauración</h3>
            <div class="svn-grid2">
                <div style="background:var(--bg);border:1px solid var(--border);border-radius:14px;padding:18px;text-align:center;">
                    <div style="width:48px;height:48px;margin:0 auto 12px;border-radius:13px;background:rgba(13,202,168,.13);color:#0DCAA8;display:flex;align-items:center;justify-content:center;font-size:22px;"><i class="bi bi-cloud-arrow-up-fill"></i></div>
                    <div style="font-size:14px;font-weight:700;color:var(--text);">Crear respaldo</div>
                    <div style="font-size:12px;color:var(--text2);margin:5px 0 13px;">Genera y descarga una copia completa (.sql) de la base de datos</div>
                    <button type="button" id="btn-backup" style="width:100%;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:10px;border-radius:10px;cursor:pointer;font-family:inherit;">Crear Respaldo</button>
                </div>
                <div style="background:var(--bg);border:1px solid var(--border);border-radius:14px;padding:18px;text-align:center;">
                    <div style="width:48px;height:48px;margin:0 auto 12px;border-radius:13px;background:rgba(59,130,246,.13);color:#3B82F6;display:flex;align-items:center;justify-content:center;font-size:22px;"><i class="bi bi-cloud-arrow-down-fill"></i></div>
                    <div style="font-size:14px;font-weight:700;color:var(--text);">Restaurar</div>
                    <div style="font-size:12px;color:var(--text2);margin:5px 0 13px;">Restaura el sistema desde un archivo .sql</div>
                    <label for="restore-file" style="display:block;width:100%;background:var(--surface);border:1px solid var(--border);color:var(--text);font-weight:700;font-size:13px;padding:10px;border-radius:10px;cursor:pointer;font-family:inherit;">Subir y Restaurar (.sql)</label>
                    <input id="restore-file" type="file" accept=".sql" style="display:none;">
                </div>
            </div>
            <div style="margin-top:18px;"><div style="font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:var(--text2);margin-bottom:10px;">Respaldos recientes</div>
                <div id="backups-list" style="border:1px solid var(--border);border-radius:12px;overflow:hidden;"><div style="padding:14px;text-align:center;color:var(--text2);font-size:12.5px;">Cargando…</div></div>
            </div>
        </div>

    </div>
</div>

<?php
$scripts_extra = <<<HTML
<script>
(function(){
  const \$=function(id){return document.getElementById(id);};
  function tab(t){
    document.querySelectorAll('.cfg-tab').forEach(function(b){ b.classList.toggle('active', b.getAttribute('data-tab')===t); });
    document.querySelectorAll('.cfg-pane').forEach(function(p){ p.style.display = p.getAttribute('data-pane')===t ? 'block':'none'; });
    if(t==='backup') cargarBackups();
  }
  function guardar(formId, accion, btn){
    var f=\$(formId); var fd=new FormData(f); fd.append('accion',accion);
    btn.disabled=true;
    Servinet.ajax('ajax/configuracion.php', fd).then(function(r){
      btn.disabled=false;
      if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo guardar'); return; }
      if(r.datos && r.datos.logo){ var im=\$('emp-logo-img'); var ic=\$('emp-logo-ic'); var box=\$('emp-logo-box'); if(ic) ic.remove(); if(!im){ im=document.createElement('img'); im.id='emp-logo-img'; im.style.cssText='width:100%;height:100%;object-fit:cover;'; box.appendChild(im); box.style.background='#fff'; } im.src=r.datos.logo; }
      Servinet.toast(r.mensaje);
    });
  }
  function cargarBackups(){
    Servinet.ajax('ajax/configuracion.php',{accion:'backups'}).then(function(r){
      if(!r||!r.ok) return; var bs=r.datos.backups;
      \$('backups-list').innerHTML = bs.length ? bs.map(function(b,i){
        var mb=(b.tam/1048576).toFixed(1)+' MB';
        return '<div style="display:flex;align-items:center;justify-content:space-between;padding:12px 15px;'+(i<bs.length-1?'border-bottom:1px solid var(--border);':'')+'"><span style="font-size:13px;color:var(--text);font-weight:600;"><i class="bi bi-file-earmark-zip" style="color:#0DCAA8;"></i> '+b.nombre+'</span><span style="display:flex;align-items:center;gap:10px;"><span style="font-size:12px;color:var(--text2);">'+b.fecha+' · '+mb+'</span><a href="ajax/configuracion.php?accion=descargar_backup&archivo='+encodeURIComponent(b.nombre)+'" title="Descargar" style="color:#0DCAA8;font-size:14px;text-decoration:none;"><i class="bi bi-download"></i></a><button class="bk-rest" data-f="'+b.nombre+'" title="Restaurar este respaldo" style="border:none;background:transparent;color:#3B82F6;cursor:pointer;font-size:14px;"><i class="bi bi-arrow-counterclockwise"></i></button></span></div>';
      }).join('') : '<div style="padding:14px;text-align:center;color:var(--text2);font-size:12.5px;">Aún no hay respaldos. Crea el primero.</div>';
      \$('backups-list').querySelectorAll('.bk-rest').forEach(function(b){ b.addEventListener('click',function(){ restaurarNombre(b.getAttribute('data-f')); }); });
    });
  }
  function restaurarArchivo(file){
    Servinet.confirmar('Vas a RESTAURAR la base de datos desde "'+file.name+'". Esto SOBRESCRIBE todos los datos actuales. ¿Continuar?','¿Restaurar base de datos?').then(function(ok){
      if(!ok) return;
      var fd=new FormData(); fd.append('accion','restaurar'); fd.append('archivo', file);
      Servinet.ajax('ajax/configuracion.php', fd).then(function(r){
        if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo restaurar'); return; }
        Servinet.exito(r.mensaje,'Restaurado');
      });
    });
  }
  function restaurarNombre(nombre){
    Servinet.confirmar('Vas a RESTAURAR la base de datos desde el respaldo "'+nombre+'". Esto SOBRESCRIBE todos los datos actuales. ¿Continuar?','¿Restaurar base de datos?').then(function(ok){
      if(!ok) return;
      Servinet.ajax('ajax/configuracion.php',{accion:'restaurar',archivo:nombre}).then(function(r){
        if(!r||!r.ok){ Servinet.error((r&&r.mensaje)||'No se pudo restaurar'); return; }
        Servinet.exito(r.mensaje,'Restaurado');
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('.cfg-tab').forEach(function(b){ b.addEventListener('click',function(){ tab(b.getAttribute('data-tab')); }); });
    document.querySelectorAll('.cfg-save').forEach(function(b){ b.addEventListener('click',function(){ guardar(b.getAttribute('data-form'), b.getAttribute('data-accion'), b); }); });
    document.querySelectorAll('.cfg-toggle').forEach(function(t){ t.addEventListener('click', function(){ var on=t.classList.toggle('on'); var inp=\$(t.getAttribute('data-target')); if(inp) inp.value=on?'1':'0'; }); });
    var lf=\$('emp-logo-file'); if(lf) lf.addEventListener('change', function(){ var f=this.files[0]; if(!f) return; var im=\$('emp-logo-img'); var ic=\$('emp-logo-ic'); var box=\$('emp-logo-box'); var url=URL.createObjectURL(f); if(ic) ic.remove(); if(!im){ im=document.createElement('img'); im.id='emp-logo-img'; im.style.cssText='width:100%;height:100%;object-fit:cover;'; box.appendChild(im); box.style.background='#fff'; } im.src=url; });
    var cf=\$('cert-file'); if(cf) cf.addEventListener('change', function(){ if(this.files[0]) \$('cert-nombre').textContent=this.files[0].name; });
    var bb=\$('btn-backup'); if(bb) bb.addEventListener('click', function(){ window.location.href='ajax/configuracion.php?accion=respaldo'; setTimeout(cargarBackups, 2500); });
    var rf=\$('restore-file'); if(rf) rf.addEventListener('change', function(){ if(this.files[0]) restaurarArchivo(this.files[0]); this.value=''; });
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
