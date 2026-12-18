/**
 * views/assets/js/validation.js
 * Client-side input validation (first barrier, for user comfort).
 * The SAME rules are checked again on the server in PHP (AuthController / UserController):
 * JavaScript can be disabled, so the server validation is the one that really protects.
 *
 * Usage in a form:  <form ... novalidate data-validate>
 *                     <input name="email" data-rules="required|email">
 *                     <small class="err"></small>
 * Available rules: required, email, name, username, password, int, min:N, max:N, match:fieldName
 */
(function () {
    'use strict';

    function message(key, values) {
        return window.SmartLivingI18n
            ? window.SmartLivingI18n.translate(key, values)
            : key;
    }

    var RULES = {
        required: function (v) {
            return v.trim() !== '' || message('This field is required.');
        },
        email: function (v) {
            return v === '' || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) || message('Please enter a valid email address.');
        },
        name: function (v) {
            return v === '' || /^[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ\s'\-]{1,49}$/.test(v.trim()) || message('Only letters, 2 to 50 characters.');
        },
        username: function (v) {
            return v === '' || /^[a-zA-Z0-9_\-]{3,50}$/.test(v.trim()) || message('3 to 50 characters: letters, digits, _ or -.');
        },
        password: function (v) {
            if (v === '') { return true; }
            if (v.length < 8) { return message('At least 8 characters.'); }
            return (/[A-Za-z]/.test(v) && /[0-9]/.test(v)) || message('Use at least one letter and one digit.');
        },
        int: function (v) {
            return v === '' || /^\d{1,7}$/.test(v.trim()) || message('Please enter a positive whole number.');
        },
        level: function (v) {
            return v === '' || /^[1-9][0-9]?$/.test(v.trim()) || 'Enter a whole number between 1 and 99.';
        },
        points: function (v) {
            return v === '' || /^[1-9][0-9]{0,5}$/.test(v.trim()) || 'Enter a whole number between 1 and 999999.';
        },
        hexcolor: function (v) {
            return /^#[0-9A-Fa-f]{6}$/.test(v.trim()) || 'Choose a valid color.';
        },
        min: function (v, n) {
            return v === '' || v.trim().length >= parseInt(n, 10) || message('At least :count characters.', { count: n });
        },
        max: function (v, n) {
            return v.trim().length <= parseInt(n, 10) || message('At most :count characters.', { count: n });
        },
        active: function (v) {
            return v === '0' || v === '1' || message('Choose a valid category status.');
        },
        taskstatus: function (v) {
            return ['TODO', 'IN_PROGRESS', 'DONE'].indexOf(v) !== -1 || message('Choose a valid task status.');
        },
        datetime: function (v) {
            return v === '' || !Number.isNaN(Date.parse(v)) || message('Enter a valid due date.');
        },
        latitude: function (v, unused, form) {
            if (v.trim() === '') { return true; }
            var n = Number(v);
            var longitude = form.querySelector('[name="longitude"]');
            if (longitude && longitude.value.trim() === '') { return message('Enter both latitude and longitude.'); }
            return Number.isFinite(n) && n >= -90 && n <= 90 || message('Latitude must be between -90 and 90.');
        },
        longitude: function (v, unused, form) {
            if (v.trim() === '') { return true; }
            var n = Number(v);
            var latitude = form.querySelector('[name="latitude"]');
            if (latitude && latitude.value.trim() === '') { return message('Enter both latitude and longitude.'); }
            return Number.isFinite(n) && n >= -180 && n <= 180 || message('Longitude must be between -180 and 180.');
        },
        image: function (v, unused, form) {
            var input = form.querySelector('[name="photo"]');
            if (!input || !input.files || input.files.length === 0) { return true; }
            var file = input.files[0];
            var allowed = ['image/jpeg', 'image/png', 'image/webp'];
            return (allowed.indexOf(file.type) !== -1 && file.size <= 3 * 1024 * 1024)
                || message('Choose a JPG, PNG, or WEBP image up to 3 MB.');
        },
        match: function (v, other, form) {
            var o = form.querySelector('[name="' + other + '"]');
            return !o || v === o.value || message('The two values do not match.');
        }
    };

    function errorBox(input) {
        var field = input.closest('.field');
        return field ? field.querySelector('.err') : null;
    }

    function validateInput(input, form) {
        if (input.disabled) { return true; }
        var rules = (input.getAttribute('data-rules') || '').split('|').filter(Boolean);
        var value = input.value || '';
        var message = '';

        for (var i = 0; i < rules.length; i++) {
            var parts = rules[i].split(':');
            var fn = RULES[parts[0]];
            if (!fn) { continue; }
            var result = fn(value, parts[1], form);
            if (result !== true) { message = result; break; }
        }

        var box = errorBox(input);
        if (message) {
            input.classList.add('invalid');
            input.classList.remove('valid');
            if (box) { box.textContent = message; }
            return false;
        }
        input.classList.remove('invalid');
        if (value !== '') { input.classList.add('valid'); }
        if (box) { box.textContent = ''; }
        return true;
    }

    function setupForm(form) {
        var inputs = form.querySelectorAll('[data-rules]');

        inputs.forEach(function (input) {
            // Validate when the user leaves a field, then live while he corrects it
            input.addEventListener('blur', function () { validateInput(input, form); });
            input.addEventListener('input', function () {
                if (input.classList.contains('invalid')) { validateInput(input, form); }
            });
        });

        form.addEventListener('submit', function (event) {
            var ok = true;
            var first = null;
            inputs.forEach(function (input) {
                if (!validateInput(input, form)) {
                    ok = false;
                    if (!first) { first = input; }
                }
            });
            if (!ok) {
                event.preventDefault();
                if (first) { first.focus(); }
            }
        });
    }

    // Confirmation before dangerous actions (delete, suspend...).
    // No inline onclick: the Content-Security-Policy forbids inline JavaScript.
    function setupConfirm(form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) { return; }
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-validate]').forEach(setupForm);
        document.querySelectorAll('form[data-confirm]').forEach(setupConfirm);
    });

    document.addEventListener('smartliving:localechange', function () {
        document.querySelectorAll('input.invalid, select.invalid, textarea.invalid').forEach(function (input) {
            var form = input.closest('form');
            if (form) {
                validateInput(input, form);
            }
        });
    });
})();
