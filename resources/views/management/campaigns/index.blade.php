@extends('layouts.admin', [
    'title' => 'Gerenciar campanhas',
    'subtitle' => 'Crie novas campanhas, atualize os itens necessários e acompanhe o período de arrecadação.',
])

@php
    use App\Enums\CampaignStatus;

    $hasFilters = ! empty(array_filter($filters ?? [], fn ($value) => $value !== null && $value !== ''));
@endphp

@section('header-actions')
    <x-button :href="route('management.campaigns.create')" variant="primary" size="sm">
        <x-icon name="plus" />
        <span>Nova campanha</span>
    </x-button>
@endsection

@section('content')
    <div class="stats-grid">
        <x-card
            label="Total de campanhas"
            :value="$counts->sum()"
            description="Todas as campanhas cadastradas"
            icon="megaphone"
            tone="neutral"
        />
        <x-card
            label="Abertas"
            :value="$counts->get(CampaignStatus::Open->value, 0)"
            description="Recebendo doações atualmente"
            icon="check-circle"
            tone="success"
        />
        <x-card
            label="Encerradas"
            :value="$counts->get(CampaignStatus::Closed->value, 0)"
            description="Arrecadação finalizada"
            icon="clock"
            tone="neutral"
        />
        <x-card
            label="Canceladas"
            :value="$counts->get(CampaignStatus::Cancelled->value, 0)"
            description="Campanhas canceladas"
            icon="x-circle"
            tone="danger"
        />
    </div>

    <form class="filter-bar" method="get" action="{{ route('management.campaigns.index') }}" role="search">
        <x-field class="filter-group" label="Pesquisar por título" name="title">
            <span class="input-icon">
                <x-icon name="search" />
                <input
                    class="form-control"
                    type="search"
                    id="title"
                    name="title"
                    placeholder="Buscar pelo título da campanha"
                    maxlength="255"
                    value="{{ $filters['title'] ?? '' }}"
                >
            </span>
        </x-field>

        <x-field class="filter-group filter-group-sm" label="Situação" name="status">
            <select class="form-control" id="status" name="status">
                <option value="">Todas as situações</option>
                @foreach (CampaignStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
        </x-field>

        @if ($institutions !== null)
            <x-field class="filter-group filter-group-md" label="Instituição" name="institution_id">
                <select class="form-control" id="institution_id" name="institution_id">
                    <option value="">Todas as instituições</option>
                    @foreach ($institutions as $institution)
                        <option value="{{ $institution->id }}"
                            @selected((string) ($filters['institution_id'] ?? '') === (string) $institution->id)>
                            {{ $institution->name }}
                        </option>
                    @endforeach
                </select>
            </x-field>
        @endif

        <div class="filter-actions">
            <x-button type="submit" variant="primary">Filtrar</x-button>
            @if ($hasFilters)
                <x-button :href="route('management.campaigns.index')" variant="outline">Limpar</x-button>
            @endif
        </div>
    </form>

    @if ($campaigns->isEmpty())
        <x-empty-state
            :icon="$hasFilters ? 'search' : 'megaphone'"
            title="Nenhuma campanha encontrada"
            :description="$hasFilters ? 'Nenhuma campanha corresponde aos filtros aplicados.' : 'Crie sua primeira campanha para começar a receber doações.'"
        >
            @if ($hasFilters)
                <x-button :href="route('management.campaigns.index')" variant="outline" size="sm">
                    Limpar filtros
                </x-button>
            @else
                <x-button :href="route('management.campaigns.create')" variant="primary" size="sm">
                    <x-icon name="plus" />
                    <span>Nova campanha</span>
                </x-button>
            @endif
        </x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col">Imagem</th>
                    <th scope="col">Título</th>
                    <th scope="col">Instituição</th>
                    <th scope="col">Data inicial</th>
                    <th scope="col">Data final</th>
                    <th scope="col" class="col-numeric">Doações</th>
                    <th scope="col">Situação</th>
                </tr>
            </x-slot:head>

            @foreach ($campaigns as $campaign)
                @php
                    $editUrl = route('management.campaigns.edit', $campaign);
                    $badge = match ($campaign->status) {
                        CampaignStatus::Open => 'success',
                        CampaignStatus::Closed => 'neutral',
                        CampaignStatus::Cancelled => 'danger',
                    };
                @endphp
                <tr class="is-clickable" data-href="{{ $editUrl }}" tabindex="0">
                    <td><x-campaign-thumbnail :campaign="$campaign" /></td>
                    <td><a class="table-primary-link" href="{{ $editUrl }}">{{ $campaign->title }}</a></td>
                    <td>{{ $campaign->institution->name }}</td>
                    <td><time datetime="{{ $campaign->start_date->toDateString() }}">{{ $campaign->start_date->format('d/m/Y') }}</time></td>
                    <td>
                        @if ($campaign->end_date)
                            <time datetime="{{ $campaign->end_date->toDateString() }}">{{ $campaign->end_date->format('d/m/Y') }}</time>
                        @else
                            <span class="table-secondary-text">Sem data final</span>
                        @endif
                    </td>
                    <td class="col-numeric">{{ $campaign->donations_count }}</td>
                    <td><x-badge :variant="$badge" :dot="true">{{ $campaign->status->label() }}</x-badge></td>
                </tr>
            @endforeach
        </x-table>
    @endif

    <x-pagination :paginator="$campaigns" label="Paginação de campanhas" />
@endsection
