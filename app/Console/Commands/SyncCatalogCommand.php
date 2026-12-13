<?php

namespace App\Console\Commands;

use App\Actions\Catalog\SyncCatalog;
use Illuminate\Console\Command;
use Throwable;

class SyncCatalogCommand extends Command
{
    protected $signature = 'catalog:sync {--force : Refaire la synchronisation même si la version du jeu n\'a pas changé}';

    protected $description = 'Copie le catalogue des items du jeu dans la base locale';

    public function handle(SyncCatalog $sync): int
    {
        // The whole dataset (about 8 MB of JSON) is decoded in memory.
        ini_set('memory_limit', '1G');

        try {
            $result = $sync->handle((bool) $this->option('force'));
        } catch (Throwable $e) {
            $this->error('Échec de la synchronisation : '.$e->getMessage());

            return self::FAILURE;
        }

        if ($result->status === 'skipped') {
            $this->info("Catalogue déjà à jour (version {$result->game_version}), {$result->api_calls} appel à l'API.");

            return self::SUCCESS;
        }

        $this->info("Catalogue synchronisé : version {$result->game_version}, {$result->items_count} objets, {$result->sets_count} panoplies, {$result->api_calls} appels à l'API.");

        return self::SUCCESS;
    }
}
