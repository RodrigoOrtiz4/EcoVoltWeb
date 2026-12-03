/* =====================================================================
   EcoVolt — leer en voz alta el texto seleccionado (Accesibilidad › "Leer en voz alta")
   Con la opción encendida, al seleccionar texto aparece un botón "Escuchar" junto a la
   selección; lo lee con la voz del navegador (Web Speech API), sin servicios externos.
   Mientras lee, el mismo botón dice "Detener" (también se detiene con Esc).
   La opción se guarda con el resto de Accesibilidad (js/ecovolt.js pone data-ev-voz en <html>).
   ===================================================================== */
(function () {
  'use strict';

  var sintesis = 'speechSynthesis' in window ? window.speechSynthesis : null;

  function encendida() { return document.documentElement.dataset.evVoz === 'si'; }

  // Voz en español: primero la de México, luego Latinoamérica y España; entre ellas, las "naturales"
  function elegirVoz() {
    var voces = sintesis.getVoices().filter(function (v) { return /^es([-_]|$)/i.test(v.lang); });
    var orden = ['es-mx', 'es-us', 'es-419', 'es-es'];
    function puntos(v) {
      var i = orden.indexOf(v.lang.replace('_', '-').toLowerCase());
      return (i === -1 ? orden.length : i) * 10 - (/natural|online/i.test(v.name) ? 5 : 0) - (v.localService ? 1 : 0);
    }
    voces.sort(function (a, b) { return puntos(a) - puntos(b); });
    return voces[0] || null;
  }

  // Frases cortas: Chrome corta las lecturas largas, así que se lee frase por frase
  function frases(texto) {
    return (texto.replace(/\s+/g, ' ').trim().match(/[^.!?…]+[.!?…]*["»”)]*\s*/g) || [])
      .map(function (f) { return f.trim(); }).filter(Boolean);
  }

  // Texto seleccionado fuera de campos de formulario (lo que se escribe no se lee) y fuera de la
  // vista previa de la lectura inmersiva, que ya tiene su propia voz
  function seleccion() {
    var sel = window.getSelection();
    if (!sel || sel.isCollapsed || !sel.rangeCount) return null;
    var texto = sel.toString().trim();
    if (texto.length < 2) return null;
    var nodo = sel.anchorNode && (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement);
    if (nodo && nodo.closest('input, textarea, [contenteditable="true"], .ev-voz-barra, .ev-inmersiva')) return null;
    var caja = sel.getRangeAt(0).getBoundingClientRect();
    if (!caja.width && !caja.height) return null;
    return { texto: texto, caja: caja };
  }

  document.addEventListener('DOMContentLoaded', function () {
    var opcion = document.querySelector('[data-ev-opcion-voz]');
    if (!sintesis) return;   // sin voz en el navegador no se ofrece la opción
    if (opcion) opcion.hidden = false;

    var barra = document.createElement('div');
    barra.className = 'ev-voz-barra';
    barra.hidden = true;
    var boton = document.createElement('button');
    boton.type = 'button';
    boton.className = 'ev-voz-boton';
    barra.appendChild(boton);
    var estado = document.createElement('span');
    estado.className = 'visually-hidden';
    estado.setAttribute('aria-live', 'polite');
    barra.appendChild(estado);
    document.body.appendChild(barra);

    var leyendo = false;
    var turno = 0;
    var texto = '';

    function pintarBoton() {
      boton.innerHTML = '';
      var i = document.createElement('i');
      i.className = 'fa-solid ' + (leyendo ? 'fa-stop' : 'fa-volume-high');
      i.setAttribute('aria-hidden', 'true');
      boton.appendChild(i);
      boton.appendChild(document.createTextNode(leyendo ? ' Detener' : ' Escuchar'));
    }

    function colocar(caja) {
      barra.hidden = false;
      var ancho = barra.offsetWidth, alto = barra.offsetHeight, margen = 8;
      var arriba = caja.top - alto - margen;
      if (arriba < margen) arriba = caja.bottom + margen;
      var izquierda = caja.left + caja.width / 2 - ancho / 2;
      izquierda = Math.max(margen, Math.min(izquierda, window.innerWidth - ancho - margen));
      arriba = Math.max(margen, Math.min(arriba, window.innerHeight - alto - margen));
      barra.style.top = arriba + 'px';
      barra.style.left = izquierda + 'px';
    }

    function ocultar() { if (!leyendo) barra.hidden = true; }

    function detener() {
      turno++;
      if (leyendo) estado.textContent = 'Lectura detenida.';
      leyendo = false;
      sintesis.cancel();
      pintarBoton();
      if (!seleccion()) barra.hidden = true;
    }

    function leer() {
      var voz = elegirVoz();
      if (!voz) {
        estado.textContent = '';
        boton.innerHTML = '<i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> Sin voz en español';
        boton.title = 'Agrega una voz en español en la configuración de voz del equipo (en Windows: Configuración › Hora e idioma › Voz).';
        return;
      }
      var partes = frases(texto);
      if (!partes.length) return;
      var mio = ++turno;
      sintesis.cancel();
      leyendo = true;
      pintarBoton();
      estado.textContent = 'Leyendo el texto seleccionado.';
      (function decir(i) {
        if (mio !== turno) return;
        if (i >= partes.length) { leyendo = false; pintarBoton(); if (!seleccion()) barra.hidden = true; return; }
        var dicho = new SpeechSynthesisUtterance(partes[i]);
        dicho.voice = voz;
        dicho.lang = voz.lang;
        dicho.onend = function () { decir(i + 1); };
        dicho.onerror = function (e) {
          if (mio !== turno || e.error === 'interrupted' || e.error === 'canceled') return;
          leyendo = false;
          pintarBoton();
        };
        sintesis.speak(dicho);
      })(0);
    }

    pintarBoton();
    // Que pulsar el botón no borre la selección
    boton.addEventListener('mousedown', function (e) { e.preventDefault(); });
    boton.addEventListener('click', function () { if (leyendo) detener(); else leer(); });

    var espera = null;
    document.addEventListener('selectionchange', function () {
      clearTimeout(espera);
      espera = setTimeout(function () {
        if (!encendida()) { ocultar(); return; }
        var s = seleccion();
        if (!s) { ocultar(); return; }
        if (!leyendo) { texto = s.texto; boton.title = ''; pintarBoton(); }
        colocar(s.caja);
      }, 250);
    });
    window.addEventListener('scroll', function () {
      var s = !barra.hidden && seleccion();
      if (s) colocar(s.caja); else ocultar();
    }, true);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && leyendo) detener(); });
    document.querySelectorAll('input[data-ev-voz]').forEach(function (c) {
      c.addEventListener('change', function () { if (!c.checked) { detener(); barra.hidden = true; } });
    });
    sintesis.getVoices();   // Chrome carga las voces tarde: se piden desde ahora
    window.addEventListener('pagehide', function () { sintesis.cancel(); });
  });
})();
