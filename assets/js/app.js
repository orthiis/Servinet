/* =====================================================================
   SERVINET · assets/js/app.js
   Comportamiento compartido de toda la web:
     - Cambio de tema claro/oscuro (guardado en localStorage)
     - Abrir/cerrar el menú lateral en móvil
     - Pantalla completa
     - Menús desplegables (avatar y notificaciones)
     - Helpers: peticiones AJAX, alertas con SweetAlert2, formato RD$
   No depende de frameworks; JavaScript puro.
   ===================================================================== */
(function () {
  'use strict';

  /* ---------------------------------------------------------------
     1) TEMA CLARO / OSCURO
     El tema se aplica al <html data-theme="..."> para que las
     variables CSS cambien al instante. Se guarda en localStorage.
     --------------------------------------------------------------- */
  var CLAVE_TEMA = 'servinet_tema';

  function aplicarTema(tema) {
    var html = document.documentElement;
    if (tema === 'dark') {
      html.setAttribute('data-theme', 'dark');
    } else {
      html.removeAttribute('data-theme');
    }
    // Cambiar el ícono del botón (luna/sol)
    document.querySelectorAll('[data-theme-icon]').forEach(function (ic) {
      ic.className = 'bi ' + (tema === 'dark' ? 'bi-sun-fill' : 'bi-moon-stars');
    });
  }

  function temaGuardado() {
    try { return localStorage.getItem(CLAVE_TEMA) || 'light'; }
    catch (e) { return 'light'; }
  }

  window.Servinet = window.Servinet || {};

  window.Servinet.toggleTema = function () {
    var actual = temaGuardado() === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem(CLAVE_TEMA, actual); } catch (e) {}
    aplicarTema(actual);
    // Avisar a los gráficos (ApexCharts) que el tema cambió
    document.dispatchEvent(new CustomEvent('servinet:tema', { detail: actual }));
  };

  /* ---------------------------------------------------------------
     2) MENÚ LATERAL (móvil)
     --------------------------------------------------------------- */
  window.Servinet.toggleSidebar = function () {
    var sb = document.querySelector('.svn-sidebar');
    var bd = document.querySelector('.svn-backdrop');
    if (sb) sb.classList.toggle('open');
    if (bd) bd.classList.toggle('open');
  };
  window.Servinet.cerrarSidebar = function () {
    var sb = document.querySelector('.svn-sidebar');
    var bd = document.querySelector('.svn-backdrop');
    if (sb) sb.classList.remove('open');
    if (bd) bd.classList.remove('open');
  };

  /* ---------------------------------------------------------------
     3) PANTALLA COMPLETA
     --------------------------------------------------------------- */
  window.Servinet.toggleFullscreen = function () {
    try {
      if (!document.fullscreenElement) document.documentElement.requestFullscreen();
      else document.exitFullscreen();
    } catch (e) {}
  };

  /* ---------------------------------------------------------------
     4) MENÚS DESPLEGABLES (avatar, notificaciones)
     Se abren con [data-drop="idDelMenu"] y se cierran al hacer
     clic fuera.
     --------------------------------------------------------------- */
  function cerrarTodosLosDrops(excepto) {
    document.querySelectorAll('.svn-dropdown.open').forEach(function (d) {
      if (d !== excepto) d.classList.remove('open');
    });
  }

  document.addEventListener('click', function (ev) {
    var disparador = ev.target.closest('[data-drop]');
    if (disparador) {
      ev.preventDefault();
      var menu = document.getElementById(disparador.getAttribute('data-drop'));
      if (menu) {
        var abierto = menu.classList.contains('open');
        cerrarTodosLosDrops(menu);
        menu.classList.toggle('open', !abierto);
      }
      return;
    }
    // clic fuera: cerrar todos
    if (!ev.target.closest('.svn-dropdown')) cerrarTodosLosDrops(null);
  });

  /* ---------------------------------------------------------------
     5) HELPERS DE FORMATO
     --------------------------------------------------------------- */
  window.Servinet.rd = function (monto, conSimbolo) {
    var n = Number(monto) || 0;
    var txt = n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    return (conSimbolo === false ? '' : 'RD$ ') + txt;
  };

  /* ---------------------------------------------------------------
     6) PETICIONES AJAX (fetch) hacia la carpeta /ajax
     Devuelve una promesa con el JSON { ok, mensaje, datos }.
     Uso:
        Servinet.ajax('ajax/clientes.php', { accion:'listar' })
          .then(function (r) { ... });
     --------------------------------------------------------------- */
  window.Servinet.ajax = function (url, datos, metodo) {
    metodo = metodo || 'POST';
    var opciones = {
      method: metodo,
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin'
    };
    if (datos instanceof FormData) {
      opciones.body = datos;
    } else if (datos) {
      var fd = new URLSearchParams();
      Object.keys(datos).forEach(function (k) { fd.append(k, datos[k]); });
      opciones.body = fd;
    }
    return fetch(url, opciones).then(function (resp) {
      return resp.json().catch(function () {
        return { ok: false, mensaje: 'Respuesta no válida del servidor', datos: null };
      });
    }).catch(function () {
      return { ok: false, mensaje: 'No se pudo conectar con el servidor', datos: null };
    });
  };

  /* ---------------------------------------------------------------
     7) ALERTAS con SweetAlert2 (si está cargado)
     --------------------------------------------------------------- */
  window.Servinet.toast = function (mensaje, tipo) {
    if (typeof Swal === 'undefined') { alert(mensaje); return; }
    Swal.fire({
      toast: true, position: 'top-end', icon: tipo || 'success',
      title: mensaje, showConfirmButton: false, timer: 2600, timerProgressBar: true
    });
  };

  window.Servinet.confirmar = function (texto, titulo) {
    if (typeof Swal === 'undefined') return Promise.resolve(confirm(texto));
    return Swal.fire({
      title: titulo || '¿Estás seguro?',
      text: texto || 'Esta acción no se puede deshacer.',
      icon: 'warning', showCancelButton: true,
      confirmButtonColor: '#EF4444', cancelButtonColor: '#6B7280',
      confirmButtonText: 'Sí, continuar', cancelButtonText: 'Cancelar'
    }).then(function (r) { return r.isConfirmed; });
  };

  window.Servinet.exito = function (mensaje, titulo) {
    if (typeof Swal === 'undefined') { alert(mensaje); return Promise.resolve(); }
    return Swal.fire({ icon: 'success', title: titulo || 'Listo', text: mensaje,
      confirmButtonColor: '#0DCAA8' });
  };

  window.Servinet.error = function (mensaje, titulo) {
    if (typeof Swal === 'undefined') { alert(mensaje); return Promise.resolve(); }
    return Swal.fire({ icon: 'error', title: titulo || 'Ups', text: mensaje,
      confirmButtonColor: '#EF4444' });
  };

  /* ---------------------------------------------------------------
     8) INICIALIZACIÓN
     --------------------------------------------------------------- */
  // Aplicar el tema guardado lo antes posible (el <head> ya hace un
  // primer ajuste para evitar parpadeo; aquí lo reforzamos).
  aplicarTema(temaGuardado());

  document.addEventListener('DOMContentLoaded', function () {
    aplicarTema(temaGuardado());

    // Cerrar el menú móvil al tocar el fondo oscuro
    var bd = document.querySelector('.svn-backdrop');
    if (bd) bd.addEventListener('click', window.Servinet.cerrarSidebar);

    // Conectar botones marcados con data-action
    document.querySelectorAll('[data-action="tema"]').forEach(function (b) {
      b.addEventListener('click', window.Servinet.toggleTema);
    });
    document.querySelectorAll('[data-action="sidebar"]').forEach(function (b) {
      b.addEventListener('click', window.Servinet.toggleSidebar);
    });
    document.querySelectorAll('[data-action="fullscreen"]').forEach(function (b) {
      b.addEventListener('click', window.Servinet.toggleFullscreen);
    });
  });
})();
