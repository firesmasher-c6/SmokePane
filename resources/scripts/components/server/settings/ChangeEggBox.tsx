import ask from '@/components/smokepane/dialog';
import React, { useEffect, useState } from 'react';
import http from '@/api/http';
import { ServerContext } from '@/state/server';
import TitledGreyBox from '@/components/elements/TitledGreyBox';
import Select from '@/components/elements/Select';
import useFlash from '@/plugins/useFlash';

interface State {
    enabled: boolean;
    current: number;
    eggs: { id: number; name: string; description: string | null }[];
}

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const getServer = ServerContext.useStoreActions((actions) => actions.server.getServer);
    const { clearFlashes, addFlash, clearAndAddHttpError } = useFlash();
    const [data, setData] = useState<State>();
    const [picked, setPicked] = useState(0);
    const [reinstall, setReinstall] = useState(true);
    const [busy, setBusy] = useState(false);
    const url = `/api/client/servers/${uuid}/egg`;

    useEffect(() => {
        http.get(url)
            .then(({ data }) => {
                setData(data);
                setPicked(data.current);
            })
            .catch((error) => clearAndAddHttpError({ key: 'settings', error }));
    }, [uuid]);

    if (!data?.enabled || data.eggs.length < 2) return null;

    const submit = () => {
        ask({
            title: 'Change the server egg?',
            message: reinstall ? 'The server will be reinstalled.' : 'It applies on the next start.',
            confirm: 'Change egg',
            danger: reinstall,
        }).then((ok) => ok && apply());
    };

    const apply = () => {
        setBusy(true);
        clearFlashes('settings');
        http.put(url, { egg: picked, reinstall })
            .then(() => {
                setData({ ...data, current: picked });
                addFlash({ key: 'settings', type: 'success', message: reinstall ? 'Egg changed. The server is reinstalling.' : 'Egg changed. It applies on the next start.' });
                return getServer(uuid);
            })
            .catch((error) => clearAndAddHttpError({ key: 'settings', error }))
            .then(() => {
                setBusy(false);
            });
    };

    return (
        <TitledGreyBox title={'Server Egg'}>
            <Select
                aria-label={'Server egg'}
                value={picked}
                disabled={busy}
                onChange={(e: React.ChangeEvent<HTMLSelectElement>) => {
                    setPicked(Number(e.target.value));
                }}
            >
                {data.eggs.map((egg) => (
                    <option key={egg.id} value={egg.id}>
                        {egg.name}
                        {egg.id === data.current ? ' (current)' : ''}
                    </option>
                ))}
            </Select>
            <p className={'mt-2 text-xs text-mute'}>{data.eggs.find((e) => e.id === picked)?.description}</p>
            <label className={'mt-4 flex items-center gap-2 text-sm'}>
                <input type={'checkbox'} checked={reinstall} disabled={busy} onChange={(e) => setReinstall(e.target.checked)} />
                Reinstall the server now
            </label>
            <p className={'mt-2 text-xs text-mute'}>
                The startup command and Docker image are reset to the new egg’s defaults. Reinstalling can overwrite or delete files, so back up first.
            </p>
            <div className={'mt-4 flex justify-end'}>
                <button type={'button'} className={'btn btn-sm'} disabled={busy || picked === data.current} aria-busy={busy} onClick={submit}>
                    {busy ? 'Changing…' : 'Change egg'}
                </button>
            </div>
        </TitledGreyBox>
    );
};
