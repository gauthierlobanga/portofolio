<?php

namespace App\Services;

use App\Models\User;
use App\Support\SearchTerm;
use Illuminate\Support\Collection;

class CommunityMentionResolver
{
    /**
     * Resolve mentioned active verified users from text (`@Full Name`).
     *
     * @param  array<int, string>  $explicitUserIds
     * @return Collection<int, User>
     */
    public function resolveUsers(string $text, array $explicitUserIds = []): Collection
    {
        $matched = collect();

        if ($explicitUserIds !== []) {
            $explicitUsers = User::query()
                ->whereIn('id', $explicitUserIds)
                ->where('is_active', true)
                ->whereNotNull('email_verified_at')
                ->get();

            $matched = $matched->merge($explicitUsers);
        }

        if (preg_match_all('/(?:^|\s)@([^\s@,.;:!?()\[\]{}<>]+)/u', $text, $tokenMatches) && $tokenMatches[1] !== []) {
            $firstTokens = collect($tokenMatches[1])
                ->map(fn (string $token): string => trim($token))
                ->filter()
                ->reject(fn (string $token): bool => mb_strtolower($token) === 'all')
                ->unique()
                ->take(15);

            if ($firstTokens->isNotEmpty()) {
                $candidates = User::query()
                    ->where('is_active', true)
                    ->whereNotNull('email_verified_at')
                    ->where(function ($query) use ($firstTokens): void {
                        foreach ($firstTokens as $token) {
                            SearchTerm::orWhereLike($query, 'name', $token, prefixOnly: true, maxLength: 80);
                        }
                    })
                    ->get();

                $sortedCandidates = $candidates->sortByDesc(fn (User $u): int => mb_strlen($u->name));

                foreach ($sortedCandidates as $candidate) {
                    $escapedName = preg_quote($candidate->name, '/');
                    if (preg_match('/(?:^|\s)@'.$escapedName.'(?=$|\s|[.,;:!?)])/ui', $text) === 1) {
                        $matched->push($candidate);
                    }
                }
            }
        }

        return $matched->unique('id')->values();
    }

    /**
     * Render escaped body text with highlighted clickable @mentions and safe links.
     *
     * @param  Collection<int, User>|null  $knownUsers
     */
    public function renderHtml(string $text, ?Collection $knownUsers = null): string
    {
        $users = ($knownUsers !== null && $knownUsers->isNotEmpty())
            ? $knownUsers
            : $this->resolveUsers($text);

        $placeholders = [];
        $working = $text;

        $working = (string) preg_replace_callback(
            '/(^|\s)(@all)(?=$|\s|[.,;:!?])/iu',
            function (array $matches) use (&$placeholders): string {
                $token = '%%MENTION_'.count($placeholders).'%%';
                $placeholders[$token] = '<span class="inline-flex items-center gap-1 rounded-xs border border-sky-600/20 bg-sky-500/10 px-1.5 py-0.5 font-semibold text-sky-800 dark:border-sky-400/20 dark:bg-sky-400/10 dark:text-sky-300"><span aria-hidden="true">@</span>all <span class="font-normal">· '.e(__('Toute la communauté')).'</span></span>';

                return $matches[1].$token;
            },
            $working,
        );

        if ($users->isNotEmpty()) {
            $sorted = $users->sortByDesc(fn (User $u): int => mb_strlen($u->name));

            foreach ($sorted as $user) {
                $escapedName = preg_quote($user->name, '/');
                $working = (string) preg_replace_callback(
                    '/(^|\s)(@'.$escapedName.')(?=$|\s|[.,;:!?)])/ui',
                    function (array $matches) use ($user, &$placeholders): string {
                        $token = '%%MENTION_'.count($placeholders).'%%';
                        $label = '@'.e($user->name);

                        if ($user->public_learning_profile) {
                            $url = e(route('learners.show', $user));
                            $placeholders[$token] = '<a href="'.$url.'" wire:navigate class="inline-flex items-center rounded-xs bg-emerald-500/12 px-1.5 py-0.5 font-medium text-emerald-800 transition-colors hover:bg-emerald-500/20 hover:underline dark:bg-emerald-400/15 dark:text-emerald-300">'.$label.'</a>';
                        } else {
                            $placeholders[$token] = '<span class="inline-flex items-center rounded-xs bg-emerald-500/12 px-1.5 py-0.5 font-medium text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300">'.$label.'</span>';
                        }

                        return $matches[1].$token;
                    },
                    $working,
                );
            }
        }

        $safe = e($working);

        $safe = (string) preg_replace(
            '/(https?:\/\/[^\s<>]+?)(?=[.,!?;:)]*(?:\s|$))/i',
            '<a href="$1" target="_blank" rel="noopener noreferrer" class="font-medium text-emerald-700 underline underline-offset-2 hover:text-emerald-800 dark:text-emerald-400">$1</a>',
            $safe,
        );

        if ($placeholders !== []) {
            $safe = strtr($safe, $placeholders);
        }

        return nl2br($safe);
    }
}
