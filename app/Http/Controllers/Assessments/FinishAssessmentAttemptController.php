<?php

namespace App\Http\Controllers\Assessments;

use App\Actions\Assessments\FinalizeAssessmentAttempt;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserAssessmentAttempt;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FinishAssessmentAttemptController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, UserAssessmentAttempt $attempt, FinalizeAssessmentAttempt $finalizer): Response
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User
                && (string) $attempt->user_id === (string) $user->getKey(),
            403,
        );

        $finalizer->handle($attempt);

        return response()->noContent();
    }
}
