<?php
/**
 * Landing de EcoVolt: presenta el sistema a la comunidad escolar y la invita a usarlo.
 * Las ilustraciones son maquetas en HTML/CSS con datos de ejemplo (no consultan la API).
 *
 * @var bool $conSesion
 * @var array{url: string, version: string, tamano: string, fecha: string}|null $appMovil  APK para descargar (null: aún no se publica)
 */
$cta = $conSesion
    ? ['texto' => 'Ir a mi panel', 'url' => url('/inicio'), 'icono' => 'fa-gauge']
    : ['texto' => 'Solicitar cuenta', 'url' => url('/solicitar-cuenta'), 'icono' => 'fa-user-plus'];

$problemas = [
    ['fa-ghost', 'El consumo fantasma', 'Computadoras, refrigeradores y luces que se quedan encendidos el fin de semana gastan energía cuando no hay nadie en la escuela.'],
    ['fa-file-invoice-dollar', 'El recibo llega tarde', 'La CFE cobra cada dos meses. Cuando ves que el monto subió, ya pasaron ocho semanas sin saber por qué.'],
    ['fa-person-circle-question', 'Fallas que nadie reporta', 'Un foco que nunca se apaga o un contacto dañado pueden pasar semanas sin que llegue a quien lo puede arreglar.'],
];

$pasos = [
    ['fa-camera', 'Mide', 'Al iniciar y al cerrar la semana de clases, el responsable de lectura toma una foto del medidor desde la app. La lectura queda registrada con fecha, hora y evidencia.'],
    ['fa-magnifying-glass-chart', 'Detecta', 'EcoVolt calcula cuánto se consumió en la semana y durante el fin de semana. Si se pasa del umbral, el equipo administrativo recibe una alerta.'],
    ['fa-screwdriver-wrench', 'Actúa', 'Cualquier integrante de la comunidad reporta un desperdicio o una falla con foto. El personal operativo lo atiende y todos ven su avance.'],
    ['fa-graduation-cap', 'Aprende', 'Los docentes publican cursos con cuestionarios antes y después de cada sesión. Los alumnos ganan puntos por aprender y por cumplir retos de ahorro.'],
];

$funciones = [
    ['fa-gauge-high', 'success', 'Lecturas semanales', 'Inicio y cierre de clases con foto del medidor, recordatorios cuando falta una lectura y aviso si un valor parece fuera de lo normal.'],
    ['fa-triangle-exclamation', 'amber', 'Alertas de consumo', 'Consumo fantasma del fin de semana y consumo excesivo frente al promedio histórico de la escuela.'],
    ['fa-layer-group', 'info', 'Desglose de carga', 'Qué áreas y qué equipos consumen más, y cuáles ya cumplieron su vida útil y conviene reemplazar.'],
    ['fa-file-invoice-dollar', 'purple', 'Recibos de la CFE', 'El consumo real y el monto pagado de los últimos recibos, en gráficas fáciles de leer.'],
    ['fa-clipboard-list', 'danger', 'Reportes de la brigada', 'Desperdicios y fallas con foto, ubicación por área y seguimiento: recibido, en atención, resuelto.'],
    ['fa-book-open', 'success', 'Cursos y cuestionarios', 'Lecciones con una evaluación al empezar y otra al terminar para medir cuánto aprendió cada alumno.'],
    ['fa-ranking-star', 'amber', 'Puntos y posiciones', 'Retos de ahorro para la escuela y el hogar, puntos de impacto y una tabla de posiciones por grupo.'],
    ['fa-chart-column', 'info', 'Estadísticas de reportes', 'Cuántos desperdicios y fallas se reportan, en qué áreas y días, y qué tan rápido se atienden en el periodo que elijas.'],
];

$preguntas = [
    ['¿Necesito instalar algo?', 'No para administrar: la versión web funciona en el navegador de una computadora, tableta o celular. La app móvil, para Android, es para tomar las lecturas del medidor, enviar reportes y para que los alumnos tomen sus cursos; se descarga en el apartado «App móvil» de esta página.'],
    ['¿Cómo se crean las cuentas?', 'El personal de la escuela solicita su cuenta con la clave de su institución y el equipo administrativo la acepta. Los alumnos se unen a su grupo con el código que les da su docente.'],
    ['¿Cómo se calcula el consumo fantasma?', 'Es lo que marca el medidor entre el cierre de clases y el inicio de la semana siguiente, cuando la escuela está vacía. Si pasa del umbral que define la escuela, EcoVolt envía una alerta.'],
    ['¿Qué pasa si no hay internet?', 'En la app móvil, las lecturas y los reportes se guardan en el teléfono y se envían solos cuando vuelve la conexión. En la web, si el servidor no responde, lo que escribiste no se pierde.'],
    ['¿Están protegidos los datos de los alumnos?', 'Sí. Cada persona solo ve lo que le corresponde según su rol, las contraseñas se guardan cifradas y los reportes generales solo muestran los primeros lugares de cada grupo; la lista completa la ve su docente.'],
    ['¿Es accesible?', 'Sí. Puedes agrandar el texto, activar el modo oscuro o el alto contraste y reducir las animaciones desde el botón de accesibilidad, en cualquier pantalla.'],
];
?>

