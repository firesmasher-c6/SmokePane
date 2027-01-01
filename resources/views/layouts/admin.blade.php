<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <title>{{ config('app.name', 'Pterodactyl') }} - @yield('title')</title>
        <meta content="width=device-width, initial-scale=1" name="viewport">
        <meta name="_token" content="{{ csrf_token() }}">

        <link rel="apple-touch-icon" sizes="180x180" href="/favicons/apple-touch-icon.png">
        <link rel="icon" type="image/png" href="/favicons/favicon-32x32.png" sizes="32x32">
        <link rel="icon" type="image/png" href="/favicons/favicon-16x16.png" sizes="16x16">
        <link rel="manifest" href="/favicons/manifest.json">
        <link rel="mask-icon" href="/favicons/safari-pinned-tab.svg" color="#bc6e3c">
        <link rel="shortcut icon" href="/favicons/favicon.ico">
        <meta name="msapplication-config" content="/favicons/browserconfig.xml">
        <meta name="theme-color" content="#09090b">

        @include('layouts.scripts')

        @section('scripts')
            {!! Theme::css('vendor/select2/select2.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/bootstrap/bootstrap.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/adminlte/admin.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/adminlte/colors/skin-blue.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/sweetalert/sweetalert.min.css?t={cache-version}') !!}
            {!! Theme::css('vendor/animate/animate.min.css?t={cache-version}') !!}
            {!! Theme::css('css/pterodactyl.css?t={cache-version}') !!}
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/ionicons/2.0.1/css/ionicons.min.css">

            <!--[if lt IE 9]>
            <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
            <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
            <![endif]-->
            <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500;600&family=Instrument+Sans:wght@400;500;600;700&family=Syne:wght@600;700;800&display=swap">
            <link rel="stylesheet" href="/themes/pterodactyl/css/smokepane-admin.css?v=20">
            <style>{!! \Pterodactyl\Services\Smokepane\Appearance::adminCss() !!}</style>
        @show
    </head>
    <body class="skin-blue">
        <script>try { if (localStorage.getItem('smokepane:admin-sidebar') === 'collapsed') document.body.classList.add('sp-rail'); } catch (e) {}</script>
        <div class="wrapper">
            <header class="sp-top">
                <button type="button" data-sp-drawer aria-label="Open navigation" aria-controls="sp-side" aria-expanded="false"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
                <span>{{ config('app.name', 'Pterodactyl') }}</span>
            </header>
            <div class="sp-scrim" data-sp-close></div>
            <aside class="sp-side" id="sp-side">
                <div class="sp-head">
                    <a href="{{ route('index') }}" class="sp-brand"><img src="{{ \Pterodactyl\Http\Controllers\Admin\SmokepaneController::config()['logo'] ?: '/assets/svgs/pterodactyl.svg' }}" alt="" width="28" height="28" style="object-fit:contain"><span>{{ config('app.name', 'Pterodactyl') }}</span></a>
                    <button type="button" class="sp-collapse" data-sp-collapse title="Toggle sidebar" aria-label="Toggle sidebar"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/></svg></button>
                </div>
                <nav class="sp-nav">
                <a href="{{ route('admin.index') }}" title="Overview" class="{{ Route::currentRouteName() === 'admin.index' ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Overview</span></a>
                <div class="sp-group" data-group="Infrastructure">
                    <p><button type="button" class="sp-fold-btn" aria-expanded="true">Infrastructure</button></p>
                    <a href="{{ route('admin.servers') }}" title="Servers" class="{{ starts_with(Route::currentRouteName(), 'admin.servers') ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.700l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.700l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.700zM3.300 7 12 12l8.700-5M12 22V12"/></svg><span>Servers</span></a>
                    <a href="{{ route('admin.nodes') }}" title="Nodes" class="{{ starts_with(Route::currentRouteName(), 'admin.nodes') ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><path d="M6 6h.01M6 18h.01"/></svg><span>Nodes</span></a>
                    <a href="{{ route('admin.locations') }}" title="Locations" class="{{ starts_with(Route::currentRouteName(), 'admin.locations') ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20z"/></svg><span>Locations</span></a>
                    <a href="{{ route('admin.databases') }}" title="Databases" class="{{ starts_with(Route::currentRouteName(), 'admin.databases') ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.700 4 3 9 3s9-1.300 9-3V5M3 12c0 1.700 4 3 9 3s9-1.300 9-3"/></svg><span>Databases</span></a>
                    <a href="{{ route('admin.mounts') }}" title="Mounts" class="{{ starts_with(Route::currentRouteName(), 'admin.mounts') ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12H2M5.500 5.100 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.500-6.900A2 2 0 0 0 16.800 4H7.200a2 2 0 0 0-1.700 1.100zM6 16h.01M10 16h.01"/></svg><span>Mounts</span></a>
                </div>
                <div class="sp-group" data-group="Eggs">
                    <p><button type="button" class="sp-fold-btn" aria-expanded="true">Eggs</button></p>
                    <a href="{{ route('admin.nests') }}" title="Nests" class="{{ starts_with(Route::currentRouteName(), 'admin.nests') ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 2 10 5-10 5L2 7zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg><span>Nests</span></a>
                    @if (Route::has('admin.smokepane'))
                    <a href="{{ route('admin.smokepane.eggs') }}" title="Egg Catalog" class="{{ Route::currentRouteName() === 'admin.smokepane.eggs' ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c-3.5 0-7 6-7 11a7 7 0 0 0 14 0c0-5-3.5-11-7-11z"/></svg><span>Egg Catalog</span></a>
                    @endif
                </div>
                <div class="sp-group" data-group="People and access">
                    <p><button type="button" class="sp-fold-btn" aria-expanded="true">People and access</button></p>
                    <a href="{{ route('admin.users') }}" title="Users" class="{{ starts_with(Route::currentRouteName(), 'admin.users') ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.900M16 3.100a4 4 0 0 1 0 7.800"/></svg><span>Users</span></a>
                    @if (Route::has('admin.smokepane') && \Pterodactyl\Services\Smokepane\Roles::of(Auth::user()) === null)
                    <a href="{{ route('admin.smokepane.roles') }}" title="Admin Roles" class="{{ Route::currentRouteName() === 'admin.smokepane.roles' ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg><span>Admin Roles</span></a>
                    @endif
                    @if (Route::has('admin.smokepane'))
                    <a href="{{ route('admin.smokepane.rules') }}" title="SSO Rules" class="{{ Route::currentRouteName() === 'admin.smokepane.rules' ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3v12M18 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6 21a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM18 9a9 9 0 0 1-9 9"/></svg><span>SSO Rules</span></a>
                    @endif
                </div>
                <div class="sp-group" data-group="Theme">
                    <p><button type="button" class="sp-fold-btn" aria-expanded="true">Theme</button></p>
                    @if (Route::has('admin.smokepane'))
                    <a href="{{ route('admin.smokepane.appearance') }}" title="Panel Appearance" class="{{ Route::currentRouteName() === 'admin.smokepane.appearance' ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 0 18c1 0 1.5-.7 1.5-1.5 0-1.5-1-1.5-.5-2.5.4-.8 1.2-1 2-1h2a4 4 0 0 0 4-4c0-5-4-9-9-9zM7.5 11h.01M10 7h.01M15 7.5h.01"/></svg><span>Panel Appearance</span></a>
                    @endif
                    @if (Route::has('admin.smokepane.menu'))
                    <a href="{{ route('admin.smokepane.menu') }}" title="Menus &amp; Footer" class="{{ Route::currentRouteName() === 'admin.smokepane.menu' ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg> <span>Menus &amp; Footer</span></a>
                    @endif
                    @if (Route::has('admin.smokepane'))
                    <a href="{{ route('admin.smokepane') }}" title="Add-ons" class="{{ Route::currentRouteName() === 'admin.smokepane' ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 4a2 2 0 0 1 4 0v2h4v4h2a2 2 0 0 1 0 4h-2v6h-5v-2a2 2 0 0 0-4 0v2H4v-5h2a2 2 0 0 0 0-4H4V6h6z"/></svg><span>Add-ons</span></a>
                    @endif
                    @if (Route::has('admin.smokepane'))
                    <a href="{{ route('admin.smokepane.splitter') }}" title="Server Splitter" class="{{ starts_with(Route::currentRouteName(), 'admin.smokepane.splitter') ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h18v6H3zM3 14h18v6H3zM7 7h.01M7 17h.01"/></svg><span>Server Splitter</span></a>
                    @endif
                    @if (Route::has('admin.smokepane'))
                    <a href="{{ route('admin.smokepane.announcements') }}" title="Announcements" class="{{ Route::currentRouteName() === 'admin.smokepane.announcements' ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11v2a1 1 0 0 0 1 1h3l7 5V5L7 10H4a1 1 0 0 0-1 1zM18 9a4 4 0 0 1 0 6"/></svg><span>Announcements</span></a>
                    <a href="{{ route('admin.smokepane.emails') }}" title="Email Templates" class="{{ Route::currentRouteName() === 'admin.smokepane.emails' ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18v14H3zM3 7l9 6 9-6"/></svg><span>Email Templates</span></a>
                    @endif
                </div>
                <div class="sp-group" data-group="System">
                    <p><button type="button" class="sp-fold-btn" aria-expanded="true">System</button></p>
                    <a href="{{ route('admin.settings') }}" title="Settings" class="{{ starts_with(Route::currentRouteName(), 'admin.settings') ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/></svg><span>Settings</span></a>
                    <a href="{{ route('admin.api.index') }}" title="Application API" class="{{ starts_with(Route::currentRouteName(), 'admin.api') ? 'active' : '' }}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7.5" cy="15.5" r="5.500"/><path d="m21 2-9.6 9.600M15.500 7.500l3 3L22 7l-3-3"/></svg><span>Application API</span></a>
                </div>
                </nav>
                @include('admin.smokepane-menu-apply')
                @php $role = \Pterodactyl\Services\Smokepane\Roles::of(Auth::user()); @endphp
                @if ($role !== null)
                    <style>
                        @foreach (['settings', 'api', 'smokepane', 'smokepane/rules', 'smokepane/appearance', 'smokepane/menu', ...array_column(\Pterodactyl\Services\Smokepane\Roles::PERMISSIONS, 1)] as $section)
                            @if (!\Pterodactyl\Services\Smokepane\Roles::can(Auth::user(), \Pterodactyl\Services\Smokepane\Roles::group($section) . '.read'))
                                .sp-nav a[href$="/admin/{{ $section }}"], .content a[href$="/admin/{{ $section }}"] { display: none !important; }
                            @endif
                        @endforeach
                    </style>
                @endif
                <div class="sp-foot">
                    <a href="{{ route('account') }}" class="sp-user" title="Account">
                        <img src="{{ \Pterodactyl\Http\Controllers\Api\Client\SmokepaneAvatarController::url(Auth::user()) }}" alt="" width="32" height="32" style="border-radius:50%;flex:none">
                        <span>{{ Auth::user()->username }}<small>{{ \Pterodactyl\Services\Smokepane\Roles::of(Auth::user())['name'] ?? 'Administrator' }}</small></span>
                    </a>
                    <a href="{{ route('index') }}" title="Exit admin" aria-label="Exit admin"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></a>
                    <a href="{{ route('auth.logout') }}" id="logoutButton" title="Sign out" aria-label="Sign out"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg></a>
                </div>
            </aside>
            <div class="content-wrapper">
                <section class="content-header">
                    @yield('content-header')
                </section>
                <section class="content">
                    <div class="row">
                        <div class="col-xs-12">
                            @if (count($errors) > 0)
                                <div class="alert alert-danger">
                                    There was an error validating the data provided.<br><br>
                                    <ul>
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            @foreach (Alert::getMessages() as $type => $messages)
                                @foreach ($messages as $message)
                                    <div class="alert alert-{{ $type }} alert-dismissable" role="alert">
                                        {{ $message }}
                                    </div>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                    @yield('content')
                </section>
            <footer class="main-footer">
                @php $foot = \Pterodactyl\Services\Smokepane\Menu::config()['footer']; @endphp
                <span>{{ str_replace(['{year}', '{name}'], [date('Y'), config('app.name')], $foot['text']) }}</span>
                @foreach ($foot['links'] as $link)
                    <a href="{{ $link['url'] }}" @if (!str_starts_with($link['url'], '/')) target="_blank" rel="noreferrer" @endif @if (($link['style'] ?? '') === 'button') class="foot-btn" style="background:{{ $link['color'] }};color:{{ \Pterodactyl\Services\Smokepane\Menu::textOn($link['color']) }}" @endif>@if (!empty($link['icon']))<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="margin-right:6px;vertical-align:-2px"><path d="{{ \Pterodactyl\Services\Smokepane\Menu::ICONS[$link['icon']] ?? '' }}"/></svg>@endif{{ $link['label'] }}</a>
                @endforeach
                @if ($foot['account'])
                    <a href="/account">Account</a>
                @endif
            </footer>
            </div>
        </div>
        @section('footer-scripts')
            <script src="/js/keyboard.polyfill.js" type="application/javascript"></script>
            <script>keyboardeventKeyPolyfill.polyfill();</script>

            {!! Theme::js('vendor/jquery/jquery.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/sweetalert/sweetalert.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/bootstrap/bootstrap.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/slimscroll/jquery.slimscroll.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/adminlte/app.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/bootstrap-notify/bootstrap-notify.min.js?t={cache-version}') !!}
            {!! Theme::js('vendor/select2/select2.full.min.js?t={cache-version}') !!}
            {!! Theme::js('js/admin/functions.js?t={cache-version}') !!}
            <script src="/js/autocomplete.js" type="application/javascript"></script>

            @if(Auth::user()->root_admin)
                <script>
                    $('#logoutButton').on('click', function (event) {
                        event.preventDefault();

                        var that = this;
                        swal({
                            title: 'Do you want to log out?',
                            type: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#d9534f',
                            cancelButtonColor: '#d33',
                            confirmButtonText: 'Log out'
                        }, function () {
                             $.ajax({
                                type: 'POST',
                                url: '{{ route('auth.logout') }}',
                                data: {
                                    _token: '{{ csrf_token() }}'
                                },complete: function () {
                                    window.location.href = '{{route('auth.login')}}';
                                }
                        });
                    });
                });
                </script>
            @endif

            <script>
                $(function () {
                    var $b = $('body');
                    function drawer(open) { $b.toggleClass('sp-open', open); $('[data-sp-drawer]').attr('aria-expanded', open); }
                    $('[data-sp-collapse]').on('click', function () {
                        if (window.innerWidth < 768) return drawer(false);
                        var rail = !$b.hasClass('sp-rail');
                        $b.toggleClass('sp-rail', rail);
                        try { localStorage.setItem('smokepane:admin-sidebar', rail ? 'collapsed' : 'expanded'); } catch (e) {}
                    });
                    $('[data-sp-drawer]').on('click', function () { drawer(true); });
                    $('[data-sp-close]').on('click', function () { drawer(false); });
                    $(document).on('keydown', function (e) { if (e.key === 'Escape') drawer(false); });

                    var icons = [[/^(create|new|add)\b/i, 'plus'], [/^(save|update)\b/i, 'check'], [/^(delete|remove|revoke)\b/i, 'trash'], [/^(cancel|close)\b/i, 'times'], [/^import\b/i, 'upload'], [/^export\b/i, 'download']];
                    $('.content button.btn, .content a.btn').each(function () {
                        var $el = $(this), text = $.trim($el.text());
                        if ($el.find('i, svg').length) return;
                        $.each(icons, function (_, i) {
                            if (i[0].test(text)) { $el.prepend('<i class="fa fa-' + i[1] + '" aria-hidden="true"></i> '); return false; }
                        });
                    });
                    $('[data-toggle="tooltip"]').tooltip();
                });
            </script>
        @show
        <script>
        (function () {
            var KEY = 'smokepane:admin-folded', folded = [];
            try { folded = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) {}
            if (!Array.isArray(folded)) folded = [];
            document.querySelectorAll('.sp-group').forEach(function (group) {
                var name = group.dataset.group, button = group.querySelector('.sp-fold-btn'), links = group.querySelectorAll('a');
                // A limited role can hide every link in a group.
                if (!Array.prototype.some.call(links, function (a) { return getComputedStyle(a).display !== 'none'; })) group.hidden = true;
                function set(closed) { group.classList.toggle('sp-folded', closed); button.setAttribute('aria-expanded', !closed); }
                // The group holding the current page always starts open.
                set(folded.indexOf(name) !== -1 && !group.querySelector('a.active'));
                button.addEventListener('click', function () {
                    var closed = !group.classList.contains('sp-folded');
                    set(closed);
                    folded = folded.filter(function (n) { return n !== name; });
                    if (closed) folded.push(name);
                    try { localStorage.setItem(KEY, JSON.stringify(folded)); } catch (e) {}
                });
            });
        })();
    </script>
    <script>
        // Every admin page is a full load, so the sidebar's scroll position is carried over.
        // Runs after the groups above are folded, so the heights are final.
        (function () {
            var nav = document.querySelector('.sp-nav'), KEY = 'smokepane:admin-scroll', saved = null;
            if (!nav) return;
            try { saved = sessionStorage.getItem(KEY); } catch (e) {}
            if (saved !== null) nav.scrollTop = Number(saved) || 0;
            // A page reached from outside the sidebar must still show its own link.
            var active = nav.querySelector('a.active');
            if (active) {
                var link = active.getBoundingClientRect(), box = nav.getBoundingClientRect();
                if (link.top < box.top || link.bottom > box.bottom) nav.scrollTop += link.top - box.top - nav.clientHeight / 2;
            }
            function save() { try { sessionStorage.setItem(KEY, nav.scrollTop); } catch (e) {} }
            nav.addEventListener('scroll', save, { passive: true });
            window.addEventListener('pagehide', save);
        })();
    </script>
    <script src="/themes/pterodactyl/js/smokepane-dialog.js?v=3"></script>
    <script src="/themes/pterodactyl/js/smokepane-select.js?v=2"></script>
    <script src="/themes/pterodactyl/js/smokepane-privacy.js?v=2" data-user="{{ Auth::user()->username }}"></script>
    </body>
</html>
