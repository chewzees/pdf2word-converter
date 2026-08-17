<section class="page-header">
  <div class="container">
    <div class="reveal">
      <h1>Dashboard</h1>
      <p>Conversion activity at a glance.</p>
    </div>
  </div>
</section>

<section class="dashboard-section">
  <div class="container">
    <div class="stats-grid mb-4" id="dashStats">
      <div class="stat-card reveal">
        <div class="stat-icon"><i class="bi bi-arrow-repeat"></i></div>
        <div>
          <div class="stat-value" data-stat="total_conversions">—</div>
          <div class="stat-label">Total Conversions</div>
        </div>
      </div>
      <div class="stat-card reveal delay-1">
        <div class="stat-icon accent"><i class="bi bi-calendar-day"></i></div>
        <div>
          <div class="stat-value" data-stat="todays_conversions">—</div>
          <div class="stat-label">Today's Conversions</div>
        </div>
      </div>
      <div class="stat-card reveal delay-2">
        <div class="stat-icon success"><i class="bi bi-file-earmark-check"></i></div>
        <div>
          <div class="stat-value" data-stat="files_converted">—</div>
          <div class="stat-label">Files Converted</div>
        </div>
      </div>
      <div class="stat-card reveal delay-3">
        <div class="stat-icon warn"><i class="bi bi-stopwatch"></i></div>
        <div>
          <div class="stat-value" data-stat="average_conversion_time">—</div>
          <div class="stat-label">Avg. Conversion Time</div>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-6">
        <div class="panel reveal">
          <div class="panel-header">
            <h2><i class="bi bi-hdd-stack"></i> Queue Status</h2>
          </div>
          <div class="queue-grid" id="queueStatus">
            <div class="queue-item"><span class="q-label">Waiting</span><span class="q-val" data-q="waiting">0</span></div>
            <div class="queue-item"><span class="q-label">Processing</span><span class="q-val" data-q="processing">0</span></div>
            <div class="queue-item"><span class="q-label">Done</span><span class="q-val" data-q="done">0</span></div>
            <div class="queue-item"><span class="q-label">Failed</span><span class="q-val" data-q="failed">0</span></div>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="panel reveal delay-1">
          <div class="panel-header">
            <h2><i class="bi bi-info-circle"></i> System</h2>
          </div>
          <ul class="system-list" id="systemInfo">
            <li><span>Max file size</span><strong data-info="max_file_size_mb">—</strong></li>
            <li><span>File expiration</span><strong data-info="expiration_hours">—</strong></li>
            <li><span>App version</span><strong data-info="app_version">—</strong></li>
            <li><span>Ready uploads</span><strong data-info="uploads_ready">—</strong></li>
          </ul>
        </div>
      </div>
    </div>

    <div class="panel mt-4 reveal">
      <div class="panel-header">
        <h2><i class="bi bi-clock-history"></i> Recent Conversions</h2>
        <a href="<?= APP_URL ?>/?page=history" class="btn btn-ghost-line btn-sm">Full history</a>
      </div>
      <div id="dashRecent" class="recent-list">
        <div class="empty-state"><i class="bi bi-hourglass"></i><p>Loading…</p></div>
      </div>
    </div>
  </div>
</section>
