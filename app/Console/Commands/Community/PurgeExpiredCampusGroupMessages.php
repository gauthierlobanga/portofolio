<?php

namespace App\Console\Commands\Community;

use App\Models\CampusGroupMessage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

#[Signature('campus:purge-expired-private-messages')]
#[Description('Supprime les messages privés arrivés à expiration et nettoie les images à vue unique consultées.')]
class PurgeExpiredCampusGroupMessages extends Command
{
    public function handle(): int
    {
        $deletedCount = 0;
        CampusGroupMessage::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->chunkById(200, function (Collection $messages) use (&$deletedCount): void {
                foreach ($messages as $message) {
                    if (filled($message->media_path)) {
                        Storage::disk('local')->delete($message->media_path);
                    }

                    $message->delete();
                    $deletedCount++;
                }
            }, 'id');

        $cleanedViewOnceCount = 0;
        CampusGroupMessage::query()
            ->where('is_view_once', true)
            ->whereNotNull('viewed_at')
            ->where('viewed_at', '<=', now()->subMinutes(5))
            ->whereNotNull('media_path')
            ->chunkById(200, function (Collection $messages) use (&$cleanedViewOnceCount): void {
                foreach ($messages as $message) {
                    Storage::disk('local')->delete($message->media_path);
                    $message->forceFill([
                        'media_path' => null,
                        'media_mime_type' => null,
                        'media_size' => null,
                    ])->saveQuietly();
                    $cleanedViewOnceCount++;
                }
            }, 'id');

        $this->components->info("{$deletedCount} message(s) expiré(s) supprimé(s), {$cleanedViewOnceCount} média(s) éphémère(s) nettoyé(s).");

        return self::SUCCESS;
    }
}
