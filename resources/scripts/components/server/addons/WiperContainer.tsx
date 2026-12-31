import React, { useEffect, useRef, useState } from 'react';
import http from '@/api/http';
import { ServerContext } from '@/state/server';
import Spinner from '@/components/elements/Spinner';
import Can from '@/components/elements/Can';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import * as I from '@/components/smokepane/Icons';
import useConfig from '@/components/smokepane/config';
import { Modal, when } from '@/components/server/schedules/shared';
import { builtin } from './VersionsContainer';
import { explain } from './lib';

interface Version { url: string; file: string; label: string }
interface Actions { backup: boolean; configs: boolean; wipe: boolean; keep: string[]; reinstall: boolean; version: Version | null; start: boolean }
interface Wipe {
    id: number;
    name: string;
    frequency: string;
    next_run_at: number | null;
    enabled: boolean;
    step: string | null;
    last_run_at: number | null;
    last_status: string | null;
    actions: Actions;
}

const stamp = (s: number | null) => (s ? when(new Date(s * 1000).toISOString()) : 'Never');
// datetime-local wants local time without a zone.
const local = (s: number) => new Date((s - new Date(s * 1000).getTimezoneOffset() * 60) * 1000).toISOString().slice(0, 16);
const body = (w: Omit<Wipe, 'id' | 'step' | 'last_run_at' | 'last_status'>) => ({
    name: w.name, frequency: w.frequency, next_run_at: w.next_run_at, enabled: w.enabled, actions: w.actions,
});

export const steps = (a: Actions) => [
    'Stop the server',
    ...(a.backup ? ['Back up the server'] : []),
    ...(a.configs && !a.wipe ? ['Reset server settings to default'] : []),
    ...(a.wipe ? [a.keep.length ? `Delete all files except ${a.keep.join(', ')}` : 'Delete all files'] : []),
    ...(a.reinstall ? ['Run the egg install script again'] : []),
    ...(a.version ? [`Install ${a.version.label} as ${a.version.file}`] : []),
    ...(a.start ? ['Start the server'] : []),
];

