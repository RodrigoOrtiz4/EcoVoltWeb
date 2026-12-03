<?php
/**
 * FormAlert: banner de error/éxito con la voz de la Guía. Aparece con fadeIn.
 *
 * @var array{tipo: string, mensaje: string}|null $alerta  mensaje de esta respuesta
 * @var list<array{tipo: string, mensaje: string}> $flash  mensajes que vienen de una redirección
 */
$iconos = ['danger' => 'fa-circle-exclamation', 'success' => 'fa-circle-check', 'info' => 'fa-circle-info', 'amber' => 'fa-triangle-exclamation'];
$mensajes = $flash ?? [];
if (!empty($alerta)) {
    $mensajes[] = $alerta;
}
foreach ($mensajes as $m):
    $tipo = isset($iconos[$m['tipo']]) ? $m['tipo'] : 'info';
?>
<div class="ev-alert ev-alert-<?= e($tipo) ?> animate__animated animate__fadeIn" role="<?= $tipo === 'danger' ? 'alert' : 'status' ?>">
  <i class="fa-solid <?= e($iconos[$tipo]) ?>" aria-hidden="true"></i>
  <p><?= e($m['mensaje']) ?></p>
</div>
<?php endforeach; ?>
