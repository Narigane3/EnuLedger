<?php

namespace App\Providers;

use App\Domain\Characters\CharacterRepository;
use App\Domain\Economy\EconomyReport;
use App\Domain\Economy\LedgerSource;
use App\Domain\Economy\SettingsRepository;
use App\Domain\Purchases\PurchaseSource;
use App\Domain\Sets\EquipmentSetRepository;
use App\Domain\Sets\ItemHistory;
use App\Domain\Sets\SetItemRepository;
use App\Domain\Sets\SlotRepository;
use App\Infrastructure\Persistence\EloquentCharacterRepository;
use App\Infrastructure\Persistence\EloquentEconomyReport;
use App\Infrastructure\Persistence\EloquentEquipmentSetRepository;
use App\Infrastructure\Persistence\EloquentItemHistory;
use App\Infrastructure\Persistence\EloquentLedgerSource;
use App\Infrastructure\Persistence\EloquentPurchaseSource;
use App\Infrastructure\Persistence\EloquentSetItemRepository;
use App\Infrastructure\Persistence\EloquentSettingsRepository;
use App\Infrastructure\Persistence\EloquentSlotRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Hexagonal ports -> adapters
        $this->app->bind(CharacterRepository::class, EloquentCharacterRepository::class);
        $this->app->bind(EquipmentSetRepository::class, EloquentEquipmentSetRepository::class);
        $this->app->bind(SetItemRepository::class, EloquentSetItemRepository::class);
        $this->app->bind(SlotRepository::class, EloquentSlotRepository::class);
        $this->app->bind(ItemHistory::class, EloquentItemHistory::class);
        $this->app->bind(SettingsRepository::class, EloquentSettingsRepository::class);
        $this->app->bind(LedgerSource::class, EloquentLedgerSource::class);
        $this->app->bind(EconomyReport::class, EloquentEconomyReport::class);
        $this->app->bind(PurchaseSource::class, EloquentPurchaseSource::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
