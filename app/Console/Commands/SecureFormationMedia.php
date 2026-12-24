<?php

namespace App\Console\Commands;

use App\Models\Formation;
use App\Models\Media;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SecureFormationMedia extends Command
{
    protected $signature = 'formations:secure-media {--apply : Move public formation videos and documents to private storage}';

    protected $description = 'Move existing formation videos and documents from public disks to private storage';

    public function handle(): int
    {
        $mediaQuery = Media::query()
            ->where('model_type', (new Formation)->getMorphClass())
            ->whereIn('collection_name', ['videos', 'documents'])
            ->where('disk', '!=', 'local')
            ->orderBy('id');

        $pendingCount = (clone $mediaQuery)->count();

        if ($pendingCount === 0) {
            $this->info('Aucun média de formation à déplacer.');

            return self::SUCCESS;
        }

        if (! $this->option('apply')) {
            $this->warn("Prévisualisation : {$pendingCount} média(s) seront déplacés vers le disque privé local.");
            $this->line('Relancez avec --apply pour effectuer le déplacement.');

            return self::SUCCESS;
        }

        $migratedCount = 0;
        $failureCount = 0;

        $mediaQuery
            ->with('model')
            ->chunkById(50, function (Collection $mediaItems) use (&$migratedCount, &$failureCount): void {
                foreach ($mediaItems as $media) {
                    $formation = $media->model;

                    if (! $formation instanceof Formation) {
                        $this->error("Le média {$media->getKey()} n'est pas associé à une formation.");
                        $failureCount++;

                        continue;
                    }

                    try {
                        $sourceDisk = Storage::disk($media->disk);

                        if (! $sourceDisk->exists($media->getPathRelativeToRoot())) {
                            $this->error("Le fichier du média {$media->getKey()} est introuvable.");
                            $failureCount++;

                            continue;
                        }

                        $media->move($formation, $media->collection_name, 'local', $media->file_name);
                        $migratedCount++;
                    } catch (Throwable $exception) {
                        report($exception);
                        $this->error("Le média {$media->getKey()} n'a pas pu être déplacé.");
                        $failureCount++;
                    }
                }
            });

        $this->info("{$migratedCount} média(s) déplacé(s) vers le disque privé.");

        if ($failureCount > 0) {
            $this->error("{$failureCount} média(s) nécessitent une vérification manuelle.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
