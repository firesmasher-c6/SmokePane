import React, { useEffect, useState } from 'react';
import { Link, useHistory, useParams, useRouteMatch } from 'react-router-dom';
import http, { httpErrorToHuman } from '@/api/http';
import { ServerContext } from '@/state/server';
import Spinner from '@/components/elements/Spinner';
import Can from '@/components/elements/Can';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import EmptyState from '@/components/smokepane/EmptyState';
import ask from '@/components/smokepane/dialog';
import { cronText, Schedule, ScheduleForm, state, Task, TaskForm, when } from './shared';

const describe = { command: 'Send command', power: 'Power action', backup: 'Create backup' };

export default () => {
    const { id } = useParams<{ id: string }>();
    const match = useRouteMatch();
    const history = useHistory();
    const uuid = ServerContext.useStoreState((s) => s.server.data!.uuid);
    const base = `/api/client/servers/${uuid}/schedules`;
    const url = `${base}/${id}`;
    const list = match.url.replace(/\/[^/]+\/?$/, '');
    const [schedule, setSchedule] = useState<Schedule>();
    const [error, setError] = useState('');
    const [editing, setEditing] = useState(false);
    const [task, setTask] = useState<Task | 'new'>();
    const [busy, setBusy] = useState(false);

    const load = () =>
        http
            .get(url, { params: { include: 'tasks' } })
            .then(({ data }) => setSchedule(data.attributes))
            .catch((e) => setError(httpErrorToHuman(e)));

    useEffect(() => {
        load();
    }, [url]);

    // Follows a run while it is in progress.
    useEffect(() => {
        if (!schedule?.is_processing) return;
        const timer = setTimeout(load, 3000);
        return () => clearTimeout(timer);
    }, [schedule]);

    const act = (request: () => Promise<unknown>) => {
        setBusy(true);
        setError('');
        request()
            .catch((e) => setError(httpErrorToHuman(e)))
            .then(() => setBusy(false));
    };

    const remove = () =>
        ask({ title: `Delete ${schedule!.name}?`, message: 'All of its tasks are deleted too.', confirm: 'Delete', danger: true, type: schedule!.name })
            .then((ok) => ok && act(() => http.delete(url).then(() => history.push(list))));

    const removeTask = (t: Task) =>
        ask({ title: `Delete task ${t.sequence_id}?`, confirm: 'Delete', danger: true, type: `task ${t.sequence_id}` })
            .then((ok) => ok && act(() => http.delete(`${url}/tasks/${t.id}`).then(load)));

    const tasks = (schedule?.relationships?.tasks.data.map((d) => d.attributes) || []).sort((a, b) => a.sequence_id - b.sequence_id);

    return (
        <ServerContentBlock title={'Schedule'} hideHeading>
            <Link to={list} className={'mb-3 inline-block text-sm text-mute'}>
                ‹ All schedules
            </Link>
            {error && (
                <p role={'alert'} className={'mb-4 text-sm text-red-300'}>
                    {error}
                </p>
            )}
            {!schedule ? (
                !error && <Spinner centered />
            ) : (
                <>
                    <header className={'mb-4 flex flex-wrap items-center gap-3'}>
                        <h1 className={'min-w-0 break-words'}>{schedule.name}</h1>
                        <span className={'sp-badge mr-auto'}>{state(schedule)}</span>
                        <Can action={'schedule.update'}>
                            <button type={'button'} className={'btn btn-ghost'} onClick={() => setEditing(true)}>
                                Edit
                            </button>
                            <button
                                type={'button'}
                                className={'btn btn-primary'}
                                disabled={busy || schedule.is_processing || !tasks.length}
                                onClick={() => act(() => http.post(`${url}/execute`).then(load))}
                            >
                                Run now
                            </button>
                        </Can>
                        <Can action={'schedule.delete'}>
                            <button type={'button'} className={'btn btn-ghost'} data-danger disabled={busy} onClick={remove}>
                                Delete
                            </button>
                        </Can>
                    </header>
                    <div className={'grid w-full items-start gap-6 lg:grid-cols-3'}>
                        <section className={'panel min-w-0 lg:col-span-2'}>
                            <div className={'mb-2 flex items-center justify-between gap-3'}>
                                <h2>Tasks</h2>
                                <Can action={'schedule.update'}>
                                    <button type={'button'} className={'btn btn-sm'} onClick={() => setTask('new')}>
                                        New task
                                    </button>
                                </Can>
                            </div>
                            {!tasks.length ? (
                                <EmptyState icon={'Calendar'}>This schedule has no tasks yet.</EmptyState>
                            ) : (
                                <ul className={'version-list'}>
                                    {tasks.map((t) => (
                                        <li key={t.id} className={'version-row flex-wrap'}>
                                            <div className={'min-w-0 flex-1'}>
                                                <p>{describe[t.action]}</p>
                                                {t.payload && <code className={'mt-1 block whitespace-pre-wrap break-all text-sm'}>{t.payload}</code>}
                                                <p className={'mt-1 text-sm text-mute'}>
                                                    {t.time_offset ? `After ${t.time_offset}s` : 'No delay'}
                                                    {t.continue_on_failure ? ' · continues on failure' : ''}
                                                </p>
                                            </div>
                                            <Can action={'schedule.update'}>
                                                <button type={'button'} className={'btn btn-sm'} onClick={() => setTask(t)}>
                                                    Edit
                                                </button>
                                                <button type={'button'} className={'btn btn-sm'} data-danger disabled={busy} onClick={() => removeTask(t)}>
                                                    Delete
                                                </button>
                                            </Can>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                        <section className={'panel min-w-0'}>
                            <h2 className={'mb-3'}>Timing</h2>
                            <dl className={'space-y-3 text-sm'}>
                                {[
                                    ['Cron', cronText(schedule.cron)],
                                    ['Next run', schedule.is_active ? when(schedule.next_run_at) : 'Disabled'],
                                    ['Last run', when(schedule.last_run_at)],
                                    ['Server must be online', schedule.only_when_online ? 'Yes' : 'No'],
                                ].map(([label, value]) => (
                                    <div key={label}>
                                        <dt className={'text-mute'}>{label}</dt>
                                        <dd>{value}</dd>
                                    </div>
                                ))}
                            </dl>
                        </section>
                    </div>
                    {editing && <ScheduleForm url={base} schedule={schedule} onClose={() => setEditing(false)} onSaved={load} />}
                    {task && <TaskForm url={url} task={task === 'new' ? undefined : task} onClose={() => setTask(undefined)} onSaved={load} />}
                </>
            )}
        </ServerContentBlock>
    );
};
