import { BookPlus, FileUp, Pencil, Trash2, UserPlus } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';
import { ConfirmButton } from '@/components/confirm-button';
import { FormDialog, type FormErrors } from '@/components/form-dialog';
import {
    ArticleFields,
    ContactFields,
    DocumentFields,
    type Article,
    type ContactItem,
    type DocumentItem,
    type InfoOptions,
} from '@/components/info/info-fields';
import { t } from '@/lib/i18n';
import articles from '@/routes/info/articles';
import contacts from '@/routes/info/contacts';
import documents from '@/routes/info/documents';

type FormProps = ComponentProps<typeof FormDialog>['form'];

function ItemActions({
    name,
    editForm,
    deleteForm,
    children,
}: {
    /** What the item is called. */
    name: string;
    editForm: FormProps;
    deleteForm: FormProps;
    children: (errors: FormErrors) => ReactNode;
}) {
    return (
        <>
            <FormDialog
                label={t('info.edit')}
                title={t('info.edit_title', { title: name })}
                icon={<Pencil aria-hidden="true" />}
                description={t('staff.required_hint')}
                submitLabel={t('account.save')}
                form={editForm}
                noValidate
            >
                {children}
            </FormDialog>
            <ConfirmButton
                label={t('info.delete')}
                title={t('info.delete_title', { title: name })}
                description={t('info.delete_description')}
                form={deleteForm}
                variant="destructive"
                icon={<Trash2 aria-hidden="true" />}
            />
        </>
    );
}

export function AddArticleDialog({ options }: { options: InfoOptions }) {
    return (
        <FormDialog
            label={t('info.add_article')}
            icon={<BookPlus aria-hidden="true" />}
            description={t('staff.required_hint')}
            form={articles.store.form()}
            noValidate
        >
            {(errors) => <ArticleFields options={options} errors={errors} />}
        </FormDialog>
    );
}

export function ArticleActions({
    options,
    item,
}: {
    options: InfoOptions;
    item: Article;
}) {
    return (
        <ItemActions
            name={item.title}
            editForm={articles.update.form(item.id)}
            deleteForm={articles.destroy.form(item.id)}
        >
            {(errors) => (
                <ArticleFields options={options} errors={errors} item={item} />
            )}
        </ItemActions>
    );
}

export function AddDocumentDialog({ options }: { options: InfoOptions }) {
    return (
        <FormDialog
            label={t('info.add_document')}
            icon={<FileUp aria-hidden="true" />}
            description={t('staff.required_hint')}
            form={documents.store.form()}
            noValidate
        >
            {(errors) => <DocumentFields options={options} errors={errors} />}
        </FormDialog>
    );
}

export function DocumentActions({
    options,
    item,
}: {
    options: InfoOptions;
    item: DocumentItem;
}) {
    return (
        <ItemActions
            name={item.title}
            editForm={documents.update.form(item.id)}
            deleteForm={documents.destroy.form(item.id)}
        >
            {(errors) => (
                <DocumentFields options={options} errors={errors} item={item} />
            )}
        </ItemActions>
    );
}

export function AddContactDialog({ options }: { options: InfoOptions }) {
    return (
        <FormDialog
            label={t('info.add_contact')}
            icon={<UserPlus aria-hidden="true" />}
            description={t('staff.required_hint')}
            form={contacts.store.form()}
            noValidate
        >
            {(errors) => <ContactFields options={options} errors={errors} />}
        </FormDialog>
    );
}

export function ContactActions({
    options,
    item,
}: {
    options: InfoOptions;
    item: ContactItem;
}) {
    return (
        <ItemActions
            name={item.name}
            editForm={contacts.update.form(item.id)}
            deleteForm={contacts.destroy.form(item.id)}
        >
            {(errors) => (
                <ContactFields options={options} errors={errors} item={item} />
            )}
        </ItemActions>
    );
}
