import type { ReactNode } from 'react';

export default function PageHeader({
    title,
    subtitle,
    children,
}: {
    title: string;
    subtitle?: string;
    children?: ReactNode;
}) {
    return (
        <header className="flex flex-wrap items-center justify-between gap-4">
            <div className="min-w-0">
                <h1 className="font-serif text-title-mobile font-semibold break-words md:text-title">
                    {title}
                </h1>
                {subtitle && <p className="mt-1 text-muted">{subtitle}</p>}
            </div>
            {children}
        </header>
    );
}
