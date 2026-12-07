document.querySelectorAll('.nav-toggle').forEach(button => {
  const nav = document.getElementById(button.getAttribute('aria-controls'));
  button.addEventListener('click', () => {
    const open = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!open));
    button.setAttribute('aria-label', open ? button.dataset.openLabel : button.dataset.closeLabel);
    nav?.classList.toggle('open', !open);
  });
});

document.querySelectorAll('.language-picker select').forEach(select => {
  select.addEventListener('change', () => {
    const form = select.form;
    if (!form) return;
    if (typeof form.requestSubmit === 'function') form.requestSubmit();
    else form.submit();
  });
});

document.querySelectorAll('[data-profile-toggle]').forEach(button => {
  const menu = document.getElementById(button.getAttribute('aria-controls'));
  if (!menu) return;

  const closeMenu = () => {
    menu.hidden = true;
    button.setAttribute('aria-expanded', 'false');
  };

  button.addEventListener('click', () => {
    const expanded = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!expanded));
    menu.hidden = expanded;
  });

  document.addEventListener('click', event => {
    if (!button.contains(event.target) && !menu.contains(event.target)) closeMenu();
  });

  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !menu.hidden) {
      closeMenu();
      button.focus();
    }
  });
});

document.querySelectorAll('[data-emoji-picker]').forEach(picker => {
  const toggle = picker.querySelector('.emoji-toggle');
  const options = picker.querySelector('.emoji-options');
  if (!toggle || !options) return;

  toggle.addEventListener('click', () => {
    const expanded = toggle.getAttribute('aria-expanded') === 'true';
    toggle.setAttribute('aria-expanded', String(!expanded));
    options.hidden = expanded;
  });

  options.querySelectorAll('[data-emoji-value]').forEach(button => {
    button.addEventListener('click', () => {
      const textarea = picker.closest('form')?.querySelector('textarea[name="content"]');
      if (!textarea) return;
      const emoji = button.dataset.emojiValue;
      const start = textarea.selectionStart;
      const end = textarea.selectionEnd;
      textarea.setRangeText(emoji, start, end, 'end');
      textarea.dispatchEvent(new Event('input', { bubbles: true }));
      textarea.focus();
    });
  });
});

document.querySelectorAll('.reaction-controls[data-target-type]').forEach(controls => {
  controls.querySelectorAll('[data-reaction]').forEach(button => {
    button.addEventListener('click', async () => {
      const message = controls.querySelector('.reaction-message');
      const buttons = controls.querySelectorAll('[data-reaction]');
      buttons.forEach(item => { item.disabled = true; });
      if (message) message.textContent = '';
      try {
        const body = new URLSearchParams({
          csrf_token: controls.dataset.csrf,
          target_type: controls.dataset.targetType,
          target_id: controls.dataset.targetId,
          reaction: button.dataset.reaction
        });
        const response = await fetch(controls.dataset.reactionUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
          body
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || 'Could not save your reaction.');
        controls.querySelector('[data-count="likes"]').textContent = result.likes;
        controls.querySelector('[data-count="dislikes"]').textContent = result.dislikes;
        buttons.forEach(item => {
          const selected = item.dataset.reaction === result.reaction;
          item.classList.toggle('selected', selected);
          item.setAttribute('aria-pressed', String(selected));
        });
      } catch (error) {
        if (message) message.textContent = error.message || 'Could not save your reaction. Please try again.';
      } finally {
        buttons.forEach(item => { item.disabled = false; });
      }
    });
  });
});

