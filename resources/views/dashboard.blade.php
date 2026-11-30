@extends('layouts.admin', ['title' => $title ?? 'Painel'])

@php
    use App\Enums\CampaignStatus;
    use App\Enums\DonationStatus;
    use App\Enums\UserRole;
    use App\Models\Campaign;
    use App\Models\Donation;
    use App\Models\Institution;
    use App\Models\User;

    $user = auth()->user();
@endphp

@section('header-actions')
    @if ($user?->hasRole(UserRole::Admin))
        <x-button :href="route('institutions.create')" variant="primary" size="sm">
            Nova instituição
        </x-button>
        <x-button :href="route('management.donations.index')" variant="outline" size="sm">
            Controle de doações
        </x-button>
    @elseif ($user?->hasRole(UserRole::Institution))
        <x-button :href="route('management.donations.index')" variant="primary" size="sm">
            Controle de doações
        </x-button>
        <x-button :href="route('institutions.index')" variant="outline" size="sm">
            Minhas instituições
        </x-button>
    @elseif ($user?->hasRole(UserRole::Donor))
        <x-button :href="route('donations.mine')" variant="primary" size="sm">
            Minhas doações
        </x-button>
    @endif

    <x-button :href="route('campaigns.index')" variant="outline" size="sm">
        Campanhas públicas
    </x-button>
@endsection

@section('content')
    @if ($user?->hasRole(UserRole::Admin))
        @php
            $activeInstitutionsCount = Institution::query()->where('active', true)->count();
            $totalInstitutionsCount = Institution::query()->count();
            $openCampaignsCount = Campaign::query()->where('status', CampaignStatus::Open->value)->count();
            $representativesCount = User::query()->where('role', UserRole::Institution->value)->where('active', true)->count();
            $donationsCount = Donation::query()->count();
        @endphp

        <div class="stats-grid">
            <x-card
                label="Instituições ativas"
                :value="$activeInstitutionsCount"
                :description="$totalInstitutionsCount.' instituições cadastradas no total'"
            />
            <x-card
                label="Campanhas abertas"
                :value="$openCampaignsCount"
                description="Campanhas sociais com status aberto"
            />
            <x-card
                label="Representantes ativos"
                :value="$representativesCount"
                description="Usuários autorizados para instituições"
            />
            <x-card
                label="Doações registradas"
                :value="$donationsCount"
                description="Histórico total de doações no sistema"
            />
        </div>

        <x-card
            title="Administração do sistema"
            subtitle="Gerencie as instituições sociais cadastradas, seus representantes vinculados, campanhas e o recebimento de doações."
        >
            <div class="page-actions">
                <x-button :href="route('institutions.index')" variant="primary">
                    Gerenciar instituições
                </x-button>
                <x-button :href="route('management.campaigns.index')" variant="outline">
                    Gerenciar campanhas
                </x-button>
                <x-button :href="route('management.donations.index')" variant="outline">
                    Controle de doações
                </x-button>
                <x-button :href="route('users.index')" variant="outline">
                    Usuários e representantes
                </x-button>
            </div>
        </x-card>
    @elseif ($user?->hasRole(UserRole::Institution))
        @php
            $representedInstitutions = $user->institutions()->withCount('campaigns')->orderBy('name')->get();
            $institutionIds = $representedInstitutions->pluck('id');
            $campaignsCount = Campaign::query()->whereIn('institution_id', $institutionIds)->count();
            $pendingDonationsCount = Donation::query()
                ->where('status', DonationStatus::Pending->value)
                ->whereHas('campaign', fn ($query) => $query->whereIn('institution_id', $institutionIds))
                ->count();
            $receivedDonationsCount = Donation::query()
                ->where('status', DonationStatus::Received->value)
                ->whereHas('campaign', fn ($query) => $query->whereIn('institution_id', $institutionIds))
                ->count();
        @endphp

        <div class="stats-grid">
            <x-card
                label="Instituições vinculadas"
                :value="$representedInstitutions->count()"
                description="Instituições que você representa"
            />
            <x-card
                label="Campanhas da instituição"
                :value="$campaignsCount"
                description="Campanhas associadas às suas instituições"
            />
            <x-card
                label="Doações pendentes"
                :value="$pendingDonationsCount"
                description="Aguardando confirmação de recebimento"
            />
            <x-card
                label="Doações recebidas"
                :value="$receivedDonationsCount"
                description="Recebimentos confirmados"
            />
        </div>

        @if ($representedInstitutions->isEmpty())
            <x-empty-state
                title="Nenhuma instituição vinculada ao seu usuário"
                description="Solicite ao administrador do sistema o vínculo do seu usuário com a instituição que você representa."
            />
        @else
            <x-card
                title="Instituições sob sua representação"
                subtitle="Clique em uma instituição para consultar ou atualizar seus dados cadastrais."
            >
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th>Nome</th>
                            <th>Cidade</th>
                            <th>Telefone</th>
                            <th>E-mail</th>
                            <th>Situação</th>
                            <th>Campanhas</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($representedInstitutions as $institution)
                        <tr
                            class="is-clickable"
                            data-href="{{ route('institutions.edit', $institution) }}"
                            tabindex="0"
                        >
                            <td>
                                <a class="table-primary-link" href="{{ route('institutions.edit', $institution) }}">
                                    {{ $institution->name }}
                                </a>
                            </td>
                            <td>{{ $institution->city }}/{{ $institution->state }}</td>
                            <td>{{ $institution->phone }}</td>
                            <td>{{ $institution->email }}</td>
                            <td>
                                <x-badge :variant="$institution->active ? 'success' : 'neutral'">
                                    {{ $institution->active ? 'Ativa' : 'Inativa' }}
                                </x-badge>
                            </td>
                            <td>{{ $institution->campaigns_count }}</td>
                        </tr>
                    @endforeach
                </x-table>
            </x-card>
        @endif
    @else
        @php
            $availableCampaignsCount = Campaign::query()->publiclyVisible()->count();
            $myDonationsCount = $user ? $user->donations()->count() : 0;
            $confirmedDonationsCount = $user
                ? $user->donations()->where('status', DonationStatus::Received->value)->count()
                : 0;
        @endphp

        <div class="stats-grid">
            <x-card
                label="Campanhas disponíveis"
                :value="$availableCampaignsCount"
                description="Campanhas abertas para receber doações"
            />
            <x-card
                label="Minhas doações"
                :value="$myDonationsCount"
                description="Total de doações registradas por você"
            />
            <x-card
                label="Doações confirmadas"
                :value="$confirmedDonationsCount"
                description="Entregas confirmadas pelas instituições"
            />
        </div>

        <x-card
            title="Participe das campanhas abertas"
            subtitle="Consulte as necessidades das instituições sociais da comunidade, registre sua contribuição física e acompanhe suas entregas."
        >
            <div class="page-actions">
                <x-button :href="route('campaigns.index')" variant="primary">
                    Explorar campanhas públicas
                </x-button>
                <x-button :href="route('donations.mine')" variant="outline">
                    Ver minhas doações
                </x-button>
            </div>
        </x-card>
    @endif
@endsection
