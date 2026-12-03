@extends('layouts.public', [
    'title' => 'Criar conta',
    'showPageHeader' => false,
])

@section('content')
    <div class="auth-shell">
        <aside class="auth-aside" aria-hidden="true">
            <div>
                <span class="auth-aside-badge">
                    <x-icon name="heart" />
                    Conta de doador
                </span>
                <h2 class="auth-aside-title">Comece a apoiar causas da sua comunidade hoje.</h2>
                <p class="auth-aside-text">
                    Crie sua conta gratuita para registrar doações físicas em campanhas abertas e acompanhar cada etapa da entrega.
                </p>
            </div>

            <ul class="auth-benefits">
                <li class="auth-benefit">
                    <span class="auth-benefit-icon"><x-icon name="gift" /></span>
                    <span>Registre o que vai doar em poucos cliques.</span>
                </li>
                <li class="auth-benefit">
                    <span class="auth-benefit-icon"><x-icon name="map-pin" /></span>
                    <span>Consulte endereço e contato direto da instituição responsável.</span>
                </li>
                <li class="auth-benefit">
                    <span class="auth-benefit-icon"><x-icon name="check-circle" /></span>
                    <span>Acompanhe seu histórico completo de contribuições.</span>
                </li>
            </ul>
        </aside>

        <section class="auth-card" aria-labelledby="page-title">
            <header class="auth-header">
                <h1 class="auth-title" id="page-title">Criar conta de doador</h1>
                <p class="auth-subtitle">Preencha seus dados para começar a contribuir com campanhas abertas.</p>
            </header>

            <form class="account-form" method="post" action="{{ route('register') }}">
                @csrf

                <x-field label="Nome completo" for="name" name="name" :required="true">
                    <input
                        class="form-control"
                        id="name"
                        name="name"
                        type="text"
                        placeholder="Como devemos chamar você"
                        autocomplete="name"
                        required
                        maxlength="255"
                        value="{{ is_string(old('name')) ? old('name') : '' }}"
                    >
                </x-field>

                <x-field label="E-mail" for="email" name="email" :required="true">
                    <input
                        class="form-control"
                        id="email"
                        name="email"
                        type="email"
                        placeholder="seu@email.com"
                        autocomplete="email"
                        required
                        maxlength="255"
                        value="{{ is_string(old('email')) ? old('email') : '' }}"
                    >
                </x-field>

                <x-field label="Senha" for="password" name="password" :required="true" help="Use pelo menos 8 caracteres.">
                    <input
                        class="form-control"
                        id="password"
                        name="password"
                        type="password"
                        placeholder="Crie uma senha segura"
                        autocomplete="new-password"
                        required
                        minlength="8"
                        aria-describedby="password-help"
                    >
                </x-field>

                <x-field label="Confirmar senha" for="password_confirmation" name="password_confirmation" :required="true">
                    <input
                        class="form-control"
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        placeholder="Repita a senha"
                        autocomplete="new-password"
                        required
                    >
                </x-field>

                <div class="form-actions">
                    <x-button type="submit" variant="primary" class="btn-block">
                        <span>Criar conta</span>
                        <x-icon name="arrow-right" />
                    </x-button>
                </div>
            </form>

            <footer class="auth-footer">
                Já possui uma conta?
                <a href="{{ route('login') }}">Entrar</a>
            </footer>
        </section>
    </div>
@endsection
