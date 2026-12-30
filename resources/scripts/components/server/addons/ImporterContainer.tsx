import React, { useState } from 'react';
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
    const offline = !status || status === 'offline';
    const base = `/api/client/servers/${uuid}`;

    const fromSftp = async () => {
        const { url, ...login } = form;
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
                required={required}
                value={form[key]}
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
                    <div className={`sp-import sp-import-${mode}`}>
                        {mode === 'sftp' ? (
                            <>
                                {field('host', 'Host')}
                                {field('port', 'Port', 'number')}
                                {field('username', 'Username')}
                                {field('password', 'Password', 'password')}
                                {field('directory', 'Folder', 'text', false, 'Leave empty to import everything.')}
                            </>
                        ) : (
                            field('url', 'Archive URL', 'url', true, 'A direct download link.')
                        )}
                    </div>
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
                <h3 className={'sp-title'}>Before you start</h3>
                <ul className={'sp-rows text-sm'}>
                    <li className={'sp-env'}>
                        <span className={'sp-dot'} data-ok={offline} />
                        {offline ? 'Server is stopped.' : 'Stop the server before importing.'}
                    </li>
                    <li className={'sp-env'}>
                        <span className={'sp-dot'} />
                        Files with the same name are replaced. Back up first.
                    </li>
                </ul>
            </aside>
            </div>
        </ServerContentBlock>
    );
};
