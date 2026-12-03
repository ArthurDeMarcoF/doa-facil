@extends('layouts.admin', [
    'title' => 'Usuários e representantes',
    'subtitle' => 'Gerencie contas de acesso, perfis de permissão e vínculos com instituições.',
])

@php
    use App\Enums\UserRole;

    $hasCreateFormInput = $errors->hasAny(['name', 'email', 'institution_id', 'password', 'password_confirmation'])
        || old('name') !== null
        || old('email') !== null;

    $editingUserId = is_scalar(old('editing_user_id')) && old('editing_user_id') !== ''
        ? (int) old('editing_user_id')
        : null;
    $modalErrorKeys = ['role', 'active', 'institution_ids', 'institution_ids.*'];
    $hasModalErrors = $editingUserId !== null && $errors->hasAny($modalErrorKeys);
    $modalOldRole = is_string(old('role')) ? old('role') : '';
    $modalOldActive = old('active') !== null
        ? (filter_var(old('active'), FILTER_VALIDATE_BOOLEAN) ? '1' : '0')
        : '';
    $modalOldInstitutions = collect(old('institution_ids', []))
        ->filter(fn ($id) => is_scalar($id))
        ->map(fn ($id) => (string) $id)
        ->implode(',');
    $modalInstitutionErrors = collect([
        ...$errors->get('institution_ids'),
        ...collect($errors->get('institution_ids.*'))->flatten()->all(),
    ])->unique()->values();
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
                </tr>
            </x-slot:head>

            @foreach ($users as $listedUser)
                @php
                    $isSelf = auth()->id() === $listedUser->id;
                    $roleLabel = match ($listedUser->role) {
                        UserRole::Admin => 'Administrador',
                        UserRole::Institution => 'Representante',
                        UserRole::Donor => 'Doador',
                    };
                    $roleBadgeVariant = match ($listedUser->role) {
                        UserRole::Admin => 'warning',
                        UserRole::Institution => 'success',
                        UserRole::Donor => 'neutral',
                    };
                @endphp
                <tr
                    class="is-clickable"
                    tabindex="0"
                    role="button"
                    aria-haspopup="dialog"
                    aria-label="Editar acesso de {{ $listedUser->name }}"
                    data-user-edit-trigger
                    data-user-id="{{ $listedUser->id }}"
                    data-user-name="{{ $listedUser->name }}"
                    data-user-email="{{ $listedUser->email }}"
                    data-user-avatar-url="{{ $listedUser->avatar_url ?? '' }}"
                    data-user-initials="{{ $listedUser->initials ?: '?' }}"
                    data-user-role="{{ $listedUser->role->value }}"
                    data-user-active="{{ $listedUser->active ? '1' : '0' }}"
                    data-user-is-self="{{ $isSelf ? 'true' : 'false' }}"
                    data-user-institutions="{{ $listedUser->institutions->pluck('id')->implode(',') }}"
                    data-user-update-url="{{ route('users.update', $listedUser) }}"
                    data-user-impersonate-url="{{ ! $isSelf && $listedUser->active && $listedUser->role !== UserRole::Admin && ! session()->has('impersonator_id') ? route('users.impersonate', $listedUser) : '' }}"
                >
                    <td>
                        <div class="user-cell">
                            <x-avatar :user="$listedUser" size="sm" />
                            <div>
                                <strong>{{ $listedUser->name }}</strong>
                                <span class="table-secondary-text">{{ $listedUser->email }}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <x-badge :variant="$roleBadgeVariant">
                            {{ $roleLabel }}
                        </x-badge>
                    </td>
                    <td>
                        @if ($listedUser->role !== UserRole::Institution)
                            <span class="table-secondary-text">—</span>
                        @elseif ($listedUser->institutions->isEmpty())
                            <span class="table-secondary-text">Sem vínculo</span>
                        @else
                            <div class="page-actions">
                                @foreach ($listedUser->institutions as $linkedInstitution)
                                    <span class="badge badge-neutral">
                                        {{ $linkedInstitution->name }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td>
                        <x-badge :variant="$listedUser->active ? 'success' : 'neutral'" :dot="true">
                            {{ $listedUser->active ? 'Ativo' : 'Inativo' }}
                        </x-badge>
                    </td>
                </tr>
            @endforeach
        </x-table>

        <x-pagination :paginator="$users" label="Paginação de usuários" />

        <dialog
            id="user-edit-modal"
            class="modal-dialog"
            aria-labelledby="user-edit-modal-title"
            data-user-edit-modal
            data-reopen-user-id="{{ $hasModalErrors ? $editingUserId : '' }}"
            data-old-role="{{ $hasModalErrors ? $modalOldRole : '' }}"
            data-old-active="{{ $hasModalErrors ? $modalOldActive : '' }}"
            data-old-institutions="{{ $hasModalErrors ? $modalOldInstitutions : '' }}"
        >
            <div class="modal-surface">
                <header class="modal-header">
                    <div class="modal-user-identity">
                        <span class="avatar avatar-lg" data-modal-avatar>
                            <span class="avatar-initials" aria-hidden="true">?</span>
                        </span>
                        <div class="modal-user-copy">
                            <h2 class="modal-title" id="user-edit-modal-title" data-modal-name>Editar usuário</h2>
                            <p class="modal-subtitle" data-modal-email></p>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="modal-close-btn"
                        data-modal-close
                        aria-label="Fechar modal de edição"
                    >
                        <x-icon name="x" />
                    </button>
                </header>

                <form method="post" action="" class="modal-form" data-user-edit-form>
                    @csrf
                    @method('PUT')
                    <input
                        type="hidden"
                        name="editing_user_id"
                        value="{{ $hasModalErrors ? $editingUserId : '' }}"
                        data-modal-user-id
                    >

                    <div class="modal-body">
                        <div class="callout modal-self-notice" data-modal-self-notice role="status" hidden>
                            <p class="callout-title">
                                <x-icon name="shield" />
                                <span>Sessão atual</span>
                            </p>
                            <p>Você não pode alterar o próprio acesso.</p>
                        </div>

                        <div class="form-field">
                            <label class="form-label" for="modal-user-role">
                                Perfil de acesso
                                <span class="form-required" aria-hidden="true">*</span>
                            </label>
                            <select
                                class="form-control"
                                id="modal-user-role"
                                name="role"
                                required
                                data-modal-role
                                @if ($hasModalErrors && $errors->has('role')) aria-invalid="true" @endif
                            >
                                <option value="admin">Administrador</option>
                                <option value="institution">Representante</option>
                                <option value="donor">Doador</option>
                            </select>
                            @if ($hasModalErrors && $errors->has('role'))
                                <span class="form-error" role="alert" data-modal-server-error>
                                    {{ $errors->first('role') }}
                                </span>
                            @endif
                        </div>

                        <fieldset class="modal-institutions-group" data-modal-institutions-group hidden>
                            <legend class="form-label">Instituições vinculadas</legend>
                            <p class="form-help">
                                Selecione as instituições sob responsabilidade deste representante.
                            </p>

                            @if ($institutions->count() > 4)
                                <span class="input-icon modal-checklist-search">
                                    <x-icon name="search" />
                                    <input
                                        type="search"
                                        class="form-control"
                                        placeholder="Filtrar instituições..."
                                        aria-label="Filtrar instituições"
                                        data-modal-institution-search
                                    >
                                </span>
                            @endif

                            <div class="checklist-box" data-modal-institution-list>
                                @forelse ($institutions as $institution)
                                    <label
                                        class="checklist-item"
                                        data-institution-item
                                        data-search-text="{{ mb_strtolower($institution->name.' '.$institution->city.' '.$institution->state) }}"
                                    >
                                        <input
                                            type="checkbox"
                                            class="checklist-checkbox"
                                            name="institution_ids[]"
                                            value="{{ $institution->id }}"
                                            data-modal-institution-checkbox
                                        >
                                        <span class="checklist-content">
                                            <span class="checklist-title">{{ $institution->name }}</span>
                                            <span class="checklist-meta">
                                                {{ $institution->city }}/{{ $institution->state }}@if (! $institution->active) • Inativa @endif
                                            </span>
                                        </span>
                                    </label>
                                @empty
                                    <p class="text-muted-note">Nenhuma instituição cadastrada.</p>
                                @endforelse
                            </div>

                            @if ($hasModalErrors && $modalInstitutionErrors->isNotEmpty())
                                @foreach ($modalInstitutionErrors as $instError)
                                    <span class="form-error" role="alert" data-modal-server-error>
                                        {{ $instError }}
                                    </span>
                                @endforeach
                            @endif
                        </fieldset>

                        <div class="form-field">
                            <span class="form-label" id="modal-user-active-label">Situação da conta</span>
                            <div class="switch-row">
                                <input type="hidden" name="active" value="0" data-modal-active-hidden>
                                <label class="switch-control" for="modal-user-active">
                                    <input
                                        type="checkbox"
                                        id="modal-user-active"
                                        name="active"
                                        value="1"
                                        role="switch"
                                        class="switch-input"
                                        data-modal-active
                                        aria-labelledby="modal-user-active-label"
                                        aria-describedby="modal-user-active-desc"
                                    >
                                    <span class="switch-track" aria-hidden="true">
                                        <span class="switch-thumb"></span>
                                    </span>
                                    <span class="switch-copy">
                                        <span class="switch-state" data-modal-active-state>Ativo</span>
                                        <span class="form-help" id="modal-user-active-desc" data-modal-active-help>
                                            Usuários ativos podem acessar a plataforma normalmente.
                                        </span>
                                    </span>
                                </label>
                            </div>
                            @if ($hasModalErrors && $errors->has('active'))
                                <span class="form-error" role="alert" data-modal-server-error>
                                    {{ $errors->first('active') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <footer class="modal-footer">
                        <button
                            type="submit"
                            form="user-impersonate-form"
                            class="btn btn-outline modal-impersonate-btn"
                            data-modal-impersonate
                            hidden
                        >
                            <x-icon name="arrow-right" />
                            <span>Entrar nesta conta</span>
                        </button>
                        <x-button type="button" variant="outline" data-modal-close>
                            Cancelar
                        </x-button>
                        <x-button type="submit" variant="primary" data-modal-submit>
                            Salvar alterações
                        </x-button>
                    </footer>
                </form>

                <form method="post" action="" id="user-impersonate-form" data-user-impersonate-form hidden>
                    @csrf
                </form>
            </div>
        </dialog>
    @endif
@endsection
