import { Call, Thumb } from '@/components/inventory-parts';
import InventoryReturn from '@/components/inventory-return';
import Pill from '@/components/pill';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { pieces } from '@/lib/inventory';
import { dayLabel } from '@/lib/planning';
import { returned } from '@/routes/inventories/loans';
import type { InventoryLoan, InventoryRow } from '@/types';

/** Who has what, and whom to call. What is late comes first. */
export default function InventoryLoans({
    inventory,
    items,
    loans,
    onOpen,
}: {
    inventory: number;
    items: InventoryRow[];
    loans: (InventoryLoan & { item_id: number })[];
    onOpen: (item: number) => void;
}) {
    const sorted = loans.toSorted((a, b) =>
        (a.return_by ?? '9').localeCompare(b.return_by ?? '9'),
    );

    return (
        <ul className="divide-y-1 divide-soft rounded-lg border bg-surface">
            {sorted.map((loan) => {
                const item = items.find(({ id }) => id === loan.item_id);

                return (
                    item && (
                        <li
                            key={loan.id}
                            className="grid items-center gap-x-4 gap-y-2 p-3 md:grid-cols-[2fr_1.5fr_1fr_auto]"
                        >
                            <button
                                type="button"
                                onClick={() => onOpen(item.id)}
                                className="flex min-h-14 min-w-0 items-center gap-3 rounded-sm text-left font-semibold"
                            >
                                <Thumb src={item.photo} className="size-14" />
                                <span className="min-w-0 break-words">
                                    {[item.name, pieces(loan.quantity)]
                                        .filter(Boolean)
                                        .join(', ')}
                                </span>
                            </button>
                            <span className="flex min-w-0 flex-col break-words">
                                {loan.borrower_name}
                                {loan.borrower_phone && (
                                    <Call number={loan.borrower_phone} />
                                )}
                            </span>
                            <span>
                                {loan.return_by && (
                                    <Pill
                                        tone={
                                            loan.is_late
                                                ? 'negative'
                                                : 'outline'
                                        }
                                    >
                                        {t('inventory.return_before', {
                                            day: dayLabel(
                                                loan.return_by,
                                            ).toLowerCase(),
                                        })}
                                    </Pill>
                                )}
                            </span>
                            <InventoryReturn
                                name={item.name}
                                quantity={loan.quantity}
                                url={returned.url({ inventory, loan: loan.id })}
                                trigger={
                                    <Button
                                        variant="outline"
                                        className="justify-self-start"
                                        aria-label={`${t('inventory.is_back')}: ${item.name}`}
                                    >
                                        {t('inventory.is_back')}
                                    </Button>
                                }
                            />
                        </li>
                    )
                );
            })}
        </ul>
    );
}
