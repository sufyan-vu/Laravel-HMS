
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Dashboard') | {{ config('app.name') }}</title>

    @php
        // CENTRAL NAVIGATION ICON SETTING
        $showNavigationIcons = true;

        $user = auth()->user();

        $hasAdministrationLinks =
            $user->hasPermission('departments.view') ||
            $user->hasPermission('locations.view') ||
            $user->hasPermission('users.view') ||
            $user->hasPermission('audit.view');

        $hasMaintenanceLinks = $user->hasPermission('maintenance.view');

        $hasInventoryLinks =
            $user->hasPermission('inventory.categories.view') ||
            $user->hasPermission('inventory.view');
    @endphp

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body class="{{ $showNavigationIcons ? 'icons-enabled' : '' }}">

<div class="app-shell">

    <aside class="sidebar">

        <div class="sidebar-brand">
            {{ config('app.name') }}
        </div>

        <nav class="sidebar-nav">

            {{-- DASHBOARD --}}
            @if($user->hasPermission('dashboard.view'))
                <a href="{{ route('dashboard') }}"
                   class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">

                    @if($showNavigationIcons)
                        <span class="nav-icon">▤</span>
                    @endif

                    <span>Dashboard</span>
                </a>
            @endif


            {{-- ADMINISTRATION --}}
            @if($hasAdministrationLinks)
                <details class="nav-group"
                    {{ request()->routeIs(
                        'departments.*',
                        'locations.*',
                        'users.*',
                        'audit-logs.*'
                    ) ? 'open' : '' }}>

                    <summary>
                        @if($showNavigationIcons)
                            <span class="nav-icon">📂</span>
                        @endif

                        <span>Administration</span>
                    </summary>

                    <div class="nav-children">

                        @if($user->hasPermission('departments.view'))
                            <a href="{{ route('departments.index') }}"
                               class="nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}">
                                @if($showNavigationIcons)
                                    <span class="nav-icon">▤</span>
                                @endif
                                <span>Departments</span>
                            </a>
                        @endif

                        @if($user->hasPermission('locations.view'))
                            <a href="{{ route('locations.index') }}"
                               class="nav-link {{ request()->routeIs('locations.*') ? 'active' : '' }}">
                                @if($showNavigationIcons)
                                    <span class="nav-icon">▤</span>
                                @endif
                                <span>Locations</span>
                            </a>
                        @endif

                        @if($user->hasPermission('users.view'))
                            <a href="{{ route('users.index') }}"
                               class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                                @if($showNavigationIcons)
                                    <span class="nav-icon">▤</span>
                                @endif
                                <span>Users</span>
                            </a>
                        @endif

                        @if($user->hasPermission('audit.view'))
                            <a href="{{ route('audit-logs.index') }}"
                               class="nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                                @if($showNavigationIcons)
                                    <span class="nav-icon">▤</span>
                                @endif
                                <span>Audit Logs</span>
                            </a>
                        @endif

                    </div>
                </details>
            @endif


            {{-- MAINTENANCE --}}
            @if($hasMaintenanceLinks)
                <details class="nav-group"
                    {{ request()->routeIs('maintenance.*') ? 'open' : '' }}>

                    <summary>
                        @if($showNavigationIcons)
                            <span class="nav-icon">📂</span>
                        @endif

                        <span>Maintenance</span>
                    </summary>

                    <div class="nav-children">

                        <a href="{{ route('maintenance.dashboard') }}"
                           class="nav-link {{ request()->routeIs('maintenance.dashboard') ? 'active' : '' }}">
                            @if($showNavigationIcons)
                                <span class="nav-icon">▤</span>
                            @endif
                            <span>Maintenance Dashboard</span>
                        </a>

                        <a href="{{ route('maintenance.requests.index') }}"
                           class="nav-link {{ request()->routeIs('maintenance.requests.*') ? 'active' : '' }}">
                            @if($showNavigationIcons)
                                <span class="nav-icon">▤</span>
                            @endif
                            <span>Maintenance Requests</span>
                        </a>

                        <a href="{{ route('maintenance.analytics') }}"
                           class="nav-link {{ request()->routeIs('maintenance.analytics') ? 'active' : '' }}">
                            @if($showNavigationIcons)
                                <span class="nav-icon">▤</span>
                            @endif
                            <span>Analytics</span>
                        </a>

                    </div>
                </details>
            @endif


            {{-- INVENTORY --}}
            @if($hasInventoryLinks)
                <details class="nav-group"
                    {{ request()->routeIs('inventory.*') ? 'open' : '' }}>

                    <summary>
                        @if($showNavigationIcons)
                            <span class="nav-icon">📂</span>
                        @endif

                        <span>Inventory</span>
                    </summary>

                    <div class="nav-children">

                        @if($user->hasPermission('inventory.categories.view'))
                            <a href="{{ route('inventory.categories.index') }}"
                               class="nav-link {{ request()->routeIs('inventory.categories.*') ? 'active' : '' }}">
                                @if($showNavigationIcons)
                                    <span class="nav-icon">▤</span>
                                @endif
                                <span>Item Categories</span>
                            </a>
                        @endif

                        @if($user->hasPermission('inventory.view'))
                            <a href="{{ route('inventory.items.index') }}"
                               class="nav-link {{ request()->routeIs('inventory.items.*') ? 'active' : '' }}">
                                @if($showNavigationIcons)
                                    <span class="nav-icon">▤</span>
                                @endif
                                <span>Item Catalogue</span>
                            </a>

                            <a href="{{ route('inventory.assets.index') }}"
                               class="nav-link {{ request()->routeIs('inventory.assets.*') ? 'active' : '' }}">
                                @if($showNavigationIcons)
                                    <span class="nav-icon">▤</span>
                                @endif
                                <span>Individual Assets</span>
                            </a>
                        @endif

                    </div>
                </details>
            @endif

        </nav>

    </aside>


    <main class="main-area">

        <header class="topbar">

            <div class="topbar-title">
                @yield('topbar-title', 'Dashboard')
            </div>

            <div class="user-info">

                <span>{{ $user->name }}</span>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit" class="logout-button">
                        Logout
                    </button>
                </form>

            </div>

        </header>

        <section class="page-content">
            @yield('content')
        </section>

    </main>

</div>

</body>
</html>
