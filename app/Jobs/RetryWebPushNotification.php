<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\PusherBeamsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class RetryWebPushNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @param array<string, mixed> $metadata */
    public function __construct(
        public string $userId,
        public string $title,
        public string $body,
        public ?string $url,
        public array $metadata,
    ) {}

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [60, 300, 900, 1800];
    }

    public function handle(PusherBeamsService $beams): void
    {
        $user = User::query()->where('is_active', true)->find($this->userId);

        if ($user && $beams->isConfigured()) {
            $beams->publishToUser($user, $this->title, $this->body, $this->url, $this->metadata);
        }
    }
}
