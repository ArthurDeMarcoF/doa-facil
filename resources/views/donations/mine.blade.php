@extends('layouts.admin', [
    'title' => 'Minhas doações',
    'subtitle' => 'Acompanhe as doações físicas que você registrou e consulte as orientações para entrega.',
])

@php
    use App\Enums\DonationStatus;
@endphp

@section('header-actions')
    <x-button :href="route('campaigns.index')" variant="primary" size="sm">
        Campanhas públicas
    </x-button>
@endsection

@section('content')
    <div class="stats-grid">
        <x-card
            label="Total de doações"
            :value="$counts->sum()"
            description="Registros realizados por você"
        />
        <x-card
            label="Pendentes"
            :value="$counts->get(DonationStatus::Pending->value, 0)"
            description="Aguardando entrega e confirmação"
        />
        <x-card
            label="Recebidas"
            :value="$counts->get(DonationStatus::Received->value, 0)"
            description="Entregas confirmadas pela instituição"
        />
        <x-card
            label="Canceladas"
            :value="$counts->get(DonationStatus::Cancelled->value, 0)"
            description="Registros cancelados por você"
        />
    </div>

    <form class="filter-bar" method="get" action="{{ route('donations.mine') }}">
        <div class="filter-group" style="max-width: 18rem;">
            <label class="form-label" for="filter-status">Situação</label>
            <select class="form-control" id="filter-status" name="status">
                <option value="">Todas as situações</option>
                @foreach (DonationStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected($status === $case->value)>
                        {{ $case->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filter-actions">
            <x-button type="submit" variant="primary">
                Filtrar
            </x-button>
            @if ($status !== '')
                <x-button :href="route('donations.mine')" variant="outline">
                    Limpar
                </x-button>
            @endif
        </div>
    </form>

    @if ($donations->isEmpty())
        <x-empty-state
            title="Nenhuma doação registrada"
            description="Você ainda não possui doações para os critérios selecionados. Escolha uma campanha aberta para contribuir."
        >
            <x-button :href="route('campaigns.index')" variant="primary" size="sm">
                Ver campanhas públicas
            </x-button>
        </x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th scope="col">Campanha</th>
                    <th scope="col">Instituição</th>
                    <th scope="col">Contribuição</th>
                    <th scope="col">Quantidade e unidade</th>
                    <th scope="col">Data de registro</th>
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
                        <a class="table-primary-link" href="{{ $detailUrl }}">
                            {{ $donation->campaign->title }}
                        </a>
                    </td>
                    <td>
                        {{ $donation->campaign->institution->name }}
                        <span class="table-secondary-text">
                            {{ $donation->campaign->institution->city }}/{{ $donation->campaign->institution->state }}
                        </span>
                    </td>
                    <td>{{ $donation->description }}</td>
                    <td><strong>{{ $donation->formattedQuantity() }} {{ $donation->unit }}</strong></td>
                    <td>
                        <time datetime="{{ $donation->created_at->toIso8601String() }}">
                            {{ $donation->created_at->format('d/m/Y H:i') }}
                        </time>
                    </td>
                    <td>
                        <x-badge :variant="$donation->status->badgeVariant()">
                            {{ $donation->status->label() }}
                        </x-badge>
                    </td>
                    <td>
                        <div class="page-actions">
                            <x-button :href="$detailUrl" variant="outline" size="sm">
                                Detalhes
                            </x-button>

                            @can('cancel', $donation)
                                <form method="post" action="{{ route('donations.cancel', $donation) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" variant="danger" size="sm">
                                        Cancelar
                                    </x-button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        <x-pagination :paginator="$donations" label="Paginação de minhas doações" />
    @endif
@endsection
