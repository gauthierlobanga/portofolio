<?php

namespace App\Http\Controllers;

use App\Models\Formation;
use App\Models\Media;
use App\Models\User;
use App\Services\RewardService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class FormationMediaController extends Controller
{
    public function __invoke(Formation $formation, Media $media): Response
    {
        abort_unless(
            $formation->is_active && $formation->published_at && ! $formation->published_at->isFuture(),
            404,
        );

        $isFormationMedia = $formation->media()
            ->whereKey($media->getKey())
            ->whereIn('collection_name', ['videos', 'documents'])
            ->exists();

        abort_unless($isFormationMedia, 404);
        $user = Auth::user();
        $hasPdfRewardAccess = $media->collection_name === 'documents'
            && $user instanceof User
            && $user->hasVerifiedEmail()
            && app(RewardService::class)->userHasPdfRewardAccess($user, $formation, (int) $media->getKey());

        abort_unless($formation->canAccessLearningContent($user) || $hasPdfRewardAccess, 403);

        $isAllowedMimeType = match ($media->collection_name) {
            'videos' => Str::startsWith($media->mime_type, 'video/'),
            'documents' => $media->mime_type === 'application/pdf',
            default => false,
        };

        abort_unless($isAllowedMimeType, 404);

        $diskName = $media->disk;
        $path = $media->getPathRelativeToRoot();
        $disk = Storage::disk($diskName);

        abort_unless($disk->exists($path), 404);

        $filename = pathinfo($media->file_name, PATHINFO_FILENAME);
        $extension = pathinfo($media->file_name, PATHINFO_EXTENSION);
        $safeFilename = (preg_replace('/[^A-Za-z0-9._-]/', '-', Str::ascii($filename)) ?: 'formation-media')
            .($extension ? '.'.preg_replace('/[^A-Za-z0-9]/', '', $extension) : '');
        $headers = [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline; filename="'.$safeFilename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if (config("filesystems.disks.{$diskName}.driver") === 'local') {
            return response()->file($disk->path($path), $headers);
        }

        return $disk->download($path, $safeFilename, $headers);
    }
}
