/* =====================================================================
   EcoVolt — gráficas de avance (Chart.js, local)

   Calificación inicial #2563EB (azul) contra final #16A34A (verde): par
   validado para daltonismo; siempre con leyenda y valores al pasar el cursor.
   ===================================================================== */
(function () {
  'use strict';

  var COLORES = { inicial: '#2563EB', 'final': '#16A34A', texto: '#6B7280', textoFuerte: '#111827', rejilla: '#EEF0EE', eje: '#E2E5E2' };

  // Texto, rejilla y ejes según el modo claro u oscuro (variables CSS, ver ecovolt.js).
  function tomarColoresDelTema() {
    var c = window.evColoresGrafica ? window.evColoresGrafica() : null;
    if (!c || !c.texto) return;
    COLORES.texto = c.texto; COLORES.textoFuerte = c.textoFuerte; COLORES.rejilla = c.rejilla; COLORES.eje = c.eje;
  }
  var decimal = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 1 });

  function datos(nombre) {
    var nodo = document.querySelector('script[data-ev-datos="' + nombre + '"]');
    try { return nodo ? JSON.parse(nodo.textContent) : null; } catch (e) { return null; }
  }

  function movimientoReducido() {
    return document.documentElement.dataset.evMovimiento === 'reducido' ||
      (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }

  function grafica(clave, filas, extra) {
    var canvas = document.querySelector('canvas[data-ev-grafica="' + clave + '"]');
    if (!canvas || !filas) return;
    new Chart(canvas, {
      type: 'bar',
      data: {
        labels: filas.map(function (f) { return f.nombre; }),
        datasets: [
          { label: 'Inicial (antes)', data: filas.map(function (f) { return f.inicial; }), backgroundColor: COLORES.inicial,
            borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: 'bottom', maxBarThickness: 28, categoryPercentage: .7, barPercentage: .9 },
          { label: 'Final (después)', data: filas.map(function (f) { return f['final']; }), backgroundColor: COLORES['final'],
            borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: 'bottom', maxBarThickness: 28, categoryPercentage: .7, barPercentage: .9 }
        ]
      },
      options: {
        maintainAspectRatio: false,
        animation: movimientoReducido() ? false : { duration: 700, easing: 'easeOutQuart' },
        interaction: { mode: 'index', intersect: false },
        scales: {
          y: { min: 0, max: 100, border: { display: false }, grid: { color: COLORES.rejilla }, ticks: { stepSize: 20, color: COLORES.texto },
               title: { display: true, text: 'Calificación', color: COLORES.texto } },
          x: { grid: { display: false }, border: { color: COLORES.eje },
               ticks: { color: COLORES.texto, maxRotation: 0, autoSkip: false,
                        callback: function (v) { var t = this.getLabelForValue(v); return t.length > 18 ? t.slice(0, 17) + '…' : t; } } }
        },
        plugins: {
          legend: { position: 'top', align: 'start', labels: { usePointStyle: true, boxWidth: 8, boxHeight: 8, color: COLORES.texto } },
          tooltip: { backgroundColor: '#111827', padding: 10, cornerRadius: 8, callbacks: {
            title: function (c) { return filas[c[0].dataIndex].nombre; },
            label: function (c) { return ' ' + c.dataset.label + ': ' + (c.raw === null ? 'sin datos' : decimal.format(c.raw)); },
            footer: extra ? function (c) { return extra(filas[c[0].dataIndex]); } : undefined
          } }
        }
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;
    tomarColoresDelTema();
    Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
    Chart.defaults.font.size = 12;
    var fuentes = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
    fuentes.then(function () {
      grafica('sesiones', datos('sesiones'), function (f) { return f.completaron + (f.completaron === 1 ? ' alumno lo terminó' : ' alumnos lo terminaron'); });
    });
  });
})();
