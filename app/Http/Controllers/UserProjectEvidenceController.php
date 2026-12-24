<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\User;
use App\Models\UserProjectSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserProjectEvidenceController extends Controller
{
    public function __invoke(Request $request, UserProjectSubmission $submission, Media $media): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $submission->loadMissing('project.module.formation');

        $isSubmissionOwner = $user->is($submission->user);
        $isTrainingManager = $user->hasAnyRole(['super_admin', 'admin', 'Manager']);
        $formation = $submission->project?->module?->formation;
        $isAssignedTrainer = $user->hasAnyRole(['trainer', 'formateur'])
            && $formation !== null
            && (string) $formation->user_id === (string) $user->getKey();

        abort_unless($isSubmissionOwner || $isTrainingManager || $isAssignedTrainer, 403);

        abort_unless(
            (string) $media->model_id === (string) $submission->getKey()
                && $media->model_type === $submission->getMorphClass()
                && $media->collection_name === 'evidence'
                && in_array($media->mime_type, UserProjectSubmission::EVIDENCE_MIME_TYPES, true),
            404,
        );

        $disk = Storage::disk($media->disk);
        $path = $media->getPathRelativeToRoot();
        abort_unless($disk->exists($path), 404);

        $extension = strtolower(preg_replace('/[^A-Za-z0-9]/', '', pathinfo($media->file_name, PATHINFO_EXTENSION)) ?: 'bin');
        $filename = (Str::slug(pathinfo($media->file_name, PATHINFO_FILENAME)) ?: 'preuve').'.'.$extension;

        return response()->download($disk->path($path), $filename, [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
