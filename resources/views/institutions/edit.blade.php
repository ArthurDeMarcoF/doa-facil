@extends('layouts.admin', [
    'title' => $institution->name,
    'subtitle' => 'Atualize os dados cadastrais e gerencie os representantes vinculados.',
])

@section('header-actions')
    <x-button :href="route('institutions.index')" variant="outline" size="sm">
        <x-icon name="arrow-left" />
        <span>Voltar para instituições</span>
    </x-button>
@endsection

@section('content')
    <div class="stats-grid">
        <x-card
            class="stat-card-compact"
            label="Situação cadastral"
            :value="$institution->active ? 'Ativa' : 'Inativa'"
            :description="$institution->active ? 'Apta a publicar campanhas abertas' : 'Publicação e exibição pública bloqueadas'"
            :icon="$institution->active ? 'check-circle' : 'x-circle'"
            :tone="$institution->active ? 'success' : 'neutral'"
        />
        <x-card
            label="Campanhas vinculadas"
            :value="$institution->campaigns_count"
            description="Total de campanhas criadas por esta instituição"
            icon="megaphone"
            tone="primary"
        />
        <x-card
            label="Representantes"
            :value="$institution->representatives->count()"
            description="Contas autorizadas a gerenciar esta instituição"
            icon="users"
            tone="neutral"
        />
    </div>

    <x-card
        title="Dados cadastrais da instituição"
        subtitle="Mantenha as informações de contato e endereço sempre atualizadas para orientar os doadores."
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
        subtitle="Usuários autorizados a gerenciar campanhas, doações e dados desta instituição."
    >
        @if ($institution->representatives->isEmpty())
            <x-empty-state
                icon="users"
                title="Nenhum representante vinculado"
                description="Esta instituição ainda não possui representantes vinculados."
            />
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Situação</th>
                        @can('manage-representatives')
                            <th scope="col">Ações</th>
                        @endcan
                    </tr>
                </x-slot:head>

                @foreach ($institution->representatives as $representative)
                    <tr>
                        <td>
                            <div class="user-cell">
                                <x-avatar :user="$representative" size="sm" />
                                <strong>{{ $representative->name }}</strong>
                            </div>
                        </td>
                        <td>{{ $representative->email }}</td>
                        <td>
                            <x-badge :variant="$representative->active ? 'success' : 'neutral'" :dot="true">
                                {{ $representative->active ? 'Ativo' : 'Inativo' }}
                            </x-badge>
                        </td>
                        @can('manage-representatives')
                            <td>
                                <div class="table-actions">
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
            <div class="form-grid mt-lg">
                <div class="col-6">
                    <section class="subcard">
                        <header class="subcard-header">
                            <h3 class="subcard-title">Vincular representante existente</h3>
                            <p class="subcard-subtitle">Selecione uma conta de representante já cadastrada na plataforma.</p>
                        </header>

                        @if ($availableRepresentatives->isEmpty())
                            <p class="text-muted-note">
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
                    </section>
                </div>

                <div class="col-6">
                    <section class="subcard">
                        <header class="subcard-header">
                            <h3 class="subcard-title">Cadastrar e vincular novo representante</h3>
                            <p class="subcard-subtitle">Crie uma nova conta de representante já associada a esta instituição.</p>
                        </header>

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
                                    <x-icon name="user-plus" />
                                    <span>Cadastrar e vincular</span>
                                </x-button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        @endcan
    </x-card>
@endsection
