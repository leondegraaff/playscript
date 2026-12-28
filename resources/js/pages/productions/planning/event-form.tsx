import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useEffect, useRef } from 'react';
import EventPeople from '@/components/event-people';
import Field from '@/components/field';
import PageHeader from '@/components/page-header';
import RehearsalScenes from '@/components/rehearsal-scenes';
import { BuildDayFields, FittingFields } from '@/components/signup-fields';
import { Button } from '@/components/ui/button';
import { Input, Textarea } from '@/components/ui/input';
import { CalledGroups, Moments } from '@/components/whole-play-fields';
import type { EventFormData, SavedEvent } from '@/lib/event-form';
import {
    inGroups,
    isWholePlay,
    slotTimes,
    usualDepartment,
    usualGroups,
} from '@/lib/event-form';
import { t } from '@/lib/i18n';
import { hasCallSheet } from '@/lib/planning';
import { picksQuery } from '@/lib/rehearsal';
import { schedule } from '@/routes/productions/planning';
import { store, update } from '@/routes/productions/planning/events';
import type {
    AskedMember,
    BuildDayWork,
    Department,
    Evening,
    EventKind,
    GroupOption,
    SceneOption,
    ScenePick,
} from '@/types';

const band = 'department:band';

export default function EventForm({
    event,
    moment,
    kinds,
    departments,
    groups,
    work,
    people,
    scenes,
    evening,
}: {
    event: SavedEvent | null;
    moment: {
        kind?: EventKind;
        date?: string;
        start_time?: string;
        end_time?: string;
        scenes: ScenePick[];
    };
    kinds: EventKind[];
    /** What this member may plan a build day or fitting for. */
    departments: Department[];
    groups: GroupOption[];
    work: BuildDayWork[];
    people: AskedMember[];
    scenes: SceneOption[];
    evening: Evening | null;
}) {
    const production = usePage().props.currentProduction;
    const firstKind =
        event?.kind ??
        kinds.find((kind) => kind === moment.kind) ??
        kinds[0] ??
        'rehearsal';
    const departmentFor = (kind: EventKind) =>
        departments.find((each) => each === usualDepartment(kind)) ??
        departments[0];
    const form = useForm<EventFormData>({
        kind: firstKind,
        title: event?.title ?? '',
        date: event?.date ?? moment.date ?? '',
        start_time: event?.start_time ?? moment.start_time ?? '19:30',
        end_time: event?.end_time ?? moment.end_time ?? '21:30',
        location: event?.location ?? '',
        address: event?.address ?? '',
        contact_name: event?.contact_name ?? '',
        contact_phone: event?.contact_phone ?? '',
        message: event?.message ?? '',
        groups: event?.groups ?? usualGroups(firstKind, people),
        moments: event?.moments ?? [],
        scenes: moment.scenes,
        department: event?.department ?? departmentFor(firstKind),
        helpers_needed: event?.helpers_needed?.toString() ?? '',
        signup_deadline: event?.signup_deadline ?? '',
        tasks: event?.tasks ?? [],
        slot_minutes: event?.slot_minutes?.toString() ?? '20',
        slot_assignment: event?.slot_assignment ?? 'self',
        bring_along: event?.bring_along ?? '',
    });
    const { data, errors, processing } = form;
    const { date, start_time, end_time } = data;
    const picks = picksQuery(data.scenes);
    const asked = useRef(`${date} ${start_time} ${end_time} ${picks}`);

    // Who can come depends on the date and time in the form.
    useEffect(() => {
        const question = `${date} ${start_time} ${end_time} ${picks}`;

        if (question === asked.current || !start_time || !end_time) {
            return;
        }

        const timer = window.setTimeout(() => {
            asked.current = question;
            router.reload({
                only: ['people', 'evening'],
                data: { date, start_time, end_time, scenes: picks },
            });
        }, 300);

        return () => window.clearTimeout(timer);
    }, [date, start_time, end_time, picks]);

    if (!production) {
        return null;
    }

    const { slug } = production;
    const hasBand = data.groups.some(({ key }) => key === band);
    const byGroup = inGroups(
        people,
        data.groups.map(({ key }) => key),
    );
    const called = people.filter(
        (member) =>
            byGroup.includes(member) ||
            (data.kind === 'rehearsal' &&
                evening?.calls[member.id] !== undefined),
    );
    const change = (value: Partial<EventFormData>) =>
        form.setData((data) => ({ ...data, ...value }));

    const signupFields = {
        data,
        errors,
        groups,
        departments,
        onChange: change,
    };
    const slots =
        data.kind === 'fitting'
            ? slotTimes(start_time, end_time, Number(data.slot_minutes))
            : [];

    const save = (publish: boolean) => {
        form.transform((data) => ({ ...data, publish }));

        if (event) {
            form.put(update.url({ production: slug, event: event.id }));
        } else {
            form.post(store.url(slug));
        }
    };

    const text = (
        name:
            | 'title'
            | 'location'
            | 'address'
            | 'contact_name'
            | 'contact_phone',
        label: string,
    ) => (
        <Field name={name} label={label} error={errors[name]}>
            <Input
                id={name}
                value={data[name]}
                maxLength={name === 'contact_phone' ? 50 : 255}
                onChange={({ target }) => change({ [name]: target.value })}
            />
        </Field>
    );

    return (
        <form
            className="contents"
            onSubmit={(submit) => {
                submit.preventDefault();
                const { submitter } = submit.nativeEvent as SubmitEvent;
                save(submitter?.getAttribute('value') === 'publish');
            }}
        >
            <Head title={t(event ? 'event.edit' : 'event.new')} />
            <PageHeader
                title={t(event ? 'event.edit' : 'event.new')}
                subtitle={production.name}
            >
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" asChild>
                        <Link href={schedule(slug)}>{t('common.cancel')}</Link>
                    </Button>
                    {event?.status === 'published' ? (
                        <Button disabled={processing}>
                            {t('common.save')}
                        </Button>
                    ) : (
                        <>
                            <Button variant="outline" disabled={processing}>
                                {t('event.save_draft')}
                            </Button>
                            <Button value="publish" disabled={processing}>
                                {t('event.publish')}
                            </Button>
                        </>
                    )}
                </div>
            </PageHeader>

            {!event && (
                <div
                    role="group"
                    aria-label={t('schedule.kind')}
                    className="flex flex-wrap gap-2"
                >
                    {kinds.map((kind) => (
                        <Button
                            key={kind}
                            type="button"
                            variant={data.kind === kind ? 'chosen' : 'outline'}
                            aria-pressed={data.kind === kind}
                            className="rounded-pill"
                            onClick={() =>
                                change({
                                    kind,
                                    groups: usualGroups(kind, people),
                                    department: departmentFor(kind),
                                })
                            }
                        >
                            {t(`event_kind.${kind}`)}
                        </Button>
                    ))}
                </div>
            )}

            <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_18rem]">
                <div className="grid min-w-0 gap-5 rounded-lg border bg-surface p-4 md:p-5">
                    <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
                        <div className="max-md:col-span-2">
                            <Field
                                name="date"
                                label={t('event.date')}
                                error={errors.date}
                            >
                                <Input
                                    id="date"
                                    type="date"
                                    value={date}
                                    required
                                    onChange={({ target }) =>
                                        change({ date: target.value })
                                    }
                                />
                            </Field>
                        </div>
                        {(['start', 'end'] as const).map((side) => (
                            <Field
                                key={side}
                                name={`${side}_time`}
                                label={t(`event.${side}`)}
                                error={errors[`${side}_time`]}
                            >
                                <Input
                                    id={`${side}_time`}
                                    type="time"
                                    value={data[`${side}_time`]}
                                    required
                                    onChange={({ target }) =>
                                        change({
                                            [`${side}_time`]: target.value,
                                        })
                                    }
                                />
                            </Field>
                        ))}
                        <div className="max-md:col-span-2">
                            {text('location', t('event.location'))}
                        </div>
                    </div>

                    {data.kind === 'rehearsal' && (
                        <>
                            <RehearsalScenes
                                data={data}
                                errors={errors}
                                options={scenes}
                                evening={evening}
                                onChange={change}
                            />
                            {evening?.band_from && !hasBand && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="justify-self-start"
                                    onClick={() =>
                                        change({
                                            groups: [
                                                ...data.groups,
                                                {
                                                    key: band,
                                                    call_time:
                                                        evening.band_from,
                                                    note: null,
                                                },
                                            ],
                                        })
                                    }
                                >
                                    <Plus aria-hidden="true" />
                                    {t('event.propose_band', {
                                        time: evening.band_from,
                                    })}
                                </Button>
                            )}
                            <CalledGroups
                                title={t('event.also_call')}
                                data={data}
                                errors={errors}
                                groups={groups}
                                people={people}
                                onChange={change}
                            />
                        </>
                    )}

                    {data.kind === 'build_day' && (
                        <BuildDayFields {...signupFields} work={work} />
                    )}
                    {data.kind === 'fitting' && (
                        <FittingFields {...signupFields} />
                    )}
                    {isWholePlay(data.kind) && (
                        <>
                            <CalledGroups
                                data={data}
                                errors={errors}
                                groups={groups}
                                people={people}
                                onChange={change}
                            />
                            <Moments
                                data={data}
                                errors={errors}
                                onChange={change}
                            />
                        </>
                    )}
                    {hasCallSheet(data.kind) && (
                        <div className="grid gap-4 md:grid-cols-2">
                            {isWholePlay(data.kind) &&
                                text('title', t('event.title_optional'))}
                            {text('address', t('event.address'))}
                            {text('contact_name', t('event.contact_name'))}
                            {text('contact_phone', t('event.contact_phone'))}
                        </div>
                    )}

                    <Field
                        name="message"
                        label={t('event.message')}
                        error={errors.message}
                    >
                        <Textarea
                            id="message"
                            value={data.message}
                            onChange={({ target }) =>
                                change({ message: target.value })
                            }
                        />
                    </Field>
                </div>

                <div className="grid gap-4">
                    {data.kind === 'fitting' && (
                        <section className="grid gap-3 rounded-lg border bg-surface p-4">
                            <h2>
                                <span className="block text-caption font-semibold tracking-wide text-muted uppercase">
                                    {t('fitting.slots')}
                                </span>
                                <span className="block text-lg font-bold">
                                    {t('fitting.slots_for', {
                                        count: slots.length,
                                        people: called.length,
                                    })}
                                </span>
                            </h2>
                            <ul className="flex flex-wrap gap-1.5">
                                {slots.map((time) => (
                                    <li
                                        key={time}
                                        className="rounded-md border px-2 py-1"
                                    >
                                        {time}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                    <EventPeople
                        title={
                            slots.length > 0 || data.kind === 'build_day'
                                ? undefined
                                : t('event.called')
                        }
                        people={called}
                    />
                </div>
            </div>
        </form>
    );
}
