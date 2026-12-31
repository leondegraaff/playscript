import { router } from '@inertiajs/react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import ShareChoice from '@/components/dossier/share-choice';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { relationKinds } from '@/lib/relations';
import { planVisit } from '@/lib/visits';
import { destroy, store, update } from '@/routes/productions/relations';
import type { DossierPerson, Relation } from '@/types';

/** What two characters are to each other, new or as it was. */
export default function RelationDialog({
    production,
    people,
    relation,
    from,
    onClose,
}: {
    production: string;
    people: DossierPerson[];
    relation?: Relation;
    /** Whose dossier it is added from. */
    from?: number;
    onClose: () => void;
}) {
    const [isShared, setIsShared] = useState(relation?.is_shared ?? false);
    const first = relation?.a ?? from ?? people[0]?.id;
    const second = relation?.b ?? people.find(({ id }) => id !== first)?.id;
    const place = { production, characterRelation: relation?.id ?? 0 };

    const person = (
        name: 'character_id' | 'other_character_id',
        label: string,
        value: number | undefined,
        error: string | undefined,
    ) => (
        <Field name={name} label={label} error={error}>
            <Select id={name} name={name} defaultValue={value} required>
                {people.map(({ id, name }) => (
                    <option key={id} value={id}>
                        {name}
                    </option>
                ))}
            </Select>
        </Field>
    );

    const moment = (isEnd: boolean, errors: Record<string, string>) => {
        const [kind, label] = isEnd
            ? ['end_kind', 'end_label']
            : ['kind', 'label'];

        return (
            <fieldset className="grid gap-3">
                <legend className="mb-2 font-semibold">
                    {t(isEnd ? 'relation.end' : 'relation.start')}
                </legend>
                <Field
                    name={kind}
                    label={t('relation.kind')}
                    error={errors[kind]}
                >
                    <Select
                        id={kind}
                        name={kind}
                        defaultValue={
                            (isEnd ? relation?.end_kind : relation?.kind) ?? ''
                        }
                        required={!isEnd}
                    >
                        {isEnd && (
                            <option value="">{t('relation.same')}</option>
                        )}
                        {relationKinds.map((each) => (
                            <option key={each} value={each}>
                                {t(`relation_kind.${each}`)}
                            </option>
                        ))}
                    </Select>
                </Field>
                <Field
                    name={label}
                    label={t('relation.label')}
                    error={errors[label]}
                >
                    <Input
                        id={label}
                        name={label}
                        maxLength={100}
                        defaultValue={
                            (isEnd ? relation?.end_label : relation?.label) ??
                            ''
                        }
                        required={!isEnd}
                    />
                </Field>
            </fieldset>
        );
    };

    return (
        <FormDialog
            open
            onOpenChange={onClose}
            title={t(relation ? 'relation.edit' : 'relation.add')}
            submitLabel={t(relation ? 'common.save' : 'common.add')}
            form={relation ? update.form(place) : store.form(production)}
            fields={(errors) => (
                <>
                    <div className="grid grid-cols-2 gap-3">
                        {person(
                            'character_id',
                            t('relation.first'),
                            first,
                            errors.character_id,
                        )}
                        {person(
                            'other_character_id',
                            t('relation.second'),
                            second,
                            errors.other_character_id,
                        )}
                    </div>
                    <div className="grid gap-5 sm:grid-cols-2 sm:gap-3">
                        {moment(false, errors)}
                        {moment(true, errors)}
                    </div>
                    <input
                        type="hidden"
                        name="is_shared"
                        value={isShared ? 1 : 0}
                    />
                    <ShareChoice isShared={isShared} onChange={setIsShared} />
                    {relation && (
                        <ConfirmDialog
                            title={t('relation.remove')}
                            description={t('common.irreversible')}
                            onConfirm={() =>
                                router.delete(destroy(place), {
                                    ...planVisit,
                                    onSuccess: onClose,
                                })
                            }
                        >
                            <Button
                                type="button"
                                variant="destructive"
                                className="justify-self-start"
                            >
                                {t('common.remove')}
                            </Button>
                        </ConfirmDialog>
                    )}
                </>
            )}
        />
    );
}
