@extends('layouts.admin', [
    'title' => 'Meu perfil',
    'subtitle' => 'Atualize seus dados de acesso e sua senha.',
])

@section('content')
    <div class="account-grid">
        <x-card title="Dados pessoais" subtitle="Nome e e-mail usados para identificar sua conta.">
            <form method="post" action="{{ route('profile.update') }}" class="form-stack">
                @csrf
                @method('PATCH')

                <x-field label="Nome" for="name" name="name" :required="true">
                    <input
                        class="form-control"
                        id="name"
                        name="name"
                        type="text"
                        autocomplete="name"
                        required
                        maxlength="255"
                        value="{{ is_string(old('name')) ? old('name') : $user->name }}"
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
                        value="{{ is_string(old('email')) ? old('email') : $user->email }}"
                    >
                </x-field>

                <div class="form-actions">
                    <x-button type="submit" variant="primary">Salvar dados</x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Alterar senha" subtitle="Confirme a senha atual para definir uma nova.">
            <form method="post" action="{{ route('profile.password') }}" class="form-stack">
                @csrf
                @method('PUT')

                <x-field label="Senha atual" for="current_password" name="current_password" :required="true">
                    <input
                        class="form-control"
                        id="current_password"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        required
                    >
                </x-field>

                <x-field label="Nova senha" for="password" name="password" :required="true" help="Use pelo menos 8 caracteres.">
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

                <x-field label="Confirmar nova senha" for="password_confirmation" name="password_confirmation" :required="true">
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
                    <x-button type="submit" variant="primary">Alterar senha</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
