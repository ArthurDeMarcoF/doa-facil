<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\CampaignImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampaignStorage
{
    private const DIRECTORY = 'campaigns';

    public function __construct(private PrivateImageStorage $images) {}

    public function save(
        Campaign $campaign,
        array $attributes,
        ?UploadedFile $image,
        array $gallery = [],
        array $removeGallery = [],
        bool $removeImage = false,
    ): void {
        DB::transaction(function () use ($campaign, $attributes, $image, $gallery, $removeGallery, $removeImage): void {
            $record = $campaign->exists
                ? Campaign::query()->lockForUpdate()->findOrFail($campaign->id)
                : $campaign;

            if (! $record->exists && ! $record->institution()->sharedLock()->firstOrFail()->canPublishCampaigns()) {
                throw ValidationException::withMessages([
                    'institution_id' => 'A instituição foi inativada e não pode cadastrar campanhas.',
                ]);
            }

            $removedIds = array_map('intval', $removeGallery);
            [$removed, $kept] = $record->images()->lockForUpdate()->get()
                ->partition(fn (CampaignImage $item): bool => in_array($item->id, $removedIds, true));

            if ($kept->count() + count($gallery) > Campaign::MAX_GALLERY_IMAGES) {
                throw ValidationException::withMessages(['gallery' => 'A galeria aceita no máximo 8 imagens.']);
            }

            $previousPath = $record->image;
            $record->fill($attributes);

            if ($image !== null || $removeImage) {
                $record->image = $image ? $this->images->storeInTransaction($image, self::DIRECTORY, 'image') : null;
                $this->images->deleteAfterCommit($previousPath, self::DIRECTORY);
            }

            $record->save();

            foreach ($removed as $item) {
                $item->delete();
                $this->images->deleteAfterCommit($item->path, self::DIRECTORY);
            }

            $position = 0;
            foreach ($kept as $item) {
                $item->position = ++$position;
                if ($item->isDirty('position')) {
                    $item->save();
                }
            }

            foreach ($gallery as $index => $file) {
                $record->images()->create([
                    'path' => $this->images->storeInTransaction($file, self::DIRECTORY, 'gallery.'.$index),
                    'position' => ++$position,
                ]);
            }
        });
    }

    public function imageResponse(Campaign|CampaignImage $image): ?StreamedResponse
    {
        $path = $image instanceof Campaign ? $image->image : $image->path;

        return $this->images->response($path, self::DIRECTORY, 'private, no-store');
    }
}
