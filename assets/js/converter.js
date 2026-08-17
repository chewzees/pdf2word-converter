/**
 * PDF2Word — Converter
 * Flow: Upload → Preview → Convert → Download
 */

(() => {
  const state = {
    uploads: [],
    localFiles: new Map(), // uploadId or tempKey → File
    selectedId: null,
    pdfDoc: null,
    pageNum: 1,
    results: [],
    previewReady: false,
    uploadReady: false,
  };

  const els = {};

  function cacheEls() {
    els.dropZone = document.getElementById('dropZone');
    els.fileInput = document.getElementById('fileInput');
    els.browseBtn = document.getElementById('browseBtn');
    els.fileList = document.getElementById('fileList');
    els.uploadProgressWrap = document.getElementById('uploadProgressWrap');
    els.uploadProgress = document.getElementById('uploadProgress');
    els.uploadPercent = document.getElementById('uploadPercent');
    els.uploadStatusText = document.getElementById('uploadStatusText');
    els.convertActions = document.getElementById('convertActions');
    els.convertPanel = document.getElementById('convertPanel');
    els.convertBtn = document.getElementById('convertBtn');
    els.clearBtn = document.getElementById('clearBtn');
    els.previewPanel = document.getElementById('previewPanel');
    els.previewArea = document.getElementById('previewArea');
    els.previewPlaceholder = document.getElementById('previewPlaceholder');
    els.previewSpinner = document.getElementById('previewSpinner');
    els.previewEmptyIcon = document.getElementById('previewEmptyIcon');
    els.previewEmptyText = document.getElementById('previewEmptyText');
    els.previewHint = document.getElementById('previewHint');
    els.pdfCanvas = document.getElementById('pdfCanvas');
    els.previewNav = document.getElementById('previewNav');
    els.pageIndicator = document.getElementById('pageIndicator');
    els.prevPage = document.getElementById('prevPage');
    els.nextPage = document.getElementById('nextPage');
    els.resultsPanel = document.getElementById('resultsPanel');
    els.resultsList = document.getElementById('resultsList');
    els.downloadAllBtn = document.getElementById('downloadAllBtn');
  }

  function init() {
    cacheEls();
    if (!els.dropZone || !els.fileInput) return;

    if (window.pdfjsLib) {
      pdfjsLib.GlobalWorkerOptions.workerSrc =
        'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    }

    bindDropZone();
    bindButtons();
    loadRecentOnHome();
  }

  function bindDropZone() {
    ['dragenter', 'dragover'].forEach((evt) => {
      els.dropZone.addEventListener(evt, (e) => {
        e.preventDefault();
        e.stopPropagation();
        els.dropZone.classList.add('dragover');
      });
    });

    ['dragleave', 'drop'].forEach((evt) => {
      els.dropZone.addEventListener(evt, (e) => {
        e.preventDefault();
        e.stopPropagation();
        els.dropZone.classList.remove('dragover');
      });
    });

    els.dropZone.addEventListener('drop', (e) => {
      const files = [...(e.dataTransfer?.files || [])];
      if (files.length) handleFiles(files);
    });

    els.dropZone.addEventListener('click', (e) => {
      if (e.target.closest('button')) return;
      els.fileInput.click();
    });

    els.browseBtn?.addEventListener('click', (e) => {
      e.stopPropagation();
      els.fileInput.click();
    });

    els.fileInput.addEventListener('change', () => {
      const files = [...els.fileInput.files];
      if (files.length) handleFiles(files);
      els.fileInput.value = '';
    });
  }

  function bindButtons() {
    els.convertBtn?.addEventListener('click', convertAll);
    els.clearBtn?.addEventListener('click', clearAll);
    els.prevPage?.addEventListener('click', () => changePage(-1));
    els.nextPage?.addEventListener('click', () => changePage(1));
    els.downloadAllBtn?.addEventListener('click', downloadAllZip);
  }

  function showPreviewPanel(visible) {
    if (els.previewPanel) els.previewPanel.hidden = !visible;
  }

  function showConvertSection(visible) {
    if (els.convertPanel) els.convertPanel.hidden = !visible;
    if (els.convertActions) els.convertActions.hidden = !visible;
  }

  function updateConvertAvailability() {
    const ready = state.previewReady && state.uploadReady && state.uploads.some((u) => u.status === 'ready');
    if (els.convertBtn) {
      els.convertBtn.disabled = !ready;
      const label = els.convertBtn.querySelector('span') || els.convertBtn;
      if (ready) {
        if (els.convertBtn.querySelector('span')) {
          els.convertBtn.querySelector('span').textContent = 'Convert to Word';
        }
      } else if (!state.previewReady) {
        if (els.convertBtn.querySelector('span')) {
          els.convertBtn.querySelector('span').textContent = 'Waiting for preview…';
        }
      } else if (!state.uploadReady) {
        if (els.convertBtn.querySelector('span')) {
          els.convertBtn.querySelector('span').textContent = 'Uploading…';
        }
      }
    }
    if (els.previewHint) {
      if (ready) {
        els.previewHint.textContent = 'Looks good — convert when you are ready.';
      } else if (!state.previewReady) {
        els.previewHint.textContent = 'Loading preview…';
      } else {
        els.previewHint.textContent = 'Preview ready. Finishing upload…';
      }
    }
  }

  function setPreviewLoading(loading, message = 'Loading preview…') {
    if (!els.previewPlaceholder) return;
    els.previewPlaceholder.hidden = false;
    if (els.pdfCanvas) els.pdfCanvas.hidden = true;
    if (els.previewSpinner) els.previewSpinner.hidden = !loading;
    if (els.previewEmptyIcon) els.previewEmptyIcon.hidden = loading;
    if (els.previewEmptyText) els.previewEmptyText.textContent = message;
  }

  async function handleFiles(files) {
    const { valid, errors } = App.validatePdfFiles(files);
    errors.forEach((msg) => App.toast(msg, 'error'));
    if (!valid.length) return;

    state.previewReady = false;
    state.uploadReady = false;
    showPreviewPanel(true);
    showConvertSection(true);
    updateConvertAvailability();

    // Instant local preview of the first file (before upload finishes)
    await previewLocalFile(valid[0]);

    showUploadProgress(0, 'Uploading…');

    try {
      const res = await App.uploadFiles(valid, (pct) => showUploadProgress(pct));
      const uploaded = res.data?.uploads || [];
      const uploadErrors = res.data?.errors || [];

      uploadErrors.forEach((e) => App.toast(`${e.name}: ${e.message}`, 'error'));

      if (uploaded.length) {
        // Map local files to server upload ids (same order)
        uploaded.forEach((u, i) => {
          if (valid[i]) state.localFiles.set(u.id, valid[i]);
        });

        state.uploads.push(...uploaded);
        state.uploadReady = true;
        renderFileList();
        selectUpload(uploaded[0].id);
        App.toast(`${uploaded.length} file(s) ready — preview below`, 'success');
      } else {
        state.uploadReady = false;
      }
    } catch (err) {
      App.toast(err.message || 'Upload failed', 'error');
      state.uploadReady = false;
    } finally {
      hideUploadProgress();
      updateConvertAvailability();
    }
  }

  async function previewLocalFile(file) {
    if (!window.pdfjsLib || !file) return;
    showPreviewPanel(true);
    setPreviewLoading(true, `Previewing ${file.name}…`);

    try {
      const buffer = await file.arrayBuffer();
      const loadingTask = pdfjsLib.getDocument({ data: buffer });
      state.pdfDoc = await loadingTask.promise;
      state.pageNum = 1;
      state.previewReady = true;

      if (els.previewPlaceholder) els.previewPlaceholder.hidden = true;
      if (els.pdfCanvas) els.pdfCanvas.hidden = false;
      if (els.previewNav) els.previewNav.hidden = false;

      await renderPage(1);
      updateConvertAvailability();
    } catch (err) {
      state.previewReady = false;
      setPreviewLoading(false, 'Could not preview this PDF');
      App.toast('Preview failed — you can still try converting', 'error');
      // Allow convert anyway if upload succeeds
      state.previewReady = true;
      updateConvertAvailability();
    }
  }

  function showUploadProgress(pct, text) {
    if (!els.uploadProgressWrap) return;
    els.uploadProgressWrap.hidden = false;
    if (els.uploadProgress) els.uploadProgress.style.width = `${pct}%`;
    if (els.uploadPercent) els.uploadPercent.textContent = `${pct}%`;
    if (text && els.uploadStatusText) els.uploadStatusText.textContent = text;
  }

  function hideUploadProgress() {
    if (!els.uploadProgressWrap) return;
    setTimeout(() => {
      els.uploadProgressWrap.hidden = true;
      if (els.uploadProgress) els.uploadProgress.style.width = '0%';
    }, 400);
  }

  function renderFileList() {
    if (!els.fileList) return;
    if (!state.uploads.length) {
      els.fileList.innerHTML = '';
      return;
    }

    els.fileList.innerHTML = state.uploads.map((u) => `
      <div class="file-item ${state.selectedId === u.id ? 'selected' : ''}" data-id="${u.id}">
        <div class="file-icon"><i class="bi bi-file-earmark-pdf"></i></div>
        <div class="file-meta">
          <div class="name" title="${App.escapeHtml(u.original_name)}">${App.escapeHtml(u.original_name)}</div>
          <div class="details">${u.filesize_human || App.formatBytes(u.filesize)} · ${u.pages} page${u.pages !== 1 ? 's' : ''}</div>
        </div>
        <span class="file-status ${u.status}">${u.status}</span>
        <button type="button" class="file-remove" data-remove="${u.id}" title="Remove"><i class="bi bi-x-lg"></i></button>
      </div>
    `).join('');

    els.fileList.querySelectorAll('.file-item').forEach((item) => {
      item.addEventListener('click', (e) => {
        if (e.target.closest('[data-remove]')) return;
        selectUpload(parseInt(item.dataset.id, 10));
      });
    });

    els.fileList.querySelectorAll('[data-remove]').forEach((btn) => {
      btn.addEventListener('click', async (e) => {
        e.stopPropagation();
        await removeUpload(parseInt(btn.dataset.remove, 10));
      });
    });
  }

  async function removeUpload(id) {
    try {
      await App.api(`upload/${id}`, { method: 'DELETE' });
    } catch {
      // still remove from UI
    }
    state.uploads = state.uploads.filter((u) => u.id !== id);
    state.localFiles.delete(id);

    if (state.selectedId === id) {
      state.selectedId = null;
      if (state.uploads.length) {
        selectUpload(state.uploads[0].id);
      } else {
        resetPreview();
        showPreviewPanel(false);
        showConvertSection(false);
      }
    }

    state.uploadReady = state.uploads.some((u) => u.status === 'ready');
    renderFileList();
    updateConvertAvailability();
  }

  function clearAll() {
    state.uploads = [];
    state.localFiles.clear();
    state.selectedId = null;
    state.results = [];
    state.previewReady = false;
    state.uploadReady = false;
    renderFileList();
    resetPreview();
    showPreviewPanel(false);
    showConvertSection(false);
    if (els.resultsPanel) els.resultsPanel.hidden = true;
  }

  async function selectUpload(id) {
    state.selectedId = id;
    renderFileList();

    const local = state.localFiles.get(id);
    if (local) {
      await previewLocalFile(local);
      return;
    }

    const upload = state.uploads.find((u) => u.id === id);
    if (upload) await loadServerPreview(upload);
  }

  async function loadServerPreview(upload) {
    if (!window.pdfjsLib || !els.pdfCanvas) return;

    showPreviewPanel(true);
    setPreviewLoading(true, `Previewing ${upload.original_name}…`);

    try {
      const url = upload.preview_url || `${App.API}/upload/${upload.id}/preview`;
      const loadingTask = pdfjsLib.getDocument(url);
      state.pdfDoc = await loadingTask.promise;
      state.pageNum = 1;
      state.previewReady = true;

      if (els.previewPlaceholder) els.previewPlaceholder.hidden = true;
      if (els.pdfCanvas) els.pdfCanvas.hidden = false;
      if (els.previewNav) els.previewNav.hidden = false;

      await renderPage(1);
      updateConvertAvailability();
    } catch (err) {
      setPreviewLoading(false, 'Preview unavailable');
      App.toast('Preview unavailable for this file', 'info');
      state.previewReady = true; // don't permanently block convert
      updateConvertAvailability();
    }
  }

  async function renderPage(num) {
    if (!state.pdfDoc || !els.pdfCanvas) return;
    const page = await state.pdfDoc.getPage(num);
    const base = page.getViewport({ scale: 1 });
    const maxWidth = Math.min(els.previewArea?.clientWidth || 600, 720) - 32;
    const scale = Math.min(1.4, maxWidth / base.width);
    const viewport = page.getViewport({ scale: Math.max(0.8, scale) });

    const canvas = els.pdfCanvas;
    const ctx = canvas.getContext('2d');
    canvas.height = viewport.height;
    canvas.width = viewport.width;
    await page.render({ canvasContext: ctx, viewport }).promise;

    if (els.pageIndicator) {
      els.pageIndicator.textContent = `${num} / ${state.pdfDoc.numPages}`;
    }
  }

  function changePage(delta) {
    if (!state.pdfDoc) return;
    const next = state.pageNum + delta;
    if (next < 1 || next > state.pdfDoc.numPages) return;
    state.pageNum = next;
    renderPage(next);
  }

  function resetPreview() {
    state.pdfDoc = null;
    state.pageNum = 1;
    state.previewReady = false;
    if (els.pdfCanvas) {
      els.pdfCanvas.hidden = true;
      const ctx = els.pdfCanvas.getContext('2d');
      ctx?.clearRect(0, 0, els.pdfCanvas.width, els.pdfCanvas.height);
    }
    if (els.previewPlaceholder) {
      els.previewPlaceholder.hidden = false;
      if (els.previewSpinner) els.previewSpinner.hidden = true;
      if (els.previewEmptyIcon) els.previewEmptyIcon.hidden = false;
      if (els.previewEmptyText) els.previewEmptyText.textContent = 'Select a file to preview';
    }
    if (els.previewNav) els.previewNav.hidden = true;
  }

  async function convertAll() {
    if (!state.previewReady) {
      App.toast('Please wait for the preview first', 'info');
      return;
    }

    const ready = state.uploads.filter((u) => ['ready', 'failed'].includes(u.status));
    if (!ready.length) {
      App.toast('No files ready to convert', 'info');
      return;
    }

    const ids = ready.map((u) => u.id);
    App.showLoading(`Converting ${ids.length} file(s)…`, 15);

    let pct = 15;
    const timer = setInterval(() => {
      pct = Math.min(pct + 7, 90);
      App.updateLoading(null, pct);
    }, 400);

    try {
      ready.forEach((u) => { u.status = 'converting'; });
      renderFileList();

      const res = await App.api('convert', {
        method: 'POST',
        body: { upload_ids: ids },
      });

      clearInterval(timer);
      App.updateLoading('Finishing…', 100);

      const results = res.data?.results || [];
      state.results = results;

      results.forEach((r) => {
        const upload = state.uploads.find((u) => u.id === r.upload_id);
        if (upload) upload.status = r.success ? 'completed' : 'failed';
      });

      renderFileList();
      renderResults(results);

      const ok = results.filter((r) => r.success).length;
      const fail = results.length - ok;
      if (ok) App.toast(`${ok} file(s) converted successfully`, 'success');
      if (fail) App.toast(`${fail} conversion(s) failed`, 'error');
    } catch (err) {
      clearInterval(timer);
      App.toast(err.message || 'Conversion failed', 'error');
      ready.forEach((u) => { u.status = 'failed'; });
      renderFileList();
    } finally {
      setTimeout(() => App.hideLoading(), 400);
    }
  }

  function renderResults(results) {
    if (!els.resultsPanel || !els.resultsList) return;
    els.resultsPanel.hidden = false;

    const successIds = results.filter((r) => r.success).map((r) => r.history_id);
    if (els.downloadAllBtn) {
      els.downloadAllBtn.hidden = successIds.length < 2;
      els.downloadAllBtn.dataset.ids = JSON.stringify(successIds);
    }

    els.resultsList.innerHTML = results.map((r) => {
      const upload = state.uploads.find((u) => u.id === r.upload_id);
      const name = upload?.original_name || `File #${r.upload_id}`;
      if (r.success) {
        return `
          <div class="result-item success">
            <div>
              <div class="fw-semibold">${App.escapeHtml(name.replace(/\.pdf$/i, '.docx'))}</div>
              <div class="small text-muted">${r.pages || '?'} pages · ${r.conversion_time || '?'}s${r.engine ? ' · ' + App.escapeHtml(r.engine) : ''}</div>
            </div>
            <a href="${r.download_url}" class="btn btn-ticket btn-sm" download>
              <i class="bi bi-download"></i> Download
            </a>
          </div>
        `;
      }
      return `
        <div class="result-item error">
          <div>
            <div class="fw-semibold">${App.escapeHtml(name)}</div>
            <div class="small text-muted">${App.escapeHtml(r.error || 'Failed')}</div>
          </div>
        </div>
      `;
    }).join('');

    // Scroll results into view
    els.resultsPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  async function downloadAllZip() {
    const ids = JSON.parse(els.downloadAllBtn?.dataset.ids || '[]');
    if (!ids.length) return;

    App.showLoading('Preparing ZIP…', 40);
    try {
      const res = await fetch(`${App.API}/download/zip`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ history_ids: ids }),
      });
      if (!res.ok) throw new Error('ZIP download failed');
      const blob = await res.blob();
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `converted_${Date.now()}.zip`;
      a.click();
      URL.revokeObjectURL(url);
      App.toast('ZIP download started', 'success');
    } catch (err) {
      App.toast(err.message, 'error');
    } finally {
      App.hideLoading();
    }
  }

  async function loadRecentOnHome() {
    const container = document.getElementById('recentFiles');
    if (!container) return;

    try {
      const res = await App.api('uploads/recent?limit=5');
      const items = res.data || [];
      if (!items.length) return;

      container.innerHTML = items.map((u) => `
        <div class="recent-item">
          <div class="file-icon"><i class="bi bi-file-earmark-pdf"></i></div>
          <div class="file-meta flex-grow-1">
            <div class="name">${App.escapeHtml(u.original_name)}</div>
            <div class="details">${u.filesize_human} · ${u.pages} pages · ${App.formatDate(u.created_at)}</div>
          </div>
          <span class="file-status ${u.status}">${u.status}</span>
        </div>
      `).join('');
    } catch {
      // silent on home
    }
  }

  document.addEventListener('DOMContentLoaded', init);
})();
