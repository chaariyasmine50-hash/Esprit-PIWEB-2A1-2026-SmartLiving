document.querySelectorAll('.admin-menu').forEach(button => {
  const sidebar = document.getElementById(button.getAttribute('aria-controls'));
  if (!sidebar) return;

  const closeSidebar = () => {
    sidebar.classList.remove('open');
    button.setAttribute('aria-expanded', 'false');
  };

  button.addEventListener('click', () => {
    const expanded = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!expanded));
    sidebar.classList.toggle('open', !expanded);
  });

  sidebar.querySelectorAll('a').forEach(link => link.addEventListener('click', closeSidebar));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      closeSidebar();
      button.focus();
    }
  });
});

document.querySelectorAll('.admin-language-picker select').forEach(select => {
  select.addEventListener('change', () => {
    const form = select.form;
    if (!form) return;
    if (typeof form.requestSubmit === 'function') form.requestSubmit();
    else form.submit();
  });
});

