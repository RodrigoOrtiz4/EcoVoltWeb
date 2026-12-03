/* =====================================================================
   EcoVolt — comportamiento común de la web (sin dependencias salvo Bootstrap y AOS)

   - Accesibilidad: tamaño de letra, modo oscuro, alto contraste, reducir movimiento y leer en voz alta (RNF-U-003)
   - Mostrar/ocultar contraseña, medidor de fortaleza y "las contraseñas coinciden"
   - Campos obligatorios: marca el error antes de enviar
   - Evita doble envío de formularios
   - Modales de confirmación y reapertura de un modal tras un error del servidor
   - Menú superior que se despliega al pasar el cursor
   - Filtros que actualizan la tabla sin recargar la página
   - Animaciones AOS respetando prefers-reduced-motion
   ===================================================================== */
(function () {
  'use strict';

  var CLAVE_ACCESIBILIDAD = 'ev-accesibilidad';
  var ESPECIALES = '!@#$%^&*()_+-=[]{};:\'",.<>/?';

  /* ---------------------------------------------------------- utilidades */
  function leerPreferencias() {
    try { return JSON.parse(localStorage.getItem(CLAVE_ACCESIBILIDAD)) || {}; } catch (e) { return {}; }
  }
  function guardarPreferencias(p) {
    try { localStorage.setItem(CLAVE_ACCESIBILIDAD, JSON.stringify(p)); } catch (e) { /* sin almacenamiento: solo esta visita */ }
  }
  function aplicarPreferencias(p) {
    var html = document.documentElement;
    html.dataset.evTexto = p.texto || 'normal';
    html.dataset.evContraste = p.contraste ? 'alto' : 'normal';
    html.dataset.evMovimiento = p.movimiento ? 'reducido' : 'normal';
    html.dataset.evVoz = p.voz ? 'si' : 'no';   // js/voz.js: leer en voz alta el texto seleccionado
    html.dataset.evTema = p.oscuro ? 'oscuro' : 'claro';
    html.setAttribute('data-bs-theme', p.oscuro ? 'dark' : 'light');   // modales, menús y controles de Bootstrap
    ajustarMenuSuperior();
  }

  /*
   * El menú superior se mide de verdad: con letra grande (A+, A++) o con muchos apartados
   * (Administración) ya no cabe aunque la ventana sea ancha. Si se encima con la campana y la
   * cuenta, primero se compacta y, si aun así no cabe, se usa el menú lateral como en tableta.
   */
  function ajustarMenuSuperior() {
    var html = document.documentElement;
    var barra = document.querySelector('.ev-topbar');
    if (!barra) return;
    html.classList.remove('ev-menu-compacto', 'ev-menu-lateral');
    if (getComputedStyle(barra).display === 'none') return;   // tableta o celular: ya usa el menú lateral
    var noCabe = function () {
      var acciones = barra.querySelector('.ev-topbar-acciones');
      var items = barra.querySelectorAll('.ev-topnav-lista > li');
      if (!acciones || !items.length) return false;
      var limite = acciones.getBoundingClientRect().left - 8;
      return items[items.length - 1].getBoundingClientRect().right > limite;
    };
    if (!noCabe()) return;
    html.classList.add('ev-menu-compacto');
    if (noCabe()) html.classList.add('ev-menu-lateral');
  }

  /* Colores de las gráficas: salen de las variables CSS para seguir el modo claro u oscuro. */
  function coloresGrafica() {
    var estilo = getComputedStyle(document.documentElement);
    var v = function (n) { return estilo.getPropertyValue(n).trim(); };
    return { texto: v('--ev-grafica-texto'), textoFuerte: v('--ev-grafica-texto-fuerte'), rejilla: v('--ev-grafica-rejilla'), eje: v('--ev-grafica-eje') };
  }
  window.evColoresGrafica = coloresGrafica;

  /* Al cambiar de modo, las gráficas ya dibujadas toman los colores nuevos sin recargar. */
  function recolorearGraficas() {
    if (!window.Chart || !Chart.instances) return;
    var c = coloresGrafica();
    Chart.defaults.color = c.texto;
    Object.keys(Chart.instances).forEach(function (k) {
      var grafica = Chart.instances[k], o = grafica.options;
      Object.keys(o.scales || {}).forEach(function (eje) {
        var e = o.scales[eje];
        var categorias = (o.indexAxis === 'y' && eje === 'y');   // nombres de las áreas: texto fuerte
        if (e.ticks) e.ticks.color = categorias ? c.textoFuerte : c.texto;
        if (e.grid && e.grid.display !== false) e.grid.color = c.rejilla;
        if (e.border && e.border.display !== false) e.border.color = c.eje;
        if (e.title) e.title.color = c.texto;
      });
      if (o.plugins && o.plugins.legend && o.plugins.legend.labels) o.plugins.legend.labels.color = c.texto;
      grafica.update('none');
    });
  }

  /* Cierra el panel de accesibilidad después de elegir una opción. */
  function cerrarPanelAccesibilidad(origen) {
    var boton = origen.closest('.dropup') && origen.closest('.dropup').querySelector('[data-bs-toggle="dropdown"]');
    if (boton && window.bootstrap) {
      bootstrap.Dropdown.getOrCreateInstance(boton).hide();
      boton.focus({ preventScroll: true });
    }
  }
  function movimientoReducido() {
    return document.documentElement.dataset.evMovimiento === 'reducido' ||
      (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }
  function nota(campo) {
    var grupo = campo.closest('.ev-field');
    return grupo ? grupo.querySelector('.ev-field-note') : null;
  }
  function marcarError(campo, mensaje) {
    campo.classList.add('is-invalid');
    campo.setAttribute('aria-invalid', 'true');
    var envoltura = campo.closest('.ev-input-icono');
    if (envoltura) envoltura.classList.add('is-invalid');
    var n = nota(campo);
    if (n) {
      n.className = 'ev-field-note is-error';
      n.innerHTML = '';
      var i = document.createElement('i');
      i.className = 'fa-solid fa-circle-exclamation';
      i.setAttribute('aria-hidden', 'true');
      n.appendChild(i);
      n.appendChild(document.createTextNode(' ' + mensaje));
    }
  }
  function limpiarError(campo) {
    if (!campo.classList.contains('is-invalid')) return;
    campo.classList.remove('is-invalid');
    campo.removeAttribute('aria-invalid');
    var envoltura = campo.closest('.ev-input-icono');
    if (envoltura) envoltura.classList.remove('is-invalid');
    var n = nota(campo);
    if (n && n.classList.contains('is-error')) { n.className = 'ev-field-note'; n.textContent = ''; }
  }

  /* -------------------------------------------------------- accesibilidad */
  function iniciarAccesibilidad() {
    var p = leerPreferencias();
    aplicarPreferencias(p);

    document.querySelectorAll('[data-ev-texto-opcion]').forEach(function (boton) {
      boton.classList.toggle('active', (p.texto || 'normal') === boton.dataset.evTextoOpcion);
      boton.setAttribute('aria-pressed', boton.classList.contains('active') ? 'true' : 'false');
      boton.addEventListener('click', function () {
        p.texto = boton.dataset.evTextoOpcion;
        guardarPreferencias(p); aplicarPreferencias(p);
        document.querySelectorAll('[data-ev-texto-opcion]').forEach(function (b) {
          b.classList.toggle('active', b === boton);
          b.setAttribute('aria-pressed', b === boton ? 'true' : 'false');
        });
        cerrarPanelAccesibilidad(boton);
      });
    });
    // Ojo: <html> también lleva data-ev-contraste / data-ev-movimiento; por eso se buscan solo los <input>.
    [['data-ev-oscuro', 'oscuro'], ['data-ev-contraste', 'contraste'], ['data-ev-movimiento', 'movimiento'], ['data-ev-voz', 'voz']].forEach(function (par) {
      document.querySelectorAll('input[' + par[0] + ']').forEach(function (interruptor) {
        interruptor.checked = !!p[par[1]];
        interruptor.addEventListener('change', function () {
          p[par[1]] = interruptor.checked;
          guardarPreferencias(p); aplicarPreferencias(p);
          document.querySelectorAll('input[' + par[0] + ']').forEach(function (otro) { otro.checked = interruptor.checked; });
          if (par[1] === 'oscuro' || par[1] === 'contraste') recolorearGraficas();
          cerrarPanelAccesibilidad(interruptor);
        });
      });
    });
  }

  /* ---------------------------------------------------------- contraseñas */
  function iniciarContrasenas() {
    document.querySelectorAll('[data-ev-ver-contrasena]').forEach(function (boton) {
      boton.addEventListener('click', function () {
        var campo = boton.parentElement.querySelector('input');
        var visible = campo.type === 'text';
        campo.type = visible ? 'password' : 'text';
        boton.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
        boton.setAttribute('aria-pressed', visible ? 'false' : 'true');
        var icono = boton.querySelector('i');
        icono.className = visible ? 'fa-regular fa-eye' : 'fa-regular fa-eye-slash';
      });
    });

    document.querySelectorAll('input[data-ev-fortaleza]').forEach(function (campo) {
      var grupo = campo.closest('.ev-field');
      var barras = grupo.querySelector('.ev-fortaleza');
      var requisitos = grupo.querySelectorAll('.ev-requisitos li');
      function evaluar() {
        var v = campo.value;
        var cumple = {
          longitud: v.length >= 8,
          mayuscula: /\p{Lu}/u.test(v),
          numero: /\d/.test(v),
          especial: v.split('').some(function (c) { return ESPECIALES.indexOf(c) >= 0; })
        };
        var nivel = 0;
        requisitos.forEach(function (li) {
          var ok = cumple[li.dataset.requisito];
          if (ok) nivel++;
          li.classList.toggle('cumple', ok);
          li.querySelector('i').className = ok ? 'fa-solid fa-circle-check' : 'fa-regular fa-circle';
        });
        if (barras) barras.dataset.nivel = v === '' ? '0' : String(nivel);
      }
      campo.addEventListener('input', evaluar);
      evaluar();
    });

    document.querySelectorAll('input[data-ev-confirmar]').forEach(function (confirmacion) {
      var original = document.getElementById(confirmacion.dataset.evConfirmar);
      if (!original) return;
      function comparar() {
        var n = nota(confirmacion);
        if (!n || confirmacion.classList.contains('is-invalid')) return;
        if (confirmacion.value === '') { n.className = 'ev-field-note'; n.textContent = ''; return; }
        var iguales = confirmacion.value === original.value;
        n.className = 'ev-field-note ' + (iguales ? 'is-success' : 'is-error');
        n.innerHTML = '<i class="fa-solid ' + (iguales ? 'fa-circle-check' : 'fa-circle-exclamation') + '" aria-hidden="true"></i> ' +
          (iguales ? 'Las contraseñas coinciden' : 'Las contraseñas no coinciden');
      }
      confirmacion.addEventListener('input', comparar);
      original.addEventListener('input', comparar);
    });
  }

  /* -------------------------------------------------------- formularios */
  function iniciarFormularios() {
    document.querySelectorAll('.form-control, .form-select').forEach(function (campo) {
      campo.addEventListener('input', function () { limpiarError(campo); });
      campo.addEventListener('change', function () { limpiarError(campo); });
    });

    document.querySelectorAll('form[data-ev-formulario]').forEach(function (form) {
      form.addEventListener('submit', function (evento) {
        var primero = null;
        form.querySelectorAll('[required]').forEach(function (campo) {
          if (campo.disabled || String(campo.value).trim() !== '') return;
          marcarError(campo, campo.dataset.evRequerido || 'Este campo es obligatorio.');
          primero = primero || campo;
        });
        if (primero) {
          evento.preventDefault();
          primero.focus();
          return;
        }
        if (form.dataset.evEnviando === '1') { evento.preventDefault(); return; }
        form.dataset.evEnviando = '1';
        var boton = evento.submitter || form.querySelector('[type="submit"]');
        if (boton) {
          // Un botón desactivado no envía su name/value (p. ej. estatus="en_atencion"): se copia a un campo oculto.
          if (boton.name) {
            var oculto = document.createElement('input');
            oculto.type = 'hidden'; oculto.name = boton.name; oculto.value = boton.value;
            form.appendChild(oculto);
          }
          boton.disabled = true;
          if (boton.dataset.evCargando) {
            boton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + boton.dataset.evCargando;
          }
        }
      });
    });
  }

  /* ------------------------------------------------------------- modales */
  function iniciarModales() {
    // Los modales se mueven al final de <body>. Dentro del contenido animado quedaban
    // debajo del fondo oscuro (que Bootstrap pone en <body>) y la pantalla se bloqueaba.
    document.querySelectorAll('.modal').forEach(function (modal) {
      if (modal.parentElement !== document.body) document.body.appendChild(modal);
    });

    // Delegación: también funciona con filas que llegan después por los filtros.
    document.addEventListener('click', function (evento) {
      var disparador = evento.target.closest('[data-ev-confirmar-accion], [data-ev-modal-formulario]');
      if (!disparador) return;
      var d = disparador.dataset;
      var modal = document.getElementById(d.evConfirmarAccion || d.evModalFormulario);
      if (!modal) return;
      modal.querySelector('form').setAttribute('action', d.evAccion);
      modal.querySelectorAll('[data-ev-alerta-modal]').forEach(function (a) { a.remove(); });

      if (d.evConfirmarAccion) {
        // Confirmación con su propio texto y destino.
        if (d.evTitulo) modal.querySelector('[data-ev-modal-titulo]').textContent = d.evTitulo;
        if (d.evMensaje) modal.querySelector('[data-ev-modal-mensaje]').textContent = d.evMensaje;
        if (d.evBoton) modal.querySelector('[data-ev-modal-boton]').lastChild.textContent = ' ' + d.evBoton;
        var campoValor = modal.querySelector('[data-ev-modal-valor]');
        if (campoValor) campoValor.value = d.evValor || '';
      } else {
        // Formulario que llena sus campos desde el botón (p. ej. restablecer contraseña o editar un grupo):
        // primero se vacía lo que quedó de la vez anterior y luego se llena con los datos del botón.
        modal.querySelectorAll('.is-invalid').forEach(limpiarError);
        modal.querySelectorAll('input:not([type=hidden]), textarea').forEach(function (c) { c.value = ''; c.dispatchEvent(new Event('input')); });
        modal.querySelectorAll('[data-ev-rellenar]').forEach(function (el) {
          var valor = d[el.dataset.evRellenar] || '';
          if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') el.value = valor; else el.textContent = valor;
        });
        modal.dispatchEvent(new CustomEvent('ev:rellenado', { detail: d }));
      }
      bootstrap.Modal.getOrCreateInstance(modal).show();
    });

    // Al abrir un modal, el foco va a su primer campo; al cerrarlo se reactiva su botón.
    document.querySelectorAll('.modal').forEach(function (modal) {
      modal.addEventListener('shown.bs.modal', function () {
        var campo = modal.querySelector('input:not([type=hidden]):not([disabled]), select, textarea');
        if (campo) campo.focus();
      });
      modal.addEventListener('hidden.bs.modal', function () {
        var form = modal.querySelector('form');
        if (form) { form.dataset.evEnviando = ''; form.querySelectorAll('[type=submit]').forEach(function (b) { b.disabled = false; }); }
      });
    });

    // Si el servidor devolvió errores de un modal, se vuelve a abrir. Cuando el error no es de un
    // campo (p. ej. el servidor no respondió), el mensaje se muestra dentro del modal: la página
    // de atrás lo oculta mientras el modal está abierto.
    var abrir = document.body.dataset.evAbrirModal;
    if (abrir && document.getElementById(abrir)) {
      var modalAbrir = document.getElementById(abrir);
      var mensaje = document.body.dataset.evModalAlerta;
      var cuerpo = modalAbrir.querySelector('.modal-body');
      if (mensaje && cuerpo) {
        var aviso = document.createElement('div');
        aviso.className = 'ev-alert ev-alert-danger animate__animated animate__fadeIn mt-3';
        aviso.setAttribute('role', 'alert');
        aviso.setAttribute('data-ev-alerta-modal', '');
        aviso.innerHTML = '<i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><p></p>';
        aviso.querySelector('p').textContent = mensaje;
        cuerpo.insertBefore(aviso, cuerpo.firstChild);
      }
      bootstrap.Modal.getOrCreateInstance(modalAbrir).show();
    }
  }

  /* ------------------------------------------------------------- copiar */
  // <button data-ev-copiar="W265N4">: copia el texto y lo confirma en el mismo botón.
  function iniciarCopiar() {
    document.addEventListener('click', function (e) {
      var boton = e.target.closest('[data-ev-copiar]');
      if (!boton || !navigator.clipboard) return;
      navigator.clipboard.writeText(boton.dataset.evCopiar).then(function () {
        var original = boton.getAttribute('aria-label') || '';
        boton.classList.add('copiado');
        boton.setAttribute('aria-label', 'Copiado');
        setTimeout(function () { boton.classList.remove('copiado'); boton.setAttribute('aria-label', original); }, 1500);
      });
    });
  }

  /* ------------------------------------------------------- menú superior */
  // Con ratón, las secciones se despliegan al pasar el cursor.
  // Con teclado o en pantalla táctil se abren con clic (Bootstrap).
  function iniciarMenuSuperior() {
    if (!window.matchMedia || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
    document.querySelectorAll('.ev-topnav .dropdown').forEach(function (grupo) {
      var boton = grupo.querySelector('[data-bs-toggle="dropdown"]');
      if (!boton) return;
      var menu = bootstrap.Dropdown.getOrCreateInstance(boton);
      var espera = null;
      grupo.addEventListener('mouseenter', function () {
        clearTimeout(espera);
        menu.show();
      });
      grupo.addEventListener('mouseleave', function () {
        espera = setTimeout(function () { menu.hide(); }, 160);
      });
    });
  }

  /* --------------------------------------------- filtros sin recargar la página */
  // <form data-ev-filtro-vivo="#resultados">: al escribir o elegir, pide al servidor solo los resultados
  // (la paginación de cualquier [data-ev-resultados] con id también va sin recargar)
  // y reemplaza ese contenedor; la página no se recarga ni cambia su dirección. Sin JavaScript,
  // el formulario sigue funcionando de forma normal.
  // Las filas nuevas entran una tras otra (se omite con movimiento reducido).
  function animarResultados(destino) {
    if (movimientoReducido()) return;
    var piezas = destino.querySelectorAll('tbody > tr, .ev-envios > li, .ev-lista-reportes > li, .ev-vacio, .ev-tabla-pie');
    piezas.forEach(function (pieza, i) {
      pieza.style.setProperty('--ev-orden', String(Math.min(i, 12)));
      pieza.classList.remove('ev-entrada');
      void pieza.offsetWidth; // reinicia la animación
      pieza.classList.add('ev-entrada');
    });
  }

  // Pide la página en `url` y reemplaza solo el contenedor `destino` (por su id).
  // Una petición nueva cancela el resultado de la anterior.
  function cargarResultados(destino, url) {
    var mia = (destino.evPeticion = (destino.evPeticion || 0) + 1);
    destino.setAttribute('aria-busy', 'true');
    // Solo se atenúa si la respuesta tarda; así no parpadea en cada tecla.
    var atenuar = setTimeout(function () { destino.classList.add('ev-cargando'); }, 250);
    fetch(url, { credentials: 'same-origin' })
      .then(function (r) {
        // Si la sesión expiró, la web manda al inicio de sesión: se sigue esa navegación.
        if (r.redirected && new URL(r.url).pathname !== new URL(url, location.href).pathname) {
          location.href = r.url;
          return null;
        }
        return r.text();
      })
      .then(function (html) {
        if (html === null || mia !== destino.evPeticion) return;
        var nuevo = new DOMParser().parseFromString(html, 'text/html').getElementById(destino.id);
        if (!nuevo) { location.href = url; return; }
        destino.innerHTML = nuevo.innerHTML;
        animarResultados(destino);
        destino.dispatchEvent(new CustomEvent('ev:actualizado', { bubbles: true }));
      })
      .catch(function () { location.href = url; })
      .finally(function () {
        clearTimeout(atenuar);
        if (mia !== destino.evPeticion) return;
        destino.removeAttribute('aria-busy');
        destino.classList.remove('ev-cargando');
      });
  }

  function iniciarFiltros() {
    // Paginación sin recargar en cualquier contenedor [data-ev-resultados] con id.
    document.addEventListener('click', function (e) {
      var enlace = e.target.closest('[data-ev-resultados] .pagination a.page-link');
      if (!enlace) return;
      var destino = enlace.closest('[data-ev-resultados]');
      if (!destino.id) return;
      e.preventDefault();
      if (enlace.closest('.disabled, .active')) return;
      cargarResultados(destino, enlace.getAttribute('href'));
    });

    document.querySelectorAll('form[data-ev-filtro-vivo]').forEach(function (form) {
      var destino = document.querySelector(form.dataset.evFiltroVivo);
      if (!destino || !destino.id) return;
      var limpiar = form.querySelector('[data-ev-limpiar-filtros]');
      var espera = null;

      function consulta() {
        var datos = new URLSearchParams();
        new FormData(form).forEach(function (valor, clave) {
          if (String(valor).trim() !== '') datos.append(clave, String(valor).trim());
        });
        return datos.toString();
      }
      function actualizarLimpiar() {
        if (limpiar) limpiar.hidden = consulta() === '';
      }
      function filtrar() {
        var q = consulta();
        cargarResultados(destino, form.getAttribute('action') + (q ? '?' + q : ''));
        actualizarLimpiar();
      }

      form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(espera); filtrar(); });
      form.addEventListener('input', function (e) {
        if (e.target.tagName !== 'INPUT' || e.target.type === 'radio' || e.target.type === 'checkbox') return;
        clearTimeout(espera);
        espera = setTimeout(filtrar, 350);
      });
      form.addEventListener('change', function (e) {
        if (e.target.tagName === 'SELECT' || e.target.type === 'radio' || e.target.type === 'checkbox') { clearTimeout(espera); filtrar(); }
      });
      if (limpiar) {
        limpiar.addEventListener('click', function (e) {
          e.preventDefault();
          Array.prototype.forEach.call(form.elements, function (c) { if (c.name) c.value = ''; });
          filtrar();
        });
      }
      actualizarLimpiar();
    });
  }

  /* ----------------------------------------------------------- animaciones */
  function iniciarAnimaciones() {
    if (window.AOS) {
      window.AOS.init({ duration: 600, easing: 'ease-out', once: true, offset: 40, disable: movimientoReducido });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    iniciarAccesibilidad();
    iniciarContrasenas();
    iniciarFormularios();
    iniciarModales();
    iniciarMenuSuperior();
    ajustarMenuSuperior();
    var esperaMenu = null;
    window.addEventListener('resize', function () { clearTimeout(esperaMenu); esperaMenu = setTimeout(ajustarMenuSuperior, 100); });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(ajustarMenuSuperior);
    iniciarFiltros();
    iniciarCopiar();
    iniciarAnimaciones();
  });
})();
