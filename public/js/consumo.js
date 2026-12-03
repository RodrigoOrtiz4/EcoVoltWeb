/* =====================================================================
   EcoVolt — gráficas de Consumo (Chart.js, local)

   - Desglose de carga: consumo esperado de las 5 áreas con más consumo.
   - Recibos CFE: consumo real (kWh) y monto pagado ($) de los últimos 6 recibos.
   Cada gráfica tiene una sola serie (sin leyenda: el título la nombra) y
   muestra el valor exacto al pasar el cursor.
   ===================================================================== */
(function () {
  'use strict';

  var COLORES = { kwh: '#16A34A', monto: '#7C3AED', texto: '#6B7280', textoFuerte: '#111827', rejilla: '#EEF0EE', eje: '#E2E5E2' };

  // Texto, rejilla y ejes según el modo claro u oscuro (variables CSS, ver ecovolt.js).
  function tomarColoresDelTema() {
    var c = window.evColoresGrafica ? window.evColoresGrafica() : null;
    if (!c || !c.texto) return;
    COLORES.texto = c.texto; COLORES.textoFuerte = c.textoFuerte; COLORES.rejilla = c.rejilla; COLORES.eje = c.eje;
  }
  var entero = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 0 });
  var decimal = new Intl.NumberFormat('es-MX', { maximumFractionDigits: 1 });
  var moneda = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN', currencyDisplay: 'narrowSymbol' });

  /* Animación de cada gráfica. No se cambia Chart.defaults.animation: sustituirla deja
     el tooltip trabado casi transparente (se activa pero no se ve). */
  function animacion() {
    return movimientoReducido() ? false : { duration: 700, easing: 'easeOutQuart' };
  }

  function movimientoReducido() {
    return document.documentElement.dataset.evMovimiento === 'reducido' ||
      (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }

  function datos(nombre) {
    var nodo = document.querySelector('script[data-ev-datos="' + nombre + '"]');
    try { return nodo ? JSON.parse(nodo.textContent) : null; } catch (e) { return null; }
  }

  function base() {
    Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = COLORES.texto;
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.legend.display = false;
    Chart.defaults.plugins.tooltip.backgroundColor = '#111827';
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;
  }

  function ejeValores(titulo, formato) {
    return {
      beginAtZero: true, border: { display: false }, grid: { color: COLORES.rejilla },
      ticks: { maxTicksLimit: 6, callback: function (v) { return formato(v); } },
      title: { display: true, text: titulo }
    };
  }

  /* Desglose: barras horizontales de un solo tono, de mayor a menor. */
  function areas() {
    var canvas = document.querySelector('canvas[data-ev-grafica="areas"]');
    var lista = canvas && datos('areas');
    if (!lista) return;
    new Chart(canvas, {
      type: 'bar',
      data: {
        labels: lista.map(function (a) { return a.nombre; }),
        datasets: [{ label: 'Consumo esperado', data: lista.map(function (a) { return a.kwh; }), backgroundColor: COLORES.kwh,
          borderRadius: { topRight: 4, bottomRight: 4 }, borderSkipped: 'left', maxBarThickness: 26, categoryPercentage: .78 }]
      },
      options: {
        indexAxis: 'y',
        animation: animacion(),
        // Barras horizontales: el tooltip sigue la posición vertical del cursor (axis 'y').
        interaction: { mode: 'index', axis: 'y', intersect: false },
        layout: { padding: { left: 16 } },   // la etiqueta más larga no se recorta
        scales: {
          x: ejeValores('kWh por bimestre', function (v) { return entero.format(v); }),
          y: { grid: { display: false }, border: { display: false }, ticks: { color: COLORES.textoFuerte } }
        },
        plugins: { tooltip: { callbacks: {
          title: function (c) { return lista[c[0].dataIndex].nombre; },
          label: function (c) { return ' ' + c.dataset.label + ': ' + decimal.format(c.raw) + ' kWh por bimestre'; },
          footer: function (c) { var a = lista[c[0].dataIndex]; return decimal.format(a.porcentaje) + ' % del total · ' + a.activos + (a.activos === 1 ? ' activo' : ' activos'); }
        } } }
      }
    });
  }

  /* Recibos: una gráfica de barras verticales por medida (kWh y pesos no comparten eje). */
  function recibos(clave, campo, color, nombre, titulo, formato, formatoEje) {
    var canvas = document.querySelector('canvas[data-ev-grafica="' + clave + '"]');
    var serie = canvas && datos('recibos');
    if (!serie) return;
    new Chart(canvas, {
      type: 'bar',
      data: {
        // "20 dic 2025" en dos líneas ("20 dic" / "2025") para que no se inclinen.
        labels: serie.map(function (r) { var p = r.etiqueta.split(' '); return [p.slice(0, 2).join(' '), p[2] || '']; }),
        datasets: [{ label: nombre, data: serie.map(function (r) { return r[campo]; }), backgroundColor: color,
          borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: 'bottom', maxBarThickness: 48, categoryPercentage: .62 }]
      },
      options: {
        animation: animacion(),
        interaction: { mode: 'index', intersect: false },
        scales: { y: ejeValores(titulo, formatoEje), x: { grid: { display: false }, border: { color: COLORES.eje }, ticks: { maxRotation: 0, autoSkip: false } } },
        plugins: { tooltip: { callbacks: {
          title: function (c) { return 'Recibo del ' + serie[c[0].dataIndex].etiqueta; },
          label: function (c) { return ' ' + c.dataset.label + ': ' + formato(c.raw); },
          footer: function (c) { return 'Tarifa ' + serie[c[0].dataIndex].tarifa; }
        } } }
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;
    tomarColoresDelTema();
    base();
    // Se espera a la fuente Inter: si no, Chart.js mide las etiquetas con otra fuente.
    var fuentes = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
    fuentes.then(function () {
      areas();
      recibos('recibos-kwh', 'kwh', COLORES.kwh, 'Consumo real', 'kWh',
        function (v) { return decimal.format(v) + ' kWh'; }, function (v) { return entero.format(v); });
      recibos('recibos-monto', 'monto', COLORES.monto, 'Monto pagado', 'Pesos',
        function (v) { return moneda.format(v); }, function (v) { return '$' + entero.format(v); });
    });
  });
})();
