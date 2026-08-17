<section class="page-header">
  <div class="container">
    <div class="reveal">
      <h1>Converter</h1>
      <p>Upload a PDF, preview it, then convert to Word.</p>
    </div>
  </div>
</section>

<section class="converter-section">
  <div class="container converter-wrap">
    <!-- Step 1: Upload -->
    <div class="panel reveal">
      <div class="panel-header">
        <h2><i class="bi bi-cloud-upload"></i> 1. Upload</h2>
        <span class="badge-soft">Max 100MB · PDF only</span>
      </div>

      <div class="drop-zone" id="dropZone">
        <input type="file" id="fileInput" accept=".pdf,application/pdf" multiple hidden>
        <div class="drop-icon pulse">
          <i class="bi bi-file-earmark-pdf"></i>
        </div>
        <h3>Drop your PDF here</h3>
        <p>or browse — multiple files ok, up to 100MB each</p>
        <button type="button" class="btn btn-ticket" id="browseBtn">Browse Files</button>
      </div>

      <div id="uploadProgressWrap" class="mt-3" hidden>
        <div class="d-flex justify-content-between small mb-1">
          <span id="uploadStatusText">Uploading…</span>
          <span id="uploadPercent">0%</span>
        </div>
        <div class="progress">
          <div class="progress-bar" id="uploadProgress" role="progressbar" style="width:0%"></div>
        </div>
      </div>

      <div id="fileList" class="file-list mt-3"></div>
    </div>

    <!-- Step 2: Preview (shown after files are chosen) -->
    <div class="panel mt-4 reveal delay-1" id="previewPanel" hidden>
      <div class="panel-header">
        <h2><i class="bi bi-eye"></i> 2. Preview</h2>
        <div class="preview-nav" id="previewNav" hidden>
          <button type="button" class="btn btn-icon" id="prevPage" title="Previous page"><i class="bi bi-chevron-left"></i></button>
          <span id="pageIndicator">1 / 1</span>
          <button type="button" class="btn btn-icon" id="nextPage" title="Next page"><i class="bi bi-chevron-right"></i></button>
        </div>
      </div>

      <p class="preview-hint" id="previewHint">Review your PDF before converting.</p>

      <div class="preview-area" id="previewArea">
        <div class="preview-placeholder" id="previewPlaceholder">
          <div class="spinner-ring preview-spinner" hidden id="previewSpinner"></div>
          <i class="bi bi-file-earmark" id="previewEmptyIcon"></i>
          <p id="previewEmptyText">Select a file to preview</p>
        </div>
        <canvas id="pdfCanvas" hidden></canvas>
      </div>
    </div>

    <!-- Step 3: Convert (only after preview is ready) -->
    <div class="panel mt-4 reveal delay-2" id="convertPanel" hidden>
      <div class="panel-header">
        <h2><i class="bi bi-arrow-repeat"></i> 3. Convert</h2>
      </div>
      <p class="preview-hint">Looks good? Convert to an editable Word document.</p>
      <div class="convert-actions" id="convertActions">
        <button type="button" class="btn btn-ticket btn-ticket-lg" id="convertBtn" disabled>
          <span>Convert to Word</span>
        </button>
        <button type="button" class="btn btn-ghost-line" id="clearBtn">Clear All</button>
      </div>
    </div>

    <!-- Results -->
    <div class="panel mt-4 reveal" id="resultsPanel" hidden>
      <div class="panel-header">
        <h2><i class="bi bi-check2-circle"></i> Results</h2>
        <button type="button" class="btn btn-sm btn-ticket" id="downloadAllBtn" hidden>Download All (ZIP)</button>
      </div>
      <div id="resultsList" class="results-list"></div>
    </div>
  </div>
</section>
