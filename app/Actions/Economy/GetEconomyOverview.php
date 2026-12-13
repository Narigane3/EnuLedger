<?php

namespace App\Actions\Economy;

use App\Actions\Characters\ListCharacters;
use App\Domain\Economy\EconomyReport;
use App\Domain\Economy\MonthlyEconomy;
use App\Domain\Economy\SettingsRepository;
use App\Models\Character;
use App\Models\User;

class GetEconomyOverview
{
    public function __construct(
        private readonly EconomyReport $report,
        private readonly ComputeAccountLedger $accountLedger,
        private readonly ListCharacters $characters,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * The global economic view: stuff, trading and production month by month (CDC §5.13).
     * The server filter limits trading and production to that server and stuff to the characters playing on it.
     *
     * @return array{months: list<array<string, int|string>>, totals: array<string, int>, byCharacter: array<int, array{id: int, name: string, stuffNet: int}>, taxRate: float}
     */
    public function handle(User $user, ?int $serverId, int $monthsCount): array
    {
        $months = MonthlyEconomy::lastMonths(now(), $monthsCount);
        $since = now()->startOfMonth()->subMonths($monthsCount - 1);

        $rows = MonthlyEconomy::build(
            $months,
            $this->report->stuffEntries($user->id, $serverId, $since),
            $this->report->closedOrders($user->id, $serverId, $since),
            $this->report->craftedBatches($user->id, $serverId, $since),
        );

        $ledger = $this->accountLedger->handle($user);
        $byCharacter = $this->characters->handle($user)
            ->when($serverId, fn ($characters) => $characters->where('server_id', $serverId))
            ->map(fn (Character $character) => [
                'id' => $character->id,
                'name' => $character->name,
                'stuffNet' => isset($ledger['characters'][$character->id]) ? $ledger['characters'][$character->id]->netCost() : 0,
            ])
            ->values()
            ->all();

        $stuffNet = array_sum(array_column($rows, 'stuffNet'));
        $tradingNet = array_sum(array_column($rows, 'tradingNet'));

        return [
            'months' => $rows,
            'totals' => [
                'stuffNet' => $stuffNet,
                'tradingNet' => $tradingNet,
                'productionCost' => array_sum(array_column($rows, 'productionCost')),
                'total' => $tradingNet - $stuffNet,
            ],
            'byCharacter' => $byCharacter,
            'taxRate' => $this->settings->hdvTaxRate($user->id),
        ];
    }
}
