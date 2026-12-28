import type { Department } from './production';
import type { EventKind } from './planning';

export type ProgressSource =
    | 'scenes_written'
    | 'dates_planned'
    | 'department_work'
    | 'manual'
    | 'none';

export type TimelinePeriod = {
    id: number;
    name: string;
    subtitle: string | null;
    start_date: string;
    end_date: string;
    progress_source: ProgressSource;
    /** Whose work it follows. */
    department: Department | null;
    manual_done: number | null;
    manual_total: number | null;
    manual_unit: string | null;
    /** Which events are ticks below the bar. */
    event_kinds: EventKind[];
    progress: {
        done: number | null;
        total: number | null;
        /** '10 van 14 scènes' */
        label: string | null;
        /** Without a count there is no status once it has begun. */
        status: 'on_track' | 'behind' | 'not_started' | null;
        ticks: string[];
    };
};

export type Milestone = { id: number; name: string; date: string };
