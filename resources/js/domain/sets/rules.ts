/** Mirrors the server-side validation (UpdateSetItemRequest, EquipmentSetRequest). */
export const SET_NAME_MAX_LENGTH = 80;
export const ITEM_NAME_MAX_LENGTH = 120;
export const MAX_KAMAS = 9_999_999_999;
/** Slots whose lines are part of every stuff and cannot be removed (mirrors RemoveSetItem::FIXED_SLOTS). */
export const FIXED_SLOT_SLUGS = [
    'hat',
    'cloak',
    'amulet',
    'ring',
    'belt',
    'boots',
    'shield',
] as const;
export const PRIORITIES = [1, 2, 3] as const;
