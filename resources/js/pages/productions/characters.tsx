import { Head, router, usePage } from '@inertiajs/react';
import { Pencil, Play, Square, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import ConfirmDialog from '@/components/confirm-dialog';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input, Select } from '@/components/ui/input';
import { useSound } from '@/hooks/use-sound';
import { castingPlaces, doubleRoles } from '@/lib/cast';
import { t } from '@/lib/i18n';
import { update as updateCasting } from '@/routes/productions/castings';
import * as characterRoutes from '@/routes/productions/characters';
import * as generationRoutes from '@/routes/productions/generations';
import { sample, update as chooseVoice } from '@/routes/productions/voices';
import type {
    Character,
    CharacterKind,
    Generation,
    ServerVoice,
} from '@/types';

type CastMember = { id: number; display_name: string };

const kinds: CharacterKind[] = ['lead', 'supporting', 'group'];

const showError = (errors: Record<string, string>) =>
    toast.error(Object.values(errors)[0] ?? t('common.something_went_wrong'));

export default function Characters({
    characters,
    generations,
    members,
    voices,
}: {
    characters: Character[];
    generations: Generation[];
    members: CastMember[];
    /** To choose from; none without the voice of the server. */
    voices: ServerVoice[];
}) {
    const production = usePage().props.currentProduction;

    if (!production) {
        return null;
    }

    const { slug, can } = production;
    const doubles = doubleRoles(characters, members);

    return (
        <>
            <Head title={t('characters.title')} />
            <PageHeader
                title={t('characters.title')}
                subtitle={production.name}
            >
                {can.edit_script && (
                    <CharacterDialog
                        production={slug}
                        trigger={<Button>{t('characters.add')}</Button>}
                    />
                )}
            </PageHeader>

            {characters.length === 0 && (
                <p className="text-muted">{t('characters.empty')}</p>
            )}

            {kinds.map((kind) => {
                const ofKind = characters.filter(
                    (character) => character.kind === kind,
                );

                return (
                    ofKind.length > 0 && (
                        <Section
                            key={kind}
                            title={t(`character_kinds.${kind}`)}
                        >
                            <ul className="divide-y-1 divide-soft rounded-lg border bg-surface">
                                {ofKind.map((character) => (
                                    <CharacterRow
                                        key={character.id}
                                        production={slug}
                                        character={character}
                                        generations={generations}
                                        members={members}
                                        voices={voices}
                                        canEdit={can.edit_script}
                                        canCast={can.manage_members}
                                    />
                                ))}
                            </ul>
                        </Section>
                    )
                );
            })}

            {doubles.length > 0 && (
                <Section title={t('characters.double_roles')}>
                    <ul className="divide-y-1 divide-soft rounded-lg border bg-surface">
                        {doubles.map(({ member, names }) => (
                            <li
                                key={member.id}
                                className="flex flex-wrap gap-x-4 px-5 py-3"
                            >
                                <span className="basis-44 font-semibold">
                                    {member.display_name}
                                </span>
                                <span>{names.join(', ')}</span>
                            </li>
                        ))}
                    </ul>
                </Section>
            )}

            <Section
                title={t('generations.title')}
                action={
                    can.edit_script && (
                        <GenerationDialog
                            production={slug}
                            trigger={
                                <Button variant="outline">
                                    {t('generations.add')}
                                </Button>
                            }
                        />
                    )
                }
            >
                {generations.length === 0 ? (
                    <p className="text-muted">{t('generations.empty')}</p>
                ) : (
                    <ul className="divide-y-1 divide-soft rounded-lg border bg-surface">
                        {generations.map((generation) => (
                            <GenerationRow
                                key={generation.id}
                                production={slug}
                                generation={generation}
                                canEdit={can.edit_script}
                            />
                        ))}
                    </ul>
                )}
            </Section>
        </>
    );
}

function Section({
    title,
    action,
    children,
}: {
    title: string;
    action?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section className="flex flex-col gap-2">
            <div className="flex min-h-11 items-center justify-between gap-4">
                <h2 className="text-lg font-bold">{title}</h2>
                {action}
            </div>
            {children}
        </section>
    );
}

