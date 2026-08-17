/**
 * PDF2Word — Settings page
 */

(() => {
  async function loadSettings() {
    try {
      const res = await App.api('settings');
      const s = res.data || {};

      const theme = document.getElementById('themeSelect');
      const autoDelete = document.getElementById('autoDelete');
      const expiration = document.getElementById('expirationHours');
      const notifications = document.getElementById('notifications');
      const maxBadge = document.getElementById('maxSizeBadge');

      if (theme) theme.value = s.theme || App.getStoredTheme();
      if (autoDelete) autoDelete.checked = s.auto_delete !== '0';
      if (expiration) expiration.value = s.expiration_hours || 24;
      if (notifications) notifications.checked = s.notifications !== '0';
      if (maxBadge) maxBadge.textContent = `${s.max_file_size_mb || 100} MB`;

      // Sync local prefs
      localStorage.setItem('notifications', notifications?.checked ? '1' : '0');
    } catch (err) {
      App.toast('Could not load settings — using defaults', 'info');
      const theme = document.getElementById('themeSelect');
      if (theme) theme.value = App.getStoredTheme();
    }
  }

  async function saveSettings(e) {
    e.preventDefault();

    const payload = {
      theme: document.getElementById('themeSelect')?.value || 'dark',
      auto_delete: document.getElementById('autoDelete')?.checked ? '1' : '0',
      expiration_hours: String(document.getElementById('expirationHours')?.value || 24),
      notifications: document.getElementById('notifications')?.checked ? '1' : '0',
    };

    App.applyTheme(payload.theme);
    localStorage.setItem('notifications', payload.notifications);

    try {
      await App.api('settings', { method: 'PUT', body: payload });
      App.toast('Settings saved', 'success');
    } catch (err) {
      // Still apply local theme even if API fails
      App.toast('Theme applied locally. Server save failed: ' + err.message, 'error');
    }
  }

  function resetSettings() {
    document.getElementById('themeSelect').value = 'dark';
    document.getElementById('autoDelete').checked = true;
    document.getElementById('expirationHours').value = 24;
    document.getElementById('notifications').checked = true;
    App.applyTheme('light');
    App.toast('Reset to defaults — click Save to persist', 'info');
  }

  function init() {
    const form = document.getElementById('settingsForm');
    if (!form) return;

    form.addEventListener('submit', saveSettings);
    document.getElementById('resetSettingsBtn')?.addEventListener('click', resetSettings);

    document.getElementById('themeSelect')?.addEventListener('change', (e) => {
      App.applyTheme(e.target.value);
    });

    loadSettings();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
