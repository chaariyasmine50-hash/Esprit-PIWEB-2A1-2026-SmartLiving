/**
 * views/assets/js/complaints.js
 * Complaints module - small client-side helpers (the text fields are validated by validation.js
 * with data-rules, and every rule is checked again in PHP):
 *  - live character counter under the textareas that have data-count="max";
 *  - the rating form cannot be sent without choosing a number of stars.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {

        // ---- character counters ----
        document.querySelectorAll('textarea[data-count]').forEach(function (area) {
            var max = parseInt(area.getAttribute('data-count'), 10);
            var field = area.closest('.field');
            var out = field ? field.querySelector('.counter') : null;
            if (!out) { return; }
            var update = function () {
                out.textContent = area.value.length + ' / ' + max;
            };
            area.addEventListener('input', update);
            update();
        });

        // ---- rating: one star at least ----
        document.querySelectorAll('form[data-rating-form]').forEach(function (form) {
            var box = form.querySelector('.rating-err');
            form.addEventListener('submit', function (event) {
                if (!form.querySelector('input[name="rating"]:checked')) {
                    event.preventDefault();
                    if (box) { box.textContent = 'Please choose from 1 to 5 stars.'; }
                }
            });
            form.querySelectorAll('input[name="rating"]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    if (box) { box.textContent = ''; }
                });
            });
        });
    });
})();
