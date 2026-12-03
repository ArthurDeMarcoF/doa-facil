@extends('layouts.public', [
    'title' => $campaign->title,
    'subtitle' => $campaign->institution->name.' — '.$campaign->institution->city.'/'.$campaign->institution->state,
    'showPageHeader' => true,
])

@section('header-actions')
    <x-button :href="route('campaigns.index')" variant="outline" size="sm">
        <x-icon name="arrow-left" />
        <span>Voltar às campanhas</span>
    </x-button>
    @if (auth()->check() && auth()->user()->can('viewOwn', \App\Models\Donation::class))
        <x-button :href="route('donations.mine')" variant="outline" size="sm">
            <x-icon name="heart" />
            <span>Minhas doações</span>
        </x-button>
    @endif
@endsection

@section('content')
    @if (! empty($registeredDonation))
        <x-card
            class="donation-confirmation-card"
            title="Doação registrada com sucesso"
            subtitle="Sua intenção de doação foi registrada como pendente. Confira os detalhes para combinar a entrega."
        >
            <dl class="detail-list">
                <div class="detail-list-row">
                    <dt>Campanha</dt>
                    <dd>{{ $campaign->title }}</dd>
                </div>

                <div class="detail-list-row">
                    <dt>Instituição</dt>
                    <dd>{{ $campaign->institution->name }} ({{ $campaign->institution->city }}/{{ $campaign->institution->state }})</dd>
                </div>

                <div class="detail-list-row">
                    <dt>Item ou contribuição</dt>
                    <dd>{{ $registeredDonation->description }}</dd>
                </div>

                <div class="detail-list-row">
                    <dt>Quantidade e unidade</dt>
                    <dd><strong>{{ $registeredDonation->formattedQuantity() }} {{ $registeredDonation->unit }}</strong></dd>
                </div>

                <div class="detail-list-row">
                    <dt>Situação</dt>
                    <dd>
                        <x-badge :variant="$registeredDonation->status->badgeVariant()" :dot="true">
                            {{ $registeredDonation->status->label() }}
                        </x-badge>
                    </dd>
                </div>

                <div class="detail-list-row">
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
                </div>
            </dl>

            <div class="form-actions mt-md">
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
                @if ($campaign->images->isNotEmpty())
                    @php
                        $galleryCount = $campaign->images->count();
                    @endphp
                    <div
                        class="campaign-media-showcase"
                        data-lightbox-gallery
                        data-lightbox-title="Galeria de fotos — {{ $campaign->title }}"
                    >
                        @if ($campaign->image)
                            <button
                                type="button"
                                class="campaign-cover-trigger"
                                data-lightbox-item
                                data-lightbox-src="{{ route('campaigns.image', $campaign) }}"
                                data-lightbox-alt="Imagem de capa da campanha {{ $campaign->title }}"
                                aria-label="Ampliar imagem de capa da campanha {{ $campaign->title }}"
                            >
                                <x-campaign-image
                                    :campaign="$campaign"
                                    eager
                                    :alt="'Imagem de capa da campanha '.$campaign->title"
                                />
                                <span class="campaign-media-zoom-hint" aria-hidden="true">
                                    <x-icon name="zoom-in" />
                                    <span>Ampliar</span>
                                </span>
                            </button>
                        @else
                            <x-campaign-image :campaign="$campaign" eager />
                        @endif

                        <div class="campaign-gallery">
                            <div class="campaign-gallery-header">
                                <h2 class="campaign-gallery-title">
                                    <x-icon name="image" />
                                    <span>Galeria de fotos</span>
                                </h2>
                                <span class="campaign-gallery-count">
                                    {{ $galleryCount }} {{ $galleryCount === 1 ? 'foto' : 'fotos' }}
                                </span>
                            </div>

                            <div class="campaign-gallery-grid" role="list">
                                @foreach ($campaign->images as $galleryImage)
                                    @php
                                        $galleryUrl = route('campaigns.gallery.image', [$campaign, $galleryImage]);
                                        $photoAlt = 'Foto '.$loop->iteration.' da campanha '.$campaign->title;
                                    @endphp
                                    <div role="listitem">
                                        <button
                                            type="button"
                                            class="campaign-gallery-item"
                                            data-lightbox-item
                                            data-lightbox-src="{{ $galleryUrl }}"
                                            data-lightbox-alt="{{ $photoAlt }}"
                                            aria-label="Ampliar foto {{ $loop->iteration }} da campanha {{ $campaign->title }}"
                                        >
                                            <img
                                                src="{{ $galleryUrl }}"
                                                alt="{{ $photoAlt }}"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                            <span class="campaign-gallery-overlay" aria-hidden="true">
                                                <x-icon name="zoom-in" />
                                            </span>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @else
                    <x-campaign-image :campaign="$campaign" eager />
                @endif

                <div class="campaign-detail-section">
                    <h2 class="card-title">Sobre a campanha</h2>
                    <p class="campaign-text">{{ $campaign->description }}</p>
                </div>

                <div class="campaign-detail-section">
                    <h2 class="card-title">
                        <x-icon name="package" />
                        <span>Itens necessários</span>
                    </h2>
                    <div class="campaign-needs-box">
                        <p class="campaign-text">{{ $campaign->needs }}</p>
                    </div>
                </div>
            </x-card>

            <x-card
                id="registrar-doacao"
                title="Registrar doação de itens"
                subtitle="Informe os itens físicos que deseja doar. Não há cobranças ou transações financeiras pela plataforma."
            >
                <div class="callout">
                    <p class="callout-title">
                        <x-icon name="map-pin" />
                        <span>Como funciona a entrega</span>
                    </p>
                    <p>
                        <strong>{{ $campaign->institution->name }}</strong>
                        ({{ $campaign->institution->city }}/{{ $campaign->institution->state }})
                        @if ($campaign->institution->address)
                            — {{ $campaign->institution->address }}
                        @endif
                    </p>
                    <p>
                        Após registrar sua doação com situação <em>Pendente</em>, entregue os itens diretamente à instituição ou combine o recebimento pelo telefone <strong>{{ $campaign->institution->phone }}</strong> ou e-mail <strong>{{ $campaign->institution->email }}</strong>.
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
                                help="Descreva os itens físicos que serão doados (ex.: cestas básicas, pacotes de arroz, agasalhos)."
                            >
                                <input
                                    class="form-control"
                                    id="description"
                                    name="description"
                                    type="text"
                                    placeholder="Ex.: Cestas básicas, arroz, leite integral"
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
                                help="Informe um valor maior que zero."
                            >
                                <input
                                    class="form-control"
                                    id="quantity"
                                    name="quantity"
                                    type="number"
                                    step="0.001"
                                    min="0.001"
                                    max="9999999.999"
                                    placeholder="Ex.: 5"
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
                                <x-icon name="gift" />
                                <span>Registrar doação</span>
                            </x-button>
                        </div>
                    </form>
                @elseif (auth()->guest())
                    <p class="text-muted-note mb-md">
                        Para registrar uma doação nesta campanha, entre com sua conta de doador ou cadastre-se gratuitamente.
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
                    <div class="callout callout-role">
                        <p class="callout-title">
                            <x-icon name="shield" />
                            Doações são registradas por contas de doador
                        </p>
                        <p>
                            Você está conectado com um perfil de gestão. Por aqui, você acompanha as doações recebidas e confirma as entregas.
                        </p>

                        @if (auth()->user()->can('update', $campaign) || auth()->user()->can('manageAny', \App\Models\Donation::class))
                            <div class="page-actions">
                                @can('update', $campaign)
                                    <x-button :href="route('management.campaigns.edit', $campaign)" variant="primary" size="sm">
                                        Gerenciar campanha
                                    </x-button>
                                @endcan
                                @can('manageAny', \App\Models\Donation::class)
                                    <x-button :href="route('management.donations.index')" variant="outline" size="sm">
                                        <x-icon name="gift" />
                                        <span>Ver doações recebidas</span>
                                    </x-button>
                                @endcan
                            </div>
                        @endif
                    </div>
                @endif
            </x-card>
        </div>

        <aside class="campaign-detail-sidebar" aria-label="Arrecadação e contato">
            <x-card title="Detalhes da arrecadação">
                <dl class="detail-list">
                    <div class="detail-list-row">
                        <dt>Situação</dt>
                        <dd>
                            <x-badge variant="success" :dot="true">{{ $campaign->status->label() }}</x-badge>
                        </dd>
                    </div>
                    <div class="detail-list-row">
                        <dt>Período de arrecadação</dt>
                        <dd><x-campaign-period :campaign="$campaign" /></dd>
                    </div>
                </dl>

                @if ($canCreateDonation || auth()->guest())
                    <div class="mt-md">
                        <x-button
                            :href="$canCreateDonation ? '#registrar-doacao' : route('campaigns.donate', $campaign)"
                            variant="primary"
                            class="btn-block"
                        >
                            <x-icon name="gift" />
                            <span>Registrar doação</span>
                        </x-button>
                    </div>
                @endif
            </x-card>

            <x-card title="Instituição responsável">
                <p class="campaign-contact-name">{{ $campaign->institution->name }}</p>
                <address class="campaign-contact">
                    <div class="campaign-contact-item">
                        <x-icon name="map-pin" />
                        <span>
                            @if ($campaign->institution->address)
                                {{ $campaign->institution->address }}<br>
                            @endif
                            {{ $campaign->institution->city }}/{{ $campaign->institution->state }}
                        </span>
                    </div>
                    <div class="campaign-contact-item">
                        <x-icon name="mail" />
                        <a href="mailto:{{ $campaign->institution->email }}">{{ $campaign->institution->email }}</a>
                    </div>
                    <div class="campaign-contact-item">
                        <x-icon name="phone" />
                        <a href="tel:{{ preg_replace('/[^+0-9]/', '', $campaign->institution->phone) }}">
                            {{ $campaign->institution->phone }}
                        </a>
                    </div>
                </address>
            </x-card>
        </aside>
    </div>
@endsection
