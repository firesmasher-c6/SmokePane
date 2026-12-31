@php
    $M = \Pterodactyl\Services\Smokepane\Menu::class;
    $saved = $M::config()['sidebars']['admin'] ?? null;
@endphp
@if ($saved)
<script>
(function () {
    var nav = document.querySelector('.sp-nav'), layout = @json($M::layout('admin'));
    var base = {!! json_encode(rtrim(parse_url(route('admin.index'), PHP_URL_PATH), '/'), JSON_HEX_TAG) !!};
    var links = {};
    nav.querySelectorAll('a').forEach(function (a) { links[a.pathname.slice(base.length).replace(/^\/|\/$/g, '') || 'index'] = a; });
    nav.textContent = '';
    layout.forEach(function (group) {
        var nodes = [];
        group.items.forEach(function (item) {
            var a = links[item.key];
            if (item.url) {
                a = document.createElement('a');
                a.href = item.url;
                if (item.url.charAt(0) !== '/') { a.target = '_blank'; a.rel = 'noreferrer'; }
                a.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="' + @json($M::ICONS['link']) + '"/></svg> <span></span>';
            }
            if (!a || item.hidden) return;
            if (item.label) {
                a.title = item.label;
                var text = a.querySelector('span');
                if (text) text.textContent = item.label;
                else {
                    Array.prototype.slice.call(a.childNodes).forEach(function (n) { if (n.nodeType === 3) n.remove(); });
                    a.append(' ' + item.label);
                }
            }
            nodes.push(a);
        });
        if (!nodes.length) return;
        var box = nav;
        if (group.label) {
            box = document.createElement('div');
            box.className = 'sp-group';
            box.dataset.group = group.label;
            box.innerHTML = '<p><button type="button" class="sp-fold-btn" aria-expanded="true"></button></p>';
            box.querySelector('button').textContent = group.label;
            nav.append(box);
        }
        nodes.forEach(function (n) { box.append(n); });
    });
})();
</script>
@endif
