<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class LimitLivewireTemporaryUploadBytes
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $uploadBytes = $this->uploadedBytes($request->allFiles());

        if ($uploadBytes === 0) {
            return $next($request);
        }

        $dailyQuotaBytes = max(0, (int) config('livewire.temporary_file_upload.quota_bytes_per_day', 536870912));

        if ($uploadBytes > $dailyQuotaBytes) {
            abort(429, __('La limite quotidienne de téléversement est atteinte. Réessayez demain.'));
        }

        $userIdentifier = $request->user()?->getAuthIdentifier();
        $actorKey = $userIdentifier !== null
            ? 'user:'.$userIdentifier
            : 'ip:'.($request->ip() ?? 'unknown');
        $quotaKey = 'livewire-temporary-upload-bytes:'.hash('sha256', $actorKey.':'.now()->toDateString());

        Cache::add($quotaKey, 0, now()->endOfDay());
        $usedBytes = Cache::increment($quotaKey, $uploadBytes);

        if (! is_int($usedBytes) && ! ctype_digit((string) $usedBytes)) {
            abort(503, __('Le contrôle du quota de téléversement est temporairement indisponible.'));
        }

        if ($usedBytes > $dailyQuotaBytes) {
            Cache::decrement($quotaKey, $uploadBytes);

            abort(429, __('La limite quotidienne de téléversement est atteinte. Réessayez demain.'));
        }

        try {
            $response = $next($request);
        } catch (\Throwable $exception) {
            Cache::decrement($quotaKey, $uploadBytes);

            throw $exception;
        }

        if ($response->getStatusCode() >= 400) {
            Cache::decrement($quotaKey, $uploadBytes);
        }

        return $response;
    }

    /**
     * @param  array<string|int, mixed>  $files
     */
    private function uploadedBytes(array $files): int
    {
        $totalBytes = 0;

        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $totalBytes += max(0, (int) $file->getSize());

                continue;
            }

            if (is_array($file)) {
                $totalBytes += $this->uploadedBytes($file);
            }
        }

        return $totalBytes;
    }
}