function CharacterRow({
    production,
    character,
    generations,
    members,
    voices,
    canEdit,
    canCast,
}: {
    production: string;
    character: Character;
    generations: Generation[];
    members: CastMember[];
    voices: ServerVoice[];
    canEdit: boolean;
    canCast: boolean;
}) {
    const { id, name, aliases, castings } = character;

    return (
        <li className="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3">
            <div className="min-w-0 flex-1 basis-28">
                <h3 className="font-semibold break-words">{name}</h3>
                {aliases.length > 0 && (
                    <p className="text-small text-muted">
                        {aliases.join(', ')}
                    </p>
                )}
            </div>
            <div className="flex flex-wrap gap-3">
                {castingPlaces(character, generations).map((generation) => {
                    const memberId = castings.find(
                        (casting) =>
                            casting.generation_id === (generation?.id ?? null),
                    )?.member_id;

                    return (
                        <Place
                            key={generation?.id ?? 'all'}
                            name={name}
                            generation={generation}
                            memberId={memberId}
                            members={members}
                            canCast={canCast}
                            onChange={(value) =>
                                router.put(
                                    updateCasting(production),
                                    {
                                        character_id: id,
                                        generation_id: generation?.id ?? null,
                                        production_member_id: value || null,
                                    },
                                    {
                                        preserveScroll: true,
                                        preserveState: true,
                                        onError: showError,
                                    },
                                )
                            }
                        />
                    );
                })}
                {voices.length > 0 && (
                    <VoicePicker
                        production={production}
                        character={character}
                        voices={voices}
                    />
                )}
            </div>
            {canEdit && (
                <div className="ml-auto flex">
                    <CharacterDialog
                        production={production}
                        character={character}
                        trigger={
                            <Button
                                variant="ghost"
                                size="icon"
                                title={t('common.edit')}
                                aria-label={t('characters.edit_name', {
                                    name,
                                })}
                            >
                                <Pencil aria-hidden="true" />
                            </Button>
                        }
                    />
                    <ConfirmDialog
                        title={t('characters.remove_title', { name })}
                        description={t('common.irreversible')}
                        onConfirm={() =>
                            router.delete(
                                characterRoutes.destroy({
                                    production,
                                    character: id,
                                }),
                                { preserveScroll: true, onError: showError },
                            )
                        }
                    >
                        <Button
                            variant="ghost"
                            size="icon"
                            title={t('common.remove')}
                            aria-label={t('characters.remove_title', { name })}
                        >
                            <Trash2 aria-hidden="true" />
                        </Button>
                    </ConfirmDialog>
                </div>
            )}
        </li>
    );
}

/** Who plays the character, in one generation or in all of them. */
function Place({
    name,
    generation,
    memberId,
    members,
    canCast,
    onChange,
}: {
    name: string;
    generation: Generation | null;
    memberId: number | undefined;
    members: CastMember[];
    canCast: boolean;
    onChange: (value: string) => void;
}) {
    const label = generation?.letter ?? t('characters.player');

    if (!canCast) {
        return (
            <p className="w-28">
                <span className="block text-caption text-muted">{label}</span>
                {members.find(({ id }) => id === memberId)?.display_name ??
                    t('characters.not_cast')}
            </p>
        );
    }

    return (
        <label className="w-28">
            <span aria-hidden="true" className="block text-caption text-muted">
                {label}
            </span>
            <Select
                aria-label={
                    generation
                        ? t('characters.player_of_generation', {
                              name,
                              letter: generation.letter,
                          })
                        : t('characters.player_of', { name })
                }
                value={memberId ?? ''}
                onChange={(event) => onChange(event.target.value)}
            >
                <option value="">{t('characters.not_cast')}</option>
                {members.map(({ id, display_name }) => (
                    <option key={id} value={id}>
                        {display_name}
                    </option>
                ))}
            </Select>
        </label>
    );
}

/** How the server says the lines that nobody recorded. */
function VoicePicker({
    production,
    character: { id, name, voice },
    voices,
}: {
    production: string;
    character: Character;
    voices: ServerVoice[];
}) {
    const { isPlaying, play, stop } = useSound(() =>
        toast.error(t('voice.silent')),
    );

    return (
        <div className="flex items-end gap-1">
            <label className="w-32">
                <span
                    aria-hidden="true"
                    className="block text-caption text-muted"
                >
                    {t('voice.title')}
                </span>
                <Select
                    aria-label={t('voice.of', { name })}
                    value={voice ?? ''}
                    onChange={({ target }) => {
                        stop();
                        router.put(
                            chooseVoice({ production, character: id }),
                            { voice: target.value || null },
                            {
                                preserveScroll: true,
                                preserveState: true,
                                onError: showError,
                            },
                        );
                    }}
                >
                    <option value="">{t('voice.automatic')}</option>
                    {voices.map((each) => (
                        <option key={each} value={each}>
                            {t(`voice.${each}`)}
                        </option>
                    ))}
                </Select>
            </label>
            <Button
                variant="ghost"
                size="icon"
                disabled={voice === null}
                aria-label={t(isPlaying ? 'voice.stop' : 'voice.play', {
                    name,
                })}
                onClick={() =>
                    isPlaying
                        ? stop()
                        : voice && play(sample.url({ production, voice }))
                }
            >
                {isPlaying ? (
                    <Square aria-hidden="true" className="fill-current" />
                ) : (
                    <Play aria-hidden="true" className="fill-current" />
                )}
            </Button>
        </div>
    );
}

