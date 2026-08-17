<!-- Hero + convert -->
<section class="hero-section">
  <div class="container">
    <div class="hero-content reveal">
      <p class="hero-brand">PDF2Word</p>
      <h1 class="hero-title">Feel the Precision of Perfect Conversion.</h1>
      <p class="hero-sub">Drop a PDF, convert, and download a clean <code>.docx</code>.</p>
      <div class="hero-actions">
        <a href="<?= APP_URL ?>/?page=converter" class="btn btn-ticket">Start Converting</a>
        <a href="<?= APP_URL ?>/?page=manual" class="btn btn-ghost-line">User Manual</a>
      </div>
    </div>

    <div class="hero-stage reveal delay-1" id="homeDropZone">
      <div class="hero-stage-label">Convert</div>
      <div class="drop-zone drop-zone-compact" id="dropZone">
        <input type="file" id="fileInput" accept=".pdf,application/pdf" multiple hidden>
        <div class="drop-icon">
          <i class="bi bi-file-earmark-pdf"></i>
        </div>
        <h3>Drop PDF files here</h3>
        <p>Up to 100MB each</p>
        <button type="button" class="btn btn-ticket" id="browseBtn">Browse Files</button>
      </div>

      <div id="uploadProgressWrap" class="mt-3" hidden>
        <div class="d-flex justify-content-between small mb-1">
          <span id="uploadStatusText">Uploading…</span>
          <span id="uploadPercent">0%</span>
        </div>
        <div class="progress">
          <div class="progress-bar" id="uploadProgress" style="width:0%"></div>
        </div>
      </div>

      <div id="fileList" class="file-list mt-3"></div>

      <div class="panel preview-home-panel mt-3 text-start" id="previewPanel" hidden>
        <div class="panel-header">
          <h2>Preview</h2>
          <div class="preview-nav" id="previewNav" hidden>
            <button type="button" class="btn btn-icon" id="prevPage" title="Previous page"><i class="bi bi-chevron-left"></i></button>
            <span id="pageIndicator">1 / 1</span>
            <button type="button" class="btn btn-icon" id="nextPage" title="Next page"><i class="bi bi-chevron-right"></i></button>
          </div>
        </div>
        <p class="preview-hint" id="previewHint">Check your PDF, then convert below.</p>
        <div class="preview-area" id="previewArea">
          <div class="preview-placeholder" id="previewPlaceholder">
            <div class="spinner-ring preview-spinner" hidden id="previewSpinner"></div>
            <i class="bi bi-file-earmark" id="previewEmptyIcon"></i>
            <p id="previewEmptyText">Loading preview…</p>
          </div>
          <canvas id="pdfCanvas" hidden></canvas>
        </div>
      </div>

      <div class="convert-actions mt-3" id="convertActions" hidden>
        <button type="button" class="btn btn-ticket" id="convertBtn" disabled>Convert to Word</button>
        <button type="button" class="btn btn-ghost-line" id="clearBtn">Clear</button>
      </div>

      <div class="panel mt-3 text-start" id="resultsPanel" hidden>
        <div class="panel-header">
          <h2>Results</h2>
          <button type="button" class="btn btn-sm btn-ticket" id="downloadAllBtn" hidden>ZIP</button>
        </div>
        <div id="resultsList" class="results-list"></div>
      </div>
    </div>
  </div>
</section>

<!-- Compact features -->
<section class="features-section">
  <div class="container">
    <div class="features-grid">
      <article class="feature-item reveal">
        <i class="bi bi-type"></i>
        <h3>Text &amp; Headings</h3>
        <p>Structure preserved for editable Word output.</p>
      </article>
      <article class="feature-item reveal delay-1">
        <i class="bi bi-table"></i>
        <h3>Tables &amp; Lists</h3>
        <p>Tabular data and lists carried over cleanly.</p>
      </article>
      <article class="feature-item reveal delay-2">
        <i class="bi bi-shield-lock"></i>
        <h3>Encrypted Uploads</h3>
        <p>Encrypted at rest, auto-deleted by default.</p>
      </article>
    </div>
  </div>
</section>

<!-- Stats -->
<section class="stats-section">
  <div class="container">
    <div class="stats-grid" id="homeStats">
      <div class="stat-item reveal">
        <div class="stat-value" data-stat="total_conversions">—</div>
        <div class="stat-label">Total</div>
      </div>
      <div class="stat-item reveal delay-1">
        <div class="stat-value" data-stat="todays_conversions">—</div>
        <div class="stat-label">Today</div>
      </div>
      <div class="stat-item reveal delay-2">
        <div class="stat-value" data-stat="files_converted">—</div>
        <div class="stat-label">Files</div>
      </div>
      <div class="stat-item reveal delay-3">
        <div class="stat-value" data-stat="average_conversion_time">—</div>
        <div class="stat-label">Avg. sec</div>
      </div>
    </div>
  </div>
</section>

<!-- Recent -->
<section class="recent-section">
  <div class="container">
    <div class="section-header d-flex flex-wrap justify-content-between align-items-end gap-3 reveal">
      <div>
        <h2>Recent Files</h2>
      </div>
      <a href="<?= APP_URL ?>/?page=history" class="link-more">View all <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="recent-list" id="recentFiles">
      <div class="empty-state">
        <p>No recent files yet.</p>
      </div>
    </div>
  </div>
</section>