<!-- ================================================================ Portada -->
<section class="ev-landing-hero" aria-labelledby="titulo-portada">
  <div class="container-xl">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="ev-landing-etiqueta" data-aos="fade-up"><i class="fa-solid fa-leaf" aria-hidden="true"></i> Brigada Energética escolar</span>
        <h1 class="ev-landing-titulo" id="titulo-portada" data-aos="fade-up" data-aos-delay="60">Cada kilowatt cuenta. <span>Ahórralo en equipo.</span></h1>
        <p class="ev-landing-bajada" data-aos="fade-up" data-aos-delay="120">
          EcoVolt convierte el recibo de luz de tu escuela en decisiones: mide el consumo cada semana, detecta lo que se gasta
          cuando nadie está y enseña a los alumnos a cuidar la energía mientras juegan.
        </p>
        <div class="ev-landing-botones" data-aos="fade-up" data-aos-delay="180">
          <a class="btn btn-ev-primary btn-lg" href="<?= e($cta['url']) ?>"><i class="fa-solid <?= e($cta['icono']) ?>" aria-hidden="true"></i> <?= e($cta['texto']) ?></a>
          <a class="btn btn-ev-secondary btn-lg" href="#como">Conoce cómo funciona</a>
        </div>
        <ul class="ev-landing-garantias" data-aos="fade-up" data-aos-delay="240">
          <li><i class="fa-solid fa-check" aria-hidden="true"></i> Web, app móvil y escritorio conectados</li>
          <li><i class="fa-solid fa-check" aria-hidden="true"></i> Pensado para toda la comunidad escolar</li>
        </ul>
      </div>

      <!-- Maqueta del panel con datos de ejemplo -->
      <div class="col-lg-6" data-aos="fade-left" data-aos-delay="120">
        <div class="ev-maqueta" role="img" aria-label="Ejemplo del panel de EcoVolt: consumo semanal, una alerta de consumo fantasma y la tabla de posiciones de un grupo">
          <div class="ev-maqueta-barra"><span></span><span></span><span></span><p>EcoVolt · Lecturas semanales</p></div>
          <div class="ev-maqueta-cuerpo">
            <div class="ev-maqueta-tarjeta ev-maqueta-grafica">
              <p class="ev-maqueta-titulo">Consumo por semana de clases</p>
              <div class="ev-maqueta-barras" aria-hidden="true">
                <?php foreach ([62, 70, 58, 66, 64, 92, 60] as $i => $alto): ?>
                  <span style="--alto: <?= $alto ?>%; --orden: <?= $i ?>"<?= $alto > 90 ? ' class="alta"' : '' ?>></span>
                <?php endforeach; ?>
                <i class="ev-maqueta-promedio"></i>
              </div>
              <p class="ev-maqueta-nota"><i class="fa-solid fa-circle" aria-hidden="true"></i> Semana de clases <i class="fa-solid fa-minus ms-2" aria-hidden="true"></i> Promedio</p>
            </div>
            <div class="ev-maqueta-fila">
              <div class="ev-maqueta-tarjeta ev-maqueta-alerta">
                <span class="ev-maqueta-icono"><i class="fa-solid fa-ghost" aria-hidden="true"></i></span>
                <div><p class="ev-maqueta-titulo">Consumo fantasma</p><p class="ev-maqueta-texto">El fin de semana se usaron <strong>18.4 kWh</strong>, más que el umbral.</p></div>
              </div>
              <div class="ev-maqueta-tarjeta">
                <p class="ev-maqueta-titulo">Posiciones · 4° A</p>
                <ol class="ev-maqueta-posiciones">
                  <li><span class="l1">1</span> Fernanda <b>110</b></li>
                  <li><span class="l2">2</span> Gael <b>100</b></li>
                  <li><span class="l3">3</span> Renata <b>90</b></li>
                </ol>
              </div>
            </div>
          </div>
          <span class="ev-maqueta-ejemplo">Datos de ejemplo</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================================================================ Problema -->