function CharacterDialog({
    production,
    character,
    trigger,
}: {
    production: string;
    character?: Character;
    trigger: ReactNode;
}) {
    return (
        <FormDialog
            title={t(character ? 'characters.edit' : 'characters.add')}
            submitLabel={t(character ? 'common.save' : 'common.add')}
            trigger={trigger}
            form={
                character
                    ? characterRoutes.update.form({
                          production,
                          character: character.id,
                      })
                    : characterRoutes.store.form(production)
            }
            fields={(errors) => (
                <>
                    <Field
                        name="name"
                        label={t('field.name')}
                        error={errors.name}
                    >
                        <Input
                            id="name"
                            name="name"
                            defaultValue={character?.name}
                            required
                        />
                    </Field>
                    <Field
                        name="aliases"
                        label={t('characters.aliases')}
                        error={errors.aliases}
                    >
                        <Input
                            id="aliases"
                            name="aliases"
                            defaultValue={character?.aliases.join(', ')}
                        />
                    </Field>
                    <Field
                        name="kind"
                        label={t('characters.kind')}
                        error={errors.kind}
                    >
                        <Select
                            id="kind"
                            name="kind"
                            defaultValue={character?.kind ?? 'supporting'}
                        >
                            {kinds.map((kind) => (
                                <option key={kind} value={kind}>
                                    {t(`character_kind.${kind}`)}
                                </option>
                            ))}
                        </Select>
                    </Field>
                </>
            )}
        />
    );
}

function GenerationRow({
    production,
    generation,
    canEdit,
}: {
    production: string;
    generation: Generation;
    canEdit: boolean;
}) {
    const { id, letter, label } = generation;

    return (
        <li className="flex min-h-16 items-center gap-4 px-5 py-2">
            <span className="w-8 font-semibold">{letter}</span>
            <span className="min-w-0 flex-1 truncate">{label}</span>
            {canEdit && (
                <div className="flex">
                    <GenerationDialog
                        production={production}
                        generation={generation}
                        trigger={
                            <Button
                                variant="ghost"
                                size="icon"
                                title={t('common.edit')}
                                aria-label={t('generations.edit_name', {
                                    letter,
                                })}
                            >
                                <Pencil aria-hidden="true" />
                            </Button>
                        }
                    />
                    <ConfirmDialog
                        title={t('generations.remove_title', { letter })}
                        description={t('generations.remove_warning')}
                        onConfirm={() =>
                            router.delete(
                                generationRoutes.destroy({
                                    production,
                                    generation: id,
                                }),
                                { preserveScroll: true },
                            )
                        }
                    >
                        <Button
                            variant="ghost"
                            size="icon"
                            title={t('common.remove')}
                            aria-label={t('generations.remove_title', {
                                letter,
                            })}
                        >
                            <Trash2 aria-hidden="true" />
                        </Button>
                    </ConfirmDialog>
                </div>
            )}
        </li>
    );
}

function GenerationDialog({
    production,
    generation,
    trigger,
}: {
    production: string;
    generation?: Generation;
    trigger: ReactNode;
}) {
    return (
        <FormDialog
            title={t(generation ? 'generations.edit' : 'generations.add')}
            submitLabel={t(generation ? 'common.save' : 'common.add')}
            trigger={trigger}
            form={
                generation
                    ? generationRoutes.update.form({
                          production,
                          generation: generation.id,
                      })
                    : generationRoutes.store.form(production)
            }
            fields={(errors) => (
                <>
                    <Field
                        name="letter"
                        label={t('generations.letter')}
                        error={errors.letter}
                    >
                        <Input
                            id="letter"
                            name="letter"
                            maxLength={5}
                            defaultValue={generation?.letter}
                            required
                        />
                    </Field>
                    <Field
                        name="label"
                        label={t('generations.label')}
                        error={errors.label}
                    >
                        <Input
                            id="label"
                            name="label"
                            defaultValue={generation?.label ?? ''}
                        />
                    </Field>
                </>
            )}
        />
    );
}
