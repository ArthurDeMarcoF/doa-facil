<?php

namespace App\Services;

use App\Enums\CampaignStatus;
use App\Enums\DonationStatus;
use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Institution;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class DashboardMetrics
{
    private const array SUPPORT_STATUSES = [DonationStatus::Pending->value, DonationStatus::Received->value];

    public function forUser(User $user): array
    {
        $today = today()->toImmutable();
        $campaigns = Campaign::query();

        if ($user->role === UserRole::Institution) {
            $campaigns->whereIn('campaigns.institution_id', $user->institutions()->getQuery()->select('institutions.id'));
        }

        $donations = match ($user->role) {
            UserRole::Admin => Donation::query(),
            UserRole::Institution => Donation::query()->whereIn('campaign_id', (clone $campaigns)->select('campaigns.id')),
            UserRole::Donor => $user->donations()->getQuery(),
        };

        [$byStatus, $byDay, $trend] = $this->donationActivity($donations, $today);
        $pending = $byStatus[DonationStatus::Pending->value];
        $received = $byStatus[DonationStatus::Received->value];
        $total = array_sum($byStatus);

        $metrics = [
            'role' => $user->role->value,
            'donationsByDay' => $byDay,
            'donationsByStatus' => $byStatus,
            'recentDonations' => $donations->with([
                'campaign:id,institution_id,title',
                'campaign.institution:id,name',
                'donor:id,name,avatar,updated_at',
            ])->latest()->orderByDesc('id')->limit(6)
                ->get(['id', 'campaign_id', 'user_id', 'description', 'quantity', 'unit', 'status', 'created_at']),
        ];

        $receivedKpi = $this->kpi('receivedDonations', 'Doações recebidas', $received, 'Entregas já confirmadas');

        if ($user->role === UserRole::Donor) {
            return $metrics + [
                'kpis' => [
                    $this->kpi('availableCampaigns', 'Campanhas disponíveis', Campaign::query()->publiclyVisible()->count(), 'Campanhas abertas que recebem doações'),
                    $this->kpi('donations', 'Minhas doações', $total, 'Contribuições registradas por você', $trend),
                    $receivedKpi,
                ],
                'suggestedCampaigns' => $this->suggestedCampaigns($user),
            ];
        }

        $metrics += $this->campaignMetrics($campaigns, $today) + ['pendingToConfirm' => $pending];
        $donationsKpi = $this->kpi('donations', 'Doações registradas', $total, 'Total de contribuições registradas', $trend);

        if ($user->role === UserRole::Institution) {
            return $metrics + [
                'kpis' => [
                    $this->kpi('representedInstitutions', 'Instituições vinculadas', $user->institutions()->count(), 'Entidades que você representa'),
                    $this->kpi('campaigns', 'Campanhas criadas', $campaigns->count(), 'Campanhas das suas instituições'),
                    $this->kpi('pendingDonations', 'Doações pendentes', $pending, 'Aguardando entrega e confirmação'),
                    $receivedKpi,
                    $donationsKpi,
                ],
            ];
        }

        $userCounts = User::query()->toBase()->selectRaw(
            'COUNT(CASE WHEN role = ? AND active = ? THEN 1 END) AS active_representatives,
             COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) AS new_users',
            [UserRole::Institution->value, true, $today->subDays(29), $today->addDay()],
        )->first();

        return $metrics + [
            'kpis' => [
                $this->kpi('activeInstitutions', 'Instituições ativas', Institution::query()->where('active', true)->count(), 'Entidades parceiras ativas'),
                $this->kpi('openCampaigns', 'Campanhas abertas', $campaigns->where('status', CampaignStatus::Open->value)->count(), 'Campanhas com status aberto'),
                $this->kpi('activeRepresentatives', 'Representantes ativos', (int) $userCounts->active_representatives, 'Contas ativas com perfil de instituição'),
                $donationsKpi,
            ],
            'newUsersLast30' => (int) $userCounts->new_users,
        ];
    }

    private function donationActivity(Builder $donations, CarbonImmutable $today): array
    {
        $start = $today->subDays(29);
        $totals = (clone $donations)->toBase()->selectRaw(
            'status, CASE WHEN created_at >= ? AND created_at < ? THEN DATE(created_at) END AS day, COUNT(*) AS total',
            [$start->subDays(30), $today->addDay()],
        )->groupBy('status', 'day')->get();

        $byStatus = array_fill_keys(array_column(DonationStatus::cases(), 'value'), 0);
        $byDate = [];
        foreach ($totals as $row) {
            $byStatus[$row->status] += (int) $row->total;
            if ($row->day !== null) {
                $byDate[$row->day] = ($byDate[$row->day] ?? 0) + (int) $row->total;
            }
        }

        $byDay = [];
        for ($date = $start; $date <= $today; $date = $date->addDay()) {
            $key = $date->toDateString();
            $byDay[] = ['date' => $key, 'label' => $date->format('d/m'), 'total' => $byDate[$key] ?? 0];
        }

        $current = array_sum(array_column($byDay, 'total'));
        $previous = array_sum($byDate) - $current;
        $trend = $previous > 0 ? (int) round(($current - $previous) * 100 / $previous) : null;

        return [$byStatus, $byDay, $trend];
    }

    private function campaignMetrics(Builder $campaigns, CarbonImmutable $today): array
    {
        $details = (clone $campaigns)->join('institutions', 'institutions.id', '=', 'campaigns.institution_id')
            ->select('campaigns.id', 'campaigns.title', 'institutions.name as institution_name');

        $endingSoon = (clone $details)->addSelect('campaigns.end_date')
            ->where('campaigns.status', CampaignStatus::Open->value)
            ->where('campaigns.end_date', '>=', $today->toDateString())
            ->where('campaigns.end_date', '<', $today->addDays(15)->toDateString())
            ->orderBy('campaigns.end_date')->orderBy('campaigns.id')->limit(5)->get()
            ->map(fn (Campaign $campaign): array => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'end_date' => $campaign->end_date->toDateString(),
                'days_remaining' => (int) $today->diffInDays($campaign->end_date),
                'institution_name' => $campaign->institution_name,
            ])->all();

        $topCampaigns = $details->withCount([
            'donations' => fn (Builder $query) => $query->whereIn('status', self::SUPPORT_STATUSES),
            'donations as received_count' => fn (Builder $query) => $query->where('status', DonationStatus::Received->value),
        ])->orderByDesc('donations_count')->orderBy('campaigns.id')->limit(5)->get()
            ->filter(fn (Campaign $campaign): bool => $campaign->donations_count > 0)
            ->values()->map(fn (Campaign $campaign): array => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'institution_name' => $campaign->institution_name,
                'donations_count' => (int) $campaign->donations_count,
                'received_count' => (int) $campaign->received_count,
            ])->all();

        return compact('endingSoon', 'topCampaigns');
    }

    private function suggestedCampaigns(User $user): Collection
    {
        return Campaign::query()->publiclyVisible()
            ->with('institution:id,name,city,state')
            ->withExists(['donations as already_supported' => fn (Builder $query) => $query
                ->where('user_id', $user->id)->whereIn('status', self::SUPPORT_STATUSES)])
            ->orderBy('already_supported')->latest('campaigns.created_at')->orderByDesc('campaigns.id')
            ->limit(3)->get();
    }

    private function kpi(string $key, string $label, int $value, string $hint, ?int $trend = null): array
    {
        return compact('key', 'label', 'value', 'hint', 'trend');
    }
}
