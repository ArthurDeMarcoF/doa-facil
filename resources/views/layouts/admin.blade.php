@php
    use App\Enums\UserRole;

    $currentUser = auth()->user();
    $roleLabel = match ($currentUser?->role) {
        UserRole::Admin => 'Administrador',
        UserRole::Institution => 'Representante',
        UserRole::Donor => 'Doador',
        default => 'Usuário',
    };
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#166534">
    <title>{{ isset($title) ? $title.' — DoaFácil' : 'Painel — DoaFácil' }}</title>
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
    @include('partials.pwa-head')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}"></script>
</head>
<body>
    <x-impersonation-banner />
    <div class="admin-shell">
        <aside id="admin-sidebar" class="admin-sidebar" aria-label="Menu lateral administrativo">
            <div class="sidebar-brand">
                <a class="brand" href="{{ route('home') }}">
                    <span class="brand-mark">
                        <img src="{{ asset('icons/icon-192.png') }}" width="24" height="24" alt="">
                    </span>
                    <span class="brand-name">Doa<span>Fácil</span></span>
                </a>
            </div>

            <div class="sidebar-scroll">
                <p class="sidebar-section-label">Navegação</p>
                <nav class="sidebar-nav" aria-label="Navegação do painel">
                    <a
                        href="{{ route('dashboard') }}"
                        class="sidebar-link {{ request()->routeIs('dashboard*') ? 'is-active' : '' }}"
                        @if (request()->routeIs('dashboard*')) aria-current="page" @endif
                    >
                        <x-icon name="home" />
                        <span>Visão geral</span>
                    </a>

                    @if ($currentUser?->hasRole(UserRole::Admin))
                        <a
                            href="{{ route('institutions.index') }}"
                            class="sidebar-link {{ request()->routeIs('institutions.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('institutions.*')) aria-current="page" @endif
                        >
                            <x-icon name="building" />
                            <span>Instituições</span>
                        </a>
                        <a
                            href="{{ route('users.index') }}"
                            class="sidebar-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('users.*')) aria-current="page" @endif
                        >
                            <x-icon name="users" />
                            <span>Usuários e representantes</span>
                        </a>
                    @elseif ($currentUser?->hasRole(UserRole::Institution))
                        <a
                            href="{{ route('institutions.index') }}"
                            class="sidebar-link {{ request()->routeIs('institutions.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('institutions.*')) aria-current="page" @endif
                        >
                            <x-icon name="building" />
                            <span>Minhas instituições</span>
                        </a>
                    @endif

                    @can('manageAny', \App\Models\Campaign::class)
                        <a
                            href="{{ route('management.campaigns.index') }}"
                            class="sidebar-link {{ request()->routeIs('management.campaigns.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('management.campaigns.*')) aria-current="page" @endif
                        >
                            <x-icon name="megaphone" />
                            <span>Gerenciar campanhas</span>
                        </a>
                    @endcan

                    @can('manageAny', \App\Models\Donation::class)
                        <a
                            href="{{ route('management.donations.index') }}"
                            class="sidebar-link {{ request()->routeIs('management.donations.*', 'donations.show') ? 'is-active' : '' }}"
                            @if (request()->routeIs('management.donations.*', 'donations.show')) aria-current="page" @endif
                        >
                            <x-icon name="gift" />
                            <span>Controle de doações</span>
                        </a>
                    @endcan

                    @can('viewOwn', \App\Models\Donation::class)
                        <a
                            href="{{ route('donations.mine') }}"
                            class="sidebar-link {{ request()->routeIs('donations.*') ? 'is-active' : '' }}"
                            @if (request()->routeIs('donations.*')) aria-current="page" @endif
                        >
                            <x-icon name="heart" />
                            <span>Minhas doações</span>
                        </a>
                    @endcan

                    <a
                        href="{{ route('campaigns.index') }}"
                        class="sidebar-link {{ request()->routeIs('campaigns.*') ? 'is-active' : '' }}"
                        @if (request()->routeIs('campaigns.*')) aria-current="page" @endif
                    >
                        <x-icon name="globe" />
                        <span>Campanhas públicas</span>
                    </a>
                </nav>
            </div>

            <x-install-app />

            @if ($currentUser)
                <details class="account-menu" data-account-menu>
                    <summary class="account-trigger" aria-label="Abrir menu da conta">
                        <x-avatar :user="$currentUser" size="md" />
                        <span class="account-meta">
                            <span class="account-name">{{ $currentUser->name }}</span>
                            <span class="account-role">{{ $roleLabel }}</span>
                        </span>
                        <x-icon name="chevron" class="account-chevron" />
                    </summary>

                    <div class="account-panel">
                        <div class="account-panel-header">
                            <x-avatar :user="$currentUser" size="sm" />
                            <div class="account-panel-identity">
                                <span class="account-name">{{ $currentUser->name }}</span>
                                <span class="account-email">{{ $currentUser->email }}</span>
                            </div>
                        </div>

                        <nav class="account-panel-links" aria-label="Conta">
                            <a
                                href="{{ route('profile.edit') }}"
                                class="account-panel-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}"
                                @if (request()->routeIs('profile.*')) aria-current="page" @endif
                            >
                                <x-icon name="user" />
                                <span>Meu perfil</span>
                            </a>
                            <a
                                href="{{ route('preferences') }}"
                                class="account-panel-link {{ request()->routeIs('preferences') ? 'is-active' : '' }}"
                                @if (request()->routeIs('preferences')) aria-current="page" @endif
                            >
                                <x-icon name="settings" />
                                <span>Preferências</span>
                            </a>
                        </nav>

                        <form method="post" action="{{ route('logout') }}" class="account-panel-logout">
                            @csrf
                            <button type="submit" class="account-panel-link">
                                <x-icon name="logout" />
                                <span>Sair</span>
                            </button>
                        </form>
                    </div>
                </details>
            @endif
        </aside>

        <div class="admin-workspace">
            <header class="admin-topbar">
                <a class="brand" href="{{ route('home') }}">
                    <span class="brand-mark">
                        <img src="{{ asset('icons/icon-192.png') }}" width="24" height="24" alt="">
                    </span>
                    <span class="brand-name">Doa<span>Fácil</span></span>
                </a>

                <button
                    type="button"
                    class="btn btn-outline btn-sm sidebar-toggle"
                    data-sidebar-toggle
                    aria-controls="admin-sidebar"
                    aria-expanded="false"
                >
                    <x-icon name="menu" />
                    <span>Menu</span>
                </button>
            </header>

            <main class="admin-main">
                <header class="page-header">
                    <div class="page-header-lead">
                        @hasSection('header-leading')
                            @yield('header-leading')
                        @endif
                        <div class="page-header-copy">
                            <h1 class="page-title" id="page-title">{{ $title ?? 'Painel' }}</h1>
                            @if (! empty($subtitle))
                                <p class="page-subtitle">{{ $subtitle }}</p>
                            @endif
                        </div>
                    </div>

                    @hasSection('header-actions')
                        <div class="page-header-actions">
                            @yield('header-actions')
                        </div>
                    @endif
                </header>

                <x-alert />

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
