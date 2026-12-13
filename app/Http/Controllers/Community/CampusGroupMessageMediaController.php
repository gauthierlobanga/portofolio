<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\CampusGroupConversation;
use App\Models\CampusGroupMessage;
use App\Models\User;
use Illuminate\Http\Request;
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
}