const Editor = ({ url, initial, onClose, onSaved }: { url: string; initial: Wipe | null; onClose: () => void; onSaved: () => void }) => {
    const server = ServerContext.useStoreState((s) => s.server.data!);
    const config = useConfig();
    const jar = server.variables.find((v) => v.envVariable === 'SERVER_JARFILE');
    const [name, setName] = useState(initial?.name ?? '');
    const [frequency, setFrequency] = useState(initial?.frequency ?? 'weekly');
    const [date, setDate] = useState(local(initial?.next_run_at ?? Math.floor(Date.now() / 1000) + 3600));
    const [a, setA] = useState<Actions>(initial?.actions ?? { backup: true, configs: false, wipe: false, keep: [], reinstall: false, version: null, start: true });
    const [keep, setKeep] = useState(a.keep.join('\n'));
    const [software, setSoftware] = useState('');
    const [versions, setVersions] = useState<string[]>([]);
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const latest = useRef('');
    const [typed, setTyped] = useState('');
    const destructive = a.wipe || a.configs || a.reinstall;
    const names = config.versions === false ? [] : Object.keys(builtin).filter((n) => !config.off.includes(n));

    const pickSoftware = (n: string) => {
        latest.current = n;
        setSoftware(n);
        setVersions([]);
        setError('');
        if (n) builtin[n].list().then((v) => latest.current === n && setVersions(v)).catch((e) => setError(explain(e)));
    };
    const pickVersion = async (version: string) => {
        if (!version) return;
        setBusy(true);
        setError('');
        try {
            const build = (await builtin[software].builds(version))[0];
            if (!build) throw new Error(`No build for ${version}.`);
            const link = await builtin[software].url(version, build.value);
            const file = jar?.serverValue || jar?.defaultValue || 'server.jar';
            setA((x) => ({ ...x, version: { url: link, file, label: `${software} ${version} (${build.label})` } }));
        } catch (e) {
            setError(explain(e));
        }
        setBusy(false);
    };
    const box = (key: 'backup' | 'configs' | 'wipe' | 'reinstall' | 'start', label: string) => (
        <label className={'sp-check'}>
            <input type={'checkbox'} checked={a[key]} onChange={(e) => setA({ ...a, [key]: e.target.checked })} />
            <span>{label}</span>
        </label>
    );

    return (
        <Modal
            title={initial ? `Edit ${initial.name}` : 'New wipe schedule'}
            submit={initial ? 'Save schedule' : 'Create schedule'}
            onClose={onClose}
            onSubmit={() =>
                destructive && typed !== server.name
                    ? Promise.reject(new Error('Type the server name exactly to confirm.'))
                    : http
                    .post(initial ? `${url}/${initial.id}` : url, body({
                        name, frequency, enabled: initial?.enabled ?? true,
                        next_run_at: Math.floor(new Date(date).getTime() / 1000),
                        actions: { ...a, keep: keep.split('\n').map((s) => s.trim().replace(/^(\.?\/)+|\/+$/g, '')).filter(Boolean) },
                    }))
                    .then(onSaved)
            }
        >
            <label>Name<input className={'input'} value={name} onChange={(e) => setName(e.target.value)} maxLength={60} required placeholder={'Weekly reset'} /></label>
            <div className={'grid gap-3 sm:grid-cols-2'}>
                <label>Repeat
                    <select className={'input'} value={frequency} onChange={(e) => setFrequency(e.target.value)}>
                        <option value={'once'}>Once</option>
                        <option value={'daily'}>Every day</option>
                        <option value={'weekly'}>Every week</option>
                        <option value={'monthly'}>Every month</option>
                    </select>
                </label>
                <label>Next run (your time)<input className={'input'} type={'datetime-local'} value={date} onChange={(e) => setDate(e.target.value)} required /></label>
            </div>
            {box('backup', 'Back up first (nothing is deleted if the backup fails)')}
            <button type={'button'} className={'btn btn-sm self-start'} onClick={() => { setA({ ...a, backup: true, configs: true, wipe: false }); setKeep(''); }}>
                Use “New season” preset
            </button>
            {box('configs', 'Reset server settings to default (plugins and worlds stay)')}
            {a.configs && !a.wipe && <p className={'text-sm text-mute'}>Removes server.properties, Bukkit, Spigot and Paper settings and the config folder. They are recreated on the next start.</p>}
            {box('wipe', 'Delete all files')}
            {a.wipe && (
                <label>Keep these files and folders, one per line
                    <textarea className={'input font-mono'} rows={3} value={keep} onChange={(e) => setKeep(e.target.value)} placeholder={'plugins\nserver.properties'} />
                </label>
            )}
            {box('reinstall', 'Run the egg install script again')}
            {!!names.length && (
                <div className={'grid gap-3 sm:grid-cols-2'}>
                    <label>Install server software
                        <select className={'input'} value={software} onChange={(e) => pickSoftware(e.target.value)}>
                            <option value={''}>Choose software</option>
                            {names.map((n) => <option key={n}>{n}</option>)}
                        </select>
                    </label>
                    <label>Version
                        <select className={'input'} value={''} disabled={!versions.length || busy} onChange={(e) => pickVersion(e.target.value)}>
                            <option value={''}>{busy ? 'Loading…' : 'Choose version'}</option>
                            {versions.map((v) => <option key={v}>{v}</option>)}
                        </select>
                    </label>
                </div>
            )}
            {a.version && (
                <p className={'text-sm'}>
                    {a.version.label}{' '}
                    <button type={'button'} className={'btn btn-sm'} onClick={() => setA({ ...a, version: null })}>Remove</button>
                </p>
            )}
            {box('start', 'Start the server afterwards')}
            {destructive && (
                <label>
                    <span className={'text-red-300'}>This removes data{a.backup ? '' : ' with no backup'}. Type <b>{server.name}</b> to confirm.</span>
                    <input value={typed} onChange={(e) => setTyped(e.target.value)} autoComplete={'off'} required />
                </label>
            )}
            {error && <p role={'alert'} className={'text-sm text-red-300'}>{error}</p>}
        </Modal>
    );
};

