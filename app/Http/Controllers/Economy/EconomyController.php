<?php

namespace App\Http\Controllers\Economy;

use App\Actions\Economy\GetEconomyOverview;
use App\Actions\Economy\GetEconomyRankings;
use App\Actions\Economy\GetEconomySettings;
use App\Domain\Production\ProfessionResolver;
use App\Http\Controllers\Controller;
use App\Models\Server;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** HTTP adapter of the global economic view and the rankings. */
class EconomyController extends Controller
{
    private const MONTHS = [6, 12, 24];

    private const DAYS = [30, 90, 365];

    public function overview(Request $request, GetEconomyOverview $overview): Response
    {
        $serverId = Server::query()->whereKey($request->integer('server'))->value('id');
        $months = in_array($request->integer('months'), self::MONTHS, true) ? $request->integer('months') : 12;

        return Inertia::render('economy/overview', [
            'filters' => ['server' => $serverId, 'months' => $months],
            'servers' => $this->servers(),
            ...$overview->handle($request->user(), $serverId, $months),
        ]);
    }

    public function rankings(
        Request $request,
        GetEconomyRankings $rankings,
        GetEconomySettings $settings,
        ProfessionResolver $professions,
    ): Response {
        $kind = $request->query('kind') === 'orders' ? 'orders' : 'recipes';
        $days = in_array($request->integer('days'), self::DAYS, true) ? $request->integer('days') : 90;
        $profession = $professions->exists((string) $request->query('profession')) ? (string) $request->query('profession') : null;

        $result = $rankings->handle($request->user(), $request->integer('server') ?: null, $profession, $days);
        $thresholds = $settings->handle($request->user())->thresholds;

        return Inertia::render('economy/rankings', [
            'filters' => ['kind' => $kind, 'server' => $result['server']?->id, 'profession' => $profession, 'days' => $days],
            'servers' => $this->servers(),
            'professions' => $professions->all(),
            'thresholds' => ['green' => $thresholds->green, 'amber' => $thresholds->amber],
            'recipes' => array_map(fn (array $row) => $row + ['imageUrl' => route('catalog.image', $row['catalogItemId'], false)], $result['recipes']),
            'incompleteCount' => $result['incompleteCount'],
            'orders' => array_map(fn (array $row) => $row + [
                'imageUrl' => $row['catalogItemId'] !== null ? route('catalog.image', $row['catalogItemId'], false) : null,
            ], $result['orders']),
        ]);
    }

    /** @return list<array{id: int, name: string}> */
    private function servers(): array
    {
        return array_values(Server::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (Server $s) => ['id' => $s->id, 'name' => $s->name])->all());
    }
}
