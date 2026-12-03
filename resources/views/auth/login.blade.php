@extends('layouts.public', [
    'title' => 'Entrar',
    'showPageHeader' => false,
])

@section('content')
    <div class="auth-shell">
        <aside class="auth-aside" aria-hidden="true">
            <div>
                <span class="auth-aside-badge">
                    <x-icon name="heart" />
                    DoaFácil
                </span>
                <h2 class="auth-aside-title">Acompanhe suas contribuições em um só lugar.</h2>
                <p class="auth-aside-text">
                    Acesse seu painel para registrar doações, gerenciar campanhas solidárias e confirmar entregas com total transparência.
                </p>
            </div>

            <ul class="auth-benefits">
                <li class="auth-benefit">
                    <span class="auth-benefit-icon"><x-icon name="search" /></span>
                    <span>Encontre campanhas ativas por necessidade, instituição ou cidade.</span>
                </li>
                <li class="auth-benefit">
                    <span class="auth-benefit-icon"><x-icon name="package" /></span>
                    <span>Registre doações de itens físicos sem taxas ou intermediação financeira.</span>
                </li>
                <li class="auth-benefit">
                    <span class="auth-benefit-icon"><x-icon name="check-circle" /></span>
                    <span>Receba confirmação quando a instituição validar a entrega.</span>
                </li>
            </ul>
        </aside>

        <section class="auth-card" aria-labelledby="page-title">
            <header class="auth-header">
                <h1 class="auth-title" id="page-title">Bem-vindo de volta</h1>
                <p class="auth-subtitle">Informe seu e-mail e senha para acessar sua conta.</p>
            </header>

            <form class="account-form" method="post" action="{{ route('login') }}">
                @csrf

                <x-field label="E-mail" for="email" name="email" :required="true">
                    <input
                        class="form-control"
                        id="email"
                        name="email"
                        type="email"
                        placeholder="seu@email.com"
                        autocomplete="username"
                        required
                        maxlength="255"
                        value="{{ is_string(old('email')) ? old('email') : '' }}"
                    >
                </x-field>

                <x-field label="Senha" for="password" name="password" :required="true">
                    <input
                        class="form-control"
                        id="password"
                        name="password"
                        type="password"
                        placeholder="Digite sua senha"
                        autocomplete="current-password"
                        required
                    >
                </x-field>

                <div class="form-actions">
                    <x-button type="submit" variant="primary" class="btn-block">
                        <span>Entrar</span>
                        <x-icon name="arrow-right" />
                    </x-button>
                </div>
            </form>

            <footer class="auth-footer">
                Ainda não possui conta?
                <a href="{{ route('register') }}">Criar conta de doador</a>
            </footer>
        </section>
    </div>
@endsection
