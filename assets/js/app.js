/**
 * PDF2Word — Core App Utilities
 */

const App = (() => {
  const API = `${window.APP_URL}/api`;

  /* ---------- Theme ---------- */
  function getStoredTheme() {
    return localStorage.getItem('theme') || 'dark';
  }

  function resolveTheme(theme) {
    if (theme === 'system') {
      return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    return theme;
  }

  function applyTheme(theme) {
    const resolved = resolveTheme(theme);
    document.documentElement.setAttribute('data-theme', resolved);
    localStorage.setItem('theme', theme);
  }

  function toggleTheme() {
    const current = document.documentElement.getAttribute('data-theme');
    applyTheme(current === 'dark' ? 'light' : 'dark');
  }

  /* ---------- Toasts ---------- */
  function toast(message, type = 'info', delay = 4000) {
    const notifications = localStorage.getItem('notifications');
    if (notifications === '0') return;

    const container = document.getElementById('toastContainer');
    if (!container) return;

    const id = `toast_${Date.now()}`;
    const icons = {
      success: 'bi-check-circle-fill',
      error: 'bi-exclamation-triangle-fill',
      info: 'bi-info-circle-fill',
    };

    const el = document.createElement('div');
    el.className = `toast toast-${type} align-items-center show`;
    el.id = id;
    el.setAttribute('role', 'alert');
    el.innerHTML = `
      <div class="d-flex">
        <div class="toast-body d-flex align-items-center gap-2">
          <i class="bi ${icons[type] || icons.info}"></i>
          <span>${escapeHtml(message)}</span>
        </div>
        <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    `;
    container.appendChild(el);

    const bsToast = new bootstrap.Toast(el, { delay });
    bsToast.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
  }

  /* ---------- Loading ---------- */
  function showLoading(text = 'Converting…', progress = 0) {
    const overlay = document.getElementById('loadingOverlay');
    const label = document.getElementById('loadingText');
    const bar = document.getElementById('loadingProgress');
    if (label) label.textContent = text;
    if (bar) bar.style.width = `${progress}%`;
    if (overlay) overlay.hidden = false;
  }

  function updateLoading(text, progress) {
    const label = document.getElementById('loadingText');
    const bar = document.getElementById('loadingProgress');
    if (text && label) label.textContent = text;
    if (typeof progress === 'number' && bar) bar.style.width = `${progress}%`;
  }

  function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) overlay.hidden = true;
  }

  /* ---------- API ---------- */
  async function api(path, options = {}) {
    const opts = { ...options };
    opts.headers = opts.headers || {};

    if (opts.body && !(opts.body instanceof FormData)) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(opts.body);
    }

    const res = await fetch(`${API}/${path.replace(/^\//, '')}`, opts);
    const contentType = res.headers.get('content-type') || '';

    if (contentType.includes('application/json')) {
      const data = await res.json();
      if (!res.ok || data.success === false) {
        const err = new Error(data.message || 'Request failed');
        err.status = res.status;
        err.data = data;
        throw err;
      }
      return data;
    }

    if (!res.ok) {
      throw new Error(`HTTP ${res.status}`);
    }
    return res;
  }

  async function uploadFiles(files, onProgress) {
    const form = new FormData();
    for (const file of files) {
      form.append('files[]', file);
    }

    return new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      xhr.open('POST', `${API}/upload`);

      xhr.upload.addEventListener('progress', (e) => {
        if (e.lengthComputable && typeof onProgress === 'function') {
          onProgress(Math.round((e.loaded / e.total) * 100));
        }
      });

      xhr.addEventListener('load', () => {
        try {
          const data = JSON.parse(xhr.responseText);
          if (xhr.status >= 200 && xhr.status < 300 && data.success !== false) {
            resolve(data);
          } else {
            reject(new Error(data.message || 'Upload failed'));
          }
        } catch {
          reject(new Error('Invalid server response'));
        }
      });

      xhr.addEventListener('error', () => reject(new Error('Network error during upload')));
      xhr.send(form);
    });
  }

  /* ---------- Helpers ---------- */
  function escapeHtml(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
  }

  function formatBytes(bytes) {
    if (bytes === 0) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return `${(bytes / Math.pow(1024, i)).toFixed(i ? 1 : 0)} ${units[i]}`;
  }

  function formatDate(dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr.replace(' ', 'T') + 'Z');
    if (Number.isNaN(d.getTime())) return dateStr;
    return d.toLocaleString(undefined, {
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  function validatePdfFiles(fileList) {
    const max = window.MAX_FILE_SIZE || 100 * 1024 * 1024;
    const valid = [];
    const errors = [];

    for (const file of fileList) {
      const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
      if (!isPdf) {
        errors.push(`${file.name}: only PDF files are allowed`);
        continue;
      }
      if (file.size > max) {
        errors.push(`${file.name}: exceeds 100MB limit`);
        continue;
      }
      if (file.size === 0) {
        errors.push(`${file.name}: file is empty`);
        continue;
      }
      valid.push(file);
    }
    return { valid, errors };
  }

  /* ---------- Init ---------- */
  function init() {
    applyTheme(getStoredTheme());

    const themeBtn = document.getElementById('themeToggle');
    if (themeBtn) {
      themeBtn.addEventListener('click', toggleTheme);
    }

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
      if (getStoredTheme() === 'system') applyTheme('system');
    });
  }

  document.addEventListener('DOMContentLoaded', init);

  return {
    api,
    uploadFiles,
    toast,
    showLoading,
    updateLoading,
    hideLoading,
    applyTheme,
    getStoredTheme,
    escapeHtml,
    formatBytes,
    formatDate,
    validatePdfFiles,
    API,
  };
})();
