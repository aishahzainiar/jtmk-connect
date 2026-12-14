import { Link, router, usePage } from '@inertiajs/react';
import { LogOut, UserRound } from 'lucide-react';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useInitials } from '@/hooks/use-initials';
import { t } from '@/lib/i18n';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';

export function UserMenu() {
    const { user } = usePage().props.auth;
    const initials = useInitials();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                aria-label={t('nav.account')}
                data-test="user-menu"
                className="flex size-11 items-center justify-center rounded-full outline-none focus-visible:ring-2 focus-visible:ring-ring md:size-9"
            >
                <Avatar className="size-9">
                    <AvatarFallback className="bg-accent text-sm font-semibold text-accent-foreground">
                        {initials(user.name)}
                    </AvatarFallback>
                </Avatar>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-64">
                <DropdownMenuLabel className="font-normal">
                    <span className="block truncate font-medium">
                        {user.name}
                    </span>
                    <span className="block truncate text-xs text-muted-foreground">
                        {user.email}
                    </span>
                    {user.role && (
                        <span className="mt-1 block text-xs text-muted-foreground">
                            {t(`roles.${user.role}`)}
                        </span>
                    )}
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild className="min-h-11 md:min-h-9">
                    <Link href={edit()} className="w-full cursor-pointer">
                        <UserRound />
                        {t('nav.profile')}
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem asChild className="min-h-11 md:min-h-9">
                    <Link
                        href={logout()}
                        as="button"
                        className="w-full cursor-pointer"
                        onClick={() => router.flushAll()}
                        data-test="logout-button"
                    >
                        <LogOut />
                        {t('nav.logout')}
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
