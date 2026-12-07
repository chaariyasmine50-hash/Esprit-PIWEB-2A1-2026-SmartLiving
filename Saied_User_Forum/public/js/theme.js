(() => {
  const key = 'smartliving-theme';
  const themes = ['system', 'light', 'dark'];
  const colorScheme = window.matchMedia('(prefers-color-scheme: dark)');
  let preference = 'system';
  const serverPreference = document.documentElement.dataset.savedThemePreference;
  const locale = document.documentElement.lang;
  const labels = {
    en: { system: 'system', light: 'light', dark: 'dark', prefix: 'Theme preference: ', suffix: '. Activate to cycle themes.', error: 'Theme preference could not be saved.' },
    fr: { system: 'système', light: 'clair', dark: 'sombre', prefix: 'Préférence de thème : ', suffix: '. Activer pour changer de thème.', error: 'La préférence de thème n’a pas pu être enregistrée.' },
    ar: { system: 'النظام', light: 'فاتح', dark: 'داكن', prefix: 'تفضيل المظهر: ', suffix: '. فعّل للتبديل بين المظاهر.', error: 'تعذر حفظ تفضيل المظهر.' }
  };
  const text = labels[locale] || labels.en;

  if (themes.includes(serverPreference)) {
    preference = serverPreference;
  } else {
    try {
      const saved = localStorage.getItem(key);
      if (themes.includes(saved)) preference = saved;
    } catch (error) {
      console.warn('Theme preference could not be loaded.', error);
    }
  }

  const updateControls = () => {
    document.documentElement.dataset.themePreference = preference;
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
      const label = text.prefix + text[preference] + text.suffix;
      button.setAttribute('aria-pressed', String(document.documentElement.dataset.theme === 'dark'));
      button.setAttribute('aria-label', label);
      button.setAttribute('title', label);
    });
  };

  const applyTheme = () => {
    const theme = preference === 'system'
      ? (colorScheme.matches ? 'dark' : 'light')
      : preference;
    document.documentElement.dataset.theme = theme;
    updateControls();
  };

  const bindControls = () => {
    updateControls();
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
      button.addEventListener('click', () => {
        preference = themes[(themes.indexOf(preference) + 1) % themes.length];
        applyTheme();
        try {
          localStorage.setItem(key, preference);
        } catch (error) {
          console.warn('Theme preference could not be saved.', error);
        }
        const endpoint = button.dataset.themeUrl;
        if (endpoint) {
          const body = new URLSearchParams({ theme: preference, csrf_token: button.dataset.themeCsrf || '' });
          fetch(endpoint, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body })
            .then(response => {
              if (!response.ok) throw new Error('HTTP ' + response.status);
            })
            .catch(error => {
              button.title = text.error;
              console.error(text.error, error);
            });
        }
      });
    });
  };

  if (typeof colorScheme.addEventListener === 'function') {
    colorScheme.addEventListener('change', () => {
      if (preference === 'system') applyTheme();
    });
  } else if (typeof colorScheme.addListener === 'function') {
    colorScheme.addListener(() => {
      if (preference === 'system') applyTheme();
    });
  }

  applyTheme();
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindControls, { once: true });
  } else {
    bindControls();
  }
})();
