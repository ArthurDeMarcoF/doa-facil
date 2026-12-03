@extends('layouts.admin', [
    'title' => 'Doação #'.$donation->id,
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
    $statusTone = match ($donation->status) {
        DonationStatus::Received => 'success',
        DonationStatus::Pending => 'warning',
        DonationStatus::Cancelled => 'danger',
    };
    $statusIcon = match ($donation->status) {
        DonationStatus::Received => 'check-circle',
        DonationStatus::Pending => 'clock',
        DonationStatus::Cancelled => 'x-circle',
    };
@endphp

@section('header-actions')
    <x-button :href="$backUrl" variant="outline" size="sm">
        <x-icon name="arrow-left" />
        <span>{{ $backLabel }}</span>
    </x-button>
@endsection

@section('content')
    <div class="stats-grid">
        <x-card
            class="stat-card-compact"
            label="Situação da doação"
            :value="$donation->status->label()"
            :description="'Registrada em '.$donation->created_at->format('d/m/Y \à\s H:i')"
            :icon="$statusIcon"
            :tone="$statusTone"
        />
        <x-card
            class="stat-card-compact"
            label="Quantidade e unidade"
            :value="$donation->formattedQuantity().' '.$donation->unit"
            :description="$donation->description"
            icon="package"
            tone="primary"
        />
        <x-card
            class="stat-card-compact"
            label="Instituição destinatária"
            :value="$donation->campaign->institution->name"
            :description="$donation->campaign->institution->city.'/'.$donation->campaign->institution->state"
            icon="building"
            tone="neutral"
        />
    </div>

    <div class="form-grid">
        <div class="col-6">
            <x-card title="Dados da contribuição" subtitle="Resumo das informações registradas pelo doador.">
                <dl class="detail-list">
                    <div class="detail-list-row">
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
                    </div>

                    <div class="detail-list-row">
                        <dt>Item ou contribuição</dt>
                        <dd>{{ $donation->description }}</dd>
                    </div>

                    <div class="detail-list-row">
                        <dt>Quantidade e unidade</dt>
                        <dd><strong>{{ $donation->formattedQuantity() }} {{ $donation->unit }}</strong></dd>
                    </div>

                    <div class="detail-list-row">
                        <dt>Doador responsável</dt>
                        <dd>
                            <div class="user-cell">
                                <x-avatar :user="$donation->donor" size="sm" />
                                <div>
                                    <strong>{{ $donation->donor->name }}</strong>
                                    <span class="table-secondary-text">{{ $donation->donor->email }}</span>
                                </div>
                            </div>
                        </dd>
                    </div>

                    <div class="detail-list-row">
                        <dt>Data de registro</dt>
                        <dd>
                            <time datetime="{{ $donation->created_at->toIso8601String() }}">
                                {{ $donation->created_at->format('d/m/Y \à\s H:i') }}
                            </time>
                        </dd>
                    </div>

                    <div class="detail-list-row">
                        <dt>Situação atual</dt>
                        <dd>
                            <x-badge :variant="$donation->status->badgeVariant()" :dot="true">
                                {{ $donation->status->label() }}
                            </x-badge>
                        </dd>
                    </div>

                    @if ($donation->status === DonationStatus::Received)
                        <div class="detail-list-row">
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
                        </div>
                    @endif
                </dl>

                @if ($user?->can('confirmReceipt', $donation) || $user?->can('cancel', $donation))
                    <div class="form-actions mt-md">
                        @can('confirmReceipt', $donation)
                            <form method="post" action="{{ route('management.donations.confirm', $donation) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" variant="primary">
                                    <x-icon name="check" />
                                    <span>Confirmar recebimento</span>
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
                @endif
            </x-card>
        </div>

        <div class="col-6">
            <x-card
                title="Orientações para entrega"
                subtitle="A entrega dos itens é combinada diretamente com a instituição responsável."
            >
                <p class="campaign-contact-name">{{ $donation->campaign->institution->name }}</p>
                <address class="campaign-contact mb-md">
                    <div class="campaign-contact-item">
                        <x-icon name="map-pin" />
                        <span>
                            @if ($donation->campaign->institution->address)
                                {{ $donation->campaign->institution->address }}<br>
                            @endif
                            {{ $donation->campaign->institution->city }}/{{ $donation->campaign->institution->state }}
                        </span>
                    </div>
                    <div class="campaign-contact-item">
                        <x-icon name="phone" />
                        <a href="tel:{{ preg_replace('/[^+0-9]/', '', $donation->campaign->institution->phone) }}">
                            {{ $donation->campaign->institution->phone }}
                        </a>
                    </div>
                    <div class="campaign-contact-item">
                        <x-icon name="mail" />
                        <a href="mailto:{{ $donation->campaign->institution->email }}">
                            {{ $donation->campaign->institution->email }}
                        </a>
                    </div>
                </address>

                <div class="callout">
                    <p class="callout-title">
                        <x-icon name="package" />
                        <span>Como realizar a entrega</span>
                    </p>
                    <p>
                        Entregue os itens diretamente na instituição ou entre em contato pelos canais acima para combinar o melhor horário. Após o recebimento presencial, a instituição confirmará a entrega no painel.
                    </p>
                </div>
            </x-card>
        </div>
    </div>
@endsection
