import type { ReactNode } from 'react';

/** A card with a heading, as on the dashboard. */
export default function Panel({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <section className="flex flex-col gap-4 rounded-lg border bg-surface p-5">
            <h2 className="text-lg font-bold">{title}</h2>
            {children}
        </section>
    );
}
