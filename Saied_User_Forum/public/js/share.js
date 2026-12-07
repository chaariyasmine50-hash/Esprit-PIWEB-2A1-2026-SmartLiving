(() => {
  const locale = document.documentElement.lang;
  const messages = {
    fr: { copied: 'Lien copié.', failed: 'Impossible de partager cette discussion.', prompt: 'Copiez le lien de cette discussion :' },
    ar: { copied: 'تم نسخ الرابط.', failed: 'تعذرت مشاركة هذا النقاش.', prompt: 'انسخ رابط هذا النقاش:' }
  };
  const localized = messages[locale] || { copied: 'Link copied.', failed: 'Could not share this discussion.', prompt: 'Copy this discussion link:' };

  document.querySelectorAll('[data-share]').forEach(button => {
    button.addEventListener('click', async () => {
      const url = button.dataset.shareUrl;
      const title = button.dataset.shareTitle || document.title;
      const status = button.parentElement.querySelector('[data-share-status]');
      try {
        if (navigator.share) {
          await navigator.share({ title, url });
        } else if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(url);
          if (status) status.textContent = localized.copied;
        } else {
          window.prompt(localized.prompt, url);
        }
      } catch (error) {
        if (error.name !== 'AbortError') {
          if (status) status.textContent = localized.failed;
          console.error('Discussion sharing failed.', error);
        }
      }
    });
  });
})();
