<?php

namespace App\Http\Controllers;

use App\Models\Formation;
use App\Models\FormationModule;
use App\Models\Media;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class FormationModuleMediaController extends Controller
{
    public function __invoke(Formation $formation, FormationModule $module, Media $media): Response
    {
        abort_unless(
            $formation->is_active
                && $formation->published_at
                && ! $formation->published_at->isFuture(),
            404,
        );

        abort_unless(
            $module->formation_id === $formation->getKey() && $module->is_active,
            404,
        );

        $isModuleVideo = $module->media()
            ->whereKey($media->getKey())
            ->where('collection_name', 'videos')
            ->exists();

        abort_unless($isModuleVideo, 404);
        abort_unless($formation->canAccessModuleContent($module, Auth::user()), 403);
        abort_unless(in_array($media->mime_type, FormationModule::VIDEO_MIME_TYPES, true), 404);

        $disk = Storage::disk($media->disk);
        $path = $media->getPathRelativeToRoot();

        abort_unless($disk->exists($path), 404);

        $filename = pathinfo($media->file_name, PATHINFO_FILENAME);
        $safeFilename = (preg_replace('/[^A-Za-z0-9._-]/', '-', Str::ascii($filename)) ?: 'module-video')
            .'.'.strtolower(preg_replace('/[^A-Za-z0-9]/', '', pathinfo($media->file_name, PATHINFO_EXTENSION)) ?: 'mp4');

        return response()->file($disk->path($path), [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline; filename="'.$safeFilename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
