/* =====================================================================
   EcoVolt — Lecturas semanales: filtro de periodo y gráficas

   Colores validados para daltonismo:
     semanas de clases #16A34A (barras) + promedio #7C3AED (línea punteada)
     fines de semana   #2563EB (barras) + umbral fantasma #D97706 (línea punteada)
     al comparar       periodo 1 #16A34A y periodo 2 #7C3AED (barras lado a lado en ambas gráficas)
   Una sola unidad (kWh) por gráfica; la línea de referencia lleva leyenda.
   ===================================================================== */
(function () {
  'use strict';

  var COLORES = { semana: '#16A34A', promedio: '#7C3AED', finde: '#2563EB', umbral: '#D97706', texto: '#6B7280', textoFuerte: '#111827', rejilla: '#EEF0EE', eje: '#E2E5E2' };

  // Texto, rejilla y ejes según el modo claro u oscuro (variables CSS, ver ecovolt.js).
  function tomarColoresDelTema() {
    var c = window.evColoresGrafica ? window.evColoresGrafica() : null;
    if (!c || !c.texto) return;
    COLORES.texto = c.texto; COLORES.textoFuerte = c.textoFuerte; COLORES.rejilla = c.rejilla; COLORES.eje = c.eje;
  }
  var decimal = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 1 });

  /* Animación de cada gráfica. No se cambia Chart.defaults.animation: sustituirla deja
     el tooltip trabado casi transparente (se activa pero no se ve). */
  function animacion() {
    return movimientoReducido() ? false : { duration: 700, easing: 'easeOutQuart' };
  }

  function movimientoReducido() {
    return document.documentElement.dataset.evMovimiento === 'reducido' ||
      (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }

  function datos(clave) {
    var nodo = document.querySelector('script[data-ev-datos="' + (clave || 'consumos') + '"]');
    try { return nodo ? JSON.parse(nodo.textContent) : null; } catch (e) { return null; }
  }

  function base() {
    Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = COLORES.texto;
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.tooltip.backgroundColor = '#111827';
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth = 8;
    Chart.defaults.plugins.legend.labels.boxHeight = 8;
  }

  /* Barras de una serie + línea horizontal de referencia (promedio o umbral). */
  function grafica(clave, semanas, campo, color, referencia, colorReferencia, nombreSerie, nombreReferencia) {
    var canvas = document.querySelector('canvas[data-ev-grafica="' + clave + '"]');
    if (!canvas) return;
    // Solo las semanas con ese consumo: el fin de semana antes de vacaciones (más de 5 días) o la semana
    // que aún no cierra no tienen dato, y una barra vacía parecía una lectura que no se registró.
    semanas = semanas.filter(function (s) { return s[campo] !== null; });
    var valores = semanas.map(function (s) { return s[campo]; });
    var datasets = [{
      type: 'bar', label: nombreSerie, data: valores, backgroundColor: color, order: 1,
      borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: 'bottom', maxBarThickness: 40, categoryPercentage: .62
    }];
    if (referencia !== null && referencia !== undefined) {
      datasets.push({
        type: 'line', label: nombreReferencia, data: semanas.map(function () { return referencia; }), order: 0,
        borderColor: colorReferencia, backgroundColor: colorReferencia, borderWidth: 2, borderDash: [6, 4],
        pointRadius: 0, pointHoverRadius: 0, pointStyle: 'line'
      });
    }
    new Chart(canvas, {
      type: 'bar',
      data: { labels: semanas.map(function (s) { return s.etiqueta; }), datasets: datasets },
      options: {
        animation: animacion(),
        interaction: { mode: 'index', intersect: false },
        scales: {
          y: { beginAtZero: true, border: { display: false }, grid: { color: COLORES.rejilla },
               ticks: { maxTicksLimit: 6, callback: function (v) { return decimal.format(v); } }, title: { display: true, text: 'kWh' } },
          x: { grid: { display: false }, border: { color: COLORES.eje }, ticks: { maxRotation: 0, autoSkip: true } }
        },
        plugins: {
          legend: { position: 'top', align: 'end' },
          tooltip: { callbacks: {
            title: function (c) { return 'Semana del ' + c[0].label; },
            label: function (c) {
              return ' ' + c.dataset.label + ': ' + decimal.format(c.raw) + ' kWh';
            }
          } }
        }
      }
    });
  }

  /* Periodo 1 contra periodo 2 en la misma gráfica, semana por semana (semana 1 = la primera de cada
     periodo). Si se da referencia (el umbral fantasma), va como línea punteada. */
  function graficaComparar(clave, c, campo, referencia, nombreReferencia) {
    var canvas = document.querySelector('canvas[data-ev-grafica="' + clave + '"]');
    if (!canvas || !c) return;
    var conDato = function (p) { return p.semanas.filter(function (s) { return s[campo] !== null; }); };
    var s1 = conDato(c.p1), s2 = conDato(c.p2);
    var total = Math.max(s1.length, s2.length);
    var etiquetas = [];
    for (var i = 0; i < total; i++) etiquetas.push('Semana ' + (i + 1));
    var serie = function (p, semanas, color) {
      return {
        type: 'bar', label: p.nombre, order: 1, semanas: semanas,
        data: etiquetas.map(function (_, i) { return semanas[i] ? semanas[i][campo] : null; }),
        backgroundColor: color, borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: 'bottom', maxBarThickness: 28,
        categoryPercentage: .7, barPercentage: .9
      };
    };
    var datasets = [serie(c.p1, s1, COLORES.semana), serie(c.p2, s2, COLORES.promedio)];
    if (referencia !== null && referencia !== undefined) {
      datasets.push({
        type: 'line', label: nombreReferencia, data: etiquetas.map(function () { return referencia; }), order: 0,
        borderColor: COLORES.umbral, backgroundColor: COLORES.umbral, borderWidth: 2, borderDash: [6, 4],
        pointRadius: 0, pointHoverRadius: 0, pointStyle: 'line'
      });
    }
    new Chart(canvas, {
      type: 'bar',
      data: { labels: etiquetas, datasets: datasets },
      options: {
        animation: animacion(),
        interaction: { mode: 'index', intersect: false },
        scales: {
          y: { beginAtZero: true, border: { display: false }, grid: { color: COLORES.rejilla },
               ticks: { maxTicksLimit: 6, callback: function (v) { return decimal.format(v); } }, title: { display: true, text: 'kWh' } },
          x: { grid: { display: false }, border: { color: COLORES.eje }, ticks: { maxRotation: 0, autoSkip: true } }
        },
        plugins: {
          legend: { position: 'top', align: 'end' },
          tooltip: { callbacks: {
            label: function (ctx) {
              if (!ctx.dataset.semanas) return ' ' + ctx.dataset.label + ': ' + decimal.format(ctx.raw) + ' kWh';
              var semana = ctx.dataset.semanas[ctx.dataIndex];
              if (!semana) return ' ' + ctx.dataset.label + ': sin semana';
              return ' ' + ctx.dataset.label + ' (' + semana.etiqueta + '): ' + decimal.format(semana[campo]) + ' kWh';
            }
          } }
        }
      }
    });
  }

  /* Filtro de periodo: las fechas solo se muestran en «Fechas personalizadas»; elegir otro periodo
     o la comparación aplica el filtro al momento (con fechas, hasta que estén las dos). */
  function filtroPeriodo() {
    var form = document.querySelector('[data-ev-filtro-periodo]');
    if (!form) return;
    var periodo = form.querySelector('[data-ev-periodo]');
    var fechas = form.querySelector('[data-ev-fechas]');
    var comparar = form.querySelector('[data-ev-comparar]');
    var personalizado = function () { return periodo && periodo.value === 'personalizado'; };
    var fechasCompletas = function () {
      return Array.prototype.every.call(fechas ? fechas.querySelectorAll('input') : [], function (i) { return i.value !== ''; });
    };
    var enviar = function () { if (form.requestSubmit) form.requestSubmit(); else form.submit(); };
    if (periodo) periodo.addEventListener('change', function () {
      if (fechas) {
        fechas.hidden = !personalizado();
        fechas.querySelectorAll('input').forEach(function (i) { i.disabled = !personalizado(); });
      }
      if (personalizado()) { var primera = fechas && fechas.querySelector('input'); if (primera) primera.focus(); }
      else enviar();
    });
    if (comparar) comparar.addEventListener('change', function () {
      if (!personalizado() || fechasCompletas()) enviar();
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    filtroPeriodo();
    var d = datos() || { semanas: [] };
    var c = datos('comparacion');
    if (!window.Chart) return;
    tomarColoresDelTema();
    base();
    var fuentes = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
    fuentes.then(function () {
      if (c) {
        graficaComparar('semanas', c, 'semanaKwh', null, null);
        graficaComparar('findes', c, 'finSemanaKwh', d.umbralFantasmaKwh, 'Umbral fantasma');
        return;
      }
      grafica('semanas', d.semanas, 'semanaKwh', COLORES.semana, d.promedioSemanaKwh, COLORES.promedio, 'Semana de clases', 'Promedio');
      grafica('findes', d.semanas, 'finSemanaKwh', COLORES.finde, d.umbralFantasmaKwh, COLORES.umbral, 'Fin de semana', 'Umbral fantasma');
    });
  });
})();
