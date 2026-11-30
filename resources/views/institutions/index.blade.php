@extends('layouts.admin', [
    'title' => 'Instituições',
    'subtitle' => 'Consulte e gerencie as instituições sociais cadastradas e a quantidade de campanhas vinculadas.',
])

@section('header-actions')
    @can('create', \App\Models\Institution::class)
        <x-button :href="route('institutions.create')" variant="primary">
            Nova instituição
        </x-button>
    @endcan
@endsection

@section('content')
    <form class="filter-bar" method="get" action="{{ route('institutions.index') }}" role="search">
        <div class="filter-group">
            <label class="form-label" for="filter-search">Pesquisar por nome</label>
            <input
                class="form-control"
                id="filter-search"
                name="search"
                type="search"
                placeholder="Nome da instituição"
                value="{{ $search }}"
            >
        </div>

        <div class="filter-group" style="max-width: 15rem;">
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
            title="Nenhuma instituição encontrada"
            description="Não há instituições sociais que correspondam aos filtros aplicados."
        >
            @can('create', \App\Models\Institution::class)
                <x-button :href="route('institutions.create')" variant="primary" size="sm">
                    Nova instituição
                </x-button>
            @endcan
        </x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th>Nome</th>
                    <th>Cidade</th>
                    <th>Telefone</th>
                    <th>E-mail</th>
                    <th>Situação</th>
                    <th>Quantidade de campanhas</th>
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
                        <x-badge :variant="$institution->active ? 'success' : 'neutral'">
                            {{ $institution->active ? 'Ativa' : 'Inativa' }}
                        </x-badge>
                    </td>
                    <td>{{ $institution->campaigns_count }}</td>
                </tr>
            @endforeach
        </x-table>

        <x-pagination :paginator="$institutions" label="Paginação de instituições" />
    @endif
@endsection
