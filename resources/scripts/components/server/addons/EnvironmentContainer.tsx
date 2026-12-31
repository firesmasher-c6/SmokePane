import ask from '@/components/smokepane/dialog';
import React, { useEffect, useRef, useState } from 'react';
import http from '@/api/http';
import { ServerContext } from '@/state/server';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import * as I from '@/components/smokepane/Icons';
import Spinner from '@/components/elements/Spinner';
import { Blank, PageHead, SearchBox } from './PageHead';
import { explain } from './lib';

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const url = `/api/client/servers/${uuid}/environment`;
    const [names, setNames] = useState<string[]>();
    const [shown, setShown] = useState<Record<string, string>>({});
    const [name, setName] = useState('');
    const [value, setValue] = useState('');
    const [visible, setVisible] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [note, setNote] = useState('');

    const [query, setQuery] = useState('');
    const valueInput = useRef<HTMLInputElement>(null);

    const load = () => http.get(url).then(({ data }) => setNames(data.names));

    useEffect(() => {
        setShown({});
        load().catch((e) => setError(explain(e)));
    }, [uuid]);

    const change = (request: () => Promise<unknown>, reset = true) => {
        setBusy(true);
        setError('');
        setNote('');
        request()
            .then(load)
            .then(() => {
                if (reset) {
                    setName('');
                    setValue('');
                }
                setShown({});
                setNote('Saved. Restart the server to apply it.');
            })
            .catch((e) => setError(explain(e)))
            .then(() => {
                setBusy(false);
            });
    };

    const toggle = (key: string) => {
        if (key in shown) {
            const { [key]: _, ...rest } = shown;
            return setShown(rest);
        }
        http.get(`${url}/${key}`)
            .then(({ data }) => setShown((s) => ({ ...s, [key]: data.value })))
            .catch((e) => setError(explain(e)));
    };

    const found = (names || []).filter((n) => n.toLowerCase().includes(query.trim().toLowerCase()));
    const replacing = !!names?.includes(name);

    return (
        <ServerContentBlock title={'Environment'}>
            {error && <p role={'alert'}>{error}</p>}
            {note && <p role={'status'}>{note}</p>}
            <div className={'sp-split sp-split-right'}>
                <section className={'panel min-w-0 space-y-4'}>
                    <PageHead
                        icon={'Key'}
                        title={'Environment variables'}
                        sub={'Your server’s processes can read these. Only the owner can view them on this page.'}
                    />
                    {!names ? (
                        !error && <Spinner centered />
                    ) : !names.length ? (
                        <Blank icon={'Key'}>No variables yet.</Blank>
                    ) : (
                        <>
                            <SearchBox value={query} label={'Search variables'} onChange={setQuery} />
                            <ul className={'sp-rows'}>
                                {found.map((key) => (
                                    <li key={key} className={'sp-env'}>
                                        <I.Lock className={'flex-none text-mute'} />
                                        <div className={'min-w-0 flex-1 basis-48'}>
                                            <p className={'break-all font-mono text-sm font-semibold'}>{key}</p>
                                            <p className={'whitespace-pre-wrap break-all font-mono text-[13px] text-mute'}>
                                                {key in shown ? shown[key] || '(empty)' : '••••••••••••'}
                                            </p>
                                        </div>
                                        <div className={'ml-auto flex gap-1.5'}>
                                            <button type={'button'} className={'btn sp-icon'} title={key in shown ? 'Hide' : 'Show'} aria-label={`${key in shown ? 'Hide' : 'Show'} ${key}`} onClick={() => toggle(key)}>
                                                {key in shown ? <I.EyeOff /> : <I.Eye />}
                                            </button>
                                            <button
                                                type={'button'}
                                                className={'btn sp-icon'}
                                                title={'Replace'}
                                                aria-label={`Replace ${key}`}
                                                disabled={busy}
                                                onClick={() => {
                                                    setName(key);
                                                    setValue('');
                                                    valueInput.current?.focus();
                                                }}
                                            >
                                                <I.Pencil />
                                            </button>
                                            <button
                                                type={'button'}
                                                className={'btn sp-icon'}
                                                data-danger
                                                title={'Delete'}
                                                aria-label={`Delete ${key}`}
                                                disabled={busy}
                                                onClick={() =>
                                                    ask({ title: `Delete ${key}?`, confirm: 'Delete', danger: true, type: key }).then(
                                                        (ok) => ok && change(() => http.delete(`${url}/${key}`), false)
                                                    )
                                                }
                                            >
                                                <I.Trash />
                                            </button>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                            {!found.length && <Blank icon={'Search'}>No variables match.</Blank>}
                        </>
                    )}
                </section>
                <form
                    className={'panel sp-sticky space-y-4'}
                    onSubmit={(e) => {
                        e.preventDefault();
                        change(() => http.post(url, { name, value }));
                    }}
                >
                    <h3 className={'sp-title'}>
                        {replacing ? <I.Pencil /> : <I.Plus />}
                        {replacing ? 'Replace variable' : 'New variable'}
                    </h3>
                    <label className={'sp-field'}>
                        Name
                        <input
                            value={name}
                            required
                            maxLength={64}
                            pattern={'[A-Za-z_][A-Za-z0-9_]*'}
                            placeholder={'API_TOKEN'}
                            autoComplete={'off'}
                            spellCheck={false}
                            onChange={(e) => setName(e.target.value)}
                        />
                    </label>
                    <div className={'sp-field'}>
                        <label htmlFor={'env-value'}>Value</label>
                        <div className={'sp-reveal'}>
                            <input
                                id={'env-value'}
                                ref={valueInput}
                                type={visible ? 'text' : 'password'}
                                value={value}
                                maxLength={4096}
                                autoComplete={'new-password'}
                                spellCheck={false}
                                onChange={(e) => setValue(e.target.value)}
                            />
                            <button type={'button'} className={'btn sp-icon'} aria-pressed={visible} aria-label={'Show value while typing'} title={'Show value while typing'} onClick={() => setVisible(!visible)}>
                                {visible ? <I.EyeOff /> : <I.Eye />}
                            </button>
                        </div>
                    </div>
                    <button type={'submit'} className={'btn btn-primary w-full'} disabled={busy || !names}>
                        <I.Save />
                        {busy ? 'Saving…' : replacing ? 'Replace variable' : 'Add variable'}
                    </button>
                </form>
            </div>
        </ServerContentBlock>
    );
};
