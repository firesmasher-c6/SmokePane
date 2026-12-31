/* Confirmation and notice popups for the client area and admin panel.
   smokepaneDialog({ title, message, confirm, danger, type, notice }) resolves to true or false.
   With `type`, the confirm button unlocks once that exact text is entered. */
(function () {
    var style = document.createElement('style');
    style.textContent = 'dialog.sp-dialog{width:min(440px,92vw);margin:auto;padding:20px;border:1px solid rgba(255,255,255,.14);border-radius:calc(16px * var(--sp-radius,1));background:rgb(var(--sp-surface,17 17 19));color:rgb(var(--sp-text,250 250 250));text-align:left}' +
        'dialog.sp-dialog::backdrop{background:rgba(0,0,0,.65)}' +
        '.sp-dialog h2{margin:0 0 8px;font-size:18px;color:inherit;overflow-wrap:anywhere}' +
        '.sp-dialog p{margin:0 0 14px;font-size:14px;color:rgb(var(--sp-mute,161 161 170));overflow-wrap:anywhere}' +
        '.sp-dialog label{display:block;margin:0 0 14px;font-size:13px;font-weight:400;overflow-wrap:anywhere}' +
        '.sp-dialog code{padding:1px 5px;border-radius:5px;background:rgba(0,0,0,.4);color:inherit;user-select:all}' +
        '.sp-dialog input{display:block;width:100%;min-height:40px;margin-top:8px;padding:0 12px;border:1px solid rgba(255,255,255,.18);border-radius:10px;background:rgba(0,0,0,.35);color:inherit}' +
        '.sp-dialog footer{display:flex;justify-content:flex-end;gap:8px}' +
        '.sp-dialog footer button{min-height:38px;padding:0 16px;border:1px solid rgba(255,255,255,.16);border-radius:10px;background:transparent;color:inherit;font-weight:600}' +
        '.sp-dialog footer button[value=ok]{border-color:transparent;background:rgb(var(--sp-primary,250 250 250));color:rgb(var(--sp-on-primary,9 9 11))}' +
        '.sp-dialog footer button[value=ok][data-danger]{background:#dc2626;color:#fff}' +
        '.sp-dialog footer button:disabled{opacity:.4;cursor:not-allowed}';
    document.head.appendChild(style);

    window.smokepaneDialog = function (options) {
        return new Promise(function (resolve) {
            function make(tag, text) {
                var el = document.createElement(tag);
                if (text) el.textContent = text;
                return el;
            }
            var dialog = make('dialog'), form = make('form'), footer = make('footer'), input = null;
            var ok = make('button', options.confirm || 'OK');
            dialog.className = 'sp-dialog';
            dialog.setAttribute('aria-label', options.title);
            form.method = 'dialog';
            form.appendChild(make('h2', options.title));
            if (options.message) form.appendChild(make('p', options.message));
            if (options.type) {
                var label = make('label', 'Type ');
                label.appendChild(make('code', options.type));
                label.appendChild(document.createTextNode(' to confirm'));
                input = make('input');
                input.autocomplete = 'off';
                input.spellcheck = false;
                input.addEventListener('input', function () { ok.disabled = input.value !== options.type; });
                label.appendChild(input);
                form.appendChild(label);
                ok.disabled = true;
            }
            ok.value = 'ok';
            if (options.danger) ok.setAttribute('data-danger', '');
            // The confirm button comes first in the form, so Enter in the field submits it.
            footer.style.flexDirection = 'row-reverse';
            footer.style.justifyContent = 'flex-start';
            footer.appendChild(ok);
            if (!options.notice) {
                var cancel = make('button', 'Cancel');
                cancel.type = 'button';
                cancel.addEventListener('click', function () { dialog.close(); });
                footer.appendChild(cancel);
            }
            form.appendChild(footer);
            dialog.appendChild(form);
            dialog.addEventListener('close', function () {
                dialog.remove();
                resolve(dialog.returnValue === 'ok');
            });
            // Keeps Escape from also closing whatever is underneath.
            dialog.addEventListener('keydown', function (e) { e.stopPropagation(); });
            document.body.appendChild(dialog);
            dialog.showModal();
            (input || (options.danger && footer.lastChild) || ok).focus();
        });
    };
})();
