import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type Column<Row> = {
    label: string;
    cell: (row: Row) => ReactNode;
    /** Not on a phone. */
    isWide?: boolean;
    isNumber?: boolean;
};

/** A list of which every row opens; the first column is its name. */
export default function WorkTable<Row extends { id: number }>({
    label,
    name,
    columns,
    rows,
    chosenId,
    onOpen,
}: {
    label: string;
    name: (row: Row) => ReactNode;
    columns: Column<Row>[];
    rows: Row[];
    chosenId?: number;
    onOpen: (id: number) => void;
}) {
    const cell = ({ isWide, isNumber }: Column<Row>) =>
        cn(
            'px-3 py-2',
            isWide && 'max-lg:hidden',
            isNumber && 'text-right whitespace-nowrap',
        );

    return (
        <div className="min-w-0 overflow-x-auto rounded-lg border bg-surface">
            <table className="w-full text-left">
                <thead>
                    <tr className="border-b-1 border-soft text-caption text-muted">
                        <th scope="col" className="px-3 py-3 md:px-4">
                            {label}
                        </th>
                        {columns.map((column) => (
                            <th
                                key={column.label}
                                scope="col"
                                className={cn(cell(column), 'py-3')}
                            >
                                {column.label}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y-1 divide-soft">
                    {rows.map((row) => (
                        <tr
                            key={row.id}
                            className={cn(row.id === chosenId && 'bg-tint')}
                        >
                            <th scope="row" className="font-normal">
                                <button
                                    type="button"
                                    className="min-h-11 w-full px-3 py-2 text-left font-semibold break-words -outline-offset-2 hover:underline md:px-4"
                                    onClick={() => onOpen(row.id)}
                                >
                                    {name(row)}
                                </button>
                            </th>
                            {columns.map((column) => (
                                <td key={column.label} className={cell(column)}>
                                    {column.cell(row)}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
