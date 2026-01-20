(function (Drupal, drupalSettings, once) {
  Drupal.behaviors.statistiquesMembresCharts = {
    attach: function (context) {
      const settings = drupalSettings.statistiquesMembres || {};
      if (!settings || typeof Chart === 'undefined') return;

      function createChart(id, type, data, options) {
        once(id, '#' + id, document).forEach(function(canvas) {
          if (!canvas) return;
          new Chart(canvas, { type: type, data: data, options: options });
        });
      }

      createChart('stmPie', 'doughnut', {
        labels: ['Actifs', 'Inactifs'],
        datasets: [{
          data: [settings.active, settings.inactive],
          backgroundColor: ['#2ecc71','#f1c40f'],
          borderWidth: 0
        }]
      }, { cutout: '80%', responsive: true, maintainAspectRatio: false });

      createChart('stmLine', 'line', {
        labels: settings.months,
        datasets: [{
          label: 'Membres par mois',
          data: settings.monthly_counts,
          fill: true,
          backgroundColor: ctx => {
            const chart = ctx.chart;
            const gradient = chart.ctx.createLinearGradient(0, 0, 0, chart.height);
            gradient.addColorStop(0, 'rgba(52,152,219,0.25)');
            gradient.addColorStop(1, 'rgba(52,152,219,0.05)');
            return gradient;
          },
          borderColor: '#3498db',
          tension: 0.35,
          pointRadius: 4,
          pointBackgroundColor: '#fff',
          pointBorderColor: '#3498db',
          borderWidth: 2
        }]
      }, { responsive: true, maintainAspectRatio: false });

      createChart('stmBar', 'bar', {
        labels: settings.hist.labels,
        datasets: [{
          label: 'Inscriptions',
          data: settings.hist.data,
          backgroundColor: '#16a085',
          borderRadius: 6,
          barThickness: 'flex'
        }]
      }, { responsive: true, maintainAspectRatio: false });
    }
  };
})(Drupal, drupalSettings, once);
