import React from 'react';
import useSWR from 'swr';
import { Link, useLocation } from 'react-router-dom';
import http from '@/api/http';
import { ServerContext } from '@/state/server';

/** Shown over the editor while a .env file is open. */
export default () => {
    const { pathname, hash } = useLocation();
    const server = ServerContext.useStoreState((state) => state.server.data);
    const file = hash.slice(1).split('/').pop() || '';
    const active = !!server && /\/files\/(edit|new)/.test(pathname) && /(^\.env(\..*)?|\.env)$/i.test(decodeURIComponent(file));
    const url = `/api/client/servers/${server?.uuid}/env-file`;
    const { data } = useSWR<{ owner: boolean; revealed: boolean }>(active ? ['envFile', server!.uuid] : null, () =>
        http.get(url).then((response) => response.data)
    );

    if (!active) return null;

    return (
        <aside className={'panel fixed bottom-4 right-4 z-40 max-w-sm space-y-2 text-sm'}>
            <p>
                <strong>Tip:</strong> the <Link to={`/server/${server!.id}/environment`}>Environment page</Link> is much more secure than a{' '}
                <code>.env</code> file: values are stored encrypted. A <code>/.env</code> file is still loaded automatically on start.
            </p>
            <p className={'text-mute'}>Values are masked here. SFTP and the server’s own processes can still read the file.</p>
            {data?.owner && (
                <button
                    type={'button'}
                    className={'btn btn-sm'}
                    onClick={() => http.post(url, { reveal: !data.revealed }).then(() => window.location.reload())}
                >
                    {data.revealed ? 'Mask values' : 'Unmask for 5 minutes (reloads)'}
                </button>
            )}
        </aside>
    );
};
