<!DOCTYPE html>
<html>
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <title>{{ config('app.name', 'Pterodactyl') }} - @yield('title')</title>
        <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
        <meta name="_token" content="{{ csrf_token() }}">

        <link rel="apple-touch-icon" sizes="180x180" href="/favicons/apple-touch-icon.png">
        <link rel="icon" type="image/png" href="/favicons/favicon-32x32.png" sizes="32x32">
        <link rel="icon" type="image/png" href="/favicons/favicon-16x16.png" sizes="16x16">
        <link rel="manifest" href="/favicons/manifest.json">
        <link rel="mask-icon" href="/favicons/safari-pinned-tab.svg" color="#bc6e3c">
        <link rel="shortcut icon" href="/favicons/favicon.ico">
        <meta name="msapplication-config" content="/favicons/browserconfig.xml">
        <meta name="theme-color" content="#0e4688">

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
            <link rel="stylesheet" href="/css/ticketpro.css">
            <link rel="stylesheet" href="/css/admin-custom.css">

            <!--[if lt IE 9]>
            <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
            <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
            <![endif]-->
        @show
    </head>
    <body class="hold-transition skin-blue fixed sidebar-mini">
        <div class="wrapper">
            <header class="main-header">
                <a href="{{ route('index') }}" class="logo">
                    <span>{{ config('app.name', 'Pterodactyl') }}</span>
                </a>
                <nav class="navbar navbar-static-top">
                    <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
                        <span class="sr-only">Toggle navigation</span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                    </a>
                    <div class="navbar-custom-menu">
                        <ul class="nav navbar-nav">
                            <li class="user-menu">
                                <a href="{{ route('account') }}">
                                    <img src="https://www.gravatar.com/avatar/{{ md5(strtolower(Auth::user()->email)) }}?s=160" class="user-image" alt="User Image">
                                    <span class="hidden-xs">{{ Auth::user()->name_first }} {{ Auth::user()->name_last }}</span>
                                </a>
                            </li>
                            <li>
                                <li><a href="{{ route('index') }}" data-toggle="tooltip" data-placement="bottom" title="Exit Admin Control"><i class="fa fa-server"></i></a></li>
                            </li>
                            <li>
                                <li><a href="{{ route('auth.logout') }}" id="logoutButton" data-toggle="tooltip" data-placement="bottom" title="Logout"><i class="fa fa-sign-out"></i></a></li>
                            </li>
                        </ul>
                    </div>
                </nav>
            </header>
            <aside class="main-sidebar">
                <section class="sidebar">
                    <ul class="sidebar-menu">
                        <li class="treeview {{ starts_with(Route::currentRouteName(), 'admin.index') || starts_with(Route::currentRouteName(), 'admin.settings') || starts_with(Route::currentRouteName(), 'admin.api') ? 'active' : '' }}" data-category="admin">
                            <a href="#">
                                <i class="fa fa-cog"></i> <span>ADMIN</span>
                                <span class="pull-right-container">
                                    <i class="fa fa-angle-left pull-right"></i>
                                </span>
                            </a>
                            <ul class="treeview-menu">
                                <li class="{{ Route::currentRouteName() !== 'admin.index' ?: 'active' }}">
                                    <a href="{{ route('admin.index') }}">
                                        <i class="fa fa-home"></i> <span>Overview</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.settings') ?: 'active' }}">
                                    <a href="{{ route('admin.settings')}}">
                                        <i class="fa fa-wrench"></i> <span>Settings</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.api') ?: 'active' }}">
                                    <a href="{{ route('admin.api.index')}}">
                                        <i class="fa fa-gamepad"></i> <span>Application API</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.logs') ?: 'active' }}">
                                    <a href="{{ route('admin.logs.index')}}">
                                        <i class="fa fa-history"></i> <span>Admin Logs</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="treeview {{ starts_with(Route::currentRouteName(), 'admin.databases') || starts_with(Route::currentRouteName(), 'admin.locations') || starts_with(Route::currentRouteName(), 'admin.nodes') || starts_with(Route::currentRouteName(), 'admin.servers') || starts_with(Route::currentRouteName(), 'admin.users') ? 'active' : '' }}" data-category="management">
                            <a href="#">
                                <i class="fa fa-tasks"></i> <span>MANAGEMENT</span>
                                <span class="pull-right-container">
                                    <i class="fa fa-angle-left pull-right"></i>
                                </span>
                            </a>
                            <ul class="treeview-menu">
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.databases') ?: 'active' }}">
                                    <a href="{{ route('admin.databases') }}">
                                        <i class="fa fa-database"></i> <span>Databases</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.locations') ?: 'active' }}">
                                    <a href="{{ route('admin.locations') }}">
                                        <i class="fa fa-globe"></i> <span>Locations</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.nodes') ?: 'active' }}">
                                    <a href="{{ route('admin.nodes') }}">
                                        <i class="fa fa-sitemap"></i> <span>Nodes</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.servers') ?: 'active' }}">
                                    <a href="{{ route('admin.servers') }}">
                                        <i class="fa fa-server"></i> <span>Servers</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.users') ?: 'active' }}">
                                    <a href="{{ route('admin.users') }}">
                                        <i class="fa fa-users"></i> <span>Users</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="treeview {{ starts_with(Route::currentRouteName(), 'admin.gzteam') || starts_with(Route::currentRouteName(), 'admin.gzsubdomain') || starts_with(Route::currentRouteName(), 'admin.gzplugininstaller') ? 'active' : '' }}" data-category="gzteam">
                            <a href="#">
                                <i class="fa fa-cube"></i> <span>GZTEAM SETTINGS</span>
                                <span class="pull-right-container">
                                    <i class="fa fa-angle-left pull-right"></i>
                                </span>
                            </a>
                            <ul class="treeview-menu">
                                <li>
                                    <a href="{{ route('admin.gzteam.index') }}?tab=tab_registration">
                                        <i class="fa fa-user-plus"></i> <span>Registration</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.gzteam.index') }}?tab=tab_discord">
                                        <i class="fa fa-comments"></i> <span>Discord</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.gzteam.index') }}?tab=tab_language">
                                        <i class="fa fa-language"></i> <span>Translation</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.gzteam.index') }}?tab=tab_gpanel_ai">
                                        <i class="fa fa-lightbulb-o"></i> <span>GPanel AI</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.gzteam.index') }}?tab=tab_free_servers">
                                        <i class="fa fa-gift"></i> <span>GZ Free Servers</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.gzsubdomain') ?: 'active' }}">
                                    <a href="{{ route('admin.gzsubdomain.index') }}">
                                        <i class="fa fa-globe"></i> <span>GZ Subdomain</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.gzplugininstaller') ?: 'active' }}">
                                    <a href="{{ route('admin.gzplugininstaller.index') }}">
                                        <i class="fa fa-plug"></i> <span>GZ Plugin Installer</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="treeview {{ starts_with(Route::currentRouteName(), 'admin.gzfreeservers') ? 'active' : '' }}" data-category="freeservers">
                            <a href="#">
                                <i class="fa fa-gift"></i> <span>FREE SERVERS</span>
                                <span class="pull-right-container">
                                    <i class="fa fa-angle-left pull-right"></i>
                                </span>
                            </a>
                            <ul class="treeview-menu">
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.gzfreeservers') ?: 'active' }}">
                                    <a href="{{ route('admin.gzfreeservers.index') }}">
                                        <i class="fa fa-list"></i> <span>Manage Packages</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="treeview {{ starts_with(Route::currentRouteName(), 'admin.shop') ? 'active' : '' }}" data-category="shop">
                            <a href="#">
                                <i class="fa fa-shopping-cart"></i> <span>SHOP MANAGEMENT</span>
                                <span class="pull-right-container">
                                    <i class="fa fa-angle-left pull-right"></i>
                                </span>
                            </a>
                            <ul class="treeview-menu">
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.shop.settings') ?: 'active' }}">
                                    <a href="{{ route('admin.shop.settings.payments') }}">
                                        <i class="fa fa-cog"></i> <span>Settings</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.shop.categories') || starts_with(Route::currentRouteName(), 'admin.shop.categories.games') ?: 'active' }}">
                                    <a href="{{ route('admin.shop.categories') }}">
                                        <i class="fa fa-list"></i> <span>Categories</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.shop.categories.games') ?: 'active' }}">
                                    <a href="{{ route('admin.shop.categories.games.categories') }}">
                                        <i class="fa fa-play"></i> <span>Games</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.shop.payments') ?: 'active' }}">
                                    <a href="{{ route('admin.shop.payments') }}">
                                        <i class="fa fa-money"></i> <span>Payments</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="treeview {{ starts_with(Route::currentRouteName(), 'admin.mounts') || starts_with(Route::currentRouteName(), 'admin.nests') ? 'active' : '' }}" data-category="service">
                            <a href="#">
                                <i class="fa fa-cogs"></i> <span>SERVICE MANAGEMENT</span>
                                <span class="pull-right-container">
                                    <i class="fa fa-angle-left pull-right"></i>
                                </span>
                            </a>
                            <ul class="treeview-menu">
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.mounts') ?: 'active' }}">
                                    <a href="{{ route('admin.mounts') }}">
                                        <i class="fa fa-magic"></i> <span>Mounts</span>
                                    </a>
                                </li>
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.nests') ?: 'active' }}">
                                    <a href="{{ route('admin.nests') }}">
                                        <i class="fa fa-th-large"></i> <span>Nests</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="treeview {{ starts_with(Route::currentRouteName(), 'admin.ticketpro') ? 'active' : '' }}" data-category="support">
                            <a href="#">
                                <i class="fa fa-life-ring"></i> <span>SUPPORT</span>
                                <span class="pull-right-container">
                                    <i class="fa fa-angle-left pull-right"></i>
                                </span>
                            </a>
                            <ul class="treeview-menu">
                                <li class="{{ ! starts_with(Route::currentRouteName(), 'admin.ticketpro') ?: 'active' }}">
                                    <a href="{{ route('admin.ticketpro') }}">
                                        <i class="fa fa-ticket"></i> <span>TicketPro</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                    
                    <!-- GPanel Neon Badge -->
                    <div class="gpanel-badge">
                        <div class="gpanel-badge-content">
                            <div class="gpanel-title">GPANEL</div>
                            <div class="gpanel-version">Version 1.0.0</div>
                            <div class="gpanel-author">By GZHOST</div>
                        </div>
                    </div>
                </section>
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
            </div>
            <footer class="main-footer">
                <div class="pull-right small text-gray" style="margin-right:10px;margin-top:-7px;">
                    <strong><i class="fa fa-fw {{ $appIsGit ? 'fa-git-square' : 'fa-code-fork' }}"></i></strong> {{ $appVersion }}<br />
                    <strong><i class="fa fa-fw fa-clock-o"></i></strong> {{ round(microtime(true) - LARAVEL_START, 3) }}s
                </div>
                Copyright &copy; 2015 - {{ date('Y') }} <a href="https://pterodactyl.io/">Pterodactyl Software</a>.
            </footer>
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
                    $('[data-toggle="tooltip"]').tooltip();
                    
                    // Collapsible menu functionality for all categories
                    $('.sidebar-menu li.treeview').each(function() {
                        var $menu = $(this);
                        var category = $menu.data('category');
                        var storageKey = category + 'MenuCollapsed';
                        var menuState = localStorage.getItem(storageKey);
                        
                        // Restore saved state or expand if on active page
                        if (menuState === 'true') {
                            $menu.removeClass('active menu-open');
                            $menu.find('.treeview-menu').hide();
                        } else if ($menu.hasClass('active')) {
                            $menu.addClass('menu-open');
                            $menu.find('.treeview-menu').show();
                        }
                        
                        // Handle click on menu
                        $menu.find('> a').on('click', function(e) {
                            e.preventDefault();
                            var $parent = $(this).parent();
                            var $submenu = $parent.find('.treeview-menu');
                            
                            if ($parent.hasClass('menu-open')) {
                                $parent.removeClass('menu-open');
                                $submenu.slideUp(200);
                                localStorage.setItem(storageKey, 'true');
                            } else {
                                $parent.addClass('menu-open');
                                $submenu.slideDown(200);
                                localStorage.setItem(storageKey, 'false');
                            }
                        });
                    });
                })
            </script>
        @show
    </body>
</html>
