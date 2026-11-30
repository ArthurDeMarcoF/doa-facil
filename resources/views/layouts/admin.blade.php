@php
    use App\Enums\UserRole;

    $currentUser = auth()->user();
    $roleLabel = match ($currentUser?->role) {
        UserRole::Admin => 'Administrador',
        UserRole::Institution => 'Representante de instituição',
        UserRole::Donor => 'Doador',
        default => 'Usuário',
    };
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#166534">
    <title>{{ isset($title) ? $title.' | DoaFácil' : 'Painel | DoaFácil' }}</title>
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
    <div class="admin-shell">
        <aside id="admin-sidebar" class="admin-sidebar" aria-label="Menu lateral administrativo">
            <div>
                <div class="sidebar-brand">
                    <a class="brand" href="{{ route('home') }}">
                        <span class="brand-mark">
                            <img src="{{ asset('icons/icon-192.png') }}" width="24" height="24" alt="">
                        </span>
                        <span class="brand-name">Doa<span>Fácil</span></span>
                    </a>
                </div>

                <p class="sidebar-section-label">Navegação</p>
                <nav class="sidebar-nav" aria-label="Navegação do painel">
                    <a
                        href="{{ route('dashboard') }}"
                        class="sidebar-link {{ request()->routeIs('dashboard*') ? 'is-active' : '' }}"
                    >
                        <span>Visão geral</span>
                    </a>

                    @if ($currentUser?->hasRole(UserRole::Admin))
                        <a
                            href="{{ route('institutions.index') }}"
                            class="sidebar-link {{ request()->routeIs('institutions.*') ? 'is-active' : '' }}"
                        >
                            <span>Instituições</span>
                        </a>
                        <a
                            href="{{ route('users.index') }}"
                            class="sidebar-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}"
                        >
                            <span>Usuários e representantes</span>
                        </a>
                    @elseif ($currentUser?->hasRole(UserRole::Institution))
                        <a
                            href="{{ route('institutions.index') }}"
                            class="sidebar-link {{ request()->routeIs('institutions.*') ? 'is-active' : '' }}"
                        >
                            <span>Minhas instituições</span>
                        </a>
                    @endif

                    @can('manageAny', \App\Models\Campaign::class)
                        <a
                            href="{{ route('management.campaigns.index') }}"
                            class="sidebar-link {{ request()->routeIs('management.campaigns.*') ? 'is-active' : '' }}"
                        >
                            <span>Gerenciar campanhas</span>
                        </a>
                    @endcan

                    @can('manageAny', \App\Models\Donation::class)
                        <a
                            href="{{ route('management.donations.index') }}"
                            class="sidebar-link {{ request()->routeIs('management.donations.*', 'donations.show') ? 'is-active' : '' }}"
                        >
                            <span>Controle de doações</span>
                        </a>
                    @endcan

                    @can('viewOwn', \App\Models\Donation::class)
                        <a
                            href="{{ route('donations.mine') }}"
                            class="sidebar-link {{ request()->routeIs('donations.*') ? 'is-active' : '' }}"
                        >
                            <span>Minhas doações</span>
                        </a>
                    @endcan

                    <a
                        href="{{ route('campaigns.index') }}"
                        class="sidebar-link {{ request()->routeIs('campaigns.*') ? 'is-active' : '' }}"
                    >
                        <span>Campanhas públicas</span>
                    </a>
                </nav>
            </div>

            <div class="sidebar-footer">
                <p style="margin-bottom: 0.25rem;"><strong>DoaFácil</strong></p>
                <p style="margin-bottom: 0;">Projeto acadêmico da UNOESC</p>
            </div>
        </aside>

        <div class="admin-workspace">
            <header class="admin-topbar">
                <div class="admin-topbar-start">
                    <button
                        type="button"
                        class="btn btn-outline btn-sm sidebar-toggle"
                        data-sidebar-toggle
                        aria-controls="admin-sidebar"
                        aria-expanded="false"
                    >
                        Menu
                    </button>
                </div>

                @if ($currentUser)
                    <div class="user-identification">
                        <div class="user-meta">
                            <span class="user-name">{{ $currentUser->name }}</span>
                            <span class="user-role">{{ $roleLabel }} ({{ $currentUser->email }})</span>
                        </div>

                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <x-button type="submit" variant="outline" size="sm">
                                Sair
                            </x-button>
                        </form>
                    </div>
                @endif
            </header>

            <main class="admin-main">
                <header class="page-header">
                    <div>
                        <h1 class="page-title" id="page-title">{{ $title ?? 'Painel' }}</h1>
                        @if (! empty($subtitle))
                            <p class="page-subtitle">{{ $subtitle }}</p>
                        @endif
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
