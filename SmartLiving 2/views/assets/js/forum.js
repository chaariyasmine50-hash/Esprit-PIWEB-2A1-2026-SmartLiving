/**
 * Community Forum - like / dislike with AJAX, emoji picker, image preview.
 * No inline JavaScript (Content-Security-Policy): everything is attached here.
 */
(function () {
    'use strict';

    // ---------------- like / dislike (posts and comments) ----------------
    function setCounts(box, data) {
        var likes = box.querySelector('[data-count="likes"]');
        var dislikes = box.querySelector('[data-count="dislikes"]');
        if (likes) { likes.textContent = String(data.likes); }
        if (dislikes) { dislikes.textContent = String(data.dislikes); }
        box.querySelectorAll('[data-reaction]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', btn.getAttribute('data-reaction') === data.reaction ? 'true' : 'false');
        });
    }

    function react(btn) {
        var box = btn.closest('[data-fm-react]');
        var msg = box.querySelector('.fm-react-msg');
        var buttons = box.querySelectorAll('button[data-reaction]');
        var body = new FormData();
        body.append('csrf_token', box.getAttribute('data-csrf') || '');
        body.append('type', box.getAttribute('data-type') || '');
        body.append('id', box.getAttribute('data-id') || '');
        body.append('reaction', btn.getAttribute('data-reaction'));
        buttons.forEach(function (b) { b.disabled = true; });
        if (msg) { msg.textContent = ''; }

        fetch('index.php?action=forum_react', { method: 'POST', body: body, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
            .then(function (r) {
                if (r.ok) {
                    setCounts(box, r.data);
                } else if (r.data && r.data.login) {
                    window.location.href = r.data.login;
                } else if (msg) {
                    msg.textContent = (r.data && r.data.error) || '';
                }
            })
            .catch(function () { if (msg) { msg.textContent = box.getAttribute('data-error') || 'Error'; } })
            .then(function () { buttons.forEach(function (b) { b.disabled = false; }); });
    }

    // ---------------- emoji picker ----------------
    function insertAtCursor(field, text) {
        var start = field.selectionStart, end = field.selectionEnd;
        if (typeof start !== 'number') {
            field.value += text;
        } else {
            field.value = field.value.slice(0, start) + text + field.value.slice(end);
            field.selectionStart = field.selectionEnd = start + text.length;
        }
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.focus();
    }

    function closePanels(except) {
        document.querySelectorAll('.fm-emoji-panel').forEach(function (p) {
            if (p !== except) {
                p.hidden = true;
                var t = p.parentNode.querySelector('.fm-emoji-toggle');
                if (t) { t.setAttribute('aria-expanded', 'false'); }
            }
        });
    }

    // ---------------- image preview / validation ----------------
    var MAX = 5 * 1024 * 1024;
    var TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    function onFile(input) {
        var wrap = input.closest('[data-fm-image]');
        if (!wrap) { return; }
        var preview = wrap.querySelector('.fm-preview');
        var img = preview ? preview.querySelector('img') : null;
        var err = wrap.querySelector('.fm-file-err');
        var remove = wrap.querySelector('input[name="remove_image"]');
        if (err) { err.textContent = ''; }
        var file = input.files && input.files[0];
        if (!file) { return; }
        if (TYPES.indexOf(file.type) === -1 || file.size > MAX) {
            input.value = '';
            if (err) { err.textContent = wrap.getAttribute('data-error') || 'JPG, PNG or WEBP, 5 MB max.'; }
            return;
        }
        if (remove) { remove.checked = false; }
        if (img && window.URL) {
            if (img.getAttribute('data-blob')) { URL.revokeObjectURL(img.src); }
            img.src = URL.createObjectURL(file);
            img.setAttribute('data-blob', '1');
            preview.hidden = false;
        }
    }

    document.addEventListener('click', function (e) {
        var reactBtn = e.target.closest('[data-fm-react] button[data-reaction]');
        if (reactBtn) {
            e.preventDefault();
            react(reactBtn);
            return;
        }
        var toggle = e.target.closest('.fm-emoji-toggle');
        if (toggle) {
            var panel = toggle.parentNode.querySelector('.fm-emoji-panel');
            closePanels(panel);
            panel.hidden = !panel.hidden;
            toggle.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
            return;
        }
        var emoji = e.target.closest('.fm-emoji-panel button[data-emoji]');
        if (emoji) {
            var form = emoji.closest('form');
            var field = form ? form.querySelector('textarea[name="content"]') : null;
            if (field) { insertAtCursor(field, emoji.getAttribute('data-emoji')); }
            closePanels(null);
            return;
        }
        if (!e.target.closest('.fm-emoji')) { closePanels(null); }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { closePanels(null); }
    });

    document.addEventListener('change', function (e) {
        if (e.target.matches('[data-fm-image] input[type="file"]')) {
            onFile(e.target);
        }
        if (e.target.matches('[data-fm-image] input[name="remove_image"]') && e.target.checked) {
            var wrap = e.target.closest('[data-fm-image]');
            var file = wrap.querySelector('input[type="file"]');
            if (file) { file.value = ''; }
        }
    });
})();
