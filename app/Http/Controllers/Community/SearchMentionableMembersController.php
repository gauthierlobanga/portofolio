<?php

namespace App\Http\Controllers\Community;

use App\Models\CampusGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchMentionableMembersController
{
    public function __invoke(Request $request): JsonResponse
    {
        $viewer = $request->user();
        abort_unless($viewer instanceof User && $viewer->is_active && $viewer->hasVerifiedEmail(), 403);

        $query = trim((string) $request->string('q'));
        $group = null;

        if (filled($request->query('group_id'))) {
            $group = CampusGroup::query()->findOrFail((string) $request->query('group_id'));
            abort_unless(
                $group->canBeViewedBy($viewer) && ($group->canManage($viewer) || $group->hasActiveMember($viewer)),
                404,
            );
        }

        $members = User::query()
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->with(['media', 'roles:id,name'])
            ->when($group, fn (Builder $builder): Builder => $builder->where(function (Builder $query) use ($group): void {
                $query->whereKey($group->created_by)
                    ->orWhereHas('campusGroups', fn (Builder $groups): Builder => $groups
                        ->whereKey($group->getKey())
                        ->where('campus_group_members.status', 'active'));
            }))
            ->when($query !== '', static function ($builder) use ($query): void {
                $like = '%'.$query.'%';
                $builder->where(static function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('professional_title', 'like', $like);
                });
            })
            ->orderByRaw('CASE WHEN id = ? THEN 1 ELSE 0 END', [(string) $request->user()?->getKey()])
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(static fn (User $member): array => [
                'id' => (string) $member->getKey(),
                'name' => $member->name,
                'title' => filled($member->professional_title) ? $member->professional_title : __('Membre GauDev'),
                'avatar' => $member->hasMedia('avatar') ? $member->getFirstMediaUrl('avatar', 'thumb') : null,
                'initials' => $member->initials(),
                'is_trainer' => $member->canAccessTrainerDashboard(),
                'profile_url' => $member->public_learning_profile ? route('learners.show', $member) : null,
            ])
            ->values();

        return response()->json([
            'members' => $members,
        ]);
    }
}
