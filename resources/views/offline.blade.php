<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#166534">
    <title>Sem conexão | DoaFácil</title>
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="container public-main">
        <section class="hero-section" aria-labelledby="offline-title">
            <img src="{{ asset('icons/icon-192.png') }}" width="48" height="48" alt="DoaFácil">
            <h1 class="hero-title" id="offline-title">Você está offline</h1>
            <p>Reconecte-se à internet para consultar campanhas e acessar sua conta.</p>
            <x-button :href="route('home')">Ir para o início</x-button>
        </section>
    </main>
</body>
</html>
