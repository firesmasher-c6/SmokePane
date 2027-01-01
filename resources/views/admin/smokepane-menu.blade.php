@extends('layouts.admin')

@section('title')
    Menus &amp; Footer
@endsection

@section('content-header')
    <h1>Menus &amp; Footer<small>Arrange every sidebar and edit the footer.</small></h1>
@endsection

@section('content')
<form class="ax" id="mn" method="POST" action="{{ route('admin.smokepane.menu') }}">
    {!! csrf_field() !!}
    <input type="hidden" name="menu">
    <div class="mn-bar">
        <div class="ax-chips">
            @foreach (\Pterodactyl\Services\Smokepane\Menu::SIDEBARS as $key => $title)
                <label><input type="radio" name="mn_tab" value="{{ $key }}" {{ $loop->first ? 'checked' : '' }}><span>{{ $title }}</span></label>
            @endforeach
        </div>
        <button type="button" class="btn btn-default" data-add="restore">Restore this sidebar</button>
    </div>
    <p class="ax-help">Click to rename. Right-click (or press ⋯) for more. Drag to move.</p>
    <div class="mn-mock">
        <aside class="mn-side" aria-label="Sidebar preview">
            <div class="mn-brand">{{ config('app.name') }}</div>
            <div id="mn-groups"></div>
        </aside>
        <div class="mn-page">
            <div class="mn-blank"><p class="ax-help">Dimmed and crossed-out items are hidden from users. Pages also stay hidden from users without permission to see them.</p></div>
            <footer class="mn-footer" id="mn-footer" aria-label="Footer preview"></footer>
        </div>
    </div>
    <div class="mn-pop" id="mn-pop" role="menu" hidden></div>
    <div class="ax-save">
        <!-- Save comes first so that pressing Enter saves. -->
        <button type="submit" class="btn btn-primary">Save changes</button>
        <button type="submit" class="btn btn-default" name="reset" value="1" data-reset>Reset everything</button>
    </div>
