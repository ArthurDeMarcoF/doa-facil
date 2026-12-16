<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#166534">
    <title>{{ isset($title) ? $title.' — DoaFácil' : 'DoaFácil — Conectando doadores a causas da sua comunidade' }}</title>
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
    @include('partials.pwa-head')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}"></script>
</head>
<body>
    <x-impersonation-banner />
    <div class="public-shell">
        <header class="site-header">
            <div class="container site-header-inner">
                <a class="brand" href="{{ route('home') }}">
                    <span class="brand-mark">
                        <img src="{{ asset('icons/icon-192.png') }}" width="24" height="24" alt="">
                    </span>
                    <span class="brand-name">Doa<span>Fácil</span></span>
                </a>

                <div class="site-header-controls">
                    <button
                        type="button"
                        class="theme-toggle-btn"
                        data-theme-toggle
                        aria-label="Alternar tema"
                        aria-pressed="false"
                    >
                        <x-icon name="moon" class="icon-moon" />
                        <x-icon name="sun" class="icon-sun" />
                    </button>

                    <button
                        type="button"
                        class="btn btn-outline btn-sm"
                        data-public-nav-toggle
                        aria-controls="public-nav"
                        aria-expanded="false"
                    >
                        <x-icon name="menu" />
                        <span>Menu</span>
                    </button>
                </div>

                <nav id="public-nav" class="site-nav" aria-label="Navegação principal">
                    <div class="site-nav-links">
                        <a
                            href="{{ route('home') }}"
                            class="site-nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}"
                            @if (request()->routeIs('home')) aria-current="page" @endif
                        >
                            Início
                        </a>
                    </div>

                    <div class="site-nav-actions">
                        <button
                            type="button"
                            class="theme-toggle-btn"
                            data-theme-toggle
                            aria-label="Alternar tema"
                            aria-pressed="false"
                        >
                            <x-icon name="moon" class="icon-moon" />
                            <x-icon name="sun" class="icon-sun" />
                        </button>

                        @auth
                            <x-button :href="route('dashboard')" variant="outline" size="sm">
                                Meu painel
                            </x-button>
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <x-button type="submit" variant="primary" size="sm">
                                    Sair
                                </x-button>
                            </form>
                        @else
                            <x-button :href="route('login')" variant="outline" size="sm">
                                Entrar
                            </x-button>
                            <x-button :href="route('register')" variant="primary" size="sm">
                                Criar conta
                            </x-button>
                        @endauth
                    </div>
                </nav>
            </div>
        </header>

        <main class="public-main">
            <div class="container">
                @hasSection('hero')
                    @yield('hero')
                @endif

                @if (! empty($showPageHeader ?? false) && isset($title))
                    <header class="page-header">
                        <div>
                            <h1 class="page-title" id="page-title">{{ $title }}</h1>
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
                @endif

                <x-alert />

                @yield('content')
            </div>
        </main>

        <footer class="site-footer">
            <div class="container site-footer-inner">
                <div class="site-footer-brand">
                    <a class="brand site-footer-logo" href="{{ route('home') }}">
                        <span class="brand-mark">
                            <img src="{{ asset('icons/icon-192.png') }}" width="22" height="22" alt="">
                        </span>
                        <span class="brand-name">Doa<span>Fácil</span></span>
                    </a>
                    <p class="site-footer-tagline">
                        DoaFácil — Conectando doadores a causas da sua comunidade.
                    </p>
                    <p class="site-footer-copy">&copy; {{ date('Y') }} DoaFácil. Todos os direitos reservados.</p>
                </div>

                <div class="site-footer-credit">
                    <x-install-app />
                    <span class="site-footer-credit-text">Desenvolvido por Arthur De Marco Faggion</span>
                    <div class="site-footer-social">
                        <a
                            class="footer-social-btn"
                            href="https://github.com/ArthurDeMarcoF"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="GitHub de Arthur De Marco Faggion"
                            title="GitHub"
                        >
                            <x-icon name="github" />
                        </a>
                        <a
                            class="footer-social-btn"
                            href="#linkedin"
                            data-linkedin-link
                            aria-label="LinkedIn de Arthur De Marco Faggion"
                            title="LinkedIn"
                        >
                            <x-icon name="linkedin" />
                        </a>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</body>
</html>
