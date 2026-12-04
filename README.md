# EcoVolt Web

Abre: <http://localhost:8080/EcoVolt/web/>

Para publicarla en Railway, sigue `RAILWAY.md` del repositorio de la API (EcoVoltApi). El `Dockerfile` sirve para cualquier hosting con Docker; sin `.env`, la configuración se lee de las variables de entorno.

## Cómo está hecha

- **PHP + Bootstrap 5.3.8**, sin framework, con las carpetas ordenadas como en Laravel (30/11/2026). Patrón MVC: `app/Http/Controllers` llama a la API con `app/Services/ApiClient` y elige la vista; `resources/views` solo presenta.

  ```
  web/
  ├── .env                    API_URL, Google, zona horaria; Apache no la sirve
  ├── .env.example            plantilla para el servidor (producción, sin secretos)
  ├── app/
  │   ├── Http/               Controllers/, Router, Request, Respuesta, Errores
  │   ├── Services/           ApiClient, Sesion, Csrf, GoogleOAuth
  │   ├── Support/            Config, Vista, Menu
  │   └── helpers.php         e(), url(), parcial(), texto()...
  ├── bootstrap/app.php       autocarga (App\X\Y -> app/X/Y.php), .env y ayudantes
  ├── lang/es/textos.php      glosario único de textos
  ├── public/                 index.php (única entrada), css, js, fuentes, imágenes y librerías
  ├── resources/views/        layouts/, pages/ y partials/
  └── routes/web.php          todas las páginas con sus permisos
  ```
- **Nunca toca la base de datos**: todo pasa por la API (RI-006). El token de la API vive en la sesión del servidor y no llega al navegador.
- **Menú y permisos**: [`app/Support/Menu.php`](app/Support/Menu.php) es la única fuente de qué ve cada rol. El router protege cada página con esos mismos roles.
- **Navegación**: en escritorio, barra superior; las secciones con varios apartados se despliegan al pasar el cursor (o con clic y teclado). En celular y tableta, panel lateral deslizable.
- **Fotos privadas**: las fotos de los reportes, de los envíos de retos y las imágenes de las lecciones viven en la API; la web las pide con el token de la sesión (`/reportes/{id}/foto`, `/retos/envios/{id}/foto`, `/cursos/imagenes/{archivo}`) y nunca expone su ruta real. Los parámetros de las rutas de la web son números, salvo `{archivo}` (un nombre de archivo).
- **Filtros sin recargar**: un `<form data-ev-filtro-vivo="#id">` pide la misma página y reemplaza solo ese contenedor (también la paginación) sin recargar ni cambiar la dirección; al recargar, los filtros se borran. Sin JavaScript, el formulario funciona normal.
- **Estilos**: [`public/css/ecovolt.css`](public/css/ecovolt.css) se carga después de Bootstrap. Contiene los tokens de la Guía de Estilo, el puente con las variables `--bs-*` y los componentes `.btn-ev-*`, `.ev-card`, `.ev-statcard`, `.ev-badge-*`, `.ev-alert-*`, `.ev-table`, `.ev-topbar` y `.ev-sidebar`. Ninguna página escribe estilos propios.
- **Componentes reutilizables** (`resources/views/partials`): `campo` (FieldGroup con ícono, ojo y medidor), `alerta_formulario` (FormAlert), `statcard`, `insignia`, `modal_confirmar` (ConfirmDialog), `paginacion`, `estado_vacio` y `encabezado_pagina`.
- **Librerías locales** en `public/vendor` (sin CDN): Bootstrap 5.3.8, Font Awesome Free 6.7.2, animate.css 4.1.1, AOS 2.3.4 y Chart.js 4.4.7 (solo se carga en Consumo). La fuente Inter está en `public/fonts` (licencia OFL).
- **Accesibilidad (RNF-U-003)**: el botón flotante permite elegir tamaño de letra, modo oscuro, alto contraste, reducir animaciones y **leer en voz alta**; se guarda en el navegador. También se respeta `prefers-reduced-motion`.
- **Leer en voz alta** (`public/js/voz.js`): con la opción encendida, al seleccionar texto en cualquier página (también la portada y el inicio de sesión) aparece el botón «Escuchar» junto a la selección; lo lee con la voz del navegador en español (Web Speech API, sin servicios externos), frase por frase. Mientras lee, el botón dice «Detener» (también Esc). No lee lo escrito en los campos de formulario. Si el navegador no tiene voz, la opción no aparece; si no hay voz en español, el botón lo avisa.
- **Seguridad**:
  - Token CSRF en cada formulario POST.
  - CSP con nonce: no corre JavaScript en línea ajeno.
  - Todo el texto se escapa con `e()`.
  - La cookie de sesión es `HttpOnly` y `SameSite=Lax`.
  - La sesión se cierra tras 60 minutos de inactividad.

## Página principal (landing)

