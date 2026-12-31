/* Privacy Settings: blurs sensitive details until hovered. Kept in this browser only. */
(function () {
    var KEY = 'smokepane:privacy', ATTR = 'data-sp-private';
    var LABELS = { on: 'Blur sensitive information', ip: 'IP addresses and hostnames', email: 'Email addresses', secret: 'Keys, passwords and IDs', name: 'Usernames, names and avatars', console: 'Console output' };
    var PATTERNS = {
        ip: /\b(?:\d{1,3}\.){3}\d{1,3}\b|\b(?:[a-f0-9]{1,4}:){4,7}[a-f0-9]{1,4}\b|\b(?:[a-z0-9-]+\.)+[a-z]{2,}:\d{2,5}\b|sftp:\/\//i,
        email: /[^\s@]+@[^\s@]+\.[a-z]{2,}/i,
        secret: /\bpt(?:la|lc|dl)_\w{8,}|\b[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}\b|\b[A-Za-z0-9]{32,}\b/
    };
    // Matched against table headings and field names, where the value alone gives nothing away.
    var HINTS = {
        ip: /\bip\b|ip_|address|alias|fqdn|\bhost|allocation|connection|sftp/i,
        email: /e-?mail/i,
        secret: /password|token|secret|api.?key|identifier|uuid/i,
        name: /user|owner|client name|name_first|name_last|first name|last name/i
    };
    var script = document.currentScript, state = { on: false, ip: true, email: true, secret: true, name: true, console: false };
    try { Object.assign(state, JSON.parse(localStorage.getItem(KEY) || '{}')); } catch (e) {}

    var style = document.createElement('style');
    style.textContent = '[' + ATTR + ']{filter:blur(4px)!important;transition:filter .12s}' +
        '[' + ATTR + ']:hover,[' + ATTR + ']:focus,[' + ATTR + ']:focus-within{filter:none!important}' +
        '#sp-privacy{width:min(380px,92vw);padding:20px;border:1px solid rgba(255,255,255,.14);border-radius:16px;background:#111113;color:#fafafa}' +
        '#sp-privacy::backdrop{background:rgba(0,0,0,.6)}#sp-privacy h2{margin:0 0 4px;font-size:18px;color:#fafafa}#sp-privacy p{margin:0 0 12px;font-size:12px;color:#a1a1aa}' +
        '#sp-privacy label{display:flex;gap:10px;align-items:center;min-height:36px;margin:0;font-weight:400;cursor:pointer}#sp-privacy input{margin:0;width:16px;height:16px}' +
        '#sp-privacy button{margin-top:12px;width:100%;min-height:38px;border:0;border-radius:10px;background:#fafafa;color:#09090b;font-weight:600}';
    document.head.appendChild(style);

    function own() {
        var user = window.PterodactylUser || {};
        return [user.username, script && script.getAttribute('data-user')].filter(Boolean);
    }

    function column(el) {
        var cell = el.closest('td'), table = cell && cell.closest('table');
        var head = table && table.rows[0] && table.rows[0].cells[cell.cellIndex];
        return head && head !== cell ? head.textContent : '';
    }

    function sensitive(el) {
        var field = /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName);
        if (field && /^(checkbox|radio|submit|button|hidden|file|search|range|color)$/.test(el.type)) return false;
        var text = field ? el.value : Array.prototype.filter.call(el.childNodes, function (n) { return n.nodeType === 3; })
            .map(function (n) { return n.nodeValue; }).join('');
        if (el.tagName === 'IMG') return state.name && /gravatar|smokepane\/avatar/.test(el.src);
        if (!text.trim()) return false;
        // Long blocks of prose stay readable; only short values and console lines are hidden.
        if (!field && text.length > 160 && !el.closest('.terminal')) return false;
        if (Object.keys(PATTERNS).some(function (k) { return state[k] && PATTERNS[k].test(text); })) return true;
        // Whole words only, so a short username does not match inside other words.
        if (state.name && own().some(function (n) {
            var escaped = n.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            return n.length > 2 && new RegExp('(^|[^\\w-])' + escaped + '($|[^\\w-])', 'i').test(text);
        })) return true;
        var hint = field ? el.type + ' ' + el.name + ' ' + el.id + ' ' + column(el) : column(el);
        return !!hint.trim() && Object.keys(HINTS).some(function (k) { return state[k] && HINTS[k].test(hint); });
    }

    function mark(el) {
        if (!el || el.nodeType !== 1 || /^(SCRIPT|STYLE|OPTION|BODY|HTML|TH)$/.test(el.tagName) || el.closest('#sp-privacy,svg')) return;
        if (state.on && (state.console || !el.closest('.terminal')) && sensitive(el)) {
            el.setAttribute(ATTR, '');
            // Focusable, so a tap or the Tab key can reveal it.
            if (el.tabIndex < 0 && !el.hasAttribute('tabindex')) {
                el.setAttribute('tabindex', '0');
                el.setAttribute('data-sp-tab', '');
            }
        } else if (el.hasAttribute(ATTR)) {
            el.removeAttribute(ATTR);
            if (el.hasAttribute('data-sp-tab')) {
                el.removeAttribute('tabindex');
                el.removeAttribute('data-sp-tab');
            }
        }
    }

    function scan(root) {
        mark(root);
        if (root.querySelectorAll) root.querySelectorAll('*').forEach(mark);
    }

    // Runs before the next paint, so new content never shows unblurred.
    var observer = new MutationObserver(function (changes) {
        changes.forEach(function (change) {
            if (change.type === 'characterData') return mark(change.target.parentElement);
            mark(change.target);
            change.addedNodes.forEach(function (node) { if (node.nodeType === 1) scan(node); });
        });
        // Field values can change without any change to the page's markup.
        document.querySelectorAll('input,textarea').forEach(mark);
    });

    function apply() {
        observer.disconnect();
        scan(document.body);
        if (state.on) observer.observe(document.body, { childList: true, subtree: true, characterData: true });
    }

    document.addEventListener('input', function (e) { if (state.on) mark(e.target); });
    window.addEventListener('storage', function (e) {
        if (e.key !== KEY) return;
        try { Object.assign(state, JSON.parse(e.newValue || '{}')); apply(); } catch (err) {}
    });

    window.smokepanePrivacy = function () {
        var dialog = document.createElement('dialog');
        dialog.id = 'sp-privacy';
        dialog.innerHTML = '<h2>Privacy Settings</h2><p>Saved in this browser. Hover, tap or Tab to a blurred item to read it.</p>';
        Object.keys(LABELS).forEach(function (key) {
            var label = document.createElement('label'), box = document.createElement('input');
            box.type = 'checkbox';
            box.checked = state[key];
            box.addEventListener('change', function () {
                state[key] = box.checked;
                try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {}
                apply();
            });
            label.appendChild(box);
            label.appendChild(document.createTextNode(LABELS[key]));
            dialog.appendChild(label);
        });
        var done = document.createElement('button');
        done.type = 'button';
        done.textContent = 'Done';
        done.addEventListener('click', function () { dialog.close(); });
        dialog.appendChild(done);
        dialog.addEventListener('close', function () { dialog.remove(); });
        document.body.appendChild(dialog);
        dialog.showModal();
    };

    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('[data-sp-privacy]')) {
            e.preventDefault();
            window.smokepanePrivacy();
        }
    });

    if (document.body) apply();
    else document.addEventListener('DOMContentLoaded', apply);
})();
