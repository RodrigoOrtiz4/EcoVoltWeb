/* =====================================================================
   EcoVolt — vista previa de la lectura inmersiva de una lección
   El docente ve y escucha la lección como el alumno en la app: letra grande, fondo cómodo,
   voz en español con la palabra que se lee resaltada y el párrafo enfocado. Usa la voz del
   navegador (Web Speech API), sin servicios externos. Las opciones se guardan en el navegador.
   Lee los bloques del editor tal como están (aunque no se hayan guardado) o los de la lección
   publicada (#ev-bloques-datos).
   ===================================================================== */
(function () {
  'use strict';

  var CLAVE = 'ecovolt.lectura';
  var OPCIONES = {
    tamano: [['normal', 'Normal'], ['grande', 'Grande'], ['mas-grande', 'Más grande'], ['enorme', 'Enorme']],
    fondo: [['claro', 'Claro'], ['crema', 'Crema'], ['oscuro', 'Oscuro']],
    velocidad: [['lenta', 'Lenta'], ['normal', 'Normal'], ['rapida', 'Rápida']]
  };
  var RITMO = { lenta: 0.75, normal: 1, rapida: 1.3 };
  var PREFERENCIAS = { tamano: 'normal', fondo: 'crema', velocidad: 'normal', espaciado: false, enfoque: true };
  var TONOS = { consejo: 'fa-lightbulb', dato: 'fa-wand-magic-sparkles', aviso: 'fa-triangle-exclamation' };

  // ------------------------------------------------------------ texto de la lección (mismo orden que la app)

  // Título y texto de una nota como una sola frase: "Dato:" + "Un foco" -> "Dato. Un foco."
  function unirConPunto(partes) {
    return partes.map(function (p) { return String(p || '').trim().replace(/:+$/, '').trim(); })
      .filter(function (p) { return p !== ''; })
      .map(function (p) { return /[.?!¡¿…]$/.test(p) ? p : p + '.'; })
      .join(' ');
  }

  function fragmentosDe(titulo, bloques) {
    var f = [{ tipo: 'titulo', texto: String(titulo || '').trim() }];
    (bloques || []).forEach(function (b) {
      if (b.tipo === 'texto') {
        String(b.texto || '').split(/\n\s*\n/).forEach(function (p) {
          p = p.replace(/\s*\n\s*/g, ' ').trim();
          if (p) f.push({ tipo: 'parrafo', texto: p });
        });
      } else if (b.tipo === 'nota') {
        var nota = unirConPunto([b.titulo, b.texto]);
        if (nota) f.push({ tipo: 'nota', texto: nota, tono: TONOS[b.tono] ? b.tono : 'dato' });
      } else if (b.tipo === 'lista') {
        if (String(b.titulo || '').trim()) f.push({ tipo: 'subtitulo', texto: b.titulo.trim() });
        (b.elementos || []).forEach(function (x) { if (String(x).trim()) f.push({ tipo: 'elemento', texto: String(x).trim() }); });
      } else if (b.tipo === 'imagen') {
        if (b.imagen || String(b.pie || '').trim()) f.push({ tipo: 'imagen', texto: String(b.pie || '').trim(), imagen: b.imagen || '' });
      }
    });
    return f;
  }

  // Fin de la frase que empieza en `desde` (se lee frase por frase: Chrome corta las lecturas largas)
  function finDeFrase(texto, desde) {
    var re = /[.!?…]+["»”)]*\s+/g;
    re.lastIndex = desde;
    var m = re.exec(texto);
    return m ? m.index + m[0].length : texto.length;
  }

  // Inicio de la palabra donde cae `posicion` (para seguir desde esa palabra al reanudar)
  function inicioDePalabra(texto, posicion) {
    var i = Math.max(0, Math.min(posicion, texto.length));
    while (i > 0 && !/\s/.test(texto[i - 1])) i--;
    return i;
  }

  function leerPreferencias() {
    var p = {};
    try { p = JSON.parse(localStorage.getItem(CLAVE)) || {}; } catch (e) { p = {}; }
    var r = {};
    Object.keys(PREFERENCIAS).forEach(function (k) {
      var valido = OPCIONES[k] ? OPCIONES[k].some(function (o) { return o[0] === p[k]; }) : typeof p[k] === 'boolean';
      r[k] = valido ? p[k] : PREFERENCIAS[k];
    });
    return r;
  }
  function guardarPreferencias(p) {
    try { localStorage.setItem(CLAVE, JSON.stringify(p)); } catch (e) { /* sin almacenamiento: solo esta visita */ }
  }

  function movimientoReducido() {
    return document.documentElement.dataset.evMovimiento === 'reducido'
      || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }

  // Voz en español: primero la de México, luego Latinoamérica y España; entre ellas, las "naturales"
  function elegirVoz() {
    if (!('speechSynthesis' in window)) return null;
    var voces = window.speechSynthesis.getVoices().filter(function (v) { return /^es([-_]|$)/i.test(v.lang); });
    var orden = ['es-mx', 'es-us', 'es-419', 'es-es'];
    function puntos(v) {
      var lang = v.lang.replace('_', '-').toLowerCase();
      var i = orden.indexOf(lang);
      return (i === -1 ? orden.length : i) * 10 - (/natural|online/i.test(v.name) ? 5 : 0) - (v.localService ? 1 : 0);
    }
    voces.sort(function (a, b) { return puntos(a) - puntos(b); });
    return voces[0] || null;
  }

  document.addEventListener('DOMContentLoaded', function () {
    var modal = document.querySelector('[data-ev-inmersiva]');
    var abrir = document.querySelectorAll('[data-ev-inmersiva-abrir]');
    if (!modal || !abrir.length) return;

    var hoja = modal.querySelector('[data-ev-inmersiva-hoja]');
    var cuerpo = modal.querySelector('[data-ev-inmersiva-cuerpo]');
    var contenedor = modal.querySelector('[data-ev-inmersiva-texto]');
    var dialogo = modal.querySelector('[data-ev-inmersiva-dialogo]');
    var panel = modal.querySelector('[data-ev-inmersiva-panel]');
    var botonOpciones = modal.querySelector('[data-ev-inmersiva-opciones]');
    var aviso = modal.querySelector('[data-ev-inmersiva-aviso]');
    var botonReproducir = modal.querySelector('[data-ev-inmersiva-reproducir]');
    var imagenes = modal.dataset.evImagenes || '';
    var sintesis = 'speechSynthesis' in window ? window.speechSynthesis : null;

    var prefs = leerPreferencias();
    var fragmentos = [];
    var nodos = [];
    var voz = null;
    var est = { actual: -1, leyendo: false, palabra: null, termino: false, posicion: 0 };
    var turno = 0;

    // ------------------------------------------------------------ opciones
    Object.keys(OPCIONES).forEach(function (grupo) {
      var caja = modal.querySelector('[data-ev-inmersiva-grupo="' + grupo + '"]');
      OPCIONES[grupo].forEach(function (o) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'ev-chip ev-chip-boton';
        b.textContent = o[1];
        b.dataset.valor = o[0];
        b.addEventListener('click', function () { cambiar(grupo, o[0]); });
        caja.appendChild(b);
      });
    });
    modal.querySelectorAll('[data-ev-inmersiva-interruptor]').forEach(function (c) {
      c.addEventListener('change', function () { cambiar(c.dataset.evInmersivaInterruptor, c.checked); });
    });
    // Opciones en una ventana centrada: se cierra con la X, con Esc o al dar clic afuera
    function abrirOpciones() {
      dialogo.hidden = false;
      botonOpciones.setAttribute('aria-expanded', 'true');
      var activo = panel.querySelector('.ev-chip-boton.activo') || panel;
      activo.focus();
    }
    function cerrarOpciones(devolverFoco) {
      if (dialogo.hidden) return;
      dialogo.hidden = true;
      botonOpciones.setAttribute('aria-expanded', 'false');
      if (devolverFoco) botonOpciones.focus();
    }
    botonOpciones.addEventListener('click', function () { if (dialogo.hidden) abrirOpciones(); else cerrarOpciones(true); });
    modal.querySelector('[data-ev-inmersiva-cerrar-opciones]').addEventListener('click', function () { cerrarOpciones(true); });
    dialogo.addEventListener('click', function (e) { if (e.target === dialogo) cerrarOpciones(true); });
    // Esc cierra primero las opciones, no toda la vista previa (se escucha antes que Bootstrap)
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !dialogo.hidden) { e.stopPropagation(); e.preventDefault(); cerrarOpciones(true); }
    }, true);

    function aplicarPreferencias() {
      hoja.dataset.tamano = prefs.tamano;
      hoja.dataset.fondo = prefs.fondo;
      hoja.classList.toggle('con-espaciado', prefs.espaciado);
      hoja.classList.toggle('con-enfoque', prefs.enfoque);
      Object.keys(OPCIONES).forEach(function (grupo) {
        modal.querySelectorAll('[data-ev-inmersiva-grupo="' + grupo + '"] button').forEach(function (b) {
          var activo = b.dataset.valor === prefs[grupo];
          b.classList.toggle('activo', activo);
          b.setAttribute('aria-pressed', String(activo));
        });
      });
      modal.querySelectorAll('[data-ev-inmersiva-interruptor]').forEach(function (c) { c.checked = !!prefs[c.dataset.evInmersivaInterruptor]; });
    }

    function cambiar(clave, valor) {
      var antes = prefs.velocidad;
      prefs[clave] = valor;
      guardarPreferencias(prefs);
      aplicarPreferencias();
      // Con otra velocidad se vuelve a leer desde la palabra en que iba
      if (clave === 'velocidad' && valor !== antes && est.leyendo) leer(est.actual, posicionParaSeguir());
    }

    // ------------------------------------------------------------ voz disponible
    function revisarVoz() {
      voz = elegirVoz();
      var mensaje = null;
      if (!sintesis) mensaje = 'Este navegador no puede leer en voz alta. Puedes revisar el texto con las opciones de lectura, o abrir la página en Edge o Chrome para escucharla.';
      else if (!voz) mensaje = 'No se encontró una voz en español en este equipo. En Windows puedes agregarla en Configuración › Hora e idioma › Voz; mientras tanto puedes revisar el texto con las opciones de lectura.';
      aviso.hidden = !mensaje;
      aviso.textContent = mensaje || '';
      botonReproducir.disabled = !voz;
      modal.querySelectorAll('[data-ev-inmersiva-solo-voz]').forEach(function (n) { n.hidden = !voz; });
    }
    if (sintesis && 'onvoiceschanged' in sintesis) sintesis.addEventListener('voiceschanged', revisarVoz);

    // ------------------------------------------------------------ pintar la lección
    function construir() {
      var editor = document.querySelector('[data-ev-editor-bloques]');
      var bloques = [];
      var titulo = '';
      if (editor && typeof editor.evBloques === 'function') {
        bloques = editor.evBloques();
        var campoTitulo = document.getElementById('leccion-titulo');
        titulo = campoTitulo ? campoTitulo.value : '';
      } else {
        try { bloques = JSON.parse(document.getElementById('ev-bloques-datos').textContent) || []; } catch (e) { bloques = []; }
      }
      if (!titulo.trim()) {
        var h1 = document.querySelector('.page-titulo');
        titulo = h1 ? h1.textContent : '';
      }
      fragmentos = fragmentosDe(titulo, bloques);
      contenedor.textContent = '';
      nodos = [];
      nodos = fragmentos.map(function (f, i) {
        var nodo;
        if (f.tipo === 'imagen') {
          nodo = document.createElement('figure');
          nodo.className = 'ev-inmersiva-imagen';
          if (f.imagen) {
            var img = document.createElement('img');
            img.src = imagenes + encodeURIComponent(f.imagen);
            img.alt = f.texto;
            nodo.appendChild(img);
          }
          if (f.texto) {
            var pie = document.createElement('figcaption');
            pie.className = 'ev-inmersiva-leible';
            nodo.appendChild(pie);
          }
        } else {
          nodo = document.createElement(f.tipo === 'titulo' ? 'h3' : 'p');
          nodo.className = 'ev-inmersiva-' + f.tipo + (f.tipo === 'nota' ? ' ev-nota-' + f.tono : '') + ' ev-inmersiva-leible-caja';
          if (f.tipo === 'nota') {
            var ic = document.createElement('i');
            ic.className = 'fa-solid ' + TONOS[f.tono] + ' ev-inmersiva-nota-icono';
            ic.setAttribute('aria-hidden', 'true');
            nodo.appendChild(ic);
          }
          if (f.tipo === 'elemento') {
            var check = document.createElement('i');
            check.className = 'fa-solid fa-check ev-inmersiva-elemento-icono';
            check.setAttribute('aria-hidden', 'true');
            nodo.appendChild(check);
          }
          var texto = document.createElement('span');
          texto.className = 'ev-inmersiva-leible';
          nodo.appendChild(texto);
        }
        nodo.dataset.indice = String(i);
        if (f.texto) {
          nodo.classList.add('se-lee');
          nodo.tabIndex = 0;
          nodo.setAttribute('role', 'button');
          nodo.setAttribute('aria-label', 'Leer desde aquí: ' + f.texto);
          nodo.addEventListener('click', function () { irA(i); });
          nodo.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); irA(i); }
          });
        }
        contenedor.appendChild(nodo);
        pintarTexto(i);
        return nodo;
      });
    }

    // Texto de un fragmento, con la palabra que se lee resaltada
    function pintarTexto(i) {
      var nodo = nodos[i] || contenedor.children[i];   // mientras se arma, aún no está en `nodos`
      var f = fragmentos[i];
      if (!nodo || !f || !f.texto) return;
      var caja = nodo.querySelector('.ev-inmersiva-leible');
      var p = i === est.actual ? est.palabra : null;
      caja.textContent = '';
      if (!p) { caja.textContent = f.texto; return; }
      caja.appendChild(document.createTextNode(f.texto.slice(0, p[0])));
      var marca = document.createElement('mark');
      marca.className = 'ev-inmersiva-palabra';
      marca.textContent = f.texto.slice(p[0], p[1]);
      caja.appendChild(marca);
      caja.appendChild(document.createTextNode(f.texto.slice(p[1])));
    }

    function pintarEstado(desplazar) {
      nodos.forEach(function (n, i) { n.classList.toggle('actual', i === est.actual); });
      var icono = botonReproducir.querySelector('i');
      icono.className = 'fa-solid ' + (est.leyendo ? 'fa-pause' : 'fa-play');
      botonReproducir.setAttribute('aria-label', est.leyendo ? 'Pausar' : 'Escuchar');
      botonReproducir.title = est.leyendo ? 'Pausar' : 'Escuchar';
      if (desplazar && nodos[est.actual]) {
        nodos[est.actual].scrollIntoView({ block: 'center', behavior: movimientoReducido() ? 'auto' : 'smooth' });
      }
    }

    function marcar(i, palabra) {
      var anterior = est.actual;
      est.actual = i;
      est.palabra = palabra;
      if (anterior !== i && anterior >= 0) pintarTexto(anterior);
      pintarTexto(i);
      pintarEstado(anterior !== i);
    }

    // ------------------------------------------------------------ lectura
    function siguienteQueSeLee(desde, paso) {
      for (var i = desde; i >= 0 && i < fragmentos.length; i += paso) if (fragmentos[i].texto) return i;
      return -1;
    }

    function posicionParaSeguir() {
      return est.palabra ? est.palabra[0] : est.posicion;
    }

    // Lee el fragmento `i` desde la posición `desde`, frase por frase, y al terminar sigue con el siguiente
    function leer(i, desde) {
      if (!sintesis || !voz || i < 0) return;
      var mio = ++turno;
      sintesis.cancel();
      var texto = fragmentos[i].texto;
      desde = inicioDePalabra(texto, desde || 0);
      var hasta = finDeFrase(texto, desde);
      est.leyendo = true;
      est.termino = false;
      est.posicion = desde;
      marcar(i, null);
      var dicho = new SpeechSynthesisUtterance(texto.slice(desde, hasta));
      dicho.voice = voz;
      dicho.lang = voz.lang;
      dicho.rate = RITMO[prefs.velocidad] || 1;
      dicho.onboundary = function (e) {
        if (mio !== turno || (e.name && e.name !== 'word')) return;
        var inicio = desde + e.charIndex;
        var largo = e.charLength || ((texto.slice(inicio).match(/^\S+/) || [''])[0].length);
        var fin = inicio + largo;
        // Sin signos al final de la palabra resaltada
        while (fin > inicio + 1 && /[.,;:!?…»”)"]/.test(texto[fin - 1])) fin--;
        marcar(i, [inicio, Math.min(fin, texto.length)]);
      };
      dicho.onend = function () {
        if (mio !== turno) return;
        if (hasta < texto.length) { leer(i, hasta); return; }
        var otro = siguienteQueSeLee(i + 1, 1);
        if (otro !== -1) { leer(otro, 0); return; }
        est.leyendo = false;
        est.termino = true;
        marcar(i, null);
      };
      dicho.onerror = function (e) {
        if (mio !== turno || e.error === 'interrupted' || e.error === 'canceled') return;
        est.leyendo = false;
        marcar(i, null);
        aviso.hidden = false;
        aviso.textContent = 'No se pudo leer en voz alta (' + e.error + '). Intenta de nuevo o revisa la voz del equipo.';
      };
      sintesis.speak(dicho);
    }

    function pausar() {
      turno++;
      est.posicion = posicionParaSeguir();
      est.leyendo = false;
      if (sintesis) sintesis.cancel();
      pintarEstado(false);
    }

    function reproducir() {
      if (!voz) return;
      if (est.termino || est.actual < 0) { leer(siguienteQueSeLee(0, 1), 0); return; }
      leer(est.actual, posicionParaSeguir());
    }

    function irA(i) {
      if (est.leyendo) { leer(i, 0); return; }
      est.posicion = 0;
      est.termino = false;
      marcar(i, null);
    }

    function mover(paso) {
      var i = siguienteQueSeLee(est.actual < 0 ? 0 : est.actual + paso, paso);
      if (i !== -1) irA(i);
    }

    botonReproducir.addEventListener('click', function () { if (est.leyendo) pausar(); else reproducir(); });
    modal.querySelector('[data-ev-inmersiva-anterior]').addEventListener('click', function () { mover(-1); });
    modal.querySelector('[data-ev-inmersiva-siguiente]').addEventListener('click', function () { mover(1); });

    // ------------------------------------------------------------ abrir y cerrar
    modal.addEventListener('show.bs.modal', function () {
      est = { actual: -1, leyendo: false, palabra: null, termino: false, posicion: 0 };
      cerrarOpciones(false);
      aplicarPreferencias();
      revisarVoz();
      construir();
      pintarEstado(false);
      cuerpo.scrollTop = 0;
    });
    modal.addEventListener('hide.bs.modal', function () {
      turno++;
      est.leyendo = false;
      if (sintesis) sintesis.cancel();
    });
    window.addEventListener('pagehide', function () { if (sintesis) sintesis.cancel(); });
  });
})();
