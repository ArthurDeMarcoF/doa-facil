@extends('layouts.admin', [
    'title' => 'Usuários e representantes',
    'subtitle' => 'Gerencie contas de acesso, perfis de permissão e vínculos com instituições.',
])

@php
    use App\Enums\UserRole;

    $hasCreateFormInput = $errors->hasAny(['name', 'email', 'institution_id', 'password', 'password_confirmation'])
        || old('name') !== null
        || old('email') !== null;
@endphp

@section('header-actions')
    <x-button :href="route('institutions.index')" variant="outline" size="sm">
        <x-icon name="building" />
        <span>Ver instituições</span>
    </x-button>
@endsection

@section('content')
    <details class="card collapsible-card" @if ($hasCreateFormInput) open @endif>
        <summary class="card-header">
            <div class="card-header-text">
                <h2 class="card-title">Cadastrar novo representante</h2>
                <p class="card-subtitle">Crie uma conta de representante e, opcionalmente, vincule-a a uma instituição.</p>
            </div>
            <span class="collapsible-summary-indicator">
                <x-icon name="chevron-down" />
                <span class="collapsible-label-open">Abrir formulário</span>
                <span class="collapsible-label-close">Fechar formulário</span>
            </span>
        </summary>

        <div class="card-body">
            <form method="post" action="{{ route('users.store') }}" class="form-stack">
                @csrf

                <div class="form-grid">
                    <x-field class="col-4" label="Nome" for="name" name="name" :required="true">
                        <input
                            class="form-control"
                            id="name"
                            name="name"
                            type="text"
                            placeholder="Nome completo"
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
                            placeholder="representante@instituicao.org.br"
                            required
                            maxlength="255"
                            value="{{ is_string(old('email')) ? old('email') : '' }}"
                        >
                    </x-field>

                    <x-field class="col-4" label="Instituição (opcional)" for="institution_id" name="institution_id">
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
                        <x-icon name="user-plus" />
                        <span>Cadastrar representante</span>
                    </x-button>
                </div>
            </form>
        </div>
    </details>

    <form class="filter-bar" method="get" action="{{ route('users.index') }}" role="search">
        <div class="filter-group">
            <label class="form-label" for="user-search">Pesquisar usuário</label>
            <span class="input-icon">
                <x-icon name="search" />
                <input
                    class="form-control"
                    id="user-search"
                    name="search"
                    type="search"
                    placeholder="Nome ou e-mail"
                    value="{{ $search }}"
                >
            </span>
        </div>

        <div class="filter-group filter-group-sm">
            <label class="form-label" for="user-role">Perfil</label>
            <select class="form-control" id="user-role" name="role">
                <option value="">Todos os perfis</option>
                <option value="admin" @selected($role === 'admin')>Administrador</option>
                <option value="institution" @selected($role === 'institution')>Representante</option>
                <option value="donor" @selected($role === 'donor')>Doador</option>
            </select>
        </div>

        <div class="filter-group filter-group-sm">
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
            icon="users"
            title="Nenhum usuário encontrado"
            description="Não foram encontrados usuários com os critérios informados."
        >
            @if ($search !== '' || $role !== '' || $status !== '')
                <x-button :href="route('users.index')" variant="outline" size="sm">
                    Limpar filtros
                </x-button>
            @endif
        </x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col">Usuário</th>
                    <th scope="col">Perfil</th>
                    <th scope="col">Instituições vinculadas</th>
                    <th scope="col">Situação</th>
                    <th scope="col">Ações</th>
                </tr>
            </x-slot:head>

            @foreach ($users as $listedUser)
                @php
                    $isSelf = auth()->id() === $listedUser->id;
                    $userInitials = collect(preg_split('/\s+/', trim((string) $listedUser->name)))
                        ->filter()
                        ->take(2)
                        ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp
                <tr>
                    <td>
                        <div class="user-cell">
                            <span class="user-avatar-sm" aria-hidden="true">{{ $userInitials }}</span>
                            <div>
                                <strong>{{ $listedUser->name }}</strong>
                                <span class="table-secondary-text">{{ $listedUser->email }}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <form
                            method="post"
                            action="{{ route('users.update', $listedUser) }}"
                            class="inline-role-form"
                        >
                            @csrf
                            @method('PATCH')
                            <label class="sr-only" for="role-{{ $listedUser->id }}">Perfil de {{ $listedUser->name }}</label>
                            <select
                                class="form-control inline-role-select"
                                id="role-{{ $listedUser->id }}"
                                name="role"
                                @disabled($isSelf)
                            >
                                <option value="admin" @selected($listedUser->role === UserRole::Admin)>Administrador</option>
                                <option value="institution" @selected($listedUser->role === UserRole::Institution)>Representante</option>
                                <option value="donor" @selected($listedUser->role === UserRole::Donor)>Doador</option>
                            </select>
                            @if (! $isSelf)
                                <x-button type="submit" variant="outline" size="sm">
                                    Salvar
                                </x-button>
                            @endif
                        </form>
                    </td>
                    <td>
                        @if ($listedUser->role !== UserRole::Institution)
                            <span class="table-secondary-text">—</span>
                        @elseif ($listedUser->institutions->isEmpty())
                            <span class="table-secondary-text">Sem vínculo</span>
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
                        <x-badge :variant="$listedUser->active ? 'success' : 'neutral'" :dot="true">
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
