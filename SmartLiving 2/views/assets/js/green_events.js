/**
 * views/assets/js/green_events.js
 * Client-side validation for the Green Events module (the same rules are checked again in PHP).
 * Fields use data-ev-rules="rule|rule:arg". Rules: required, range:min:max, future, datetime.
 * Errors are written in the <small class="err"> of the field, like validation.js does.
 */
(function () {
    'use strict';

    var RULES = {
        required: function (v) {
            return v.trim() !== '' || 'This field is required.';
        },
        range: function (v, min, max) {
            if (v === '') { return true; }
            if (!/^\d+$/.test(v.trim())) { return 'Please enter a whole number.'; }
            var n = parseInt(v, 10);
            return (n >= parseInt(min, 10) && n <= parseInt(max, 10)) || 'Enter a number between ' + min + ' and ' + max + '.';
        },
        datetime: function (v) {
            return v === '' || !isNaN(new Date(v).getTime()) || 'Please choose a valid date and time.';
        },
        future: function (v) {
            if (v === '') { return true; }
            var d = new Date(v);
            if (isNaN(d.getTime())) { return 'Please choose a valid date and time.'; }
            return d.getTime() > Date.now() || 'The date must be in the future.';
        }
    };

    function check(input) {
        var rules = (input.getAttribute('data-ev-rules') || '').split('|').filter(Boolean);
        var message = '';
        for (var i = 0; i < rules.length; i++) {
            var parts = rules[i].split(':');
            var fn = RULES[parts[0]];
            if (!fn) { continue; }
            var result = fn(input.value || '', parts[1], parts[2]);
            if (result !== true) { message = result; break; }
        }
        var field = input.closest('.field');
        var box = field ? field.querySelector('.err') : null;
        input.classList.toggle('invalid', !!message);
        if (box) { box.textContent = message; }
        return !message;
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form').forEach(function (form) {
            var inputs = form.querySelectorAll('[data-ev-rules]');
            if (!inputs.length) { return; }

            inputs.forEach(function (input) {
                input.addEventListener('blur', function () { check(input); });
                input.addEventListener('input', function () {
                    if (input.classList.contains('invalid')) { check(input); }
                });
            });

            form.addEventListener('submit', function (event) {
                var ok = true;
                inputs.forEach(function (input) { if (!check(input)) { ok = false; } });
                if (!ok) {
                    event.preventDefault();
                    var first = form.querySelector('.invalid');
                    if (first) { first.focus(); }
                }
            });
        });
    });
})();
