// Small translator for the JavaScript texts of Urban Reporting (catalog written by views/partials/js_i18n.php)
(function () {
    'use strict';
    var catalog = null;
    function load() {
        if (catalog === null) {
            var el = document.getElementById('sl-js-i18n');
            try { catalog = el ? JSON.parse(el.getAttribute('data-catalog') || '{}') : {}; } catch (e) { catalog = {}; }
        }
        return catalog;
    }
    window.SmartLivingI18n = {
        translate: function (key, values) {
            var text = Object.prototype.hasOwnProperty.call(load(), key) ? catalog[key] : key;
            Object.keys(values || {}).forEach(function (name) {
                text = text.split(':' + name).join(String(values[name]));
            });
            return text;
        }
    };
})();
