<section class="page-header">
  <div class="container">
    <div class="reveal">
      <h1>Settings</h1>
      <p>Customize appearance and conversion preferences.</p>
    </div>
  </div>
</section>

<section class="settings-section">
  <div class="container" style="max-width:720px">
    <form id="settingsForm" class="panel reveal">
      <div class="settings-group">
        <h2>Appearance</h2>
        <div class="setting-row">
          <div>
            <label for="themeSelect">Theme</label>
            <p class="setting-hint">Choose light, dark, or follow system preference. Editorial dark is the default.</p>
          </div>
          <select id="themeSelect" name="theme" class="form-select form-select-sm setting-control">
            <option value="dark">Dark</option>
            <option value="light">Light</option>
            <option value="system">System</option>
          </select>
        </div>
      </div>

      <div class="settings-group">
        <h2>Privacy & Files</h2>
        <div class="setting-row">
          <div>
            <label for="autoDelete">Auto-delete uploads</label>
            <p class="setting-hint">Remove PDF files from the server after successful conversion.</p>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="autoDelete" name="auto_delete" checked>
          </div>
        </div>
        <div class="setting-row">
          <div>
            <label for="expirationHours">File expiration (hours)</label>
            <p class="setting-hint">How long files remain before automatic cleanup.</p>
          </div>
          <input type="number" id="expirationHours" name="expiration_hours" class="form-control form-control-sm setting-control" min="1" max="168" value="24">
        </div>
      </div>

      <div class="settings-group">
        <h2>Notifications</h2>
        <div class="setting-row">
          <div>
            <label for="notifications">Toast notifications</label>
            <p class="setting-hint">Show success and error toasts in the UI.</p>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="notifications" name="notifications" checked>
          </div>
        </div>
      </div>

      <div class="settings-group">
        <h2>Limits</h2>
        <div class="setting-row">
          <div>
            <label>Max file size</label>
            <p class="setting-hint">Configured on the server (read-only).</p>
          </div>
          <span class="badge-soft" id="maxSizeBadge">100 MB</span>
        </div>
      </div>

      <div class="d-flex gap-2 justify-content-end mt-4">
        <button type="button" class="btn btn-ghost-line" id="resetSettingsBtn">Reset</button>
        <button type="submit" class="btn btn-ticket">
          <i class="bi bi-check-lg"></i> Save Settings
        </button>
      </div>
    </form>
  </div>
</section>
