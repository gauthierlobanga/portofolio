<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\CommunityModerationAlert;
use App\Models\CommunityModerationRule;
use App\Models\CommunityPost;
use App\Models\User;
use App\Notifications\CommunityModerationAlertSubmitted;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class CommunityContentModerator
{
    public function inspect(Model $content): void
    {
        $contentScope = $this->contentScope($content);

        if ($contentScope === null) {
            return;
        }

        $text = $this->contentText($content);

        if (trim($text) === '') {
            return;
        }

        $rules = CommunityModerationRule::query()
            ->active()
            ->where(fn (Builder $query): Builder => $query
                ->where('applies_to', CommunityModerationRule::SCOPE_ALL)
                ->orWhere('applies_to', $contentScope))
            ->get();

        foreach ($rules as $rule) {
            $matchedTerm = $this->matchedTerm($rule, $text);

            if ($matchedTerm === null) {
                continue;
            }

            $this->recordAlert($rule, $content, $matchedTerm);
        }
    }

    private function contentScope(Model $content): ?string
    {
        if ($content instanceof CommunityPost) {
            return CommunityModerationRule::SCOPE_POSTS;
        }

        if ($content instanceof Comment
            && $content->commentable_type === (new CommunityPost)->getMorphClass()) {
            return CommunityModerationRule::SCOPE_COMMENTS;
        }

        return null;
    }

    private function contentText(Model $content): string
    {
        if ($content instanceof CommunityPost) {
            return trim($content->title."\n".$content->body);
        }

        return $content instanceof Comment ? $content->content : '';
    }

    private function matchedTerm(CommunityModerationRule $rule, string $text): ?string
    {
        return match ($rule->trigger_type) {
            CommunityModerationRule::TYPE_PHRASES => $this->matchedPhrase($rule, $text),
            CommunityModerationRule::TYPE_EXCESSIVE_LINKS => $this->matchedLinkCount($rule, $text),
            CommunityModerationRule::TYPE_PERSONAL_DATA => $this->matchedPersonalData($rule, $text),
            default => null,
        };
    }

    private function matchedPhrase(CommunityModerationRule $rule, string $text): ?string
    {
        $normalizedText = $this->normalize($text);

        foreach ($rule->trigger_terms ?? [] as $term) {
            if (! is_string($term) || trim($term) === '') {
                continue;
            }

            $normalizedTerm = $this->normalize($term);

            if ($normalizedTerm !== '' && str_contains(' '.$normalizedText.' ', ' '.$normalizedTerm.' ')) {
                return Str::limit(trim($term), 180, '');
            }
        }

        return null;
    }

    private function matchedLinkCount(CommunityModerationRule $rule, string $text): ?string
    {
        preg_match_all('~https?://[^\s<>]+~iu', $text, $matches);
        $linkCount = count($matches[0] ?? []);

        return $linkCount >= max(1, $rule->threshold)
            ? __(':count liens détectés', ['count' => $linkCount])
            : null;
    }

    private function matchedPersonalData(CommunityModerationRule $rule, string $text): ?string
    {
        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/iu', $text) === 1) {
            return __('Adresse e-mail');
        }

        if (preg_match('/(?<!\d)(?:\+?\d[\s().-]*){9,15}(?!\d)/u', $text) === 1) {
            return __('Numéro de téléphone');
        }

        return null;
    }

    private function normalize(string $text): string
    {
        $normalized = Str::ascii(Str::lower(strip_tags($text)));

        return trim((string) preg_replace('/[^a-z0-9]+/u', ' ', $normalized));
    }

    private function recordAlert(CommunityModerationRule $rule, Model $content, string $matchedTerm): void
    {
        $alert = CommunityModerationAlert::query()->firstOrNew([
            'community_moderation_rule_id' => $rule->getKey(),
            'content_type' => $content->getMorphClass(),
            'content_id' => $content->getKey(),
        ]);

        $needsNotification = ! $alert->exists || $alert->status !== CommunityModerationAlert::STATUS_PENDING;

        $alert->fill([
            'author_id' => $content->getAttribute('user_id'),
            'matched_term' => $matchedTerm,
            'status' => CommunityModerationAlert::STATUS_PENDING,
            'moderated_by' => null,
            'moderated_at' => null,
            'resolution_note' => null,
        ])->save();

        if ($needsNotification) {
            User::query()
                ->where('is_active', true)
                ->whereNotNull('email_verified_at')
                ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', ['super_admin', 'admin', 'Manager', 'trainer', 'formateur']))
                ->orderBy('id')
                ->chunkById(250, function (EloquentCollection $moderators) use ($alert): void {
                    Notification::send($moderators, new CommunityModerationAlertSubmitted($alert));
                });
        }
    }
}
