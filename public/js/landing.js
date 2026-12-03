/* =====================================================================
   EcoVolt — landing
   - En celular, el menú se cierra al tocar un enlace de la página.
   - El aviso que llega de una redirección (p. ej. "Cerraste sesión") se oculta solo.
   ===================================================================== */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var aviso = document.querySelector('[data-ev-aviso-temporal]');
    if (aviso) {
      setTimeout(function () {
        aviso.classList.add('oculto');
        setTimeout(function () { aviso.remove(); }, 450);
      }, 5000);
    }

    var menu = document.getElementById('landing-menu');
    if (!menu || !window.bootstrap) return;
    menu.querySelectorAll('a[href^="#"]').forEach(function (enlace) {
      enlace.addEventListener('click', function () {
        if (menu.classList.contains('show')) bootstrap.Collapse.getOrCreateInstance(menu).hide();
      });
    });
  });
})();
