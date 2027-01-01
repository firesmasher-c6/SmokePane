import React, { useEffect, useState } from 'react';
import useSWR from 'swr';
import http from '@/api/http';
import { ServerContext } from '@/state/server';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import * as I from '@/components/smokepane/Icons';
import { PageHead } from './PageHead';
import { explain, pull } from './lib';

const BATCH = 32 * 1024 * 1024;

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const status = ServerContext.useStoreState((state) => state.status.value);
    const [mode, setMode] = useState<'sftp' | 'link'>('sftp');
    const [form, setForm] = useState({ host: '', port: '22', username: '', password: '', directory: '', url: '' });
    const [busy, setBusy] = useState(false);
    const [note, setNote] = useState('');
    const [error, setError] = useState('');
    const [failed, setFailed] = useState<string[]>([]);
    const [profile, setProfile] = useState('');
    const [label, setLabel] = useState('');
    const offline = !status || status === 'offline';
    const base = `/api/client/servers/${uuid}`;

    const { data: saved, mutate } = useSWR<{ profiles: any[]; ports: number[] }>(['importProfiles', uuid], () =>
        http.get(`${base}/import/profiles`).then((r) => r.data)
    );
    const ports = saved?.ports || [22];
    useEffect(() => {
        if (saved && !saved.ports.includes(Number(form.port))) setForm((f) => ({ ...f, port: String(saved.ports[0]) }));
    }, [saved, form.port]);

    const pick = (id: string) => {
        const found = saved?.profiles.find((p) => String(p.id) === id);
        setProfile(id);
        setLabel(found?.name || '');
        setForm({ ...form, host: found?.host || '', port: String(found?.port || ports[0]), username: found?.username || '', password: '', directory: found?.directory || '' });
    };

    const save = () => {
        const { url, ...login } = form;
        setError('');
        http.post(`${base}/import/profiles`, { ...login, name: label.trim() })
            .then(async ({ data }) => {
                await mutate();
                setProfile(String(data.id));
                setForm({ ...form, password: '' });
                setNote('Profile saved.');
            })
            .catch((e) => setError(explain(e)));
    };

    const remove = () =>
        http.delete(`${base}/import/profiles/${profile}`)
            .then(() => {
                pick('');
                return mutate();
            })
            .catch((e) => setError(explain(e)));

    const fromSftp = async () => {
        const { url, ...typed } = form;
        const login = profile ? { profile, directory: form.directory } : typed;
        setNote('Reading the file list…');
        const { data } = await http.post(`${base}/import/scan`, login, { timeout: 0 });
        const skipped: string[] = [];
        const batches: string[][] = [];
        let size = 0;
        for (const file of data.files) {
            if (file.size > data.max) {
                skipped.push(file.path);
                continue;
            }
            const last = batches[batches.length - 1];
            if (!last || last.length >= 20 || size + file.size > BATCH) {
                batches.push([file.path]);
                size = file.size;
            } else {
                last.push(file.path);
                size += file.size;
            }
        }
        const total = data.files.length - skipped.length;
        let done = 0;
        for (const files of batches) {
            setNote(`Copying ${done} of ${total} files. Keep this page open.`);
            const res = await http.post(`${base}/import/copy`, { ...login, files }, { timeout: 0 });
            skipped.push(...res.data.failed);
            done += files.length;
        }
        setFailed(skipped);
        setNote(`Imported ${data.files.length - skipped.length} of ${data.files.length} files.`);
    };

    const fromLink = async () => {
        const name = new URL(form.url).pathname.split('/').pop() || '';
        if (!/\.(zip|tar|tar\.gz|tgz|rar|7z)$/i.test(name)) throw new Error('The link must end in an archive file name, such as .zip.');
        setNote('Downloading the archive…');
        await pull(uuid, form.url, '/', name);
        setNote('Unpacking…');
        await http.post(`${base}/files/decompress`, { root: '/', file: name }, { timeout: 0 });
        setNote(`Imported. ${name} is still in the server folder; delete it when you no longer need it.`);
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        setError('');
        setFailed([]);
        (mode === 'sftp' ? fromSftp() : fromLink())
            .catch((e) => {
                setNote('');
                setError(explain(e));
            })
            .then(() => setBusy(false));
    };

    const field = (key: keyof typeof form, label: string, type = 'text', required = true, hint?: string) => (
        <label className={`sp-field sp-field-${key}`}>
            {label}
            <input
                type={type}
                required={required && !(profile && key === 'password')}
                value={form[key]}
                readOnly={!!profile && ['host', 'username', 'password'].includes(key)}
                placeholder={profile && key === 'password' ? 'Saved' : undefined}
                disabled={busy}
                autoComplete={type === 'password' ? 'new-password' : 'off'}
                onChange={(e) => setForm({ ...form, [key]: e.target.value })}
            />
            {hint && <small>{hint}</small>}
        </label>
    );

    return (
        <ServerContentBlock title={'Importer'}>
            <div className={'sp-split sp-split-right'}>
            <section className={'panel min-w-0 space-y-5'}>
                <PageHead icon={'Download'} title={'Import a server'} sub={'Copy files from another host into this server.'} />
                <div role={'group'} aria-label={'Import from'} className={'flex flex-wrap gap-2'}>
                    {(['sftp', 'link'] as const).map((m) => (
                        <button key={m} type={'button'} className={'filter-chip'} aria-pressed={mode === m} disabled={busy} onClick={() => setMode(m)}>
                            {m === 'sftp' ? 'SFTP' : 'Archive link'}
                        </button>
                    ))}
                </div>
                <form onSubmit={submit} className={'space-y-4'}>
                    {mode === 'sftp' && (
                        <label className={'sp-field'}>
                            Profile
                            <select value={profile} disabled={busy} onChange={(e) => pick(e.target.value)}>
                                <option value={''}>New connection</option>
                                {saved?.profiles.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.name} ({p.username}@{p.host}:{p.port})
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}
                    <div className={`sp-import sp-import-${mode}`}>
                        {mode === 'sftp' ? (
                            <>
                                {field('host', 'Host')}
                                <label className={'sp-field sp-field-port'}>
                                    Port
                                    <select value={form.port} disabled={busy || !!profile} onChange={(e) => setForm({ ...form, port: e.target.value })}>
                                        {ports.map((port) => (
                                            <option key={port} value={port}>
                                                {port}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                                {field('username', 'Username')}
                                {field('password', 'Password', 'password')}
                                {field('directory', 'Folder', 'text', false, 'Leave empty to import everything.')}
                            </>
                        ) : (
                            field('url', 'Archive URL', 'url', true, 'A direct download link.')
                        )}
                    </div>
                    {mode === 'sftp' && (
                        <div className={'flex flex-wrap items-end gap-2'}>
                            {profile ? (
                                <button type={'button'} className={'btn btn-sm'} data-danger disabled={busy} onClick={remove}>
                                    Delete profile
                                </button>
                            ) : (
                                <>
                                    <label className={'sp-field min-w-0 flex-1'}>
                                        Save as profile
                                        <input value={label} maxLength={60} placeholder={'Old host'} onChange={(e) => setLabel(e.target.value)} />
                                    </label>
                                    <button
                                        type={'button'}
                                        className={'btn'}
                                        disabled={busy || !label.trim() || !form.host || !form.username || !form.password}
                                        onClick={save}
                                    >
                                        Save profile
                                    </button>
                                </>
                            )}
                        </div>
                    )}
                    {error && <p role={'alert'} className={'text-sm text-red-300'}>{error}</p>}
                    {note && <p role={'status'} className={'text-sm'}>{note}</p>}
                    {failed.length > 0 && (
                        <details className={'text-sm'}>
                            <summary>{failed.length} files were not copied</summary>
                            <ul className={'mt-2 max-h-48 overflow-y-auto break-all font-mono text-xs'}>
                                {failed.map((f) => (
                                    <li key={f}>{f}</li>
                                ))}
                            </ul>
                        </details>
                    )}
                    <button type={'submit'} className={'btn btn-primary'} disabled={busy || !offline}>
                        {busy ? 'Importing…' : 'Start import'}
                    </button>
                </form>
            </section>
            <aside className={'panel sp-sticky space-y-4'}>
                <h3 className={'sp-title'}>Supported SFTP ports</h3>
                <p className={'flex flex-wrap gap-1.5'}>
                    {ports.map((port) => (
                        <span key={port} className={'sp-badge tabular-nums'}>
                            {port}
                        </span>
                    ))}
                </p>
                <h3 className={'sp-title'}>Before you start</h3>
                <ul className={'sp-rows text-sm'}>
                    <li className={'sp-env !flex !flex-nowrap items-center gap-2'}>
                        <span className={'sp-dot'} data-ok={offline} />
                        <span className={'min-w-0 flex-1'}>{offline ? 'Server is stopped.' : 'Stop the server before importing.'}</span>
                    </li>
                    <li className={'sp-env !flex !flex-nowrap items-center gap-2'}>
                        <span className={'sp-dot'} />
                        <span className={'min-w-0 flex-1'}>Files with the same name are replaced. Back up first.</span>
                    </li>
                </ul>
            </aside>
            </div>
        </ServerContentBlock>
    );
};
