@extends('layouts.admin', [
    'title' => 'Usuários e representantes',
    'subtitle' => 'Cadastre representantes, vincule instituições, ative ou inative contas e gerencie permissões com segurança.',
])

@php
    use App\Enums\UserRole;
@endphp

@section('header-actions')
    <x-button :href="route('institutions.index')" variant="outline" size="sm">
        Ver instituições
    </x-button>
@endsection

@section('content')
    <x-card
        title="Cadastrar usuário representante"
        subtitle="Crie uma nova conta com perfil de representante e, opcionalmente, vincule-a a uma instituição."
    >
        <form method="post" action="{{ route('users.store') }}" class="form-stack">
            @csrf

            <div class="form-grid">
                <x-field class="col-4" label="Nome" for="name" name="name" :required="true">
                    <input
                        class="form-control"
                        id="name"
                        name="name"
                        type="text"
                        required
                        maxlength="255"
                        value="{{ is_string(old('name')) ? old('name') : '' }}"
                    >
                </x-field>

                <x-field class="col-4" label="E-mail" for="email" name="email" :required="true">
                    <input
                        class="form-control"
                        id="email"
                        name="email"
                        type="email"
                        required
                        maxlength="255"
                        value="{{ is_string(old('email')) ? old('email') : '' }}"
                    >
                </x-field>

                <x-field class="col-4" label="Vincular à instituição (opcional)" for="institution_id" name="institution_id">
                    <select class="form-control" id="institution_id" name="institution_id">
                        <option value="">Sem vínculo inicial</option>
                        @foreach ($institutions as $institution)
                            <option value="{{ $institution->id }}" @selected((int) old('institution_id') === $institution->id)>
                                {{ $institution->name }} ({{ $institution->city }}/{{ $institution->state }})
                            </option>
                        @endforeach
                    </select>
                </x-field>

                <x-field class="col-6" label="Senha" for="password" name="password" :required="true" help="Mínimo de 8 caracteres.">
                    <input
                        class="form-control"
                        id="password"
                        name="password"
                        type="password"
                        required
                        minlength="8"
                    >
                </x-field>

                <x-field class="col-6" label="Confirmar senha" for="password_confirmation" name="password_confirmation" :required="true">
                    <input
                        class="form-control"
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        minlength="8"
                    >
                </x-field>
            </div>

            <div class="form-actions">
                <x-button type="submit" variant="primary">
                    Cadastrar representante
                </x-button>
            </div>
        </form>
    </x-card>

    <form class="filter-bar" method="get" action="{{ route('users.index') }}" role="search">
        <div class="filter-group">
            <label class="form-label" for="user-search">Pesquisar usuário</label>
            <input
                class="form-control"
                id="user-search"
                name="search"
                type="search"
                placeholder="Nome ou e-mail"
                value="{{ $search }}"
            >
        </div>

        <div class="filter-group" style="max-width: 15rem;">
            <label class="form-label" for="user-role">Perfil</label>
            <select class="form-control" id="user-role" name="role">
                <option value="">Todos os perfis</option>
                <option value="admin" @selected($role === 'admin')>Administrador</option>
                <option value="institution" @selected($role === 'institution')>Representante</option>
                <option value="donor" @selected($role === 'donor')>Doador</option>
            </select>
        </div>

        <div class="filter-group" style="max-width: 14rem;">
            <label class="form-label" for="user-status">Situação</label>
            <select class="form-control" id="user-status" name="status">
                <option value="">Todas as situações</option>
                <option value="active" @selected($status === 'active')>Ativo</option>
                <option value="inactive" @selected($status === 'inactive')>Inativo</option>
            </select>
        </div>

        <div class="filter-actions">
            <x-button type="submit" variant="primary">
                Filtrar
            </x-button>
            @if ($search !== '' || $role !== '' || $status !== '')
                <x-button :href="route('users.index')" variant="outline">
                    Limpar
                </x-button>
            @endif
        </div>
    </form>

    @if ($users->isEmpty())
        <x-empty-state
            title="Nenhum usuário encontrado"
            description="Não foram encontrados usuários com os critérios informados."
        />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th>Usuário</th>
                    <th>Perfil e permissões</th>
                    <th>Instituições vinculadas</th>
                    <th>Situação</th>
                    <th>Ações</th>
                </tr>
            </x-slot:head>

            @foreach ($users as $listedUser)
                @php
                    $isSelf = auth()->id() === $listedUser->id;
                @endphp
                <tr>
                    <td>
                        <strong>{{ $listedUser->name }}</strong>
                        <span class="table-secondary-text">{{ $listedUser->email }}</span>
                    </td>
                    <td>
                        <form
                            method="post"
                            action="{{ route('users.update', $listedUser) }}"
                            class="page-actions"
                        >
                            @csrf
                            @method('PATCH')
                            <label class="sr-only" for="role-{{ $listedUser->id }}">Perfil de {{ $listedUser->name }}</label>
                            <select
                                class="form-control"
                                id="role-{{ $listedUser->id }}"
                                name="role"
                                style="width: auto; min-width: 11rem;"
                                @disabled($isSelf)
                            >
                                <option value="admin" @selected($listedUser->role === UserRole::Admin)>Administrador</option>
                                <option value="institution" @selected($listedUser->role === UserRole::Institution)>Representante</option>
                                <option value="donor" @selected($listedUser->role === UserRole::Donor)>Doador</option>
                            </select>
                            @if (! $isSelf)
                                <x-button type="submit" variant="outline" size="sm">
                                    Salvar perfil
                                </x-button>
                            @endif
                        </form>
                    </td>
                    <td>
                        @if ($listedUser->role !== UserRole::Institution)
                            <span class="table-secondary-text">Não aplicável ao perfil</span>
                        @elseif ($listedUser->institutions->isEmpty())
                            <span class="table-secondary-text">Nenhuma instituição vinculada</span>
                        @else
                            <div class="page-actions">
                                @foreach ($listedUser->institutions as $linkedInstitution)
                                    <a
                                        href="{{ route('institutions.edit', $linkedInstitution) }}"
                                        class="badge badge-neutral"
                                    >
                                        {{ $linkedInstitution->name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td>
                        <x-badge :variant="$listedUser->active ? 'success' : 'neutral'">
                            {{ $listedUser->active ? 'Ativo' : 'Inativo' }}
                        </x-badge>
                    </td>
                    <td>
                        @if ($isSelf)
                            <span class="table-secondary-text">Sessão atual</span>
                        @else
                            <form method="post" action="{{ route('users.toggle-active', $listedUser) }}">
                                @csrf
                                @method('PATCH')
                                <x-button
                                    type="submit"
                                    :variant="$listedUser->active ? 'danger' : 'outline'"
                                    size="sm"
                                >
                                    {{ $listedUser->active ? 'Inativar' : 'Ativar' }}
                                </x-button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>

        <x-pagination :paginator="$users" label="Paginação de usuários" />
    @endif
@endsection
