import React, { useEffect, useState } from 'react';
import tw from 'twin.macro';
import TitledGreyBox from '@/components/elements/TitledGreyBox';
import { ServerContext } from '@/state/server';
import http, { httpErrorToHuman } from '@/api/http';

interface Data {
    enabled: boolean;
    command: string;
    default: string;
}

export default ({ invocation, onSaved }: { invocation: string; onSaved: () => void }) => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const url = `/api/client/servers/${uuid}/startup-command`;
    const [data, setData] = useState<Data | null>(null);
    const [value, setValue] = useState('');
    const [busy, setBusy] = useState(false);
    const [message, setMessage] = useState('');

    const apply = (next: Data) => {
        setData(next);
        setValue(next.command);
    };

    useEffect(() => {
        // Without the route (not injected yet) the command simply stays read only.
        http.get(url)
            .then(({ data }) => apply(data))
            .catch((error) => console.error(error));
    }, [uuid]);

    const save = (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        setMessage('');
        http.put(url, { command: value.trim() })
            .then(({ data }) => {
                apply(data);
                onSaved();
                setMessage('Saved. Restart the server to use it.');
            })
            .catch((error) => setMessage(httpErrorToHuman(error)))
            .then(() => setBusy(false));
    };

    return (
        <TitledGreyBox title={'Startup Command'} css={tw`flex-1`}>
            <div css={tw`px-1 py-2`}>
                {!data?.enabled ? (
                    <p css={tw`font-mono bg-neutral-900 rounded py-2 px-4 break-all`}>{invocation}</p>
                ) : (
                    <form onSubmit={save} className={'grid gap-2'}>
                        <textarea
                            aria-label={'Startup command'}
                            rows={3}
                            maxLength={2048}
                            required
                            className={'font-mono !text-sm'}
                            value={value}
                            onChange={(e) => setValue(e.target.value.replace(/[\r\n]+/g, ' '))}
                        />
                        <small>Variables such as {'{{SERVER_MEMORY}}'} are filled in when the server starts.</small>
                        <div className={'flex flex-wrap justify-end gap-2'}>
                            <button
                                type={'button'}
                                className={'btn btn-ghost btn-sm'}
                                disabled={busy || value === data.default}
                                onClick={() => setValue(data.default)}
                            >
                                Use default
                            </button>
                            <button
                                type={'submit'}
                                className={'btn btn-primary btn-sm'}
                                disabled={busy || !value.trim() || value === data.command}
                            >
                                {busy ? 'Saving…' : 'Save'}
                            </button>
                        </div>
                        {message && <p className={'text-sm'}>{message}</p>}
                    </form>
                )}
            </div>
        </TitledGreyBox>
    );
};
