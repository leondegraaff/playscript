export type ItemKind = 'prop' | 'set' | 'clothing' | 'equipment' | 'other';

/** On every page of the inventory. */
export type InventoryHead = {
    id: number;
    name: string;
    is_manager: boolean;
    /** The production that is open, when it uses this inventory. */
    here: { slug: string; name: string } | null;
};

export type InventoryUsage = {
    /** With the production that is open. */
    here: number;
    /** Below nothing: more was chosen than there is. */
    free: number;
    others: { name: string; quantity: number; until: string | null }[];
};

export type InventoryRow = {
    id: number;
    name: string;
    kind: ItemKind;
    quantity: number;
    needs_repair: boolean;
    return_by: string | null;
    measures: string | null;
    place: string | null;
    spot: string | null;
    contact: string | null;
    is_overdue: boolean;
    is_removed: boolean;
    photo: string | null;
    usage: InventoryUsage;
};

/** Where things are, and whom to call. */
export type StoragePlace = {
    id: number;
    name: string;
    address: string | null;
    note: string | null;
    contact_name: string | null;
    contact_phone: string | null;
    contact_note: string | null;
};

export type PlaceOption = {
    id: number;
    name: string;
    spots: { id: number; name: string }[];
};

export type InventoryDetail = InventoryRow & {
    size: string | null;
    transport: string | null;
    state_note: string | null;
    lender_name: string | null;
    lender_phone: string | null;
    note: string | null;
    keywords: string[];
    photos: { id: number; url: string }[];
    where: StoragePlace | null;
    uses: {
        id: number;
        production: string;
        is_here: boolean;
        for: string | null;
        quantity: number;
        is_collected: boolean;
    }[];
    history: string[];
    can_delete: boolean;
    can_remove: boolean;
};

/** What hangs on a prop, a piece of the set or something of a look. */
export type InventoryPiece = {
    id: number;
    name: string;
    quantity: number;
    place: string | null;
    photo: string | null;
    is_collected: boolean;
    is_returned: boolean;
    /** Only for whoever may look around in the inventory. */
    url: string | null;
};
