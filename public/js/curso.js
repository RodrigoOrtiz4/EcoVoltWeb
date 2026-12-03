/* =====================================================================
   EcoVolt — orden de las sesiones de un curso, sin recargar la página
   Las flechas envían el mismo formulario por fetch; la lista, los avisos y
   lo que falta para publicar se reemplazan con la página que devuelve la web.
   Las sesiones se deslizan a su nuevo lugar (sin animación con movimiento reducido).
   ===================================================================== */
(function () {
  'use strict';

  var IDS = ['ev-sesiones-lista', 'ev-avisos-curso', 'ev-pendientes-curso'];

  function movimientoReducido() {
    return document.documentElement.dataset.evMovimiento === 'reducido' ||
      (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }

  function posiciones(lista) {
    var p = {};
    lista.querySelectorAll('li[data-ev-sesion]').forEach(function (li) { p[li.dataset.evSesion] = li.getBoundingClientRect().top; });
    return p;
  }

  /* Cada sesión parte de donde estaba y se desliza a su lugar nuevo. */
  function deslizar(lista, antes) {
    if (movimientoReducido()) return;
    var fondo = getComputedStyle(lista.closest('.ev-card')).backgroundColor;
    lista.querySelectorAll('li[data-ev-sesion]').forEach(function (li) {
      var delta = (antes[li.dataset.evSesion] || 0) - li.getBoundingClientRect().top;
      if (!delta) return;
      // Con fondo y encima de las demás para que los textos no se encimen al cruzarse.
      li.style.position = 'relative';
      li.style.zIndex = delta > 0 ? '1' : '';
      li.style.background = fondo;
      li.style.transition = 'none';
      li.style.translate = '0 ' + delta + 'px';
      li.getBoundingClientRect();                  // aplica la posición de partida
      li.style.transition = 'translate .32s cubic-bezier(.2, .8, .2, 1)';
      li.style.translate = '0 0';
      li.addEventListener('transitionend', function () { ['transition', 'translate', 'position', 'zIndex', 'background'].forEach(function (k) { li.style[k] = ''; }); }, { once: true });
    });
  }

  document.addEventListener('submit', function (ev) {
    var form = ev.target.closest('form[data-ev-mover]');
    if (!form) return;
    ev.preventDefault();
    var lista = document.getElementById('ev-sesiones-lista');
    if (lista.getAttribute('aria-busy') === 'true') return;
    var sesion = form.closest('li[data-ev-sesion]').dataset.evSesion;
    var direccion = form.dataset.evMover;
    var antes = posiciones(lista);
    lista.setAttribute('aria-busy', 'true');
    lista.querySelectorAll('form[data-ev-mover] button').forEach(function (b) { b.disabled = true; });

    fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
      .then(function (r) {
        if (new URL(r.url).pathname !== location.pathname) { location.href = r.url; return null; }  // p. ej. sesión vencida
        return r.text();
      })
      .then(function (html) {
        if (html === null) return;
        var doc = new DOMParser().parseFromString(html, 'text/html');
        IDS.forEach(function (id) {
          var actual = document.getElementById(id), nuevo = doc.getElementById(id);
          if (actual && nuevo) actual.innerHTML = nuevo.innerHTML;
        });
        lista = document.getElementById('ev-sesiones-lista');
        deslizar(lista, antes);
        // El foco se queda en la misma flecha; si quedó desactivada (llegó al extremo), en la otra.
        var li = lista.querySelector('li[data-ev-sesion="' + sesion + '"]');
        if (li) {
          var boton = li.querySelector('form[data-ev-mover="' + direccion + '"] button:not([disabled])') ||
            li.querySelector('form[data-ev-mover] button:not([disabled])');
          if (boton) boton.focus({ preventScroll: true });
        }
      })
      .catch(function () { form.submit(); })
      .finally(function () { lista.removeAttribute('aria-busy'); });
  });

  /* Avance de los alumnos: al elegir otro grupo se cambia solo esa sección,
     sin recargar, y la página se queda donde estaba (sin JS, el enlace lleva a #avance). */
  document.addEventListener('click', function (ev) {
    var chip = ev.target.closest('a[data-ev-grupo-avance]');
    if (!chip || ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.button !== 0) return;
    ev.preventDefault();
    var seccion = document.getElementById('avance');
    if (chip.classList.contains('activo') || seccion.getAttribute('aria-busy') === 'true') return;
    seccion.setAttribute('aria-busy', 'true');
    var destino = chip.href;

    fetch(destino, { credentials: 'same-origin' })
      .then(function (r) {
        if (new URL(r.url).pathname !== location.pathname) { location.href = r.url; return null; }
        return r.text();
      })
      .then(function (html) {
        if (html === null) return;
        var nuevo = new DOMParser().parseFromString(html, 'text/html').getElementById('avance');
        if (!nuevo) { location.href = destino; return; }
        seccion.innerHTML = nuevo.innerHTML;
        history.replaceState(null, '', destino.split('#')[0]);
        // El resumen y las filas entran una tras otra, como en las demás tablas.
        if (!movimientoReducido()) {
          seccion.querySelectorAll('.ev-avance-curso-resumen, tbody > tr, .ev-vacio').forEach(function (pieza, i) {
            pieza.style.setProperty('--ev-orden', String(Math.min(i, 12)));
            pieza.classList.add('ev-entrada');
          });
        }
        var activo = seccion.querySelector('a[data-ev-grupo-avance].activo');
        if (activo) activo.focus({ preventScroll: true });
        // Deja el título y los grupos a la vista, justo debajo de la barra superior fija.
        var barra = document.querySelector('.navbar, header');
        var tope = (barra ? Math.max(0, barra.getBoundingClientRect().bottom) : 0) + 12;
        var arriba = seccion.getBoundingClientRect().top;
        if (arriba < tope || arriba > window.innerHeight / 2) {
          window.scrollBy({ top: arriba - tope, behavior: movimientoReducido() ? 'auto' : 'smooth' });
        }
      })
      .catch(function () { location.href = destino; })
      .finally(function () { seccion.removeAttribute('aria-busy'); });
  });
})();
