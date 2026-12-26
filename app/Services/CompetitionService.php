<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\AnnouncementRegistration;
use App\Models\PaymentCoupon;
use App\Models\User;
use App\Notifications\CompetitionResultsPublished;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CompetitionService
{
    /** @return list<array{label: string, max_points: int}> */
    public function defaultRubric(): array
    {
        return [
            ['label' => 'Exactitude fonctionnelle', 'max_points' => 40],
            ['label' => 'Qualité du code', 'max_points' => 30],
            ['label' => 'Efficacité', 'max_points' => 15],
            ['label' => "Clarté de l'explication", 'max_points' => 15],
        ];
    }

    public function pseudonym(): string
    {
        return 'Candidat '.Str::upper(Str::random(6));
    }

    public function similarityPercent(Announcement $announcement, string $source): float
    {
        $sourceTokens = $this->tokens($source);

        if ($sourceTokens === []) {
            return 0.0;
        }

        $highestSimilarity = 0.0;
        $otherSources = $announcement->registrations()
            ->whereNotNull('competition_submission_source')
            ->where('competition_submission_source', '!=', '')
            ->latest('competition_submission_submitted_at')
            ->limit(100)
            ->pluck('competition_submission_source');

        foreach ($otherSources as $otherSource) {
            $otherTokens = $this->tokens((string) $otherSource);

            if ($otherTokens === []) {
                continue;
            }

            $intersection = count(array_intersect_key($sourceTokens, $otherTokens));
            $union = count($sourceTokens) + count($otherTokens) - $intersection;
            $highestSimilarity = max($highestSimilarity, $union > 0 ? $intersection / $union * 100 : 0.0);
        }

        return round($highestSimilarity, 2);
    }

    /** @param array<int|string, mixed> $scores */
    public function totalScore(Announcement $announcement, array $scores): float
    {
        $rubric = $announcement->competition_rubric ?: $this->defaultRubric();
        $totalMaximum = array_sum(array_map(fn (array $criterion): int => (int) ($criterion['max_points'] ?? 0), $rubric));

        if ($totalMaximum !== 100 || count($scores) !== count($rubric)) {
            throw ValidationException::withMessages([
                'scores' => __('Le barème doit comporter des critères dont le total est de 100 points.'),
            ]);
        }

        $total = 0.0;

        foreach ($rubric as $index => $criterion) {
            $maximum = (int) ($criterion['max_points'] ?? 0);
            $score = filter_var($scores[$index] ?? null, FILTER_VALIDATE_INT);

            if ($score === false || $score < 0 || $score > $maximum) {
                throw ValidationException::withMessages([
                    'scores.'.$index => __('La note doit être comprise entre 0 et :maximum.', ['maximum' => $maximum]),
                ]);
            }

            $total += $score;
        }

        return round($total, 2);
    }

    public function publishResults(Announcement $announcement): void
    {
        DB::transaction(function () use ($announcement): void {
            $lockedAnnouncement = Announcement::query()->whereKey($announcement->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedAnnouncement->competition_results_published_at === null, 409, __('Les résultats sont déjà publiés.'));
            $submissions = $lockedAnnouncement->registrations()
                ->whereNotNull('competition_submission_submitted_at')
                ->orderByDesc('competition_score')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->get();

            if ($submissions->isEmpty() || $submissions->contains(fn (AnnouncementRegistration $registration): bool => $registration->competition_correction_status !== 'corrected' || $registration->competition_score === null)) {
                throw ValidationException::withMessages([
                    'publication' => __('Corrigez toutes les copies avant de publier les résultats.'),
                ]);
            }

            $rank = 0;
            $previousScore = null;

            foreach ($submissions as $index => $submission) {
                $score = (float) $submission->competition_score;

                if ($previousScore !== null && $score !== $previousScore) {
                    $rank = $index + 1;
                } elseif ($previousScore === null) {
                    $rank = 1;
                }

                $submission->forceFill(['competition_rank' => $rank])->save();

                $finalistPlaces = max(
                    (int) $lockedAnnouncement->competition_max_laureates,
                    (int) $lockedAnnouncement->competition_finalist_places,
                );
                $discountPercent = (int) $lockedAnnouncement->competition_finalist_discount_percent;

                if (
                    $discountPercent > 0
                    && $rank > (int) $lockedAnnouncement->competition_max_laureates
                    && $rank <= $finalistPlaces
                    && $submission->user_id !== null
                    && $submission->competition_reward_coupon_id === null
                ) {
                    $coupon = PaymentCoupon::query()->create([
                        'code' => 'CMP-'.Str::upper(Str::random(8)),
                        'name' => __('Réduction finaliste · :title', ['title' => $lockedAnnouncement->title]),
                        'discount_type' => PaymentCoupon::TYPE_PERCENT,
                        'discount_value' => $discountPercent,
                        'applies_to' => PaymentCoupon::TARGET_FORMATION,
                        'max_uses' => 1,
                        'used_count' => 0,
                        'user_id' => $submission->user_id,
                        'starts_at' => now(),
                        'expires_at' => now()->addDays(90),
                        'is_active' => true,
                    ]);

                    $submission->forceFill(['competition_reward_coupon_id' => $coupon->getKey()])->save();
                }

                $previousScore = $score;
            }

            $lockedAnnouncement->forceFill([
                'competition_results_published_at' => now(),
                'competition_reward_claim_deadline' => now()->addDays(30),
            ])->save();

            $participantIds = $submissions->pluck('user_id')->filter()->unique()->values()->all();

            DB::afterCommit(static function () use ($lockedAnnouncement, $participantIds): void {
                if ($participantIds === []) {
                    return;
                }

                $participants = User::query()
                    ->whereIn('id', $participantIds)
                    ->where('is_active', true)
                    ->get();

                Notification::send($participants, new CompetitionResultsPublished($lockedAnnouncement));
            });
        });
    }

    /** @return array<string, true> */
    private function tokens(string $source): array
    {
        preg_match_all('/[\p{L}\p{N}_]{3,}/u', mb_strtolower($source), $matches);

        return array_fill_keys(array_unique($matches[0] ?? []), true);
    }
}
