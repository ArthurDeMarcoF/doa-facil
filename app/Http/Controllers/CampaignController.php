<?php

namespace App\Http\Controllers;

use App\Enums\CampaignStatus;
use App\Enums\UserRole;
use App\Http\Requests\SaveCampaignRequest;
use App\Models\Campaign;
use App\Models\CampaignImage;
use App\Models\Institution;
use App\Models\User;
use App\Services\CampaignStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampaignController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->hasRole(UserRole::Admin);
        $filters = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(CampaignStatus::class)],
        ] + ($isAdmin ? ['institution_id' => ['nullable', 'integer', 'min:1']] : []), [
            'title.string' => 'Informe um título válido para a busca.',
            'title.max' => 'O título da busca deve ter no máximo 255 caracteres.',
            'status.enum' => 'Selecione uma situação válida.',
            'institution_id.integer' => 'Selecione uma instituição válida.',
            'institution_id.min' => 'Selecione uma instituição válida.',
        ]);

        $institutions = $this->institutionsFor($user);
        $campaigns = Campaign::query()->whereIn('institution_id', (clone $institutions)->select('institutions.id'));
        $counts = (clone $campaigns)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $page = $campaigns
            ->when(isset($filters['title']), function (Builder $query) use ($filters): void {
                $term = addcslashes($filters['title'], '%_\\');
                $query->whereLike('title', "%{$term}%");
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['institution_id'] ?? null, fn (Builder $query, int $id) => $query->where('institution_id', $id))
            ->with('institution:id,name')
            ->withCount('donations')
            ->orderByDesc('id')
            ->paginate(20)
            ->appends($filters);

        return view('management.campaigns.index', [
            'campaigns' => $page,
            'counts' => $counts,
            'filters' => $filters,
            'institutions' => $isAdmin ? $institutions->orderBy('name')->get(['id', 'name']) : null,
        ]);
    }

    public function create(Request $request): View
    {
        return view('management.campaigns.form', [
            'campaign' => new Campaign,
            'institutions' => $this->institutionsFor($request->user())
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(SaveCampaignRequest $request, CampaignStorage $storage): RedirectResponse
    {
        $institution = $this->institutionsFor($request->user())->find($request->validated('institution_id'));
        abort_if($institution === null, 403, 'Você não tem permissão para cadastrar campanhas nesta instituição.');
        Gate::authorize('create', [Campaign::class, $institution]);

        $campaign = new Campaign;
        $campaign->institution()->associate($institution);
        $this->saveCampaign($request, $campaign, $storage);

        return to_route('management.campaigns.index')->with('success', 'Campanha cadastrada.');
    }

    public function edit(Campaign $campaign): View
    {
        return view('management.campaigns.form', ['campaign' => $campaign->load('institution:id,name', 'images')]);
    }

    public function update(SaveCampaignRequest $request, Campaign $campaign, CampaignStorage $storage): RedirectResponse
    {
        $this->saveCampaign($request, $campaign, $storage);

        return to_route('management.campaigns.index')->with('success', 'Campanha atualizada.');
    }

    public function image(Campaign $campaign, CampaignStorage $storage): StreamedResponse|RedirectResponse
    {
        return $storage->imageResponse($campaign) ?? redirect(asset('icons/icon-192.png'));
    }

    public function galleryImage(Campaign $campaign, CampaignImage $image, CampaignStorage $storage): StreamedResponse
    {
        return $storage->imageResponse($image) ?? abort(404);
    }

    private function saveCampaign(SaveCampaignRequest $request, Campaign $campaign, CampaignStorage $storage): void
    {
        $storage->save(
            $campaign,
            $request->safe()->except(['institution_id', 'image', 'gallery', 'remove_gallery', 'remove_image']),
            $request->file('image'),
            $request->validated('gallery', []),
            $request->validated('remove_gallery', []),
            $request->boolean('remove_image'),
        );
    }

    private function institutionsFor(User $user): Builder
    {
        return Institution::query()->when(
            ! $user->hasRole(UserRole::Admin),
            fn (Builder $institutions) => $institutions->whereHas(
                'representatives',
                fn (Builder $representatives) => $representatives->whereKey($user->id),
            ),
        );
    }
}
