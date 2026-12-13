<?php

namespace App\Console\Commands;

use App\Actions\Catalog\PrefetchCatalogImages;
use Illuminate\Console\Command;

class CatalogImagesCommand extends Command
{
    protected $signature = 'catalog:images
        {--category= : equipment ou resource}
        {--set= : Identifiant Ankama d\'une panoplie}
        {--min-level= : Niveau minimum}
        {--max-level= : Niveau maximum}
        {--limit= : Nombre maximum d\'images à télécharger}';

    protected $description = 'Télécharge en local les images du catalogue (respecte le limiteur de débit, reprend où il s\'est arrêté)';

    public function handle(PrefetchCatalogImages $prefetch): int
    {
        $int = fn (string $option): ?int => $this->option($option) === null ? null : (int) $this->option($option);

        $result = $prefetch->handle([
            'category' => $this->option('category'),
            'set' => $int('set'),
            'min_level' => $int('min-level'),
            'max_level' => $int('max-level'),
            'limit' => $int('limit'),
        ], function (): void {
            $this->output->write('.');
        });

        $this->newLine();
        $this->info("{$result['downloaded']} image(s) téléchargée(s), {$result['failed']} en échec, {$result['remaining']} restante(s).");

        if ($result['stopped'] !== null) {
            $this->warn("Arrêt : {$result['stopped']}. Relance la commande plus tard pour continuer.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
