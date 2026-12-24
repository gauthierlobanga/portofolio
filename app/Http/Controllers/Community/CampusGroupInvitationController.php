<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\CampusGroup;
use App\Models\CampusGroupInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class CampusGroupInvitationController extends Controller
{
    public function show(Request $request, string $token): View|RedirectResponse
    {
        $invitation = CampusGroupInvitation::query()
            ->with(['group.creator'])
            ->where('token_hash', hash('sha256', $token))
            ->firstOrFail();

        abort_unless($invitation->isUsable() && $invitation->group?->is_active, 410, __('Ce lien d’invitation a expiré ou a été désactivé.'));

        if ($invitation->invited_user_id !== null) {
            if (! $request->user()) {
                $request->session()->put('url.intended', $request->fullUrl());

                return redirect()->route('login');
            }

            abort_unless((string) $invitation->invited_user_id === (string) $request->user()->getKey(), 403);
        }

        if (! $request->user()) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        $acceptUrl = URL::temporarySignedRoute(
            'campus.group-invitations.accept',
            $invitation->expires_at,
            ['token' => $token],
        );

        return view('pages.campus-group-invitation', [
            'invitation' => $invitation,
            'group' => $invitation->group,
            'acceptUrl' => $acceptUrl,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active && $user->hasVerifiedEmail(), 403);
        abort_unless($user->isCampusVerified(), 403, __('Vérifiez votre profil Campus avant de rejoindre ce groupe.'));

        $groupId = DB::transaction(function () use ($token, $user): string {
            $invitation = CampusGroupInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($invitation->isUsable(), 410, __('Ce lien d’invitation a expiré ou a été utilisé.'));
            abort_unless(
                $invitation->invited_user_id === null
                    || (string) $invitation->invited_user_id === (string) $user->getKey(),
                403,
                __('Cette invitation est destinée à un autre compte.'),
            );

            $group = CampusGroup::query()->lockForUpdate()->findOrFail($invitation->campus_group_id);
            abort_unless($group->is_active, 410, __('Les nouvelles adhésions à ce groupe sont suspendues.'));
            $invitation->increment('uses_count');

            $existingMembership = $group->members()->whereKey($user->getKey())->first();
            if ($existingMembership && $existingMembership->pivot->status === 'active') {
                return (string) $group->getKey();
            }

            if ($existingMembership) {
                $group->members()->updateExistingPivot($user->getKey(), [
                    'status' => 'active',
                    'joined_at' => now(),
                ]);
            } else {
                $group->members()->attach($user->getKey(), [
                    'status' => 'active',
                    'joined_at' => now(),
                ]);
            }

            return (string) $group->getKey();
        });

        return redirect()->route('dashboard.community.groups.show', ['group' => $groupId]);
    }
}
