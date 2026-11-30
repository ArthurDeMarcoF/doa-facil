@extends('layouts.public', [
    'title' => 'Entrar',
    'showPageHeader' => false,
])

@section('content')
    <div class="auth-wrapper">
        <section class="auth-card" aria-labelledby="page-title">
            <header class="auth-header">
                <h1 class="auth-title" id="page-title">Entrar</h1>
                <p class="auth-subtitle">Informe suas credenciais para acessar o painel do DoaFácil.</p>
            </header>

            <form class="account-form" method="post" action="{{ route('login') }}">
                @csrf

                <x-field label="E-mail" for="email" name="email" :required="true">
                    <input
                        class="form-control"
                        id="email"
                        name="email"
                        type="email"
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
                        autocomplete="current-password"
                        required
                    >
                </x-field>

                <div class="form-actions">
                    <x-button type="submit" variant="primary">
                        Entrar
                    </x-button>
                </div>
            </form>

            <footer class="auth-footer">
                Ainda não possui cadastro?
                <a href="{{ route('register') }}">Criar conta de doador</a>
            </footer>
        </section>
    </div>
@endsection
