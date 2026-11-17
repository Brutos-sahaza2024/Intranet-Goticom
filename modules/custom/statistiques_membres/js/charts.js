/**
 * @file
 * Statistiques des membres : croissance, engagement et profils complétés.
 */
(function (Drupal, drupalSettings, once) {
  // Charte GOTICOM.
  const NAVY = '#0c0d25';
  const BRAND = '#395f8c';
  const MUTED = '#6b7280';
  const GRID = '#eef2f7';
  // Engagement : du plus récent (foncé) au plus ancien (clair), gris = jamais.
  const ENGAGE = ['#1f4f8f', '#2a67bd', '#6e9bd6', '#b5cdee', '#e3e7ee'];
  const MONTHS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

  function monthLabel(ym) {
    const m = parseInt(String(ym).split('-')[1], 10);
    return MONTHS[m - 1] || ym;
  }

  Drupal.behaviors.statistiquesMembresCharts = {
    attach(context) {
      const s = drupalSettings.statistiquesMembres;
      if (!s || typeof Chart === 'undefined') {
        return;
      }
      Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
      Chart.defaults.color = MUTED;

      const tooltip = {
        backgroundColor: NAVY,
        padding: 10,
        cornerRadius: 8,
        displayColors: false,
      };

      // 1. Croissance : barres (inscriptions) + courbe (total des membres).
      once('stm-growth', '#stmGrowth', context).forEach((canvas) => {
        new Chart(canvas, {
          data: {
            labels: (s.months || []).map(monthLabel),
            datasets: [
              {
                type: 'line',
                label: 'Total membres',
                data: s.cumulative,
                yAxisID: 'total',
                borderColor: NAVY,
                backgroundColor: NAVY,
                borderWidth: 2,
                // Courbe lissée sans dépassement (le total ne baisse jamais).
                cubicInterpolationMode: 'monotone',
                pointRadius: 0,
                pointHoverRadius: 4,
                order: 0,
              },
              {
                type: 'bar',
                label: 'Inscriptions',
                data: s.signups,
                yAxisID: 'signups',
                backgroundColor: 'rgba(57, 95, 140, .28)',
                hoverBackgroundColor: BRAND,
                borderRadius: 4,
                maxBarThickness: 18,
                order: 1,
              },
            ],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false }, tooltip },
            scales: {
              x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, autoSkipPadding: 8 } },
              signups: { position: 'left', beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID }, border: { display: false } },
              total: { position: 'right', beginAtZero: true, ticks: { precision: 0 }, grid: { display: false }, border: { display: false } },
            },
          },
        });
      });

      // 2. Engagement : anneau des dernières connexions.
      once('stm-engagement', '#stmEngagement', context).forEach((canvas) => {
        const rows = s.engagement || [];
        const total = rows.reduce((sum, r) => sum + r.value, 0) || 1;
        new Chart(canvas, {
          type: 'doughnut',
          data: {
            labels: rows.map((r) => r.label),
            datasets: [{
              data: rows.map((r) => r.value),
              backgroundColor: ENGAGE,
              borderColor: '#fff',
              borderWidth: 2,
              hoverOffset: 4,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '72%',
            plugins: {
              legend: { display: false },
              tooltip: {
                ...tooltip,
                callbacks: {
                  label: (c) => `${c.raw} membre${c.raw > 1 ? 's' : ''} · ${Math.round(c.raw * 100 / total)} %`,
                },
              },
            },
          },
        });
      });

      // 3. Profils complétés : colonnes en % (0 à 100).
      once('stm-profile', '#stmProfile', context).forEach((canvas) => {
        const rows = s.profile || [];
        new Chart(canvas, {
          type: 'bar',
          data: {
            labels: rows.map((r) => r.label),
            datasets: [{
              data: rows.map((r) => r.value),
              backgroundColor: 'rgba(42, 166, 84, .75)',
              hoverBackgroundColor: '#2aa654',
              borderRadius: 4,
              maxBarThickness: 22,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
              tooltip: { ...tooltip, callbacks: { label: (c) => `${c.raw} % des membres` } },
            },
            scales: {
              x: { grid: { display: false }, ticks: { minRotation: 0, maxRotation: 40, autoSkip: false, font: { size: 10 } } },
              y: { min: 0, max: 100, ticks: { stepSize: 25, callback: (v) => v + ' %' }, grid: { color: GRID }, border: { display: false } },
            },
          },
        });
      });
    },
  };
})(Drupal, drupalSettings, once);
