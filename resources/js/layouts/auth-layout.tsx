import type { ReactNode } from 'react';
import Brand from '@/components/brand';
import LanguageSelect from '@/components/language-select';

export default function AuthLayout({
    title = '',
    children,
}: {
    title?: string;
    children: ReactNode;
}) {
    return (
        <main className="flex min-h-svh flex-col items-center justify-center gap-6 p-4">
            <Brand className="text-[26px]" />
            <div className="w-full max-w-sm rounded-lg border bg-surface p-6">
                <h1 className="mb-6 font-serif text-title-mobile font-semibold">
                    {title}
                </h1>
                {children}
            </div>
            <LanguageSelect className="w-auto" />
        </main>
    );
}
