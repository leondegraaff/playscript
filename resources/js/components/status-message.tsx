export default function StatusMessage({ message }: { message?: string }) {
    return message ? (
        <p role="status" className="mb-5 rounded-md bg-tint p-3">
            {message}
        </p>
    ) : null;
}
