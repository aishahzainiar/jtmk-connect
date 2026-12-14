import { Head } from '@inertiajs/react';
import {
    Cloud,
    ExternalLink,
    HardDrive,
    Link2,
    Package,
    Pencil,
    Plus,
    Trash2,
    type LucideIcon,
} from 'lucide-react';
import { VisibilityBadge } from '@/components/badges';
import { ChoiceField } from '@/components/choice-field';
import { ConfirmButton } from '@/components/confirm-button';
import { EmptyState } from '@/components/empty-state';
import { FilterBar, SearchFilter } from '@/components/filters';
import { FormDialog, type FormErrors } from '@/components/form-dialog';
import { Section } from '@/components/section';
import { TextAreaField } from '@/components/text-area-field';
import { TextField } from '@/components/text-field';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/hooks/use-filters';
import { t } from '@/lib/i18n';
import links from '@/routes/links';
import type { Visibility } from '@/types';

/** In the order of the page. */
const sources = {
    onedrive: Cloud,
    google_drive: HardDrive,
    dropbox: Package,
    other: Link2,
} satisfies Record<string, LucideIcon>;

type Source = keyof typeof sources;

type DocumentLink = {
    id: number;
    title: string;
    url: string;
    description: string | null;
    visibility: Visibility;
    source: Source;
    /** The website that the link opens. */
    host: string;
};

type Props = {
    filters: { search: string | null };
    /** Null for staff, who only open the links. */
    visibilities: Visibility[] | null;
    links: DocumentLink[];
};

function LinkFields({
    visibilities,
    errors,
    item,
}: {
    visibilities: Visibility[];
    errors: FormErrors;
    item?: DocumentLink;
}) {
    return (
        <>
            <div className="sm:col-span-2">
                <TextField
                    name="title"
                    label={t('info.title')}
                    errors={errors}
                    required
                    defaultValue={item?.title}
                />
            </div>
            <div className="sm:col-span-2">
                <TextField
                    name="url"
                    type="url"
                    label={t('links.url')}
                    hint={t('links.url_hint')}
                    placeholder="https://"
                    errors={errors}
                    required
                    maxLength={2048}
                    defaultValue={item?.url}
                />
            </div>
            <TextAreaField
                name="description"
                label={t('info.description')}
                maxLength={500}
                defaultValue={item?.description ?? undefined}
                errors={errors}
            />
            <ChoiceField
                name="visibility"
                label={t('calendar.visibility')}
                values={visibilities}
                labels="visibility"
                selected={item?.visibility}
                errors={errors}
            />
        </>
    );
}

function LinkCard({
    link,
    visibilities,
}: {
    link: DocumentLink;
    visibilities: Visibility[] | null;
}) {
    const Icon = sources[link.source];

    return (
        <li className="flex min-w-0 flex-col justify-between gap-4 rounded-lg border bg-card p-4">
            <div className="flex items-start gap-3">
                <span className="flex size-11 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <Icon className="size-6" aria-hidden="true" />
                </span>
                <div className="min-w-0 flex-1 space-y-1">
                    <h3 className="font-semibold break-words">{link.title}</h3>
                    <p className="text-sm break-all text-muted-foreground">
                        {link.host}
                    </p>
                    {link.description && (
                        <p className="text-sm break-words whitespace-pre-line">
                            {link.description}
                        </p>
                    )}
                    <VisibilityBadge visibility={link.visibility} />
                </div>
            </div>
            <div className="flex flex-wrap gap-2">
                <Button asChild>
                    <a
                        href={link.url}
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label={`${t('links.open')}: ${link.title} (${t('links.new_tab')})`}
                    >
                        <ExternalLink aria-hidden="true" />
                        {t('links.open')}
                    </a>
                </Button>
                {visibilities && (
                    <>
                        <FormDialog
                            label={t('info.edit')}
                            title={t('info.edit_title', { title: link.title })}
                            icon={<Pencil aria-hidden="true" />}
                            description={t('staff.required_hint')}
                            submitLabel={t('account.save')}
                            form={links.update.form(link.id)}
                            noValidate
                        >
                            {(errors) => (
                                <LinkFields
                                    visibilities={visibilities}
                                    errors={errors}
                                    item={link}
                                />
                            )}
                        </FormDialog>
                        <ConfirmButton
                            label={t('info.delete')}
                            title={t('info.delete_title', {
                                title: link.title,
                            })}
                            description={t('links.delete_description')}
                            form={links.destroy.form(link.id)}
                            variant="destructive"
                            icon={<Trash2 aria-hidden="true" />}
                        />
                    </>
                )}
            </div>
        </li>
    );
}

export default function LinksIndex({
    filters,
    visibilities,
    links: items,
}: Props) {
    const { apply } = useFilters(links.index.url(), filters);

    return (
        <div className="space-y-8">
            <Head title={t('nav.links')} />
            <div className="space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="max-w-prose text-sm text-muted-foreground">
                        {t('links.intro')}
                    </p>
                    {visibilities && (
                        <FormDialog
                            label={t('links.add')}
                            icon={<Plus aria-hidden="true" />}
                            description={t('staff.required_hint')}
                            form={links.store.form()}
                            noValidate
                        >
                            {(errors) => (
                                <LinkFields
                                    visibilities={visibilities}
                                    errors={errors}
                                />
                            )}
                        </FormDialog>
                    )}
                </div>
                <FilterBar>
                    <SearchFilter
                        label={t('links.search')}
                        value={filters.search}
                        onChange={(search) => apply({ search }, 350)}
                    />
                </FilterBar>
            </div>

            {items.length === 0 &&
                (filters.search ? (
                    <EmptyState />
                ) : (
                    <EmptyState
                        title={t('links.empty')}
                        hint={t(
                            visibilities
                                ? 'links.empty_manager'
                                : 'links.empty_staff',
                        )}
                    />
                ))}

            {(Object.keys(sources) as Source[]).map((source) => {
                const ofSource = items.filter((item) => item.source === source);

                return (
                    ofSource.length > 0 && (
                        <Section
                            key={source}
                            title={`${t(`links.sources.${source}`)} (${ofSource.length})`}
                        >
                            <ul className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                {ofSource.map((link) => (
                                    <LinkCard
                                        key={link.id}
                                        link={link}
                                        visibilities={visibilities}
                                    />
                                ))}
                            </ul>
                        </Section>
                    )
                );
            })}
        </div>
    );
}

LinksIndex.layout = { title: t('nav.links') };
