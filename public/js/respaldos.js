/* Respaldos: el botón Restaurar se habilita solo cuando el nombre de la institución está bien escrito
   (sin importar mayúsculas ni espacios de más, igual que la API). */
(function () {
  'use strict';
  var modal = document.getElementById('modal-restaurar');
  if (!modal) return;
  var campo = modal.querySelector('[data-ev-nombre-esperado]');
  var boton = modal.querySelector('[data-ev-restaurar]');
  if (!campo || !boton) return;

  function normalizar(texto) {
    return texto.replace(/\s+/g, ' ').trim().toLocaleLowerCase('es-MX');
  }
  var esperado = normalizar(campo.dataset.evNombreEsperado || '');

  function revisar() {
    var bien = esperado !== '' && normalizar(campo.value) === esperado;
    boton.disabled = !bien;
    boton.setAttribute('aria-disabled', bien ? 'false' : 'true');
  }

  campo.addEventListener('input', revisar);
  // Al abrir (y al rellenarse con otro respaldo) se vuelve a revisar: el formulario general reactiva el botón al cerrar
  modal.addEventListener('ev:rellenado', revisar);
  modal.addEventListener('shown.bs.modal', revisar);
  revisar();
})();
