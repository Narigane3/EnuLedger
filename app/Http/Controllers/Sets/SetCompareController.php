<?php

namespace App\Http\Controllers\Sets;

use App\Actions\Stats\CompareSets;
use App\Domain\Stats\StatsView;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Side-by-side comparison of 2 to 4 of the user's sets. */
class SetCompareController extends Controller
{
    public function __invoke(Request $request, CompareSets $compareSets): Response|RedirectResponse
    {
        $ids = array_values(array_filter(
            array_map('intval', (array) $request->query('ids', [])),
            fn (int $id) => $id > 0,
        ));
        $view = StatsView::tryFrom((string) $request->query('view')) ?? StatsView::Planned;

        $comparison = $compareSets->handle($request->user(), $ids, $view);

        if ($comparison === null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Select 2 to 4 of your sets to compare them.')]);

            return to_route('characters.index');
        }

        return Inertia::render('sets/compare', $comparison);
    }
}
