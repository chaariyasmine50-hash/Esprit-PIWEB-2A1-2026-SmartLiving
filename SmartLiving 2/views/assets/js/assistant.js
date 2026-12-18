/**
 * views/assets/js/assistant.js
 * Chat window of the Smart assistant. Sends the question to index.php?action=assistant
 * (with the CSRF token) and shows the answer. Answers are inserted with textContent
 * (never innerHTML) so nothing can be injected in the page.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var root = document.getElementById('sa');
        if (!root) { return; }
        var panel = document.getElementById('sa-panel');
        var openBtn = document.getElementById('sa-open');
        var body = document.getElementById('sa-body');
        var form = document.getElementById('sa-form');
        var input = document.getElementById('sa-input');
        var chips = document.getElementById('sa-chips');
        var csrf = root.getAttribute('data-csrf') || '';
        var lang = root.getAttribute('data-lang') || 'en';
        var busy = false;
        var ERROR = { en: 'Sorry, I cannot answer right now.', fr: 'Désolé, je ne peux pas répondre pour le moment.', ar: 'آسف، ما أقدر أرد الحين.' };

        function toggle(open) {
            panel.hidden = !open;
            openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            root.classList.toggle('open', open);
            if (open) { input.focus(); }
        }
        openBtn.addEventListener('click', function () { toggle(panel.hidden); });
        document.getElementById('sa-close').addEventListener('click', function () { toggle(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { toggle(false); } });

        function addMessage(who, text, links, msgLang) {
            var box = document.createElement('div');
            box.className = 'sa-msg ' + who;
            if (msgLang) { box.setAttribute('lang', msgLang); box.setAttribute('dir', msgLang === 'ar' ? 'rtl' : 'ltr'); }
            var p = document.createElement('p');
            p.textContent = text;
            box.appendChild(p);
            (links || []).forEach(function (l) {
                if (!/^index\.php\?action=[a-z_]+$/.test(l.url)) { return; } // only links of the website
                var a = document.createElement('a');
                a.href = l.url;
                a.textContent = l.label + ' →';
                box.appendChild(a);
            });
            body.appendChild(box);
            body.scrollTop = body.scrollHeight;
            return box;
        }

        function ask(question) {
            question = question.trim();
            if (question === '' || busy) { return; }
            busy = true;
            addMessage('user', question);
            input.value = '';
            var typing = addMessage('bot typing', '…');

            var data = new FormData();
            data.append('message', question);
            data.append('csrf_token', csrf);

            fetch('index.php?action=assistant', { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    typing.remove();
                    if (res.error) { addMessage('bot', res.error); return; }
                    addMessage('bot', res.answer, res.links, res.lang);
                })
                .catch(function () {
                    typing.remove();
                    addMessage('bot', ERROR[lang] || ERROR.en);
                })
                .finally(function () { busy = false; input.focus(); });
        }

        form.addEventListener('submit', function (e) { e.preventDefault(); ask(input.value); });
        chips.addEventListener('click', function (e) {
            var b = e.target.closest('button[data-q]');
            if (b) { ask(b.textContent.trim() === b.getAttribute('data-q') ? b.getAttribute('data-q') : b.textContent.trim()); }
        });
    });
})();
