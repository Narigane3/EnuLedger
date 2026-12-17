export type ItemStatus = 'to_buy' | 'bought' | 'equipped' | 'for_sale' | 'sold';

export type EquipmentSet = {
    id: number;
    characterId: number;
    name: string;
    notes: string | null;
};

export type SlotInfo = {
    id: number;
    name: string;
    slug: string;
    group: string;
    max: number;
    free: number;
};

export type SetItem = {
    id: number;
    slot: Pick<SlotInfo, 'id' | 'name' | 'slug' | 'group'>;
    position: number;
    catalogItemId: number | null;
    catalogLevel: number | null;
    imageUrl: string | null;
    name: string | null;
    status: ItemStatus;
    estimatedPrice: number | null;
    priority: number | null;
    purchasePrice: number | null;
    salePrice: number | null;
    taxRate: number | null;
    taxPaid: number;
    /** salePrice - taxPaid: theoretical while for sale, realized once sold. */
    netResale: number | null;
    purchasedAt: string | null;
    listedAt: string | null;
    soldAt: string | null;
    notes: string | null;
};

export type ItemEventType =
    | 'created'
    | 'status_changed'
    | 'price_changed'
    | 'listed'
    | 'relisted'
    | 'sold'
    | 'withdrawn'
    | 'transferred'
    | 'cleared';

export type ItemEventMeta = {
    name?: string;
    field?: string;
    from?: number | null;
    to?: number | null;
    from_character?: string;
    to_character?: string;
    from_set?: string;
    to_set?: string;
    tax?: number;
    tax_rate?: number;
    net?: number;
};

export type ItemEvent = {
    id: number;
    type: ItemEventType;
    from: ItemStatus | null;
    to: ItemStatus | null;
    amount: number | null;
    meta: ItemEventMeta | null;
    note: string | null;
    occurredAt: string;
};

/** Editable fields of a line, as sent to PATCH items/{setItem}. */
export type SetItemField =
    | 'name'
    | 'status'
    | 'estimated_price'
    | 'purchase_price'
    | 'sale_price'
    | 'priority';

export type SlotGroup = {
    slot: SetItem['slot'];
    items: SetItem[];
};

/** A set an item can be transferred to (same user, same server). */
export type TransferTarget = {
    id: number;
    name: string;
    characterId: number;
    characterName: string;
};

export type TransferTargetGroup = {
    characterId: number;
    characterName: string;
    targets: TransferTarget[];
};