- **Dónde:** la raíz del sitio (`/web/`). Es pública; quien ya tiene sesión ve "Ir a mi panel" en lugar de "Iniciar sesión" y "Solicitar cuenta".
- **Archivos:** `resources/views/layouts/landing.php` (barra, pie y accesibilidad), `resources/views/pages/landing/inicio.php` (secciones y textos), `public/css/landing.css` y `public/js/landing.js` (cierra el menú del celular al elegir una sección).
- **Secciones:** portada, por qué EcoVolt, cómo funciona, funciones, aprender ahorrando, web/móvil/escritorio, confianza, descargar la app, preguntas frecuentes y llamado final.
- **Descargar la app** (`#app`, también en el menú «App móvil»): botón «Descargar para Android» con versión, tamaño, fecha y los 3 pasos para instalar un APK que no viene de Play Store. Para publicar una versión: copia el APK **firmado** de producción como `public/descargas/ecovolt.apk` y escribe su versión en `APP_MOVIL_VERSION` del `.env`. En Railway, haz commit y push del APK en este repositorio (GitHub acepta archivos de hasta 100 MB) y pon `APP_MOVIL_VERSION` en las variables del servicio; `APP_MOVIL_URL` solo se usa si el APK está publicado en otro lado. Si el archivo no existe, la sección dice «Próximamente» y no muestra el botón. `public/descargas/.htaccess` lo sirve como descarga (`application/vnd.android.package-archive`, sin caché). Nunca publiques el APK de pruebas: apunta al emulador y no se puede actualizar con el firmado.
- **Ilustraciones:** maquetas hechas con HTML y CSS con "Datos de ejemplo"; no consultan la API, así que la página carga aunque la API no responda.
- Funciona en modo claro y oscuro, con alto contraste, letra grande y animaciones reducidas.

## Estadísticas de reportes

- **Dónde:** Reportes → pestaña "Estadísticas" (`/reportes/estadisticas`), para Administrativo y Operativo.
- **Periodo:** bloques hacia atrás desde hoy —último mes, bimestre (2 meses), trimestre (3), cuatrimestre (4), semestre (6) y año (12)— o todos, o fechas propias. Los bloques están en `app/Support/Periodos.php` (los mismos de Lecturas semanales).
- **Qué muestra:** reportes del periodo, pendientes, tasa de resolución y tiempo típico de la primera respuesta; reportes por semana o por mes; estatus y tipo; áreas con más reportes; quién los atiende y los pendientes que llevan 3 días o más sin resolverse.
- **Cómo:** los datos vienen de `GET /reportes/estadisticas`; las gráficas las dibuja `public/js/reportes.js` con Chart.js y toman los colores del modo claro u oscuro.

## Lecturas semanales: consultar y comparar periodos

- **Dónde:** Medidor → Lecturas semanales (`/lecturas-medidor`), para el Administrativo.
- **Periodo (arriba, como en Estadísticas de reportes):** "Últimas 8 semanas" (lo de siempre), un bloque —último mes, bimestre, trimestre, cuatrimestre, semestre o año— o fechas propias (Desde / Hasta, hasta 3 años). Cuenta cada semana de clases que empieza en el periodo; su fin de semana va con ella.
- **Con un periodo:** las tarjetas muestran el consumo en semanas de clases, en fines de semana (y cuántos pasaron el umbral), el promedio semanal y el total; las gráficas y el historial de lecturas son de ese periodo.
- **Comparar con otro periodo (al final, después del historial):** con los bloques "Periodo anterior" (misma duración, justo antes) y "Mismo periodo del año pasado", o con fechas propias. Aparece una tabla con el consumo (semanas de clases, fines de semana, total, promedios y la semana de mayor consumo) en los dos periodos y la diferencia en kWh y % (en rojo si el periodo 1 consumió más, en verde si menos) y la gráfica "Semana por semana" (semana 1 contra semana 1, etc.). Como los totales dependen de cuántas semanas tiene cada periodo, los promedios son la comparación más justa.
- **Cómo:** `GET /consumos-semanales?desde=&hasta=` (trae `resumen` con los totales) y `GET /lecturas-medidor?desde=&hasta=`; la gráfica de comparación la dibuja `public/js/medidor.js`.

## Cursos (Docente)

