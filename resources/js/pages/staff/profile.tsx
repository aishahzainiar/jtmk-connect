import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    Briefcase,
    Building2,
    ClipboardList,
    Globe,
    GraduationCap,
    Landmark,
    Lightbulb,
    Mail,
    Phone,
    Sparkles,
    type LucideIcon,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { EmailLink, PhoneLink } from '@/components/person-cell';
import {
    EditProfileDialog,
    taskLists,
    type Profile,
    type ProfileOptions,
} from '@/components/staff/edit-profile-dialog';
import { artOf, Circuit } from '@/components/staff/expertise-art';
import { StaffAvatar } from '@/components/staff/staff-avatar';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { experts } from '@/routes/staff';

type Props = {
    person: {
        id: number;
        name: string;
        designation: string;
        position: string | null;
        unit: string;
        email: string | null;
        official_email: string | null;
        phone: string | null;
        photo: string | null;
        areas: string[];
    };
    profile: Profile;
    /** Null for people who cannot change this profile. */
    options: ProfileOptions | null;
};

const icons: Record<(typeof taskLists)[number], LucideIcon> = {
    main_tasks: Briefcase,
    jtmk_tasks: Building2,
    psis_tasks: Landmark,
    external_tasks: Globe,
    other_tasks: ClipboardList,
};

const linesOf = (text: string | null) =>
    (text ?? '')
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean);

function Panel({
    title,
    icon: Icon,
    children,
}: {
    title: string;
    icon: LucideIcon;
    children: ReactNode;
}) {
    return (
        <section className="min-w-0 space-y-3 rounded-lg border bg-card p-5">
            <h2 className="flex items-center gap-2.5 font-semibold text-navy">
                <Icon
                    className="size-5 shrink-0 text-primary"
                    aria-hidden="true"
                />
                {title}
            </h2>
            {children}
        </section>
    );
}

function Nothing() {
    return (
        <p className="text-sm text-muted-foreground">
            {t('staff_profile.empty')}
        </p>
    );
}

function Lines({ text }: { text: string | null }) {
    const lines = linesOf(text);

    return lines.length === 0 ? (
        <Nothing />
    ) : (
        <ul className="list-disc space-y-1.5 pl-5 text-sm leading-relaxed break-words marker:text-primary">
            {lines.map((line, index) => (
                <li key={index}>{line}</li>
            ))}
        </ul>
    );
}

/** From the first qualification to the highest, along a line. */
function Education({ items }: { items: Profile['education'] }) {
    return items.length === 0 ? (
        <Nothing />
    ) : (
        <ol className="ml-2 space-y-5 border-l-2 border-primary/30">
            {items.map((item, index) => (
                <li key={index} className="relative pl-5 break-words">
                    <span
                        className="absolute top-1.5 -left-[7px] size-3 rounded-full bg-primary ring-4 ring-card"
                        aria-hidden="true"
                    />
                    <p className="text-sm font-semibold text-primary">
                        {t(`staff_profile.level.${item.level}`)}
                    </p>
                    <p className="font-medium">{item.field}</p>
                    <p className="text-sm text-muted-foreground">
                        {[item.institution, item.year]
                            .filter(Boolean)
                            .join(', ')}
                    </p>
                </li>
            ))}
        </ol>
    );
}

export default function StaffProfile({ person, profile, options }: Props) {
    const { background } = artOf(person.areas[0]);
    const facts = [...new Set([person.position, person.designation])].filter(
        Boolean,
    );
    const emails = [person.official_email, person.email].filter(
        (email) => email !== null,
    );

    return (
        <div className="space-y-5">
            <Head title={person.name} />
            <div className="flex flex-wrap items-center justify-between gap-3">
                <Button asChild variant="outline">
                    <Link href={experts()}>
                        <ArrowLeft aria-hidden="true" />
                        {t('nav.experts')}
                    </Link>
                </Button>
                {options && (
                    <EditProfileDialog
                        person={person}
                        profile={profile}
                        options={options}
                    />
                )}
            </div>

            <header className="overflow-hidden rounded-lg border bg-card">
                <div
                    className="relative isolate h-28 overflow-hidden md:h-36"
                    style={{ background }}
                >
                    <Circuit />
                </div>
                <div className="flex flex-col items-center gap-4 px-5 pb-6 text-center md:flex-row md:items-start md:gap-6 md:px-8 md:text-left">
                    <StaffAvatar
                        name={person.name}
                        photo={person.photo}
                        className="z-10 -mt-16 size-32 border-4 border-card text-3xl md:size-40"
                    />
                    <div className="min-w-0 flex-1 space-y-3 md:pt-4">
                        <div>
                            <h2 className="font-display text-2xl leading-tight font-bold break-words text-navy">
                                {person.name}
                            </h2>
                            <p className="mt-1 text-muted-foreground">
                                {[...facts, person.unit].join(' · ')}
                            </p>
                        </div>
                        <ul className="flex flex-wrap justify-center gap-x-6 gap-y-1 text-sm md:justify-start">
                            {emails.map((email) => (
                                <li
                                    key={email}
                                    className="flex items-center gap-2"
                                >
                                    <Mail
                                        className="size-4 shrink-0 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                    <EmailLink email={email} />
                                </li>
                            ))}
                            {person.phone && (
                                <li className="flex items-center gap-2">
                                    <Phone
                                        className="size-4 shrink-0 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                    <PhoneLink phone={person.phone} />
                                </li>
                            )}
                        </ul>
                    </div>
                </div>
            </header>

            <div className="grid items-start gap-5 lg:grid-cols-3">
                <div className="grid min-w-0 gap-5 lg:col-span-2">
                    {taskLists.map((field) => (
                        <Panel
                            key={field}
                            title={t(`staff_profile.${field}`)}
                            icon={icons[field]}
                        >
                            <Lines text={profile[field]} />
                        </Panel>
                    ))}
                </div>
                <div className="grid min-w-0 gap-5">
                    <Panel
                        title={t('staff_profile.education')}
                        icon={GraduationCap}
                    >
                        <Education items={profile.education} />
                    </Panel>
                    <Panel title={t('staff.expertise')} icon={Lightbulb}>
                        {person.areas.length === 0 ? (
                            <Nothing />
                        ) : (
                            <ul className="flex flex-wrap gap-2">
                                {person.areas.map((area) => {
                                    const { icon: Icon } = artOf(area);

                                    return (
                                        <li
                                            key={area}
                                            className="inline-flex items-center gap-1.5 rounded-sm bg-accent px-2 py-1 text-sm text-accent-foreground"
                                        >
                                            <Icon
                                                className="size-4 shrink-0"
                                                aria-hidden="true"
                                            />
                                            {t(`experts.area.${area}`)}
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </Panel>
                    <Panel title={t('staff_profile.talents')} icon={Sparkles}>
                        <Lines text={profile.talents} />
                    </Panel>
                </div>
            </div>
        </div>
    );
}

StaffProfile.layout = { title: t('staff_profile.title') };
