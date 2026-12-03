/* =====================================================================
   EcoVolt — Retos del Docente

   - Validar envíos: selección para "Validar seleccionados" (con cuántos y cuántos puntos),
     rechazo con motivo, foto de evidencia en grande y los filtros actuales en cada
     formulario (para volver a la misma vista después de validar o rechazar).
   ===================================================================== */
(function () {
  'use strict';

  function mostrar(id) {
    var modal = document.getElementById(id);
    if (modal && window.bootstrap) bootstrap.Modal.getOrCreateInstance(modal).show();
    return modal;
  }

  function limpiarErrores(contenedor) {
    contenedor.querySelectorAll('.is-invalid').forEach(function (c) { c.classList.remove('is-invalid'); c.removeAttribute('aria-invalid'); });
    contenedor.querySelectorAll('.ev-field-note.is-error').forEach(function (n) { n.classList.remove('is-error'); n.textContent = ''; });
  }

  /* ------------------------------------------------ selección para validar varios */
  function plural(n, uno, varios) { return n + ' ' + (n === 1 ? uno : varios); }

  function actualizarSeleccion() {
    var barra = document.querySelector('[data-ev-validar-barra]');
    if (!barra) return;
    var marcas = Array.prototype.slice.call(document.querySelectorAll('[data-ev-envio-marca]'));
    var elegidas = marcas.filter(function (m) { return m.checked; });
    var puntos = elegidas.reduce(function (s, m) { return s + (parseInt(m.closest('[data-ev-envio]').dataset.evPuntos, 10) || 0); }, 0);
    var todos = barra.querySelector('[data-ev-seleccionar-todos]');
    todos.checked = elegidas.length > 0 && elegidas.length === marcas.length;
    todos.indeterminate = elegidas.length > 0 && elegidas.length < marcas.length;

    var boton = barra.querySelector('[data-ev-validar-seleccionados]');
    boton.disabled = elegidas.length === 0;
    boton.dataset.evValor = elegidas.map(function (m) { return m.value; }).join(',');
    boton.dataset.evTitulo = elegidas.length === 1 ? '¿Validar el envío seleccionado?' : '¿Validar los ' + elegidas.length + ' envíos seleccionados?';
    boton.dataset.evMensaje = 'Se ' + (elegidas.length === 1 ? 'validará 1 reto' : 'validarán ' + elegidas.length + ' retos') + ' y se darán ' + puntos + ' puntos a tus alumnos.';
    boton.dataset.evBoton = 'Sí, validar';
    marcas.forEach(function (m) { m.closest('[data-ev-envio]').classList.toggle('seleccionado', m.checked); });

    var texto = barra.querySelector('[data-ev-seleccion-texto]');
    if (!texto.dataset.original) texto.dataset.original = texto.textContent;
    texto.textContent = elegidas.length > 0 ? plural(elegidas.length, 'seleccionado', 'seleccionados') + ' · ' + puntos + ' puntos' : texto.dataset.original;
  }

  document.addEventListener('change', function (e) {
    if (e.target.matches('[data-ev-seleccionar-todos]')) {
      document.querySelectorAll('[data-ev-envio-marca]').forEach(function (m) { m.checked = e.target.checked; });
      actualizarSeleccion();
    } else if (e.target.matches('[data-ev-envio-marca]')) {
      actualizarSeleccion();
    }
  });
  // Los resultados llegan nuevos al cambiar un filtro: empieza sin selección.
  document.addEventListener('ev:actualizado', actualizarSeleccion);

  /* ------------------------------------------------ rechazar con motivo */
  document.addEventListener('click', function (e) {
    var boton = e.target.closest('[data-ev-rechazar]');
    if (!boton) return;
    var modal = document.getElementById('modal-rechazo');
    if (!modal) return;
    limpiarErrores(modal);
    modal.querySelector('form').setAttribute('action', boton.dataset.evAccion);
    modal.querySelector('[name="motivo"]').value = '';
    modal.querySelector('[data-ev-rechazo-quien]').textContent = boton.dataset.evQuien || '';
    modal.querySelector('[data-ev-rechazo-quien-campo]').value = boton.dataset.evQuien || '';
    var nota = modal.querySelector('.ev-field-note');
    if (nota && nota.textContent === '') nota.textContent = 'Tu alumno lo verá en la app y podrá enviarlo otra vez.';
    mostrar('modal-rechazo');
  });

  /* ------------------------------------------------ foto en grande */
  document.addEventListener('click', function (e) {
    var boton = e.target.closest('[data-ev-ver-foto]');
    if (!boton) return;
    var modal = document.getElementById('modal-foto-envio');
    if (!modal) return;
    modal.querySelector('[data-ev-foto-grande]').src = boton.dataset.evVerFoto;
    modal.querySelector('[data-ev-foto-pie]').textContent = boton.dataset.evPie || 'Foto de evidencia';
    mostrar('modal-foto-envio');
  });

  /* ------------------------------------------------ filtros actuales en cada formulario */
  document.addEventListener('submit', function (e) {
    var filtros = document.querySelector('form[data-ev-filtro-vivo]');
    if (!filtros) return;
    var datos = new FormData(filtros);
    ['estado', 'grupo', 'reto'].forEach(function (clave) {
      var oculto = e.target.querySelector('input[type=hidden][name="f_' + clave + '"]');
      if (oculto) oculto.value = datos.get(clave) || '';
    });
    // Y la página que se está viendo (cambia sin recargar con la paginación).
    var lista = document.querySelector('[data-ev-pagina]');
    var pagina = e.target.querySelector('input[type=hidden][name="f_pagina"]');
    if (pagina) pagina.value = lista ? lista.dataset.evPagina : '1';
  }, true);
})();
