@extends('layouts.admin', [
    'title' => 'Detalhes da doação #'.$donation->id,
    'subtitle' => $donation->campaign->title.' — '.$donation->campaign->institution->name,
])

@php
    use App\Enums\DonationStatus;
    use App\Enums\UserRole;

    $user = auth()->user();
    $backUrl = $user?->hasRole(UserRole::Donor)
        ? route('donations.mine')
        : route('management.donations.index');
    $backLabel = $user?->hasRole(UserRole::Donor)
        ? 'Voltar para minhas doações'
        : 'Voltar ao controle de doações';
@endphp

@section('header-actions')
    <x-button :href="$backUrl" variant="outline" size="sm">
        {{ $backLabel }}
    </x-button>
@endsection

@section('content')
    <div class="stats-grid">
        <x-card
            label="Situação da doação"
            :value="$donation->status->label()"
            :description="'Registrada em '.$donation->created_at->format('d/m/Y \à\s H:i')"
        />
        <x-card
            label="Quantidade e unidade"
            :value="$donation->formattedQuantity().' '.$donation->unit"
            :description="$donation->description"
        />
        <x-card
            label="Instituição destinatária"
            :value="$donation->campaign->institution->name"
            :description="$donation->campaign->institution->city.'/'.$donation->campaign->institution->state"
        />
    </div>

    <div class="form-grid">
        <div class="col-6">
            <x-card title="Dados da contribuição" subtitle="Informações registradas pelo doador.">
                <dl class="campaign-facts">
                    <dt>Campanha</dt>
                    <dd>
                        @if ($donation->campaign->isPubliclyVisible())
                            <a href="{{ route('campaigns.show', $donation->campaign) }}">
                                {{ $donation->campaign->title }}
                            </a>
                        @else
                            {{ $donation->campaign->title }}
                        @endif
                    </dd>

                    <dt>Item ou contribuição</dt>
                    <dd>{{ $donation->description }}</dd>

                    <dt>Quantidade e unidade de medida</dt>
                    <dd><strong>{{ $donation->formattedQuantity() }} {{ $donation->unit }}</strong></dd>

                    <dt>Doador responsável</dt>
                    <dd>{{ $donation->donor->name }} ({{ $donation->donor->email }})</dd>

                    <dt>Data de registro</dt>
                    <dd>
                        <time datetime="{{ $donation->created_at->toIso8601String() }}">
                            {{ $donation->created_at->format('d/m/Y \à\s H:i') }}
                        </time>
                    </dd>

                    <dt>Situação atual</dt>
                    <dd>
                        <x-badge :variant="$donation->status->badgeVariant()">
                            {{ $donation->status->label() }}
                        </x-badge>
                    </dd>

                    @if ($donation->status === DonationStatus::Received)
                        <dt>Confirmação de recebimento</dt>
                        <dd>
                            Recebida em
                            @if ($donation->received_at)
                                <time datetime="{{ $donation->received_at->toIso8601String() }}">
                                    {{ $donation->received_at->format('d/m/Y \à\s H:i') }}
                                </time>
                            @endif
                            @if ($donation->receiver)
                                por <strong>{{ $donation->receiver->name }}</strong>
                            @endif
                        </dd>
                    @endif
                </dl>

                <div class="form-actions" style="margin-top: 1.25rem;">
                    @can('confirmReceipt', $donation)
                        <form method="post" action="{{ route('management.donations.confirm', $donation) }}">
                            @csrf
                            @method('PATCH')
                            <x-button type="submit" variant="primary">
                                Confirmar recebimento
                            </x-button>
                        </form>
                    @endcan

                    @can('cancel', $donation)
                        <form method="post" action="{{ route('donations.cancel', $donation) }}">
                            @csrf
                            @method('PATCH')
                            <x-button type="submit" variant="danger">
                                Cancelar doação pendente
                            </x-button>
                        </form>
                    @endcan
                </div>
            </x-card>
        </div>

        <div class="col-6">
            <x-card
                title="Orientações para entrega física"
                subtitle="O DoaFácil gerencia apenas doações físicas, sem transações financeiras."
            >
                <dl class="campaign-facts">
                    <dt>Instituição responsável</dt>
                    <dd>{{ $donation->campaign->institution->name }}</dd>

                    <dt>Localização</dt>
                    <dd>
                        @if ($donation->campaign->institution->address)
                            {{ $donation->campaign->institution->address }} —
                        @endif
                        {{ $donation->campaign->institution->city }}/{{ $donation->campaign->institution->state }}
                    </dd>

                    <dt>Telefone de contato</dt>
                    <dd>{{ $donation->campaign->institution->phone }}</dd>

                    <dt>E-mail da instituição</dt>
                    <dd>{{ $donation->campaign->institution->email }}</dd>

                    <dt>Como realizar a entrega</dt>
                    <dd>
                        Entregue os itens diretamente à instituição responsável ou entre em contato pelos canais acima para alinhar o horário de recebimento. Após a entrega presencial, a instituição confirmará o recebimento no sistema.
                    </dd>
                </dl>
            </x-card>
        </div>
    </div>
@endsection
