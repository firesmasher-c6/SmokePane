import React, { useEffect, useState } from 'react';
import { Link, useRouteMatch } from 'react-router-dom';
import http, { httpErrorToHuman } from '@/api/http';
import { ServerContext } from '@/state/server';
import Spinner from '@/components/elements/Spinner';
import Can from '@/components/elements/Can';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import EmptyState from '@/components/smokepane/EmptyState';
import { cronText, Schedule, ScheduleForm, state, when } from './shared';

export default () => {
    const match = useRouteMatch();
    const uuid = ServerContext.useStoreState((s) => s.server.data!.uuid);
    const url = `/api/client/servers/${uuid}/schedules`;
    const [schedules, setSchedules] = useState<Schedule[]>();
    const [error, setError] = useState('');
    const [creating, setCreating] = useState(false);

    const load = () =>
        http
            .get(url, { params: { include: 'tasks' } })
            .then(({ data }) => setSchedules(data.data.map((d: any) => d.attributes)))
            .catch((e) => setError(httpErrorToHuman(e)));

    useEffect(() => {
        load();
    }, [url]);

    return (
        <ServerContentBlock title={'Schedules'}>
            <header className={'mb-4 flex flex-wrap items-center justify-between gap-3'}>
                <h1>Schedules</h1>
                <Can action={'schedule.create'}>
                    <button type={'button'} className={'btn btn-primary'} onClick={() => setCreating(true)}>
                        Create schedule
                    </button>
                </Can>
            </header>
            {error && (
                <p role={'alert'} className={'mb-4 text-sm text-red-300'}>
                    {error}
                </p>
            )}
            {!schedules ? (
                !error && <Spinner centered />
            ) : !schedules.length ? (
                <EmptyState icon={'Calendar'}>There are no schedules configured for this server.</EmptyState>
            ) : (
                <section className={'panel'}>
                    <ul className={'version-list'}>
                        {schedules.map((s) => (
                            <li key={s.id}>
                                <Link to={`${match.url}/${s.id}`} className={'version-row flex-wrap no-underline'}>
                                    <div className={'min-w-0 flex-1'}>
                                        <p className={'break-words font-medium'}>{s.name}</p>
                                        <p className={'mt-1 text-sm text-mute'}>Last run: {when(s.last_run_at)}</p>
                                    </div>
                                    <code className={'text-sm'}>{cronText(s.cron)}</code>
                                    <span className={'sp-badge'}>{state(s)}</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
            {creating && <ScheduleForm url={url} onClose={() => setCreating(false)} onSaved={load} />}
        </ServerContentBlock>
    );
};
