<?php
/**
 * Vista previa de la lectura inmersiva de una lección: la lección como la lee y escucha el alumno
 * en la app (letra grande, fondo cómodo, voz con la palabra resaltada). La arma js/lectura.js con
 * los bloques del editor (también los que aún no se guardan) o con los de la lección publicada.
 *
 * @var string $imagenes  URL base de las imágenes de las lecciones (termina en /)
 */
?>
<div class="modal fade ev-inmersiva" id="modal-inmersiva" tabindex="-1" aria-labelledby="inmersiva-titulo" aria-hidden="true"
     data-ev-inmersiva data-ev-imagenes="<?= e($imagenes) ?>">
  <div class="modal-dialog modal-fullscreen">
    <div class="modal-content ev-inmersiva-hoja" data-ev-inmersiva-hoja>
      <div class="ev-inmersiva-barra">
        <button type="button" class="ev-inmersiva-icono" data-bs-dismiss="modal" aria-label="Cerrar vista previa"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        <h2 class="ev-inmersiva-barra-titulo" id="inmersiva-titulo">Vista previa: así la lee el alumno</h2>
        <button type="button" class="ev-inmersiva-icono" data-ev-inmersiva-opciones aria-expanded="false" aria-controls="inmersiva-panel"
                aria-label="Opciones de lectura" title="Opciones de lectura"><i class="fa-solid fa-font" aria-hidden="true"></i></button>
      </div>

      <!-- Opciones de lectura: ventana centrada; se cierra con la X, con Esc o al dar clic afuera -->
      <div class="ev-inmersiva-dialogo" hidden data-ev-inmersiva-dialogo>
      <div class="ev-inmersiva-panel" id="inmersiva-panel" role="dialog" aria-modal="true" aria-labelledby="inmersiva-opciones-titulo" tabindex="-1" data-ev-inmersiva-panel>
        <div class="ev-inmersiva-panel-encabezado">
          <h3 class="ev-inmersiva-panel-titulo" id="inmersiva-opciones-titulo">Opciones de lectura</h3>
          <button type="button" class="ev-inmersiva-icono" data-ev-inmersiva-cerrar-opciones aria-label="Cerrar opciones"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
        <div class="ev-inmersiva-panel-grupo"><span class="ev-field-label">Tamaño de letra</span><div class="ev-chips" data-ev-inmersiva-grupo="tamano"></div></div>
        <div class="ev-inmersiva-panel-grupo"><span class="ev-field-label">Fondo</span><div class="ev-chips" data-ev-inmersiva-grupo="fondo"></div></div>
        <div class="ev-inmersiva-panel-grupo" data-ev-inmersiva-solo-voz><span class="ev-field-label">Velocidad de la voz</span><div class="ev-chips" data-ev-inmersiva-grupo="velocidad"></div></div>
        <div class="ev-inmersiva-panel-grupo">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="inmersiva-espaciado" data-ev-inmersiva-interruptor="espaciado">
            <label class="form-check-label" for="inmersiva-espaciado">Más espacio entre letras y renglones</label>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="inmersiva-enfoque" data-ev-inmersiva-interruptor="enfoque">
            <label class="form-check-label" for="inmersiva-enfoque">Enfocar el párrafo que se lee</label>
          </div>
        </div>
      </div>
      </div>

      <div class="ev-inmersiva-aviso" hidden data-ev-inmersiva-aviso role="status"></div>

      <div class="ev-inmersiva-cuerpo" data-ev-inmersiva-cuerpo>
        <div class="ev-inmersiva-texto" data-ev-inmersiva-texto></div>
      </div>

      <div class="ev-inmersiva-controles" data-ev-inmersiva-controles>
        <button type="button" class="ev-inmersiva-icono" data-ev-inmersiva-anterior aria-label="Párrafo anterior" title="Párrafo anterior"><i class="fa-solid fa-backward-step" aria-hidden="true"></i></button>
        <button type="button" class="ev-inmersiva-reproducir" data-ev-inmersiva-reproducir aria-label="Escuchar"><i class="fa-solid fa-play" aria-hidden="true"></i></button>
        <button type="button" class="ev-inmersiva-icono" data-ev-inmersiva-siguiente aria-label="Párrafo siguiente" title="Párrafo siguiente"><i class="fa-solid fa-forward-step" aria-hidden="true"></i></button>
      </div>
    </div>
  </div>
</div>
