<?php
/**
 * =====================================================================
 *  SERVINET · includes/footer.php
 *  Pie de página compartido + scripts JS. Cierra el shell abierto en
 *  header.php. Cada módulo lo incluye al final:
 *      require_once __DIR__ . '/includes/footer.php';
 * =====================================================================
 */
if (!defined('APP_NAME')) {
    require_once dirname(__DIR__) . '/config/config.php';
}
$svn_anio = date('Y');
?>
        </main><!-- /.svn-content -->

        <!-- ============ PIE DE PÁGINA ============ -->
        <footer class="svn-footer">
            Servinet · Diseñado por Orthiis · Sistema de Facturación. &copy; <?= e($svn_anio) ?> · Todos los derechos reservados.
        </footer>

    </div><!-- /.svn-main -->
</div><!-- /.svn-shell -->

<!-- ============ SCRIPTS ============ -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= asset('js/app.js') ?>"></script>

<!-- Búsqueda global y notificaciones del header (en todas las páginas) -->
<script>
(function(){
  function $(id){ return document.getElementById(id); }
  document.addEventListener('DOMContentLoaded', function(){
    // ---- Búsqueda global ----
    var inp=$('svn-busqueda-global'), box=$('svn-buscar-result'), t=null;
    if(inp && box){
      function pintar(rs){
        if(!rs.length){ box.innerHTML='<div style="padding:14px;text-align:center;color:var(--text2);font-size:12.5px;">Sin resultados.</div>'; }
        else box.innerHTML=rs.map(function(r){
          return '<a href="'+r.url+'" style="align-items:center;"><div style="width:30px;height:30px;border-radius:8px;background:rgba('+hexRgb(r.color)+',.13);color:'+r.color+';display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;"><i class="bi '+r.icono+'"></i></div><div style="flex:1;min-width:0;"><div style="font-weight:700;font-size:12.5px;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">'+esc(r.titulo)+'</div><div style="font-size:11px;color:var(--text2);">'+r.tipo+' · '+esc(r.sub)+'</div></div></a>';
        }).join('');
        box.classList.add('open');
      }
      function esc(s){ var d=document.createElement('div'); d.textContent=s||''; return d.innerHTML; }
      function hexRgb(h){ h=(h||'#6B7280').replace('#',''); return parseInt(h.substr(0,2),16)+','+parseInt(h.substr(2,2),16)+','+parseInt(h.substr(4,2),16); }
      inp.addEventListener('input', function(){
        clearTimeout(t); var q=inp.value.trim();
        if(q.length<2){ box.classList.remove('open'); return; }
        t=setTimeout(function(){
          Servinet.ajax('ajax/buscar.php',{q:q}).then(function(r){ if(r&&r.ok) pintar(r.datos.resultados); });
        }, 280);
      });
      inp.addEventListener('focus', function(){ if(box.innerHTML.trim() && inp.value.trim().length>=2) box.classList.add('open'); });
    }
    // ---- Notificaciones ----
    var lista=$('svn-notif-list'), badge=$('svn-notif-badge');
    if(lista){
      Servinet.ajax('ajax/notificaciones.php',{}).then(function(r){
        if(!r||!r.ok) return; var ns=r.datos.notificaciones;
        if(badge){ if(r.datos.total>0){ badge.textContent=r.datos.total; badge.style.display='flex'; } else badge.style.display='none'; }
        lista.innerHTML = ns.length ? ns.map(function(n){
          return '<a href="'+n.url+'"><i class="bi '+n.icono+'" style="color:'+n.color+';"></i><span>'+n.texto+'</span></a>';
        }).join('') : '<div style="padding:14px;text-align:center;color:var(--text2);font-size:12.5px;">Todo en orden. 👍</div>';
      });
    }
  });
})();
</script>

<?php /* Punto de extensión: scripts propios de cada página.
        Define $scripts_extra (string con etiquetas <script>) antes de
        incluir este footer y se imprimirán aquí. */ ?>
<?php if (!empty($scripts_extra)) echo $scripts_extra; ?>

</body>
</html>
