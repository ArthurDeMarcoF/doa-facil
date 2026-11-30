@php($hasFilters = $search !== '' || $institutionId !== null || $city !== '')

<form class="filter-bar" method="get" action="{{ $listingUrl }}#campanhas" aria-label="Filtrar campanhas">
    <x-field class="filter-group" label="Pesquisar campanhas" name="search">
        <input class="form-control" id="search" name="search" type="search"
            placeholder="Título ou item necessário" maxlength="160" value="{{ $search }}">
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
        :title="$hasFilters ? 'Nenhuma campanha encontrada' : 'Nenhuma campanha disponível'"
        :description="$hasFilters ? 'Experimente outro termo ou ajuste os filtros.' : 'As campanhas abertas vão aparecer aqui.'"
    />
@else
    <div class="campaign-grid">
        @foreach ($campaigns as $campaign)
            <x-campaign-card :campaign="$campaign" />
        @endforeach
    </div>
@endif

<x-pagination :paginator="$campaigns" label="Páginas de campanhas" />
