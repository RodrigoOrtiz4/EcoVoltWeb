<?php /** Botón flotante con los ajustes de accesibilidad (RNF-U-003). Se guardan en este navegador; el panel se cierra al elegir una opción. */ ?>
<div class="dropup">
  <button type="button" class="ev-boton-accesibilidad" data-bs-toggle="dropdown" data-bs-auto-close="outside"
          aria-expanded="false" aria-label="Ajustes de accesibilidad" title="Accesibilidad">
    <i class="fa-solid fa-universal-access" aria-hidden="true"></i>
  </button>
  <div class="dropdown-menu dropdown-menu-end p-3 ev-panel-accesibilidad">
    <p class="chart-titulo mb-1">Accesibilidad</p>
    <p class="page-subtitulo mb-3">Se guarda en este navegador.</p>

    <span class="ev-field-label">Tamaño de letra</span>
    <div class="ev-opciones-texto mb-3" role="group" aria-label="Tamaño de letra">
      <button type="button" class="btn btn-ev-secondary btn-sm" data-ev-texto-opcion="normal">A</button>
      <button type="button" class="btn btn-ev-secondary btn-sm" data-ev-texto-opcion="grande">A+</button>
      <button type="button" class="btn btn-ev-secondary btn-sm" data-ev-texto-opcion="muy-grande">A++</button>
    </div>

    <div class="form-check form-switch mb-2">
      <input class="form-check-input" type="checkbox" role="switch" id="ev-oscuro" data-ev-oscuro>
      <label class="form-check-label" for="ev-oscuro">Modo oscuro</label>
    </div>
    <div class="form-check form-switch mb-2">
      <input class="form-check-input" type="checkbox" role="switch" id="ev-contraste" data-ev-contraste>
      <label class="form-check-label" for="ev-contraste">Alto contraste</label>
    </div>
    <div class="form-check form-switch">
      <input class="form-check-input" type="checkbox" role="switch" id="ev-movimiento" data-ev-movimiento>
      <label class="form-check-label" for="ev-movimiento">Reducir animaciones</label>
    </div>
    <div class="ev-opcion-voz mt-2" data-ev-opcion-voz hidden>
      <div class="form-check form-switch mb-0">
        <input class="form-check-input" type="checkbox" role="switch" id="ev-voz" data-ev-voz aria-describedby="ev-voz-ayuda">
        <label class="form-check-label" for="ev-voz">Leer en voz alta</label>
      </div>
      <p class="ev-field-ayuda mb-0" id="ev-voz-ayuda">Selecciona un texto de la página y pulsa «Escuchar».</p>
    </div>
  </div>
</div>
