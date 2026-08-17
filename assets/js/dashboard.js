/**
 * PDF2Word — Dashboard stats
 */

(() => {
  async function loadDashboard() {
    try {
      const res = await App.api('dashboard');
      const data = res.data || {};

      document.querySelectorAll('[data-stat]').forEach((el) => {
        const key = el.dataset.stat;
        let val = data[key];
        if (key === 'average_conversion_time' && typeof val === 'number') {
          val = val.toFixed(2);
        }
        el.textContent = val ?? '0';
      });

      // Queue
      const queue = data.queue || {};
      document.querySelectorAll('[data-q]').forEach((el) => {
        el.textContent = queue[el.dataset.q] ?? 0;
      });

      // System info
      document.querySelectorAll('[data-info]').forEach((el) => {
        const key = el.dataset.info;
        let val = data[key];
        if (key === 'max_file_size_mb') val = `${val} MB`;
        if (key === 'expiration_hours') val = `${val} hours`;
        el.textContent = val ?? '—';
      });
    } catch {
      // Dashboard may be on home — fail silently if DB not set up yet
    }

    loadDashRecent();
  }

  async function loadDashRecent() {
    const container = document.getElementById('dashRecent');
    if (!container) return;

    try {
      const res = await App.api('history?limit=8');
      const items = res.data?.items || [];

      if (!items.length) {
        container.innerHTML = `
          <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <p>No conversions yet.</p>
          </div>`;
        return;
      }

      container.innerHTML = items.map((item) => `
        <div class="recent-item">
          <div class="file-icon"><i class="bi bi-file-earmark-word"></i></div>
          <div class="file-meta flex-grow-1">
            <div class="name">${App.escapeHtml(item.original_name)}</div>
            <div class="details">${item.pages} pages · ${item.conversion_time}s · ${App.formatDate(item.created_at)}</div>
          </div>
          ${item.available
            ? `<a href="${item.download_url}" class="btn btn-ticket btn-sm"><i class="bi bi-download"></i></a>`
            : `<span class="file-status failed">expired</span>`
          }
        </div>
      `).join('');
    } catch {
      container.innerHTML = `<div class="empty-state"><p>Unable to load history. Check database connection.</p></div>`;
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('dashStats') || document.getElementById('homeStats')) {
      loadDashboard();
    }
  });
})();
