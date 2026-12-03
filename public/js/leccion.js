/* =====================================================================
   EcoVolt — editor de bloques de una lección
   Bloques: texto, nota (consejo, dato o importante), lista e imagen. Se agregan, mueven y
   quitan aquí; al guardar, todos viajan en el campo oculto "bloques" (JSON) y la API los
   valida. Las imágenes se reducen en el navegador (lado mayor de 1280 px, JPG) y se suben
   en cuanto se eligen; el bloque guarda solo el nombre que devuelve la API.
   ===================================================================== */
(function () {
  'use strict';

  var TIPOS = {
    texto:  { nombre: 'Texto',  icono: 'fa-solid fa-paragraph' },
    nota:   { nombre: 'Nota',   icono: 'fa-solid fa-note-sticky' },
    lista:  { nombre: 'Lista',  icono: 'fa-solid fa-list-check' },
    imagen: { nombre: 'Imagen', icono: 'fa-regular fa-image' }
  };
  var TONOS = [
    { valor: 'consejo', texto: 'Consejo', icono: 'fa-lightbulb' },
    { valor: 'dato', texto: 'Dato', icono: 'fa-wand-magic-sparkles' },
    { valor: 'aviso', texto: 'Importante', icono: 'fa-triangle-exclamation' }
  ];
  var MAX_BLOQUES = 30;
  var MAX_ELEMENTOS = 10;
  var LADO_MAXIMO = 1280;
  var BYTES_MAXIMOS = 580 * 1024;

  /* Crea un elemento: el('button', { class: 'btn', type: 'button' }, [hijos o texto]) */
  function el(etiqueta, atributos, hijos) {
    var nodo = document.createElement(etiqueta);
    Object.keys(atributos || {}).forEach(function (k) {
      if (k === 'texto') nodo.textContent = atributos[k];
      else if (atributos[k] === true) nodo.setAttribute(k, '');
      else if (atributos[k] !== false && atributos[k] != null) nodo.setAttribute(k, atributos[k]);
    });
    (hijos || []).forEach(function (h) { if (h) nodo.appendChild(typeof h === 'string' ? document.createTextNode(h) : h); });
    return nodo;
  }
  function icono(clases) { return el('i', { class: clases, 'aria-hidden': 'true' }); }

  document.addEventListener('DOMContentLoaded', function () {
    var editor = document.querySelector('[data-ev-editor-bloques]');
    if (!editor) return;
    var form = editor.closest('form');
    var lista = editor.querySelector('[data-ev-bloques-lista]');
    var campo = form.querySelector('[data-ev-bloques-campo]');
    var estado = form.querySelector('[data-ev-bloques-estado]');
    var botonesAgregar = editor.querySelectorAll('[data-ev-agregar-bloque]');
    var bloques = [];
    try { bloques = JSON.parse(document.getElementById('ev-bloques-datos').textContent) || []; } catch (e) { bloques = []; }
    var cambios = false;
    var enviando = false;
    var subiendo = 0;
    var siguienteId = 0;
    bloques.forEach(function (b) { b._id = ++siguienteId; });
    // La vista previa de la lectura inmersiva (js/lectura.js) lee los bloques como están, aunque no se hayan guardado
    editor.evBloques = function () { return bloques; };

    function marcarCambio() {
      cambios = true;
      if (estado) estado.textContent = 'Tienes cambios sin guardar.';
    }

    // ------------------------------------------------------------ campos
    function campoTexto(b, clave, etiqueta, opciones) {
      var id = 'bloque-' + b._id + '-' + clave;
      var control = el(opciones.filas ? 'textarea' : 'input', {
        class: 'form-control', id: id, maxlength: opciones.max, placeholder: opciones.placeholder || null,
        rows: opciones.filas || null, type: opciones.filas ? null : 'text'
      });
      control.value = b[clave] || '';
      control.addEventListener('input', function () { b[clave] = control.value; marcarCambio(); });
      return el('div', { class: 'ev-field mb-2' }, [
        el('label', { class: 'ev-field-label', for: id }, [etiqueta, opciones.opcional ? el('span', { class: 'text-lowercase fw-normal', texto: ' (opcional)' }) : null]),
        control,
        opciones.ayuda ? el('div', { class: 'ev-field-ayuda', texto: opciones.ayuda }) : null
      ]);
    }

    function cuerpoTexto(b) {
      return [campoTexto(b, 'texto', 'Texto', { max: 3000, filas: 4, placeholder: 'Escribe con frases cortas.', ayuda: 'Deja una línea en blanco entre párrafos.' })];
    }

    function cuerpoNota(b) {
      if (!b.tono) b.tono = 'consejo';
      var grupo = el('div', { class: 'ev-segmentado mb-2', role: 'radiogroup', 'aria-label': 'Tipo de nota' });
      TONOS.forEach(function (t) {
        var id = 'bloque-' + b._id + '-tono-' + t.valor;
        var radio = el('input', { type: 'radio', class: 'btn-check', name: 'tono-' + b._id, id: id, value: t.valor, checked: b.tono === t.valor });
        radio.addEventListener('change', function () {
          b.tono = t.valor;
          var tarjeta = radio.closest('.ev-bloque-editor');
          TONOS.forEach(function (x) { tarjeta.classList.remove('ev-nota-' + x.valor); });
          tarjeta.classList.add('ev-nota-' + t.valor);
          marcarCambio();
        });
        grupo.appendChild(radio);
        grupo.appendChild(el('label', { for: id }, [icono('fa-solid ' + t.icono), ' ' + t.texto]));
      });
      return [
        grupo,
        campoTexto(b, 'titulo', 'Título', { max: 60, placeholder: 'Ej. LED', opcional: true }),
        campoTexto(b, 'texto', 'Texto', { max: 500, filas: 3, placeholder: 'Ej. Usa 75 % menos energía que una incandescente.' })
      ];
    }

    function cuerpoLista(b) {
      if (!Array.isArray(b.elementos) || b.elementos.length === 0) b.elementos = [''];
      var contenedor = el('div', { class: 'ev-lista-elementos' });
      var agregar = el('button', { type: 'button', class: 'btn btn-ev-secondary btn-sm' }, [icono('fa-solid fa-plus'), ' Agregar elemento']);

      function pintar(enfocar) {
        contenedor.innerHTML = '';
        b.elementos.forEach(function (texto, i) {
          var entrada = el('input', { type: 'text', class: 'form-control', maxlength: 150, placeholder: 'Elemento ' + (i + 1), 'aria-label': 'Elemento ' + (i + 1) + ' de la lista' });
          entrada.value = texto;
          entrada.addEventListener('input', function () { b.elementos[i] = entrada.value; marcarCambio(); });
          entrada.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); if (b.elementos.length < MAX_ELEMENTOS) { b.elementos.splice(i + 1, 0, ''); marcarCambio(); pintar(i + 1); } }
          });
          var quitar = el('button', { type: 'button', class: 'btn btn-ev-secondary btn-sm btn-icono', 'aria-label': 'Quitar el elemento ' + (i + 1), title: 'Quitar', disabled: b.elementos.length === 1 }, [icono('fa-solid fa-xmark')]);
          quitar.addEventListener('click', function () { b.elementos.splice(i, 1); marcarCambio(); pintar(Math.max(0, i - 1)); });
          contenedor.appendChild(el('div', { class: 'ev-lista-elemento' }, [icono('fa-solid fa-check ev-lista-elemento-marca'), entrada, quitar]));
        });
        agregar.disabled = b.elementos.length >= MAX_ELEMENTOS;
        if (enfocar != null) { var c = contenedor.querySelectorAll('input')[enfocar]; if (c) c.focus(); }
      }
      agregar.addEventListener('click', function () { b.elementos.push(''); marcarCambio(); pintar(b.elementos.length - 1); });
      pintar(null);
      return [
        campoTexto(b, 'titulo', 'Título', { max: 80, placeholder: 'Ej. Ideas para el salón', opcional: true }),
        el('span', { class: 'ev-field-label d-block', texto: 'Elementos (hasta 10)' }),
        contenedor,
        el('div', { class: 'mt-2' }, [agregar])
      ];
    }

    function cuerpoImagen(b) {
      var vista = el('div', { class: 'ev-bloque-imagen-vista' });
      var aviso = el('p', { class: 'ev-persona-sub mb-0', 'aria-live': 'polite' });
      var idArchivo = 'bloque-' + b._id + '-archivo';
      var archivo = el('input', { type: 'file', class: 'visually-hidden', id: idArchivo, accept: 'image/jpeg,image/png,image/webp' });
      var elegir = el('label', { class: 'btn btn-ev-secondary btn-sm', for: idArchivo }, [icono('fa-solid fa-upload'), b.imagen ? ' Cambiar imagen' : ' Elegir imagen']);

      function pintarVista() {
        vista.innerHTML = '';
        vista.appendChild(b.imagen
          ? el('img', { src: editor.dataset.evImagenes + b.imagen, alt: b.pie || 'Imagen de la lección' })
          : el('span', { class: 'ev-bloque-imagen-vacia' }, [icono('fa-regular fa-image'), el('span', { texto: 'Aún no eliges una imagen' })]));
      }
      archivo.addEventListener('change', function () {
        var f = archivo.files && archivo.files[0];
        archivo.value = '';
        if (!f) return;
        if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { aviso.textContent = 'Elige una imagen JPG, PNG o WebP.'; return; }
        subiendo++;
        elegir.classList.add('disabled');
        aviso.textContent = 'Subiendo imagen…';
        comprimir(f)
          .then(subir)
          .then(function (nombre) { b.imagen = nombre; marcarCambio(); pintarVista(); aviso.textContent = 'Imagen lista.'; elegir.lastChild.textContent = ' Cambiar imagen'; })
          .catch(function (err) { aviso.textContent = (err && err.message) || 'No se pudo subir la imagen. Intenta de nuevo.'; })
          .finally(function () { subiendo--; elegir.classList.remove('disabled'); });
      });
      pintarVista();
      return [
        vista,
        el('div', { class: 'd-flex align-items-center gap-2 flex-wrap my-2' }, [archivo, elegir, aviso]),
        campoTexto(b, 'pie', 'Pie de imagen', { max: 150, placeholder: 'Ej. Lámparas LED en un salón', opcional: true })
      ];
    }

    // ------------------------------------------------------------ imágenes
    function comprimir(archivo) {
      // Se lee como data: (la política de seguridad de la página no permite blob:).
      return new Promise(function (resolver, rechazar) {
        var lector = new FileReader();
        lector.onerror = function () { rechazar(new Error('No se pudo leer la imagen.')); };
        lector.onload = function () { resolver(lector.result); };
        lector.readAsDataURL(archivo);
      }).then(function (url) { return new Promise(function (resolver, rechazar) {
        var img = new Image();
        img.onload = function () {
          var escala = Math.min(1, LADO_MAXIMO / Math.max(img.naturalWidth, img.naturalHeight));
          var lienzo = document.createElement('canvas');
          lienzo.width = Math.round(img.naturalWidth * escala);
          lienzo.height = Math.round(img.naturalHeight * escala);
          var ctx = lienzo.getContext('2d');
          ctx.fillStyle = '#fff';                       // los PNG transparentes quedan sobre blanco
          ctx.fillRect(0, 0, lienzo.width, lienzo.height);
          ctx.drawImage(img, 0, 0, lienzo.width, lienzo.height);
          var calidad = [0.85, 0.75, 0.65, 0.55, 0.45];
          for (var i = 0; i < calidad.length; i++) {
            var datos = lienzo.toDataURL('image/jpeg', calidad[i]);
            if ((datos.length - datos.indexOf(',') - 1) * 0.75 <= BYTES_MAXIMOS) { resolver(datos); return; }
          }
          rechazar(new Error('La imagen es demasiado grande aun reducida. Prueba con otra.'));
        };
        img.onerror = function () { rechazar(new Error('No se pudo leer la imagen.')); };
        img.src = url;
      }); });
    }

    function subir(datosUrl) {
      var cuerpo = new FormData();
      cuerpo.append('_csrf', form.querySelector('input[name="_csrf"]').value);
      cuerpo.append('imagenBase64', datosUrl);
      return fetch(editor.dataset.evSubir, { method: 'POST', body: cuerpo, credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(function (r) {
          return r.json().catch(function () { throw new Error('No se pudo subir la imagen. Si tu sesión terminó, vuelve a entrar.'); });
        })
        .then(function (j) {
          if (!j.ok) throw new Error(j.mensaje || 'No se pudo subir la imagen.');
          return j.imagen;
        });
    }

    // ------------------------------------------------------------ lista de bloques
    function render(enfocarId) {
      lista.innerHTML = '';
      if (bloques.length === 0) {
        lista.appendChild(el('li', { class: 'ev-bloques-vacio' }, [icono('fa-solid fa-layer-group'),
          el('span', { texto: 'La lección aún no tiene contenido. Agrega el primer bloque con los botones de abajo.' })]));
      }
      bloques.forEach(function (b, i) {
        var tipo = TIPOS[b.tipo] || TIPOS.texto;
        var botones = el('span', { class: 'ev-bloque-botones' });
        [['arriba', 'fa-arrow-up', 'Subir', i === 0], ['abajo', 'fa-arrow-down', 'Bajar', i === bloques.length - 1], ['quitar', 'fa-trash', 'Quitar', false]].forEach(function (x) {
          var boton = el('button', { type: 'button', class: 'btn btn-ev-secondary btn-sm btn-icono', title: x[2], 'aria-label': x[2] + ' el bloque ' + (i + 1), disabled: x[3] }, [icono('fa-solid ' + x[1])]);
          boton.addEventListener('click', function () {
            if (x[0] === 'quitar') {
              bloques.splice(i, 1);
              marcarCambio();
              render(bloques[Math.min(i, bloques.length - 1)] ? bloques[Math.min(i, bloques.length - 1)]._id : null);
              return;
            }
            var j = x[0] === 'arriba' ? i - 1 : i + 1;
            bloques.splice(j, 0, bloques.splice(i, 1)[0]);
            marcarCambio();
            render(b._id, x[0]);
          });
          botones.appendChild(boton);
        });
        var cuerpo = { texto: cuerpoTexto, nota: cuerpoNota, lista: cuerpoLista, imagen: cuerpoImagen }[b.tipo] || cuerpoTexto;
        lista.appendChild(el('li', { class: 'ev-bloque-editor' + (b.tipo === 'nota' ? ' ev-nota-' + (b.tono || 'consejo') : ''), 'data-ev-bloque-id': b._id }, [
          el('div', { class: 'ev-bloque-cabecera' }, [
            el('span', { class: 'ev-bloque-tipo' }, [icono(tipo.icono), ' ' + tipo.nombre, el('span', { class: 'ev-persona-sub fw-normal', texto: ' · bloque ' + (i + 1) })]),
            botones
          ]),
          el('div', { class: 'ev-bloque-cuerpo' }, cuerpo(b))
        ]));
      });
      botonesAgregar.forEach(function (bt) { bt.disabled = bloques.length >= MAX_BLOQUES; });
      if (enfocarId != null) {
        var tarjeta = lista.querySelector('[data-ev-bloque-id="' + enfocarId + '"]');
        if (tarjeta) {
          var destino = arguments[1] ? tarjeta.querySelector('.ev-bloque-botones button:not([disabled])') : tarjeta.querySelector('input:not([type=radio]):not([type=file]), textarea');
          if (destino) destino.focus({ preventScroll: true });
          tarjeta.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
      }
    }

    botonesAgregar.forEach(function (boton) {
      boton.addEventListener('click', function () {
        var tipo = boton.dataset.evAgregarBloque;
        var nuevo = { tipo: tipo, _id: ++siguienteId };
        if (tipo === 'nota') nuevo.tono = 'consejo';
        if (tipo === 'lista') nuevo.elementos = [''];
        bloques.push(nuevo);
        marcarCambio();
        render(nuevo._id);
      });
    });

    form.addEventListener('submit', function (e) {
      if (subiendo > 0) {
        e.preventDefault();
        if (estado) estado.textContent = 'Espera a que termine de subir la imagen.';
        return;
      }
      campo.value = JSON.stringify(bloques.map(function (b) {
        var copia = {};
        Object.keys(b).forEach(function (k) { if (k !== '_id') copia[k] = b[k]; });
        if (Array.isArray(copia.elementos)) copia.elementos = copia.elementos.filter(function (x) { return x.trim() !== ''; });
        return copia;
      }));
      enviando = true;
      // Si la validación de la página detiene el envío, se vuelve a avisar al salir sin guardar.
      setTimeout(function () { if (e.defaultPrevented) enviando = false; }, 0);
    }, true);

    window.addEventListener('beforeunload', function (e) {
      if (cambios && !enviando) { e.preventDefault(); e.returnValue = ''; }
    });

    render(null);

    // Si la API rechazó un bloque ("Bloque 3: ..."), se marca y se lleva la vista hasta él.
    var conError = parseInt(editor.dataset.evBloqueError || '0', 10);
    var tarjeta = conError > 0 ? lista.children[conError - 1] : null;
    if (tarjeta && tarjeta.classList.contains('ev-bloque-editor')) {
      tarjeta.classList.add('con-error');
      tarjeta.scrollIntoView({ block: 'center' });
      var primero = tarjeta.querySelector('input:not([type=radio]):not([type=file]), textarea');
      if (primero) primero.focus({ preventScroll: true });
    }
  });
})();
