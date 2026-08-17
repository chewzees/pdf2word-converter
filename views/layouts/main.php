<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Convert PDF files to editable Microsoft Word documents online. Fast, secure, and free.">
  <title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars(APP_NAME) ?></title>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- App CSS -->
  <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">

  <script>
    // Apply theme before paint to avoid flash — default dark (editorial)
    (function () {
      const saved = localStorage.getItem('theme') || 'dark';
      const theme = saved === 'system'
        ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
        : saved;
      document.documentElement.setAttribute('data-theme', theme);
    })();
    window.APP_URL = <?= json_encode(APP_URL) ?>;
    window.APP_NAME = <?= json_encode(APP_NAME) ?>;
    window.MAX_FILE_SIZE = <?= (int) MAX_FILE_SIZE ?>;
  </script>
</head>
<body>
  <div class="bg-atmosphere" aria-hidden="true">
    <div class="grain"></div>
  </div>

  <!-- Navbar — logo | links | CTA -->
  <nav class="navbar navbar-expand-lg app-nav sticky-top">
    <div class="container nav-shell">
      <a class="navbar-brand" href="<?= APP_URL ?>/">
        <span class="brand-text">PDF<span class="brand-accent">2</span>Word</span>
      </a>

      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav mx-auto">
          <?php
          $nav = [
            'home'      => 'Home',
            'converter' => 'Converter',
            'dashboard' => 'Dashboard',
            'history'   => 'History',
            'manual'    => 'Manual',
            'settings'  => 'Settings',
            'about'     => 'About',
          ];
          foreach ($nav as $slug => $label):
            $active = ($currentPage === $slug) ? 'active' : '';
          ?>
          <li class="nav-item">
            <a class="nav-link <?= $active ?>" href="<?= APP_URL ?>/?page=<?= $slug ?>">
              <?= $label ?>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>

        <div class="nav-actions">
          <button type="button" class="btn btn-theme" id="themeToggle" title="Toggle theme" aria-label="Toggle dark/light mode">
            <i class="bi bi-moon theme-icon-dark"></i>
            <i class="bi bi-sun theme-icon-light"></i>
          </button>
          <a href="<?= APP_URL ?>/?page=converter" class="btn btn-ticket">Convert</a>
        </div>
      </div>
    </div>
  </nav>

  <main class="app-main">
    <?php require $viewFile; ?>
  </main>

  <!-- Footer -->
  <footer class="app-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <span class="brand-text">PDF<span class="brand-accent">2</span>Word</span>
          <p>Convert PDF to editable Word documents — fast, secure, and private.</p>
        </div>
        <div class="footer-cols">
          <div class="footer-col">
            <h4>Pages</h4>
            <a href="<?= APP_URL ?>/?page=converter">Converter</a>
            <a href="<?= APP_URL ?>/?page=dashboard">Dashboard</a>
            <a href="<?= APP_URL ?>/?page=history">History</a>
          </div>
          <div class="footer-col">
            <h4>Help</h4>
            <a href="<?= APP_URL ?>/?page=manual">Manual</a>
            <a href="<?= APP_URL ?>/?page=about">About</a>
            <a href="<?= APP_URL ?>/?page=settings">Settings</a>
          </div>
          <div class="footer-col">
            <h4>Convert</h4>
            <a href="<?= APP_URL ?>/?page=converter">Upload PDF</a>
            <a href="<?= APP_URL ?>/?page=converter">Batch Convert</a>
            <a href="<?= APP_URL ?>/?page=history">Downloads</a>
          </div>
        </div>
      </div>
      <div class="footer-bottom">
        <p class="footer-meta mb-0">&copy; <?= date('Y') ?> PDF2Word · v<?= APP_VERSION ?></p>
      </div>
    </div>
  </footer>

  <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer"></div>

  <div class="loading-overlay" id="loadingOverlay" hidden>
    <div class="loading-card">
      <div class="spinner-ring"></div>
      <p class="loading-text" id="loadingText">Converting…</p>
      <div class="progress load-progress">
        <div class="progress-bar progress-bar-striped progress-bar-animated" id="loadingProgress" style="width: 0%"></div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
  <script src="<?= APP_URL ?>/assets/js/app.js"></script>
  <?php if ($currentPage === 'converter' || $currentPage === 'home'): ?>
  <script src="<?= APP_URL ?>/assets/js/converter.js"></script>
  <?php endif; ?>
  <?php if ($currentPage === 'history'): ?>
  <script src="<?= APP_URL ?>/assets/js/history.js"></script>
  <?php endif; ?>
  <?php if ($currentPage === 'dashboard' || $currentPage === 'home'): ?>
  <script src="<?= APP_URL ?>/assets/js/dashboard.js"></script>
  <?php endif; ?>
  <?php if ($currentPage === 'settings'): ?>
  <script src="<?= APP_URL ?>/assets/js/settings.js"></script>
  <?php endif; ?>
</body>
</html>
