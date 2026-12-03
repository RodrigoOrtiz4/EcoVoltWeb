/* =====================================================================
   EcoVolt — modal de preguntas (evaluación del curso y pregunta rápida de una lección)
   - "Agregar pregunta" abre el modal vacío.
   - El lápiz abre el modal con los datos de la pregunta.
   - Opción múltiple / verdadero-falso muestra solo los campos que aplican.
   ===================================================================== */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('modal-pregunta');
    if (!modal) return;
    var form = modal.querySelector('form');
    var titulo = modal.querySelector('.modal-title');

    function mostrarBloques() {
      var tipo = form.querySelector('input[name="tipo"]:checked').value;
      form.querySelectorAll('[data-ev-bloque]').forEach(function (b) { b.hidden = b.dataset.evBloque !== tipo; });
    }

    function llenar(datos, accion) {
      form.setAttribute('action', accion);
      form.querySelectorAll('.is-invalid').forEach(function (c) { c.classList.remove('is-invalid'); });
      form.querySelectorAll('.ev-field-note.is-error').forEach(function (n) {
        if (n.id) { n.classList.remove('is-error'); n.textContent = ''; } else { n.remove(); }
      });
      form.elements.enunciado.value = datos.enunciado || '';
      form.querySelector('input[name="tipo"][value="' + (datos.tipo || 'opcion_multiple') + '"]').checked = true;
      form.querySelectorAll('input[name="opciones[]"]').forEach(function (c, i) { c.value = (datos.opciones || [])[i] || ''; });
      form.querySelectorAll('input[name="correcta"]').forEach(function (r) { r.checked = String(r.value) === String(datos.correcta); });
      form.querySelectorAll('input[name="correctaVf"]').forEach(function (r) { r.checked = r.value === datos.correctaVf; });
      titulo.textContent = datos.id ? 'Editar pregunta' : 'Nueva pregunta';
      mostrarBloques();
      bootstrap.Modal.getOrCreateInstance(modal).show();
    }

    document.addEventListener('click', function (e) {
      var nueva = e.target.closest('[data-ev-pregunta-nueva]');
      if (nueva) {
        llenar({ tipo: 'opcion_multiple', correcta: 0 }, nueva.dataset.evAccion);
        return;
      }
      var editar = e.target.closest('[data-ev-pregunta-editar]');
      if (editar) {
        try { llenar(JSON.parse(editar.dataset.evPreguntaEditar), editar.dataset.evAccion); } catch (err) { /* datos inválidos: no abre */ }
      }
    });
    form.querySelectorAll('input[name="tipo"]').forEach(function (r) { r.addEventListener('change', mostrarBloques); });
  });
})();
