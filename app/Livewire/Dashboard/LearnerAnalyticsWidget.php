<?php

namespace App\Livewire\Dashboard;

use App\Models\User;
use App\Models\UserAssessmentAttempt;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class LearnerAnalyticsWidget extends Component
{
    public function render(): View
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return view('livewire.dashboard.learner-analytics-widget', [
                'averageScore' => 0,
                'typeDistribution' => collect(),
            ]);
        }

        $analytics = Cache::remember(
            UserAssessmentAttempt::LEARNER_ANALYTICS_CACHE_PREFIX.$user->getKey(),
            now()->addMinutes(5),
            function () use ($user): array {
                $stats = DB::table('user_assessment_attempts as attempts')
                    ->join('assessments', 'assessments.id', '=', 'attempts.assessment_id')
                    ->where('attempts.user_id', $user->getKey())
                    ->where('attempts.status', 'graded')
                    ->selectRaw('COALESCE(AVG(COALESCE(attempts.score, 0)), 0) as average_score')
                    ->selectRaw("COALESCE(SUM(CASE WHEN assessments.type = 'tp' THEN 1 ELSE 0 END), 0) as tp_count")
                    ->selectRaw("COALESCE(SUM(CASE WHEN assessments.type = 'td' THEN 1 ELSE 0 END), 0) as td_count")
                    ->selectRaw("COALESCE(SUM(CASE WHEN assessments.type = 'exam' THEN 1 ELSE 0 END), 0) as exam_count")
                    ->selectRaw("COALESCE(SUM(CASE WHEN assessments.type = 'quiz' THEN 1 ELSE 0 END), 0) as quiz_count")
                    ->selectRaw("COALESCE(SUM(CASE WHEN assessments.type = 'admission' THEN 1 ELSE 0 END), 0) as admission_count")
                    ->first();

                return [
                    'average_score' => (float) ($stats->average_score ?? 0),
                    'type_distribution' => [
                        'tp' => (int) ($stats->tp_count ?? 0),
                        'td' => (int) ($stats->td_count ?? 0),
                        'exam' => (int) ($stats->exam_count ?? 0),
                        'quiz' => (int) ($stats->quiz_count ?? 0),
                        'admission' => (int) ($stats->admission_count ?? 0),
                    ],
                ];
            },
        );

        return view('livewire.dashboard.learner-analytics-widget', [
            'averageScore' => round($analytics['average_score'], 2),
            'typeDistribution' => collect($analytics['type_distribution']),
        ]);
    }
}
