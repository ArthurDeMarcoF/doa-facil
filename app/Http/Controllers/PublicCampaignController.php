<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\CampaignImage;
use App\Models\Donation;
use App\Models\Institution;
use App\Services\CampaignStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicCampaignController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $city = $request->query('city');
        $institutionId = $request->query('institution_id');

        $search = is_string($search) ? Str::limit(trim($search), 160, '') : '';
        $city = is_string($city) ? Str::limit(trim($city), 255, '') : '';
        $institutionId = is_scalar($institutionId)
            ? filter_var($institutionId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null
            : null;

        $available = Campaign::query()->publiclyVisible();
        $institutions = Institution::query()
            ->whereIn('id', (clone $available)->select('institution_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'city']);

        $term = '%'.addcslashes($search, '%_\\').'%';
        $campaigns = $available
            ->select(['id', 'institution_id', 'title', 'description', 'image', 'start_date', 'end_date'])
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $matching) => $matching->whereLike('title', $term)->orWhereLike('needs', $term),
            ))
            ->when($institutionId !== null, fn (Builder $query) => $query->where('institution_id', $institutionId))
            ->when($city !== '', fn (Builder $query) => $query->whereHas(
                'institution',
                fn (Builder $institution) => $institution->where('city', $city),
            ))
            ->with('institution:id,name,city,state')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->simplePaginate(12)
            ->appends(array_filter(
                ['search' => $search, 'institution_id' => $institutionId, 'city' => $city],
                fn ($value) => $value !== '' && $value !== null,
            ))
            ->fragment('campanhas');

        $isHome = $request->routeIs('home');

        return view($isHome ? 'home' : 'campaigns.index', [
            'campaigns' => $campaigns,
            'institutions' => $institutions,
            'cities' => $institutions->pluck('city')->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE),
            'search' => $search,
            'institutionId' => $institutionId,
            'city' => $city,
            'listingUrl' => route($isHome ? 'home' : 'campaigns.index'),
        ]);
    }

    public function show(Campaign $campaign): View
    {
        Gate::authorize('viewPublic', $campaign);

        $registeredDonation = null;
        $registeredId = session('registered_donation_id');
        if ($registeredId && auth()->check()) {
            $registeredDonation = Donation::query()
                ->whereKey($registeredId)
                ->where('user_id', auth()->id())
                ->where('campaign_id', $campaign->id)
                ->first();
        }

        return view('campaigns.show', [
            'campaign' => $campaign->load('institution:id,name,city,state,email,phone,address', 'images'),
            'canCreateDonation' => auth()->user()?->hasRole(UserRole::Donor) ?? false,
            'units' => DonationController::UNITS,
            'registeredDonation' => $registeredDonation,
        ]);
    }

    public function image(Campaign $campaign, CampaignStorage $storage): StreamedResponse|RedirectResponse
    {
        Gate::authorize('viewPublic', $campaign);

        return $storage->imageResponse($campaign) ?? redirect(asset('icons/icon-192.png'));
    }

    public function galleryImage(Campaign $campaign, CampaignImage $image, CampaignStorage $storage): StreamedResponse
    {
        Gate::authorize('viewPublic', $campaign);

        return $storage->imageResponse($image) ?? abort(404);
    }

    public function donate(Request $request, Campaign $campaign): RedirectResponse
    {
        Gate::authorize('viewPublic', $campaign);

        if (! $request->user()) {
            $request->session()->put('donation.campaign_id', $campaign->id);

            return to_route('login');
        }

        Gate::authorize('create', [Donation::class, $campaign]);

        return to_route('campaigns.show', $campaign)->withFragment('registrar-doacao');
    }
}
