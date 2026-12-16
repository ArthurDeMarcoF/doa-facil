<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\InstitutionResource;
use App\Models\Institution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Validator;

class InstitutionController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:255'],
            'page' => ['sometimes', 'required', 'integer', 'between:1,100000'],
            'per_page' => ['sometimes', 'required', 'integer', 'between:1,50'],
        ])->validate();

        $search = $filters['search'] ?? null;
        $city = $filters['city'] ?? null;
        $term = '%'.addcslashes($search ?? '', '%_\\').'%';

        $institutions = $this->activeInstitutions()
            ->when($search !== null, fn (Builder $query) => $query->whereLike('name', $term))
            ->when($city !== null, fn (Builder $query) => $query->where('city', $city))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 12), page: (int) ($filters['page'] ?? 1))
            ->appends($filters);

        return InstitutionResource::collection($institutions);
    }

    public function show(string $id): InstitutionResource
    {
        $institution = $this->activeInstitutions()
            ->withCount(['campaigns as public_campaigns_count' => fn (Builder $query) => $query->publiclyVisible()])
            ->findOrFail($id);

        return new InstitutionResource($institution);
    }

    private function activeInstitutions(): Builder
    {
        return Institution::query()->where('active', true)->select(['id', 'name', 'city', 'state']);
    }
}
