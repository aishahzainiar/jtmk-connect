import { Head, Link } from '@inertiajs/react';
import {
    Download,
    Eye,
    FileArchive,
    FileDown,
    Pencil,
    Trash2,
    TriangleAlert,
    Upload,
} from 'lucide-react';
import { SignReportDialog } from '@/components/attendance/sign-report-dialog';
import { ToneBadge } from '@/components/badges';
import { ConfirmButton } from '@/components/confirm-button';
import { DataTable, type Column } from '@/components/data-table';
import {
    DateFilter,
    FilterBar,
    SearchFilter,
    SelectFilter,
} from '@/components/filters';
import { FormDialog, type FormErrors } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { PersonCell } from '@/components/person-cell';
import { TextAreaField } from '@/components/text-area-field';
import { RequiredMark, TextField } from '@/components/text-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { useFilters } from '@/hooks/use-filters';
import { formatDateTime, formatMonth } from '@/lib/dates';
import { t } from '@/lib/i18n';
import type { Stamp } from '@/lib/sign-pdf';
import routes from '@/routes/attendance-reports';
import system from '@/routes/system';
import type { Paginated } from '@/types';

type Report = {
    id: number;
    staff: { id: number; name: string };
    month: string;
    note: string | null;
    uploaded_at: string;
    size: string;
    /** Null until the head of department signs it. */
    signed: { name: string; position: string | null; at: string } | null;
    /** Of the file, for the person who can sign it. Null for everyone else. */
    fingerprint: string | null;
};

type Options = {
    /** Null for people who upload only their own report. */
    staff: { id: number; name: string }[] | null;
    /** This month. Later ones cannot be uploaded. */
    month: string;
};

type Archive = {
    kind: 'uploaded' | 'signed';
    count: number;
    /** Too much for one download. */
    is_too_large: boolean;
};

type Props = {
    filters: {
        search: string | null;
        month: string | null;
        status: string | null;
    };
    /** False for staff, who see only their own reports. */
    seesEvery: boolean;
    /** A Super Admin: uploads for anybody, changes and deletes. */
    isManager: boolean;
    /** Who signs. Null for everyone but a Super Admin. */
    signer: { name: string | null; has_account: boolean } | null;
    /** Null for an account without an active staff record. */
    options: Options | null;
    /** Null for everyone but the head of department. */
    stamp: Stamp | null;
    reports: Paginated<Report>;
    /** Downloads of every report in the list. Null for everyone but a Super Admin. */
    archives: Archive[] | null;
};

