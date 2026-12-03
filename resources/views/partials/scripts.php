<?php /** Scripts comunes al final del <body>. @var list<string> $scriptsPagina */ ?>
<script src="<?= e(recurso('vendor/bootstrap/bootstrap.bundle.min.js')) ?>" defer></script>
<script src="<?= e(recurso('vendor/aos/aos.js')) ?>" defer></script>
<script src="<?= e(recurso('js/ecovolt.js')) ?>" defer></script>
<script src="<?= e(recurso('js/voz.js')) ?>" defer></script>
<?php foreach ($scriptsPagina ?? [] as $script): ?>
<script src="<?= e(recurso($script)) ?>" defer></script>
<?php endforeach; ?>