<section class="ev-landing-seccion" id="problema" aria-labelledby="titulo-problema">
  <div class="container-xl">
    <div class="ev-landing-encabezado" data-aos="fade-up">
      <span class="ev-landing-antetitulo">¿Por qué EcoVolt?</span>
      <h2 id="titulo-problema">La luz que nadie ve también se paga</h2>
      <p>En una escuela la energía se va por muchos lados, y casi nunca hay forma de saber por dónde. EcoVolt te lo muestra a tiempo para corregirlo.</p>
    </div>
    <div class="row g-4">
      <?php foreach ($problemas as $i => [$icono, $titulo, $texto]): ?>
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="<?= $i * 80 ?>">
          <article class="ev-landing-tarjeta h-100">
            <span class="ev-landing-icono ev-tono-danger"><i class="fa-solid <?= e($icono) ?>" aria-hidden="true"></i></span>
            <h3><?= e($titulo) ?></h3>
            <p><?= e($texto) ?></p>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="ev-landing-puente" data-aos="fade-up"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i> Con EcoVolt sabes qué pasa <strong>cada semana</strong>, no cada dos meses.</p>
  </div>
</section>

<!-- ================================================================ Cómo funciona -->
<section class="ev-landing-seccion ev-landing-seccion-alterna" id="como" aria-labelledby="titulo-como">
  <div class="container-xl">
    <div class="ev-landing-encabezado" data-aos="fade-up">
      <span class="ev-landing-antetitulo">Cómo funciona</span>
      <h2 id="titulo-como">Cuatro pasos que se vuelven costumbre</h2>
      <p>Medir, detectar, actuar y aprender. Cada paso tiene un responsable y EcoVolt los conecta.</p>
    </div>
    <ol class="ev-landing-pasos">
      <?php foreach ($pasos as $i => [$icono, $titulo, $texto]): ?>
        <li data-aos="fade-up" data-aos-delay="<?= $i * 80 ?>">
          <span class="ev-landing-paso-numero"><?= $i + 1 ?></span>
          <span class="ev-landing-icono ev-tono-success"><i class="fa-solid <?= e($icono) ?>" aria-hidden="true"></i></span>
          <h3><?= e($titulo) ?></h3>
          <p><?= e($texto) ?></p>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<!-- ================================================================ Funciones -->
<section class="ev-landing-seccion" id="funciones" aria-labelledby="titulo-funciones">
  <div class="container-xl">
    <div class="ev-landing-encabezado" data-aos="fade-up">
      <span class="ev-landing-antetitulo">Funciones</span>
      <h2 id="titulo-funciones">Todo lo que tu escuela necesita para ahorrar energía</h2>
      <p>Desde la foto del medidor hasta el reporte para la dirección, en un mismo sistema.</p>
    </div>
    <div class="row g-4">
      <?php foreach ($funciones as $i => [$icono, $tono, $titulo, $texto]): ?>
        <div class="col-sm-6 col-lg-3" data-aos="fade-up" data-aos-delay="<?= ($i % 4) * 70 ?>">
          <article class="ev-landing-tarjeta ev-landing-funcion h-100">
            <span class="ev-landing-icono ev-tono-<?= e($tono) ?>"><i class="fa-solid <?= e($icono) ?>" aria-hidden="true"></i></span>
            <h3><?= e($titulo) ?></h3>
            <p><?= e($texto) ?></p>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================================================================ Aprender -->