function ReportFields({
    options,
    errors,
    report,
}: {
    options: Options;
    errors: FormErrors;
    report?: Report;
}) {
    // Somebody who left is not in the list, but this report may stay with them.
    const people =
        options.staff &&
        (!report || options.staff.some(({ id }) => id === report.staff.id)
            ? options.staff
            : [...options.staff, report.staff]);

    return (
        <>
            {people && (
                <div className="grid gap-2">
                    <Label htmlFor="staff_id">
                        {t('attendance.staff')}
                        <RequiredMark />
                    </Label>
                    <NativeSelect
                        id="staff_id"
                        name="staff_id"
                        required
                        defaultValue={report?.staff.id ?? ''}
                        aria-invalid={errors.staff_id ? true : undefined}
                    >
                        <option value="">{t('attendance.choose_staff')}</option>
                        {people.map((person) => (
                            <option key={person.id} value={person.id}>
                                {person.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <InputError message={errors.staff_id} />
                </div>
            )}
            <TextField
                name="month"
                type="month"
                label={t('common.month')}
                errors={errors}
                required
                max={options.month}
                defaultValue={report?.month ?? options.month}
            />
            <div className="grid gap-2 sm:col-span-2">
                <Label htmlFor="file">
                    {t(report ? 'info.replace_file' : 'info.file')}
                    {!report && <RequiredMark />}
                </Label>
                <Input
                    id="file"
                    name="file"
                    type="file"
                    accept=".pdf,application/pdf"
                    aria-invalid={errors.file ? true : undefined}
                    aria-describedby="file_hint"
                />
                <p id="file_hint" className="text-sm text-muted-foreground">
                    {report && `${t('attendance_reports.keep_file')} `}
                    {t('attendance_reports.file_hint')}
                </p>
                <InputError message={errors.file} />
            </div>
            <TextAreaField
                name="note"
                label={t('info.description')}
                maxLength={500}
                defaultValue={report?.note ?? undefined}
                errors={errors}
            />
        </>
    );
}

function ReportActions({
    report,
    options,
    stamp,
}: {
    report: Report;
    stamp: Stamp | null;
    /** Null for people who only open the file. */
    options: Options | null;
}) {
    const name = `${report.staff.name}, ${formatMonth(report.month)}`;

    return (
        <div className="flex flex-wrap gap-2">
            {stamp && report.fingerprint && (
                <SignReportDialog
                    id={report.id}
                    name={name}
                    fingerprint={report.fingerprint}
                    stamp={stamp}
                />
            )}
            <Button variant="outline" asChild>
                <a
                    href={routes.view.url(report.id)}
                    target="_blank"
                    rel="noreferrer"
                    aria-label={`${t('attendance_reports.print')}: ${name}`}
                >
                    <Eye aria-hidden="true" />
                    {t('attendance_reports.print')}
                </a>
            </Button>
            <Button variant="outline" asChild>
                <a
                    href={routes.download.url(report.id)}
                    download
                    aria-label={`${t('info.download')}: ${name}`}
                >
                    <Download aria-hidden="true" />
                    {t('info.download')}
                </a>
            </Button>
            {options && (
                <>
                    {report.signed && (
                        <Button variant="outline" asChild>
                            <a
                                href={routes.original.url(report.id)}
                                download
                                aria-label={`${t('attendance_reports.original')}: ${name}`}
                            >
                                <FileDown aria-hidden="true" />
                                {t('attendance_reports.original')}
                            </a>
                        </Button>
                    )}
                    <FormDialog
                        label={t('info.edit')}
                        title={t('info.edit_title', { title: name })}
                        icon={<Pencil aria-hidden="true" />}
                        description={t(
                            report.signed
                                ? 'attendance_reports.edit_signed'
                                : 'staff.required_hint',
                        )}
                        submitLabel={t('account.save')}
                        form={routes.update.form(report.id)}
                        noValidate
                    >
                        {(errors) => (
                            <ReportFields
                                options={options}
                                errors={errors}
                                report={report}
                            />
                        )}
                    </FormDialog>
                    <ConfirmButton
                        label={t('info.delete')}
                        title={t('info.delete_title', { title: name })}
                        description={t('attendance_reports.delete_description')}
                        form={routes.destroy.form(report.id)}
                        variant="destructive"
                        icon={<Trash2 aria-hidden="true" />}
                    />
                </>
            )}
        </div>
    );
}

/** Every file of the list at once, in a ZIP. */
function Archives({
    archives,
    filters,
}: {
    archives: Archive[];
    filters: Props['filters'];
}) {
    const ready = archives.filter(({ count }) => count > 0);

    if (ready.length === 0) {
        return null;
    }

    return (
        <div className="space-y-2">
            <div className="flex flex-wrap gap-2">
                {ready
                    .filter(({ is_too_large }) => !is_too_large)
                    .map(({ kind, count }) => (
                        <Button key={kind} variant="outline" asChild>
                            <a
                                href={routes.archive.url(kind, {
                                    query: filters,
                                })}
                                download
                            >
                                <FileArchive aria-hidden="true" />
                                {t(`attendance_reports.archive.${kind}`)} (
                                {count})
                            </a>
                        </Button>
                    ))}
            </div>
            <p className="text-sm text-muted-foreground">
                {t(
                    ready.some(({ is_too_large }) => is_too_large)
                        ? 'attendance_reports.archive.too_large'
                        : 'attendance_reports.archive.hint',
                )}
            </p>
        </div>
    );
}

const columns = (
    options: Options | null,
    stamp: Stamp | null,
): Column<Report>[] => [
    {
        header: t('attendance.staff'),
        primary: true,
        cell: (row) => <PersonCell name={row.staff.name} note={row.note} />,
    },
    {
        header: t('common.month'),
        className: 'whitespace-nowrap',
        cell: (row) => formatMonth(row.month),
    },
    {
        header: t('attendance_reports.uploaded'),
        cell: (row) => (
            <PersonCell
                name={formatDateTime(row.uploaded_at)}
                note={row.size}
            />
        ),
    },
    {
        header: t('common.status'),
        cell: (row) =>
            row.signed ? (
                <div className="space-y-1">
                    <ToneBadge tone="good">
                        {t('attendance_reports.status.signed')}
                    </ToneBadge>
                    <p className="text-sm text-muted-foreground">
                        {row.signed.name}, {formatDateTime(row.signed.at)}
                    </p>
                </div>
            ) : (
                <ToneBadge tone="warning">
                    {t('attendance_reports.status.waiting')}
                </ToneBadge>
            ),
    },
    {
        header: t('info.action'),
        // The rows change places after a change, so each popup belongs to one report.
        cell: (row) => (
            <ReportActions
                key={row.id}
                report={row}
                options={options}
                stamp={stamp}
            />
        ),
    },
];

export default function AttendanceReportsIndex({
    filters,
    seesEvery,
    isManager,
    signer,
    options,
    stamp,
    reports,
    archives,
}: Props) {
    const { apply, busy } = useFilters(routes.index.url(), filters);

    return (
        <div className="space-y-5">
            <Head title={t('nav.attendance_reports')} />
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="max-w-prose text-sm text-muted-foreground">
                    {t(
                        seesEvery
                            ? 'attendance_reports.intro_all'
                            : 'attendance_reports.intro_own',
                    )}
                </p>
                {options && (
                    <FormDialog
                        label={t('attendance_reports.add')}
                        icon={<Upload aria-hidden="true" />}
                        description={t('staff.required_hint')}
                        form={routes.store.form()}
                        noValidate
                    >
                        {(errors) => (
                            <>
                                <ReportFields
                                    options={options}
                                    errors={errors}
                                />
                                {!options.staff && (
                                    <InputError message={errors.staff_id} />
                                )}
                            </>
                        )}
                    </FormDialog>
                )}
            </div>
            {signer && !signer.has_account && (
                <div className="flex items-start gap-3 rounded-lg border border-amber-400 bg-amber-50 p-4 text-sm text-amber-900">
                    <TriangleAlert
                        className="mt-0.5 size-5 shrink-0"
                        aria-hidden="true"
                    />
                    <p>
                        {signer.name
                            ? t('attendance_reports.no_account', {
                                  name: signer.name,
                              })
                            : t('attendance_reports.no_head')}{' '}
                        {!signer.name && (
                            <Link
                                href={system.index()}
                                className="font-medium underline"
                            >
                                {t('nav.system')}
                            </Link>
                        )}
                    </p>
                </div>
            )}
            <FilterBar>
                {seesEvery && (
                    <SearchFilter
                        label={t('attendance_reports.search')}
                        value={filters.search}
                        onChange={(search) => apply({ search }, 350)}
                    />
                )}
                <DateFilter
                    type="month"
                    value={filters.month ?? ''}
                    onChange={(month) => apply({ month })}
                    clearable
                />
                <SelectFilter
                    label={t('common.status')}
                    value={filters.status}
                    options={['waiting', 'signed'].map((status) => ({
                        value: status,
                        label: t(`attendance_reports.status.${status}`),
                    }))}
                    onChange={(status) => apply({ status })}
                />
            </FilterBar>
            {archives && <Archives archives={archives} filters={filters} />}
            <DataTable
                caption={t('nav.attendance_reports')}
                columns={columns(isManager ? options : null, stamp)}
                rows={reports.data}
                busy={busy}
                empty={t('attendance_reports.empty')}
            />
            <Pagination page={reports} />
        </div>
    );
}

AttendanceReportsIndex.layout = { title: t('nav.attendance_reports') };
