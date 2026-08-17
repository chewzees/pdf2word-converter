<section class="page-header">
  <div class="container">
    <div class="reveal">
      <h1>User Manual</h1>
      <p>A simple guide to converting PDF files into editable Word documents.</p>
    </div>
  </div>
</section>

<section class="manual-section">
  <div class="container">
    <!-- Quick start -->
    <div class="panel manual-panel reveal">
      <h2 class="manual-title"><i class="bi bi-lightning-charge"></i> Quick Start</h2>
      <ol class="manual-steps">
        <li>
          <strong>Upload</strong>
          <span>Go to <a href="<?= APP_URL ?>/?page=converter">Converter</a> (or use the Home drop zone). Drag &amp; drop a PDF, or click <em>Browse Files</em>.</span>
        </li>
        <li>
          <strong>Preview</strong>
          <span>Your PDF appears in the Preview panel. Use the arrows to flip pages and check the file before converting.</span>
        </li>
        <li>
          <strong>Convert</strong>
          <span>When the preview looks right, click <em>Convert to Word</em>. Wait for the progress spinner to finish.</span>
        </li>
        <li>
          <strong>Download</strong>
          <span>Download your <code>.docx</code> file. If you converted several files, use <em>Download All (ZIP)</em>.</span>
        </li>
      </ol>
      <div class="text-center mt-3">
        <a href="<?= APP_URL ?>/?page=converter" class="btn btn-ticket">
          <i class="bi bi-arrow-left-right"></i> Open Converter
        </a>
      </div>
    </div>

    <!-- Pages guide -->
    <div class="panel manual-panel mt-4 reveal delay-1">
      <h2 class="manual-title"><i class="bi bi-layout-text-window"></i> Pages Overview</h2>
      <div class="manual-grid">
        <article>
          <h3><i class="bi bi-house"></i> Home</h3>
          <p>Overview of the app, quick upload + preview, and recent activity stats.</p>
        </article>
        <article>
          <h3><i class="bi bi-arrow-left-right"></i> Converter</h3>
          <p>Main workspace: upload PDFs, preview pages, convert, and download Word files.</p>
        </article>
        <article>
          <h3><i class="bi bi-speedometer2"></i> Dashboard</h3>
          <p>See total conversions, today’s count, average time, and queue status.</p>
        </article>
        <article>
          <h3><i class="bi bi-clock-history"></i> History</h3>
          <p>Search past conversions, download again, ZIP selected files, or delete history.</p>
        </article>
        <article>
          <h3><i class="bi bi-gear"></i> Settings</h3>
          <p>Switch light/dark theme, toggle notifications, and review privacy options.</p>
        </article>
        <article>
          <h3><i class="bi bi-info-circle"></i> About</h3>
          <p>App version, tech stack, security notes, and future feature roadmap.</p>
        </article>
      </div>
    </div>

    <!-- Rules & limits -->
    <div class="panel manual-panel mt-4 reveal delay-2">
      <h2 class="manual-title"><i class="bi bi-shield-check"></i> File Rules</h2>
      <ul class="manual-list">
        <li><strong>Format:</strong> PDF only (<code>.pdf</code>)</li>
        <li><strong>Size limit:</strong> 100MB per file</li>
        <li><strong>Batch:</strong> Upload multiple PDFs at once</li>
        <li><strong>Security:</strong> Files are encrypted while stored on the server</li>
        <li><strong>Auto-delete:</strong> Uploaded PDFs are removed after successful conversion (by default)</li>
        <li><strong>Expiration:</strong> Remaining files expire after about 24 hours</li>
      </ul>
    </div>

    <!-- Tips -->
    <div class="panel manual-panel mt-4 reveal">
      <h2 class="manual-title"><i class="bi bi-lightbulb"></i> Tips for Best Results</h2>
      <ul class="manual-list">
        <li>Text-based PDFs convert best. The smart engine rebuilds headings, lists, tables, and paragraphs automatically.</li>
        <li>Always <strong>preview first</strong> so you convert the correct document.</li>
        <li>Click a file in the list to switch which PDF is shown in Preview.</li>
        <li>Use History search to find an old conversion by filename.</li>
        <li>On mobile, use <em>Browse Files</em> if drag &amp; drop is unavailable.</li>
        <li>Toggle dark/light mode from the moon/sun button in the menu.</li>
      </ul>
    </div>

    <!-- FAQ -->
    <div class="panel manual-panel mt-4 reveal delay-1">
      <h2 class="manual-title"><i class="bi bi-question-circle"></i> FAQ</h2>

      <div class="manual-faq">
        <details open>
          <summary>Why is Convert disabled?</summary>
          <p>The button unlocks after your PDF preview is ready and the upload finishes. Wait a moment, then try again.</p>
        </details>
        <details>
          <summary>Can I convert more than one PDF?</summary>
          <p>Yes. Select multiple files when browsing, or drop several at once. Convert them together and optionally download as a ZIP.</p>
        </details>
        <details>
          <summary>Where do converted files go?</summary>
          <p>They appear in the Results section and in <a href="<?= APP_URL ?>/?page=history">History</a>, where you can download them again while they are still available.</p>
        </details>
        <details>
          <summary>Is my document private?</summary>
          <p>Uploads are encrypted on the server and are auto-deleted after conversion by default. Still avoid uploading highly sensitive documents unless you trust the server environment.</p>
        </details>
        <details>
          <summary>Preview failed — can I still convert?</summary>
          <p>Yes. You can still convert if the upload succeeded. Open Converter and try again, or pick the file from the list.</p>
        </details>
        <details>
          <summary>How do I delete history?</summary>
          <p>Open History, click the trash icon on a row, or use <em>Clear All</em> to remove everything.</p>
        </details>
      </div>
    </div>

    <!-- Troubleshooting -->
    <div class="panel manual-panel mt-4 reveal delay-2">
      <h2 class="manual-title"><i class="bi bi-tools"></i> Troubleshooting</h2>
      <div class="manual-table-wrap">
        <table class="manual-table">
          <thead>
            <tr>
              <th>Problem</th>
              <th>What to try</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Upload rejected</td>
              <td>Check the file is a PDF under 100MB.</td>
            </tr>
            <tr>
              <td>Conversion failed</td>
              <td>Try again, or use a text-based PDF. Install LibreOffice on the server for better results.</td>
            </tr>
            <tr>
              <td>Download missing</td>
              <td>The file may have expired. Convert it again from Converter.</td>
            </tr>
            <tr>
              <td>Page looks wrong</td>
              <td>Hard refresh with <kbd>Ctrl</kbd> + <kbd>F5</kbd>, or clear the browser cache.</td>
            </tr>
            <tr>
              <td>Dashboard empty / errors</td>
              <td>Make sure Apache and MySQL are running in XAMPP, and the database was installed.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="text-center mt-4 mb-2 reveal">
      <a href="<?= APP_URL ?>/?page=converter" class="btn btn-ticket btn-ticket-lg">
        <i class="bi bi-cloud-arrow-up"></i> Start Converting
      </a>
      <a href="<?= APP_URL ?>/?page=about" class="btn btn-ghost-line btn-lg ms-2">About the app</a>
    </div>
  </div>
</section>
