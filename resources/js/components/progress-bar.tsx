/** How far along; the words beside it say the same. */
export default function ProgressBar({
    value,
    total,
}: {
    value: number;
    total: number;
}) {
    return (
        <div
            aria-hidden="true"
            className="h-2 flex-1 overflow-hidden rounded-sm bg-soft"
        >
            <div
                className="h-full rounded-sm bg-green-bright"
                style={{ width: `${total === 0 ? 0 : (value / total) * 100}%` }}
            />
        </div>
    );
}