export default () => {
    const uuid = ServerContext.useStoreState((s) => s.server.data!.uuid);
    const url = `/api/client/servers/${uuid}/wipes`;
    const [data, setData] = useState<{ max: number; data: Wipe[] }>();
    const [editing, setEditing] = useState<Wipe | 'new' | null>(null);
    const [confirming, setConfirming] = useState<{ title: string; text: string; run: () => Promise<unknown> } | null>(null);
    const [error, setError] = useState('');

    const load = () => http.get(url).then(({ data }) => setData(data)).catch((e) => setError(explain(e)));
    useEffect(() => {
        load();
        const timer = setInterval(load, 15000);
        return () => clearInterval(timer);
    }, [url]);
    const act = (request: Promise<unknown>) => {
        setError('');
        return request.then(load).catch((e) => setError(explain(e)));
    };

    return (
        <ServerContentBlock title={'Server Wiper'} hideHeading>
            <section className={'panel w-full'}>
                <header className={'sc-head'}>
                    <div>
                        <h2><I.History size={18} /> Server Wiper</h2>
                        <p>Reset this server on a timer.{data && ` ${data.data.length} of ${data.max} used.`}</p>
                    </div>
                    <Can action={'schedule.update'}>
                        <button type={'button'} className={'btn btn-primary'} disabled={!data || data.data.length >= data.max} onClick={() => setEditing('new')}>
                            New wipe
                        </button>
                    </Can>
                </header>
                {error && <p role={'alert'} className={'mt-3 text-sm text-red-300'}>{error}</p>}
                {!data ? (
                    !error && <Spinner centered />
                ) : !data.data.length ? (
                    <p className={'mt-5 text-mute'}>No wipes yet. Create one to clear files, reinstall the egg or install a fresh version on a schedule.</p>
                ) : (
                    <ul className={'sc-grid'}>
                        {data.data.map((w) => (
                            <li key={w.id} className={'sc-card'}>
                                <div className={'sc-title'}>
                                    <h3>{w.name}</h3>
                                    <span className={'sc-chip'} data-tone={w.step ? 'warn' : w.enabled ? 'good' : undefined}>{w.step ? 'Running…' : w.enabled ? 'Active' : 'Disabled'}</span>
                                    <code>{w.frequency}</code>
                                </div>
                                <dl className={'sc-meta'}>
                                    <div><dt>Next run:</dt> <dd>{w.enabled ? stamp(w.next_run_at) : '—'}</dd></div>
                                    <div><dt>Last run:</dt> <dd>{stamp(w.last_run_at)}</dd></div>
                                    <div><dt>Result:</dt> <dd>{w.last_status ?? '—'}</dd></div>
                                </dl>
                                <ol className={'sc-tasks'}>
                                    {steps(w.actions).map((s) => <li key={s}><span>{s}</span></li>)}
                                </ol>
                                <div className={'sc-actions'}>
                                    <Can action={'schedule.update'}>
                                        <button type={'button'} className={'btn btn-sm'} disabled={!!w.step} onClick={() => setConfirming({ title: `Run ${w.name} now?`, text: steps(w.actions).join('. ') + '.', run: () => http.post(`${url}/${w.id}/run`) })}>Run now</button>
                                        <button type={'button'} className={'btn btn-sm'} disabled={!!w.step} onClick={() => (w.enabled || (w.next_run_at || 0) * 1000 > Date.now() ? act(http.post(`${url}/${w.id}`, body({ ...w, enabled: !w.enabled }))) : setEditing(w))}>{w.enabled ? 'Disable' : 'Enable'}</button>
                                        <button type={'button'} className={'btn btn-sm'} disabled={!!w.step} onClick={() => setEditing(w)}>Edit</button>
                                    </Can>
                                    <Can action={'schedule.delete'}>
                                        <button type={'button'} className={'btn btn-sm sc-danger'} onClick={() => setConfirming({ title: `Delete ${w.name}?`, text: 'This schedule will be removed.', run: () => http.delete(`${url}/${w.id}`) })}>Delete</button>
                                    </Can>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
            {editing && <Editor url={url} initial={editing === 'new' ? null : editing} onClose={() => setEditing(null)} onSaved={load} />}
            {confirming && (
                <Modal title={confirming.title} submit={'Confirm'} onClose={() => setConfirming(null)} onSubmit={() => confirming.run().then(load)}>
                    <p>{confirming.text}</p>
                </Modal>
            )}
        </ServerContentBlock>
    );
};
