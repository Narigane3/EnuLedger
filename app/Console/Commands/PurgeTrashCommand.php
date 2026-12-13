<?php

namespace App\Console\Commands;

use App\Actions\Trash\PurgeTrash;
use App\Domain\Trash\TrashPolicy;
use Illuminate\Console\Command;

class PurgeTrashCommand extends Command
{
    protected $signature = 'trash:purge {--days=30 : Durée de conservation en jours}';

    protected $description = 'Supprime définitivement les personnages, ensembles et lignes supprimés depuis plus de 30 jours';

    public function handle(PurgeTrash $purge): int
    {
        $days = max(1, (int) $this->option('days') ?: TrashPolicy::RETENTION_DAYS);
        $counts = $purge->handle($days);

        $this->info("Corbeille purgée (plus de {$days} jours) : {$counts['characters']} personnage(s), {$counts['sets']} ensemble(s), {$counts['items']} ligne(s).");

        return self::SUCCESS;
    }
}
