<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#166534">
    <title>Sem conexão — DoaFácil</title>
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
    @include('partials.pwa-head')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}"></script>
</head>
<body data-offline-page>
    <main class="offline-shell">
        <section class="offline-card" aria-labelledby="offline-title">
            <span class="offline-icon" aria-hidden="true">
                <x-icon name="wifi-off" />
            </span>
            <h1 class="offline-title" id="offline-title">Sem conexão com a internet</h1>
            <p class="offline-description">
                Não foi possível carregar os dados agora. Verifique sua conexão e tente novamente para consultar campanhas ou acessar sua conta.
            </p>
            <div class="offline-actions">
                <button type="button" class="btn btn-primary" data-offline-retry>Tentar novamente</button>
                <x-button :href="route('home')" variant="outline">
                    Ir para o início
                </x-button>
            </div>
            <p class="offline-status" role="status" aria-live="polite" data-offline-status></p>
        </section>
    </main>
</body>
</html>
