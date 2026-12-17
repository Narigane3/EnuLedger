<?php

namespace App\Actions\Catalog;

use App\Domain\Catalog\CatalogSource;
use App\Domain\Catalog\Exceptions\CatalogRateLimited;
use App\Domain\Catalog\Exceptions\CatalogSourceUnavailable;
use App\Models\CatalogItem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DownloadCatalogImage
{
    public function __construct(private readonly CatalogSource $source) {}

    /**
     * Stores the item image locally, once. Images are always served from our own storage, never
     * from the API.
     *
     * @return bool true when a local image exists afterwards, false when the item has no image URL
     *
     * @throws CatalogRateLimited
     * @throws CatalogSourceUnavailable
     */
    public function handle(CatalogItem $item): bool
    {
        $disk = Storage::disk((string) config('catalog.images.disk'));

        if ($item->image_path !== null && $disk->exists($item->image_path)) {
            return true;
        }

        if ($item->image_url === null) {
            return false;
        }

        $bytes = $this->source->image($item->image_url);

        $extension = pathinfo((string) parse_url($item->image_url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'png';
        $directory = trim((string) config('catalog.images.directory'), '/');
        $typeSlug = Str::slug((string) $item->type?->name) ?: 'other';
        $path = "$directory/{$item->category}/$typeSlug/{$item->category}-{$item->ankama_id}.$extension";

        $disk->put($path, $bytes);
        $item->update(['image_path' => $path]);

        return true;
    }
}
