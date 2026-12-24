<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PusherBeamsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PusherBeamsAuthController extends Controller
{
    public function __invoke(Request $request, PusherBeamsService $beams): JsonResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);
        abort_unless($beams->isConfigured(), 503, 'Les notifications push ne sont pas configurées.');

        $requestedUserId = $request->query('user_id');
        abort_unless(is_string($requestedUserId) && hash_equals((string) $user->getAuthIdentifier(), $requestedUserId), 403);

        return response()->json($beams->tokenForUser($user))
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }
}