<section class="ev-landing-seccion ev-landing-seccion-alterna" aria-labelledby="titulo-aprender">
  <div class="container-xl">
    <div class="row align-items-center g-5">
      <div class="col-lg-6 order-lg-2" data-aos="fade-up">
        <span class="ev-landing-antetitulo">Aprender ahorrando</span>
        <h2 class="ev-landing-h2" id="titulo-aprender">Los alumnos no solo escuchan del ahorro: lo practican</h2>
        <p class="ev-landing-parrafo">Cada sesión empieza con un cuestionario para saber qué sabían y termina con otro para medir lo que aprendieron. La diferencia se ve en números, para cada alumno y para cada grupo.</p>
        <ul class="ev-landing-lista">
          <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Retos para la escuela y para el hogar que suman puntos de impacto.</li>
          <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Una tabla de posiciones que motiva sin exponer a nadie fuera de su grupo.</li>
          <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i>El docente sabe quién no ha empezado o necesita un empujón.</li>
        </ul>
      </div>
      <div class="col-lg-6 order-lg-1" data-aos="fade-up" data-aos-delay="100">
        <div class="ev-maqueta ev-maqueta-aprender" role="img" aria-label="Ejemplo de resultados de una sesión: calificación inicial de 30 y final de 100">
          <div class="ev-maqueta-cuerpo">
            <p class="ev-maqueta-titulo">Sesión 2 · Cazadores de consumo fantasma</p>
            <div class="ev-maqueta-comparar">
              <div><span>Antes</span><div class="ev-maqueta-medidor"><i style="--valor: 30%"></i></div><b>30</b></div>
              <div><span>Después</span><div class="ev-maqueta-medidor final"><i style="--valor: 100%"></i></div><b>100</b></div>
            </div>
            <div class="ev-maqueta-retos">
              <span><i class="fa-solid fa-plug-circle-xmark" aria-hidden="true"></i> Desconecta el cargador · <b>+15</b></span>
              <span><i class="fa-solid fa-lightbulb" aria-hidden="true"></i> Apaga la luz al salir · <b>+10</b></span>
            </div>
          </div>
          <span class="ev-maqueta-ejemplo">Datos de ejemplo</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================================================================ Tres apps -->
<section class="ev-landing-seccion" aria-labelledby="titulo-apps">
  <div class="container-xl">
    <div class="ev-landing-encabezado" data-aos="fade-up">
      <span class="ev-landing-antetitulo">Un solo sistema</span>
      <h2 id="titulo-apps">Web, celular y escritorio, siempre con los mismos datos</h2>
      <p>Lo que alguien registra en una app aparece en las demás. Nadie captura dos veces.</p>
    </div>
    <div class="row g-4">
      <?php foreach ([
          ['fa-laptop', 'Web', 'Para dirección, personal operativo y docentes: análisis, alertas, reportes, grupos, cursos y avance.'],
          ['fa-mobile-screen', 'App móvil', 'Para lecturas con foto, reportes de la brigada y los cursos de los alumnos. Funciona aunque se vaya el internet.'],
          ['fa-desktop', 'Escritorio', 'Para el inventario de equipos, los recibos de la CFE, las tarifas y el diagnóstico del consumo bimestral.'],
      ] as $i => [$icono, $titulo, $texto]): ?>
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="<?= $i * 80 ?>">
          <article class="ev-landing-tarjeta ev-landing-app h-100">
            <span class="ev-landing-icono ev-tono-info"><i class="fa-solid <?= e($icono) ?>" aria-hidden="true"></i></span>
            <h3><?= e($titulo) ?></h3>
            <p><?= e($texto) ?></p>
            <?php if ($titulo === 'App móvil'): ?>
              <a class="ev-landing-enlace-flecha" href="#app">Descargar la app <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            <?php endif; ?>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================================================================ Confianza -->
<section class="ev-landing-seccion ev-landing-seccion-alterna ev-landing-seccion-corta" aria-labelledby="titulo-confianza">
  <div class="container-xl">
    <div class="ev-landing-confianza" data-aos="fade-up">
      <h2 id="titulo-confianza" class="visually-hidden">Seguridad y accesibilidad</h2>
      <div><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><p><strong>Cada rol ve lo suyo</strong>Los permisos se revisan en cada pantalla.</p></div>
      <div><i class="fa-solid fa-lock" aria-hidden="true"></i><p><strong>Contraseñas cifradas</strong>Y recuperación con un código a tu correo.</p></div>
      <div><i class="fa-solid fa-children" aria-hidden="true"></i><p><strong>Privacidad de los alumnos</strong>Sus datos completos solo los ve su docente.</p></div>
      <div><i class="fa-solid fa-universal-access" aria-hidden="true"></i><p><strong>Accesible para todos</strong>Texto grande, modo oscuro y alto contraste.</p></div>
    </div>
  </div>
</section>

