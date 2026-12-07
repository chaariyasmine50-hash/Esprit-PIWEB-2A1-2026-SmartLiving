const validationMessages = JSON.parse(document.documentElement.dataset.validationMessages || '{}');
const localizedMessage = message => validationMessages[message] || message;

function addFieldError(field, message) {
  let error = field.parentElement.querySelector('.js-field-error');
  if (!error) {
    error = document.createElement('span');
    error.className = 'field-error js-field-error';
    field.insertAdjacentElement('afterend', error);
  }
  error.textContent = message;
}

function clearFieldErrors(form) {
  form.querySelectorAll('.js-field-error').forEach(error => error.remove());
  form.querySelectorAll('.invalid').forEach(field => field.classList.remove('invalid'));
}

document.querySelectorAll('[data-post-form]').forEach(form => {
  form.addEventListener('submit', event => {
    clearFieldErrors(form);
    let valid = true;
    const title = form.querySelector('[name="title"]');
    const content = form.querySelector('[name="content"]');
    if (title) {
      const value = title.value.trim();
      if (!value) { addFieldError(title, localizedMessage('Post title is required.')); title.classList.add('invalid'); valid = false; }
      else if (value.length < 5) { addFieldError(title, localizedMessage('Title must contain at least 5 characters.')); title.classList.add('invalid'); valid = false; }
      else if (value.length > 150) { addFieldError(title, localizedMessage('Title cannot exceed 150 characters.')); title.classList.add('invalid'); valid = false; }
    }
    if (content) {
      const value = content.value.trim();
      if (!value) { addFieldError(content, localizedMessage('Post content is required.')); content.classList.add('invalid'); valid = false; }
      else if (value.length < 10) { addFieldError(content, localizedMessage('Content must contain at least 10 characters.')); content.classList.add('invalid'); valid = false; }
    }
    if (!valid) event.preventDefault();
  });
});

document.querySelectorAll('[data-comment-form]').forEach(form => {
  form.addEventListener('submit', event => {
    clearFieldErrors(form);
    const content = form.querySelector('[name="content"]');
    if (content) {
      const value = content.value.trim();
      if (!value || value.length < 2) {
        addFieldError(content, localizedMessage('Comment must contain at least 2 characters.'));
        content.classList.add('invalid');
        event.preventDefault();
      } else if (value.length > 1000) {
        addFieldError(content, localizedMessage('Comment cannot exceed 1000 characters.'));
        content.classList.add('invalid');
        event.preventDefault();
      }
    }
  });
});

document.querySelectorAll('[data-register-form], [data-login-form]').forEach(form => {
  form.addEventListener('submit', event => {
    clearFieldErrors(form);
    let valid = true;
    form.querySelectorAll('[required]').forEach(field => {
      if (!field.value.trim()) {
        addFieldError(field, localizedMessage('This field is required.'));
        field.classList.add('invalid');
        valid = false;
      }
    });
    const email = form.querySelector('[name="email"]');
    if (email && email.value && !email.validity.valid) {
      addFieldError(email, localizedMessage('Enter a valid email address.'));
      valid = false;
    }
    if (!valid) event.preventDefault();
  });
});

