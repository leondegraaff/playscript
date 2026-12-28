import type { Appearance } from '@/hooks/use-appearance';

export type User = {
    id: number;
    name: string;
    email: string;
    appearance: Appearance;
    can_create_productions: boolean;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};
