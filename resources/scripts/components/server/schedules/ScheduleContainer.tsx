import React, { useEffect, useState } from 'react';
import { Link, useRouteMatch } from 'react-router-dom';
import http, { httpErrorToHuman } from '@/api/http';
import { ServerContext } from '@/state/server';
import Spinner from '@/components/elements/Spinner';
import Can from '@/components/elements/Can';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { cronText, Modal, Schedule, ScheduleForm, state, when } from './shared';

const examples = [
    ['*/5 * * * *', 'Every 5 minutes'],
    ['0 * * * *', 'Every hour'],
    ['0 0 * * *', 'Every day at midnight'],
    ['0 9 * * 1-5', 'Weekdays at 09:00'],
    ['0 3 * * 0', 'Sundays at 03:00'],
    ['0 0 1 * *', 'First of every month'],
];

export default () => {
    const match = useRouteMatch();
    const uuid = ServerContext.useStoreState((s) => s.server.data!.uuid);
    const url = `/api/client/servers/${uuid}/schedules`;
    const [schedules, setSchedules] = useState<Schedule[]>();
    const [error, setError] = useState('');
    const [creating, setCreating] = useState(false);
    const [deleting, setDeleting] = useState<Schedule | null>(null);
    const [sheet, setSheet] = useState(false);

    const load = () =>
        http
            .get(url, { params: { include: 'tasks' } })
            .then(({ data }) => setSchedules(data.data.map((d: any) => d.attributes)))
            .catch((e) => setError(httpErrorToHuman(e)));

    const act = (request: Promise<unknown>) => {
        setError('');
        request.then(load).catch((e) => setError(httpErrorToHuman(e)));
    };
    const toggle = (s: Schedule) =>
        http.post(`${url}/${s.id}`, { ...s.cron, name: s.name, only_when_online: s.only_when_online, is_active: !s.is_active });

    useEffect(() => {
        load();
    }, [url]);

    return (
        <ServerContentBlock title={'Schedules'} hideHeading>
            <section className={'panel w-full'}>
                <header className={'sc-head'}>
                    <div>
                        <h2>Schedules</h2>
                        <p>Run power actions, console commands and backups on a timer.</p>
                    </div>
                    <div className={'flex gap-2'}>
                        <button type={'button'} className={'btn btn-ghost'} aria-expanded={sheet} onClick={() => setSheet(!sheet)}>
                            Cheatsheet
                        </button>
                        <Can action={'schedule.create'}>
                            <button type={'button'} className={'btn btn-primary'} onClick={() => setCreating(true)}>
                                New schedule
                            </button>
                        </Can>
                    </div>
                </header>
                {sheet && (
                    <ul className={'sc-card mt-4 grid gap-1 text-sm sm:grid-cols-2'}>
                        {examples.map(([cron, text]) => (
                            <li key={cron}>
                                <code>{cron}</code> {text}
                            </li>
                        ))}
                    </ul>
                )}
                {error && (
                    <p role={'alert'} className={'mt-3 text-sm text-red-300'}>
                        {error}
                    </p>
                )}
                {!schedules ? (
                    !error && <Spinner centered />
                ) : !schedules.length ? (
                    <p className={'mt-5 text-mute'}>No schedules yet. Create one to restart the server every night or send a command every hour.</p>
                ) : (
                    <ul className={'sc-grid'}>
                        {schedules.map((s) => (
                            <li key={s.id} className={'sc-card'}>
                                <div className={'sc-title'}>
                                    <h3>{s.name}</h3>
                                    <span className={'sc-chip'} data-tone={s.is_processing ? 'warn' : s.is_active ? 'good' : undefined}>
                                        {state(s)}
                                    </span>
                                    {s.only_when_online && <small className={'text-mute'}>only while online</small>}
                                    <code>{cronText(s.cron)}</code>
                                </div>
                                <dl className={'sc-meta'}>
                                    <div><dt>Next run:</dt> <dd>{s.is_active ? when(s.next_run_at) : '—'}</dd></div>
                                    <div><dt>Last run:</dt> <dd>{when(s.last_run_at)}</dd></div>
                                </dl>
                                <ol className={'sc-tasks'}>
                                    {(s.relationships?.tasks.data || [])
                                        .map((t) => t.attributes)
                                        .sort((a, b) => a.sequence_id - b.sequence_id)
                                        .map((t) => (
                                            <li key={t.id}>
                                                <span>
                                                    {t.action === 'backup' ? 'Create a backup' : <code>{t.payload}</code>}
                                                    {t.time_offset > 0 && <small className={'text-mute'}> after {t.time_offset}s</small>}
                                                </span>
                                            </li>
                                        ))}
                                </ol>
                                <div className={'sc-actions'}>
                                    <Can action={'schedule.update'}>
                                        <button type={'button'} className={'btn btn-sm'} disabled={s.is_processing} onClick={() => act(http.post(`${url}/${s.id}/execute`))}>
                                            Run now
                                        </button>
                                        <button type={'button'} className={'btn btn-sm'} onClick={() => act(toggle(s))}>
                                            {s.is_active ? 'Disable' : 'Enable'}
                                        </button>
                                    </Can>
                                    <Link to={`${match.url}/${s.id}`} className={'btn btn-sm no-underline'}>
                                        Edit
                                    </Link>
                                    <Can action={'schedule.delete'}>
                                        <button type={'button'} className={'btn btn-sm sc-danger'} onClick={() => setDeleting(s)}>
                                            Delete
                                        </button>
                                    </Can>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
            {deleting && (
                <Modal title={`Delete ${deleting.name}?`} submit={'Delete schedule'} onClose={() => setDeleting(null)} onSubmit={() => http.delete(`${url}/${deleting.id}`).then(load)}>
                    <p>The schedule and its tasks will be removed.</p>
                </Modal>
            )}
            {creating && <ScheduleForm url={url} onClose={() => setCreating(false)} onSaved={load} />}
        </ServerContentBlock>
    );
};
