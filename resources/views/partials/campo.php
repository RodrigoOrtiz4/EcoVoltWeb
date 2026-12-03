<?php
/**
 * FieldGroup: etiqueta arriba, campo con ícono, nota de error abajo (Guía 7.7).
 *
 * Parámetros:
 *   nombre, etiqueta                (obligatorios)
 *   tipo        text|email|password|tel|select   (text)
 *   valor, error, icono (clase fa-*), placeholder, ayuda, autocomplete, maxlength, id
 *   requerido   bool  + mensajeRequerido
 *   opciones    array valor => texto (para select) + opcionVacia
 *   ojo         bool  botón mostrar/ocultar (password)
 *   fortaleza   bool  medidor con los 4 requisitos
 *   confirmar   id del campo de contraseña que debe coincidir
 *   soloLectura bool
 *   atributos   string con atributos extra ya escapados
 */
$id = $id ?? 'campo-' . $nombre;
$tipo = $tipo ?? 'text';
$error = $error ?? null;
$valor = $valor ?? '';
$requerido = $requerido ?? false;
$nota = 'nota-' . $id;
$clasesEnvoltura = 'ev-input-icono' . (!empty($ojo) ? ' con-ojo' : '') . ($error ? ' is-invalid' : '');
$clasesCampo = ($tipo === 'select' ? 'form-select' : 'form-control') . ($error ? ' is-invalid' : '');
$comunes = 'id="' . e($id) . '" name="' . e($nombre) . '" class="' . e($clasesCampo) . '"'
    . ' aria-describedby="' . e($nota) . '"'
    . ($error ? ' aria-invalid="true"' : '')
    . ($requerido ? ' required data-ev-requerido="' . e($mensajeRequerido ?? 'Este campo es obligatorio.') . '"' : '')
    . (!empty($soloLectura) ? ' readonly' : '')
    . ' ' . ($atributos ?? '');
?>
<div class="ev-field">
  <label class="ev-field-label" for="<?= e($id) ?>"><?= e($etiqueta) ?><?= empty($requerido) && empty($soloLectura) && empty($sinOpcional) ? ' <span class="text-lowercase fw-normal">(opcional)</span>' : '' ?></label>
  <div class="<?= e($clasesEnvoltura) ?>">
    <?php if (!empty($icono)): ?><i class="fa-solid <?= e($icono) ?> ev-icono-campo" aria-hidden="true"></i><?php endif; ?>
    <?php if ($tipo === 'select'): ?>
      <select <?= $comunes ?>>
        <?php if (isset($opcionVacia)): ?><option value=""><?= e($opcionVacia) ?></option><?php endif; ?>
        <?php foreach ($opciones ?? [] as $v => $t): ?>
          <option value="<?= e($v) ?>"<?= (string) $v === (string) $valor ? ' selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
    <?php else: ?>
      <input type="<?= e($tipo) ?>" <?= $comunes ?>
             value="<?= $tipo === 'password' ? '' : e($valor) ?>"
             <?= !empty($placeholder) ? 'placeholder="' . e($placeholder) . '"' : '' ?>
             <?= !empty($autocomplete) ? 'autocomplete="' . e($autocomplete) . '"' : '' ?>
             <?= !empty($maxlength) ? 'maxlength="' . (int) $maxlength . '"' : '' ?>
             <?= !empty($fortaleza) ? 'data-ev-fortaleza' : '' ?>
             <?= !empty($confirmar) ? 'data-ev-confirmar="' . e($confirmar) . '"' : '' ?>>
      <?php if (!empty($ojo)): ?>
        <button type="button" class="ev-ver-contrasena" data-ev-ver-contrasena aria-label="Mostrar contraseña" aria-pressed="false">
          <i class="fa-regular fa-eye" aria-hidden="true"></i>
        </button>
      <?php endif; ?>
    <?php endif; ?>
  </div>
  <?php if (!empty($fortaleza)): ?>
    <div class="ev-fortaleza" data-nivel="0" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
    <ul class="ev-requisitos" aria-label="Requisitos de la contraseña">
      <li data-requisito="longitud"><i class="fa-regular fa-circle" aria-hidden="true"></i>Mínimo 8 caracteres</li>
      <li data-requisito="mayuscula"><i class="fa-regular fa-circle" aria-hidden="true"></i>Una mayúscula</li>
      <li data-requisito="numero"><i class="fa-regular fa-circle" aria-hidden="true"></i>Un número</li>
      <li data-requisito="especial"><i class="fa-regular fa-circle" aria-hidden="true"></i>Un carácter especial (# ! ?)</li>
    </ul>
  <?php endif; ?>
  <div class="ev-field-note<?= $error ? ' is-error' : '' ?>" id="<?= e($nota) ?>" aria-live="polite"><?php if ($error): ?><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <?= e($error) ?><?php endif; ?></div>
  <?php if (!empty($ayuda) && !$error): ?><div class="ev-field-ayuda"><?= e($ayuda) ?></div><?php endif; ?>
</div>
