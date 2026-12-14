import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';

/** The photo, or the initials when there is none. The name is always written beside it. */
export function StaffAvatar({
    name,
    photo,
    className,
}: {
    name: string;
    photo: string | null;
    className?: string;
}) {
    const initials = useInitials();

    return (
        <Avatar className={cn('size-10', className)} aria-hidden="true">
            {photo && (
                <AvatarImage src={photo} alt="" className="object-cover" />
            )}
            <AvatarFallback className="bg-accent text-sm font-semibold text-accent-foreground">
                {initials(name)}
            </AvatarFallback>
        </Avatar>
    );
}
