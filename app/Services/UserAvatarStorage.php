<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserAvatarStorage
{
    private const DIRECTORY = 'avatars';

    public function __construct(private PrivateImageStorage $images) {}

    public function save(User $user, ?UploadedFile $avatar): void
    {
        DB::transaction(function () use ($user, $avatar): void {
            $record = User::query()->lockForUpdate()->findOrFail($user->id);
            $previousPath = $record->avatar;
            $record->avatar = $avatar ? $this->images->storeInTransaction($avatar, self::DIRECTORY, 'avatar') : null;
            $record->save();

            $this->images->deleteAfterCommit($previousPath, self::DIRECTORY);
        });
    }

    public function response(User $user): ?StreamedResponse
    {
        return $this->images->response($user->avatar, self::DIRECTORY, 'private, max-age=86400');
    }
}