<!-- ================================================================ Descargar la app -->
<section class="ev-landing-seccion" id="app" aria-labelledby="titulo-descarga">
  <div class="container-xl">
    <div class="ev-landing-descarga" data-aos="fade-up">
      <div class="ev-landing-descarga-texto">
        <span class="ev-landing-antetitulo">App móvil</span>
        <h2 class="ev-landing-h2" id="titulo-descarga">Lleva EcoVolt en tu celular</h2>
        <p class="ev-landing-parrafo">Para el responsable de lectura, la brigada y los alumnos: toma la foto del medidor, reporta desperdicios y fallas, y avanza en tus cursos y retos. Funciona aunque se vaya el internet.</p>
        <?php if ($appMovil !== null): ?>
          <div class="ev-landing-botones">
            <a class="btn btn-ev-primary btn-lg" href="<?= e($appMovil['url']) ?>" download="EcoVolt.apk">
              <i class="fa-brands fa-android" aria-hidden="true"></i> Descargar para Android</a>
          </div>
          <p class="ev-landing-descarga-datos">
            <?= $appMovil['version'] !== '' ? 'Versión ' . e($appMovil['version']) . ' · ' : '' ?><?= $appMovil['tamano'] !== '' ? e($appMovil['tamano']) . ' · ' : '' ?>Android 8.0 o superior
            <?php if ($appMovil['fecha'] !== ''): ?><br>Actualizada el <?= e($appMovil['fecha']) ?><?php endif; ?>
          </p>
        <?php else: ?>
          <p class="ev-landing-descarga-pronto"><span class="ev-landing-insignia"><i class="fa-regular fa-clock" aria-hidden="true"></i> Próximamente</span>
            La app estará disponible aquí muy pronto. Mientras tanto, puedes usar la versión web desde el navegador de tu celular.</p>
          <p class="ev-landing-descarga-datos">Para Android 8.0 o superior.</p>
        <?php endif; ?>
      </div>
      <div class="ev-landing-descarga-pasos">
        <h3>Cómo instalarla</h3>
        <ol>
          <li><span>1</span><p><strong>Descárgala desde tu celular Android.</strong> Abre esta página en el celular y toca «Descargar para Android».</p></li>
          <li><span>2</span><p><strong>Permite la instalación.</strong> Como no viene de Play Store, Android puede pedirte «Permitir apps de esta fuente» para tu navegador. Actívalo solo para instalar EcoVolt.</p></li>
          <li><span>3</span><p><strong>Abre el archivo y toca «Instalar».</strong> Entra con tu cuenta o, si eres alumno, créala con el código de tu grupo.</p></li>
        </ol>
        <p class="ev-landing-descarga-nota"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Para actualizarla, descarga la versión nueva desde aquí e instálala encima: tus datos se conservan.</p>
      </div>
    </div>
  </div>
</section>

<!-- ================================================================ Preguntas -->
<section class="ev-landing-seccion ev-landing-seccion-alterna" id="preguntas" aria-labelledby="titulo-preguntas">
  <div class="container-xl">
    <div class="row g-5">
      <div class="col-lg-4" data-aos="fade-up">
        <span class="ev-landing-antetitulo">Preguntas frecuentes</span>
        <h2 class="ev-landing-h2" id="titulo-preguntas">Lo que nos preguntan antes de empezar</h2>
        <p class="ev-landing-parrafo">¿Tienes otra duda? Pregúntale al equipo administrativo de tu escuela.</p>
      </div>
      <div class="col-lg-8" data-aos="fade-up" data-aos-delay="80">
        <div class="accordion ev-landing-preguntas" id="lista-preguntas">
          <?php foreach ($preguntas as $i => [$pregunta, $respuesta]): ?>
            <div class="accordion-item">
              <h3 class="accordion-header">
                <button class="accordion-button<?= $i === 0 ? '' : ' collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#respuesta-<?= $i ?>"
                        aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>" aria-controls="respuesta-<?= $i ?>"><?= e($pregunta) ?></button>
              </h3>
              <div id="respuesta-<?= $i ?>" class="accordion-collapse collapse<?= $i === 0 ? ' show' : '' ?>" data-bs-parent="#lista-preguntas">
                <div class="accordion-body"><?= e($respuesta) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================================================================ Llamado final -->
<section class="ev-landing-final" aria-labelledby="titulo-final">
  <div class="container-xl">
    <div class="ev-landing-final-caja" data-aos="zoom-in">
      <h2 id="titulo-final">Empieza a ahorrar esta misma semana</h2>
      <p>La próxima lectura del medidor puede ser la primera de tu escuela en EcoVolt. Súmate a la Brigada Energética.</p>
      <div class="ev-landing-botones justify-content-center">
        <?php if ($conSesion): ?>
          <a class="btn btn-ev-blanco btn-lg" href="<?= e(url('/inicio')) ?>"><i class="fa-solid fa-gauge" aria-hidden="true"></i> Ir a mi panel</a>
        <?php else: ?>
          <a class="btn btn-ev-blanco btn-lg" href="<?= e(url('/solicitar-cuenta')) ?>"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Solicitar cuenta</a>
          <a class="btn btn-ev-contorno-blanco btn-lg" href="<?= e(url('/login')) ?>">Ya tengo cuenta</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
