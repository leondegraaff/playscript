export default function InputError({ message }: { message?: string }) {
    return message ? (
        <p role="alert" className="text-small text-negative-fg">
            {message}
        </p>
    ) : null;
}
