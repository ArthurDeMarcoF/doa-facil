@extends('layouts.admin', [
    'title' => $institution->name,
    'subtitle' => 'Edição cadastral e consulta de representantes vinculados à instituição.',
])

@section('header-actions')
    <x-button :href="route('institutions.index')" variant="outline" size="sm">
        Voltar para instituições
    </x-button>
@endsection

@section('content')
    <div class="stats-grid">
        <x-card
            label="Situação cadastral"
            :value="$institution->active ? 'Ativa' : 'Inativa'"
            :description="$institution->active ? 'Apta a publicar campanhas sociais' : 'Publicação e exibição pública de campanhas bloqueadas'"
        />
        <x-card
            label="Campanhas vinculadas"
            :value="$institution->campaigns_count"
            description="Histórico preservado de campanhas da instituição"
        />
        <x-card
            label="Representantes vinculados"
            :value="$institution->representatives->count()"
            description="Usuários autorizados a gerenciar a instituição"
        />
    </div>

    <x-card
        title="Dados cadastrais da instituição"
        subtitle="Mantenha as informações de contato e localização sempre atualizadas."
    >
        <form method="post" action="{{ route('institutions.update', $institution) }}" class="form-stack">
            @csrf
            @method('PUT')

            @include('institutions._form')

            <div class="form-actions">
                <x-button type="submit" variant="primary">
                    Salvar alterações
                </x-button>
                <x-button :href="route('institutions.index')" variant="outline">
                    Voltar
                </x-button>
            </div>
        </form>
    </x-card>

    <x-card
        title="Representantes vinculados"
        subtitle="Usuários autorizados a consultar e atualizar os dados desta instituição."
    >
        @if ($institution->representatives->isEmpty())
            <x-empty-state
                title="Nenhum representante vinculado"
                description="Esta instituição ainda não possui usuários representantes vinculados."
            />
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Situação do usuário</th>
                        @can('manage-representatives')
                            <th>Ações</th>
                        @endcan
                    </tr>
                </x-slot:head>

                @foreach ($institution->representatives as $representative)
                    <tr>
                        <td><strong>{{ $representative->name }}</strong></td>
                        <td>{{ $representative->email }}</td>
                        <td>
                            <x-badge :variant="$representative->active ? 'success' : 'neutral'">
                                {{ $representative->active ? 'Ativo' : 'Inativo' }}
                            </x-badge>
                        </td>
                        @can('manage-representatives')
                            <td>
                                <div class="page-actions">
                                    <form method="post" action="{{ route('users.toggle-active', $representative) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-button type="submit" variant="outline" size="sm">
                                            {{ $representative->active ? 'Inativar usuário' : 'Ativar usuário' }}
                                        </x-button>
                                    </form>

                                    <form
                                        method="post"
                                        action="{{ route('institutions.representatives.destroy', [$institution, $representative]) }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="danger" size="sm">
                                            Remover vínculo
                                        </x-button>
                                    </form>
                                </div>
                            </td>
                        @endcan
                    </tr>
                @endforeach
            </x-table>
        @endif

        @can('manage-representatives')
            <div class="form-grid" style="margin-top: 1.5rem;">
                <div class="col-6">
                    <x-card
                        title="Vincular representante existente"
                        subtitle="Selecione um usuário com perfil de representante já cadastrado."
                    >
                        @if ($availableRepresentatives->isEmpty())
                            <p style="margin-bottom: 0; color: var(--color-text-muted); font-size: 0.9375rem;">
                                Todos os representantes cadastrados já estão vinculados a esta instituição ou ainda não há outros representantes disponíveis.
                            </p>
                        @else
                            <form
                                method="post"
                                action="{{ route('institutions.representatives.store', $institution) }}"
                                class="form-stack"
                            >
                                @csrf

                                <x-field label="Representante" for="user_id" name="user_id" :required="true">
                                    <select class="form-control" id="user_id" name="user_id" required>
                                        <option value="">Selecione um representante</option>
                                        @foreach ($availableRepresentatives as $candidate)
                                            <option value="{{ $candidate->id }}" @selected((int) old('user_id') === $candidate->id)>
                                                {{ $candidate->name }} ({{ $candidate->email }}){{ $candidate->active ? '' : ' — Inativo' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </x-field>

                                <div class="form-actions">
                                    <x-button type="submit" variant="primary" size="sm">
                                        Vincular representante
                                    </x-button>
                                </div>
                            </form>
                        @endif
                    </x-card>
                </div>

                <div class="col-6">
                    <x-card
                        title="Cadastrar e vincular novo representante"
                        subtitle="Crie um novo usuário representante já vinculado a esta instituição."
                    >
                        <form
                            method="post"
                            action="{{ route('institutions.representatives.store', $institution) }}"
                            class="form-stack"
                        >
                            @csrf

                            <x-field label="Nome do representante" for="rep_name" name="name" :required="true">
                                <input
                                    class="form-control"
                                    id="rep_name"
                                    name="name"
                                    type="text"
                                    required
                                    maxlength="255"
                                    value="{{ is_string(old('name')) ? old('name') : '' }}"
                                >
                            </x-field>

                            <x-field label="E-mail do representante" for="rep_email" name="email" :required="true">
                                <input
                                    class="form-control"
                                    id="rep_email"
                                    name="email"
                                    type="email"
                                    required
                                    maxlength="255"
                                    value="{{ is_string(old('email')) ? old('email') : '' }}"
                                >
                            </x-field>

                            <x-field label="Senha inicial" for="rep_password" name="password" :required="true" help="Mínimo de 8 caracteres.">
                                <input
                                    class="form-control"
                                    id="rep_password"
                                    name="password"
                                    type="password"
                                    required
                                    minlength="8"
                                >
                            </x-field>

                            <x-field label="Confirmar senha" for="rep_password_confirmation" name="password_confirmation" :required="true">
                                <input
                                    class="form-control"
                                    id="rep_password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    required
                                    minlength="8"
                                >
                            </x-field>

                            <div class="form-actions">
                                <x-button type="submit" variant="secondary" size="sm">
                                    Cadastrar e vincular
                                </x-button>
                            </div>
                        </form>
                    </x-card>
                </div>
            </div>
        @endcan
    </x-card>
@endsection
