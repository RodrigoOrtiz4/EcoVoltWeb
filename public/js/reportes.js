/* =====================================================================
   EcoVolt — gráficas de Estadísticas de reportes (Chart.js, local)

   - Reportes por semana o por mes: barras apiladas de desperdicio y falla.
   - Áreas con más reportes: barras horizontales apiladas; el tooltip dice cuántos siguen pendientes.
   Los colores salen de las variables CSS (modo claro u oscuro, ver ecovolt.js).
   ===================================================================== */
(function () {
  'use strict';

  var C = { desperdicio: '#D97706', falla: '#DC2626', texto: '#6B7280', textoFuerte: '#111827', rejilla: '#EEF0EE', eje: '#E2E5E2' };
  var MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
  var MESES_LARGOS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
  var entero = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 0 });

  function tomarColores() {
    var estilo = getComputedStyle(document.documentElement);
    var v = function (n, porDefecto) { return estilo.getPropertyValue(n).trim() || porDefecto; };
    C.desperdicio = v('--ev-amber', C.desperdicio);
    C.falla = v('--ev-danger', C.falla);
    var g = window.evColoresGrafica ? window.evColoresGrafica() : null;
    if (g && g.texto) { C.texto = g.texto; C.textoFuerte = g.textoFuerte; C.rejilla = g.rejilla; C.eje = g.eje; }
  }

  function movimientoReducido() {
    return document.documentElement.dataset.evMovimiento === 'reducido' ||
      (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }
  /* Animación de cada gráfica (no se cambia Chart.defaults.animation: deja el tooltip trabado). */
  function animacion() { return movimientoReducido() ? false : { duration: 700, easing: 'easeOutQuart' }; }

  function datos() {
    var nodo = document.querySelector('script[data-ev-datos="estadisticas-reportes"]');
    try { return nodo ? JSON.parse(nodo.textContent) : null; } catch (e) { return null; }
  }

  function base() {
    Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = C.texto;
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.legend.display = false;
    Chart.defaults.plugins.tooltip.backgroundColor = '#111827';
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;
  }

  function ejeConteo(titulo) {
    return {
      beginAtZero: true, stacked: true, border: { display: false }, grid: { color: C.rejilla },
      ticks: { precision: 0, maxTicksLimit: 6, callback: function (v) { return entero.format(v); } },
      title: { display: true, text: titulo }
    };
  }
  var leyenda = { display: true, position: 'top', align: 'end', labels: { boxWidth: 12, boxHeight: 12, useBorderRadius: true, borderRadius: 3 } };

  function fecha(iso) { var p = iso.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function corta(d) { return d.getDate() + ' ' + MESES[d.getMonth()]; }

  function tendencia(d) {
    var canvas = document.querySelector('canvas[data-ev-grafica="tendencia"]');
    if (!canvas) return;
    var semana = d.tendencia.unidad === 'semana', puntos = d.tendencia.puntos;
    var etiqueta = function (p) { var f = fecha(p.inicio); return semana ? corta(f) : [MESES[f.getMonth()], String(f.getFullYear())]; };
    var titulo = function (p) {
      var f = fecha(p.inicio);
      if (!semana) return MESES_LARGOS[f.getMonth()].replace(/^./, function (c) { return c.toUpperCase(); }) + ' de ' + f.getFullYear();
      var fin = new Date(f); fin.setDate(f.getDate() + 6);
      return 'Semana del ' + corta(f) + ' al ' + corta(fin) + ' de ' + fin.getFullYear();
    };
    new Chart(canvas, {
      type: 'bar',
      data: {
        labels: puntos.map(etiqueta),
        datasets: [
          { label: 'Desperdicio', data: puntos.map(function (p) { return p.desperdicio; }), backgroundColor: C.desperdicio, maxBarThickness: 40, categoryPercentage: .7 },
          { label: 'Falla', data: puntos.map(function (p) { return p.falla; }), backgroundColor: C.falla, maxBarThickness: 40, categoryPercentage: .7,
            borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: 'bottom' }
        ]
      },
      options: {
        animation: animacion(),
        interaction: { mode: 'index', intersect: false },
        scales: {
          y: ejeConteo('Reportes'),
          x: { stacked: true, grid: { display: false }, border: { color: C.eje }, ticks: { maxRotation: 0, autoSkip: true, autoSkipPadding: 8 } }
        },
        plugins: {
          legend: leyenda,
          tooltip: { callbacks: {
            title: function (c) { return titulo(puntos[c[0].dataIndex]); },
            label: function (c) { return ' ' + c.dataset.label + ': ' + entero.format(c.raw); },
            footer: function (c) { var p = puntos[c[0].dataIndex], n = p.desperdicio + p.falla; return n + (n === 1 ? ' reporte' : ' reportes'); }
          } }
        }
      }
    });
  }

  function areas(d) {
    var canvas = document.querySelector('canvas[data-ev-grafica="areas-reportes"]');
    if (!canvas || !d.areas.length) return;
    var lista = d.areas;
    new Chart(canvas, {
      type: 'bar',
      data: {
        labels: lista.map(function (a) { return a.nombre; }),
        datasets: [
          { label: 'Desperdicio', data: lista.map(function (a) { return a.desperdicio; }), backgroundColor: C.desperdicio, maxBarThickness: 24, categoryPercentage: .78 },
          { label: 'Falla', data: lista.map(function (a) { return a.falla; }), backgroundColor: C.falla, maxBarThickness: 24, categoryPercentage: .78,
            borderRadius: { topRight: 4, bottomRight: 4 }, borderSkipped: 'left' }
        ]
      },
      options: {
        indexAxis: 'y',
        animation: animacion(),
        // Barras horizontales: el tooltip sigue la posición vertical del cursor.
        interaction: { mode: 'index', axis: 'y', intersect: false },
        layout: { padding: { left: 16 } },
        scales: {
          x: ejeConteo('Reportes'),
          y: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { color: C.textoFuerte } }
        },
        plugins: {
          legend: leyenda,
          tooltip: { callbacks: {
            title: function (c) { return lista[c[0].dataIndex].nombre; },
            label: function (c) { return ' ' + c.dataset.label + ': ' + entero.format(c.raw); },
            footer: function (c) { var a = lista[c[0].dataIndex]; return a.reportes + (a.reportes === 1 ? ' reporte' : ' reportes') + ' · ' + a.pendientes + (a.pendientes === 1 ? ' pendiente' : ' pendientes'); }
          } }
        }
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var d = datos();
    if (!window.Chart || !d) return;
    tomarColores();
    base();
    // Se espera a la fuente Inter: si no, Chart.js mide las etiquetas con otra fuente.
    var dibujar = function () { tendencia(d); areas(d); };
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(dibujar); else dibujar();
  });
})();
