<?php

namespace App\Http\Controllers\Community;

use App\Events\CampusGroupPrivateMessageChanged;
use App\Http\Controllers\Controller;
use App\Models\CampusGroupConversation;
use App\Models\CampusGroupMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CampusGroupMessageMediaController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, CampusGroupMessage $message): BinaryFileResponse
    {
        $user = $request->user();
        $conversation = $message->conversation;
        abort_unless(
            $user instanceof User
                && $conversation instanceof CampusGroupConversation
                && $conversation->isAccessibleBy($user),
            404,
        );

        $path = $message->media_path;
        $mimeType = $message->media_mime_type;
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $expectedPathPrefix = 'campus/group-messages/'.$conversation->getKey().'/';

        abort_unless(
            is_string($path)
                && $path !== ''
                && str_starts_with($path, $expectedPathPrefix)
                && is_string($mimeType)
                && in_array($mimeType, $allowedMimeTypes, true)
                && ! $message->is_view_once
                && $message->deleted_for_everyone_at === null
                && ($message->expires_at === null || $message->expires_at->isFuture())
                && Storage::disk('local')->exists($path),
            404,
        );

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
        ]);
    }

    public function viewOnce(Request $request, CampusGroupMessage $message): BinaryFileResponse
    {
        $viewer = $request->user();
        abort_unless($viewer instanceof User, 404);

        /** @var array{path: string, mime_type: string} $media */
        $media = DB::transaction(function () use ($viewer, $message): array {
            $lockedMessage = CampusGroupMessage::query()
                ->whereKey($message->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $conversation = $lockedMessage->conversation;

            abort_unless(
                $conversation instanceof CampusGroupConversation && $conversation->isAccessibleBy($viewer),
                404,
            );
            abort_unless($lockedMessage->is_view_once && $lockedMessage->deleted_for_everyone_at === null, 404);
            abort_unless((string) $lockedMessage->sender_id !== (string) $viewer->getKey(), 403);
            abort_if(
                $lockedMessage->viewed_at !== null
                    || ($lockedMessage->expires_at !== null && $lockedMessage->expires_at->isPast()),
                410,
            );

            $path = $lockedMessage->media_path;
            $mimeType = $lockedMessage->media_mime_type;
            $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $expectedPathPrefix = 'campus/group-messages/'.$conversation->getKey().'/';

            abort_unless(
                is_string($path)
                    && str_starts_with($path, $expectedPathPrefix)
                    && is_string($mimeType)
                    && in_array($mimeType, $allowedMimeTypes, true)
                    && Storage::disk('local')->exists($path),
                404,
            );

            $lockedMessage->forceFill([
                'viewed_at' => now(),
                'viewed_by_id' => $viewer->getKey(),
            ])->save();

            CampusGroupPrivateMessageChanged::dispatch(
                (string) $conversation->getKey(),
                (string) $lockedMessage->getKey(),
            );

            return [
                'path' => $path,
                'mime_type' => $mimeType,
            ];
        }, attempts: 3);

        return response()->file(Storage::disk('local')->path($media['path']), [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Type' => $media['mime_type'],
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
        ]);
    }
}
