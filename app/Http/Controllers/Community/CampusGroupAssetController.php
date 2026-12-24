<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\CampusGroup;
use App\Models\CampusGroupUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CampusGroupAssetController extends Controller
{
    public function show(Request $request, CampusGroup $group, string $asset): BinaryFileResponse
    {
        abort_unless($group->canBeViewedBy($request->user()), 404);

        $path = match ($asset) {
            'avatar' => $group->avatar_path,
            'cover' => $group->cover_path,
            default => $this->eventCoverPath($group, $asset),
        };

        abort_unless(is_string($path) && $path !== '', 404);

        if (
            $group->visibility === CampusGroup::VISIBILITY_PRIVATE
            && ! Storage::disk('local')->exists($path)
            && Storage::disk('public')->exists($path)
        ) {
            Storage::disk('local')->put($path, Storage::disk('public')->get($path));
            Storage::disk('public')->delete($path);
        }

        $disk = Storage::disk('local')->exists($path) ? 'local' : 'public';
        abort_unless(Storage::disk($disk)->exists($path), 404);

        return response()->file(Storage::disk($disk)->path($path), [
            'Cache-Control' => $group->visibility === CampusGroup::VISIBILITY_PRIVATE
                ? 'private, no-store'
                : 'public, max-age=300, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function eventCoverPath(CampusGroup $group, string $asset): ?string
    {
        if (! str_starts_with($asset, 'event-')) {
            abort(404);
        }

        return $group->updates()
            ->whereKey(substr($asset, 6))
            ->where('type', CampusGroupUpdate::TYPE_EVENT)
            ->where('is_active', true)
            ->value('cover_path');
    }
}
