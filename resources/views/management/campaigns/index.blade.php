@extends('layouts.admin', ['title' => 'Campanhas'])

@php
    use App\Enums\CampaignStatus;
@endphp

@section('header-actions')
    <x-button :href="route('management.campaigns.create')">Nova campanha</x-button>
@endsection

@section('content')
    <div class="stats-grid">
        <x-card label="Total de campanhas" :value="$counts->sum()" />
        <x-card label="Abertas" :value="$counts->get(CampaignStatus::Open->value, 0)" />
        <x-card label="Encerradas" :value="$counts->get(CampaignStatus::Closed->value, 0)" />
        <x-card label="Canceladas" :value="$counts->get(CampaignStatus::Cancelled->value, 0)" />
    </div>

    <form class="filter-bar" method="get" action="{{ route('management.campaigns.index') }}">
        <x-field class="filter-group" label="Pesquisar por título" name="title">
            <input class="form-control" type="search" id="title" name="title" maxlength="255"
                value="{{ $filters['title'] ?? '' }}">
        </x-field>

        <x-field class="filter-group" label="Situação" name="status">
            <select class="form-control" id="status" name="status">
                <option value="">Todas</option>
                @foreach (CampaignStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
        </x-field>

        @if ($institutions !== null)
            <x-field class="filter-group" label="Instituição" name="institution_id">
                <select class="form-control" id="institution_id" name="institution_id">
                    <option value="">Todas</option>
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
            <x-button type="submit">Filtrar</x-button>
            <x-button :href="route('management.campaigns.index')" variant="outline">Limpar</x-button>
        </div>
    </form>

    @if ($campaigns->isEmpty())
        <x-empty-state title="Nenhuma campanha encontrada" />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col">Imagem</th>
                    <th scope="col">Título</th>
                    <th scope="col">Instituição</th>
                    <th scope="col">Data inicial</th>
                    <th scope="col">Data final</th>
                    <th scope="col">Doações</th>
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
                <tr class="is-clickable" data-href="{{ $editUrl }}">
                    <td><x-campaign-thumbnail :campaign="$campaign" /></td>
                    <td><a class="table-primary-link" href="{{ $editUrl }}">{{ $campaign->title }}</a></td>
                    <td>{{ $campaign->institution->name }}</td>
                    <td><time datetime="{{ $campaign->start_date->toDateString() }}">{{ $campaign->start_date->format('d/m/Y') }}</time></td>
                    <td>
                        @if ($campaign->end_date)
                            <time datetime="{{ $campaign->end_date->toDateString() }}">{{ $campaign->end_date->format('d/m/Y') }}</time>
                        @else
                            Sem data final
                        @endif
                    </td>
                    <td>{{ $campaign->donations_count }}</td>
                    <td><x-badge :variant="$badge">{{ $campaign->status->label() }}</x-badge></td>
                </tr>
            @endforeach
        </x-table>
    @endif

    <x-pagination :paginator="$campaigns" label="Paginação de campanhas" />
@endsection
