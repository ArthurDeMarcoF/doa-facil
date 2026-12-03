@extends('layouts.admin', [
    'title' => 'Meu perfil',
    'subtitle' => 'Atualize sua foto de perfil, seus dados de acesso e sua senha.',
])

@section('content')
    <x-card
        title="Foto de perfil"
        subtitle="Personalize sua conta com uma foto exibida no menu lateral e nos registros da plataforma."
    >
        <div
            class="avatar-uploader"
            data-avatar-uploader
            data-max-size="2097152"
            data-min-dimension="96"
            data-max-dimension="4096"
            data-initial-src="{{ $user->avatar_url ?? '' }}"
            data-initial-initials="{{ $user->initials ?: '?' }}"
            data-user-name="{{ $user->name }}"
        >
            <div class="avatar-dropzone" data-avatar-dropzone>
                <div class="avatar-stage">
                    <x-avatar :user="$user" size="xl" class="avatar-uploader-preview" data-avatar-preview />
                    <span class="avatar-preview-badge" data-avatar-preview-badge hidden>Pré-visualização</span>
                </div>

                <div class="avatar-uploader-body">
                    <p class="avatar-uploader-title">Arraste e solte uma imagem aqui ou selecione um arquivo</p>
                    <p class="form-help" id="avatar-help">
                        Formatos aceitos: JPG, PNG ou WebP de até 2 MB (entre 96×96 px e 4096×4096 px).
                    </p>
                    <p class="upload-file-meta" data-avatar-file-meta hidden></p>

                    <div class="avatar-uploader-controls">
                        <form
                            method="post"
                            action="{{ route('profile.avatar.update') }}"
                            enctype="multipart/form-data"
                            class="avatar-upload-form"
                            data-avatar-form
                        >
                            @csrf

                            <label for="avatar" class="sr-only">Selecionar foto de perfil</label>
                            <input
                                id="avatar"
                                name="avatar"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                class="sr-only"
                                tabindex="-1"
                                aria-hidden="true"
                                data-avatar-input
                                aria-describedby="avatar-help avatar-status"
                            >

                            <x-button type="button" variant="outline" data-avatar-trigger>
                                <x-icon name="camera" />
                                <span>Enviar nova foto</span>
                            </x-button>

                            <div class="avatar-pending-actions" data-avatar-pending-actions hidden>
                                <x-button type="submit" variant="primary" data-avatar-submit>
                                    <x-icon name="check" />
                                    <span>Salvar foto</span>
                                </x-button>
                                <x-button type="button" variant="outline" data-avatar-cancel>
                                    Cancelar
                                </x-button>
                            </div>
                        </form>

                        @if ($user->avatar_url)
                            <form
                                method="post"
                                action="{{ route('profile.avatar.destroy') }}"
                                class="avatar-remove-form"
                                data-confirm-form
                            >
                                @csrf
                                @method('DELETE')

                                <x-button
                                    type="submit"
                                    variant="danger"
                                    data-confirm-trigger
                                    aria-expanded="false"
                                    aria-controls="avatar-remove-confirm"
                                >
                                    <x-icon name="trash" />
                                    <span>Remover foto</span>
                                </x-button>

                                <div
                                    class="inline-confirm"
                                    id="avatar-remove-confirm"
                                    data-confirm-panel
                                    role="group"
                                    aria-label="Confirmar remoção da foto de perfil"
                                    hidden
                                >
                                    <span class="inline-confirm-text">Remover sua foto atual?</span>
                                    <div class="inline-confirm-actions">
                                        <x-button type="button" variant="danger" size="sm" data-confirm-accept>
                                            Confirmar remoção
                                        </x-button>
                                        <x-button type="button" variant="outline" size="sm" data-confirm-cancel>
                                            Cancelar
                                        </x-button>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <div class="upload-messages">
                <p class="upload-feedback" id="avatar-status" role="status" aria-live="polite" data-avatar-feedback hidden></p>
                <p class="form-error upload-error" role="alert" aria-live="assertive" data-avatar-error hidden></p>
                @error('avatar')
                    <span class="form-error" role="alert">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </x-card>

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
