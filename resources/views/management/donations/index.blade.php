@extends('layouts.admin', [
    'title' => 'Controle de doações',
    'subtitle' => 'Acompanhe as doações destinadas às campanhas e confirme o recebimento dos itens entregues.',
])

@php
    use App\Enums\DonationStatus;

    $hasFilters = ! empty(array_filter($filters ?? [], fn ($value) => $value !== null && $value !== ''));
@endphp

@section('content')
    <div class="stats-grid">
        <x-card
            label="Total de doações"
            :value="$counts->sum()"
            description="Doações vinculadas às suas campanhas"
            icon="gift"
            tone="neutral"
        />
        <x-card
            label="Pendentes"
            :value="$counts->get(DonationStatus::Pending->value, 0)"
            description="Aguardando entrega e confirmação"
            icon="clock"
            tone="warning"
        />
        <x-card
            label="Recebidas"
            :value="$counts->get(DonationStatus::Received->value, 0)"
            description="Recebimentos confirmados"
            icon="check-circle"
            tone="success"
        />
        <x-card
            label="Canceladas"
            :value="$counts->get(DonationStatus::Cancelled->value, 0)"
            description="Canceladas pelos doadores"
            icon="x-circle"
            tone="danger"
        />
    </div>

    <form class="filter-bar" method="get" action="{{ route('management.donations.index') }}" role="search">
        <x-field class="filter-group" label="Campanha" name="campaign_id">
            <select class="form-control" id="campaign_id" name="campaign_id">
                <option value="">Todas as campanhas</option>
                @foreach ($campaigns as $campaignOption)
                    <option
                        value="{{ $campaignOption->id }}"
                        @selected((string) ($filters['campaign_id'] ?? '') === (string) $campaignOption->id)
                    >
                        {{ $campaignOption->title }} ({{ $campaignOption->institution->name }})
                    </option>
                @endforeach
            </select>
        </x-field>

        <x-field class="filter-group filter-group-sm" label="Situação" name="status">
            <select class="form-control" id="status" name="status">
                <option value="">Todas as situações</option>
                @foreach (DonationStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected(($filters['status'] ?? null) === $case->value)>
                        {{ $case->label() }}
                    </option>
                @endforeach
            </select>
        </x-field>

        <x-field class="filter-group filter-group-sm" label="Período inicial" name="start_date">
            <input
                class="form-control"
                type="date"
                id="start_date"
                name="start_date"
                value="{{ $filters['start_date'] ?? '' }}"
            >
        </x-field>

        <x-field class="filter-group filter-group-sm" label="Período final" name="end_date">
            <input
                class="form-control"
                type="date"
                id="end_date"
                name="end_date"
                value="{{ $filters['end_date'] ?? '' }}"
            >
        </x-field>

        <div class="filter-actions">
            <x-button type="submit" variant="primary">
                Filtrar
            </x-button>
            @if ($hasFilters)
                <x-button :href="route('management.donations.index')" variant="outline">
                    Limpar
                </x-button>
            @endif
        </div>
    </form>

    @if ($donations->isEmpty())
        <x-empty-state
            :icon="$hasFilters ? 'search' : 'gift'"
            title="Nenhuma doação encontrada"
            :description="$hasFilters ? 'Não há registros de doações que correspondam aos filtros selecionados.' : 'As doações registradas nas suas campanhas aparecerão aqui.'"
        >
            @if ($hasFilters)
                <x-button :href="route('management.donations.index')" variant="outline" size="sm">
                    Limpar filtros
                </x-button>
            @endif
        </x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col">Doador</th>
                    <th scope="col">Campanha</th>
                    <th scope="col">Contribuição</th>
                    <th scope="col">Quantidade</th>
                    <th scope="col">Data</th>
                    <th scope="col">Situação</th>
                    <th scope="col">Ações</th>
                </tr>
            </x-slot:head>

            @foreach ($donations as $donation)
                @php
                    $detailUrl = route('donations.show', $donation);
                @endphp
                <tr class="is-clickable" data-href="{{ $detailUrl }}" tabindex="0">
                    <td>
                        <div class="user-cell">
                            <x-avatar :user="$donation->donor" size="sm" />
                            <div>
                                <a class="table-primary-link" href="{{ $detailUrl }}">
                                    {{ $donation->donor->name }}
                                </a>
                                <span class="table-secondary-text">{{ $donation->donor->email }}</span>
                            </div>
                        </div>
                    </td>
                    <td>
                        {{ $donation->campaign->title }}
                        <span class="table-secondary-text">{{ $donation->campaign->institution->name }}</span>
                    </td>
                    <td>{{ $donation->description }}</td>
                    <td><strong>{{ $donation->formattedQuantity() }} {{ $donation->unit }}</strong></td>
                    <td>
                        <time datetime="{{ $donation->created_at->toIso8601String() }}">
                            {{ $donation->created_at->format('d/m/Y H:i') }}
                        </time>
                    </td>
                    <td>
                        <x-badge :variant="$donation->status->badgeVariant()" :dot="true">
                            {{ $donation->status->label() }}
                        </x-badge>
                        @if ($donation->received_at && $donation->receiver)
                            <span class="table-secondary-text">
                                Por {{ $donation->receiver->name }}
                            </span>
                        @endif
                    </td>
                    <td>
                        <div class="table-actions">
                            <x-button :href="$detailUrl" variant="outline" size="sm">
                                Detalhes
                            </x-button>

                            @can('confirmReceipt', $donation)
                                <form method="post" action="{{ route('management.donations.confirm', $donation) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" variant="primary" size="sm">
                                        <x-icon name="check" />
                                        <span>Confirmar</span>
                                    </x-button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        <x-pagination :paginator="$donations" label="Paginação de doações" />
    @endif
@endsection
