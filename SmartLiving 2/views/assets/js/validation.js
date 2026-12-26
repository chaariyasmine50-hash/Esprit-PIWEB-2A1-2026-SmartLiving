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

    var RULES = {
        required: function (v) {
            return v.trim() !== '' || 'This field is required.';
        },
        email: function (v) {
            return v === '' || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) || 'Please enter a valid email address.';
        },
        name: function (v) {
            return v === '' || /^[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ\s'\-]{1,49}$/.test(v.trim()) || 'Only letters, 2 to 50 characters.';
        },
        username: function (v) {
            return v === '' || /^[a-zA-Z0-9_\-]{3,50}$/.test(v.trim()) || '3 to 50 characters: letters, digits, _ or -.';
        },
        password: function (v) {
            if (v === '') { return true; }
            if (v.length < 8) { return 'At least 8 characters.'; }
            return (/[A-Za-z]/.test(v) && /[0-9]/.test(v)) || 'Use at least one letter and one digit.';
        },
        int: function (v) {
            return v === '' || /^\d{1,7}$/.test(v.trim()) || 'Please enter a positive whole number.';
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
        coord: function (v, n) {
            return v.trim() === '' || (/^-?\d{1,3}(\.\d+)?$/.test(v.trim()) && Math.abs(parseFloat(v)) <= parseInt(n, 10)) || 'Enter a number between -' + n + ' and ' + n + '.';
        },
        // ---- Urban Reporting (Ahmed Rtemi) ----
        active: function (v) {
            return v === '0' || v === '1' || 'Choose a valid category status.';
        },
        taskstatus: function (v) {
            return ['TODO', 'IN_PROGRESS', 'DONE'].indexOf(v) !== -1 || 'Choose a valid task status.';
        },
        datetime: function (v) {
            return v === '' || !Number.isNaN(Date.parse(v)) || 'Enter a valid due date.';
        },
        latitude: function (v, unused, form) {
            if (v.trim() === '') { return true; }
            var n = Number(v);
            var other = form.querySelector('[name="longitude"]');
            if (other && other.value.trim() === '') { return 'Enter both latitude and longitude.'; }
            return (Number.isFinite(n) && n >= -90 && n <= 90) || 'Latitude must be between -90 and 90.';
        },
        longitude: function (v, unused, form) {
            if (v.trim() === '') { return true; }
            var n = Number(v);
            var other = form.querySelector('[name="latitude"]');
            if (other && other.value.trim() === '') { return 'Enter both latitude and longitude.'; }
            return (Number.isFinite(n) && n >= -180 && n <= 180) || 'Longitude must be between -180 and 180.';
        },
        image: function (v, unused, form) {
            var input = form.querySelector('[name="photo"]');
            if (!input || !input.files || input.files.length === 0) { return true; }
            var file = input.files[0];
            return (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) !== -1 && file.size <= 3 * 1024 * 1024)
                || 'Choose a JPG, PNG, or WEBP image up to 3 MB.';
        },
        futuredate: function (v) {
            if (v.trim() === '') { return true; }
            var today = new Date(); today.setHours(0, 0, 0, 0);
            var d = new Date(v + 'T00:00:00');
            return (!isNaN(d.getTime()) && d >= today) || 'The date cannot be in the past.';
        },
        amount: function (v) {
            return v.trim() === '' || (/^\d{1,5}(\.\d{1,2})?$/.test(v.trim()) && parseFloat(v) >= 1 && parseFloat(v) <= 10000) || 'Enter an amount between 1 and 10000 DT.';
        },
        items: function (v) {
            return v.trim() === '' || (/^\d{1,3}$/.test(v.trim()) && parseInt(v, 10) >= 1 && parseInt(v, 10) <= 500) || 'Enter a whole number between 1 and 500.';
        },
        goal: function (v) {
            return v.trim() === '' || (/^\d{1,7}(\.\d{1,2})?$/.test(v.trim()) && parseFloat(v) >= 1 && parseFloat(v) <= 1000000) || 'Enter a number between 1 and 1000000.';
        },
        min: function (v, n) {
            return v === '' || v.trim().length >= parseInt(n, 10) || 'At least ' + n + ' characters.';
        },
        max: function (v, n) {
            return v.trim().length <= parseInt(n, 10) || 'At most ' + n + ' characters.';
        },
        match: function (v, other, form) {
            var o = form.querySelector('[name="' + other + '"]');
            return !o || v === o.value || 'The two values do not match.';
        }
    };

    // Error messages in French and Arabic (the page language is <html lang="...">)
    var LANG = (document.documentElement.getAttribute('lang') || 'en').slice(0, 2);
    var I18N = {
        fr: {
            'This field is required.': 'Ce champ est obligatoire.', 'Please enter a valid email address.': 'Veuillez saisir une adresse e-mail valide.',
            'Only letters, 2 to 50 characters.': 'Lettres uniquement, de 2 à 50 caractères.', '3 to 50 characters: letters, digits, _ or -.': '3 à 50 caractères : lettres, chiffres, _ ou -.',
            'At least 8 characters.': 'Au moins 8 caractères.', 'Use at least one letter and one digit.': 'Utilisez au moins une lettre et un chiffre.',
            'Please enter a positive whole number.': 'Saisissez un nombre entier positif.', 'Enter a whole number between 1 and 99.': 'Saisissez un entier entre 1 et 99.',
            'Enter a whole number between 1 and 999999.': 'Saisissez un entier entre 1 et 999999.', 'Choose a valid color.': 'Choisissez une couleur valide.',
            'The date cannot be in the past.': 'La date ne peut pas être dans le passé.', 'Enter an amount between 1 and 10000 DT.': 'Saisissez un montant entre 1 et 10000 DT.',
            'Enter a whole number between 1 and 500.': 'Saisissez un entier entre 1 et 500.', 'Enter a number between 1 and 1000000.': 'Saisissez un nombre entre 1 et 1000000.',
            'The two values do not match.': 'Les deux valeurs ne correspondent pas.'
        },
        ar: {
            'This field is required.': 'هذا الحقل مطلوب.', 'Please enter a valid email address.': 'أدخل بريدًا إلكترونيًا صالحًا.',
            'Only letters, 2 to 50 characters.': 'حروف فقط، من 2 إلى 50 حرفًا.', '3 to 50 characters: letters, digits, _ or -.': 'من 3 إلى 50 حرفًا: حروف أو أرقام أو _ أو -.',
            'At least 8 characters.': '8 أحرف على الأقل.', 'Use at least one letter and one digit.': 'استخدم حرفًا ورقمًا على الأقل.',
            'Please enter a positive whole number.': 'أدخل عددًا صحيحًا موجبًا.', 'Enter a whole number between 1 and 99.': 'أدخل عددًا صحيحًا بين 1 و99.',
            'Enter a whole number between 1 and 999999.': 'أدخل عددًا صحيحًا بين 1 و999999.', 'Choose a valid color.': 'اختر لونًا صالحًا.',
            'The date cannot be in the past.': 'لا يمكن أن يكون التاريخ في الماضي.', 'Enter an amount between 1 and 10000 DT.': 'أدخل مبلغًا بين 1 و10000 دينار.',
            'Enter a whole number between 1 and 500.': 'أدخل عددًا صحيحًا بين 1 و500.', 'Enter a number between 1 and 1000000.': 'أدخل رقمًا بين 1 و1000000.',
            'The two values do not match.': 'القيمتان غير متطابقتين.'
        }
    };
    function tr(msg) {
        var d = I18N[LANG];
        if (!d) { return msg; }
        if (!d[msg] && window.SmartLivingI18n) {
            var other = window.SmartLivingI18n.translate(msg);
            if (other !== msg) { return other; }
        }
        if (d[msg]) { return d[msg]; }
        var m;
        if ((m = /^At least (\d+) characters\.$/.exec(msg))) { return LANG === 'fr' ? 'Au moins ' + m[1] + ' caractères.' : m[1] + ' أحرف على الأقل.'; }
        if ((m = /^At most (\d+) characters\.$/.exec(msg))) { return LANG === 'fr' ? 'Au plus ' + m[1] + ' caractères.' : m[1] + ' حرفًا كحد أقصى.'; }
        if ((m = /^Enter a number between -(\d+) and (\d+)\.$/.exec(msg))) { return LANG === 'fr' ? 'Saisissez un nombre entre -' + m[1] + ' et ' + m[2] + '.' : 'أدخل رقمًا بين -' + m[1] + ' و' + m[2] + '.'; }
        return msg;
    }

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
            if (box) { box.textContent = tr(message); }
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
            if (!window.confirm(form.getAttribute('data-confirm'))) { // already translated by the server
                event.preventDefault();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-validate]').forEach(setupForm);
        document.querySelectorAll('form[data-confirm]').forEach(setupConfirm);
    });
})();
