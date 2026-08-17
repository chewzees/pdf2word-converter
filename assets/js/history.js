/**
 * PDF2Word — History page
 */

(() => {
  let items = [];
  let searchTimer = null;

  async function loadHistory(search = '') {
    const body = document.getElementById('historyBody');
    if (!body) return;

    body.innerHTML = `<tr><td colspan="7" class="text-center py-5 text-muted">Loading…</td></tr>`;

    try {
      const qs = new URLSearchParams({ limit: '50' });
      if (search) qs.set('search', search);
      const res = await App.api(`history?${qs}`);
      items = res.data?.items || [];
      render(items);
    } catch (err) {
      body.innerHTML = `<tr><td colspan="7" class="text-center py-5 text-danger">${App.escapeHtml(err.message)}</td></tr>`;
    }
  }

  function render(list) {
    const body = document.getElementById('historyBody');
    if (!body) return;

    if (!list.length) {
      body.innerHTML = `
        <tr>
          <td colspan="7">
            <div class="empty-state">
              <i class="bi bi-inbox"></i>
              <p>No conversion history yet.</p>
            </div>
          </td>
        </tr>`;
      updateZipBtn();
      return;
    }

    body.innerHTML = list.map((item) => `
      <tr data-id="${item.id}">
        <td>
          <input type="checkbox" class="row-check" value="${item.id}" ${item.available ? '' : 'disabled'}>
        </td>
        <td>
          <div class="fw-semibold">${App.escapeHtml(item.original_name)}</div>
          <div class="small text-muted">${App.formatBytes(item.filesize)}</div>
        </td>
        <td>${item.pages}</td>
        <td>${item.conversion_time}s</td>
        <td>${App.formatDate(item.created_at)}</td>
        <td><span class="status-pill ${item.status}">${item.status}</span></td>
        <td>
          <div class="d-flex gap-1">
            ${item.available
              ? `<a href="${item.download_url}" class="btn btn-ticket btn-sm" title="Download"><i class="bi bi-download"></i></a>`
              : `<button class="btn btn-ghost-line btn-sm" disabled title="Expired"><i class="bi bi-slash-circle"></i></button>`
            }
            <button type="button" class="btn btn-danger-soft btn-sm btn-delete" data-id="${item.id}" title="Delete">
              <i class="bi bi-trash"></i>
            </button>
          </div>
        </td>
      </tr>
    `).join('');

    body.querySelectorAll('.btn-delete').forEach((btn) => {
      btn.addEventListener('click', () => deleteItem(parseInt(btn.dataset.id, 10)));
    });

    body.querySelectorAll('.row-check').forEach((cb) => {
      cb.addEventListener('change', updateZipBtn);
    });

    updateZipBtn();
  }

  function updateZipBtn() {
    const btn = document.getElementById('zipSelectedBtn');
    const selectAll = document.getElementById('selectAll');
    const checked = document.querySelectorAll('.row-check:checked');
    if (btn) btn.disabled = checked.length === 0;
    if (selectAll) {
      const all = document.querySelectorAll('.row-check:not(:disabled)');
      selectAll.checked = all.length > 0 && checked.length === all.length;
    }
  }

  async function deleteItem(id) {
    if (!confirm('Delete this history item and its Word file?')) return;
    try {
      await App.api(`history/${id}`, { method: 'DELETE' });
      App.toast('Deleted', 'success');
      loadHistory(document.getElementById('historySearch')?.value || '');
    } catch (err) {
      App.toast(err.message, 'error');
    }
  }

  async function clearAll() {
    if (!confirm('Clear ALL conversion history and delete converted files?')) return;
    try {
      await App.api('history', { method: 'DELETE' });
      App.toast('History cleared', 'success');
      loadHistory();
    } catch (err) {
      App.toast(err.message, 'error');
    }
  }

  async function zipSelected() {
    const ids = [...document.querySelectorAll('.row-check:checked')].map((cb) => parseInt(cb.value, 10));
    if (!ids.length) return;

    App.showLoading('Creating ZIP…', 50);
    try {
      const res = await fetch(`${App.API}/download/zip`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ history_ids: ids }),
      });
      if (!res.ok) {
        const err = await res.json().catch(() => ({}));
        throw new Error(err.message || 'ZIP failed');
      }
      const blob = await res.blob();
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `history_${Date.now()}.zip`;
      a.click();
      URL.revokeObjectURL(url);
      App.toast('ZIP ready', 'success');
    } catch (err) {
      App.toast(err.message, 'error');
    } finally {
      App.hideLoading();
    }
  }

  function init() {
    if (!document.getElementById('historyBody')) return;

    document.getElementById('historySearch')?.addEventListener('input', (e) => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => loadHistory(e.target.value.trim()), 300);
    });

    document.getElementById('refreshHistoryBtn')?.addEventListener('click', () => {
      loadHistory(document.getElementById('historySearch')?.value || '');
    });

    document.getElementById('clearHistoryBtn')?.addEventListener('click', clearAll);
    document.getElementById('zipSelectedBtn')?.addEventListener('click', zipSelected);

    document.getElementById('selectAll')?.addEventListener('change', (e) => {
      document.querySelectorAll('.row-check:not(:disabled)').forEach((cb) => {
        cb.checked = e.target.checked;
      });
      updateZipBtn();
    });

    loadHistory();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