- **Dónde:** Cursos (`/cursos`). Cada curso tiene sus **pasos**: evaluación inicial → lecciones en orden → evaluación final. Al terminarlo, el alumno gana 25 puntos.
- **Evaluación** (`/cursos/{id}/evaluacion`): un solo banco de preguntas; los alumnos lo contestan al empezar y otra vez al terminar las lecciones, para medir cuánto aprendieron. Para publicar se necesitan al menos 3 preguntas.
- **Lecciones** (`/cursos/{id}/lecciones/{lid}`): título, resumen y contenido en **bloques** (texto, nota de consejo / dato / importante, lista e imagen) que se agregan, mueven y quitan con `public/js/leccion.js`; al guardar viajan en JSON. Las imágenes se reducen en el navegador (lado mayor de 1280 px, JPG) y se suben al elegirlas. Si la API rechaza un bloque, se marca en rojo. Cada lección puede tener una **pregunta rápida** de repaso, sin calificación.
- **Escuchar como el alumno** (en cada lección): vista previa de la lectura inmersiva de la app, en pantalla completa. Muestra la lección con fondo crema y letra grande y la lee con la voz del navegador (Web Speech API, sin servicios externos), con la palabra resaltada y el párrafo enfocado; se puede pausar, seguir desde la palabra, ir al párrafo anterior o siguiente, o tocar un párrafo para leer desde ahí. Opciones (se guardan en el navegador): tamaño de letra, fondo claro / crema / oscuro, velocidad de la voz, más espaciado y enfocar el párrafo. Lee los bloques del editor tal como están, aunque no se hayan guardado, para revisar antes de publicar cómo suena el texto (números, abreviaturas, enlaces). El orden de lectura es el de la app: título, párrafos, notas, listas y pies de imagen. Archivos: `public/js/lectura.js` y `resources/views/partials/lectura_inmersiva.php`. Si el equipo no tiene voz en español, avisa cómo agregarla y deja solo las opciones de lectura.
- **Tiempo de lectura:** lo calcula la API (palabras ÷ 120 por minuto, mínimo 1).
- **Avance de los alumnos:** en la página del curso, por grupo: lecciones terminadas, estado, calificación inicial y final y la mejora. En Avance y posiciones, la gráfica de cada grupo compara la evaluación inicial y la final de cada curso.
- En borrador se edita todo; publicado, solo cambian sus grupos.

## Retos (Docente)

- **Dónde:** el menú desplegable **Retos**, con **Mis retos** (`/retos`) y **Validar envíos** (con el número de envíos pendientes).
- **Mis retos:** cada reto nuevo empieza en blanco. En borrador se edita todo; publicado, solo cambian sus grupos y su fecha límite (opcional). Puntos según el tipo: escuela 10, hogar 15.
- **Validar envíos** (`/retos/validar`): filtros por estado, grupo y reto sin recargar; foto en grande; rechazar pide un motivo. "Validar seleccionados" y "Validar todos" piden confirmación con el número de retos y de puntos. "Por validar" muestra todos los envíos; validados y rechazados van de 10 en 10.
- La campana avisa al docente cuando un grupo tiene envíos por validar.

## Respaldos (Administrativo)

- **Dónde:** Administración → Respaldos (`/respaldos`). Los respaldos se generan solos cada noche (ver `api/README.md`); aquí no se generan ni se suben.
- Muestra el último respaldo con su botón **Restaurar**, los demás (incluidas las copias «Antes de restaurar», para deshacer) y el historial: respaldos generados, restauraciones y errores. Si el respaldo de anoche falló, lo avisa arriba.
- **Restaurar** abre un modal con la fecha del respaldo y la advertencia de que lo registrado después se elimina para siempre; se confirma escribiendo el nombre de la institución. Al terminar se cierra la sesión (la API cierra todas las de la institución) y el inicio de sesión muestra el resultado.
- Esa llamada espera hasta 320 segundos: restaurar una escuela grande puede tardar.

## Roles que usan la web

Administrativo, Operativo y Docente. Las cuentas de Alumno y Responsable de lectura reciben un aviso para usar la app móvil.

## Inicio de sesión con Google

«Continuar con Google» en el login y «Cuenta de Google» en *Mi perfil* (para vincular o desvincular). Es el flujo de código de autorización con PKCE, todo del lado del servidor (`app/Services/GoogleOAuth.php`), así que la política de seguridad (CSP) no cambia:

1. `/auth/google` manda a Google.
2. Google regresa a `/auth/google/regreso`.
3. La web canjea el código por el ID token.
4. La API verifica el ID token y abre la sesión.

`state` y `nonce` son de un solo uso. Se configura con `GOOGLE_CLIENTE_WEB` y `GOOGLE_SECRETO_WEB` en `.env`; vacíos, el botón no aparece. Los pasos de Google Cloud están en `api/README.md`.

## Recuperar la contraseña y administración de usuarios

- `/recuperar` envía un código al correo (`/recuperar/codigo`). Con él se crea la contraseña nueva (`/recuperar/nueva`).
- Ya no hay pregunta de seguridad ni pantalla obligatoria al primer inicio (29/11).
- El administrador ya no crea cuentas: atiende solicitudes y activa o desactiva cuentas. Tampoco edita los datos de otras personas ni restablece contraseñas, y el docente tampoco las restablece.
- **Solicitar con Google** (`/solicitar-cuenta`): Google confirma la cuenta y, si ya tiene una en EcoVolt, simplemente entra. Si no, `/solicitar-cuenta/google` pide el teléfono, el rol y la clave de la institución (el nombre llega de Google y se puede corregir). La cuenta no tiene contraseña: en **Mi perfil** se avisa que no puede cambiarla ni restablecerla ahí, que la única forma de crear una es «¿Olvidaste tu contraseña?» con un código por correo, y que no puede desvincular Google mientras no tenga contraseña.
- Las llamadas a la API que mandan correo (solicitudes, aceptar/rechazar, código de recuperación, Google) esperan hasta 30 segundos: con Gmail el envío puede tardar más que el límite normal (`API_TIEMPO_ESPERA`).

