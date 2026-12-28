export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
    /** Where to take it back. */
    undo?: string;
};
