<section class="page-header">
  <div class="container">
    <div class="reveal">
      <h1>About</h1>
      <p>PDF2Word — a modern document conversion suite.</p>
    </div>
  </div>
</section>

<section class="about-section">
  <div class="container" style="max-width:800px">
    <div class="panel reveal">
      <div class="about-hero">
        <span class="brand-mark brand-mark-lg"><i class="bi bi-file-earmark-word"></i></span>
        <div>
          <h2>PDF2Word Converter</h2>
          <p class="mb-0 text-muted">Version <?= htmlspecialchars(APP_VERSION) ?></p>
        </div>
      </div>

      <p class="mt-4">
        Convert PDF files into editable Microsoft Word (<code>.docx</code>) documents while preserving
        text, images, tables, headings, and lists as faithfully as possible. Built with a clean MVC
        architecture and a REST API so you can grow into a full document toolkit.
      </p>

      <h3 class="mt-4">Tech Stack</h3>
      <ul class="about-list">
        <li><strong>Frontend:</strong> HTML5, CSS3, Bootstrap 5, JavaScript (ES6)</li>
        <li><strong>Backend:</strong> PHP 8+, REST API</li>
        <li><strong>Database:</strong> MySQL</li>
        <li><strong>Conversion:</strong> LibreOffice (preferred) + PDF Parser / PHPWord fallback</li>
      </ul>

      <h3 class="mt-4">Security</h3>
      <ul class="about-list">
        <li>AES-256 encryption of uploaded files at rest</li>
        <li>File type &amp; size validation (max 100MB)</li>
        <li>Automatic deletion after conversion</li>
        <li>Configurable file expiration timer</li>
      </ul>

      <h3 class="mt-4">Roadmap — Future Features</h3>
      <div class="roadmap-grid">
        <span>Word → PDF</span>
        <span>PDF → Excel</span>
        <span>Excel → PDF</span>
        <span>PDF → PowerPoint</span>
        <span>PDF → JPG</span>
        <span>JPG → PDF</span>
        <span>PDF Merge</span>
        <span>PDF Split</span>
        <span>Compress PDF</span>
        <span>OCR</span>
        <span>Watermark</span>
        <span>Unlock PDF</span>
        <span>Password Protect</span>
        <span>Extract Images</span>
        <span>Extract Text</span>
        <span>Sign PDF</span>
        <span>AI Summarization</span>
        <span>User Auth</span>
      </div>

      <p class="mt-4 mb-0 text-muted small">
        Designed to grow into an all-in-one document suite similar to Smallpdf or iLovePDF.
      </p>
      <p class="mt-3 mb-0">
        New here? Read the <a href="<?= APP_URL ?>/?page=manual">User Manual</a>.
      </p>
    </div>
  </div>
</section>
