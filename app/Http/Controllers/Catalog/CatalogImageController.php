<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\Catalog\ResolveCatalogImage;
use App\Http\Controllers\Controller;
use App\Models\CatalogItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CatalogImageController extends Controller
{
    public function __invoke(CatalogItem $catalogItem, ResolveCatalogImage $resolveImage): Response|RedirectResponse
    {
        $path = $resolveImage->handle($catalogItem);

        if ($path === null) {
            // Not downloaded yet: the download is queued, show the placeholder meanwhile.
            $placeholder = redirect()->to((string) config('catalog.images.placeholder'));
            $placeholder->headers->set('Cache-Control', 'no-store');

            return $placeholder;
        }

        $response = Storage::disk(config('catalog.images.disk'))->response($path);
        $response->headers->set('Cache-Control', 'public, max-age=604800');

        return $response;
    }
}
