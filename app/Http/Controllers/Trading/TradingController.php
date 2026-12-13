<?php

namespace App\Http\Controllers\Trading;

use App\Actions\Economy\GetHdvTaxRate;
use App\Actions\Trading\GetItemPriceHistory;
use App\Actions\Trading\GetTradingOverview;
use App\Actions\Trading\ListOrder;
use App\Actions\Trading\RecordPriceObservation;
use App\Actions\Trading\RecordPurchase;
use App\Actions\Trading\RelistOrder;
use App\Actions\Trading\SearchTradableItems;
use App\Actions\Trading\SellOrder;
use App\Actions\Trading\WithdrawOrder;
use App\Domain\Trading\ItemKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\Trading\ListOrderRequest;
use App\Http\Requests\Trading\ObservePriceRequest;
use App\Http\Requests\Trading\PurchaseRequest;
use App\Http\Requests\Trading\RelistOrderRequest;
use App\Models\CatalogItem;
use App\Models\MarketOrder;
use App\Models\Server;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** HTTP adapter of the trading module: authorises, calls one action, shapes the response. */
class TradingController extends Controller
{
    public function index(Request $request, GetTradingOverview $overview): Response
    {
        $serverId = $request->integer('server') ?: null;

        $data = $overview->handle($request->user(), $serverId);
        $data['stock'] = $this->withImages($data['stock']);
        $data['orders'] = $this->withImages($data['orders']);
        $data['history'] = $this->withImages($data['history']);

        return Inertia::render('trading/index', $data);
    }

    public function itemSearch(Request $request, SearchTradableItems $search): JsonResponse
    {
        $items = $search->handle((string) $request->query('q', ''), $request->query('slot') === null ? null : (string) $request->query('slot'))
            ->map(fn (CatalogItem $item) => [
                'key' => ItemKey::for($item->id, $item->name),
                'name' => $item->name,
                'catalogItemId' => $item->id,
                'category' => $item->category,
                'level' => $item->level,
                'imageUrl' => route('catalog.image', $item->id, false),
            ])->values();

        return response()->json($items);
    }

    public function purchase(PurchaseRequest $request, RecordPurchase $recordPurchase): RedirectResponse
    {
        $lot = $recordPurchase->handle($request->user(), $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name added to the stock.', ['name' => $lot->item_name])]);

        return back();
    }

    public function observe(ObservePriceRequest $request, RecordPriceObservation $recordPrice): RedirectResponse
    {
        $recordPrice->handle($request->user(), $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Price recorded.')]);

        return back();
    }

    public function list(ListOrderRequest $request, ListOrder $listOrder): RedirectResponse
    {
        $order = $listOrder->handle($request->user(), $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name listed (tax :tax K).', ['name' => $order->item_name, 'tax' => number_format($order->tax_paid, 0, ',', ' ')])]);

        return back();
    }

    public function relist(RelistOrderRequest $request, MarketOrder $order, RelistOrder $relistOrder): RedirectResponse
    {
        Gate::authorize('update', $order);

        $relistOrder->handle($request->user(), $order, $request->lotPrice());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order listed again.')]);

        return back();
    }

    public function sell(MarketOrder $order, SellOrder $sellOrder): RedirectResponse
    {
        Gate::authorize('update', $order);

        $sellOrder->handle($order);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order sold.')]);

        return back();
    }

    public function withdraw(MarketOrder $order, WithdrawOrder $withdrawOrder): RedirectResponse
    {
        Gate::authorize('update', $order);

        $withdrawOrder->handle($order);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order withdrawn, the units are back in the stock.')]);

        return back();
    }

    public function history(Request $request, string $itemKey, GetItemPriceHistory $priceHistory, GetHdvTaxRate $taxRate): Response
    {
        abort_unless(ItemKey::isValid($itemKey), 404);

        $server = Server::query()->find($request->integer('server')) ?? Server::query()->orderBy('name')->first();
        abort_if($server === null, 404);

        $days = min(730, max(7, $request->integer('days', 90)));
        $data = $priceHistory->handle($request->user(), $server->id, $itemKey, $days);

        if ($data['item'] === null) {
            $data['item'] = ['itemKey' => $itemKey, 'itemName' => $itemKey, 'catalogItemId' => ItemKey::catalogItemId($itemKey)];
        }
        $data['item']['imageUrl'] = $data['item']['catalogItemId'] ? route('catalog.image', $data['item']['catalogItemId'], false) : null;

        $data['orders'] = $this->withImages($data['orders']);
        $data['closedOrders'] = $this->withImages($data['closedOrders']);

        return Inertia::render('trading/history', [
            'server' => ['id' => $server->id, 'name' => $server->name],
            'servers' => Server::query()->orderBy('name')->get(['id', 'name'])->map(fn (Server $s) => ['id' => $s->id, 'name' => $s->name])->values()->all(),
            'taxRate' => $taxRate->handle($request->user()),
            ...$data,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function withImages(array $rows): array
    {
        return array_map(fn (array $row) => $row + [
            'imageUrl' => $row['catalogItemId'] !== null ? route('catalog.image', $row['catalogItemId'], false) : null,
        ], $rows);
    }
}
