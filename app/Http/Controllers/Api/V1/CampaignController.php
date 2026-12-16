<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\CampaignResource;
use App\Models\Campaign;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Validator;

class CampaignController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:255'],
            'institution_id' => ['sometimes', 'required', 'integer', 'min:1'],
            'page' => ['sometimes', 'required', 'integer', 'between:1,100000'],
            'per_page' => ['sometimes', 'required', 'integer', 'between:1,50'],
        ])->validate();

        $search = $filters['search'] ?? null;
        $city = $filters['city'] ?? null;
        $institutionId = $filters['institution_id'] ?? null;
        $term = '%'.addcslashes($search ?? '', '%_\\').'%';

        $campaigns = $this->publicCampaigns()
            ->when($search !== null, fn (Builder $query) => $query->where(
                fn (Builder $matching) => $matching->whereLike('title', $term)->orWhereLike('needs', $term),
            ))
            ->when($city !== null, fn (Builder $query) => $query->whereHas(
                'institution',
                fn (Builder $institution) => $institution->where('city', $city),
            ))
            ->when($institutionId !== null, fn (Builder $query) => $query->where('institution_id', $institutionId))
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 12), page: (int) ($filters['page'] ?? 1))
            ->appends($filters);

        return CampaignResource::collection($campaigns);
    }

    public function show(string $id): CampaignResource
    {
        return new CampaignResource($this->publicCampaigns()->findOrFail($id));
    }

    private function publicCampaigns(): Builder
    {
        return Campaign::query()->publiclyVisible()
            ->select(['id', 'institution_id', 'title', 'description', 'needs', 'start_date', 'end_date'])
            ->with('institution:id,name,city,state');
    }
}
