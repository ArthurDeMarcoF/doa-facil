@extends('layouts.admin', [
    'title' => 'Instituições',
    'subtitle' => 'Consulte e gerencie as instituições cadastradas, seus contatos e o número de campanhas vinculadas.',
])

@section('header-actions')
    @can('create', \App\Models\Institution::class)
        <x-button :href="route('institutions.create')" variant="primary" size="sm">
            <x-icon name="plus" />
            <span>Nova instituição</span>
        </x-button>
    @endcan
@endsection

@section('content')
    <form class="filter-bar" method="get" action="{{ route('institutions.index') }}" role="search">
        <div class="filter-group">
            <label class="form-label" for="filter-search">Pesquisar por nome</label>
            <span class="input-icon">
                <x-icon name="search" />
                <input
                    class="form-control"
                    id="filter-search"
                    name="search"
                    type="search"
                    placeholder="Nome da instituição"
                    value="{{ $search }}"
                >
            </span>
        </div>

        <div class="filter-group filter-group-sm">
            <label class="form-label" for="filter-status">Situação</label>
            <select class="form-control" id="filter-status" name="status">
                <option value="">Todas as situações</option>
                <option value="active" @selected($status === 'active')>Ativa</option>
                <option value="inactive" @selected($status === 'inactive')>Inativa</option>
            </select>
        </div>

        <div class="filter-actions">
            <x-button type="submit" variant="primary">
                Filtrar
            </x-button>
            @if ($search !== '' || $status !== '')
                <x-button :href="route('institutions.index')" variant="outline">
                    Limpar
                </x-button>
            @endif
        </div>
    </form>

    @if ($institutions->isEmpty())
        <x-empty-state
            :icon="($search !== '' || $status !== '') ? 'search' : 'building'"
            title="Nenhuma instituição encontrada"
            :description="($search !== '' || $status !== '') ? 'Não há instituições que correspondam aos filtros aplicados.' : 'Cadastre a primeira instituição para começar a gerenciar campanhas.'"
        >
            @if ($search !== '' || $status !== '')
                <x-button :href="route('institutions.index')" variant="outline" size="sm">
                    Limpar filtros
                </x-button>
            @endif
            @can('create', \App\Models\Institution::class)
                <x-button :href="route('institutions.create')" variant="primary" size="sm">
                    <x-icon name="plus" />
                    <span>Nova instituição</span>
                </x-button>
            @endcan
        </x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col">Nome</th>
                    <th scope="col">Cidade</th>
                    <th scope="col">Telefone</th>
                    <th scope="col">E-mail</th>
                    <th scope="col">Situação</th>
                    <th scope="col" class="col-numeric">Campanhas</th>
                </tr>
            </x-slot:head>

            @foreach ($institutions as $institution)
                <tr
                    class="is-clickable"
                    data-href="{{ route('institutions.edit', $institution) }}"
                    tabindex="0"
                >
                    <td>
                        <a class="table-primary-link" href="{{ route('institutions.edit', $institution) }}">
                            {{ $institution->name }}
                        </a>
                        @if ($institution->document)
                            <span class="table-secondary-text">Doc.: {{ $institution->document }}</span>
                        @endif
                    </td>
                    <td>{{ $institution->city }}/{{ $institution->state }}</td>
                    <td>{{ $institution->phone }}</td>
                    <td>{{ $institution->email }}</td>
                    <td>
                        <x-badge :variant="$institution->active ? 'success' : 'neutral'" :dot="true">
                            {{ $institution->active ? 'Ativa' : 'Inativa' }}
                        </x-badge>
                    </td>
                    <td class="col-numeric">{{ $institution->campaigns_count }}</td>
                </tr>
            @endforeach
        </x-table>

        <x-pagination :paginator="$institutions" label="Paginação de instituições" />
    @endif
@endsection
