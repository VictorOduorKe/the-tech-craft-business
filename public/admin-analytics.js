/**
 * TheTechCraft Administration Analytics & Charting Module
 * Native Chart.js integration with brand styling, responsive resizing, and dynamic filter updates.
 */
(function () {
  'use strict';

  const BRAND = {
    navy: '#141a70',
    navyLight: '#202d49',
    orange: '#e97926',
    orangeLight: '#ffedd5',
    green: '#10b981',
    greenLight: '#d1fae5',
    red: '#ef4444',
    redLight: '#fee2e2',
    blue: '#3b82f6',
    blueLight: '#dbeafe',
    purple: '#8b5cf6',
    amber: '#f59e0b',
    slate: '#64748b',
    grayBg: '#f8fafc',
    gridLines: '#e2e8f0',
  };

  const chartInstances = {};

  function initChart(canvasId, config) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return null;

    if (chartInstances[canvasId]) {
      chartInstances[canvasId].destroy();
    }

    if (typeof Chart === 'undefined') {
      console.warn('Chart.js library is not loaded');
      return null;
    }

    // Default global Chart.js styling
    Chart.defaults.font.family = '"Manrope", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#475569';

    try {
      chartInstances[canvasId] = new Chart(canvas, config);
      return chartInstances[canvasId];
    } catch (e) {
      console.error('Failed to initialize chart on #' + canvasId, e);
      return null;
    }
  }

  window.TheTechCraftAnalytics = {
    instances: chartInstances,

    renderLineChart: function (canvasId, labels, datasets, options = {}) {
      return initChart(canvasId, {
        type: 'line',
        data: {
          labels: labels,
          datasets: datasets.map(function (ds) {
            return Object.assign({
              tension: 0.35,
              borderWidth: 2.5,
              pointRadius: labels.length > 30 ? 0 : 3.5,
              pointHoverRadius: 6,
              fill: true,
            }, ds);
          }),
        },
        options: Object.assign({
          responsive: true,
          maintainAspectRatio: false,
          interaction: {
            mode: 'index',
            intersect: false,
          },
          plugins: {
            legend: {
              display: datasets.length > 1,
              position: 'top',
              labels: {
                boxWidth: 12,
                usePointStyle: true,
              },
            },
            tooltip: {
              backgroundColor: '#0f172a',
              padding: 10,
              cornerRadius: 8,
            },
          },
          scales: {
            x: {
              grid: {
                display: false,
              },
              ticks: {
                maxRotation: 0,
                autoSkip: true,
                maxTicksLimit: 10,
              },
            },
            y: {
              beginAtZero: true,
              grid: {
                color: BRAND.gridLines,
              },
              ticks: {
                precision: 0,
              },
            },
          },
        }, options),
      });
    },

    renderBarChart: function (canvasId, labels, datasets, options = {}) {
      return initChart(canvasId, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: datasets.map(function (ds) {
            return Object.assign({
              borderRadius: 6,
              borderSkipped: false,
              maxBarThickness: 36,
            }, ds);
          }),
        },
        options: Object.assign({
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: datasets.length > 1,
              position: 'top',
              labels: {
                boxWidth: 12,
              },
            },
            tooltip: {
              backgroundColor: '#0f172a',
              padding: 10,
              cornerRadius: 8,
            },
          },
          scales: {
            x: {
              grid: {
                display: false,
              },
              ticks: {
                autoSkip: false,
                maxRotation: 45,
              },
            },
            y: {
              beginAtZero: true,
              grid: {
                color: BRAND.gridLines,
              },
              ticks: {
                precision: 0,
              },
            },
          },
        }, options),
      });
    },

    renderPieChart: function (canvasId, labels, data, colors, options = {}) {
      const hasData = data && data.some(v => v > 0);
      const displayData = hasData ? data : [1];
      const displayColors = hasData ? colors : ['#e2e8f0'];
      const displayLabels = hasData ? labels : ['No activity data'];

      return initChart(canvasId, {
        type: 'doughnut',
        data: {
          labels: displayLabels,
          datasets: [{
            data: displayData,
            backgroundColor: displayColors,
            borderWidth: 2,
            borderColor: '#ffffff',
            hoverOffset: hasData ? 6 : 0,
          }],
        },
        options: Object.assign({
          responsive: true,
          maintainAspectRatio: false,
          cutout: '68%',
          plugins: {
            legend: {
              position: 'bottom',
              labels: {
                boxWidth: 12,
                padding: 12,
                usePointStyle: true,
              },
            },
            tooltip: {
              enabled: hasData,
              backgroundColor: '#0f172a',
              padding: 10,
              cornerRadius: 8,
            },
          },
        }, options),
      });
    },

    initActivityDetailModal: function () {
      const modal = document.getElementById('activity-detail-modal');
      const closeBtn = document.getElementById('close-activity-modal');
      const modalBody = document.getElementById('activity-modal-content');
      if (!modal) return;

      document.querySelectorAll('.view-activity-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const activityId = btn.getAttribute('data-activity-id');
          if (!activityId) return;

          modalBody.innerHTML = '<div style="text-align: center; padding: 2rem;"><p>Loading activity telemetry...</p></div>';
          modal.style.display = 'flex';

          fetch('/admin/monitoring/user-activities/' + activityId, {
            headers: {
              'Accept': 'application/json',
              'X-Requested-With': 'XMLHttpRequest',
            },
          })
            .then(function (res) { return res.json(); })
            .then(function (data) {
              const metaFormatted = data.metadata ? JSON.stringify(data.metadata, null, 2) : 'No metadata attached.';
              modalBody.innerHTML = `
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
                  <div>
                    <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Event Type</span>
                    <p style="margin: 0.2rem 0; font-weight: 700; color: #1e293b;">${data.event_type || 'N/A'}</p>
                  </div>
                  <div>
                    <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Module</span>
                    <p style="margin: 0.2rem 0; font-weight: 700; color: #1e293b;">${data.module || 'N/A'}</p>
                  </div>
                  <div>
                    <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Status</span>
                    <p style="margin: 0.2rem 0; font-weight: 700; color: ${data.status === 'success' ? '#10b981' : '#ef4444'};">${data.status ? data.status.toUpperCase() : 'N/A'}</p>
                  </div>
                  <div>
                    <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Timestamp</span>
                    <p style="margin: 0.2rem 0; font-size: 0.88rem; color: #1e293b;">${data.formatted_date || data.created_at || 'N/A'}</p>
                  </div>
                  <div style="grid-column: span 2;">
                    <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">User Operator</span>
                    <p style="margin: 0.2rem 0; font-weight: 600; color: #1e293b;">${data.user ? data.user.name + ' (' + data.user.email + ') - ' + (data.user.role || 'User') : 'System / Automated'}</p>
                  </div>
                  <div style="grid-column: span 2;">
                    <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Description</span>
                    <p style="margin: 0.2rem 0; font-size: 0.92rem; color: #334155;">${data.description || 'N/A'}</p>
                  </div>
                  <div>
                    <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">IP Address</span>
                    <p style="margin: 0.2rem 0; font-family: monospace; font-size: 0.85rem; color: #475569;">${data.ip_address || 'Internal'}</p>
                  </div>
                  <div>
                    <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700;">Correlation ID</span>
                    <p style="margin: 0.2rem 0; font-family: monospace; font-size: 0.8rem; color: #475569; word-break: break-all;">${data.correlation_id || 'N/A'}</p>
                  </div>
                </div>

                <div style="margin-top: 1rem;">
                  <span style="font-size: 0.75rem; text-transform: uppercase; color: #64748b; font-weight: 700; display: block; margin-bottom: 0.35rem;">Operation Metadata (Sanitized)</span>
                  <pre style="background: #0f172a; color: #f8fafc; padding: 1rem; border-radius: 8px; font-size: 0.82rem; overflow-x: auto; max-height: 240px; margin: 0;">${metaFormatted}</pre>
                </div>
              `;
            })
            .catch(function (err) {
              modalBody.innerHTML = '<div style="color: #ef4444; padding: 1.5rem;"><p>Failed to load activity details. Please try again.</p></div>';
            });
        });
      });

      if (closeBtn) {
        closeBtn.addEventListener('click', function () {
          modal.style.display = 'none';
        });
      }

      modal.addEventListener('click', function (e) {
        if (e.target === modal) {
          modal.style.display = 'none';
        }
      });
    },
  };
})();
