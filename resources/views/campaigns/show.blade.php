@extends('layouts.public', [
    'title' => $campaign->title,
    'subtitle' => $campaign->institution->name,
    'showPageHeader' => true,
])

@php
    $units = $units ?? \App\Http\Controllers\DonationController::UNITS;
    $canCreateDonation = auth()->check() && auth()->user()->can('create', [\App\Models\Donation::class, $campaign]);
@endphp

@section('header-actions')
    <x-button :href="route('campaigns.index')" variant="outline" size="sm">Voltar às campanhas</x-button>
    @if (auth()->check() && auth()->user()->can('viewOwn', \App\Models\Donation::class))
        <x-button :href="route('donations.mine')" variant="outline" size="sm">Minhas doações</x-button>
    @endif
@endsection

@section('content')
    @if (! empty($registeredDonation))
        <x-card
            title="Confirmação de registro de doação"
            subtitle="Sua intenção de doação física foi registrada com situação Pendente."
        >
            <dl class="campaign-facts">
                <dt>Campanha</dt>
                <dd>{{ $campaign->title }}</dd>

                <dt>Instituição</dt>
                <dd>{{ $campaign->institution->name }} ({{ $campaign->institution->city }}/{{ $campaign->institution->state }})</dd>

                <dt>Item ou contribuição</dt>
                <dd>{{ $registeredDonation->description }}</dd>

                <dt>Quantidade e unidade</dt>
                <dd><strong>{{ $registeredDonation->formattedQuantity() }} {{ $registeredDonation->unit }}</strong></dd>

                <dt>Situação</dt>
                <dd>
                    <x-badge :variant="$registeredDonation->status->badgeVariant()">
                        {{ $registeredDonation->status->label() }}
                    </x-badge>
                </dd>

                <dt>Orientações para entrega</dt>
                <dd>
                    Realize a entrega presencial dos itens na instituição
                    @if ($campaign->institution->address)
                        ({{ $campaign->institution->address }}, {{ $campaign->institution->city }}/{{ $campaign->institution->state }})
                    @else
                        ({{ $campaign->institution->city }}/{{ $campaign->institution->state }})
                    @endif
                    ou entre em contato pelo telefone {{ $campaign->institution->phone }} / e-mail {{ $campaign->institution->email }}.
                </dd>
            </dl>

            <div class="form-actions" style="margin-top: 1rem;">
                <x-button :href="route('donations.show', $registeredDonation)" variant="primary" size="sm">
                    Ver comprovante e detalhes
                </x-button>
                <x-button :href="route('donations.mine')" variant="outline" size="sm">
                    Acompanhar em Minhas doações
                </x-button>
            </div>
        </x-card>
    @endif

    <div class="campaign-detail-grid">
        <div class="campaign-detail-main">
            <x-card>
                <x-campaign-image :campaign="$campaign" eager />

                <h2 class="card-title">Sobre a campanha</h2>
                <p class="campaign-text">{{ $campaign->description }}</p>

                <h2 class="card-title">Necessidades</h2>
                <p class="campaign-text">{{ $campaign->needs }}</p>
            </x-card>

            <x-card
                id="registrar-doacao"
                title="Registrar doação física"
                subtitle="O DoaFácil registra apenas doações de itens físicos, sem transações financeiras."
            >
                <div class="campaign-card-needs" style="margin-bottom: 1.25rem;">
                    <strong>Resumo e orientações para entrega</strong>
                    <p style="margin: 0.25rem 0;">
                        <strong>Campanha:</strong> {{ $campaign->title }}<br>
                        <strong>Instituição:</strong> {{ $campaign->institution->name }}
                        ({{ $campaign->institution->city }}/{{ $campaign->institution->state }})
                        @if ($campaign->institution->address)
                            — {{ $campaign->institution->address }}
                        @endif
                    </p>
                    <p style="margin: 0.375rem 0 0;">
                        <strong>Entrega dos itens:</strong> Após registrar sua doação com situação <em>Pendente</em>, entregue os itens diretamente à instituição ou alinhe o recebimento pelo telefone <strong>{{ $campaign->institution->phone }}</strong> ou e-mail <strong>{{ $campaign->institution->email }}</strong>.
                    </p>
                </div>

                @if ($canCreateDonation)
                    <form
                        method="post"
                        action="{{ route('campaigns.donations.store', $campaign) }}"
                        class="form-stack"
                    >
                        @csrf

                        <div class="form-grid">
                            <x-field
                                class="col-12"
                                label="Item ou contribuição"
                                for="description"
                                name="description"
                                :required="true"
                                help="Descreva os itens físicos que serão doados (ex.: cestas básicas, arroz, agasalhos)."
                            >
                                <input
                                    class="form-control"
                                    id="description"
                                    name="description"
                                    type="text"
                                    required
                                    maxlength="1000"
                                    value="{{ is_string(old('description')) ? old('description') : '' }}"
                                >
                            </x-field>

                            <x-field
                                class="col-6"
                                label="Quantidade"
                                for="quantity"
                                name="quantity"
                                :required="true"
                                help="Informe uma quantidade positiva."
                            >
                                <input
                                    class="form-control"
                                    id="quantity"
                                    name="quantity"
                                    type="number"
                                    step="0.001"
                                    min="0.001"
                                    max="9999999.999"
                                    required
                                    value="{{ is_scalar(old('quantity')) ? old('quantity') : '' }}"
                                >
                            </x-field>

                            <x-field
                                class="col-6"
                                label="Unidade de medida"
                                for="unit"
                                name="unit"
                                :required="true"
                            >
                                <select class="form-control" id="unit" name="unit" required>
                                    <option value="">Selecione a unidade</option>
                                    @foreach ($units as $unitCode => $unitLabel)
                                        <option value="{{ $unitCode }}" @selected(old('unit') === $unitCode)>
                                            {{ $unitLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </x-field>
                        </div>

                        <div class="form-actions">
                            <x-button type="submit" variant="primary">
                                Registrar doação
                            </x-button>
                        </div>
                    </form>
                @elseif (auth()->guest())
                    <p style="margin-bottom: 1rem; color: var(--color-text-muted);">
                        Para registrar uma doação nesta campanha, acesse sua conta de doador ou cadastre-se gratuitamente.
                    </p>
                    <div class="page-actions">
                        <x-button :href="route('campaigns.donate', $campaign)" variant="primary">
                            Entrar para doar
                        </x-button>
                        <x-button :href="route('register')" variant="outline">
                            Criar conta de doador
                        </x-button>
                    </div>
                @else
                    <p style="margin-bottom: 1rem; color: var(--color-text-muted);">
                        O registro de doações em campanhas públicas é exclusivo para usuários autenticados com perfil de doador.
                    </p>
                    @can('manageAny', \App\Models\Donation::class)
                        <x-button :href="route('management.donations.index')" variant="outline" size="sm">
                            Ir para controle de doações
                        </x-button>
                    @endcan
                @endif
            </x-card>
        </div>

        <aside aria-label="Arrecadação e contato">
            <x-card title="Arrecadação">
                <dl class="campaign-facts">
                    <dt>Situação</dt>
                    <dd><x-badge variant="success">{{ $campaign->status->label() }}</x-badge></dd>
                    <dt>Período de arrecadação</dt>
                    <dd><x-campaign-period :campaign="$campaign" /></dd>
                </dl>

                @if ($canDonate)
                    <x-button :href="$canCreateDonation ? '#registrar-doacao' : route('campaigns.donate', $campaign)">
                        Registrar doação
                    </x-button>
                @endif
            </x-card>

            <x-card title="Instituição responsável e entrega">
                <p class="campaign-contact-name">{{ $campaign->institution->name }}</p>
                <p>
                    @if ($campaign->institution->address)
                        {{ $campaign->institution->address }}<br>
                    @endif
                    {{ $campaign->institution->city }}/{{ $campaign->institution->state }}
                </p>
                <address class="campaign-contact">
                    <a href="mailto:{{ $campaign->institution->email }}">{{ $campaign->institution->email }}</a>
                    <a href="tel:{{ preg_replace('/[^+0-9]/', '', $campaign->institution->phone) }}">
                        {{ $campaign->institution->phone }}
                    </a>
                </address>
            </x-card>
        </aside>
    </div>
@endsection
