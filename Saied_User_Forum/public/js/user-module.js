// Lightweight client-side feedback; server-side validation is authoritative.
(() => {
  const messages = JSON.parse(document.documentElement.dataset.validationMessages || '{}');
  const localizedMessage = (message) => messages[message] || message;

  document.querySelectorAll('form[data-smartliving-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const password = form.querySelector('input[name="password"],input[name="new_password"]');
      const confirmation = form.querySelector('input[name="password_confirm"],input[name="new_password_confirm"]');
      if (password && confirmation && password.value !== confirmation.value) {
        event.preventDefault();
        confirmation.setCustomValidity(localizedMessage('Passwords do not match.'));
        confirmation.reportValidity();
        return;
      }
      if (!form.checkValidity()) {
        event.preventDefault();
        const invalidField = form.querySelector(':invalid');
        if (invalidField) {
          let message = invalidField.validationMessage;
          if (invalidField.validity.valueMissing) {
            message = localizedMessage('This field is required.');
          } else if (invalidField.validity.typeMismatch && invalidField.type === 'email') {
            message = localizedMessage('Enter a valid email address.');
          } else if (invalidField.validity.tooShort && invalidField.type === 'password') {
            message = localizedMessage('Password needs at least 8 characters, one letter and one number.');
          } else if (invalidField.validity.patternMismatch && invalidField.name === 'username') {
            message = localizedMessage('Username must be 3–50 characters: letters, numbers, _ or -.');
          }
          invalidField.setCustomValidity(message);
          invalidField.reportValidity();
        } else {
          form.reportValidity();
        }
      }
    });
    form.querySelectorAll('input').forEach((input) => input.addEventListener('input', () => input.setCustomValidity('')));
  });
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });
})();
