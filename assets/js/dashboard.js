(function ($) {
  'use strict';
  $(function () {
    // Ventes et dépenses. Données fournies par index.php (getEvolutionChart)
    var canvas = document.getElementById('evolutionChart');
    var data = window.dashboardData;
    if (!canvas || !data) return;

    var full = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 });
    var compact = new Intl.NumberFormat('fr-FR', { notation: 'compact', maximumFractionDigits: 1 });

    function line(label, values, color, background) {
      return {
        label: label,
        data: values,
        borderColor: color,
        backgroundColor: background,
        borderWidth: 2,
        lineTension: 0, // une courbe lissée passerait sous zéro
        pointRadius: 0,
        pointHoverRadius: 5,
        pointHitRadius: 12,
        pointBackgroundColor: color,
        pointBorderColor: '#fff',
        pointBorderWidth: 2
      };
    }

    new Chart(canvas.getContext('2d'), {
      type: 'line',
      data: {
        labels: data.labels,
        datasets: [
          line('Ventes nettes', data.sales, '#2F4FD8', 'rgba(47, 79, 216, 0.1)'),
          line('Dépenses payées', data.expenses, '#E8590C', 'transparent')
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        legend: { display: false },
        hover: { mode: 'index', intersect: false },
        tooltips: {
          mode: 'index',
          intersect: false,
          callbacks: {
            label: function (item, chart) {
              return ' ' + chart.datasets[item.datasetIndex].label + ' : ' + full.format(item.yLabel) + ' ' + data.currency;
            }
          }
        },
        scales: {
          yAxes: [{
            gridLines: { color: '#F0F0F0', zeroLineColor: '#D5D8DD', drawBorder: false },
            ticks: { beginAtZero: true, maxTicksLimit: 6, fontColor: '#6B778C', callback: function (value) { return compact.format(value); } }
          }],
          xAxes: [{
            gridLines: { display: false, drawBorder: false },
            ticks: { maxTicksLimit: canvas.clientWidth < 400 ? 5 : 10, maxRotation: 0, fontColor: '#6B778C' }
          }]
        }
      }
    });
  });
})(jQuery);
