<?php

namespace App\Actions\Catalog;

use App\Jobs\DownloadCatalogImage;
use App\Models\CatalogItem;
use Illuminate\Support\Facades\Storage;

class ResolveCatalogImage
{
    /**
     * Path of the locally stored image, or null. When the image is missing, queues its download
     * (a unique job, so repeated requests do not pile up). Never calls the external API itself.
     */
    public function handle(CatalogItem $item): ?string
    {
        if ($item->image_path !== null && Storage::disk(config('catalog.images.disk'))->exists($item->image_path)) {
            return $item->image_path;
        }

        if ($item->image_url !== null) {
            DownloadCatalogImage::dispatch($item->id);
        }

        return null;
    }
}
