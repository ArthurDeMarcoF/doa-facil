@extends('layouts.public', [
    'title' => 'Cadastro de doador',
    'showPageHeader' => false,
])

@section('content')
    <div class="auth-wrapper">
        <section class="auth-card" aria-labelledby="page-title">
            <header class="auth-header">
                <h1 class="auth-title" id="page-title">Cadastro de doador</h1>
                <p class="auth-subtitle">Crie sua conta para contribuir com campanhas sociais e acompanhar suas doações.</p>
            </header>

            <form class="account-form" method="post" action="{{ route('register') }}">
                @csrf

                <x-field label="Nome" for="name" name="name" :required="true">
                    <input
                        class="form-control"
                        id="name"
                        name="name"
                        type="text"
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
                        autocomplete="new-password"
                        required
                    >
                </x-field>

                <div class="form-actions">
                    <x-button type="submit" variant="primary">
                        Criar conta
                    </x-button>
                </div>
            </form>

            <footer class="auth-footer">
                Já possui uma conta?
                <a href="{{ route('login') }}">Já tenho conta</a>
            </footer>
        </section>
    </div>
@endsection
