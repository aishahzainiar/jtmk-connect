export function CheckboxField({
    name,
    label,
    defaultChecked,
}: {
    name: string;
    label: string;
    defaultChecked?: boolean;
}) {
    return (
        <label className="flex min-h-11 items-center gap-3 text-sm font-medium sm:col-span-2">
            <input
                type="checkbox"
                name={name}
                value="1"
                defaultChecked={defaultChecked}
                className="size-4 accent-primary"
            />
            {label}
        </label>
    );
}
