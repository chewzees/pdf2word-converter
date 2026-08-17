<section class="page-header">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 reveal">
      <div>
        <h1>History</h1>
        <p>Search, download, or delete past conversions.</p>
      </div>
      <button type="button" class="btn btn-danger-soft" id="clearHistoryBtn">
        <i class="bi bi-trash"></i> Clear All
      </button>
    </div>
  </div>
</section>

<section class="history-section">
  <div class="container">
    <div class="panel reveal">
      <div class="history-toolbar">
        <div class="search-box">
          <i class="bi bi-search"></i>
          <input type="search" id="historySearch" class="form-control" placeholder="Search by filename…" autocomplete="off">
        </div>
        <div class="toolbar-actions">
          <button type="button" class="btn btn-ghost-line btn-sm" id="refreshHistoryBtn">
            <i class="bi bi-arrow-clockwise"></i> Refresh
          </button>
          <button type="button" class="btn btn-ticket btn-sm" id="zipSelectedBtn" disabled>
            <i class="bi bi-file-zip"></i> ZIP Selected
          </button>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table history-table" id="historyTable">
          <thead>
            <tr>
              <th style="width:40px"><input type="checkbox" id="selectAll" title="Select all"></th>
              <th>File</th>
              <th>Pages</th>
              <th>Time</th>
              <th>Date</th>
              <th>Status</th>
              <th style="width:140px">Actions</th>
            </tr>
          </thead>
          <tbody id="historyBody">
            <tr>
              <td colspan="7" class="text-center py-5 text-muted">Loading…</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
