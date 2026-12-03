@php
    use App\Enums\CampaignStatus;
    use App\Enums\DonationStatus;
    use App\Enums\UserRole;
    use App\Models\Campaign;
    use App\Models\Donation;
    use App\Models\Institution;
    use App\Models\User;

    $user = auth()->user();
    $firstName = collect(preg_split('/\s+/', trim((string) $user?->name)))->first() ?: 'usuário';

    $dashboardSubtitle = match ($user?->role) {
        UserRole::Admin => "Olá, {$firstName}. Acompanhe os indicadores gerais e acesse rapidamente os módulos da plataforma.",
        UserRole::Institution => "Olá, {$firstName}. Acompanhe suas instituições, campanhas e o recebimento de doações.",
        UserRole::Donor => "Olá, {$firstName}. Acompanhe suas contribuições e descubra novas causas para apoiar.",
        default => 'Visão geral da sua conta no DoaFácil.',
    };
@endphp

@extends('layouts.admin', [
    'title' => $title ?? 'Painel',
    'subtitle' => $dashboardSubtitle,
])

@section('header-leading')
    @if ($user)
        <x-avatar :user="$user" size="lg" />
    @endif
@endsection

@section('header-actions')
    @if ($user?->hasRole(UserRole::Admin))
        <x-button :href="route('institutions.create')" variant="primary" size="sm">
            <x-icon name="plus" />
            <span>Nova instituição</span>
        </x-button>
        <x-button :href="route('management.donations.index')" variant="outline" size="sm">
            <x-icon name="gift" />
            <span>Controle de doações</span>
        </x-button>
    @elseif ($user?->hasRole(UserRole::Institution))
        <x-button :href="route('management.campaigns.create')" variant="primary" size="sm">
            <x-icon name="plus" />
            <span>Nova campanha</span>
        </x-button>
        <x-button :href="route('management.donations.index')" variant="outline" size="sm">
            <x-icon name="gift" />
            <span>Controle de doações</span>
        </x-button>
    @elseif ($user?->hasRole(UserRole::Donor))
        <x-button :href="route('campaigns.index')" variant="primary" size="sm">
            <x-icon name="globe" />
            <span>Explorar campanhas</span>
        </x-button>
        <x-button :href="route('donations.mine')" variant="outline" size="sm">
            <x-icon name="heart" />
            <span>Minhas doações</span>
        </x-button>
    @endif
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
                :description="$totalInstitutionsCount === 1 ? '1 cadastrada no total' : $totalInstitutionsCount.' cadastradas no total'"
                icon="building"
                tone="success"
            />
            <x-card
                label="Campanhas abertas"
                :value="$openCampaignsCount"
                description="Abertas para receber doações"
                icon="megaphone"
                tone="primary"
            />
            <x-card
                label="Representantes ativos"
                :value="$representativesCount"
                description="Contas vinculadas a instituições"
                icon="users"
                tone="neutral"
            />
            <x-card
                label="Doações registradas"
                :value="$donationsCount"
                description="Total de doações na plataforma"
                icon="gift"
                tone="success"
            />
        </div>

        <x-card
            title="Acesso rápido"
            subtitle="Gerencie instituições, campanhas solidárias, representantes e o recebimento de doações."
        >
            <div class="quick-actions-grid">
                <a class="quick-action-card" href="{{ route('institutions.index') }}">
                    <span class="quick-action-icon"><x-icon name="building" /></span>
                    <span class="quick-action-body">
                        <span class="quick-action-title">
                            <span>Instituições</span>
                            <x-icon name="arrow-right" />
                        </span>
                        <p class="quick-action-desc">Cadastre, edite e gerencie representantes das entidades parceiras.</p>
                    </span>
                </a>

                <a class="quick-action-card" href="{{ route('management.campaigns.index') }}">
                    <span class="quick-action-icon"><x-icon name="megaphone" /></span>
                    <span class="quick-action-body">
                        <span class="quick-action-title">
                            <span>Campanhas</span>
                            <x-icon name="arrow-right" />
                        </span>
                        <p class="quick-action-desc">Publique campanhas, defina necessidades e controle os prazos.</p>
                    </span>
                </a>

                <a class="quick-action-card" href="{{ route('management.donations.index') }}">
                    <span class="quick-action-icon"><x-icon name="gift" /></span>
                    <span class="quick-action-body">
                        <span class="quick-action-title">
                            <span>Controle de doações</span>
                            <x-icon name="arrow-right" />
                        </span>
                        <p class="quick-action-desc">Acompanhe entregas pendentes e confirme os recebimentos.</p>
                    </span>
                </a>

                <a class="quick-action-card" href="{{ route('users.index') }}">
                    <span class="quick-action-icon"><x-icon name="users" /></span>
                    <span class="quick-action-body">
                        <span class="quick-action-title">
                            <span>Usuários e perfis</span>
                            <x-icon name="arrow-right" />
                        </span>
                        <p class="quick-action-desc">Adicione representantes, ajuste permissões e controle o acesso.</p>
                    </span>
                </a>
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
                description="Entidades que você representa"
                icon="building"
                tone="neutral"
            />
            <x-card
                label="Campanhas criadas"
                :value="$campaignsCount"
                description="Campanhas das suas instituições"
                icon="megaphone"
                tone="primary"
            />
            <x-card
                label="Doações pendentes"
                :value="$pendingDonationsCount"
                description="Aguardando entrega e confirmação"
                icon="clock"
                tone="warning"
            />
            <x-card
                label="Doações recebidas"
                :value="$receivedDonationsCount"
                description="Entregas já confirmadas"
                icon="check-circle"
                tone="success"
            />
        </div>

        <x-card title="Ações frequentes" subtitle="Atalhos para gerenciar suas campanhas e confirmar doações recebidas.">
            <div class="quick-actions-grid">
                <a class="quick-action-card" href="{{ route('management.campaigns.index') }}">
                    <span class="quick-action-icon"><x-icon name="megaphone" /></span>
                    <span class="quick-action-body">
                        <span class="quick-action-title">
                            <span>Gerenciar campanhas</span>
                            <x-icon name="arrow-right" />
                        </span>
                        <p class="quick-action-desc">Crie novas arrecadações ou atualize necessidades e datas.</p>
                    </span>
                </a>

                <a class="quick-action-card" href="{{ route('management.donations.index') }}">
                    <span class="quick-action-icon"><x-icon name="gift" /></span>
                    <span class="quick-action-body">
                        <span class="quick-action-title">
                            <span>Controle de doações</span>
                            <x-icon name="arrow-right" />
                        </span>
                        <p class="quick-action-desc">Visualize doações pendentes e confirme os itens recebidos.</p>
                    </span>
                </a>

                <a class="quick-action-card" href="{{ route('institutions.index') }}">
                    <span class="quick-action-icon"><x-icon name="building" /></span>
                    <span class="quick-action-body">
                        <span class="quick-action-title">
                            <span>Minhas instituições</span>
                            <x-icon name="arrow-right" />
                        </span>
                        <p class="quick-action-desc">Mantenha endereço, telefone e e-mail de contato atualizados.</p>
                    </span>
                </a>
            </div>
        </x-card>

        @if ($representedInstitutions->isEmpty())
            <x-empty-state
                icon="building"
                title="Nenhuma instituição vinculada à sua conta"
                description="Solicite a um administrador o vínculo da sua conta com a instituição que você representa."
            />
        @else
            <x-card
                title="Instituições sob sua representação"
                subtitle="Selecione uma instituição para consultar ou atualizar os dados cadastrais."
            >
                <x-table>
                    <x-slot:head>
                        <tr>
                            <th scope="col">Nome</th>
                            <th scope="col">Cidade</th>
                            <th scope="col">Telefone</th>
                            <th scope="col">E-mail</th>
                            <th scope="col">Situação</th>
                            <th scope="col" class="col-numeric">Campanhas</th>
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
                                <x-badge :variant="$institution->active ? 'success' : 'neutral'" :dot="true">
                                    {{ $institution->active ? 'Ativa' : 'Inativa' }}
                                </x-badge>
                            </td>
                            <td class="col-numeric">{{ $institution->campaigns_count }}</td>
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
                description="Causas abertas para receber doações"
                icon="megaphone"
                tone="primary"
            />
            <x-card
                label="Minhas doações"
                :value="$myDonationsCount"
                description="Contribuições registradas por você"
                icon="heart"
                tone="neutral"
            />
            <x-card
                label="Doações confirmadas"
                :value="$confirmedDonationsCount"
                description="Entregas confirmadas pelas instituições"
                icon="check-circle"
                tone="success"
            />
        </div>

        <x-card
            title="Como você pode ajudar hoje"
            subtitle="Descubra o que as instituições da comunidade precisam e acompanhe o andamento das suas entregas."
        >
            <div class="quick-actions-grid">
                <a class="quick-action-card" href="{{ route('campaigns.index') }}">
                    <span class="quick-action-icon"><x-icon name="globe" /></span>
                    <span class="quick-action-body">
                        <span class="quick-action-title">
                            <span>Explorar campanhas públicas</span>
                            <x-icon name="arrow-right" />
                        </span>
                        <p class="quick-action-desc">Pesquise campanhas por item necessário, instituição ou cidade.</p>
                    </span>
                </a>

                <a class="quick-action-card" href="{{ route('donations.mine') }}">
                    <span class="quick-action-icon"><x-icon name="heart" /></span>
                    <span class="quick-action-body">
                        <span class="quick-action-title">
                            <span>Acompanhar minhas doações</span>
                            <x-icon name="arrow-right" />
                        </span>
                        <p class="quick-action-desc">Consulte o status das entregas, endereços e comprovantes.</p>
                    </span>
                </a>

                <a class="quick-action-card" href="{{ route('profile.edit') }}">
                    <span class="quick-action-icon"><x-icon name="user" /></span>
                    <span class="quick-action-body">
                        <span class="quick-action-title">
                            <span>Meu perfil</span>
                            <x-icon name="arrow-right" />
                        </span>
                        <p class="quick-action-desc">Atualize seus dados de contato e mantenha sua senha segura.</p>
                    </span>
                </a>
            </div>
        </x-card>
    @endif
@endsection
