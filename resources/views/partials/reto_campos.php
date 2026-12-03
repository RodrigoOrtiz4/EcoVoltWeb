<?php
/**
 * Campos de un reto: título, qué deben hacer, tipo (con sus puntos) y fecha límite opcional.
 * Se usa en el modal "Nuevo reto" (con data-ev-rellenar para "Usar como base") y en el detalle.
 *
 * @var array $valores  @var array $errores  @var string $prefijo  @var bool $rellenar
 */
$valores = $valores ?? [];
$errores = $errores ?? [];
$rellenar = $rellenar ?? false;
$tipo = in_array($valores['tipo'] ?? '', ['escuela', 'hogar'], true) ? $valores['tipo'] : 'escuela';
$hoy = (new DateTimeImmutable('now', new DateTimeZone(\App\Support\Config::texto('ZONA_HORARIA_LOCAL', 'America/Mexico_City'))))->format('Y-m-d');
$atributo = static fn (string $campo): string => $rellenar ? ' data-ev-rellenar="' . $campo . '"' : '';
?>
<?= parcial('campo', ['nombre' => 'titulo', 'id' => $prefijo . '-titulo', 'etiqueta' => 'Título', 'icono' => 'fa-medal', 'valor' => $valores['titulo'] ?? '',
    'error' => $errores['titulo'] ?? null, 'maxlength' => 100, 'requerido' => true, 'mensajeRequerido' => 'Escribe el título del reto.',
    'placeholder' => 'Ej. Guardián de la luz', 'atributos' => trim($atributo('evTitulo'))]) ?>
<div class="ev-field">
  <label class="ev-field-label" for="<?= e($prefijo) ?>-descripcion">¿Qué deben hacer?</label>
  <textarea id="<?= e($prefijo) ?>-descripcion" name="descripcion" class="form-control<?= isset($errores['descripcion']) ? ' is-invalid' : '' ?>" rows="3" maxlength="500"
            required data-ev-requerido="Explica qué deben hacer." placeholder="Explícalo con palabras sencillas para tus alumnos."<?= $atributo('evDescripcion') ?>><?= e($valores['descripcion'] ?? '') ?></textarea>
  <div class="ev-field-note<?= isset($errores['descripcion']) ? ' is-error' : '' ?>"><?= isset($errores['descripcion']) ? e($errores['descripcion']) : '' ?></div>
</div>
<fieldset class="ev-field">
  <legend class="ev-field-label">Tipo</legend>
  <div class="ev-chips" data-ev-tipo-reto>
    <?php foreach (['escuela' => ['En la escuela', 'fa-school', 10], 'hogar' => ['En casa', 'fa-house', 15]] as $valor => [$texto, $icono, $puntos]): ?>
      <input type="radio" class="btn-check" name="tipo" id="<?= e($prefijo) ?>-tipo-<?= $valor ?>" value="<?= $valor ?>"<?= $tipo === $valor ? ' checked' : '' ?>>
      <label class="ev-chip" for="<?= e($prefijo) ?>-tipo-<?= $valor ?>"><i class="fa-solid <?= $icono ?>" aria-hidden="true"></i> <?= $texto ?> · <?= $puntos ?> puntos</label>
    <?php endforeach; ?>
  </div>
  <div class="ev-field-note<?= isset($errores['tipo']) ? ' is-error' : '' ?>"><?= isset($errores['tipo']) ? e($errores['tipo']) : 'Los puntos dependen del tipo y se dan cuando validas el reto.' ?></div>
</fieldset>
<div class="ev-field">
  <label class="ev-field-label" for="<?= e($prefijo) ?>-fecha">Fecha límite <span class="text-lowercase fw-normal">(opcional)</span></label>
  <input type="date" class="form-control ev-campo-fecha<?= isset($errores['fechaLimite']) ? ' is-invalid' : '' ?>" id="<?= e($prefijo) ?>-fecha" name="fechaLimite"
         value="<?= e((string) ($valores['fechaLimite'] ?? '')) ?>" min="<?= e($hoy) ?>">
  <div class="ev-field-note<?= isset($errores['fechaLimite']) ? ' is-error' : '' ?>"><?= isset($errores['fechaLimite']) ? e($errores['fechaLimite']) : 'Es el último día para enviarlo. Déjala vacía si no tiene límite.' ?></div>
</div>
