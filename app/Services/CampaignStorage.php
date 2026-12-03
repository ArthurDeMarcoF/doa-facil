<?php

namespace App\Services;

use App\Models\Campaign;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CampaignStorage
{
    public function save(Campaign $campaign, array $attributes, ?UploadedFile $image): void
    {
        $newPath = $image?->store('campaigns', 'local');

        if ($newPath === false) {
            throw ValidationException::withMessages(['image' => 'Não foi possível salvar a imagem. Tente novamente.']);
        }

        try {
            $previousPath = DB::transaction(function () use ($campaign, $attributes, $newPath): ?string {
                $record = $campaign->exists
                    ? Campaign::query()->lockForUpdate()->findOrFail($campaign->id)
                    : $campaign;

                if (! $record->exists && ! $record->institution()->sharedLock()->firstOrFail()->canPublishCampaigns()) {
                    throw ValidationException::withMessages([
                        'institution_id' => 'A instituição foi inativada e não pode cadastrar campanhas.',
                    ]);
                }

                $previousPath = $record->image;
                $record->fill($attributes);

                if ($newPath !== null) {
                    $record->image = $newPath;
                }

                $record->save();

                return $previousPath;
            });
        } catch (Throwable $exception) {
            $this->deleteManagedImage($newPath);

            throw $exception;
        }

        if ($newPath !== null && $newPath !== $previousPath) {
            $this->deleteManagedImage($previousPath);
        }
    }

    public function imageResponse(Campaign $campaign): ?StreamedResponse
    {
        $path = $campaign->image;

        if (! $this->isManagedImage($path)) {
            return null;
        }

        $stream = Storage::disk('local')->readStream($path);

        if (! is_resource($stream)) {
            return null;
        }

        return response()->stream(function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, headers: [
            'Content-Type' => match (pathinfo($path, PATHINFO_EXTENSION)) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
            },
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function deleteManagedImage(?string $path): void
    {
        if ($this->isManagedImage($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    private function isManagedImage(?string $path): bool
    {
        return $path !== null && preg_match('~\Acampaigns/[a-zA-Z0-9]{40}\.(?:jpe?g|png|webp)\z~', $path) === 1;
    }
}
