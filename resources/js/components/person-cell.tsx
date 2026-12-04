export function PersonCell({
    name,
    note,
}: {
    name: string;
    note?: string | null;
}) {
    return (
        <>
            <span className="block font-medium">{name}</span>
            {note && (
                <span className="text-sm break-words text-muted-foreground">
                    {note}
                </span>
            )}
        </>
    );
}

const linkClass =
    'flex min-h-11 w-fit items-center break-all text-primary hover:underline md:min-h-0 md:whitespace-nowrap';

export function EmailLink({ email }: { email: string | null }) {
    return email ? (
        <a href={`mailto:${email}`} className={linkClass}>
            {email}
        </a>
    ) : (
        '–'
    );
}

export function PhoneLink({ phone }: { phone: string | null }) {
    return phone ? (
        <a href={`tel:${phone.replace(/[^+\d]/g, '')}`} className={linkClass}>
            {phone}
        </a>
    ) : (
        '–'
    );
}
