<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#166534">
    <title>{{ isset($title) ? $title.' | DoaFácil' : 'DoaFácil | Projeto acadêmico da UNOESC' }}</title>
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
    <div class="public-shell">
        <header class="site-header">
            <div class="container site-header-inner">
                <a class="brand" href="{{ route('home') }}">
                    <span class="brand-mark">
                        <img src="{{ asset('icons/icon-192.png') }}" width="24" height="24" alt="">
                    </span>
                    <span class="brand-name">Doa<span>Fácil</span></span>
                </a>

                <button
                    type="button"
                    class="btn btn-outline btn-sm nav-toggle"
                    data-nav-toggle
                    aria-controls="public-nav"
                    aria-expanded="false"
                >
                    Menu
                </button>

                <nav id="public-nav" class="site-nav" aria-label="Navegação principal">
                    <a
                        href="{{ route('home') }}"
                        class="site-nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}"
                    >
                        Início
                    </a>
                    <a
                        href="{{ route('campaigns.index') }}"
                        class="site-nav-link {{ request()->routeIs('campaigns.*') ? 'is-active' : '' }}"
                    >
                        Campanhas públicas
                    </a>

                    <div class="site-nav-actions">
                        <x-button variant="outline" size="sm" data-install-app hidden>Instalar DoaFácil</x-button>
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
                                Criar conta de doador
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
                <div>
                    <strong>DoaFácil</strong> — Projeto acadêmico da UNOESC para divulgação de campanhas sociais e gestão de doações.
                </div>
                <nav class="site-footer-links" aria-label="Links institucionais">
                    <a href="{{ route('home') }}">Início</a>
                    <a href="{{ route('campaigns.index') }}">Campanhas públicas</a>
                    @auth
                        <a href="{{ route('dashboard') }}">Meu painel</a>
                    @else
                        <a href="{{ route('login') }}">Entrar</a>
                        <a href="{{ route('register') }}">Criar conta</a>
                    @endauth
                </nav>
            </div>
        </footer>
    </div>
</body>
</html>
