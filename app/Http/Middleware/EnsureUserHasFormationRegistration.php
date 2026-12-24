<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasFormationRegistration
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->canAccessLearningWorkspace()) {
            return $next($request);
        }

        return redirect()
            ->route('dashboard')
            ->with('learning-access-notice', 'Inscrivez-vous à une formation pour accéder à vos cours, évaluations et notifications. Votre profil et vos paramètres de sécurité restent disponibles.');
    }
}
