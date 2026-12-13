import type { Paginated } from '@/domain/catalog';
import type { Verdict as ProfitVerdict } from '@/domain/profitability';

export type Reference = { id: number; name: string };

export type PlanStatus = 'planned' | 'crafted';
export type PriceSource = 'last' | 'avg' | 'stock' | 'manual';
export type SupplyMode = 'buy' | 'harvest' | 'mixed';
export type ExpectedPriceSource = 'manual' | 'observation';
export type Verdict = 'craft' | 'buy' | 'unknown';

export type Profession = { key: string; name: string; recipesCount: number };

export type PlanSummary = {
    id: number;
    name: string;
    catalogItemId: number;
    imageUrl: string;
    serverName: string;
    quantity: number;
    unitCost: number | null;
    incomplete: boolean;
    expectedUnitPrice: number | null;
    status: PlanStatus;
    updatedAt: string;
    /** Traffic light of the margin: 'unknown' while the expected price or a cost is missing. */
    verdict?: ProfitVerdict;
};

export type RecipeItem = {
    id: number;
    name: string;
    level: number;
    type: string;
    profession: string | null;
    imageUrl: string;
    ingredientsCount: number;
};

export type RecipeFilters = {
    profession: string | null;
    q: string | null;
    level_min: number | null;
    level_max: number | null;
};

export type RecipePage = Paginated<RecipeItem>;

export type PlanItem = {
    id: number;
    name: string;
    level: number;
    imageUrl: string;
    profession: string | null;
};

export type Plan = {
    id: number;
    status: PlanStatus;
    serverId: number;
    serverName: string;
    quantity: number;
    toolCost: number | null;
    travelCost: number | null;
    minutes: number | null;
    expectedUnitPrice: number | null;
    valueHarvested: boolean;
    notes: string | null;
    item: PlanItem;
};

export type PlanLine = {
    id: number;
    ingredientName: string;
    ingredientCatalogItemId: number | null;
    imageUrl: string | null;
    subtype: string;
    quantityPerUnit: number;
    totalQuantity: number;
    priceSource: PriceSource;
    supplyMode: SupplyMode;
    harvestedShare: number | null;
    manualUnitPrice: number | null;
    craftIntermediate: boolean;
    hasRecipe: boolean;
    unitPrice: number | null;
    priceMissing: boolean;
    lineCostPerUnit: number | null;
    stockQuantity: number;
    toBuy: number;
    toBuyCost: number | null;
    /** Date of the price observation the unit price relies on (null for manual or stock prices). */
    observedAt?: string | null;
    /** The observation is older than the user's threshold. */
    priceStale?: boolean;
};

export type PlanCost = {
    materialsPerUnit: number | null;
    annexPerUnit: number;
    unitCost: number | null;
    totalCost: number | null;
    incomplete: boolean;
    missingCount: number;
    toBuyCost: number | null;
    expectedUnitPrice: number | null;
    expectedPriceSource: ExpectedPriceSource | null;
};

export type PlanField =
    | 'quantity'
    | 'server_id'
    | 'tool_cost'
    | 'travel_cost'
    | 'minutes'
    | 'expected_unit_price'
    | 'value_harvested'
    | 'notes';

export type PlanLineField =
    | 'price_source'
    | 'supply_mode'
    | 'harvested_share'
    | 'manual_unit_price'
    | 'craft_intermediate';

export type CompareItem = {
    id: number;
    name: string;
    level: number;
    imageUrl: string;
    hasRecipe: boolean;
};

export type CraftSide = {
    unitCost: number | null;
    incomplete: boolean;
    missingCount: number;
};

export type BuySide = {
    lastUnitPrice: number | null;
    avgUnitPrice: number | null;
    observedAt: string | null;
};
