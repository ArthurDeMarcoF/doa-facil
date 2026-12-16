<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#166534">
    <title>{{ $status }} · {{ $title }} · DoaFácil</title>
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
    @include('partials.pwa-head')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}"></script>
</head>
<body>
    <main class="offline-shell">
        <section class="offline-card" aria-labelledby="error-title">
            <span class="offline-icon">
                <x-icon :name="$icon" />
            </span>
            <h1 class="offline-title" id="error-title">{{ $title }}</h1>
            <p class="offline-description">{{ $description }}</p>
            <div class="offline-actions">
                <x-button :href="url('/')" variant="primary">
                    <x-icon name="home" />
                    Voltar ao início
                </x-button>
            </div>
        </section>
    </main>
</body>
</html>
