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
    /** What works and nobody has. Below nothing: more was chosen than that. */
    free: number;
    others: { name: string; quantity: number; until: string | null }[];
    /** To people outside of a production. */
    lent: {
        name: string;
        quantity: number;
        until: string | null;
        is_late: boolean;
    }[];
};

export type InventoryRow = {
    id: number;
    name: string;
    kind: ItemKind;
    quantity: number;
    broken_quantity: number;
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

export type InventoryLoan = {
    id: number;
    quantity: number;
    borrower_name: string;
    borrower_phone: string | null;
    return_by: string | null;
    is_late: boolean;
};

/** In millimetres. */
export type LabelMeasures = {
    is_roll: boolean;
    width: number;
    height: number;
    page_width: number;
    page_height: number;
    columns: number;
    rows: number;
    top: number;
    left: number;
    gap_x: number;
    gap_y: number;
    shift_x: number;
    shift_y: number;
};

export type LabelFormat = LabelMeasures & {
    key: string;
    /** Nothing for the three that are always there. */
    name: string | null;
    style: 'item' | 'tag' | 'owner';
    /** How large the QR code gets. */
    code_size: number;
    is_readable: boolean;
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
    loans: InventoryLoan[];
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
