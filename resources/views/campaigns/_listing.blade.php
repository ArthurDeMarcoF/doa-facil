@php($hasFilters = $search !== '' || $institutionId !== null || $city !== '')

<form class="filter-bar filter-bar-public" method="get" action="{{ $listingUrl }}#campanhas" aria-label="Filtrar campanhas">
    <x-field class="filter-group filter-group-search" label="Pesquisar campanhas" name="search">
        <span class="input-icon">
            <x-icon name="search" />
            <input class="form-control" id="search" name="search" type="search"
                placeholder="Título ou item necessário" maxlength="160" value="{{ $search }}">
        </span>
    </x-field>

    <x-field class="filter-group" label="Instituição" name="institution_id">
        <select class="form-control" id="institution_id" name="institution_id">
            <option value="">Todas as instituições</option>
            @foreach ($institutions as $institution)
                <option value="{{ $institution->id }}" @selected($institutionId === $institution->id)>
                    {{ $institution->name }}
                </option>
            @endforeach
        </select>
    </x-field>

    <x-field class="filter-group" label="Cidade" name="city">
        <select class="form-control" id="city" name="city">
            <option value="">Todas as cidades</option>
            @foreach ($cities as $option)
                <option value="{{ $option }}" @selected($city === $option)>{{ $option }}</option>
            @endforeach
        </select>
    </x-field>

    <div class="filter-actions">
        <x-button type="submit">Pesquisar</x-button>
        @if ($hasFilters)
            <x-button :href="$listingUrl.'#campanhas'" variant="outline">Limpar</x-button>
        @endif
    </div>
</form>

@if ($campaigns->isEmpty())
    <x-empty-state
        :icon="$hasFilters ? 'search' : 'megaphone'"
        :title="$hasFilters ? 'Nenhuma campanha encontrada' : 'Nenhuma campanha disponível no momento'"
        :description="$hasFilters ? 'Tente buscar por outro termo ou ajuste os filtros selecionados.' : 'Assim que novas campanhas solidárias forem publicadas, elas aparecerão aqui.'"
    >
        @if ($hasFilters)
            <x-button :href="$listingUrl.'#campanhas'" variant="outline" size="sm">
                Limpar filtros
            </x-button>
        @endif
    </x-empty-state>
@else
    <div class="campaign-grid">
        @foreach ($campaigns as $campaign)
            <x-campaign-card :campaign="$campaign" />
        @endforeach
    </div>
@endif

<x-pagination :paginator="$campaigns" label="Páginas de campanhas" />
