/* ============================================================
   BudgetCollab — Graphiques Chart.js
   Données injectées par PHP dans window.chartData
   ============================================================ */

'use strict';

const isDark = () => document.documentElement.getAttribute('data-theme') === 'dark';
const gridColor = () => isDark() ? 'rgba(255,255,255,.08)' : 'rgba(0,0,0,.06)';
const textColor = () => isDark() ? '#94A3B8' : '#64748B';

// ── Palette de couleurs cohérente ─────────────────────────
const PALETTE = [
  '#2563EB', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6',
  '#06B6D4', '#EC4899', '#84CC16', '#F97316', '#6B7280',
  '#14B8A6', '#A855F7', '#FB923C', '#34D399', '#60A5FA',
];

// ── Camembert : dépenses par catégorie ───────────────────
function renderPieChart(canvasId, data) {
  const canvas = document.getElementById(canvasId);
  if (!canvas || !data || !data.labels) return;

  const ctx = canvas.getContext('2d');
  return new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: data.labels,
      datasets: [{
        data:            data.values,
        backgroundColor: data.colors || PALETTE,
        borderColor:     isDark() ? '#1E293B' : '#fff',
        borderWidth:     3,
        hoverOffset:     8,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      cutout: '62%',
      plugins: {
        legend: {
          position: 'right',
          labels: {
            color:   textColor(),
            padding: 16,
            font: { size: 12 },
            usePointStyle: true,
          },
        },
        tooltip: {
          callbacks: {
            label: (ctx) => {
              const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
              const pct   = total ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
              return ` ${ctx.label}: ${formatMoney(ctx.parsed)} (${pct}%)`;
            },
          },
        },
      },
    },
  });
}

// ── Courbe : évolution revenus / dépenses ────────────────
function renderLineChart(canvasId, data) {
  const canvas = document.getElementById(canvasId);
  if (!canvas || !data) return;

  const ctx = canvas.getContext('2d');

  // Gradient dépenses
  const gradDepenses = ctx.createLinearGradient(0, 0, 0, 260);
  gradDepenses.addColorStop(0, 'rgba(239,68,68,.25)');
  gradDepenses.addColorStop(1, 'rgba(239,68,68,.0)');

  // Gradient revenus
  const gradRevenus = ctx.createLinearGradient(0, 0, 0, 260);
  gradRevenus.addColorStop(0, 'rgba(16,185,129,.25)');
  gradRevenus.addColorStop(1, 'rgba(16,185,129,.0)');

  return new Chart(ctx, {
    type: 'line',
    data: {
      labels: data.labels,
      datasets: [
        {
          label:           'Dépenses',
          data:            data.depenses,
          borderColor:     '#EF4444',
          backgroundColor: gradDepenses,
          fill:            true,
          tension:         0.4,
          borderWidth:     2.5,
          pointBackgroundColor: '#EF4444',
          pointRadius:     4,
          pointHoverRadius:6,
        },
        {
          label:           'Revenus',
          data:            data.revenus,
          borderColor:     '#10B981',
          backgroundColor: gradRevenus,
          fill:            true,
          tension:         0.4,
          borderWidth:     2.5,
          pointBackgroundColor: '#10B981',
          pointRadius:     4,
          pointHoverRadius:6,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      interaction: { mode: 'index', intersect: false },
      scales: {
        x: {
          grid:  { color: gridColor() },
          ticks: { color: textColor(), font: { size: 11 } },
        },
        y: {
          grid:  { color: gridColor() },
          ticks: {
            color: textColor(),
            font:  { size: 11 },
            callback: (v) => formatMoney(v),
          },
          beginAtZero: true,
        },
      },
      plugins: {
        legend: {
          labels: { color: textColor(), usePointStyle: true, font: { size: 12 } },
        },
        tooltip: {
          callbacks: {
            label: (ctx) => ` ${ctx.dataset.label}: ${formatMoney(ctx.parsed.y)}`,
          },
        },
      },
    },
  });
}

// ── Histogramme : comparaison mensuelle ──────────────────
function renderBarChart(canvasId, data) {
  const canvas = document.getElementById(canvasId);
  if (!canvas || !data) return;

  const ctx = canvas.getContext('2d');
  return new Chart(ctx, {
    type: 'bar',
    data: {
      labels: data.labels,
      datasets: [
        {
          label:           'Dépenses',
          data:            data.depenses,
          backgroundColor: 'rgba(239,68,68,.8)',
          borderRadius:    6,
          borderSkipped:   false,
        },
        {
          label:           'Revenus',
          data:            data.revenus,
          backgroundColor: 'rgba(16,185,129,.8)',
          borderRadius:    6,
          borderSkipped:   false,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      interaction: { mode: 'index', intersect: false },
      scales: {
        x: {
          grid:  { display: false },
          ticks: { color: textColor(), font: { size: 11 } },
        },
        y: {
          grid:  { color: gridColor() },
          ticks: {
            color: textColor(),
            callback: (v) => formatMoney(v),
          },
          beginAtZero: true,
        },
      },
      plugins: {
        legend: {
          labels: { color: textColor(), usePointStyle: true },
        },
        tooltip: {
          callbacks: {
            label: (ctx) => ` ${ctx.dataset.label}: ${formatMoney(ctx.parsed.y)}`,
          },
        },
      },
    },
  });
}

// ── Gauge : consommation budget ──────────────────────────
function renderGaugeChart(canvasId, pct) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  const clamped = Math.min(pct, 100);
  const color   = pct >= 100 ? '#EF4444' : pct >= 80 ? '#F59E0B' : '#10B981';

  const ctx = canvas.getContext('2d');
  return new Chart(ctx, {
    type: 'doughnut',
    data: {
      datasets: [{
        data:            [clamped, 100 - clamped],
        backgroundColor: [color, isDark() ? '#334155' : '#E2E8F0'],
        borderWidth:     0,
        circumference:   180,
        rotation:        270,
      }],
    },
    options: {
      responsive: true,
      cutout:     '75%',
      plugins: {
        legend:  { display: false },
        tooltip: { enabled: false },
      },
    },
    plugins: [{
      id: 'gaugeText',
      afterDraw(chart) {
        const { ctx: c, chartArea: { top, width, height } } = chart;
        c.save();
        c.textAlign    = 'center';
        c.textBaseline = 'middle';
        c.font         = `bold 20px ${getComputedStyle(document.body).fontFamily}`;
        c.fillStyle    = color;
        c.fillText(pct.toFixed(1) + '%', width / 2, top + height * .75);
        c.restore();
      },
    }],
  });
}

// ── Formattage devise ─────────────────────────────────────
function formatMoney(v) {
  return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(v);
}

// ── Mise à jour des couleurs si le thème change ───────────
document.getElementById('themeToggle')?.addEventListener('click', () => {
  // Chart.js ne se met pas à jour automatiquement → recharge la page
  setTimeout(() => location.reload(), 300);
});

// ── Initialisation depuis les données PHP ─────────────────
document.addEventListener('DOMContentLoaded', () => {
  const d = window.chartData;
  if (!d) return;

  if (d.pie)  renderPieChart('chartPie',  d.pie);
  if (d.line) renderLineChart('chartLine', d.line);
  if (d.bar)  renderBarChart('chartBar',  d.bar);
  if (d.gauge !== undefined) renderGaugeChart('chartGauge', d.gauge);
});
