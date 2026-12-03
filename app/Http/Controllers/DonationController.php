<?php

namespace App\Http\Controllers;

use App\Enums\DonationStatus;
use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DonationController extends Controller
{
    public const array UNITS = [
        'kg' => 'Quilograma (kg)',
        'g' => 'Grama (g)',
        'l' => 'Litro (l)',
        'ml' => 'Mililitro (ml)',
        'un' => 'Unidade (un)',
        'pct' => 'Pacote (pct)',
        'cx' => 'Caixa (cx)',
        'kit' => 'Kit (kit)',
        'par' => 'Par (par)',
        'fardo' => 'Fardo (fardo)',
    ];

    public function store(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('create', [Donation::class, $campaign]);

        $rawQuantity = $request->input('quantity');
        if (is_string($rawQuantity)) {
            $request->merge([
                'quantity' => str_replace(',', '.', trim($rawQuantity)),
            ]);
        }

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:1000'],
            'quantity' => ['bail', 'required', 'numeric', 'gt:0', 'max:9999999.999', 'decimal:0,3'],
            'unit' => ['bail', 'required', 'string', Rule::in(array_keys(self::UNITS))],
            'user_id' => ['missing'],
            'status' => ['missing'],
            'received_at' => ['missing'],
            'received_by' => ['missing'],
        ], [
            'description.required' => 'Informe o item ou contribuição que deseja doar.',
            'description.string' => 'Descreva o item ou a contribuição em texto.',
            'description.max' => 'A descrição da contribuição deve ter no máximo 1000 caracteres.',
            'quantity.required' => 'Informe a quantidade da doação.',
            'quantity.numeric' => 'Informe um valor numérico válido para a quantidade.',
            'quantity.gt' => 'A quantidade da doação deve ser maior que zero.',
            'quantity.max' => 'A quantidade informada excede o limite permitido.',
            'quantity.decimal' => 'A quantidade pode ter no máximo 3 casas decimais.',
            'unit.required' => 'Informe a unidade de medida.',
            'unit.string' => 'Selecione uma unidade de medida disponível.',
            'unit.in' => 'Selecione uma unidade de medida disponível.',
            'user_id.missing' => 'O doador é identificado automaticamente pela sessão autenticada.',
            'status.missing' => 'A situação inicial da doação é definida pelo sistema.',
            'received_at.missing' => 'A data de recebimento não pode ser informada no registro.',
            'received_by.missing' => 'O responsável pelo recebimento não pode ser informado no registro.',
        ]);

        $donation = DB::transaction(function () use ($request, $campaign, $validated): Donation {
            $lockedCampaign = Campaign::query()
                ->whereKey($campaign->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedCampaign->institution()->sharedLock()->firstOrFail();

            if (! $lockedCampaign->isPubliclyVisible()) {
                throw ValidationException::withMessages([
                    'campaign' => 'Esta campanha deixou de receber novas doações.',
                ]);
            }

            $donation = new Donation([
                'description' => trim($validated['description']),
                'quantity' => $validated['quantity'],
                'unit' => trim($validated['unit']),
            ]);
            $donation->campaign()->associate($lockedCampaign);
            $donation->donor()->associate($request->user());
            $donation->status = DonationStatus::Pending;
            $donation->save();

            return $donation;
        });

        return to_route('campaigns.show', $campaign)
            ->with('success', 'Doação registrada. Confira as orientações de entrega. A situação será atualizada após a confirmação do recebimento.')
            ->with('registered_donation_id', $donation->id);
    }

    public function mine(Request $request): View
    {
        Gate::authorize('viewOwn', Donation::class);

        $user = $request->user();
        $baseQuery = $user->donations();

        $counts = (clone $baseQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $status = $request->query('status');
        $status = is_string($status) && DonationStatus::tryFrom($status) ? $status : '';

        $donations = (clone $baseQuery)
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->with([
                'campaign:id,institution_id,title,status,start_date,end_date',
                'campaign.institution:id,name,city,state,phone,email,address',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('donations.mine', [
            'donations' => $donations,
            'counts' => $counts,
            'status' => $status,
        ]);
    }

    public function index(Request $request): View
    {
        Gate::authorize('manageAny', Donation::class);

        $user = $request->user();
        $filters = $request->validate([
            'campaign_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::enum(DonationStatus::class)],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ], [
            'campaign_id.integer' => 'Selecione uma campanha válida.',
            'campaign_id.min' => 'Selecione uma campanha válida.',
            'status.enum' => 'Selecione uma situação válida.',
            'start_date.date_format' => 'Informe uma data inicial válida.',
            'end_date.date_format' => 'Informe uma data final válida.',
            'end_date.after_or_equal' => 'A data final do período deve ser igual ou posterior à data inicial.',
        ]);

        if ($user->hasRole(UserRole::Institution)) {
            $user->loadMissing('institutions:id');
        }

        $campaignsQuery = $this->accessibleCampaignsFor($user);
        $baseDonationsQuery = Donation::query()
            ->whereIn('campaign_id', (clone $campaignsQuery)->select('campaigns.id'));

        $counts = (clone $baseDonationsQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $donations = (clone $baseDonationsQuery)
            ->when(
                $filters['campaign_id'] ?? null,
                fn (Builder $query, int $campaignId) => $query->where('campaign_id', $campaignId),
            )
            ->when(
                $filters['status'] ?? null,
                fn (Builder $query, string $status) => $query->where('status', $status),
            )
            ->when(
                $filters['start_date'] ?? null,
                fn (Builder $query, string $startDate) => $query->whereDate('created_at', '>=', $startDate),
            )
            ->when(
                $filters['end_date'] ?? null,
                fn (Builder $query, string $endDate) => $query->whereDate('created_at', '<=', $endDate),
            )
            ->with([
                'donor:id,name,email,avatar,updated_at',
                'campaign:id,institution_id,title,status',
                'campaign.institution:id,name,city,state',
                'receiver:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->appends($filters);

        $campaigns = $campaignsQuery
            ->with('institution:id,name')
            ->orderBy('title')
            ->orderBy('id')
            ->get(['id', 'institution_id', 'title']);

        return view('management.donations.index', [
            'donations' => $donations,
            'counts' => $counts,
            'campaigns' => $campaigns,
            'filters' => $filters,
        ]);
    }

    public function show(Donation $donation): View
    {
        Gate::authorize('view', $donation);

        $donation->loadMissing([
            'donor:id,name,email,avatar,updated_at',
            'campaign.institution:id,name,city,state,address,phone,email',
            'receiver:id,name',
        ]);

        return view('donations.show', [
            'donation' => $donation,
        ]);
    }

    public function confirm(Request $request, Donation $donation): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user, $donation): void {
            $locked = Donation::query()->lockForUpdate()->findOrFail($donation->id);
            Gate::authorize('manageReceipt', $locked);

            if ($locked->status === DonationStatus::Received) {
                throw ValidationException::withMessages([
                    'status' => 'O recebimento desta doação já foi confirmado.',
                ]);
            }

            if ($locked->status === DonationStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'status' => 'Doações canceladas não podem ter o recebimento confirmado.',
                ]);
            }

            $locked->status = DonationStatus::Received;
            $locked->received_at = now();
            $locked->received_by = $user->id;
            $locked->save();
        });

        return back()->with('success', 'Recebimento da doação confirmado com sucesso.');
    }

    public function cancel(Donation $donation): RedirectResponse
    {
        Gate::authorize('viewOwn', Donation::class);
        Gate::authorize('view', $donation);

        DB::transaction(function () use ($donation): void {
            $locked = Donation::query()->lockForUpdate()->findOrFail($donation->id);

            if ($locked->status === DonationStatus::Received) {
                throw ValidationException::withMessages([
                    'status' => 'Doações já recebidas pela instituição não podem ser canceladas.',
                ]);
            }

            if ($locked->status === DonationStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'status' => 'Esta doação já foi cancelada.',
                ]);
            }

            $locked->status = DonationStatus::Cancelled;
            $locked->save();
        });

        return back()->with('success', 'Doação cancelada com sucesso.');
    }

    private function accessibleCampaignsFor(User $user): Builder
    {
        return Campaign::query()->when(
            ! $user->hasRole(UserRole::Admin),
            fn (Builder $campaigns) => $campaigns->whereHas(
                'institution.representatives',
                fn (Builder $representatives) => $representatives->whereKey($user->id),
            ),
        );
    }
}
