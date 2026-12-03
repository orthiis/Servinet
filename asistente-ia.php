<?php
/**
 * =====================================================================
 *  SERVINET · asistente-ia.php
 *  Asistente IA — copia EXACTA de asistente-ia.html, 100% funcional:
 *  chatbot conectado a GroqCloud (groq.com), con contexto del negocio
 *  e historial guardado en ia_conversaciones / ia_mensajes.
 * =====================================================================
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/ai/groq.php';
require_once __DIR__ . '/ai/prompt_templates.php';

$titulo_pagina = 'Asistente IA';
$modulo_actual = 'asistente_ia';

$ia = new GroqAI();
$CONFIGURADA = $ia->configurada();
$MODELO = $ia->modelo();
$SUG = ia_sugerencias();

require_once __DIR__ . '/includes/header.php';
?>

<!-- encabezado -->
<div style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:14px;">
    <div>
        <div style="font-size:12px;color:var(--text2);font-weight:600;margin-bottom:5px;"><a href="<?= url('dashboard.php') ?>" style="color:var(--text2);text-decoration:none;">Inicio</a> <span style="opacity:.5;">/</span> <span style="color:#0DCAA8;">Asistente IA</span></div>
        <h1 style="margin:0;font-size:25px;font-weight:800;letter-spacing:-.5px;color:var(--text);">Asistente Inteligente</h1>
        <p style="margin:4px 0 0;font-size:14px;color:var(--text2);font-weight:500;">Potenciado por GroqCloud · Modelo <?= e($MODELO) ?></p>
    </div>
</div>

<?php if (!$CONFIGURADA): ?>
<div style="display:flex;align-items:center;gap:12px;background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.35);border-radius:14px;padding:14px 18px;">
    <i class="bi bi-exclamation-triangle-fill" style="color:#F59E0B;font-size:20px;"></i>
    <div style="flex:1;font-size:13.5px;color:var(--text);font-weight:600;">El asistente aún no tiene configurada su llave de Groq. Agrégala en <a href="<?= url('configuracion.php') ?>" style="color:#0DCAA8;font-weight:700;">Configuración → IA</a> o en el archivo <code>.env</code> (<code>GROQ_API_KEY</code>). Puedes crear una gratis en console.groq.com.</div>
</div>
<?php endif; ?>

<!-- chat -->
<div class="svn-card" style="border-radius:16px;overflow:hidden;display:flex;min-height:560px;">
    <!-- conversaciones -->
    <div style="width:260px;flex-shrink:0;border-right:1px solid var(--border);display:flex;flex-direction:column;">
        <div style="padding:14px;"><button type="button" id="ia-nueva" style="width:100%;display:inline-flex;align-items:center;justify-content:center;gap:7px;background:linear-gradient(135deg,#0DCAA8,#00B894);border:none;color:#fff;font-weight:700;font-size:13px;padding:11px;border-radius:11px;cursor:pointer;font-family:inherit;box-shadow:0 8px 16px rgba(13,202,168,.3);"><i class="bi bi-plus-lg"></i> Nueva conversación</button></div>
        <div style="padding:0 14px 6px;font-size:10.5px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--text2);">Historial</div>
        <div id="ia-convs" style="flex:1;overflow-y:auto;padding:0 10px 12px;display:flex;flex-direction:column;gap:4px;"></div>
    </div>
    <!-- mensajes -->
    <div style="flex:1;min-width:0;display:flex;flex-direction:column;">
        <div id="ia-mensajes" style="flex:1;overflow-y:auto;padding:22px;display:flex;flex-direction:column;gap:16px;">
            <!-- bienvenida -->
            <div id="ia-bienvenida" style="margin:auto;text-align:center;max-width:480px;">
                <div style="width:64px;height:64px;border-radius:18px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:30px;margin:0 auto 16px;box-shadow:0 12px 28px rgba(13,202,168,.4);"><i class="bi bi-robot"></i></div>
                <h2 style="margin:0 0 6px;font-size:20px;font-weight:800;color:var(--text);">¡Hola! Soy tu asistente</h2>
                <p style="margin:0 0 18px;font-size:13.5px;color:var(--text2);">Pregúntame sobre tus ventas, inventario, clientes, reparaciones o finanzas. Trabajo con los datos reales de tu Servinet.</p>
                <div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;">
                    <?php foreach ($SUG as $s): ?>
                    <button type="button" class="ia-sug" style="background:var(--bg);border:1px solid var(--border);color:var(--text);font-size:12.5px;font-weight:600;padding:8px 13px;border-radius:20px;cursor:pointer;font-family:inherit;"><?= e($s) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div style="border-top:1px solid var(--border);padding:14px 18px;">
            <div style="display:flex;align-items:flex-end;gap:10px;background:var(--bg);border:1px solid var(--border);border-radius:14px;padding:8px 8px 8px 14px;">
                <textarea id="ia-input" rows="1" placeholder="Escribe tu pregunta al asistente…" style="flex:1;border:none;background:transparent;outline:none;resize:none;max-height:120px;font-family:inherit;font-size:14px;color:var(--text);line-height:1.5;"></textarea>
                <button type="button" id="ia-enviar" style="width:42px;height:42px;flex-shrink:0;border:none;border-radius:11px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;cursor:pointer;font-size:17px;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 14px rgba(13,202,168,.35);"><i class="bi bi-send-fill"></i></button>
            </div>
            <div style="text-align:center;font-size:10.5px;color:var(--text2);margin-top:7px;">El asistente usa GroqCloud (groq.com). Verifica la información importante.</div>
        </div>
    </div>
</div>

<?php
$cfg = json_encode(['configurada' => $CONFIGURADA], JSON_UNESCAPED_UNICODE);
$inic = strtoupper(mb_substr(usuario_actual()['nombre'] ?? 'U', 0, 1));
$scripts_extra = <<<HTML
<script>
(function(){
  const CFG={$cfg};
  const INIC='{$inic}';
  const \$=function(id){return document.getElementById(id);};
  let convId=0, enviando=false;

  function escapeHtml(t){ var d=document.createElement('div'); d.textContent=t; return d.innerHTML; }
  function fmt(t){ return escapeHtml(t).replace(/\\*\\*([^*]+)\\*\\*/g,'<b>$1</b>').replace(/\\n/g,'<br>'); }

  function burbuja(rol, contenido){
    var user=rol==='user';
    var av = user
      ? '<div style="width:34px;height:34px;flex-shrink:0;border-radius:10px;background:linear-gradient(135deg,#8B5CF6,#6366F1);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;">'+INIC+'</div>'
      : '<div style="width:34px;height:34px;flex-shrink:0;border-radius:10px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:16px;"><i class="bi bi-robot"></i></div>';
    var burb='<div style="max-width:78%;padding:11px 14px;border-radius:14px;font-size:13.5px;line-height:1.55;'+(user?'background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;border-bottom-right-radius:4px;':'background:var(--bg);color:var(--text);border:1px solid var(--border);border-bottom-left-radius:4px;')+'">'+fmt(contenido)+'</div>';
    var wrap=document.createElement('div'); wrap.style.cssText='display:flex;gap:10px;align-items:flex-start;'+(user?'flex-direction:row-reverse;':'');
    wrap.innerHTML=av+burb;
    return wrap;
  }
  function pensando(){
    var w=document.createElement('div'); w.id='ia-pensando'; w.style.cssText='display:flex;gap:10px;align-items:flex-start;';
    w.innerHTML='<div style="width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,#0DCAA8,#00B894);color:#fff;display:flex;align-items:center;justify-content:center;font-size:16px;"><i class="bi bi-robot"></i></div><div style="padding:12px 16px;border-radius:14px;background:var(--bg);border:1px solid var(--border);color:var(--text2);font-size:13px;">Pensando…</div>';
    return w;
  }
  function scroll(){ var m=\$('ia-mensajes'); m.scrollTop=m.scrollHeight; }
  function limpiarBienvenida(){ var b=\$('ia-bienvenida'); if(b) b.remove(); }

  function pintarMensaje(rol,contenido){ limpiarBienvenida(); \$('ia-mensajes').appendChild(burbuja(rol,contenido)); scroll(); }

  function enviar(texto){
    if(enviando) return;
    texto=(texto||\$('ia-input').value).trim(); if(!texto) return;
    if(!CFG.configurada){ Servinet.error('Configura primero tu llave de Groq en Configuración → IA.'); return; }
    \$('ia-input').value=''; \$('ia-input').style.height='auto';
    pintarMensaje('user',texto);
    var p=pensando(); \$('ia-mensajes').appendChild(p); scroll();
    enviando=true; \$('ia-enviar').disabled=true;
    Servinet.ajax('ajax/asistente-ia.php',{accion:'enviar',conversacion_id:convId,mensaje:texto}).then(function(r){
      enviando=false; \$('ia-enviar').disabled=false;
      var pe=\$('ia-pensando'); if(pe) pe.remove();
      if(!r||!r.ok){ pintarMensaje('assistant','⚠️ '+((r&&r.mensaje)||'No pude responder ahora mismo.')); return; }
      convId=r.datos.conversacion_id;
      pintarMensaje('assistant',r.datos.respuesta);
      cargarConvs();
    });
  }

  function cargarConvs(){
    Servinet.ajax('ajax/asistente-ia.php',{accion:'conversaciones'}).then(function(r){
      if(!r||!r.ok) return; var c=r.datos.conversaciones;
      \$('ia-convs').innerHTML = c.length ? c.map(function(x){
        var act=x.id==convId;
        return '<div class="ia-conv" data-id="'+x.id+'" style="display:flex;align-items:center;gap:6px;padding:9px 11px;border-radius:10px;cursor:pointer;'+(act?'background:rgba(13,202,168,.13);':'')+'"><i class="bi bi-chat-left-text" style="color:var(--text2);font-size:13px;"></i><span style="flex:1;font-size:12.5px;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">'+escapeHtml(x.titulo||'Conversación')+'</span><button class="ia-del" data-id="'+x.id+'" title="Eliminar" style="border:none;background:transparent;color:#EF4444;cursor:pointer;font-size:12px;"><i class="bi bi-trash3"></i></button></div>';
      }).join('') : '<div style="padding:10px;font-size:12px;color:var(--text2);text-align:center;">Aún no hay conversaciones.</div>';
      \$('ia-convs').querySelectorAll('.ia-conv').forEach(function(el){ el.addEventListener('click',function(ev){ if(ev.target.closest('.ia-del')) return; abrirConv(el.getAttribute('data-id')); }); });
      \$('ia-convs').querySelectorAll('.ia-del').forEach(function(b){ b.addEventListener('click',function(ev){ ev.stopPropagation(); eliminarConv(b.getAttribute('data-id')); }); });
    });
  }
  function abrirConv(id){
    convId=parseInt(id);
    Servinet.ajax('ajax/asistente-ia.php',{accion:'historial',id:id}).then(function(r){
      if(!r||!r.ok) return; \$('ia-mensajes').innerHTML='';
      var ms=r.datos.mensajes;
      if(!ms.length){ \$('ia-mensajes').innerHTML='<div style="margin:auto;color:var(--text2);">Conversación vacía.</div>'; }
      else ms.forEach(function(m){ \$('ia-mensajes').appendChild(burbuja(m.rol==='assistant'?'assistant':'user', m.contenido)); });
      scroll(); cargarConvs();
    });
  }
  function eliminarConv(id){
    Servinet.confirmar('Se eliminará esta conversación.','¿Eliminar?').then(function(ok){
      if(!ok) return;
      Servinet.ajax('ajax/asistente-ia.php',{accion:'eliminar',id:id}).then(function(r){
        if(!r||!r.ok){ Servinet.error('No se pudo'); return; }
        if(convId==id){ convId=0; nueva(); }
        cargarConvs();
      });
    });
  }
  function nueva(){ convId=0; \$('ia-mensajes').innerHTML=''; location.reload(); }

  document.addEventListener('DOMContentLoaded', function(){
    \$('ia-enviar').addEventListener('click', function(){ enviar(); });
    \$('ia-input').addEventListener('keydown', function(ev){ if(ev.key==='Enter' && !ev.shiftKey){ ev.preventDefault(); enviar(); } });
    \$('ia-input').addEventListener('input', function(){ this.style.height='auto'; this.style.height=Math.min(120,this.scrollHeight)+'px'; });
    \$('ia-nueva').addEventListener('click', function(){ convId=0; \$('ia-mensajes').innerHTML=''; location.reload(); });
    document.querySelectorAll('.ia-sug').forEach(function(b){ b.addEventListener('click', function(){ enviar(b.textContent); }); });
    cargarConvs();
  });
})();
</script>
HTML;

require_once __DIR__ . '/includes/footer.php';
