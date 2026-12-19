<?php

namespace App\Jobs;

use App\Ai\Agents\CampusTutor;
use App\Models\PlatformAiRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessCampusAiRequest implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public string $requestId) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $request = PlatformAiRequest::query()->find($this->requestId);

        if (! $request || $request->status !== 'pending') {
            return;
        }

        try {
            $response = (new CampusTutor)->prompt(
                "Question Campus de l'apprenant:\n".$request->prompt."\n\n"
                .'Sources disponibles: contenus et ressources associés au compte Campus de la plateforme GauDev.',
            );

            $request->forceFill([
                'response' => (string) $response->text,
                'citations' => [],
                'status' => 'human_review',
                'reviewed_at' => null,
            ])->save();
        } catch (Throwable $exception) {
            report($exception);
            $request->forceFill([
                'status' => 'failed',
                'response' => __('La réponse assistée n’a pas pu être générée. Elle reste disponible pour vérification humaine.'),
            ])->save();
        }
    }
}