</form>
@include('admin.smokepane-style')
<style>
    .ax-save [data-reset] { order: -1; }
    .mn-bar { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
    .mn-mock { display: grid; grid-template-columns: 272px minmax(0, 1fr); margin-top: 16px; border: 1px solid var(--line-2); border-radius: 16px; overflow: hidden; background: var(--bg); }
    .mn-side { padding: 0 12px 16px; border-right: 1px solid var(--line); }
    .mn-brand { height: 64px; display: flex; align-items: center; padding: 0 12px; margin: 0 -12px 8px; border-bottom: 1px solid var(--line); font: 700 17px 'Syne', system-ui, sans-serif; }
    .mn-group { padding-bottom: 8px; min-height: 32px; }
    .mn-head, .mn-item { position: relative; display: flex; align-items: center; gap: 12px; border-radius: 10px; cursor: pointer; }
    .mn-head { min-height: 36px; padding: 8px 12px 0; font-size: 12px; color: var(--mute); }
    .mn-item { min-height: 40px; margin-bottom: 4px; padding: 0 8px 0 13px; color: var(--mute); font-weight: 500; }
    .mn-head:hover, .mn-item:hover { background: rgb(255 255 255 / .08); color: var(--bone); }
    .mn-item svg { flex: none; }
    .mn-label { flex: 1; min-width: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
    #mn { padding: 20px; background: rgb(17 17 19 / .94); border: 1px solid var(--line); border-radius: 16px; }
    .mn-bar .ax-chips { display: inline-flex; flex-wrap: wrap; gap: 4px; padding: 4px; border: 1px solid var(--line-2); border-radius: 12px; }
    .mn-bar .ax-chips label { position: relative; margin: 0; cursor: pointer; }
    .mn-bar .ax-chips input { position: absolute; opacity: 0; }
    .mn-bar .ax-chips span { display: block; padding: 7px 14px; border-radius: 8px; color: var(--mute); }
    .mn-bar .ax-chips input:checked + span { background: var(--bone); color: var(--bg); }
    .mn-bar .ax-chips input:focus-visible + span { outline: 2px solid var(--bone); outline-offset: 2px; }
    .mn-server { display: flex; align-items: center; gap: 10px; min-height: 34px; padding: 0 8px 0 13px; color: var(--mute); }
    .mn-server b { display: grid; place-items: center; width: 22px; height: 22px; border-radius: 6px; background: rgb(255 255 255 / .08); font-size: 10px; }
    .mn-tag { font-size: 11px; white-space: nowrap; }
    .mn-off { opacity: .4; text-decoration: line-through; }
    .mn-over { box-shadow: 0 -2px 0 var(--bone); }
    .mn-more, .mn-plus { border: 0; background: transparent; color: var(--mute); border-radius: 8px; min-width: 32px; min-height: 32px; }
    .mn-more { opacity: 0; }
    :is(.mn-head, .mn-item, .mn-flink, .mn-ftext):is(:hover, :focus-within) .mn-more { opacity: 1; }
    @media (hover: none) { .mn-more { opacity: 1; } }
    .mn-plus { width: 100%; border: 1px dashed var(--line-2); margin-top: 8px; }
    .mn-edit { flex: 1; min-width: 0; background: var(--panel); color: var(--bone); border: 1px solid var(--line-2); border-radius: 6px; padding: 4px 8px; font: inherit; }
    .mn-page { display: flex; flex-direction: column; min-width: 0; }
    .mn-blank { flex: 1; padding: 32px; display: grid; gap: 16px; align-content: start; }
    .mn-blank i { display: block; height: 72px; border-radius: 14px; background: rgb(255 255 255 / .04); }
    .mn-blank i:first-child { height: 24px; width: 40%; }
    .mn-footer { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 16px; padding: 16px 32px; border-top: 1px solid var(--line); font-size: 12px; color: var(--mute); }
    .mn-ftext, .mn-flink { display: flex; align-items: center; gap: 4px; min-height: 32px; cursor: pointer; }
    .mn-footer .mn-plus { width: auto; margin: 0; padding: 0 12px; }
    .mn-pop { position: fixed; z-index: 2000; width: 240px; max-height: 70vh; overflow-y: auto; padding: 6px; background: var(--panel); border: 1px solid var(--line-2); border-radius: 12px; box-shadow: 0 16px 40px rgb(0 0 0 / .6); }
    .mn-pop[hidden] { display: none; }
    .mn-pop > button { display: block; width: 100%; padding: 8px 10px; border: 0; border-radius: 8px; background: transparent; color: var(--bone); text-align: left; }
    .mn-pop > button:hover, .mn-pop > button:focus-visible { background: rgb(255 255 255 / .1); }
    .mn-icons { display: grid; grid-template-columns: repeat(6, 1fr); gap: 2px; padding: 6px 0; border-top: 1px solid var(--line); }
    .mn-icons button { height: 34px; padding: 0; border: 0; border-radius: 8px; background: transparent; color: var(--bone); }
    .mn-icons button:hover { background: rgb(255 255 255 / .12); }
    .mn-footer .foot-btn { padding: 0 6px 0 12px; }
    .mn-dialog { width: min(440px, 94vw); max-height: 90vh; overflow-y: auto; padding: 20px; background: var(--panel); color: var(--bone); border: 1px solid var(--line-2); border-radius: 16px; }
    .mn-dialog::backdrop { background: rgb(0 0 0 / .65); }
    .mn-dialog label { display: grid; gap: 6px; margin: 12px 0 0; }
    .mn-presets, .mn-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .mn-actions { justify-content: flex-end; }
    .mn-preview { display: grid; place-items: center; min-height: 64px; margin: 14px 0 8px; border: 1px dashed var(--line-2); border-radius: 10px; }
    .mn-error { color: #f87171; }
    @media (max-width: 767px) { .mn-mock { grid-template-columns: 1fr; } .mn-side { border-right: 0; } }
</style>
@endsection

@section('footer-scripts')
    @parent
    <script>
    (function () {
        var data = @json($data), names = @json($names), icons = @json(array_keys(\Pterodactyl\Services\Smokepane\Menu::ICONS));
        var realPaths = @json(\Pterodactyl\Services\Smokepane\Menu::REAL), off = @json($off), servers = @json($servers, JSON_HEX_TAG | JSON_HEX_AMP);
        var defaults = {!! json_encode($defaults, JSON_HEX_TAG | JSON_HEX_AMP) !!};
        var form = document.getElementById('mn'), box = document.getElementById('mn-groups'), footer = document.getElementById('mn-footer'), pop = document.getElementById('mn-pop');
        var paths = @json(\Pterodactyl\Services\Smokepane\Menu::ICONS);
        var tab = 'dashboard', dragged = null;
        var guess = { dashboard: 'home', servers: 'globe', admin: 'shield', privacy: 'shield', back: 'home', Console: 'chat', Players: 'heart', Databases: 'book', databases: 'book', Network: 'globe', Subdomains: 'link', Proxies: 'link', Settings: 'life', settings: 'life' };
        // The admin sidebar on this page already holds the real icons, so copy them.
        var real = {};
        document.querySelectorAll('.sp-nav a').forEach(function (a) {
            var svg = a.querySelector('svg'), key = (a.pathname.split('/admin')[1] || '').replace(/^\/|\/$/g, '') || 'index';
            if (svg) real[key] = svg.cloneNode(true);
        });

        function el(tag, props, kids) {
            var node = Object.assign(document.createElement(tag), props || {});
            (kids || []).forEach(function (k) { node.append(k); });
            return node;
        }
        function svg(name, d) {
            var ns = 'http://www.w3.org/2000/svg', s = document.createElementNS(ns, 'svg'), p = document.createElementNS(ns, 'path');
            [['viewBox', '0 0 24 24'], ['width', 18], ['height', 18], ['fill', 'none'], ['stroke', 'currentColor'], ['stroke-width', 2], ['stroke-linecap', 'round'], ['stroke-linejoin', 'round'], ['aria-hidden', 'true']].forEach(function (a) { s.setAttribute(a[0], a[1]); });
            p.setAttribute('d', d || paths[name] || paths.link);
            s.append(p);
            return s;
        }
        function changed() { form.dispatchEvent(new Event('input')); draw(); }
        function move(list, from, to) {
            if (to < 0 || to >= list.length) return;
            list.splice(to, 0, list.splice(from, 1)[0]);
            changed();
        }
        function close() { pop.hidden = true; }
        function open(x, y, entries, extra) {
            pop.textContent = '';
            entries.forEach(function (e) {
                pop.append(el('button', { type: 'button', textContent: e[0], onclick: function (ev) { ev.stopPropagation(); close(); e[1](); } }));
            });
            if (extra) pop.append(extra);
            pop.hidden = false;
            pop.style.left = Math.max(8, Math.min(x, innerWidth - pop.offsetWidth - 8)) + 'px';
            pop.style.top = Math.max(8, Math.min(y, innerHeight - pop.offsetHeight - 8)) + 'px';
            var first = pop.querySelector('button');
            if (first) first.focus();
        }
        // Swaps a label for a text box until Enter or blur. Escape cancels.
        function edit(target, object, key, placeholder, max) {
            var done = false, i = el('input', { className: 'mn-edit', value: object[key] || '', placeholder: placeholder, maxLength: max || 40 });
            i.setAttribute('aria-label', placeholder);
            function finish(keep) {
                if (done) return;
                done = true;
                if (keep) object[key] = i.value.trim();
                changed();
            }
            i.onblur = function () { finish(true); };
            i.onkeydown = function (e) {
                if (e.key === 'Enter' || e.key === 'Escape') { e.preventDefault(); finish(e.key === 'Enter'); }
            };
            i.onclick = function (e) { e.stopPropagation(); };
            var holder = target.closest('[draggable]'); if (holder) holder.draggable = false;
            target.replaceWith(i);
            i.focus();
            i.select();
        }
        function wire(node, rename, menu) {
            node.tabIndex = 0;
            var more = el('button', { type: 'button', className: 'mn-more', textContent: '⋯' });
            more.setAttribute('aria-label', 'Options');
            more.onclick = function (e) { e.stopPropagation(); var r = more.getBoundingClientRect(); menu(r.left, r.bottom); };
            node.append(more);
            node.onclick = function () { rename(); };
            node.oncontextmenu = function (e) { e.preventDefault(); menu(e.clientX, e.clientY); };
            node.onkeydown = function (e) { if (e.target === node && e.key === 'Enter') { e.preventDefault(); rename(); } };
        }
        function drop(target, items, index) {
            target.ondragover = function (e) { if (dragged) { e.preventDefault(); e.stopPropagation(); target.classList.add('mn-over'); } };
            target.ondragleave = function () { target.classList.remove('mn-over'); };
            target.ondrop = function (e) {
                if (!dragged) return;
                e.preventDefault();
                e.stopPropagation();
                var item = dragged.items.splice(dragged.index, 1)[0];
                items.splice(index === null ? items.length : index, 0, item);
                dragged = null;
                changed();
            };
        }
        function addLink(items, at) {
            items.splice(at, 0, { key: 'link:' + Date.now().toString(36), label: 'New link', url: '' });
            changed();
        }
        function row(groups, g, i) {
            var items = groups[g].items, item = items[i], custom = item.key.indexOf('link:') === 0;
            var fallback = custom ? 'Custom link' : names[tab][item.key];
            var icon = item.icon ? svg(item.icon) : (tab === 'admin' && real[item.key] ? real[item.key].cloneNode(true) : svg(guess[item.key] || (custom ? 'link' : 'book'), realPaths[item.key]));
            var label = el('span', { className: 'mn-label', textContent: item.label || fallback });
            var line = el('div', { className: 'mn-item' + (item.hidden ? ' mn-off' : ''), draggable: true }, [icon, label]);
            function rename() { if (label.isConnected) edit(label, item, 'label', fallback); }
            if (tab === 'server' && off.indexOf(item.key) > -1) line.append(el('span', { className: 'mn-tag', textContent: 'Off in Add-ons' }));
            wire(line, rename, function (x, y) {
                var list = [['Rename', rename]], extra = null;
                if (custom) list.push(['Edit address', function () { edit(label, item, 'url', 'https://… or /path', 500); }]);
                if (item.label && !custom) list.push(['Use default name', function () { delete item.label; changed(); }]);
                if (item.key !== 'smokepane/menu') list.push([item.hidden ? 'Show' : 'Hide', function () { item.hidden = !item.hidden; changed(); }]);
                list.push(['Move up', function () {
                    if (i) return move(items, i, i - 1);
                    if (groups[g - 1]) { groups[g - 1].items.push(items.shift()); changed(); }
                }], ['Move down', function () {
                    if (items[i + 1]) return move(items, i, i + 1);
                    if (groups[g + 1]) { groups[g + 1].items.unshift(items.pop()); changed(); }
                }], ['Add link below', function () { addLink(items, i + 1); }]);
                if (custom) list.push(['Remove link', function () { items.splice(i, 1); changed(); }]);
                if (tab !== 'admin' && item.key !== 'servers') {
                    extra = el('div', { className: 'mn-icons' }, Object.keys(paths).map(function (n) {
                        var b = el('button', { type: 'button', title: n, onclick: function () { item.icon = n; close(); changed(); } }, [svg(n)]);
                        b.setAttribute('aria-label', n + ' icon');
                        return b;
                    }));
                    if (item.icon) list.push(['Use default icon', function () { delete item.icon; changed(); }]);
                }
                open(x, y, list, extra);
            });
            line.ondragstart = function (e) { dragged = { items: items, index: i }; e.dataTransfer.setData('text', item.key); };
            line.ondragend = function () { dragged = null; };
            drop(line, items, i);
            if (item.key !== 'servers' || !servers.length) return line;
            return el('div', {}, [line].concat(servers.map(function (name) {
                return el('div', { className: 'mn-server' }, [el('b', { textContent: name.slice(0, 2).toUpperCase() }), el('span', { className: 'mn-label', textContent: name })]);
            })));
        }
        function draw() {
            var groups = data.sidebars[tab];
            box.textContent = '';
            groups.forEach(function (group, g) {
                var label = el('span', { className: 'mn-label', textContent: group.label || '(no heading)' });
                var head = el('div', { className: 'mn-head' }, [label]);
                function rename() { if (label.isConnected) edit(label, group, 'label', 'Group heading'); }
                wire(head, rename, function (x, y) {
                    var list = [['Rename heading', rename], ['Move group up', function () { move(groups, g, g - 1); }], ['Move group down', function () { move(groups, g, g + 1); }], ['Add link', function () { addLink(group.items, group.items.length); }], ['Add group below', function () { groups.splice(g + 1, 0, { label: 'New group', items: [] }); changed(); }]];
                    if (groups.length > 1) list.push(['Remove group, keep items', function () {
                        var rest = groups.splice(g, 1)[0].items, into = groups[Math.max(g - 1, 0)];
                        into.items = into.items.concat(rest);
                        changed();
                    }]);
                    open(x, y, list);
                });
                var card = el('div', { className: 'mn-group' }, [head]);
                group.items.forEach(function (_, i) { card.append(row(groups, g, i)); });
                drop(card, group.items, null);
                box.append(card);
            });
            box.append(el('button', { type: 'button', className: 'mn-plus', textContent: '+ Add group', onclick: function () { groups.push({ label: 'New group', items: [] }); changed(); } }));
            drawFooter();
        }
        function drawFooter() {
            var f = data.footer, list = f.links;
            footer.textContent = '';
            var shown = el('span', { textContent: (f.text || '(no footer text)').split('{year}').join(new Date().getFullYear()).split('{name}').join(@json(config('app.name'))) });
            var holder = el('div', { className: 'mn-ftext' }, [shown]);
            function editText() { if (shown.isConnected) edit(shown, f, 'text', 'Footer text, {year} and {name} work', 200); }
            function toggle() { f.account = !f.account; changed(); }
            wire(holder, editText, function (x, y) { open(x, y, [['Edit text', editText], [f.account ? 'Hide Account link' : 'Show Account link', toggle]]); });
            footer.append(holder);
            if (f.account) {
                var account = el('div', { className: 'mn-flink' }, [el('span', { textContent: 'Account' })]);
                var accountMenu = function (x, y) { open(x, y, [['Hide Account link', toggle]]); };
                wire(account, function () { var r = account.getBoundingClientRect(); accountMenu(r.left, r.bottom); }, accountMenu);
                account.onclick = function (e) { e.stopPropagation(); accountMenu(e.clientX, e.clientY); };
                footer.append(account);
            }
            list.forEach(function (link, i) {
                var isButton = link.style === 'button';
                var node = el('div', { className: 'mn-flink' + (isButton ? ' foot-btn' : ''), title: link.url, draggable: true });
                if (isButton) { node.style.background = link.color; node.style.color = textOn(link.color); }
                if (link.icon) node.append(svg(link.icon));
                node.append(el('span', { textContent: link.label || 'Unnamed' }));
                function change() { linkDialog(link, function (next) { list[i] = next; changed(); }); }
                wire(node, change, function (x, y) {
                    open(x, y, [['Edit', change], ['Move left', function () { move(list, i, i - 1); }], ['Move right', function () { move(list, i, i + 1); }], ['Duplicate', function () { if (list.length < 10) { list.splice(i + 1, 0, Object.assign({}, link)); changed(); } }], ['Remove', function () { list.splice(i, 1); changed(); }]]);
                });
                node.ondragstart = function (e) { dragged = { items: list, index: i }; e.dataTransfer.setData('text', link.label); };
                node.ondragend = function () { dragged = null; };
                drop(node, list, i);
                // Footer links must never be dropped into a sidebar, or sidebar items here.
                var accept = node.ondragover;
                node.ondragover = function (e) { if (dragged && dragged.items === list) accept(e); };
                footer.append(node);
            });
            if (list.length < 10) footer.append(el('button', { type: 'button', className: 'mn-plus', textContent: '+ Button', onclick: function () {
                linkDialog({ label: '', url: '', style: 'button', icon: 'link', color: '#27272a' }, function (next) { list.push(next); changed(); });
            } }));
            if (!f.account) footer.append(el('button', { type: 'button', className: 'mn-plus', textContent: '+ Account', onclick: toggle }));
        }
        function textOn(hex) {
            var c = [1, 3, 5].map(function (i) { return parseInt(hex.slice(i, i + 2), 16); });
            return 0.299 * c[0] + 0.587 * c[1] + 0.114 * c[2] > 150 ? '#09090b' : '#ffffff';
        }
        // Lives on <body> so that Enter here does not submit the menu form.
        function linkDialog(link, done) {
            var d = Object.assign({ icon: '', color: '#27272a' }, link);
            var presets = [['Discord', 'chat', '#5865f2'], ['Website', 'globe', '#27272a'], ['Store', 'cart', '#15803d'], ['Status', 'bell', '#b45309'], ['Support', 'life', '#0f766e'], ['Docs', 'book', '#1d4ed8']];
            var label = el('input', { className: 'form-control', value: d.label, maxLength: 40, placeholder: 'Join our Discord' });
            var url = el('input', { className: 'form-control', value: d.url, maxLength: 500, placeholder: 'https://discord.gg/yourcode' });
            var style = el('select', { className: 'form-control' }, [el('option', { value: 'button', textContent: 'Button' }), el('option', { value: '', textContent: 'Text link' })]);
            var icon = el('select', { className: 'form-control' }, [el('option', { value: '', textContent: 'No icon' })].concat(Object.keys(paths).map(function (n) { return el('option', { value: n, textContent: n }); })));
            var color = el('input', { type: 'color', className: 'form-control', value: d.color });
            style.value = d.style || '';
            icon.value = d.icon || '';
            var preview = el('div', { className: 'mn-preview' }), error = el('p', { className: 'mn-error', role: 'alert' });
            function show() {
                var a = el('span', { className: style.value ? 'foot-btn' : '' });
                if (style.value) { a.style.background = color.value; a.style.color = textOn(color.value); }
                if (icon.value) a.append(svg(icon.value), ' ');
                a.append(label.value || 'Preview');
                preview.textContent = '';
                preview.append(a);
                color.disabled = !style.value;
            }
            function field(text, input) { return el('label', {}, [text, input]); }
            var chips = el('div', { className: 'mn-presets' }, presets.map(function (p) {
                return el('button', { type: 'button', className: 'btn btn-default', textContent: p[0], onclick: function () {
                    if (!label.value) label.value = p[0];
                    style.value = 'button'; icon.value = p[1]; color.value = p[2]; show();
                } });
            }));
            var dialog = el('dialog', { className: 'mn-dialog' });
            function save() {
                var name = label.value.trim(), address = url.value.trim();
                if (/^(discord\.gg|discord\.com|www\.)/i.test(address)) address = 'https://' + address;
                if (!name || !/^(https?:\/\/[^\s\/]\S*|\/(?!\/)\S*)$/i.test(address)) {
                    error.textContent = 'Enter a name and a link starting with https:// or /.';
                    return;
                }
                var next = { label: name, url: address };
                if (icon.value) next.icon = icon.value;
                if (style.value) { next.style = 'button'; next.color = color.value; }
                dialog.close();
                done(next);
            }
            dialog.append(el('h4', { textContent: link.label ? 'Edit footer button' : 'New footer button' }), chips, field('Text', label), field('Opens this link', url), field('Style', style), field('Icon', icon), field('Color', color), preview, error,
                el('div', { className: 'mn-actions' }, [el('button', { type: 'button', className: 'btn btn-default', textContent: 'Cancel', onclick: function () { dialog.close(); } }), el('button', { type: 'button', className: 'btn btn-primary', textContent: 'Done', onclick: save })]));
            dialog.oninput = show;
            dialog.onkeydown = function (e) { if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); save(); } };
            dialog.onclose = function () { dialog.remove(); };
            document.body.append(dialog);
            show();
            dialog.showModal();
            label.focus();
        }
        form.addEventListener('change', function (e) {
            if (e.target.name === 'mn_tab') { tab = e.target.value; close(); draw(); }
        });
        form.addEventListener('click', function (e) {
            if (e.target.dataset.add === 'restore') { data.sidebars[tab] = JSON.parse(JSON.stringify(defaults[tab])); changed(); }
            if (e.target.hasAttribute('data-reset') && !confirm('Reset every sidebar and the footer?')) e.preventDefault();
        });
        document.addEventListener('click', function (e) { if (!pop.contains(e.target)) close(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
        window.addEventListener('scroll', close, { passive: true });
        form.addEventListener('submit', function (e) {
            var bad = [];
            Object.keys(data.sidebars).forEach(function (k) {
                data.sidebars[k].forEach(function (g) {
                    g.items.forEach(function (i) { if (i.key.indexOf('link:') === 0) bad.push(i); });
                });
            });
            bad = bad.concat(data.footer.links).filter(function (l) { return !(l.label || '').trim() || !/^(https?:\/\/|\/(?!\/))\S*$/i.test((l.url || '').trim()); });
            if (bad.length && !(e.submitter && e.submitter.name === 'reset')) {
                e.preventDefault();
                alert('Every custom link needs a name and an address starting with https:// or /.');
                return;
            }
            form.elements.menu.value = JSON.stringify(data);
        });
        draw();
    })();
    </script>
@endsection
