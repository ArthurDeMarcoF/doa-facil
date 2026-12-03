<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateImageStorage
{
    public function storeInTransaction(UploadedFile $image, string $directory, string $field): string
    {
        $filename = Str::random(40).'.'.$image->extension();
        $disk = Storage::disk('local');
        DB::afterRollBack(fn () => $disk->delete($directory.'/'.$filename));

        $path = $image->storeAs($directory, $filename, 'local');

        if ($path === false) {
            throw ValidationException::withMessages([$field => 'Não foi possível salvar a imagem. Tente novamente.']);
        }

        return $path;
    }

    public function deleteAfterCommit(?string $path, string $directory): void
    {
        if ($this->isManagedImage($path, $directory)) {
            DB::afterCommit(fn () => Storage::disk('local')->delete($path));
        }
    }

    public function response(?string $path, string $directory, string $cacheControl): ?StreamedResponse
    {
        if (! $this->isManagedImage($path, $directory)) {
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
            'Cache-Control' => $cacheControl,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function isManagedImage(?string $path, string $directory): bool
    {
        return $path !== null
            && preg_match('~\A'.preg_quote($directory, '~').'/[a-zA-Z0-9]{40}\.(?:jpe?g|png|webp)\z~', $path) === 1;
    }
}
